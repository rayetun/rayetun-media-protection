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

	// 7. The demo page, built from the plugin's own blocks.
	$page_id = rmp_demo_page( $public, $gallery_items, $download, $doc_ids['price-list'] ?? 0, $library, $members, $photo_ids, $https );

	// 8. Site header, footer and logo.
	rmp_demo_site_parts( $public, $https );

	// 9. Tidy up.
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
	if ( ! $public ) {
		update_option( 'blogname', 'Media Protection Demo' );
		update_option( 'blogdescription', 'Watermarks, private files and secure downloads' );
	}

	update_option( 'rmp_demo_seeded', 1 );
	wp_cache_flush();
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
	$markup = <<<'HTML'
<!-- wp:group {"align":"full","className":"rmp-hero","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull rmp-hero"><!-- wp:paragraph {"className":"rmp-eyebrow"} -->
<p class="rmp-eyebrow">%EYEBROW%</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading">Watermark your photos. Protect your files.</h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"rmp-lead"} -->
<p class="rmp-lead">%LEAD%</p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="%CTA1_URL%">%CTA1_TEXT%</a></div>
<!-- /wp:button -->

<!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="%CTA2_URL%">%CTA2_TEXT%</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"rmp-section","layout":{"type":"constrained","contentSize":"1100px"},"anchor":"gallery"} -->
<div class="wp-block-group alignfull rmp-section" id="gallery"><!-- wp:heading -->
<h2 class="wp-block-heading">A protected photo gallery</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Click any photo. The large preview carries a watermark, so a screenshot or right-click save only gets the marked copy. The original download is for logged-in visitors. Use the filters to narrow the grid.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>%GALLERY%</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"rmp-section rmp-tint","layout":{"type":"constrained","contentSize":"1100px"},"anchor":"download"} -->
<div class="wp-block-group alignfull rmp-section rmp-tint" id="download"><!-- wp:heading -->
<h2 class="wp-block-heading">A download stamped with who took it</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Download this sample price list. Every copy is stamped with the site name, the person who downloaded it and the date, so a shared copy can be traced back.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>%DOWNLOAD%</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"rmp-section","layout":{"type":"constrained","contentSize":"1100px"},"anchor":"library"} -->
<div class="wp-block-group alignfull rmp-section" id="library"><!-- wp:heading -->
<h2 class="wp-block-heading">A members-only file library</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>%LIBRARY_LEAD%</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>%LIBRARY%</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"rmp-section rmp-tint","layout":{"type":"constrained","contentSize":"1100px"},"anchor":"features"} -->
<div class="wp-block-group alignfull rmp-section rmp-tint" id="features"><!-- wp:heading -->
<h2 class="wp-block-heading">Also in the plugin</h2>
<!-- /wp:heading -->

<!-- wp:list -->
<ul class="wp-block-list"><!-- wp:list-item -->
<li>Watermark every new image and PDF as you upload it, with an undo backup.</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Keep PDFs, ZIPs and other files private, and share them with secure links that can expire.</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Stamp each buyer’s email and order number on WooCommerce, Easy Digital Downloads and Download Monitor files.</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Decide who can download: anyone with the link, logged-in users, certain roles, or a set number of downloads.</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>See downloads and blocked attempts day by day.</li>
<!-- /wp:list-item --></ul>
<!-- /wp:list --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"rmp-cta","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull rmp-cta"><!-- wp:heading -->
<h2 class="wp-block-heading">Protect your own media in minutes</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>The guided setup asks what you want to do and switches on the right things.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="%CTA3_URL%">%CTA3_TEXT%</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->

