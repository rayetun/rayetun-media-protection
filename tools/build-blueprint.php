<?php
/**
 * Builds .wordpress-org/blueprints/blueprint.json from tools/demo-setup/seed.php.
 *
 *   php tools/build-blueprint.php
 *
 * The seed is embedded with php_strip_whitespace() to stay well under the
 * directory's 100 KB limit; over the limit the file is not written.
 */

$root = dirname( __DIR__ );
$seed = $root . '/tools/demo-setup/seed.php';
$out  = $root . '/.wordpress-org/blueprints/blueprint.json';

$code = php_strip_whitespace( $seed );
if ( '' === $code ) {
	fwrite( STDERR, "Could not read the seed.\n" );
	exit( 1 );
}

$bp = [
	'$schema'           => 'https://playground.wordpress.net/blueprint-schema.json',
	'landingPage'       => '/',
	'preferredVersions' => [ 'php' => '8.2', 'wp' => 'latest' ],
	'features'          => [ 'networking' => true ],
	'steps'             => [
		[
			'step'       => 'installPlugin',
			'pluginData' => [ 'resource' => 'wordpress.org/plugins', 'slug' => 'rayetun-media-protection' ],
			'options'    => [ 'activate' => true ],
		],
		[
			'step'      => 'installTheme',
			'themeData' => [ 'resource' => 'wordpress.org/themes', 'slug' => 'twentytwentyfive' ],
			'options'   => [ 'activate' => true ],
		],
		[ 'step' => 'login', 'username' => 'admin' ],
		[ 'step' => 'runPHP', 'code' => $code ],
	],
];

$json  = json_encode( $bp, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
$bytes = strlen( $json );
$limit = 102400;
printf( "blueprint.json: %d bytes (%.1f%% of the 100 KB limit)\n", $bytes, 100 * $bytes / $limit );
if ( $bytes > $limit ) {
	fwrite( STDERR, "Too big: WordPress.org would silently drop it. Not written.\n" );
	exit( 1 );
}
if ( ! is_dir( dirname( $out ) ) ) {
	mkdir( dirname( $out ), 0777, true );
}
file_put_contents( $out, $json . "\n" );
echo "Wrote $out\n";
