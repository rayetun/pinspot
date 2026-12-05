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
 * - `phpExtensionBundles` — deprecated ("No longer used"), despite still appearing
 *   in the official WordPress.org example.
 * - `themeZipFile` — retired.
 *
 * `installPlugin` is included on purpose: the directory is not documented to
 * inject one, and omitting it risks previewing a vanilla WordPress.
 *
 * @package Pinspot
 */

$root = dirname( __DIR__ );
$seed = $root . '/.wordpress-org/blueprints/seed.php';
$out  = $root . '/.wordpress-org/blueprints/blueprint.json';

if ( ! is_readable( $seed ) ) {
	fwrite( STDERR, "Cannot read $seed\n" );
	exit( 1 );
}

$blueprint = array(
	'$schema'           => 'https://playground.wordpress.net/blueprint-schema.json',
	'description'       => 'PinSpot — interactive image hotspots and image maps. Lands on a live demo page; click any pin.',
	// PinSpot's whole point is front-end output, so land on the showcase the
	// seed builds rather than on an admin screen.
	'landingPage'       => '/',
	'preferredVersions' => array(
		'php' => '8.2',
		'wp'  => 'latest',
	),
	'steps'             => array(
		array(
			'step'       => 'installPlugin',
			'pluginData' => array(
				'resource' => 'wordpress.org/plugins',
				'slug'     => 'pinspot',
			),
			'options'    => array( 'activate' => true ),
		),
		array(
			'step'     => 'login',
			'username' => 'admin',
		),
		array(
			'step' => 'runPHP',
			'code' => file_get_contents( $seed ),
		),
	),
);

$json = json_encode( $blueprint, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
if ( false === $json ) {
	fwrite( STDERR, 'json_encode failed: ' . json_last_error_msg() . "\n" );
	exit( 1 );
}

file_put_contents( $out, $json . "\n" );
printf( "Wrote %s (%d bytes)\n", $out, strlen( $json ) );
