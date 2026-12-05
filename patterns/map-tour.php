<?php
/**
 * Pattern: Map / floor-plan tour — zoomable image with grouped question pins.
 *
 * Ships with a bundled demo illustration; users replace it with their
 * own map or floor plan after inserting.
 *
 * @package Pinspot
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pinspot_demo_image = esc_url( PINSPOT_URL . 'patterns/images/map.svg' );

$pinspot_hotspots = array(
	array(
		'id'          => 'hs-map-1',
		'x'           => 23,
		'y'           => 30,
		'title'       => esc_attr__( 'City park', 'pinspot' ),
		'description' => esc_attr__( 'Open lawns, a boating lake and the bandstand.', 'pinspot' ),
		'markerStyle' => 'question',
		'animation'   => 'pulse',
		'group'       => esc_attr__( 'Green space', 'pinspot' ),
	),
	array(
		'id'          => 'hs-map-2',
		'x'           => 54,
		'y'           => 42,
		'title'       => esc_attr__( 'Museum quarter', 'pinspot' ),
		'description' => esc_attr__( 'Three galleries and the city archive.', 'pinspot' ),
		'markerStyle' => 'question',
		'animation'   => 'pulse',
		'group'       => esc_attr__( 'Culture', 'pinspot' ),
	),
	array(
		'id'          => 'hs-map-3',
		'x'           => 82,
		'y'           => 72,
		'title'       => esc_attr__( 'Riverside market', 'pinspot' ),
		'description' => esc_attr__( 'Open Saturday and Sunday, nine until four.', 'pinspot' ),
		'markerStyle' => 'question',
		'animation'   => 'pulse',
		'group'       => esc_attr__( 'Markets', 'pinspot' ),
	),
);

$pinspot_attrs = array(
	'imageUrl'      => $pinspot_demo_image,
	'imageAlt'      => esc_attr__( 'Map demo image', 'pinspot' ),
	'imageWidth'    => 1200,
	'imageHeight'   => 675,
	'enableZoom'    => true,
	'maxZoom'       => 4,
	'enableFilters' => true,
	'hotspots'      => $pinspot_hotspots,
);

return array(
	'title'         => __( 'Zoomable map tour', 'pinspot' ),
	'description'   => __( 'A zoom-and-pan enabled map with pulsing question-mark pins, grouped so visitors can filter the map down to what they came for — ideal for maps, floor plans, or infographics. Replace the demo image with your own.', 'pinspot' ),
	'categories'    => array( 'pinspot' ),
	'keywords'      => array( 'map', 'floor plan', 'zoom', 'filter' ),
	'viewportWidth' => 1200,
	'content'       => '<!-- wp:pinspot/image-hotspots ' . wp_json_encode( $pinspot_attrs ) . ' /-->',
);