<!-- wp:paragraph {"className":"rmp-note"} -->
<p class="rmp-note">%NOTE%</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->
HTML;

	$page_id = wp_insert_post(
		[
			'post_type'   => 'page',
			'post_title'  => 'Media Protection demo',
			'post_name'   => 'media-protection-demo',
			'post_status' => 'publish',
			'post_content' => '',
		]
	);
	if ( ! $page_id || is_wp_error( $page_id ) ) {
		return 0;
	}

	$wporg   = 'https://wordpress.org/plugins/rayetun-media-protection/';
	$preview = $wporg . '?preview=1';
	$admin   = $https( admin_url( 'admin.php?page=rayetun-media-protection' ) );
	$edit    = $https( admin_url( 'post.php?post=' . (int) $page_id . '&action=edit' ) );

	$text = $public
		? [
			'%EYEBROW%'      => 'Live demo · Built with RayEtun Media Protection',
			'%LEAD%'         => 'Everything below is made with the plugin’s own blocks: a watermarked photo gallery, a download stamped with who took it, and a file library for members.',
			'%CTA1_URL%'     => $wporg,
			'%CTA1_TEXT%'    => 'Get the plugin',
			'%CTA2_URL%'     => $preview,
			'%CTA2_TEXT%'    => 'Try the dashboard',
			'%CTA3_URL%'     => $wporg,
			'%CTA3_TEXT%'    => 'Get the plugin',
			'%LIBRARY_LEAD%' => 'These files are for logged-in members, so here you see “Log in to download”. That is what visitors see on your site until they log in.',
			'%NOTE%'         => 'Want to see the settings? “Try the dashboard” opens a private test site in your browser. Nothing to install.',
		]
		: [
			'%EYEBROW%'      => 'Live preview · You are logged in as an admin',
			'%LEAD%'         => 'Everything below is made with the plugin’s own blocks: a watermarked photo gallery, a download stamped with who took it, and a file library for members.',
			'%CTA1_URL%'     => $admin,
			'%CTA1_TEXT%'    => 'Open the dashboard',
			'%CTA2_URL%'     => $edit,
			'%CTA2_TEXT%'    => 'Edit this page',
			'%CTA3_URL%'     => $admin,
			'%CTA3_TEXT%'    => 'Open the dashboard',
			'%LIBRARY_LEAD%' => 'These files are for logged-in members. You are logged in, so the buttons download. A visitor who is not logged in sees “Log in to download” instead.',
			'%NOTE%'         => 'This is a private test site in your browser. Nothing you change here is kept.',
		];

	$gallery_block = rmp_demo_block(
		'markguard/protected-gallery',
		[
			'items'  => $gallery,
			'config' => [
				'columns' => 3,
				'gap'     => 14,
				'radius'  => 10,
				'filters' => [ 'enabled' => true, 'allLabel' => 'All' ],
			],
		]
	);
	$download_block = ! empty( $download['fileId'] )
		? rmp_demo_block(
			'markguard/protected-download',
			[
				'fileId'       => (int) $download['fileId'],
				'attachmentId' => $download_att,
				'policyId'     => -1,
				'label'        => 'Download the price list',
				'inited'       => true,
				'name'         => (string) $download['name'],
				'size'         => (int) $download['size'],
				'mime'         => (string) $download['mime'],
			]
		)
		: '';
	$library_block = $library
		? rmp_demo_block(
			'markguard/protected-library',
			[
				'items'  => $library,
				'config' => [
					'columns'  => 2,
					'policyId' => $members,
					'filters'  => [ 'enabled' => true, 'allLabel' => 'All' ],
				],
				'inited' => true,
			]
		)
		: '';

	foreach ( [ '%GALLERY%' => $gallery_block, '%DOWNLOAD%' => $download_block, '%LIBRARY%' => $library_block ] as $ph => $block ) {
		$markup = str_replace( "<!-- wp:paragraph -->\n<p>" . $ph . "</p>\n<!-- /wp:paragraph -->", $block, $markup );
	}
	foreach ( $text as $ph => $value ) {
		$markup = str_replace( $ph, esc_html( $value ), $markup );
	}
	// URLs were escaped as text above; they contain only safe characters.

	wp_update_post(
		[
			'ID'           => $page_id,
			'post_content' => wp_slash( $markup ),
		]
	);
	if ( 'twentytwentyfive' === get_stylesheet() ) {
		update_post_meta( $page_id, '_wp_page_template', 'page-no-title' );
	}

	// Hero photo and page styles.
	$hero = isset( $photo_ids['pasture'] ) ? (string) wp_get_attachment_image_url( $photo_ids['pasture'], 'large' ) : '';
	rmp_demo_css( '' !== $hero ? $https( $hero ) : '' );

	return (int) $page_id;
}

