<?php
/**
 * Demo seed for RayEtun Media Protection.
 *
 * One file, two targets:
 *  - the WordPress.org Live Preview (Playground blueprint runPHP step), and
 *  - the public demo site, through the small setup plugin beside this file.
 *
 * Idempotent, guarded on the plugin's own classes, never fatal. Uses the
 * plugin's own repositories and services so the demo matches real use.
 *
 * Not shipped in the plugin: /tools is in .distignore.
 */

if ( ! defined( 'ABSPATH' ) ) {
	require_once '/wordpress/wp-load.php';
}

/**
 * The photos used in the gallery. CC0, WordPress Photo Directory.
 *
 * @return array<string, array{url:string, title:string, alt:string, tags:array<int,string>, rgb:array<int,int>}>
 */
function rmp_demo_photos(): array {
	return [
		'pasture' => [
			'url'   => 'https://pd.w.org/2026/12/7926b18d201246e41.52030520-1536x717.jpeg',
			'title' => 'Hillside pasture',
			'alt'   => 'Green hillside pasture with grazing cattle and a mountain under a blue sky',
			'tags'  => [ 'Mountains' ],
			'rgb'   => [ 74, 128, 60 ],
		],
		'coast'   => [
			'url'   => 'https://pd.w.org/2026/12/4786b18cb2ac842b2.27791328-1536x717.jpeg',
			'title' => 'Rocky coast',
			'alt'   => 'Blue sea breaking over dark rocks along a rocky coastline',
			'tags'  => [ 'Coast' ],
			'rgb'   => [ 28, 92, 150 ],
		],
		'lake'    => [
			'url'   => 'https://pd.w.org/2026/12/726b0e4faec94741.23202927-1536x1152.jpg',
			'title' => 'Crater lake',
			'alt'   => 'A dark crater lake surrounded by dense green forest',
			'tags'  => [ 'Mountains', 'Nature' ],
			'rgb'   => [ 40, 86, 60 ],
		],
		'butterfly' => [
			'url'   => 'https://pd.w.org/2026/12/6226b164000e97884.13636189-1536x1024.jpg',
			'title' => 'Butterfly on lilac flowers',
			'alt'   => 'A black and yellow butterfly feeding on lilac flowers among green leaves',
			'tags'  => [ 'Nature' ],
			'rgb'   => [ 96, 140, 70 ],
		],
		'tea'     => [
			'url'   => 'https://pd.w.org/2026/12/3166b18119d92ee77.24262023-1536x1152.jpg',
			'title' => 'Path through tea fields',
			'alt'   => 'A dirt path through rows of tea bushes with hills behind',
			'tags'  => [ 'Mountains', 'Nature' ],
			'rgb'   => [ 88, 130, 90 ],
		],
		'beach'   => [
			'url'   => 'https://pd.w.org/2026/12/5606b166600a18d17.89533297-1536x1024.jpg',
			'title' => 'Driftwood beach',
			'alt'   => 'A fallen tree lying on a sandy beach beside turquoise water',
			'tags'  => [ 'Coast' ],
			'rgb'   => [ 30, 140, 150 ],
		],
	];
}

/**
 * Add a file to the Media Library from a local path. Returns the attachment id or 0.
 *
 * @param array<string, mixed> $post
 */
function rmp_demo_attach( string $tmp, string $name, array $post ): int {
	$file = [
		'name'     => $name,
		'tmp_name' => $tmp,
	];
	$id = media_handle_sideload( $file, 0, null, $post );
	if ( is_wp_error( $id ) ) {
		@unlink( $tmp ); // phpcs:ignore
		return 0;
	}
	return (int) $id;
}

/** A plain coloured image with a label, used when a photo cannot be downloaded. */
function rmp_demo_fallback_image( string $label, array $rgb, int $w, int $h ): string {
	if ( ! function_exists( 'imagecreatetruecolor' ) ) {
		return '';
	}
	$path = wp_tempnam( 'rmp-demo.jpg' );
	$im   = imagecreatetruecolor( $w, $h );
	imagefilledrectangle( $im, 0, 0, $w, $h, imagecolorallocate( $im, $rgb[0], $rgb[1], $rgb[2] ) );
	imagestring( $im, 5, 24, $h - 44, $label, imagecolorallocate( $im, 255, 255, 255 ) );
	imagejpeg( $im, $path, 82 );
	imagedestroy( $im );
	return $path;
}

/**
 * A sample PDF with a title and a few lines of text. Built with TCPDF (shipped
 * with the plugin) when available; otherwise a minimal PDF with a proper
 * cross-reference table, so the PDF watermark engine can read it.
 */
function rmp_demo_pdf( string $title, array $lines ): string {
	$path = wp_tempnam( 'rmp-demo.pdf' );
	if ( class_exists( 'TCPDF' ) ) {
		try {
			$pdf = new TCPDF( 'P', 'mm', 'A4', true, 'UTF-8' );
			$pdf->setPrintHeader( false );
			$pdf->setPrintFooter( false );
			$pdf->SetMargins( 22, 24, 22 );
			$pdf->SetCreator( 'Media Protection demo' );
			$pdf->SetTitle( $title );
			$pdf->AddPage();
			$pdf->SetFillColor( 6, 78, 59 );
			$pdf->Rect( 0, 0, 210, 14, 'F' );
			$pdf->SetTextColor( 6, 78, 59 );
			$pdf->SetFont( 'helvetica', 'B', 22 );
			$pdf->Cell( 0, 14, $title, 0, 1 );
			$pdf->Ln( 4 );
			$pdf->SetTextColor( 40, 48, 56 );
			$pdf->SetFont( 'helvetica', '', 12 );
			foreach ( $lines as $line ) {
				$pdf->MultiCell( 0, 8, '' === $line ? ' ' : $line, 0, 'L' );
			}
			$pdf->Ln( 6 );
			$pdf->SetFont( 'helvetica', 'I', 10 );
			$pdf->SetTextColor( 100, 116, 139 );
			$pdf->MultiCell( 0, 6, 'Northwind Studio is a fictional company. This file is a sample for the RayEtun Media Protection demo.', 0, 'L' );
			$pdf->Output( $path, 'F' );
			if ( @filesize( $path ) > 0 ) { // phpcs:ignore
				return $path;
			}
		} catch ( \Throwable $e ) {
			unset( $e );
		}
	}

	$esc  = static fn( string $s ): string => strtr( $s, [ '(' => '[', ')' => ']' ] );
	$body = 'BT /F1 24 Tf 64 760 Td (' . $esc( $title ) . ') Tj ET';
	$y    = 716;
	foreach ( $lines as $line ) {
		$body .= "\nBT /F1 13 Tf 64 " . $y . ' Td (' . $esc( $line ) . ') Tj ET';
		$y    -= 24;
	}
	$objects = [
		'<</Type/Catalog/Pages 2 0 R>>',
		'<</Type/Pages/Kids[3 0 R]/Count 1>>',
		'<</Type/Page/Parent 2 0 R/MediaBox[0 0 595 842]/Resources<</Font<</F1 4 0 R>>>>/Contents 5 0 R>>',
		'<</Type/Font/Subtype/Type1/BaseFont/Helvetica>>',
		'<</Length ' . strlen( $body ) . ">>stream\n" . $body . "\nendstream",
	];
	$raw     = "%PDF-1.4\n";
	$offsets = [];
	foreach ( $objects as $i => $obj ) {
		$offsets[] = strlen( $raw );
		$raw      .= ( $i + 1 ) . " 0 obj\n" . $obj . "\nendobj\n";
	}
	$xref = strlen( $raw );
	$raw .= "xref\n0 " . ( count( $objects ) + 1 ) . "\n0000000000 65535 f \n";
	foreach ( $offsets as $off ) {
		$raw .= sprintf( "%010d 00000 n \n", $off );
	}
	$raw .= 'trailer<</Size ' . ( count( $objects ) + 1 ) . "/Root 1 0 R>>\nstartxref\n" . $xref . "\n%%EOF\n";
	file_put_contents( $path, $raw ); // phpcs:ignore
	return $path;
}

/** Download a remote file to a temp path, or return '' on failure. */
function rmp_demo_download( string $url ): string {
	$tmp = download_url( $url, 30 );
	if ( is_wp_error( $tmp ) ) {
		return '';
	}
	if ( false === @wp_getimagesize( $tmp ) ) { // phpcs:ignore
		@unlink( $tmp ); // phpcs:ignore
		return '';
	}
	return $tmp;
}

