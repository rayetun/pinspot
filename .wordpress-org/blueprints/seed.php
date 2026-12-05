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
 * - The block is the point, so each pattern is wrapped in a full-width group with
 *   its own content width. The surrounding prose keeps the theme's narrower
 *   measure, which gives the page a text column and a wide image.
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

/** PinSpot's own pale tint, from the plugin banner. Used sparingly. */
const PINSPOT_PREVIEW_TINT = '#f2f4ff';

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
	// The bands are the full width of the screen, and the heading spans it, but
	// a sentence that runs the whole width of a desktop monitor cannot be read.
	// 62ch is about as wide as prose goes before the eye loses the next line.
	return '<!-- wp:heading --><h2 class="wp-block-heading">' . esc_html( $heading ) . '</h2><!-- /wp:heading -->'
		. '<!-- wp:paragraph --><p style="max-width:62ch">' . esc_html( $line ) . '</p><!-- /wp:paragraph -->';
};

/**
 * A full-width band: edge to edge, with only a gutter holding it off the sides.
 *
 * The layout is "default", not "constrained", so nothing inside is pulled back
 * to the theme's prose measure — the image fills the screen and the heading
 * above it starts at the same left edge. A plugin whose whole subject is a
 * large interactive image should not render that image as the smallest thing
 * on the page.
 *
 * @param string $inner Block markup to wrap.
 * @param string $bg    Optional background colour; adds vertical padding too.
 * @param string $extra Optional extra class, used to size the block to the image.
 * @return string
 */
$pinspot_band = static function ( $inner, $bg = '', $extra = '' ) {
	// Below 1600px this is just a gutter. Above it, the padding grows to take
	// up the slack, which caps the content at 1600 and centres it without a
	// max-width — so every child still starts at the same left edge instead of
	// being centred one by one, which is what a constrained layout would do.
	$gutter = 'max(clamp(24px, 4vw, 64px), calc((100% - 1600px) / 2))';
	$pad    = array(
		'left'  => $gutter,
		'right' => $gutter,
	);
	if ( '' !== $bg ) {
		$pad['top']    = 'clamp(48px, 6vw, 88px)';
		$pad['bottom'] = 'clamp(48px, 6vw, 88px)';
	}

	$attrs = array(
		'align'  => 'full',
		'style'  => array( 'spacing' => array( 'padding' => $pad ) ),
		'layout' => array( 'type' => 'default' ),
	);
	if ( '' !== $extra ) {
		$attrs['className'] = $extra;
	}
	if ( '' !== $bg ) {
		$attrs['style']['color'] = array( 'background' => $bg );
	}

	$css = '';
	foreach ( $pad as $pinspot_side => $pinspot_value ) {
		$css .= 'padding-' . $pinspot_side . ':' . $pinspot_value . ';';
	}
	if ( '' !== $bg ) {
		$css = 'background-color:' . $bg . ';' . $css;
	}

	return '<!-- wp:group ' . wp_json_encode( $attrs ) . ' -->'
		. '<div class="wp-block-group alignfull' . ( '' !== $bg ? ' has-background' : '' )
		. ( '' !== $extra ? ' ' . $extra : '' ) . '"'
		. ' style="' . $css . '">' . $inner . '</div>'
		. '<!-- /wp:group -->';
};

/**
 * Return pattern markup with the accessible list switched off.
 *
 * The list is a real feature and one block on this page keeps it, with a line
 * of copy saying what it is. Three of them in a row only makes the page long,
 * and a visitor gives up scrolling before reaching the next image. Done by
 * parsing the block rather than by patching its JSON, so it cannot go stale.
 *
 * @param string $markup Block markup.
 * @return string
 */
$pinspot_no_list = static function ( $markup ) {
	$blocks = parse_blocks( $markup );
	foreach ( $blocks as $pinspot_i => $pinspot_block ) {
		if ( 'pinspot/image-hotspots' === $pinspot_block['blockName'] ) {
			$blocks[ $pinspot_i ]['attrs']['showList'] = false;
		}
	}
	return serialize_blocks( $blocks );
};

/**
 * A row of buttons.
 *
 * @param array $links Array of array( label, href, bool $outline ).
 * @return string
 */
