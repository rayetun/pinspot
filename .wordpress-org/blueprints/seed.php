<?php
/**
 * Seed content for the WordPress.org Live Preview (WordPress Playground).
 *
 * This file is NOT shipped in the plugin zip (/.wordpress-org is distignored).
 * It is embedded verbatim into blueprints/blueprint.json by tools/build-blueprint.php,
 * so keep it a real, lintable PHP file and regenerate the blueprint after editing:
 *
 *     php tools/build-blueprint.php
 *
 * Design notes:
 * - The demo pages are built from PinSpot's own registered starter patterns rather
 *   than hand-written block markup. That dogfoods the real patterns, cannot drift
 *   out of step with them, and shows a visitor exactly what the "Try a starter
 *   pattern" button in the dashboard would give them.
 * - Every image already ships inside the plugin (patterns/images/*.svg), so the
 *   seed makes no network calls and generates nothing.
 * - Guarded and idempotent throughout: a fatal here breaks the whole preview.
 *
 * @package Pinspot
 */

// Playground runs this file on its own, outside any WordPress request.
require_once '/wordpress/wp-load.php';

// Idempotent — Playground may run steps more than once.
if ( get_option( 'pinspot_preview_seeded' ) ) {
	return;
}

// Guard on our own class: never fatal if the plugin failed to load.
if ( ! class_exists( 'Pinspot_Plugin' ) || ! class_exists( 'WP_Block_Patterns_Registry' ) ) {
	return;
}

$pinspot_registry = WP_Block_Patterns_Registry::get_instance();

/**
 * The block markup of one registered PinSpot pattern.
 *
 * @param string $slug Pattern slug without the `pinspot/` prefix.
 * @return string Block markup, or '' when the pattern is not registered.
 */
$pinspot_pattern = static function ( $slug ) use ( $pinspot_registry ) {
	$name = 'pinspot/' . $slug;
	if ( ! $pinspot_registry->is_registered( $name ) ) {
		return '';
	}
	$pattern = $pinspot_registry->get_registered( $name );
	return empty( $pattern['content'] ) ? '' : (string) $pattern['content'];
};

/** Heading + one explanatory line, the way the skill recommends framing each demo. */
$pinspot_intro = static function ( $heading, $line ) {
	return '<!-- wp:heading --><h2 class="wp-block-heading">' . esc_html( $heading ) . '</h2><!-- /wp:heading -->'
		. '<!-- wp:paragraph --><p>' . esc_html( $line ) . '</p><!-- /wp:paragraph -->';
};

$pinspot_spacer = '<!-- wp:spacer {"height":"56px"} --><div style="height:56px" aria-hidden="true" class="wp-block-spacer"></div><!-- /wp:spacer -->';

/**
 * Create (or reuse) a published page.
 *
 * @param string $slug    Page slug.
 * @param string $title   Page title.
 * @param string $content Block markup.
 * @return int Post id, or 0 on failure.
 */
$pinspot_page = static function ( $slug, $title, $content ) {
	$existing = get_page_by_path( $slug, OBJECT, 'page' );
	if ( $existing ) {
		return (int) $existing->ID;
	}
	$id = wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => $title,
			'post_name'    => $slug,
			'post_content' => $content,
		)
	);
	return is_wp_error( $id ) ? 0 : (int) $id;
};

// ---------------------------------------------------------------------------
// Secondary demo pages — one feature each.
// ---------------------------------------------------------------------------

$pinspot_pages = array();

$pinspot_map = $pinspot_pattern( 'map-tour' );
if ( '' !== $pinspot_map ) {
	$pinspot_pages['maps'] = $pinspot_page(
		'maps-and-plans',
		__( 'Maps & plans', 'pinspot' ),
		$pinspot_intro(
			__( 'Zoom, pan and filter', 'pinspot' ),
			__( 'Zoom and pan are switched on, so visitors can magnify a dense plan and the pins stay anchored. Use the chips above the image to show or hide groups of pins.', 'pinspot' )
		) . $pinspot_map
	);
}

$pinspot_product = $pinspot_pattern( 'product-showcase' );
if ( '' !== $pinspot_product ) {
	$pinspot_pages['product'] = $pinspot_page(
		'product-features',
		__( 'Product features', 'pinspot' ),
		$pinspot_intro(
			__( 'Call out features on a product shot', 'pinspot' ),
			__( 'Numbered pins with a short description and a call-to-action button on each one. Every pin can link anywhere you like.', 'pinspot' )
		) . $pinspot_product
	);
}

