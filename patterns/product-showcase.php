<?php
/**
 * Pattern: Product showcase — numbered pins with call-to-action buttons.
 *
 * Ships with a bundled demo illustration; users replace it with their
 * own product photo after inserting.
 *
 * @package Pinspot
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pinspot_demo_image = esc_url( PINSPOT_URL . 'patterns/images/product.svg' );

$pinspot_hotspots = array(
	array(
		'id'          => 'hs-product-1',
		'x'           => 32,
		'y'           => 68,
		'title'       => esc_attr__( 'Memory-foam cushions', 'pinspot' ),
		'description' => esc_attr__( 'They seal without pressing, and lift off to be replaced.', 'pinspot' ),
		'linkText'    => esc_attr__( 'Shop now', 'pinspot' ),
		'linkUrl'     => '#',
	),
	array(
		'id'          => 'hs-product-2',
		'x'           => 50,
		'y'           => 36,
		'title'       => esc_attr__( 'Steel headband', 'pinspot' ),
		'description' => esc_attr__( 'Holds its shape, and folds flat for a bag.', 'pinspot' ),
		'linkText'    => esc_attr__( 'Learn more', 'pinspot' ),
		'linkUrl'     => '#',
	),
	array(
		'id'          => 'hs-product-3',
		'x'           => 68,
		'y'           => 68,
		'title'       => esc_attr__( 'Controls on the cup', 'pinspot' ),
		'description' => esc_attr__( 'Volume, skip and answer, all under your thumb.', 'pinspot' ),
		'linkText'    => esc_attr__( 'Details', 'pinspot' ),
		'linkUrl'     => '#',
	),
);

$pinspot_attrs = array(
	'imageUrl'    => $pinspot_demo_image,
	'imageAlt'    => esc_attr__( 'Product demo image', 'pinspot' ),
	'imageWidth'  => 1200,
	'imageHeight' => 675,
	'hotspots'    => $pinspot_hotspots,
);

return array(
	'title'         => __( 'Product showcase hotspots', 'pinspot' ),
	'description'   => __( 'Numbered pins over a product image, each with a title, description, and a call-to-action button. Replace the demo image with your own.', 'pinspot' ),
	'categories'    => array( 'pinspot' ),
	'viewportWidth' => 1200,
	'content'       => '<!-- wp:pinspot/image-hotspots ' . wp_json_encode( $pinspot_attrs ) . ' /-->',
);
