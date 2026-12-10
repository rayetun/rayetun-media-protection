<?php
/**
 * The untouched originals of uploads that were watermarked in place.
 *
 * Before "Watermark new uploads" stamps a file, the clean original is copied
 * into the private originals folder under a random name (kept in post meta),
 * so it cannot be guessed even where the folder's deny rules are not honoured
 * (nginx). This class creates, finds, restores and deletes those copies, and
 * renames backups made by 1.0.x, which were named after the attachment ID.
 *
 * @package Rayetun\MarkGuard
 */

declare( strict_types=1 );

namespace Rayetun\MarkGuard\Media;

use Rayetun\MarkGuard\Gallery\GalleryAssetService;
use Rayetun\MarkGuard\Storage\Backends\LocalBackend;
use Rayetun\MarkGuard\Support\Filesystem;

defined( 'ABSPATH' ) || exit;

final class OriginalBackup {

	public const META = '_markguard_original_backup';

	private const MIGRATED_OPTION = 'markguard_backups_renamed';

	/** Folder that holds the originals. Created on first use. */
	public static function dir(): string {
		$dir = trailingslashit( LocalBackend::protected_root() ) . 'originals';
		if ( ! is_dir( $dir ) ) {
			wp_mkdir_p( $dir );
		}
		return $dir;
	}

	/** Copy $file as the clean original of $attachment_id, unless one exists. */
	public function create( int $attachment_id, string $file ): bool {
		if ( null !== $this->path( $attachment_id ) ) {
			return true;
		}
		$name = self::random_name( $file );
		if ( ! Filesystem::copy( $file, trailingslashit( self::dir() ) . $name ) ) {
			return false;
		}
		update_post_meta( $attachment_id, self::META, $name );
		return true;
	}

	/** Absolute path of the clean original, or null when there is none. */
	public function path( int $attachment_id ): ?string {
		$name = get_post_meta( $attachment_id, self::META, true );
		if ( is_string( $name ) && '' !== $name && $name === basename( $name ) ) {
			$path = trailingslashit( self::dir() ) . $name;
			return is_readable( $path ) ? $path : null;
		}
		// Once the 1.0.x backups have been renamed, there is nothing to look for.
		return get_option( self::MIGRATED_OPTION ) ? null : $this->adopt_legacy( $attachment_id );
	}

	public function exists( int $attachment_id ): bool {
		return null !== $this->path( $attachment_id );
	}

	/**
	 * Put the clean original back in the Media Library and rebuild the
	 * attachment's sizes from it. The backup is removed afterwards, since the
	 * library file is the clean one again.
	 */
	public function restore( int $attachment_id ): bool {
		$backup = $this->path( $attachment_id );
		if ( null === $backup ) {
			return false;
		}

		$is_image = str_starts_with( (string) get_post_mime_type( $attachment_id ), 'image/' );
		// For big images WordPress serves a "-scaled" copy; the watermark was
		// applied to the original upload before that copy was made.
		$target = $is_image ? wp_get_original_image_path( $attachment_id ) : get_attached_file( $attachment_id );
		if ( ! is_string( $target ) || '' === $target || ! Filesystem::copy( $backup, $target ) ) {
			return false;
		}

		if ( ! function_exists( 'wp_generate_attachment_metadata' ) ) {
			require_once ABSPATH . 'wp-admin/includes/image.php';
		}
		$meta = wp_generate_attachment_metadata( $attachment_id, $target );
		if ( is_array( $meta ) && [] !== $meta ) {
			wp_update_attachment_metadata( $attachment_id, $meta );
		}

		( new GalleryAssetService() )->purge( $attachment_id );
		$this->delete( $attachment_id );
		return true;
	}

	/** Remove the clean original and its record. */
	public function delete( int $attachment_id ): void {
		$path = $this->path( $attachment_id );
		if ( null !== $path ) {
			Filesystem::delete( $path );
		}
		delete_post_meta( $attachment_id, self::META );
	}

	/**
	 * Rename every 1.0.x backup ("<attachment id>.<ext>") to a random name,
	 * once per site.
	 */
	public static function rename_legacy_backups(): void {
		if ( get_option( self::MIGRATED_OPTION ) ) {
			return;
		}
		$files = glob( trailingslashit( self::dir() ) . '*' );
		$self  = new self();
		foreach ( is_array( $files ) ? $files : [] as $file ) {
			if ( preg_match( '/^(\d+)\.[A-Za-z0-9]+$/', basename( $file ), $m ) ) {
				$self->adopt_legacy( (int) $m[1] );
			}
		}
		update_option( self::MIGRATED_OPTION, 1, false );
	}

	/** Find a 1.0.x backup for $attachment_id and give it a random name. */
	private function adopt_legacy( int $attachment_id ): ?string {
		if ( $attachment_id <= 0 ) {
			return null;
		}
		$found = glob( trailingslashit( self::dir() ) . $attachment_id . '.*' );
		foreach ( is_array( $found ) ? $found : [] as $old ) {
			if ( ! preg_match( '/^\d+\.[A-Za-z0-9]+$/', basename( $old ) ) ) {
				continue;
			}
			$name = self::random_name( $old );
			$new  = trailingslashit( self::dir() ) . $name;
			if ( ! Filesystem::move( $old, $new ) ) {
				// Could not rename: keep using the old name rather than lose it.
				if ( ! is_readable( $old ) ) {
					return null;
				}
				update_post_meta( $attachment_id, self::META, basename( $old ) );
				return $old;
			}
			update_post_meta( $attachment_id, self::META, $name );
			return $new;
		}
		return null;
	}

	private static function random_name( string $file ): string {
		$ext = strtolower( (string) pathinfo( $file, PATHINFO_EXTENSION ) );
		return bin2hex( random_bytes( 16 ) ) . ( '' !== $ext ? '.' . $ext : '' );
	}
}
