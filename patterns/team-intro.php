<?php
/**
 * Pattern: Team introduction — hover pins with a dark theme.
 *
 * Ships with a bundled demo illustration; users replace it with their
 * own team photo after inserting. The names are invented placeholders,
 * there to show the shape of a real entry rather than to be kept.
 *
 * @package Pinspot
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pinspot_demo_image = esc_url( PINSPOT_URL . 'patterns/images/team.svg' );

$pinspot_hotspots = array(
	array(
		'id'          => 'hs-team-1',
		'x'           => 20,
		'y'           => 38,
		'title'       => esc_attr__( 'Amara Okafor', 'pinspot' ),
		'description' => esc_attr__( 'Creative director. Decides what we make.', 'pinspot' ),
		'markerStyle' => 'dot',
	),
	array(
		'id'          => 'hs-team-2',
		'x'           => 40,
		'y'           => 34,
		'title'       => esc_attr__( 'Jonas Lindqvist', 'pinspot' ),
		'description' => esc_attr__( 'Lead developer. Keeps the build green.', 'pinspot' ),
		'markerStyle' => 'dot',
	),
	array(
		'id'          => 'hs-team-3',
		'x'           => 60,
		'y'           => 38,
		'title'       => esc_attr__( 'Priya Raman', 'pinspot' ),
		'description' => esc_attr__( 'Head of research. Talks to everyone who writes in.', 'pinspot' ),
		'markerStyle' => 'dot',
	),
	array(
		'id'          => 'hs-team-4',
		'x'           => 79,
		'y'           => 35,
		'title'       => esc_attr__( 'Marco Bellini', 'pinspot' ),
		'description' => esc_attr__( 'Support lead. Answers before you finish asking.', 'pinspot' ),
		'markerStyle' => 'dot',
	),
);

$pinspot_attrs = array(
	'imageUrl'      => $pinspot_demo_image,
	'imageAlt'      => esc_attr__( 'Team demo image', 'pinspot' ),
	'imageWidth'    => 1200,
	'imageHeight'   => 675,
	'globalTrigger' => 'hover',
	'globalTheme'   => 'dark',
	'hotspots'      => $pinspot_hotspots,
);

return array(
	'title'         => __( 'Team introduction hotspots', 'pinspot' ),
	'description'   => __( 'Hover-triggered dot pins over a team image, each revealing a name and role in a dark tooltip. Replace the demo image and the placeholder names with your own.', 'pinspot' ),
	'categories'    => array( 'pinspot' ),
	'viewportWidth' => 1200,
	'content'       => '<!-- wp:pinspot/image-hotspots ' . wp_json_encode( $pinspot_attrs ) . ' /-->',
);