/** Turn a dynamic block name + attributes into self-closing block markup. */
function rmp_demo_block( string $name, array $attrs ): string {
	return '<!-- wp:' . $name . ' ' . serialize_block_attributes( $attrs ) . ' /-->';
}

/**
 * Build the demo.
 *
 * @param bool $public True for the public demo site (anonymous visitors),
 *                     false for the Live Preview (a logged-in admin).
 */
function rmp_demo_build( bool $public ): void {
	if ( get_option( 'rmp_demo_seeded' ) ) {
		return;
	}
	$ns = 'Rayetun\\MarkGuard\\';
	foreach ( [ 'Plugin', 'Database\\Schema', 'Watermark\\PresetRepository', 'Access\\AccessPolicy', 'Access\\AccessPolicyRepository', 'Blocks\\ProtectedDownloadService', 'Support\\FeatureFlags' ] as $class ) {
		if ( ! class_exists( $ns . $class ) ) {
			return;
		}
	}

	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';

	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 300 ); // phpcs:ignore
	}

	// Act as the first administrator: runPHP has no logged-in user.
	$admins   = get_users( [ 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ] );
	$admin_id = (int) ( $admins[0] ?? 1 );
	wp_set_current_user( $admin_id );

	// The activation hook may not have run.
	\Rayetun\MarkGuard\Database\Schema::install();

	$https = static fn( string $url ): string => set_url_scheme( $url, 'https' );

	// 1. Watermarks. The default one stamps who downloaded a file; on photos
	//    and uploads the per-download parts are left out automatically.
	$presets = new \Rayetun\MarkGuard\Watermark\PresetRepository();
	if ( 0 === $presets->count() ) {
		$base = [
			'type'        => 'text',
			'overlayId'   => 0,
			'overlayPath' => '',
			'offsetX'     => 20,
			'offsetY'     => 20,
			'offsetUnit'  => 'px',
			'imageScale'  => 0.2,
		];
		$default = $presets->create(
			'Site watermark',
			$base + [
				'text'      => '© {site} · {user_email} · {date}',
				'position'  => 'bottom-right',
				'opacity'   => 75,
				'rotation'  => 0,
				'fontSize'  => 30,
				'fontColor' => '#FFFFFF',
			],
			true
		);
		$presets->create(
			'Proof stamp',
			$base + [
				'text'      => 'PROOF · {site}',
				'position'  => 'center',
				'opacity'   => 35,
				'rotation'  => -30,
				'fontSize'  => 72,
				'fontColor' => '#FFFFFF',
			],
			false
		);
		if ( $default > 0 ) {
			$presets->set_default( $default );
		}
	}

	// 2. Download rules.
	$rules   = new \Rayetun\MarkGuard\Access\AccessPolicyRepository();
	$AP      = '\\Rayetun\\MarkGuard\\Access\\AccessPolicy';
	$members = $rules->create( 'Logged-in members', new $AP( require_login: true ) );
	$review  = $rules->create( 'Review copy: 5 downloads, 30 days', new $AP( expires_at: time() + 30 * DAY_IN_SECONDS, max_clicks: 5 ) );
	$rules->create( 'Editors and admins only', new $AP( require_login: true, allowed_roles: [ 'editor', 'administrator' ] ) );

	// 3. Photos for the gallery (CC0), each with a fallback.
	$gallery_items = [];
	$photo_ids     = [];
	foreach ( rmp_demo_photos() as $key => $p ) {
		$tmp = rmp_demo_download( $p['url'] );
		if ( '' === $tmp ) {
			$tmp = rmp_demo_fallback_image( $p['title'], $p['rgb'], 1200, 800 );
		}
		if ( '' === $tmp ) {
			continue;
		}
		$id = rmp_demo_attach( $tmp, sanitize_title( $p['title'] ) . '.jpg', [ 'post_title' => $p['title'], 'post_excerpt' => $p['title'] ] );
		if ( $id <= 0 ) {
			continue;
		}
		update_post_meta( $id, '_wp_attachment_image_alt', $p['alt'] );
		$photo_ids[ $key ] = $id;
		$thumb             = wp_get_attachment_image_url( $id, 'thumbnail' );
		$gallery_items[]   = [
			'id'      => $id,
			'url'     => $https( (string) ( $thumb ?: wp_get_attachment_url( $id ) ) ),
			'title'   => $p['title'],
			'filters' => $p['tags'],
		];
	}

	// 4. Documents. Each becomes a protected file through the plugin's own service.
	$docs = [
		'price-list' => [ 'Sample price list 2026', [ 'Northwind Studio - sample price list', '', 'Portrait session ........ 180', 'Product photography .... 240', 'Event coverage (half day) .. 420', '', 'This is a sample file for the demo.' ] ],
		'brand'      => [ 'Brand guidelines', [ 'Logo use, colours and type for Northwind Studio.', 'A sample document for the demo.' ] ],
		'press'      => [ 'Press release', [ 'Northwind Studio opens a new photo library.', 'A sample document for the demo.' ] ],
		'course'     => [ 'Course workbook, lesson 1', [ 'Light, composition and colour.', 'A sample document for the demo.' ] ],
		'contract'   => [ 'Client contract template', [ 'A sample document for the demo.' ] ],
	];
	$doc_ids = [];
	foreach ( $docs as $key => $d ) {
		$id = rmp_demo_attach( rmp_demo_pdf( $d[0], $d[1] ), sanitize_title( $d[0] ) . '.pdf', [ 'post_title' => $d[0] ] );
		if ( $id > 0 ) {
			$doc_ids[ $key ] = $id;
		}
	}

	$service = new \Rayetun\MarkGuard\Blocks\ProtectedDownloadService();
	$protect = static function ( int $attachment_id, int $policy_id ) use ( $service ): array {
		return $attachment_id > 0 ? $service->resolve( $attachment_id, $policy_id ) : [ 'fileId' => 0 ];
	};

	$download = $protect( $doc_ids['price-list'] ?? 0, -1 ); // Anyone with the link.
	$library  = [];
	foreach ( [ 'brand' => [ 'Guides' ], 'course' => [ 'Guides' ], 'press' => [ 'Press' ] ] as $key => $filters ) {
		$r = $protect( $doc_ids[ $key ] ?? 0, $members );
		if ( ! empty( $r['fileId'] ) ) {
			$library[] = [ 'id' => $doc_ids[ $key ], 'fileId' => (int) $r['fileId'], 'filters' => $filters, 'name' => (string) $r['name'], 'size' => (int) $r['size'], 'mime' => (string) $r['mime'] ];
		}
	}
	if ( isset( $photo_ids['coast'] ) ) {
		$r = $protect( $photo_ids['coast'], $members );
		if ( ! empty( $r['fileId'] ) ) {
			$library[] = [ 'id' => $photo_ids['coast'], 'fileId' => (int) $r['fileId'], 'filters' => [ 'Press' ], 'name' => 'Press photo, full size', 'size' => (int) $r['size'], 'mime' => (string) $r['mime'] ];
		}
	}
	$contract = $protect( $doc_ids['contract'] ?? 0, $review );

	// 5. A month of sample download activity, so Analytics and the dashboard
	//    are not empty. Demo data only; real logs come from real downloads.
	global $wpdb;
	$file_ids = array_values( array_filter( array_merge( [ (int) ( $download['fileId'] ?? 0 ), (int) ( $contract['fileId'] ?? 0 ) ], array_column( $library, 'fileId' ) ) ) );
	if ( $file_ids ) {
		mt_srand( 20261210 );
		$reasons = [ 'logged-in', 'logged-in', 'logged-in', 'click-limit', 'hotlink', 'role' ];
		for ( $day = 29; $day >= 0; $day-- ) {
			$served = mt_rand( 2, 9 ) + ( $day < 10 ? 3 : 0 );
			$blocked = mt_rand( 0, 3 );
			for ( $i = 0; $i < $served + $blocked; $i++ ) {
				$is_served = $i < $served;
				$reason    = $is_served ? '' : $reasons[ mt_rand( 0, count( $reasons ) - 1 ) ];
				$wpdb->insert( // phpcs:ignore
					\Rayetun\MarkGuard\Database\Schema::log_table(),
					[
						'file_id'    => $file_ids[ mt_rand( 0, count( $file_ids ) - 1 ) ],
						'link_nonce' => '',
						'event'      => $is_served ? 'served' : ( 1 === mt_rand( 0, 6 ) ? 'expired' : 'denied' ),
						'reason'     => $reason,
						'user_id'    => $is_served ? $admin_id : 0,
						'ip_hash'    => hash( 'sha256', 'demo-' . mt_rand( 1, 60 ) ),
						'ua_hash'    => '',
						'created_at' => gmdate( 'Y-m-d H:i:s', time() - $day * DAY_IN_SECONDS - mt_rand( 0, 80000 ) ),
					]
				);
			}
		}
		// "Expired" rows carry the expired-link reason.
		$wpdb->query( "UPDATE " . \Rayetun\MarkGuard\Database\Schema::log_table() . " SET reason = 'token-exp' WHERE event = 'expired'" ); // phpcs:ignore
	}

	// 6. Switch on the everyday features (after the photos are in, so the
	//    gallery originals stay clean).
	$flags = new \Rayetun\MarkGuard\Support\FeatureFlags();
	$flags->set( \Rayetun\MarkGuard\Support\FeatureFlags::AUTO_WATERMARK, true );
	$flags->set( \Rayetun\MarkGuard\Support\FeatureFlags::PROTECTED_WATERMARK, true );
	update_user_meta( $admin_id, 'markguard_onboarding_dismissed', 1 );

	// 7. Theme: the demo is designed for Ipsum, the default theme. The Live
	//    Preview switches to it; a real site keeps the owner's choice.
	if ( ! $public && 'ipsum' !== get_stylesheet() && wp_get_theme( 'ipsum' )->exists() ) {
		switch_theme( 'ipsum' );
	}

	// 8. The demo page, built from the plugin's own blocks.
	$page_id = rmp_demo_page( $public, $gallery_items, $download, $doc_ids['price-list'] ?? 0, $library, $members, $photo_ids, $https );

	// The documentation page. Its markup is not embedded in the blueprint (size
	// limit), so the Live Preview links to the one on the public demo site.
	$docs_url = rmp_demo_docs_page( $https );

	// 9. Site header, footer, logo, font and styles.
	rmp_demo_site_parts( $public, $https, $docs_url );
	rmp_demo_css( $https );

	// 10. Tidy up.
	foreach ( [ 'sample-page' => 'page', 'hello-world' => 'post' ] as $slug => $type ) {
		$old = get_page_by_path( $slug, OBJECT, $type );
		if ( $old ) {
			wp_delete_post( $old->ID, true );
		}
	}
	if ( $page_id > 0 ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $page_id );
	}
	update_user_meta(
		$admin_id,
		$wpdb->get_blog_prefix() . 'persisted_preferences',
		[
			'core/edit-post' => [ 'welcomeGuide' => false ],
			'core'           => [ 'enableChoosePatternModal' => false ],
			'_modified'      => gmdate( 'c' ),
		]
	);
	// Name the site, unless the owner already has (WordPress defaults only).
	if ( ! $public || in_array( (string) get_option( 'blogname' ), [ '', 'My Blog', 'My WordPress Website', 'My WordPress Blog' ], true ) ) {
		update_option( 'blogname', 'RayEtun Media Protection' );
		update_option( 'blogdescription', 'Watermarks, private files and secure downloads for WordPress' );
	}

	update_option( 'rmp_demo_seeded', 1 );
	wp_cache_flush();
}