$pinspot_buttons = static function ( array $links ) {
	$out = '';
	foreach ( $links as $link ) {
		list( $pinspot_label, $pinspot_href, $pinspot_outline ) = $link;
		$class = $pinspot_outline ? ' is-style-outline' : '';
		$out  .= '<!-- wp:button' . ( $pinspot_outline ? ' {"className":"is-style-outline"}' : '' ) . ' -->'
			. '<div class="wp-block-button' . $class . '">'
			. '<a class="wp-block-button__link wp-element-button" href="' . esc_url( $pinspot_href ) . '">'
			. esc_html( $pinspot_label ) . '</a></div><!-- /wp:button -->';
	}
	return '<!-- wp:buttons {"layout":{"type":"flex","flexWrap":"wrap"}} -->'
		. '<div class="wp-block-buttons">' . $out . '</div><!-- /wp:buttons -->';
};

$pinspot_spacer = '<!-- wp:spacer {"height":"64px"} --><div style="height:64px" aria-hidden="true" class="wp-block-spacer"></div><!-- /wp:spacer -->';

/**
 * Create (or reuse) a published page.
 *
 * Note the wp_slash(): wp_insert_post() unslashes post_content, which would eat the
 * backslashes in the pattern JSON's \uXXXX escapes and break the block's attributes.
 *
 * @param string $slug    Page slug.
 * @param string $title   Page title.
 * @param string $content Block markup.
 * @param int    $order   Menu order, which is what the header's page list sorts on.
 * @return int Post id, or 0 on failure.
 */
$pinspot_page = static function ( $slug, $title, $content, $order = 0 ) {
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
			'menu_order'   => $order,
			'post_content' => wp_slash( $content ),
		)
	);
	return is_wp_error( $id ) ? 0 : (int) $id;
};

/**
 * Create or replace a block template or template part for the active theme.
 *
 * @param string $type    wp_template or wp_template_part.
 * @param string $slug    Template slug.
 * @param string $title   Human title.
 * @param string $content Block markup.
 * @param string $area    Template part area, for wp_template_part only.
 * @return int Post id, or 0 on failure.
 */
$pinspot_template = static function ( $type, $slug, $title, $content, $area = '' ) {
	$found = get_posts(
		array(
			'post_type'        => $type,
			'name'             => $slug,
			'post_status'      => 'any',
			'numberposts'      => 1,
			'suppress_filters' => false,
		)
	);
	if ( $found ) {
		$id = (int) $found[0]->ID;
		wp_update_post(
			array(
				'ID'           => $id,
				'post_content' => wp_slash( $content ),
			)
		);
	} else {
		$id = wp_insert_post(
			array(
				'post_type'    => $type,
				'post_name'    => $slug,
				'post_title'   => $title,
				'post_status'  => 'publish',
				'post_content' => wp_slash( $content ),
			)
		);
		$id = is_wp_error( $id ) ? 0 : (int) $id;
	}
	if ( $id ) {
		wp_set_object_terms( $id, get_stylesheet(), 'wp_theme' );
		if ( '' !== $area ) {
			wp_set_object_terms( $id, $area, 'wp_template_part_area' );
		}
	}
	return $id;
};

// ---------------------------------------------------------------------------
// Clear WordPress's own starter content away. "Sample Page" in the navigation
// and "Hello world!" in the archive are what an unfinished demo looks like.
// ---------------------------------------------------------------------------

foreach ( array( array( 'sample-page', 'page' ), array( 'hello-world', 'post' ) ) as $pinspot_junk ) {
	$pinspot_found = get_page_by_path( $pinspot_junk[0], OBJECT, $pinspot_junk[1] );
	if ( $pinspot_found ) {
		wp_delete_post( (int) $pinspot_found->ID, true );
	}
}

// ---------------------------------------------------------------------------
// Secondary demo pages — one feature each.
// ---------------------------------------------------------------------------

$pinspot_pages = array();

$pinspot_map = $pinspot_pattern( 'map-tour' );
if ( '' !== $pinspot_map ) {
	$pinspot_pages['maps'] = $pinspot_page(
		'maps-and-plans',
		__( 'Maps & plans', 'pinspot' ),
		$pinspot_band(
			$pinspot_intro(
				__( 'Zoom, pan and filter', 'pinspot' ),
				__( 'Zoom and pan are switched on, so visitors can magnify a dense plan and the pins stay anchored. Use the chips above the image to show or hide groups of pins.', 'pinspot' )
			) . $pinspot_map,
			'',
			'pinspot-fit'
		),
		10
	);
}

