<?php
/**
 * Dashboard REST controller: stats, switch status, system check, and the
 * guided setup ("What would you like to do?").
 *
 * @package Rayetun\MarkGuard
 */

declare( strict_types=1 );

namespace Rayetun\MarkGuard\Admin\Rest;

use Rayetun\MarkGuard\Database\Schema;
use Rayetun\MarkGuard\Plugin;
use Rayetun\MarkGuard\Storage\Backends\LocalBackend;
use Rayetun\MarkGuard\Storage\FolderExposureCheck;
use Rayetun\MarkGuard\Support\FeatureFlags;
use Rayetun\MarkGuard\Integration\WatermarkSettings;
use Rayetun\MarkGuard\Support\ImagickDetector;
use Rayetun\MarkGuard\Watermark\PresetRepository;
use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

final class DashboardController extends AbstractController {

	public function register_routes(): void {
		register_rest_route(
			self::NAMESPACE,
			'/dashboard',
			[
				'methods'             => 'GET',
				'callback'            => [ $this, 'get' ],
				'permission_callback' => [ $this, 'can_manage' ],
			]
		);

		register_rest_route(
			self::NAMESPACE,
			'/dashboard/folder-check',
			[
				'methods'             => 'POST',
				'callback'            => [ $this, 'recheck_folder' ],
				'permission_callback' => [ $this, 'can_manage' ],
			]
		);

		register_rest_route(
			self::NAMESPACE,
			'/setup',
			[
				'methods'             => 'POST',
				'callback'            => [ $this, 'setup' ],
				'permission_callback' => [ $this, 'can_manage' ],
				'args'                => [
					'goals' => [
						'type'     => 'array',
						'required' => true,
						'items'    => [
							'type' => 'string',
							'enum' => self::GOALS,
						],
					],
				],
			]
		);
	}

	private const GOALS = [ 'images', 'files', 'store', 'gallery' ];

	public function get(): WP_REST_Response {
		$features  = ( new FeatureFlags() )->all();
		$repo      = new PresetRepository();
		$default   = $repo->effective_default();
		$dismissed = (bool) get_user_meta( get_current_user_id(), 'markguard_onboarding_dismissed', true );

		return new WP_REST_Response(
			[
				'stats'        => $this->stats(),
				'health'       => $this->health(),
				'features'     => $features,
				'integrations' => Plugin::instance()->adapter_registry()->active_ids(),
				'stores'       => $this->active_store_labels(),
				'watermark'    => [
					'count'       => $repo->count(),
					'defaultName' => null !== $default ? $default->name : '',
				],
				// Offer the guided setup until it is finished or skipped. Sites
				// that were already set up before it existed don't get it.
				'setup'        => [
					'done' => $dismissed || ( null !== $default && in_array( true, $features, true ) ),
				],
			],
			200
		);
	}

	/** Run the private-folder check again and return the refreshed system check. */
	public function recheck_folder(): WP_REST_Response {
		( new FolderExposureCheck() )->run();
		return new WP_REST_Response( [ 'health' => $this->health() ], 200 );
	}

