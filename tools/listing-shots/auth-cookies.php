<?php
/**
 * auth-cookies.php from the skill, adapted: this machine has no WP-CLI, so it
 * bootstraps wp-load directly instead of running under `wp eval-file`.
 *
 * Six-hour login cookies for capture.js, so admin screens are captured without
 * a password being typed. They are as good as a password while they last:
 * scratch folder only, never committed, local development site only.
 */

define( 'WP_USE_THEMES', false );
error_reporting( E_ALL & ~E_WARNING & ~E_NOTICE & ~E_DEPRECATED );
$pinspot_wp = getenv( 'PINSPOT_WP' );
if ( ! $pinspot_wp ) {
	$pinspot_wp = 'C:/Users/RAYETUN/Local Sites/pinspot-dev/app/public';
}
require rtrim( $pinspot_wp, '/' ) . '/wp-load.php';

$admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
if ( empty( $admins ) ) {
	fwrite( STDERR, "No administrator found.\n" );
	exit( 1 );
}
$user_id = (int) $admins[0];
$expires = time() + 6 * HOUR_IN_SECONDS;

$cookies = array(
	array( 'name' => AUTH_COOKIE, 'value' => wp_generate_auth_cookie( $user_id, $expires, 'auth' ) ),
	array( 'name' => SECURE_AUTH_COOKIE, 'value' => wp_generate_auth_cookie( $user_id, $expires, 'secure_auth' ) ),
	array( 'name' => LOGGED_IN_COOKIE, 'value' => wp_generate_auth_cookie( $user_id, $expires, 'logged_in' ) ),
);

$out = __DIR__ . '/cookies.json';
file_put_contents( $out, wp_json_encode( $cookies ) );
echo "Cookies for user $user_id written to $out (6 hours).\n";