$pinspot_team = $pinspot_pattern( 'team-intro' );
if ( '' !== $pinspot_team ) {
	$pinspot_pages['team'] = $pinspot_page(
		'meet-the-team',
		__( 'Meet the team', 'pinspot' ),
		$pinspot_intro(
			__( 'Introduce people on one photo', 'pinspot' ),
			__( 'A pin on each person, each opening a tooltip with a name, a role and a link.', 'pinspot' )
		) . $pinspot_team
	);
}

// ---------------------------------------------------------------------------
// The front page — several configurations of the same block, so a visitor can
// see the range without hunting for it.
// ---------------------------------------------------------------------------

$pinspot_home = '<!-- wp:heading {"level":1} --><h1 class="wp-block-heading">'
	. esc_html__( 'Interactive image hotspots', 'pinspot' )
	. '</h1><!-- /wp:heading -->'
	. '<!-- wp:paragraph --><p>'
	. esc_html__( 'Everything below is the PinSpot block, running live. Click any pin — none of this is a screenshot.', 'pinspot' )
	. '</p><!-- /wp:paragraph -->';

$pinspot_floor = $pinspot_pattern( 'floor-plan' );
if ( '' !== $pinspot_floor ) {
	$pinspot_home .= $pinspot_spacer . $pinspot_intro(
		__( 'Several images in one block', 'pinspot' ),
		__( 'Use the Ground floor / First floor control to switch image. Each floor keeps its own pins, the category chips work across both, and the guided tour below walks the whole building.', 'pinspot' )
	) . $pinspot_floor;
}

$pinspot_shop = $pinspot_pattern( 'shop-the-look' );
if ( '' !== $pinspot_shop ) {
	$pinspot_home .= $pinspot_spacer . $pinspot_intro(
		__( 'Shop the look', 'pinspot' ),
		__( 'A pin on every item, each opening a tooltip with a short line and a button. Filter by Seating, Lighting or Decor.', 'pinspot' )
	) . $pinspot_shop;
}

$pinspot_ba = $pinspot_pattern( 'before-after' );
if ( '' !== $pinspot_ba ) {
	$pinspot_home .= $pinspot_spacer . $pinspot_intro(
		__( 'Before and after', 'pinspot' ),
		__( 'The same two-image trick used as a comparison. Each version carries its own annotations.', 'pinspot' )
	) . $pinspot_ba;
}

// Links to the rest, so nothing is stranded if the theme shows no menu.
if ( $pinspot_pages ) {
	$pinspot_links = array();
	foreach ( $pinspot_pages as $pinspot_id ) {
		if ( $pinspot_id ) {
			$pinspot_links[] = '<!-- wp:list-item --><li><a href="' . esc_url( get_permalink( $pinspot_id ) ) . '">'
				. esc_html( get_the_title( $pinspot_id ) ) . '</a></li><!-- /wp:list-item -->';
		}
	}
	if ( $pinspot_links ) {
		$pinspot_home .= $pinspot_spacer
			. $pinspot_intro(
				__( 'More examples', 'pinspot' ),
				__( 'Other things the same block does.', 'pinspot' )
			)
			. '<!-- wp:list --><ul class="wp-block-list">' . implode( '', $pinspot_links ) . '</ul><!-- /wp:list -->';
	}
}

$pinspot_home .= $pinspot_spacer
	. $pinspot_intro(
		__( 'Build one yourself', 'pinspot' ),
		__( 'Open PinSpot in the dashboard and choose a starter pattern, or add the PinSpot block to any page and drop pins straight onto your own image.', 'pinspot' )
	);

$pinspot_front = $pinspot_page( 'pinspot-demo', __( 'PinSpot demo', 'pinspot' ), $pinspot_home );

if ( $pinspot_front ) {
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $pinspot_front );
}

update_option( 'blogname', 'PinSpot Demo' );
update_option( 'blogdescription', __( 'Interactive image hotspots for WordPress', 'pinspot' ) );

// Don't nag a preview visitor for a review they cannot leave from here.
update_option( 'pinspot_review', array( 'dismissed' => true ) );

update_option( 'pinspot_preview_seeded', 1 );