/** Page and site styles, stored as Additional CSS. */
function rmp_demo_css( string $hero ): void {
	$bg  = '' !== $hero ? ', url("' . esc_url_raw( $hero ) . '") center / cover no-repeat' : '';
	$css = <<<'CSS'
.rmp-hero{background:linear-gradient(rgba(4,47,36,.78),rgba(4,47,36,.78))%BG%;background-color:#064e3b;color:#fff;padding:110px 24px 120px!important;margin-top:0!important;text-align:center}
.rmp-hero h1{color:#fff;font-size:clamp(2.2rem,5vw,3.6rem);line-height:1.1;max-width:820px;margin-inline:auto}
.rmp-eyebrow{display:inline-block;background:rgba(255,255,255,.14);border:1px solid rgba(255,255,255,.3);border-radius:999px;padding:6px 16px;font-size:.9rem;font-weight:600;letter-spacing:.02em}
.rmp-lead{font-size:1.2rem;max-width:700px;margin-inline:auto;color:#ecfdf5}
.rmp-hero .wp-block-buttons,.rmp-cta .wp-block-buttons{justify-content:center;gap:14px}
.rmp-hero .wp-block-button__link,.rmp-cta .wp-block-button__link,.rmp-header .wp-block-button__link{background:#10b981;color:#022c22;border-radius:10px;font-weight:700;padding:.8em 1.5em}
.rmp-hero .is-style-outline .wp-block-button__link{background:transparent;color:#fff;border:2px solid #fff}
.rmp-hero .wp-block-button__link:hover,.rmp-cta .wp-block-button__link:hover{filter:brightness(1.08)}
.rmp-section{padding:80px 24px!important;margin-top:0!important}
.rmp-section h2,.rmp-cta h2{font-size:clamp(1.7rem,3vw,2.3rem);margin-bottom:.4em}
.rmp-section>p{font-size:1.08rem;color:#334155}
.rmp-tint{background:#ecfdf5}
.rmp-section .wp-block-list{font-size:1.08rem;line-height:1.9;padding-left:1.2em}
.rmp-section .wp-block-list li::marker{color:#059669}
.rmp-cta{background:#064e3b;color:#ecfdf5;padding:80px 24px!important;margin-top:0!important;text-align:center}
.rmp-cta h2{color:#fff}
.rmp-note{font-size:.92rem;opacity:.85}
.rmp-header{padding:14px 24px!important;border-bottom:1px solid #d1e7dd;background:#fff}
.rmp-header .wp-block-site-title{font-weight:700;font-size:1.1rem}
.rmp-header .wp-block-site-title a{text-decoration:none;color:#064e3b}
.rmp-header .wp-block-navigation a{color:#064e3b;font-weight:600}
.rmp-header .wp-block-button__link{background:#047857;color:#fff;padding:.55em 1.1em;font-size:.95rem}
.rmp-footer{background:#022c22;color:#d1fae5;padding:56px 24px!important;margin-top:0!important}
.rmp-footer a{color:#6ee7b7}
.rmp-footer hr{border-color:rgba(209,250,229,.25);opacity:1}
main.wp-block-group{margin-top:0!important}
.home .wp-block-post-title,.home .entry-title{display:none}
@media (max-width:600px){.rmp-hero{padding:72px 20px 80px!important}.rmp-section,.rmp-cta{padding:56px 20px!important}}
CSS;
	wp_update_custom_css_post( str_replace( '%BG%', $bg, $css ) );
}

/** Replace the theme's placeholder header and footer, and set the site logo. */
function rmp_demo_site_parts( bool $public, callable $https ): void {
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

	$theme = get_stylesheet();
	if ( ! wp_is_block_theme() ) {
		return;
	}

	// Section menu.
	$links = '';
	foreach ( [ 'gallery' => 'Gallery', 'download' => 'Download', 'library' => 'Library', 'features' => 'Features' ] as $anchor => $label ) {
		$links .= rmp_demo_block( 'core/navigation-link', [ 'label' => $label, 'url' => $https( home_url( '/#' . $anchor ) ), 'kind' => 'custom', 'isTopLevelLink' => true ] );
	}
	$nav = wp_insert_post(
		[
			'post_type'    => 'wp_navigation',
			'post_title'   => 'Demo menu',
			'post_status'  => 'publish',
			'post_content' => wp_slash( $links ),
		]
	);

	$header = <<<'HTML'
<!-- wp:group {"align":"full","className":"rmp-header","layout":{"type":"constrained","contentSize":"1100px"}} -->
<div class="wp-block-group alignfull rmp-header"><!-- wp:group {"layout":{"type":"flex","justifyContent":"space-between","flexWrap":"wrap"}} -->
<div class="wp-block-group"><!-- wp:group {"style":{"spacing":{"blockGap":"12px"}},"layout":{"type":"flex","flexWrap":"nowrap"}} -->
<div class="wp-block-group"><!-- wp:site-logo {"width":40,"isLink":false} /-->

<!-- wp:site-title {"level":0} /--></div>
<!-- /wp:group -->

<!-- wp:group {"style":{"spacing":{"blockGap":"28px"}},"layout":{"type":"flex","flexWrap":"wrap"}} -->
<div class="wp-block-group"><!-- wp:navigation {"ref":%NAV_REF%} /-->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="https://wordpress.org/plugins/rayetun-media-protection/">Get the plugin</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
HTML;

	$footer = <<<'HTML'
<!-- wp:group {"align":"full","className":"rmp-footer","layout":{"type":"constrained","contentSize":"1100px"}} -->
<div class="wp-block-group alignfull rmp-footer"><!-- wp:paragraph -->
<p><strong>RayEtun Media Protection</strong>: watermarks, private files and secure downloads for WordPress.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"className":"rmp-footer__links"} -->
<p class="rmp-footer__links"><a href="https://wordpress.org/plugins/rayetun-media-protection/">Get the plugin</a> · <a href="%ALT_URL%">%ALT_TEXT%</a> · <a href="https://wordpress.org/support/plugin/rayetun-media-protection/">Support forum</a> · <a href="https://github.com/rayetun/rayetun-media-protection">GitHub</a></p>
<!-- /wp:paragraph -->

<!-- wp:separator {"className":"is-style-wide"} -->
<hr class="wp-block-separator has-alpha-channel-opacity is-style-wide"/>
<!-- /wp:separator -->

<!-- wp:paragraph {"className":"rmp-note"} -->
<p class="rmp-note">Photos are from the WordPress Photo Directory (CC0). The files, names and download numbers shown are samples.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->
HTML;

	$header = str_replace( '%NAV_REF%', (string) (int) $nav, $header );
	$footer = $public
		? str_replace( [ '%ALT_URL%', '%ALT_TEXT%' ], [ 'https://wordpress.org/plugins/rayetun-media-protection/?preview=1', 'Live Preview' ], $footer )
		: str_replace( [ '%ALT_URL%', '%ALT_TEXT%' ], [ 'https://media-protection.rayetun.com/', 'See the live demo' ], $footer );

	foreach ( [ 'header' => $header, 'footer' => $footer ] as $area => $content ) {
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