/**
 * Block markup for the page, header and footer. Built once in the block
 * editor (so it matches core's own save output) and kept as files under
 * markup/. The blueprint build embeds them as RMP_DEMO_MARKUP.
 */
function rmp_demo_markup( string $name ): string {
	if ( defined( 'RMP_DEMO_MARKUP' ) ) {
		$all = RMP_DEMO_MARKUP;
		return (string) ( $all[ $name ] ?? '' );
	}
	$file = __DIR__ . '/markup/' . $name . '.html';
	return is_readable( $file ) ? (string) file_get_contents( $file ) : ''; // phpcs:ignore
}

/** Replace %TOKENS% in markup. Values are escaped for HTML. */
function rmp_demo_fill( string $markup, array $values ): string {
	foreach ( $values as $token => $value ) {
		$markup = str_replace( '%' . $token . '%', esc_html( (string) $value ), $markup );
	}
	return $markup;
}

/**
 * Create the landing page. Returns its id.
 *
 * @param array<int, array<string, mixed>> $gallery
 * @param array<string, mixed>             $download
 * @param array<int, array<string, mixed>> $library
 * @param array<string, int>               $photo_ids
 */
function rmp_demo_page( bool $public, array $gallery, array $download, int $download_att, array $library, int $members, array $photo_ids, callable $https ): int {
	$markup = rmp_demo_markup( 'page' );
	if ( '' === $markup ) {
		return 0;
	}

	$page_id = wp_insert_post(
		[
			'post_type'    => 'page',
			'post_title'   => 'RayEtun Media Protection demo',
			'post_name'    => 'media-protection-demo',
			'post_status'  => 'publish',
			'post_content' => '',
		]
	);
	if ( ! $page_id || is_wp_error( $page_id ) ) {
		return 0;
	}

	$accent  = '#047857'; // 5.5:1 with white text.
	$wporg   = 'https://wordpress.org/plugins/rayetun-media-protection/';
	$preview = $wporg . '?preview=1';
	$admin   = $https( admin_url( 'admin.php?page=rayetun-media-protection' ) );
	$edit    = $https( admin_url( 'post.php?post=' . (int) $page_id . '&action=edit' ) );

	$common = [
		'LEAD'     => 'Watermark every photo and PDF you upload, keep files private, and share them with secure links that stamp who downloaded them. Everything on this page is built with the plugin’s own blocks.',
		'TODAY'    => wp_date( 'j M Y' ),
		'SITE'     => (string) wp_parse_url( home_url(), PHP_URL_HOST ),
		'HERO_ALT' => 'A crater lake in a forest, with a watermark in the bottom corner',
	];
	$text = $public
		? [
			'EYEBROW'      => 'Live demo · Built with RayEtun Media Protection',
			'CTA1_TEXT'    => 'Get it free',
			'CTA1_URL'     => $wporg,
			'CTA2_TEXT'    => 'Try the Live Preview',
			'CTA2_URL'     => $preview,
			'CTA3_TEXT'    => 'Get it free',
			'CTA3_URL'     => $wporg,
			'CTA4_TEXT'    => 'Try the Live Preview',
			'CTA4_URL'     => $preview,
			'LIBRARY_LEAD' => 'Course notes, a press kit or client files: only logged-in members can download them. You are not logged in, so you see “Log in to download”, exactly what your visitors would see.',
			'NOTE'         => 'The Live Preview opens a private test site in your browser, with the dashboard ready to try.',
		]
		: [
			'EYEBROW'      => 'Live Preview · You are logged in as an admin',
			'CTA1_TEXT'    => 'Open the dashboard',
			'CTA1_URL'     => $admin,
			'CTA2_TEXT'    => 'Edit this page',
			'CTA2_URL'     => $edit,
			'CTA3_TEXT'    => 'Open the dashboard',
			'CTA3_URL'     => $admin,
			'CTA4_TEXT'    => 'Get it free',
			'CTA4_URL'     => $wporg,
			'LIBRARY_LEAD' => 'Course notes, a press kit or client files: only logged-in members can download them. You are logged in, so the buttons work. Visitors who are not logged in see “Log in to download”.',
			'NOTE'         => 'This is a private test site in your browser. Nothing you change is kept.',
		];

	// Dynamic blocks replace their placeholder paragraphs.
	$blocks = [
		'GALLERY'  => rmp_demo_block(
			'markguard/protected-gallery',
			[
				'items'  => $gallery,
				'config' => [
					'columns' => 3,
					'gap'     => 16,
					'radius'  => 14,
					'accent'  => $accent,
					'filters' => [ 'enabled' => true, 'allLabel' => 'All photos' ],
				],
			]
		),
		'DOWNLOAD' => ! empty( $download['fileId'] ) ? rmp_demo_block(
			'markguard/protected-download',
			[
				'fileId'       => (int) $download['fileId'],
				'attachmentId' => $download_att,
				'policyId'     => -1,
				'label'        => 'Download the price list',
				'accent'       => $accent,
				'inited'       => true,
				'name'         => (string) $download['name'],
				'size'         => (int) $download['size'],
				'mime'         => (string) $download['mime'],
			]
		) : '',
		'LIBRARY'  => $library ? rmp_demo_block(
			'markguard/protected-library',
			[
				'items'  => $library,
				'config' => [
					'columns'  => 2,
					'gap'      => 14,
					'accent'   => $accent,
					'policyId' => $members,
					'filters'  => [ 'enabled' => true, 'allLabel' => 'All files' ],
				],
				'inited' => true,
			]
		) : '',
	];
	foreach ( $blocks as $token => $block ) {
		$markup = str_replace( "<!-- wp:paragraph -->\n<p>%" . $token . "%</p>\n<!-- /wp:paragraph -->", $block, $markup );
	}

	// Hero picture: the lake photo, shown as a "downloaded copy" with a mark.
	$hero_id  = (int) ( $photo_ids['lake'] ?? ( $photo_ids ? reset( $photo_ids ) : 0 ) );
	$hero_url = $hero_id > 0 ? (string) wp_get_attachment_image_url( $hero_id, 'large' ) : '';
	$markup   = str_replace( '999999', (string) $hero_id, $markup );
	$markup   = str_replace( '%HERO_IMG%', esc_url( '' !== $hero_url ? $https( $hero_url ) : '' ), $markup );

	$markup = rmp_demo_fill( $markup, $common + $text );

	wp_update_post(
		[
			'ID'           => $page_id,
			'post_content' => wp_slash( $markup ),
		]
	);

	// No visible page title: the hero carries the H1.
	$theme = get_stylesheet();
	if ( function_exists( 'get_block_template' ) && get_block_template( $theme . '//page-no-title' ) ) {
		update_post_meta( $page_id, '_wp_page_template', 'page-no-title' );
	}

	return (int) $page_id;
}