$pinspot_product = $pinspot_pattern( 'product-showcase' );
if ( '' !== $pinspot_product ) {
	$pinspot_pages['product'] = $pinspot_page(
		'product-features',
		__( 'Product features', 'pinspot' ),
		$pinspot_band(
			$pinspot_intro(
				__( 'Call out features on a product shot', 'pinspot' ),
				__( 'Numbered pins with a short description and a call-to-action button on each one. Every pin can link anywhere you like.', 'pinspot' )
			) . $pinspot_product,
			'',
			'pinspot-fit'
		),
		20
	);
}

$pinspot_team = $pinspot_pattern( 'team-intro' );
if ( '' !== $pinspot_team ) {
	$pinspot_pages['team'] = $pinspot_page(
		'meet-the-team',
		__( 'Meet the team', 'pinspot' ),
		$pinspot_band(
			$pinspot_intro(
				__( 'Introduce people on one photo', 'pinspot' ),
				__( 'A pin on each person, each opening a tooltip with a name, a role and a link.', 'pinspot' )
			) . $pinspot_team,
			'',
			'pinspot-fit'
		),
		30
	);
}

// ---------------------------------------------------------------------------
// The front page — several configurations of the same block, so a visitor can
// see the range without hunting for it.
// ---------------------------------------------------------------------------

$pinspot_home = $pinspot_band(
	'<!-- wp:heading {"level":1,"style":{"typography":{"lineHeight":"1.1"}},"fontSize":"xx-large"} -->'
	. '<h1 class="wp-block-heading has-xx-large-font-size" style="line-height:1.1">'
	. esc_html__( 'Pin anything to any image', 'pinspot' )
	. '</h1><!-- /wp:heading -->'
	// A measure on the lead line only: the band is the full screen, but a
	// sentence running the whole width of a desktop monitor is unreadable.
	. '<!-- wp:paragraph {"fontSize":"medium","style":{"layout":{"selfStretch":"fixed","flexSize":"62ch"}}} -->'
	. '<p class="has-medium-font-size" style="max-width:62ch">'
	. esc_html__( 'Rooms on a floor plan, products in a photo, people in a group shot. Everything below is the PinSpot block running live on this site — click any pin. Nothing here is a screenshot.', 'pinspot' )
	. '</p><!-- /wp:paragraph -->'
	. $pinspot_buttons(
		array(
			array( __( 'Open the PinSpot dashboard', 'pinspot' ), admin_url( 'admin.php?page=pinspot' ), false ),
			array( __( 'Edit this page', 'pinspot' ), admin_url( 'edit.php?post_type=page' ), true ),
		)
	),
	PINSPOT_PREVIEW_TINT
);

$pinspot_floor = $pinspot_pattern( 'floor-plan' );
if ( '' !== $pinspot_floor ) {
	$pinspot_home .= $pinspot_spacer . $pinspot_band(
		$pinspot_intro(
			__( 'Several images in one block', 'pinspot' ),
			__( 'Use the Ground floor / First floor control to switch image. Each floor keeps its own pins, the category chips work across both, and the guided tour below walks the whole building.', 'pinspot' )
		) . $pinspot_no_list( $pinspot_floor ),
		'',
		'pinspot-fit-tall'
	);
}

$pinspot_shop = $pinspot_pattern( 'shop-the-look' );
if ( '' !== $pinspot_shop ) {
	$pinspot_home .= $pinspot_spacer . $pinspot_band(
		$pinspot_intro(
			__( 'Shop the look', 'pinspot' ),
			__( 'A pin on every item, each opening a tooltip with a short line and a button. Filter by Seating, Lighting or Decor. The text list underneath is the optional text alternative for screen readers and search engines — you can switch it on for any block.', 'pinspot' )
		) . $pinspot_shop,
		'',
		'pinspot-fit'
	);
}

$pinspot_ba = $pinspot_pattern( 'before-after' );
if ( '' !== $pinspot_ba ) {
	$pinspot_home .= $pinspot_spacer . $pinspot_band(
		$pinspot_intro(
			__( 'Before and after', 'pinspot' ),
			__( 'The same two-image trick used as a comparison. Each version carries its own annotations.', 'pinspot' )
		) . $pinspot_no_list( $pinspot_ba ),
		'',
		'pinspot-fit'
	);
}

