<?php
/**
 * Media Library integration: a "Protected" status column and per-item
 * Protect / Unprotect / Restore original actions.
 *
 * Protect moves the file into protected storage; Unprotect moves it back to its
 * original library location. Restore original puts back the clean copy of an
 * upload that was watermarked on upload. All are guarded by capability + nonce
 * and run via admin-post (no JavaScript required).
 *
 * @package Rayetun\MarkGuard
 */

declare( strict_types=1 );

namespace Rayetun\MarkGuard\Media;

use Rayetun\MarkGuard\Access\AccessPolicy;
use Rayetun\MarkGuard\Plugin;
use Rayetun\MarkGuard\Support\Capabilities;
use Rayetun\MarkGuard\Support\Filesystem;

defined( 'ABSPATH' ) || exit;

final class MediaActions {

	private const PROTECT_ACTION   = 'markguard_protect_attachment';
	private const UNPROTECT_ACTION = 'markguard_unprotect_attachment';
	private const RESTORE_ACTION   = 'markguard_restore_original';
	private const NOTICE_ARG       = 'markguard_restored';

	public function register(): void {
		add_filter( 'media_row_actions', [ $this, 'row_actions' ], 10, 2 );
		add_filter( 'manage_media_columns', [ $this, 'add_column' ] );
		add_action( 'manage_media_custom_column', [ $this, 'render_column' ], 10, 2 );
		add_filter( 'attachment_fields_to_edit', [ $this, 'attachment_fields' ], 10, 2 );
		add_action( 'admin_post_' . self::PROTECT_ACTION, [ $this, 'handle_protect' ] );
		add_action( 'admin_post_' . self::UNPROTECT_ACTION, [ $this, 'handle_unprotect' ] );
		add_action( 'admin_post_' . self::RESTORE_ACTION, [ $this, 'handle_restore' ] );
		add_action( 'admin_notices', [ $this, 'restore_notice' ] );
	}

	/** The "Protect" or "Unprotect" link for an attachment. */
	private function protect_link( int $attachment_id, bool $protected ): string {
		return sprintf(
			'<a href="%1$s">%2$s</a>',
			esc_url( $this->action_url( $protected ? self::UNPROTECT_ACTION : self::PROTECT_ACTION, $attachment_id ) ),
			$protected
				? esc_html__( 'Unprotect', 'rayetun-media-protection' )
				: esc_html__( 'Protect with Media Protection', 'rayetun-media-protection' )
		);
	}

	/** The "Restore original" link, or '' when there is nothing to restore. */
	private function restore_link( int $attachment_id ): string {
		if ( ! current_user_can( Capabilities::MANAGE ) || ! ( new OriginalBackup() )->exists( $attachment_id ) ) {
			return '';
		}
		return sprintf(
			'<a href="%1$s">%2$s</a>',
			esc_url( $this->action_url( self::RESTORE_ACTION, $attachment_id ) ),
			esc_html__( 'Restore original', 'rayetun-media-protection' )
		);
	}

	/**
	 * Protect / Unprotect, and Restore original for watermarked uploads, in
	 * the attachment details (grid view and the edit screen). Row actions only
	 * appear in list view.
	 *
	 * @param array<string, mixed> $fields
	 * @param \WP_Post             $post
	 * @return array<string, mixed>
	 */
	public function attachment_fields( array $fields, $post ): array {
		if ( ! current_user_can( Capabilities::MANAGE ) ) {
			return $fields;
		}
		$id        = (int) $post->ID;
		$protected = null !== Plugin::instance()->protected_file_repository()->find_by_attachment( $id );

		$fields['markguard_protection'] = [
			'label' => __( 'Protection', 'rayetun-media-protection' ),
			'input' => 'html',
			'html'  => '<p style="margin-top:6px">'
				. ( $protected
					? esc_html__( 'Protected. Only sent through a checked download link.', 'rayetun-media-protection' )
					: esc_html__( 'Not protected. Anyone with the file link can open it.', 'rayetun-media-protection' ) )
				. '</p><p>' . $this->protect_link( $id, $protected ) . '</p>',
		];

		$link = $this->restore_link( $id );
		if ( '' === $link ) {
			return $fields;
		}
		$fields['markguard_original'] = [
			'label' => __( 'Watermark', 'rayetun-media-protection' ),
			'input' => 'html',
			'html'  => '<p style="margin-top:6px">' . esc_html__( 'Watermarked on upload. The original is kept in private storage.', 'rayetun-media-protection' ) . '</p><p>' . $link . '</p>',
		];
		return $fields;
	}

	public function handle_restore(): void {
		$attachment_id = $this->validate_request( self::RESTORE_ACTION );

		// First visit: ask. The "yes" link carries the same nonce plus confirm=1.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce checked in validate_request().
		if ( empty( $_GET['confirm'] ) ) {
			$referer = wp_get_referer();
			$back    = $referer ? $referer : admin_url( 'upload.php' );
			$yes     = add_query_arg( 'confirm', '1', $this->action_url( self::RESTORE_ACTION, $attachment_id ) );
			$yes     = add_query_arg( '_wp_http_referer', rawurlencode( $back ), $yes );
			wp_die(
				'<h1>' . esc_html__( 'Restore the original?', 'rayetun-media-protection' ) . '</h1>'
				. '<p>' . sprintf(
					/* translators: %s: file name */
					esc_html__( '“%s” goes back to how it was uploaded, without the watermark. Its image sizes are rebuilt from the original. This cannot be undone.', 'rayetun-media-protection' ),
					esc_html( get_the_title( $attachment_id ) )
				) . '</p>'
				. '<p><a class="button button-primary" href="' . esc_url( $yes ) . '">' . esc_html__( 'Yes, restore the original', 'rayetun-media-protection' ) . '</a> '
				. '<a class="button" href="' . esc_url( $back ) . '">' . esc_html__( 'Cancel', 'rayetun-media-protection' ) . '</a></p>',
				esc_html__( 'Restore the original?', 'rayetun-media-protection' ),
				[ 'response' => 200 ]
			);
		}

		$ok = ( new OriginalBackup() )->restore( $attachment_id );
		$this->redirect_back( [ self::NOTICE_ARG => $ok ? '1' : '0' ] );
	}