/**
 * Create the documentation page at /docs/ when its markup is available.
 * Returns its address, or the public demo's docs page when it is not.
 */
function rmp_demo_docs_page( callable $https ): string {
	$fallback = 'https://media-protection.rayetun.com/docs/';
	$markup   = rmp_demo_markup( 'docs' );
	if ( '' === $markup ) {
		return $fallback;
	}
	$existing = get_page_by_path( 'docs' );
	if ( $existing ) {
		return $https( (string) get_permalink( $existing ) );
	}
	$id = wp_insert_post(
		[
			'post_type'    => 'page',
			'post_title'   => 'Documentation',
			'post_name'    => 'docs',
			'post_status'  => 'publish',
			'post_content' => wp_slash( $markup ),
		]
	);
	if ( ! $id || is_wp_error( $id ) ) {
		return $fallback;
	}
	if ( function_exists( 'get_block_template' ) && get_block_template( get_stylesheet() . '//page-no-title' ) ) {
		update_post_meta( $id, '_wp_page_template', 'page-no-title' );
	}
	return $https( (string) get_permalink( $id ) );
}

/** Copy the plugin's own Atkinson Hyperlegible Next font into uploads. Returns its URL. */
function rmp_demo_font(): string {
	$found = glob( MARKGUARD_DIR . '/build/fonts/atkinson-hyperlegible-next-latin*.woff2' );
	if ( empty( $found ) ) {
		return '';
	}
	$up  = wp_upload_dir();
	$dir = trailingslashit( $up['basedir'] ) . 'rmp-demo';
	wp_mkdir_p( $dir );
	$dest = $dir . '/atkinson-hyperlegible-next.woff2';
	if ( ! file_exists( $dest ) && ! @copy( $found[0], $dest ) ) { // phpcs:ignore
		return '';
	}
	return trailingslashit( $up['baseurl'] ) . 'rmp-demo/atkinson-hyperlegible-next.woff2';
}