// Links to the rest, so nothing is stranded if the theme shows no menu.
if ( $pinspot_pages ) {
	$pinspot_links = array();
	foreach ( $pinspot_pages as $pinspot_id ) {
		if ( $pinspot_id ) {
			$pinspot_links[] = array( get_the_title( $pinspot_id ), get_permalink( $pinspot_id ), true );
		}
	}
	if ( $pinspot_links ) {
		$pinspot_home .= $pinspot_spacer
			. $pinspot_band(
				$pinspot_intro(
					__( 'More examples', 'pinspot' ),
					__( 'Other things the same block does.', 'pinspot' )
				)
				. $pinspot_buttons( $pinspot_links )
			);
	}
}

$pinspot_home .= $pinspot_spacer
	. $pinspot_band(
		$pinspot_intro(
			__( 'Build one yourself', 'pinspot' ),
			__( 'This is a real WordPress site and you are signed in as the administrator. Open the PinSpot dashboard, pick a starter pattern, and it opens a draft page ready to edit — or add the PinSpot block to a page of your own and drop pins straight onto your image.', 'pinspot' )
		)
		. $pinspot_buttons(
			array(
				array( __( 'Pick a starter pattern', 'pinspot' ), admin_url( 'admin.php?page=pinspot' ), false ),
				array( __( 'Start a blank page', 'pinspot' ), admin_url( 'post-new.php?post_type=page' ), true ),
			)
		),
		PINSPOT_PREVIEW_TINT
	);

$pinspot_front = $pinspot_page( 'pinspot-demo', __( 'Home', 'pinspot' ), $pinspot_home );

if ( $pinspot_front ) {
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $pinspot_front );

	// The hero is the page's own heading. Without this template the theme prints
	// the page title above it and the visitor reads two titles in a row.
	$pinspot_template(
		'wp_template',
		'front-page',
		'Front Page',
		'<!-- wp:template-part {"slug":"header","tagName":"header"} /-->'
		. '<!-- wp:group {"tagName":"main","layout":{"type":"constrained"}} -->'
		. '<main class="wp-block-group"><!-- wp:post-content {"align":"full","layout":{"type":"constrained"}} /--></main>'
		. '<!-- /wp:group -->'
		. '<!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->'
	);
}

// The stock footer is eight links to pages this site does not have.
$pinspot_template(
	'wp_template_part',
	'footer',
	'Footer',
	'<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"48px","bottom":"48px","left":"24px","right":"24px"}}},"layout":{"type":"constrained"}} -->'
	. '<div class="wp-block-group alignfull" style="padding-top:48px;padding-right:24px;padding-bottom:48px;padding-left:24px">'
	. '<!-- wp:paragraph {"align":"center","fontSize":"small"} --><p class="has-text-align-center has-small-font-size">'
	. esc_html__( 'A live WordPress site running the PinSpot plugin. Edit anything you like — nothing here is saved.', 'pinspot' )
	. '</p><!-- /wp:paragraph -->'
	. '</div><!-- /wp:group -->',
	'footer'
);

// Keep a whole demo image on screen. The block is sized from the viewport's
// HEIGHT and the image's aspect ratio rather than from the width of the page,
// so a visitor never has to scroll to see what a pin is pinned to — which is
// the one thing the preview exists to show.
//
// The cap goes on the block, never on the <img>. The plugin sets the image to
// width:100% precisely so marker percentages map onto the image box; capping
// the image alone would leave the markers behind. Capping the block shrinks
// both together.
//
// margin 0 rather than the plugin's auto, so the image keeps the same left
// edge as the heading above it instead of centring on its own.
$pinspot_css = '.wp-block-pinspot-image-hotspots{margin-left:0;margin-right:0}'
	. '.pinspot-fit .wp-block-pinspot-image-hotspots{max-width:min(100%, calc(66vh * 16 / 9))}'
	. '.pinspot-fit-tall .wp-block-pinspot-image-hotspots{max-width:min(100%, calc(66vh * 3 / 2))}';

if ( function_exists( 'wp_update_custom_css_post' ) ) {
	wp_update_custom_css_post( $pinspot_css );
}

update_option( 'blogname', 'PinSpot Demo' );
update_option( 'blogdescription', __( 'Interactive image hotspots for WordPress', 'pinspot' ) );

// Don't nag a preview visitor for a review they cannot leave from here.
update_option( 'pinspot_review', array( 'dismissed' => true ) );

update_option( 'pinspot_preview_seeded', 1 );