	/**
	 * Switch on what each chosen goal needs and report back, in plain words,
	 * what is now happening and what to do next.
	 */
	public function setup( WP_REST_Request $request ): WP_REST_Response {
		$goals = array_values( array_intersect( self::GOALS, array_map( 'strval', (array) $request->get_param( 'goals' ) ) ) );
		$flags = new FeatureFlags();
		$out   = [];

		// 1. One watermark everything can use. Download goals stamp who
		//    downloaded it; on uploads those parts are left out automatically.
		$repo    = new PresetRepository();
		$default = $repo->effective_default();
		if ( null === $default ) {
			$personal = (bool) array_intersect( [ 'files', 'store' ], $goals );
			$id       = $repo->create(
				__( 'My watermark', 'rayetun-media-protection' ),
				[
					'type'      => 'text',
					'text'      => $personal ? '© {site} · {user_email} · {date}' : '© {site}',
					'position'  => 'bottom-right',
					'opacity'   => 70,
					'fontSize'  => 28,
					'fontColor' => '#FFFFFF',
				],
				true
			);
			$default = $id > 0 ? $repo->find( $id ) : null;
			$out[]   = $this->result(
				__( 'Created a starter watermark', 'rayetun-media-protection' ),
				$personal
					? __( 'It shows your site name, and on downloads also who downloaded the file and when.', 'rayetun-media-protection' )
					: __( 'It shows © and your site name in the bottom-right corner.', 'rayetun-media-protection' ),
				[ 'label' => __( 'Change how it looks', 'rayetun-media-protection' ), 'route' => 'watermarks' ]
			);
		} else {
			$out[] = $this->result(
				/* translators: %s: watermark name */
				sprintf( __( 'Using your watermark “%s”', 'rayetun-media-protection' ), $default->name ),
				'',
				[ 'label' => __( 'Change how it looks', 'rayetun-media-protection' ), 'route' => 'watermarks' ]
			);
		}

		if ( in_array( 'images', $goals, true ) ) {
			$flags->set( FeatureFlags::AUTO_WATERMARK, true );
			$out[] = $this->result(
				__( 'New images and PDFs you upload will be watermarked', 'rayetun-media-protection' ),
				__( 'Files already in your Media Library are not changed. A clean backup of each new upload is kept.', 'rayetun-media-protection' )
			);
		}

		if ( in_array( 'files', $goals, true ) ) {
			$flags->set( FeatureFlags::PROTECTED_WATERMARK, true );
			$out[] = $this->result(
				__( 'Secure downloads will be stamped with who downloaded them', 'rayetun-media-protection' ),
				__( 'Next: protect a file and share its secure link, or add a Protected Download block to a page.', 'rayetun-media-protection' ),
				[ 'label' => __( 'Protect a file', 'rayetun-media-protection' ), 'route' => 'files' ]
			);
		}

		if ( in_array( 'store', $goals, true ) ) {
			( new WatermarkSettings() )->set_enabled( true );
			$stores = $this->active_store_labels();
			$out[]  = [] === $stores
				? $this->result(
					__( 'Store watermarking is switched on, but no store plugin is active', 'rayetun-media-protection' ),
					__( 'It starts working as soon as WooCommerce, Easy Digital Downloads or Download Monitor is active.', 'rayetun-media-protection' ),
					[ 'label' => __( 'Store settings', 'rayetun-media-protection' ), 'route' => 'settings', 'tab' => 'store' ],
					'warn'
				)
				: $this->result(
					/* translators: %s: list of store plugins */
					sprintf( __( 'Files sold through %s will be stamped for each buyer', 'rayetun-media-protection' ), implode( ', ', $stores ) ),
					__( 'Works for images and PDFs. Other file types are delivered unchanged.', 'rayetun-media-protection' ),
					[ 'label' => __( 'Store settings', 'rayetun-media-protection' ), 'route' => 'settings', 'tab' => 'store' ]
				);
		}

		if ( in_array( 'gallery', $goals, true ) ) {
			$page_id = wp_insert_post(
				[
					'post_type'    => 'page',
					'post_status'  => 'draft',
					'post_title'   => __( 'Photo gallery', 'rayetun-media-protection' ),
					'post_content' => '<!-- wp:markguard/protected-gallery /-->',
				],
				true
			);
			$out[] = is_wp_error( $page_id )
				? $this->result(
					__( 'Add a Protected Gallery block to any page', 'rayetun-media-protection' ),
					__( 'In the block editor, search for “Protected Gallery” and choose your photos.', 'rayetun-media-protection' ),
					null,
					'warn'
				)
				: $this->result(
					__( 'Made a draft page with a protected gallery', 'rayetun-media-protection' ),
					__( 'Open it, choose your photos, then publish when you are ready.', 'rayetun-media-protection' ),
					[
						'label' => __( 'Open the draft page', 'rayetun-media-protection' ),
						'href'  => (string) get_edit_post_link( (int) $page_id, 'raw' ),
					]
				);
		}

		update_user_meta( get_current_user_id(), 'markguard_onboarding_dismissed', 1 );

		return new WP_REST_Response( [ 'results' => $out ], 200 );
	}

	/**
	 * @param array<string, string>|null $link
	 * @return array<string, mixed>
	 */
	private function result( string $label, string $detail = '', ?array $link = null, string $tone = 'ok' ): array {
		return [
			'label'  => $label,
			'detail' => $detail,
			'link'   => $link,
			'tone'   => $tone,
		];
	}

	/** @return string[] */
	private function active_store_labels(): array {
		$labels = [];
		foreach ( Plugin::instance()->adapter_registry()->all() as $adapter ) {
			if ( $adapter->is_active() ) {
				$labels[] = $adapter->label();
			}
		}
		return $labels;
	}