/** Page and site styles, stored as Additional CSS. */
function rmp_demo_css( callable $https ): void {
	$font = rmp_demo_font();
	$face = '' !== $font
		? '@font-face{font-family:"Atkinson Hyperlegible Next";font-style:normal;font-weight:200 800;font-display:swap;src:url("' . esc_url_raw( $https( $font ) ) . '") format("woff2")}'
		: '';

	$css = <<<'CSS'
body{--rmp-font:"Atkinson Hyperlegible Next",system-ui,-apple-system,"Segoe UI",sans-serif;--rmp-mono:"JetBrains Mono",ui-monospace,SFMono-Regular,Menlo,monospace;--rmp-ink:#0a1f19;--rmp-ink-2:#3f554c;--rmp-night:#03140f;--rmp-night-2:#072b21;--rmp-emerald:#059669;--rmp-deep:#047857;--rmp-mint:#6ee7b7;--rmp-mint-2:#a7f3d0;--rmp-muted-night:#b6d6ca;--rmp-tint:#effaf5;--rmp-line:#d4e8df;--rmp-focus:#fbbf24;--rmp-grad:linear-gradient(100deg,#6ee7b7 0%,#34d399 38%,#2dd4bf 72%,#a7f3d0 100%);--rmp-btn:linear-gradient(135deg,#6ee7b7 0%,#34d399 45%,#10b981 100%)}
body,h1,h2,h3,h4,h5,h6,.wp-element-button,.wp-block-button__link,button,input,select,textarea,.wp-block-site-title,.wp-block-navigation{font-family:var(--rmp-font)}
body{color:var(--rmp-ink);-webkit-font-smoothing:antialiased}
a:focus-visible,button:focus-visible,summary:focus-visible,input:focus-visible,[tabindex]:focus-visible{outline:3px solid var(--rmp-focus)!important;outline-offset:3px;border-radius:6px}

/* Page frame: no gaps between header, sections and footer. */
:is(.home,.page-template-page-no-title) .wp-site-blocks>*,:is(.home,.page-template-page-no-title) main.wp-block-group,:is(.home,.page-template-page-no-title) .wp-block-post-content>*{margin-block-start:0!important;margin-block-end:0!important}
:is(.home,.page-template-page-no-title) main.wp-block-group{padding-top:0!important;padding-bottom:0!important}
:is(.home,.page-template-page-no-title) .wp-block-post-title,:is(.home,.page-template-page-no-title) .entry-title{display:none}
body:is(.home,.page-template-page-no-title),:is(.home,.page-template-page-no-title) .wp-site-blocks{background:var(--rmp-night)}
:is(.home,.page-template-page-no-title) main.wp-block-group{background:#fff}
html{scroll-behavior:smooth}
@media (prefers-reduced-motion:reduce){html{scroll-behavior:auto}}
.rmp-section[id],.rmp-hero[id]{scroll-margin-top:72px}

/* Header */
header.wp-block-template-part{position:sticky;top:0;z-index:60}
.admin-bar header.wp-block-template-part{top:32px}
@media (max-width:782px){.admin-bar header.wp-block-template-part{top:46px}}
@media (max-width:600px){.admin-bar header.wp-block-template-part{top:0}}
.rmp-header{background:rgba(3,20,15,.86);-webkit-backdrop-filter:saturate(160%) blur(14px);backdrop-filter:saturate(160%) blur(14px);border-bottom:1px solid rgba(110,231,183,.14);padding-top:14px!important;padding-bottom:14px!important;color:#fff}
.rmp-header__row{gap:20px}
.rmp-brand{gap:12px!important;min-width:0}
.rmp-header .wp-block-site-logo img{border-radius:10px}
.rmp-header .wp-block-site-title{margin:0;font-size:1.05rem;font-weight:800;letter-spacing:-.01em;white-space:nowrap}
.rmp-header .wp-block-site-title a{color:#fff;text-decoration:none}
.rmp-header__nav{gap:28px!important}
.rmp-header .wp-block-navigation{font-size:.98rem;font-weight:600;gap:26px;color:#d7efe6}
.rmp-header .wp-block-navigation a{color:#d7efe6;text-decoration:none}
.rmp-header .wp-block-navigation a:hover{color:#fff}
.rmp-header .wp-block-navigation__responsive-container.is-menu-open{background:var(--rmp-night)!important;color:#fff!important}
.rmp-header .wp-block-navigation__responsive-container-open svg,.rmp-header .wp-block-navigation__responsive-container-close svg{fill:#fff}
.rmp-header .wp-block-buttons{margin:0}
.rmp-header .wp-block-button__link{padding:.6em 1.1em!important;font-size:.95rem!important}
.rmp-header .wp-block-navigation__container{flex-wrap:nowrap}
.rmp-header .wp-block-button__link{white-space:nowrap}
@media (max-width:1024px){.rmp-header .wp-block-buttons{display:none}.rmp-header .wp-block-navigation,.rmp-header .wp-block-navigation__container{gap:18px}}
@media (max-width:640px){.rmp-header .wp-block-site-title{font-size:.98rem}}

/* Buttons */
.rmp-actions{gap:14px!important}
.rmp-btn-primary .wp-block-button__link{background:var(--rmp-btn)!important;color:#022c22!important;border:0!important;border-radius:12px!important;padding:.95em 1.5em;font-weight:800;letter-spacing:-.005em;box-shadow:0 12px 32px -12px rgba(16,185,129,.75),inset 0 1px 0 rgba(255,255,255,.45);transition:transform .2s ease,box-shadow .2s ease}
.rmp-btn-primary .wp-block-button__link:hover{transform:translateY(-1px);box-shadow:0 18px 40px -14px rgba(16,185,129,.9),inset 0 1px 0 rgba(255,255,255,.45)}
.rmp-btn-ghost .wp-block-button__link{background:rgba(255,255,255,.04)!important;color:#fff!important;border:1.5px solid rgba(167,243,208,.38)!important;border-radius:12px!important;padding:.9em 1.45em;font-weight:700}
.rmp-btn-ghost .wp-block-button__link:hover{background:rgba(255,255,255,.1)!important;border-color:rgba(167,243,208,.7)!important}

/* Sections */
.rmp-section{padding-top:clamp(4.5rem,9vw,7.5rem)!important;padding-bottom:clamp(4.5rem,9vw,7.5rem)!important;margin-top:0!important;margin-bottom:0!important;position:relative}
.rmp-section>*+*{margin-top:clamp(2.5rem,5vw,3.75rem)!important}
.rmp-section.is-tint{background:linear-gradient(180deg,#f3fbf7 0%,#e9f7f0 100%)}
.rmp-section:not(.is-tint):not(.is-night):not(.rmp-proof-band)+.rmp-section:not(.is-tint):not(.is-night){border-top:1px solid var(--rmp-line)}
.rmp-section.is-night{background:radial-gradient(60% 70% at 90% 0%,rgba(16,185,129,.22),transparent 60%),radial-gradient(50% 60% at 0% 100%,rgba(45,212,191,.14),transparent 60%),linear-gradient(180deg,var(--rmp-night) 0%,var(--rmp-night-2) 100%);color:#fff}
.rmp-section h2{margin:0;font-size:clamp(2.1rem,1.3rem + 2.7vw,3.5rem);font-weight:800;line-height:1.04;letter-spacing:-.03em;color:inherit}
.rmp-section h3{margin:0 0 .5rem;font-size:1.25rem;font-weight:800;letter-spacing:-.01em}
.rmp-head{display:grid;grid-template-columns:minmax(0,1.15fr) minmax(0,1fr);gap:1rem clamp(2rem,6vw,6rem);align-items:end}
.rmp-head>*{margin:0!important}
.rmp-head .rmp-kicker{grid-column:1}
.rmp-head h2{grid-column:1;max-width:16ch}
.rmp-head .rmp-lede{grid-column:2;grid-row:2}
.rmp-kicker{display:inline-flex;align-items:center;gap:.6rem;font-size:.8rem;font-weight:800;letter-spacing:.12em;text-transform:uppercase;color:var(--rmp-deep)}
.rmp-kicker::before{content:"";width:22px;height:2px;border-radius:2px;background:currentColor}
.is-night .rmp-kicker{color:var(--rmp-mint)}
.rmp-lede{max-width:44ch;font-size:clamp(1.06rem,1rem + .35vw,1.25rem);line-height:1.6;color:var(--rmp-ink-2)}
.is-night .rmp-lede,.rmp-hero .rmp-lede{color:var(--rmp-muted-night)}
.rmp-fine{margin:0;font-size:.92rem;color:var(--rmp-muted-night)}
.rmp-grad{background:var(--rmp-grad);-webkit-background-clip:text;background-clip:text;color:transparent}
@media (max-width:860px){.rmp-head{grid-template-columns:minmax(0,1fr)}.rmp-head .rmp-lede{grid-column:1;grid-row:auto}}

/* Hero */
.rmp-hero{position:relative;overflow:hidden;padding-top:clamp(3.5rem,8vw,7rem)!important;padding-bottom:clamp(4rem,9vw,7.5rem)!important;margin-top:0!important;margin-bottom:0!important;color:#fff;background:radial-gradient(55% 70% at 85% 15%,rgba(16,185,129,.38),transparent 62%),radial-gradient(45% 60% at 5% 95%,rgba(45,212,191,.22),transparent 60%),linear-gradient(170deg,#02100c 0%,#04201a 55%,#06291f 100%)}
.rmp-hero::before{content:"";position:absolute;inset:0;background-image:linear-gradient(rgba(167,243,208,.07) 1px,transparent 1px),linear-gradient(90deg,rgba(167,243,208,.07) 1px,transparent 1px);background-size:56px 56px;-webkit-mask-image:radial-gradient(70% 70% at 60% 30%,#000 0%,transparent 75%);mask-image:radial-gradient(70% 70% at 60% 30%,#000 0%,transparent 75%);pointer-events:none}
.rmp-hero>*{position:relative}
.rmp-hero__cols{gap:clamp(2.5rem,6vw,5.5rem)!important;margin-top:0!important;margin-bottom:0!important}
.rmp-hero__copy>*{margin-top:0!important}
.rmp-eyebrow{display:inline-flex;align-items:center;gap:.55rem;margin:0 0 1.5rem!important;padding:.4rem .95rem .4rem .75rem;border:1px solid rgba(110,231,183,.3);border-radius:999px;background:rgba(16,185,129,.1);font-size:.9rem;font-weight:700;color:var(--rmp-mint-2)}
.rmp-eyebrow::before{content:"";width:8px;height:8px;border-radius:50%;background:#34d399;box-shadow:0 0 0 4px rgba(52,211,153,.22)}
.rmp-hero h1{margin:0 0 1.5rem!important;max-width:13ch;font-size:clamp(2.75rem,1.3rem + 4.9vw,5.4rem);font-weight:800;line-height:.98;letter-spacing:-.04em;color:#fff}
.rmp-hero .rmp-lede{max-width:40ch;margin:0 0 2.25rem!important;font-size:clamp(1.1rem,1rem + .45vw,1.35rem)}
.rmp-hero .rmp-actions{margin:0 0 1.4rem!important}

/* Hero device */
.rmp-device{position:relative;padding:14px;border-radius:24px;background:linear-gradient(160deg,rgba(255,255,255,.14),rgba(255,255,255,.04));border:1px solid rgba(167,243,208,.22);box-shadow:0 60px 120px -40px rgba(0,0,0,.75),0 0 0 10px rgba(110,231,183,.05);transform:perspective(1600px) rotateY(-7deg) rotateX(3deg);transform-origin:left center}
.rmp-device>*{margin:0!important}
.rmp-device>*+*{margin-top:12px!important}
.rmp-device__bar{padding:4px 6px 2px;align-items:center!important}
.rmp-device__title{margin:0;font-weight:700;color:#fff;font-size:.95rem}
.rmp-shot{container-type:inline-size;border-radius:16px;overflow:hidden;min-height:260px!important}
.rmp-shot .wp-block-cover__inner-container{padding:0}
.rmp-wm{margin:0!important;padding:14px 16px;text-wrap:balance;font-weight:800;font-size:clamp(.72rem,2.75cqi,.95rem);color:rgba(255,255,255,.88);text-shadow:0 1px 3px rgba(0,0,0,.55);letter-spacing:.01em}
.rmp-checks{margin:0;padding:6px 8px 2px!important;list-style:none;background:#fff;border-radius:16px;color:var(--rmp-ink)}
.rmp-checks li{position:relative;margin:0;padding:.72rem .6rem .72rem 2.3rem;border-top:1px solid var(--rmp-line);font-size:.97rem;line-height:1.4}
.rmp-checks li:first-child{border-top:0}
.rmp-checks li::before,.rmp-ticks li::before{content:"";position:absolute;left:.55rem;top:.78rem;width:1.3rem;height:1.3rem;border-radius:50%;background:var(--rmp-deep) url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='white' stroke-width='3.2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M5 12.5l4.5 4.5L19 7.5'/%3E%3C/svg%3E") center/.8rem no-repeat}
.rmp-checks strong{color:var(--rmp-ink)}
@media (max-width:781px){.rmp-device{transform:none}}
@media (prefers-reduced-motion:reduce){.rmp-device{transform:none}.rmp-btn-primary .wp-block-button__link{transition:none}}

/* Pills */
.rmp-pill{margin:0!important;padding:.22rem .7rem;border-radius:999px;background:rgba(110,231,183,.16);color:var(--rmp-mint-2);font-size:.78rem;font-weight:800;letter-spacing:.02em;white-space:nowrap}
.rmp-pill--ok::before{content:"● ";color:#34d399}

/* Jump links */
.rmp-jump{background:#fff;border-bottom:1px solid var(--rmp-line);padding-top:14px!important;padding-bottom:14px!important;margin-top:0!important;margin-bottom:0!important}
.rmp-jump__links{margin:0;display:flex;gap:8px;align-items:center;overflow-x:auto;white-space:nowrap;scrollbar-width:none;font-size:.95rem}
.rmp-jump__links::-webkit-scrollbar{display:none}
.rmp-jump__links strong{margin-right:8px;color:var(--rmp-ink-2);font-weight:700}
.rmp-jump__links a{padding:.42rem .9rem;border-radius:999px;border:1px solid var(--rmp-line);color:var(--rmp-ink);text-decoration:none;font-weight:600;transition:background .15s,border-color .15s}
.rmp-jump__links a:hover{background:var(--rmp-tint);border-color:#a7dcc6}

/* Proof row */
.rmp-proof-band{padding-top:clamp(2.5rem,5vw,3.5rem)!important;padding-bottom:clamp(2.5rem,5vw,3.5rem)!important}
.rmp-proof{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:clamp(1rem,3vw,2.5rem)}
.rmp-proof>p{margin:0!important;padding-left:1.1rem;border-left:3px solid var(--rmp-mint);color:var(--rmp-ink-2);font-size:.98rem;line-height:1.45}
.rmp-proof strong{display:block;margin-bottom:.25rem;font-size:clamp(1.5rem,1.2rem + 1vw,2.05rem);font-weight:800;letter-spacing:-.03em;color:var(--rmp-ink);line-height:1.1}
@media (max-width:900px){.rmp-proof{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media (max-width:480px){.rmp-proof{grid-template-columns:minmax(0,1fr)}}

/* Window frames */
.rmp-window{overflow:hidden;border:1px solid var(--rmp-line);border-radius:22px;background:#fff;box-shadow:0 1px 0 rgba(255,255,255,.8) inset,0 50px 90px -50px rgba(4,47,36,.5),0 20px 40px -30px rgba(4,47,36,.25)}
.rmp-window>*{margin:0!important}
.rmp-window__bar{padding:.85rem 1.25rem;background:linear-gradient(180deg,#06291f,#03140f);color:#fff;align-items:center!important;justify-content:flex-start!important;gap:14px!important;flex-wrap:nowrap!important}
.rmp-window__bar::before{content:"";flex:0 0 auto;width:30px;height:30px;border-radius:9px;background-color:rgba(110,231,183,.12);background-repeat:no-repeat;background-position:center;background-size:16px;box-shadow:inset 0 0 0 1px rgba(110,231,183,.28)}
.rmp-window__title{margin:0;font-weight:700;font-size:.95rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;min-width:0}
.rmp-window__bar .rmp-pill{margin-left:auto!important}
.rmp-window__body{padding:clamp(1.1rem,3vw,2.25rem)}
.rmp-window__body>*{margin-top:0!important}
.rmp-window__body>*+*{margin-top:1.25rem!important}

/* Ticks under the gallery */
.rmp-ticks{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:1rem 2rem;margin-left:0!important;padding:0!important;list-style:none}
.rmp-ticks li{position:relative;padding:.6rem 0 .6rem 2.3rem;color:var(--rmp-ink-2);line-height:1.45}
.rmp-ticks li::before{left:0;top:.68rem}
.rmp-ticks strong{color:var(--rmp-ink)}
@media (max-width:760px){.rmp-ticks{grid-template-columns:minmax(0,1fr)}}

/* Steps */
.rmp-split{gap:clamp(2rem,5vw,4.5rem)!important}
.rmp-steps{margin:0!important;padding:0!important;list-style:none;counter-reset:rmp}
.rmp-steps li{position:relative;counter-increment:rmp;padding:0 0 2rem 4rem;color:var(--rmp-ink-2);line-height:1.55}
.rmp-steps li:last-child{padding-bottom:0}
.rmp-steps li::before{content:counter(rmp);position:absolute;left:0;top:-.1rem;width:2.7rem;height:2.7rem;display:grid;place-items:center;border-radius:14px;background:linear-gradient(135deg,#065f46,#047857);color:#fff;font-weight:800;box-shadow:0 10px 24px -12px rgba(4,120,87,.8)}
.rmp-steps li:not(:last-child)::after{content:"";position:absolute;left:1.33rem;top:2.9rem;bottom:.3rem;width:2px;background:linear-gradient(var(--rmp-mint),transparent)}
.rmp-steps strong{display:block;margin-bottom:.2rem;font-size:1.18rem;color:var(--rmp-ink);letter-spacing:-.01em}
.rmp-label{margin:0;font-size:.8rem;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--rmp-ink-2)}
.rmp-stamp{margin-top:.5rem!important;padding:.9rem 1.1rem;border-radius:12px;background:var(--rmp-night);color:var(--rmp-mint-2);font-family:var(--rmp-mono);font-size:.92rem;overflow-wrap:anywhere}

/* Night cards */
.rmp-cards{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:clamp(1rem,2.5vw,1.5rem)}
.rmp-card{position:relative;margin:0!important;padding:clamp(1.4rem,3vw,2rem);border-radius:20px;background:linear-gradient(160deg,rgba(255,255,255,.07),rgba(255,255,255,.02));border:1px solid rgba(110,231,183,.16);overflow:hidden}
.rmp-card::before{content:"";position:absolute;left:0;right:0;top:0;height:2px;background:var(--rmp-grad);opacity:.8}
.rmp-card>*{margin:0!important}
.rmp-card h3{margin-bottom:.6rem!important;color:#fff}
.rmp-card p{color:var(--rmp-muted-night);line-height:1.55}
@media (max-width:900px){.rmp-cards{grid-template-columns:minmax(0,1fr)}}

/* Features */
.rmp-features{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:clamp(1rem,2.5vw,1.5rem)}
.rmp-feature{margin:0!important;padding:clamp(1.4rem,3vw,2rem);border:1px solid var(--rmp-line);border-radius:20px;background:#fff;transition:transform .2s ease,box-shadow .2s ease,border-color .2s ease}
.rmp-feature:hover{transform:translateY(-3px);border-color:#a7dcc6;box-shadow:0 30px 60px -40px rgba(4,47,36,.45)}
.rmp-feature>*{margin:0!important}
.rmp-feature::before{content:"";display:block;width:48px;height:48px;margin-bottom:1.2rem;border-radius:14px;background-repeat:no-repeat;background-position:center,center;background-size:24px,cover;box-shadow:0 12px 24px -14px rgba(4,120,87,.8)}
.rmp-feature h3{margin-bottom:.5rem!important;color:var(--rmp-ink)}
.rmp-feature p{color:var(--rmp-ink-2);line-height:1.55}
@media (max-width:960px){.rmp-features{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media (max-width:600px){.rmp-features{grid-template-columns:minmax(0,1fr)}}
@media (prefers-reduced-motion:reduce){.rmp-feature{transition:none}.rmp-feature:hover{transform:none}}

/* Dashboard */
.rmp-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
.rmp-stat{margin:0!important;padding:1rem 1.15rem;border-radius:14px;background:var(--rmp-tint);border:1px solid var(--rmp-line);color:var(--rmp-ink-2);font-size:.92rem}
.rmp-stat strong{display:block;font-size:clamp(1.6rem,1.3rem + 1vw,2.1rem);font-weight:800;letter-spacing:-.03em;color:var(--rmp-ink);line-height:1.1}
.rmp-stat.is-warn strong{color:#b45309}
@media (max-width:760px){.rmp-stats{grid-template-columns:repeat(2,minmax(0,1fr))}}
.rmp-table{margin:0!important;overflow-x:auto}
.rmp-table table{width:100%;border-collapse:collapse;font-size:.97rem;border:0}
.rmp-table th,.rmp-table td{padding:.8rem .9rem;border:0;border-bottom:1px solid var(--rmp-line);text-align:left}
.rmp-table thead{border:0}
.rmp-table th{font-size:.78rem;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--rmp-ink-2);background:#f7fcf9}
.rmp-table td:not(:first-child),.rmp-table th:not(:first-child){text-align:right;font-variant-numeric:tabular-nums}
.rmp-table td:first-child{font-weight:700;color:var(--rmp-ink);overflow-wrap:anywhere}
.rmp-table tr:last-child td{border-bottom:0}
@media (max-width:600px){.rmp-table th:nth-child(4),.rmp-table td:nth-child(4){display:none}.rmp-table th,.rmp-table td{padding:.7rem .5rem;font-size:.9rem}.rmp-table th{font-size:.72rem;letter-spacing:0;text-transform:none;padding-left:.3rem;padding-right:.3rem;white-space:nowrap;overflow-wrap:normal;word-break:normal}.rmp-table table{table-layout:fixed}.rmp-table th:first-child,.rmp-table td:first-child{width:44%;padding-left:.6rem}.rmp-table td:first-child{overflow-wrap:normal;word-break:normal}}

:is(.home,.page-template-page-no-title) .is-style-sticky-bottom{display:none}

/* FAQ */
.rmp-faq{max-width:880px}
.rmp-qa{margin:0!important;border-bottom:1px solid var(--rmp-line);padding:0!important}
.rmp-qa summary{list-style:none;cursor:pointer;position:relative;padding:1.35rem 3rem 1.35rem 0;font-size:clamp(1.08rem,1rem + .3vw,1.28rem);font-weight:800;letter-spacing:-.01em;color:var(--rmp-ink)}
.rmp-qa summary::-webkit-details-marker{display:none}
.rmp-qa summary::before,.rmp-qa summary::marker{content:none!important;display:none!important}
.rmp-qa summary::after{content:"+";position:absolute;right:0;top:50%;transform:translateY(-50%);width:2rem;height:2rem;display:grid;place-items:center;border-radius:50%;background:var(--rmp-tint);color:var(--rmp-deep);font-size:1.3rem;font-weight:700;line-height:1}
.rmp-qa[open] summary::after{content:"−"}
.rmp-qa p{margin:0 0 1.4rem!important;max-width:64ch;color:var(--rmp-ink-2);line-height:1.65}

/* Closing band */
.rmp-cta h2{font-size:clamp(2.2rem,1.3rem + 3vw,3.9rem)}
.rmp-cta .wp-block-columns{gap:clamp(2rem,5vw,4rem)!important;margin-top:0!important;margin-bottom:0!important}
.rmp-cta .rmp-lede{margin:0 0 1.5rem!important}
.rmp-cta .rmp-actions{margin:0 0 1.1rem!important}

/* Footer */
.rmp-footer{background:var(--rmp-night);color:var(--rmp-muted-night);padding-top:clamp(3rem,6vw,4.5rem)!important;padding-bottom:2.25rem!important;margin-top:0!important;margin-bottom:0!important;border-top:1px solid rgba(110,231,183,.14)}
.rmp-footer__cols{gap:2rem!important;margin-top:0!important;margin-bottom:2.5rem!important}
.rmp-footer__name{margin:0 0 .5rem!important;font-size:1.15rem;color:#fff}
.rmp-footer__pitch{margin:0!important;max-width:44ch;line-height:1.6}
.rmp-footer__links{margin:0!important;padding:0!important;list-style:none;display:grid;gap:.65rem}
.rmp-footer a{color:#fff;text-decoration:none;font-weight:600}
.rmp-footer a:hover{color:var(--rmp-mint);text-decoration:underline}
.rmp-footer__note{margin:0!important;padding-top:1.5rem;border-top:1px solid rgba(110,231,183,.14);font-size:.88rem}

/* The plugin's own blocks inside the frames */
.rmp-window .mg-library__filter,.rmp-window .mg-gallery__filter{font-weight:600}
/* Documentation page */
.rmp-docs-hero{padding-top:clamp(3rem,7vw,5.5rem)!important;padding-bottom:clamp(3rem,7vw,5rem)!important}
body .rmp-hero.rmp-docs-hero>*{margin-top:0!important;margin-left:max(0px,calc((100% - 1180px) / 2))!important;margin-right:auto!important}
.rmp-docs-hero h1{max-width:15ch}
.rmp-docs-hero .rmp-lede{max-width:52ch;margin-bottom:1.75rem!important}
.rmp-docs-meta{display:flex;flex-wrap:wrap;gap:10px;margin:0!important}
.rmp-docs-meta span{padding:.38rem .85rem;border-radius:999px;border:1px solid rgba(167,243,208,.26);background:rgba(255,255,255,.05);color:var(--rmp-mint-2);font-size:.88rem;font-weight:700}
.rmp-docs{padding-top:clamp(3rem,6vw,5rem)!important}
.rmp-docs__cols{gap:clamp(2rem,5vw,4.5rem)!important;margin:0!important;align-items:flex-start!important}
.rmp-docs__aside{position:sticky;top:96px;align-self:flex-start}
.admin-bar .rmp-docs__aside{top:128px}
.rmp-docs__aside>*{margin:0!important}
.rmp-docs__toc-title{margin-bottom:.9rem!important;font-size:.78rem;font-weight:800;letter-spacing:.12em;text-transform:uppercase;color:var(--rmp-deep)}
.rmp-toc{margin:0!important;padding:0!important;list-style:none;border-left:2px solid var(--rmp-line)}
.rmp-toc li{margin:0;list-style:none}
.rmp-toc li::marker{content:none}
.rmp-toc a{display:block;margin-left:-2px;padding:.42rem 0 .42rem 1rem;border-left:2px solid transparent;color:var(--rmp-ink-2);text-decoration:none;font-weight:600;font-size:.96rem;line-height:1.35;transition:color .15s,border-color .15s}
.rmp-toc a:hover{color:var(--rmp-ink);border-left-color:var(--rmp-emerald)}
.rmp-docs__main{max-width:800px;min-width:0}
.rmp-docs__main>*{margin-top:0!important}
.rmp-docs-sec{scroll-margin-top:96px}
.rmp-docs-sec+.rmp-docs-sec{margin-top:clamp(2.75rem,5vw,4rem)!important;padding-top:clamp(2.75rem,5vw,4rem);border-top:1px solid var(--rmp-line)}
.rmp-docs-sec>*{margin-top:0!important;margin-bottom:0!important}
.rmp-docs-sec>*+*{margin-top:1.1rem!important}
.rmp-docs-sec h2{font-size:clamp(1.75rem,1.25rem + 1.6vw,2.4rem)!important;line-height:1.1!important;margin-bottom:.4rem!important}
.rmp-docs-sec h3{margin-top:2.2rem!important;font-size:1.22rem}
.rmp-docs-sec p,.rmp-docs-sec li{font-size:1.04rem;line-height:1.7;color:var(--rmp-ink-2)}
.rmp-docs-sec strong{color:var(--rmp-ink)}
.rmp-docs-sec a{color:var(--rmp-deep);font-weight:700;text-underline-offset:3px}
.rmp-docs-sec code{padding:.12em .42em;border-radius:6px;background:var(--rmp-tint);border:1px solid var(--rmp-line);color:#065f46;font-family:var(--rmp-mono);font-size:.88em;overflow-wrap:anywhere}
.rmp-docs-list{margin-left:0!important;padding-left:1.3rem!important}
.rmp-docs-list li{margin:.35rem 0;padding-left:.2rem}
.rmp-docs-list li::marker{color:var(--rmp-emerald)}
.rmp-docs-steps{margin-left:0!important;padding:0!important;list-style:none;counter-reset:rmpd}
.rmp-docs-steps li{position:relative;counter-increment:rmpd;margin:0;padding:.15rem 0 .85rem 2.6rem}
.rmp-docs-steps li:last-child{padding-bottom:0}
.rmp-docs-steps li::before{content:counter(rmpd);position:absolute;left:0;top:.2rem;width:1.75rem;height:1.75rem;display:grid;place-items:center;border-radius:9px;background:linear-gradient(135deg,#065f46,#047857);color:#fff;font-size:.88rem;font-weight:800}
.rmp-docs-table{margin-left:0!important;margin-right:0!important;overflow-x:auto;border:1px solid var(--rmp-line);border-radius:16px;background:#fff}
.rmp-docs-table table{width:100%;border-collapse:collapse;border:0;font-size:.98rem}
.rmp-docs-table th,.rmp-docs-table td{padding:.85rem 1rem;border:0;border-bottom:1px solid var(--rmp-line);text-align:left;vertical-align:top;line-height:1.55}
.rmp-docs-table thead{border:0}
.rmp-docs-table th{background:#f5fbf8;font-size:.78rem;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--rmp-ink-2)}
.rmp-docs-table td{color:var(--rmp-ink-2)}
.rmp-docs-table td:first-child{width:34%;color:var(--rmp-ink)}
.rmp-docs-table tr:last-child td{border-bottom:0}
.rmp-note{position:relative;padding:1rem 1.15rem 1rem 3.1rem;border-radius:14px;background:var(--rmp-tint);border:1px solid #bfe5d4}
.rmp-note::before{content:"i";position:absolute;left:1rem;top:1.05rem;width:1.35rem;height:1.35rem;display:grid;place-items:center;border-radius:50%;background:var(--rmp-deep);color:#fff;font-size:.8rem;font-weight:800;font-family:Georgia,serif;font-style:italic}
.rmp-note--warn{background:#fffbeb;border-color:#fcd9a0}
.rmp-note--warn::before{content:"!";background:#b45309;font-family:var(--rmp-font);font-style:normal}
.rmp-code{margin-left:0!important;margin-right:0!important;padding:1.1rem 1.25rem!important;border:0!important;border-radius:14px;background:var(--rmp-night)!important;color:var(--rmp-mint-2)!important;font-family:var(--rmp-mono)!important;font-size:.92rem!important;line-height:1.6;overflow-x:auto;white-space:pre}
.rmp-code code{padding:0;border:0;background:none;color:inherit;font-size:inherit;overflow-wrap:normal}
.rmp-docs-faq{max-width:none}
@media (max-width:781px){
.rmp-docs__aside{position:static}
.rmp-toc{display:flex;flex-wrap:wrap;gap:8px;border-left:0}
.rmp-toc a{margin:0;padding:.38rem .8rem;border:1px solid var(--rmp-line);border-radius:999px;font-size:.9rem}
.rmp-toc a:hover{border-color:#a7dcc6;background:var(--rmp-tint)}
.rmp-docs-table td:first-child{width:38%}
}
@media (max-width:560px){
.rmp-docs-table thead{display:none}
.rmp-docs-table tr{display:block;padding:.85rem 1rem;border-bottom:1px solid var(--rmp-line)}
.rmp-docs-table tr:last-child{border-bottom:0}
.rmp-docs-table td{display:block;padding:0;border:0}
.rmp-docs-table td:first-child{margin-bottom:.3rem}
}
CSS;

	// Feature icons: white line icons on an emerald gradient tile.
	$icons = [
		'<rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="9" cy="9" r="2"/><path d="m21 15-5-5L5 21"/>',
		'<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
		'<path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7"/><path d="M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7"/>',
		'<circle cx="9" cy="8" r="4"/><path d="M2 21v-1a6 6 0 0 1 12 0v1"/><path d="M16 3.5a4 4 0 0 1 0 7.5M22 21v-1a6 6 0 0 0-4-5.6"/>',
		'<path d="M3 3v18h18"/><path d="m7 15 4-4 3 3 5-6"/>',
		'<path d="M12 3l1.8 4.6L18.5 9l-4.7 1.4L12 15l-1.8-4.6L5.5 9l4.7-1.4z"/><path d="M19 15l.8 2 2 .8-2 .8-.8 2-.8-2-2-.8 2-.8z"/>',
	];
	foreach ( $icons as $i => $paths ) {
		$svg  = "<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='white' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'>" . $paths . '</svg>';
		$css .= "\n.rmp-feature:nth-child(" . ( $i + 1 ) . ')::before{background-image:url("data:image/svg+xml,' . rawurlencode( $svg ) . '"),linear-gradient(135deg,#10b981,#047857 60%,#065f46)}';
	}

	// Window bars: a small icon tile naming what the frame holds.
	$frames = [
		'gallery'   => $icons[0],
		'downloads' => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/><path d="M12 11v6m-3-3 3 3 3-3"/>',
		'library'   => $icons[1],
		'dashboard' => $icons[4],
	];
	foreach ( $frames as $section => $paths ) {
		$svg  = "<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%236ee7b7' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'>" . $paths . '</svg>';
		$css .= "\n#" . $section . ' .rmp-window__bar::before{background-image:url("data:image/svg+xml,' . str_replace( '%2523', '%23', rawurlencode( $svg ) ) . '")}';
	}

	wp_update_custom_css_post( $face . "\n" . $css );
}

/** Replace the theme's header and footer, set the logo, and add the section menu. */
function rmp_demo_site_parts( bool $public, callable $https, string $docs_url ): void {
	// Logo: the plugin's own WordPress.org icon, with a GitHub fallback.
	if ( ! get_option( 'site_logo' ) ) {
		foreach ( [ 'https://ps.w.org/rayetun-media-protection/assets/icon-256x256.png', 'https://raw.githubusercontent.com/rayetun/rayetun-media-protection/main/.wordpress-org/icon-256x256.png' ] as $url ) {
			$tmp = rmp_demo_download( $url );
			if ( '' === $tmp ) {
				continue;
			}
			$logo = rmp_demo_attach( $tmp, 'media-protection-logo.png', [ 'post_title' => 'RayEtun Media Protection logo' ] );
			if ( $logo > 0 ) {
				update_option( 'site_logo', $logo );
				update_option( 'site_icon', $logo );
			}
			break;
		}
	}

	if ( ! wp_is_block_theme() ) {
		return;
	}
	$theme = get_stylesheet();

	// Section menu.
	$links = '';
	foreach ( [ 'gallery' => 'Gallery', 'downloads' => 'Downloads', 'library' => 'Library', 'features' => 'Features' ] as $anchor => $label ) {
		$links .= rmp_demo_block( 'core/navigation-link', [ 'label' => $label, 'url' => $https( home_url( '/#' . $anchor ) ), 'kind' => 'custom', 'isTopLevelLink' => true ] );
	}
	$links .= rmp_demo_block( 'core/navigation-link', [ 'label' => 'Docs', 'url' => $docs_url, 'kind' => 'custom', 'isTopLevelLink' => true ] );
	$nav = wp_insert_post(
		[
			'post_type'    => 'wp_navigation',
			'post_title'   => 'Demo menu',
			'post_status'  => 'publish',
			'post_content' => wp_slash( $links ),
		]
	);

	$wporg  = 'https://wordpress.org/plugins/rayetun-media-protection/';
	$header = str_replace( '999998', (string) (int) $nav, rmp_demo_markup( 'header' ) );
	$header = rmp_demo_fill(
		$header,
		$public
			? [ 'HEADER_CTA_TEXT' => 'Get it free', 'HEADER_CTA_URL' => $wporg ]
			: [ 'HEADER_CTA_TEXT' => 'Open the dashboard', 'HEADER_CTA_URL' => $https( admin_url( 'admin.php?page=rayetun-media-protection' ) ) ]
	);
	$footer = rmp_demo_fill(
		rmp_demo_markup( 'footer' ),
		( $public
			? [ 'ALT_URL' => $wporg . '?preview=1', 'ALT_TEXT' => 'Live Preview' ]
			: [ 'ALT_URL' => 'https://media-protection.rayetun.com/', 'ALT_TEXT' => 'See the live demo' ] )
		+ [ 'DOCS_URL' => $docs_url ]
	);

	foreach ( [ 'header' => $header, 'footer' => $footer ] as $area => $content ) {
		if ( '' === $content ) {
			continue;
		}
		$current = get_block_template( $theme . '//' . $area, 'wp_template_part' );
		if ( $current && 'theme' !== $current->source ) {
			continue; // The owner has customised it; leave it alone.
		}
		$id = wp_insert_post(
			[
				'post_type'    => 'wp_template_part',
				'post_name'    => $area,
				'post_title'   => ucfirst( $area ),
				'post_status'  => 'publish',
				'post_content' => wp_slash( $content ),
			]
		);
		if ( $id && ! is_wp_error( $id ) ) {
			wp_set_object_terms( $id, $theme, 'wp_theme' );
			wp_set_object_terms( $id, $area, 'wp_template_part_area' );
		}
	}
}

if ( ! defined( 'RMP_DEMO_SETUP' ) ) {
	rmp_demo_build( false );
}
