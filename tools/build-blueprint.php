<?php
/**
 * Build .wordpress-org/blueprints/blueprint.json for the WordPress.org Live Preview.
 *
 * The blueprint's `runPHP` step is a whole PHP file squeezed into one JSON string.
 * Hand-escaping that is how blueprints get broken, so the seed stays a real
 * `.php` file (lintable with `php -l`) and this script emits the JSON with
 * json_encode().
 *
 *     php tools/build-blueprint.php
 *
 * Deliberately NOT included (verified against the live Playground schema):
 * - `phpExtensionBundles`: deprecated ("No longer used"), despite still appearing
 *   in the official WordPress.org example.
 * - `themeZipFile`: retired.
 *
 * `installPlugin` is included on purpose: the directory is not documented to
 * inject one, and omitting it risks previewing a vanilla WordPress.
 *
 * This tool is a development file and is excluded from the plugin zip (.distignore).
 *
 * @package Etublocks
 */

$root = dirname( __DIR__ );
$seed = $root . '/tools/demo-setup/seed.php'; // Shared with the demo-setup plugin; kept out of .wordpress-org so it is not synced to SVN assets.
$out  = $root . '/.wordpress-org/blueprints/blueprint.json';

if ( ! is_readable( $seed ) ) {
	fwrite( STDERR, "Cannot read $seed\n" );
	exit( 1 );
}

$blueprint = array(
	'$schema'           => 'https://playground.wordpress.net/blueprint-schema.json',
	'description'       => 'Etu Blocks: accessible blocks and page builder for the block editor. Lands on a landing page built entirely from Etu Blocks.',
	// Blocks are front-end output, so land on the showcase the seed builds.
	'landingPage'       => '/',
	// The seed downloads CC0 photos from the WordPress Photo Directory with
	// download_url(); PHP can only reach the network when this is on.
	'features'          => array( 'networking' => true ),
	'preferredVersions' => array(
		'php' => '8.2',
		'wp'  => 'latest',
	),
	'steps'             => array(
		array(
			'step'       => 'installPlugin',
			'pluginData' => array(
				'resource' => 'wordpress.org/plugins',
				'slug'     => 'etu-blocks',
			),
			'options'    => array( 'activate' => true ),
		),
		array(
			'step'     => 'login',
			'username' => 'admin',
		),
		array(
			'step' => 'runPHP',
			// Comments and indentation stripped: WordPress.org silently skips a
			// blueprint over 100 KB. Strings, nowdocs included, are kept as is.
			'code' => php_strip_whitespace( $seed ),
		),
	),
);

$json = json_encode( $blueprint, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
if ( false === $json ) {
	fwrite( STDERR, 'json_encode failed: ' . json_last_error_msg() . "\n" );
	exit( 1 );
}

// The directory's importer skips any blueprint over 100 KB without an error,
// and the Live Preview then reports "Missing or invalid blueprint.json file".
// (wordpress.org plugin-directory/cli/class-import.php, $asset_limits.)
$limit = 100 * 1024;
$size  = strlen( $json ) + 1;
if ( $size > $limit ) {
	fwrite( STDERR, sprintf( "Blueprint is %d bytes, over WordPress.org's %d-byte limit. Not written.\n", $size, $limit ) );
	exit( 1 );
}

file_put_contents( $out, $json . "\n" );
printf( "Wrote %s (%d bytes, %d%% of the 100 KB limit)\n", $out, $size, round( 100 * $size / $limit ) );