	/** @return array<string, int> */
	private function stats(): array {
		global $wpdb;
		$files = Schema::files_table();
		$log   = Schema::log_table();
		$since = gmdate( 'Y-m-d H:i:s', time() - 7 * DAY_IN_SECONDS );

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Table names from trusted $wpdb->prefix.
		$protected = (int) $wpdb->get_var( "SELECT COUNT(*) FROM `{$files}`" );
		$served    = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM `{$log}` WHERE event = 'served' AND created_at >= %s", $since ) );
		$blocked   = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM `{$log}` WHERE event IN ('denied','expired') AND created_at >= %s", $since ) );
		// phpcs:enable

		return [
			'protectedFiles' => $protected,
			'served7d'       => $served,
			'blocked7d'      => $blocked,
			'presets'        => ( new PresetRepository() )->count(),
		];
	}

	/** @return array<int, array{id:string,label:string,status:string,detail:string}> */
	private function health(): array {
		$root     = LocalBackend::protected_root();
		$writable = wp_is_writable( $root );
		$imagick  = ImagickDetector::is_available();
		$gd       = extension_loaded( 'gd' );
		$tcpdf    = class_exists( '\\setasign\\Fpdi\\Tcpdf\\Fpdi' );
		$cron     = (bool) wp_next_scheduled( Plugin::GC_CRON_HOOK );

		$ready = __( 'Ready', 'rayetun-media-protection' );
		return [
			$this->row(
				'image-engine',
				__( 'Watermarking images', 'rayetun-media-protection' ),
				$imagick || $gd,
				/* translators: %s: name of the image library, e.g. Imagick */
				$imagick || $gd ? sprintf( __( 'Ready (%s)', 'rayetun-media-protection' ), $imagick ? 'Imagick' : 'GD' ) : __( 'Your server has no image library. Ask your host to enable Imagick or GD.', 'rayetun-media-protection' )
			),
			$this->row( 'pdf-engine', __( 'Watermarking PDFs', 'rayetun-media-protection' ), $tcpdf, $tcpdf ? $ready : __( 'Not available. Try reinstalling the plugin.', 'rayetun-media-protection' ) ),
			$this->row( 'storage', __( 'Private file storage', 'rayetun-media-protection' ), $writable, $writable ? $ready : __( 'The uploads folder cannot be written to. Ask your host to check folder permissions.', 'rayetun-media-protection' ) ),
			$this->folder_row(),
			$this->row( 'cron', __( 'Clearing temporary files', 'rayetun-media-protection' ), $cron, $cron ? __( 'Runs daily', 'rayetun-media-protection' ) : __( 'Not scheduled. Deactivate and reactivate the plugin to fix this.', 'rayetun-media-protection' ) ),
		];
	}

	/**
	 * Whether files in the private folder can be opened directly by address.
	 *
	 * @return array{id:string,label:string,status:string,detail:string,fix?:string,recheck?:bool}
	 */
	private function folder_row(): array {
		$check  = new FolderExposureCheck();
		$result = $check->result();
		$label  = __( 'Private folder locked', 'rayetun-media-protection' );

		if ( FolderExposureCheck::BLOCKED === $result['status'] ) {
			return $this->row( 'folder', $label, true, __( 'Files cannot be opened directly', 'rayetun-media-protection' ) );
		}

		$row = $this->row(
			'folder',
			$label,
			false,
			FolderExposureCheck::EXPOSED === $result['status']
				? __( 'Anyone with a file’s exact address can open it, because your server ignores the folder’s rules. This is usual on Nginx. Add this line to your site’s server block (or ask your host to), then check again:', 'rayetun-media-protection' )
				: __( 'Could not check, because your site did not answer a test request from itself. If your server runs Nginx, add this line to your site’s server block to be safe:', 'rayetun-media-protection' )
		);
		$row['fix']     = $check->nginx_rule();
		$row['recheck'] = true;
		return $row;
	}

	/** @return array{id:string,label:string,status:string,detail:string} */
	private function row( string $id, string $label, bool $ok, string $detail ): array {
		return [
			'id'     => $id,
			'label'  => $label,
			'status' => $ok ? 'ok' : 'warn',
			'detail' => $detail,
		];
	}
}
