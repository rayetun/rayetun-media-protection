<?php
/**
 * Plugin Name: RayEtun Media Protection - Demo setup
 * Description: One-off helper that builds the public demo site. Tools → Media Protection demo → Build. Deactivate and delete it afterwards.
 * Version: 1.0.0
 * Requires PHP: 8.0
 * License: GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

define( 'RMP_DEMO_SETUP', true );

add_action(
	'admin_menu',
	static function () {
		add_management_page( 'Media Protection demo', 'Media Protection demo', 'manage_options', 'rmp-demo-setup', 'rmp_demo_setup_screen' );
	}
);

function rmp_demo_setup_screen(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	echo '<div class="wrap"><h1>Media Protection demo</h1>';
	if ( isset( $_POST['rmp_demo_build'] ) && check_admin_referer( 'rmp_demo_build' ) ) {
		require_once __DIR__ . '/seed.php';
		rmp_demo_build( true );
		echo get_option( 'rmp_demo_seeded' )
			? '<div class="notice notice-success"><p>Demo built. <a href="' . esc_url( home_url( '/' ) ) . '">View the site</a>. You can now deactivate and delete this helper.</p></div>'
			: '<div class="notice notice-error"><p>The demo was not built. Is RayEtun Media Protection active?</p></div>';
	} elseif ( get_option( 'rmp_demo_seeded' ) ) {
		echo '<p>The demo has already been built on this site.</p>';
	}
	if ( ! get_option( 'rmp_demo_seeded' ) ) {
		echo '<p>Builds the demo landing page, sample files, download rules, watermarks and a month of sample activity. Photos download from the WordPress Photo Directory, so this can take a minute.</p>';
		echo '<form method="post">';
		wp_nonce_field( 'rmp_demo_build' );
		echo '<p><button class="button button-primary" name="rmp_demo_build" value="1">Build the demo</button></p></form>';
	}
	echo '</div>';
}
