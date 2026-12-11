<?php
/**
 * Checks whether the private folder can be opened directly from the web.
 *
 * Apache, LiteSpeed and IIS honour the deny rules written into the folder.
 * Nginx ignores them, so on Nginx a stored file loads for anyone who has its
 * address. This check writes a small test file with a random name into the
 * folder, asks the site to fetch it over HTTP, and deletes it again:
 *
 *  - the test file comes back:  "exposed", the folder needs a server rule;
 *  - 403 / 404 / other content: "blocked", the folder is locked;
 *  - no answer, 401, 5xx …:     "unknown", the site could not reach itself.
 *
 * The result is saved and refreshed daily by the cleanup cron, or on demand
 * from the dashboard.
 *
 * @package Rayetun\MarkGuard
 */

declare( strict_types=1 );

namespace Rayetun\MarkGuard\Storage;

use Rayetun\MarkGuard\Storage\Backends\LocalBackend;
use Rayetun\MarkGuard\Support\Filesystem;

defined( 'ABSPATH' ) || exit;

final class FolderExposureCheck {

	public const OPTION = 'markguard_folder_check';

	public const BLOCKED = 'blocked';
	public const EXPOSED = 'exposed';
	public const UNKNOWN = 'unknown';

	/**
	 * The saved result, or a fresh one when it is missing or older than a day.
	 *
	 * @return array{status:string, checked_at:int}
	 */
	public function result(): array {
		$last = $this->last();
		if ( $last['checked_at'] > 0 && ( time() - $last['checked_at'] ) < DAY_IN_SECONDS ) {
			return $last;
		}
		return $this->run();
	}

	/** @return array{status:string, checked_at:int} */
	public function last(): array {
		$stored = get_option( self::OPTION, [] );
		$status = is_array( $stored ) ? (string) ( $stored['status'] ?? '' ) : '';
		return [
			'status'     => in_array( $status, [ self::BLOCKED, self::EXPOSED, self::UNKNOWN ], true ) ? $status : self::UNKNOWN,
			'checked_at' => is_array( $stored ) ? (int) ( $stored['checked_at'] ?? 0 ) : 0,
		];
	}

	/**
	 * Run the check now and save the result.
	 *
	 * @return array{status:string, checked_at:int}
	 */
	public function run(): array {
		$token  = bin2hex( random_bytes( 16 ) );
		$name   = 'mg-check-' . $token . '.pdf'; // Same kind of file the folder really holds.
		$path   = trailingslashit( LocalBackend::protected_root() ) . $name;
		$status = self::UNKNOWN;

		if ( Filesystem::put_contents( $path, $token ) ) {
			$response = wp_remote_get(
				$this->folder_url() . $name,
				[
					'timeout'     => 5,
					'redirection' => 0,
					// A request from the site to itself, verified the way WordPress's
					// own loopback checks do.
					// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core filter.
					'sslverify'   => apply_filters( 'https_local_ssl_verify', false ),
					'headers'     => [ 'Cache-Control' => 'no-cache' ],
				]
			);
			Filesystem::delete( $path );
			$status = $this->classify( $response, $token );
		}

		$result = [
			'status'     => $status,
			'checked_at' => time(),
		];
		update_option( self::OPTION, $result, false );
		return $result;
	}

	/** Cron callback: refresh the saved result. */
	public static function refresh(): void {
		( new self() )->run();
	}

	/**
	 * The Nginx rule that locks the folder, using this site's real path.
	 */
	public function nginx_rule(): string {
		$path = (string) wp_parse_url( $this->folder_url(), PHP_URL_PATH );
		return 'location ^~ ' . $path . ' { deny all; }';
	}

	private function folder_url(): string {
		$uploads = wp_upload_dir();
		return trailingslashit( set_url_scheme( (string) $uploads['baseurl'] ) ) . 'markguard-protected/';
	}

	/**
	 * @param array<string, mixed>|\WP_Error $response
	 */
	private function classify( $response, string $token ): string {
		if ( is_wp_error( $response ) ) {
			return self::UNKNOWN;
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( 200 === $code ) {
			// Only our own test file proves the folder is open. Any other page
			// (a theme's "not found" page sent with 200) means it was not served.
			return trim( (string) wp_remote_retrieve_body( $response ) ) === $token ? self::EXPOSED : self::BLOCKED;
		}
		if ( in_array( $code, [ 403, 404, 410 ], true ) ) {
			return self::BLOCKED;
		}
		return self::UNKNOWN; // 401 (password-protected staging), 5xx, redirects …
	}
}
