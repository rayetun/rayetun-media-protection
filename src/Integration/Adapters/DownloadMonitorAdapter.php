<?php
/**
 * Download Monitor integration.
 *
 * Hooks `dlm_file_path`, the filter Download Monitor applies to the local path
 * of the file version it is about to stream. Download Monitor has no inherent
 * buyer identity, so the Context is built from the current logged-in user
 * (email/id) when available.
 *
 * @package Rayetun\MarkGuard
 */

declare( strict_types=1 );

namespace Rayetun\MarkGuard\Integration\Adapters;

use Rayetun\MarkGuard\Integration\Contracts\Integration;
use Rayetun\MarkGuard\Integration\PersonalizedFileService;
use Rayetun\MarkGuard\Watermark\Context;

defined( 'ABSPATH' ) || exit;

final class DownloadMonitorAdapter implements Integration {

	public function __construct(
		private readonly PersonalizedFileService $service
	) {}

	public function id(): string {
		return 'download-monitor';
	}

	public function label(): string {
		return 'Download Monitor';
	}

	public function is_active(): bool {
		return class_exists( 'WP_DLM' ) || function_exists( 'download_monitor' );
	}

	public function register_hooks(): void {
		add_filter( 'dlm_file_path', [ $this, 'personalize_path' ], 20, 3 );
	}

	/**
	 * @param string $file_path   Path of the file version being served.
	 * @param bool   $remote_file Whether Download Monitor treats it as a remote URL.
	 * @param mixed  $download    DLM_Download.
	 */
	public function personalize_path( $file_path, $remote_file = false, $download = null ): string {
		$file_path = (string) $file_path;

		// A remote file is fetched by URL, and a redirect-only download sends the
		// browser to the file itself: neither can be swapped for a local copy.
		if ( $remote_file || $this->is_redirect( $download ) ) {
			return $file_path;
		}

		$email   = null;
		$user_id = get_current_user_id();
		if ( $user_id > 0 ) {
			$user = wp_get_current_user();
			if ( $user instanceof \WP_User && '' !== $user->user_email ) {
				$email = $user->user_email;
			}
		}

		$context = new Context(
			user_id: $user_id,
			user_email: $email
		);

		$personalized = $this->service->personalize( $file_path, $context );

		if ( $personalized !== $file_path ) {
			// The watermarked copy is deleted when the request ends, so PHP must
			// stream it. Handing it to the web server (X-Sendfile, X-Accel-Redirect)
			// would serve it after it is gone.
			add_filter( 'dlm_x_sendfile', '__return_false', 99 );
		}

		return $personalized;
	}

	/**
	 * Mirrors Download Monitor's own redirect check.
	 *
	 * @param mixed $download DLM_Download.
	 */
	private function is_redirect( $download ): bool {
		if ( ! is_object( $download ) ) {
			return false;
		}
		if ( method_exists( $download, 'is_redirect_only' ) && $download->is_redirect_only() ) {
			return true;
		}
		$version = method_exists( $download, 'get_version' ) ? $download->get_version() : null;
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Download Monitor's own filter, read the same way it does.
		return (bool) apply_filters( 'dlm_do_not_force', false, $download, $version );
	}
}