	public function restore_notice(): void {
		// Read-only display flag set by our own redirect; the action itself was nonce-checked.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! isset( $_GET[ self::NOTICE_ARG ] ) || ! current_user_can( Capabilities::MANAGE ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$ok = '1' === sanitize_key( wp_unslash( $_GET[ self::NOTICE_ARG ] ) );
		printf(
			'<div class="notice %1$s is-dismissible"><p>%2$s</p></div>',
			$ok ? 'notice-success' : 'notice-error',
			$ok
				? esc_html__( 'The original is back, without the watermark.', 'rayetun-media-protection' )
				: esc_html__( 'The original could not be restored. It may have been removed, or the uploads folder is not writable.', 'rayetun-media-protection' )
		);
	}

	/**
	 * @param array<string, string> $actions
	 * @param \WP_Post               $post
	 * @return array<string, string>
	 */
	public function row_actions( array $actions, $post ): array {
		if ( ! current_user_can( Capabilities::MANAGE ) ) {
			return $actions;
		}
		$repo      = Plugin::instance()->protected_file_repository();
		$protected = null !== $repo->find_by_attachment( (int) $post->ID );

		$actions[ $protected ? 'markguard_unprotect' : 'markguard_protect' ] = $this->protect_link( (int) $post->ID, $protected );
		$restore = $this->restore_link( (int) $post->ID );
		if ( '' !== $restore ) {
			$actions['markguard_restore'] = $restore;
		}
		return $actions;
	}

	/**
	 * @param array<string, string> $columns
	 * @return array<string, string>
	 */
	public function add_column( array $columns ): array {
		$columns['rayetun-media-protection'] = __( 'RayEtun Media Protection', 'rayetun-media-protection' );
		return $columns;
	}

	public function render_column( string $column, int $attachment_id ): void {
		if ( 'rayetun-media-protection' !== $column ) {
			return;
		}
		$protected = null !== Plugin::instance()->protected_file_repository()->find_by_attachment( $attachment_id );
		if ( $protected ) {
			echo '<span style="color:#059669;font-weight:600;">' . esc_html__( 'Protected', 'rayetun-media-protection' ) . '</span>';
		} else {
			echo '<span style="color:#94a3b8;">' . esc_html__( '—', 'rayetun-media-protection' ) . '</span>';
		}
	}

	public function handle_protect(): void {
		$attachment_id = $this->validate_request( self::PROTECT_ACTION );

		$file = get_attached_file( $attachment_id );
		if ( is_string( $file ) && is_readable( $file ) ) {
			$plugin  = Plugin::instance();
			$repo    = $plugin->protected_file_repository();
			if ( null === $repo->find_by_attachment( $attachment_id ) ) {
				$backend = $plugin->storage_backend( 'local' );
				$key     = bin2hex( random_bytes( 16 ) );
				$storage = $backend->store( $file, $key );
				if ( null !== $storage ) {
					$repo->insert(
						$attachment_id,
						$key,
						$storage,
						basename( $file ),
						$backend->id(),
						(string) ( get_post_mime_type( $attachment_id ) ?: 'application/octet-stream' ),
						(int) ( @filesize( $storage ) ?: 0 ), // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Best-effort size.
						new AccessPolicy(),
						0
					);
				}
			}
		}

		$this->redirect_back();
	}

	public function handle_unprotect(): void {
		$attachment_id = $this->validate_request( self::UNPROTECT_ACTION );

		$plugin = Plugin::instance();
		$repo   = $plugin->protected_file_repository();
		$file   = $repo->find_by_attachment( $attachment_id );
		if ( null !== $file ) {
			$destination = get_attached_file( $attachment_id );
			if ( is_string( $destination ) && '' !== $destination ) {
				Filesystem::move( $file->storage_path, $destination );
			} else {
				$plugin->storage_backend( $file->backend )->delete( $file->storage_path );
			}
			$repo->delete( $file->id );
		}

		$this->redirect_back();
	}

	private function validate_request( string $action ): int {
		if ( ! current_user_can( Capabilities::MANAGE ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'rayetun-media-protection' ), 403 );
		}
		$attachment_id = isset( $_GET['attachment'] ) ? absint( wp_unslash( $_GET['attachment'] ) ) : 0;
		check_admin_referer( $action . '_' . $attachment_id );
		return $attachment_id;
	}

	private function action_url( string $action, int $attachment_id ): string {
		return wp_nonce_url(
			admin_url( 'admin-post.php?action=' . $action . '&attachment=' . $attachment_id ),
			$action . '_' . $attachment_id
		);
	}

	/** @param array<string, string> $args Query args to add (e.g. a notice flag). */
	private function redirect_back( array $args = [] ): void {
		$referer = wp_get_referer();
		$url     = remove_query_arg( self::NOTICE_ARG, $referer ? $referer : admin_url( 'upload.php' ) );
		wp_safe_redirect( [] === $args ? $url : add_query_arg( $args, $url ) );
		exit;
	}
}
