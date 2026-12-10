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
// --with-docs embeds the docs page too, for local testing only: it pushes the
// file past the 100 KB limit, so it must be written somewhere else (--out=).
$opts = getopt( '', [ 'with-docs', 'out:' ] );
$out  = $opts['out'] ?? $root . '/.wordpress-org/blueprints/blueprint.json';
$docs = isset( $opts['with-docs'] );
if ( $docs && ! isset( $opts['out'] ) ) {
	fwrite( STDERR, "--with-docs needs --out=<path>, so the real blueprint is never replaced.\n" );
	exit( 1 );
}

$code = php_strip_whitespace( $seed );
if ( '' === $code ) {
	fwrite( STDERR, "Could not read the seed.\n" );
	exit( 1 );
}

// Embed the block markup files (page, header, footer) as a constant: the
// Playground runPHP step cannot read files that sit beside the seed.
$markup = [];
foreach ( $docs ? [ 'page', 'header', 'footer', 'docs' ] : [ 'page', 'header', 'footer' ] as $name ) {
	$markup[ $name ] = (string) file_get_contents( $root . '/tools/demo-setup/markup/' . $name . '.html' );
}
$code = preg_replace( '/^<\?php\s*/', "<?php define( 'RMP_DEMO_MARKUP', " . var_export( $markup, true ) . " );\n", $code, 1 );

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
		[ 'step' => 'login', 'username' => 'admin' ],
		[ 'step' => 'runPHP', 'code' => $code ],
	],
];

$json  = json_encode( $bp, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
$bytes = strlen( $json );
$limit = 102400;
printf( "blueprint.json: %d bytes (%.1f%% of the 100 KB limit)\n", $bytes, 100 * $bytes / $limit );
if ( $bytes > $limit && ! $docs ) {
	fwrite( STDERR, "Too big: WordPress.org would silently drop it. Not written.\n" );
	exit( 1 );
}
if ( ! is_dir( dirname( $out ) ) ) {
	mkdir( dirname( $out ), 0777, true );
}
file_put_contents( $out, $json . "\n" );
echo "Wrote $out\n";
