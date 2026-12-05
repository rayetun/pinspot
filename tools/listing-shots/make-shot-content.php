<?php
/**
 * Demo pages for the WordPress.org listing screenshots.
 *
 * Deliberately generic and own-branded: an invented studio, no real people,
 * no third-party trademarks, @example.com addresses only. Reuses images
 * already in the dev site's media library.
 *
 *   php -c <local php.ini> make-shot-content.php
 */

define( 'WP_USE_THEMES', false );
error_reporting( E_ALL & ~E_WARNING & ~E_NOTICE & ~E_DEPRECATED );
$pinspot_wp = getenv( 'PINSPOT_WP' );
if ( ! $pinspot_wp ) {
	$pinspot_wp = 'C:/Users/RAYETUN/Local Sites/pinspot-dev/app/public';
}
require rtrim( $pinspot_wp, '/' ) . '/wp-load.php';

$admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
wp_set_current_user( (int) $admins[0] );

/** An attachment as [id, url, w, h]. */
function shot_img( $id ) {
	$m = wp_get_attachment_metadata( $id );
	return array(
		'id'  => (int) $id,
		'url' => wp_get_attachment_url( $id ),
		'w'   => isset( $m['width'] ) ? (int) $m['width'] : 0,
		'h'   => isset( $m['height'] ) ? (int) $m['height'] : 0,
	);
}

/** Spread an image's id/url/size across a block or layer array. */
function shot_with( $img, $extra = array() ) {
	return array_merge(
		array(
			'imageId'     => $img['id'],
			'imageUrl'    => $img['url'],
			'imageWidth'  => $img['w'],
			'imageHeight' => $img['h'],
		),
		$extra
	);
}

function shot_block( $attrs ) {
	return '<!-- wp:pinspot/image-hotspots ' . wp_json_encode( $attrs ) . ' /-->';
}

function shot_page( $slug, $title, $content, $type = 'page' ) {
	$ex = get_page_by_path( $slug, OBJECT, $type );
	$a  = array(
		'post_type'    => $type,
		'post_status'  => 'publish',
		'post_title'   => $title,
		'post_name'    => $slug,
		'post_content' => wp_slash( $content ),
	);
	if ( $ex ) {
		$a['ID'] = $ex->ID;
		$id      = wp_update_post( $a );
	} else {
		$id = wp_insert_post( $a );
	}
	printf( "  %-18s #%-6d %s\n", $slug, $id, get_permalink( $id ) );
	return (int) $id;
}

/* ------------------------------------------------------------ The images */

$room_after  = shot_img( 27695 ); // Scandinavian living room, renovated.
$room_before = shot_img( 27694 ); // The same room, before.
$lounge      = shot_img( 27689 ); // A second living room, more objects in frame.
$shop        = shot_img( 832 );   // Living room styled for "shop the look".
$floor_g     = shot_img( 27691 ); // Ground floor.
$floor_1     = shot_img( 27692 ); // First floor.
$plan        = shot_img( 831 );   // Labelled 3D apartment plan — good for areas.
$city        = shot_img( 834 );   // City map — good for filters and the tour.
$pano        = shot_img( 963 );   // Wide city panorama — good for zoom and pan.
$plan2       = shot_img( 27688 ); // Two floors on one plan — good for media in a tooltip.

/* ------------------------------------------- 1. Rich tooltip on a photo */

$tooltip_hotspots = array(
	array(
		'id'          => 'sh-1',
		'x'           => 50,
		'y'           => 54,
		'markerStyle' => 'number',
		'animation'   => 'pulse',
		'title'       => 'Linen three-seater',
		'description' => 'Washable cover, solid oak legs. About four weeks to arrive.',
		'linkText'    => 'View product',
		'linkUrl'     => '#',
	),
	array( 'id' => 'sh-2', 'x' => 52, 'y' => 27, 'markerStyle' => 'number', 'title' => 'Framed prints', 'description' => 'A set of three, in white oak frames.' ),
	array( 'id' => 'sh-3', 'x' => 84, 'y' => 44, 'markerStyle' => 'number', 'title' => 'Brass floor lamp', 'description' => 'Dimmable, with a linen shade.' ),
	array( 'id' => 'sh-4', 'x' => 15, 'y' => 34, 'markerStyle' => 'number', 'title' => 'Fiddle-leaf fig', 'description' => 'Two metres tall, in a woven basket.' ),
	array( 'id' => 'sh-5', 'x' => 30, 'y' => 86, 'markerStyle' => 'number', 'title' => 'Jute rug', 'description' => 'Hand-woven, 200 by 300 centimetres.' ),
);

shot_page(
	'shot-tooltip',
	'Shot: tooltip',
	shot_block( shot_with( $room_after, array(
		'imageAlt'     => 'A living room with a linen sofa and framed prints',
		'globalTheme'  => 'light',
		'tooltipWidth' => 300,
		'hotspots'     => $tooltip_hotspots,
	) ) )
);

/* ------------------------------- 2. Several images in one block (layers) */

shot_page(
	'shot-layers',
	'Shot: layers',
	shot_block( array(
		'globalTheme'   => 'light',
		'enableFilters' => true,
		'layers'        => array(
			shot_with( $floor_g, array(
				'id'       => 'layer-1',
				'name'     => 'Ground floor',
				'imageAlt' => 'Ground floor plan',
				'hotspots' => array(
					array( 'id' => 'g-1', 'x' => 50, 'y' => 23, 'title' => 'Terrace', 'description' => 'South facing, with room for a table and four chairs.', 'group' => 'Outdoor' ),
					array( 'id' => 'g-2', 'x' => 34, 'y' => 42, 'title' => 'Kitchen', 'description' => 'Induction hob, double oven, stone worktop.', 'group' => 'Service' ),
					array( 'id' => 'g-3', 'x' => 66, 'y' => 49, 'title' => 'Dining', 'description' => 'Seats six, under a wide pendant.', 'group' => 'Living' ),
					array( 'id' => 'g-4', 'x' => 40, 'y' => 76, 'title' => 'Living room', 'description' => 'Corner sofa, wood floor, double aspect.', 'group' => 'Living' ),
					array( 'id' => 'g-5', 'x' => 66, 'y' => 71, 'title' => 'Utility', 'description' => 'Washer, dryer and the stair cupboard.', 'group' => 'Service' ),
				),
			) ),
			shot_with( $floor_1, array(
				'id'       => 'layer-2',
				'name'     => 'First floor',
				'imageAlt' => 'First floor plan',
				'hotspots' => array(
					array( 'id' => 'f-1', 'x' => 30, 'y' => 30, 'title' => 'Main bedroom', 'description' => 'Fitted wardrobes along the long wall.', 'group' => 'Living' ),
					array( 'id' => 'f-2', 'x' => 70, 'y' => 32, 'title' => 'Second bedroom', 'description' => 'Doubles as a study.', 'group' => 'Living' ),
					array( 'id' => 'f-3', 'x' => 52, 'y' => 68, 'title' => 'Bathroom', 'description' => 'Walk-in shower and a heated rail.', 'group' => 'Service' ),
					array( 'id' => 'f-4', 'x' => 22, 'y' => 74, 'title' => 'Balcony', 'description' => 'Looks over the garden.', 'group' => 'Outdoor' ),
				),
			) ),
		),
	) )
);

/* ---------------------------------------------- 3. Before and after pair */

shot_page(
	'shot-beforeafter',
	'Shot: before and after',
	shot_block( array(
		'globalTheme' => 'light',
		'enableTour'  => true,
		'layers'      => array(
			shot_with( $room_before, array(
				'id'       => 'layer-1',
				'name'     => 'Before',
				'imageAlt' => 'The room before the work started',
				'hotspots' => array(
					array( 'id' => 'b-1', 'x' => 52, 'y' => 32, 'title' => 'Damp on the back wall', 'description' => 'Traced to a blocked gutter outside.' ),
					array( 'id' => 'b-2', 'x' => 54, 'y' => 63, 'title' => 'The old sofa', 'description' => 'Past saving. Collected for re-upholstery.' ),
					array( 'id' => 'b-3', 'x' => 26, 'y' => 85, 'title' => 'Original floorboards', 'description' => 'Sound underneath, so they stayed.' ),
				),
			) ),
			shot_with( $room_after, array(
				'id'       => 'layer-2',
				'name'     => 'After',
				'imageAlt' => 'The same room once the work was finished',
				'hotspots' => array(
					array( 'id' => 'a-1', 'x' => 52, 'y' => 27, 'title' => 'Replastered and painted', 'description' => 'Two coats, in a warm off-white.' ),
					array( 'id' => 'a-2', 'x' => 50, 'y' => 54, 'title' => 'New linen sofa', 'description' => 'Washable cover, solid oak legs.' ),
					array( 'id' => 'a-3', 'x' => 30, 'y' => 86, 'title' => 'Boards sanded and oiled', 'description' => 'The same floor, three days of work.' ),
				),
			) ),
		),
	) )
);

/* -------------------------------------------- 4. Drawn clickable areas */

shot_page(
	'shot-areas',
	'Shot: areas',
	shot_block( shot_with( $plan, array(
		'imageAlt'     => 'A labelled plan of a two-bedroom apartment',
		'globalTheme'  => 'light',
		'tooltipWidth' => 280,
		'hotspots'     => array(
			array(
				'id' => 'ar-1', 'shape' => 'rect',
				'rect' => array( 'x' => 6, 'y' => 48, 'w' => 30, 'h' => 36 ),
				'title' => 'Living room', 'description' => 'Five metres by four, double aspect.',
				'markerColor' => '#4f6bff', 'shapeOpacity' => 30,
			),
			array(
				'id' => 'ar-2', 'shape' => 'circle',
				'rect' => array( 'x' => 10, 'y' => 16, 'w' => 20, 'h' => 26 ),
				'title' => 'Kitchen', 'description' => 'Galley layout, with a window over the sink.',
				'markerColor' => '#5a3ddf', 'shapeOpacity' => 32,
			),
			array(
				'id' => 'ar-3', 'shape' => 'polygon',
				'points' => array(
					array( 'x' => 60, 'y' => 12 ), array( 'x' => 92, 'y' => 16 ),
					array( 'x' => 90, 'y' => 46 ), array( 'x' => 58, 'y' => 42 ),
				),
				'title' => 'Main bedroom', 'description' => 'Fitted wardrobes along the long wall.',
				'markerColor' => '#f0a500', 'shapeOpacity' => 34,
			),
			array(
				'id' => 'ar-4', 'shape' => 'rect',
				'rect' => array( 'x' => 58, 'y' => 56, 'w' => 30, 'h' => 30 ),
				'title' => 'Second bedroom', 'description' => 'Used as a study, with a desk under the window.',
				'markerColor' => '#1fae8c', 'shapeOpacity' => 30,
			),
		),
	) ) )
);

/* ------------------------------------------------------ 5. Marker styles */

shot_page(
	'shot-markers',
	'Shot: marker styles',
	shot_block( shot_with( $lounge, array(
		'imageAlt'     => 'A living room, with a different marker style on each item',
		'globalTheme'  => 'light',
		'tooltipWidth' => 260,
		'hotspots'     => array(
			array( 'id' => 'm-1', 'x' => 13, 'y' => 30, 'markerStyle' => 'number', 'markerSize' => 'medium', 'title' => 'Numbered', 'description' => 'Counts up on its own.' ),
			array( 'id' => 'm-2', 'x' => 50, 'y' => 24, 'markerStyle' => 'dot', 'markerSize' => 'medium', 'markerColor' => '#5a3ddf', 'title' => 'Dot', 'description' => 'The quietest marker.' ),
			array( 'id' => 'm-3', 'x' => 78, 'y' => 20, 'markerStyle' => 'plus', 'markerSize' => 'medium', 'markerColor' => '#1fae8c', 'title' => 'Plus', 'description' => 'Reads as "open me".' ),
			array( 'id' => 'm-4', 'x' => 88, 'y' => 48, 'markerStyle' => 'info', 'markerSize' => 'medium', 'markerColor' => '#f0a500', 'title' => 'Info', 'description' => 'For an explanation.' ),
			array( 'id' => 'm-5', 'x' => 23, 'y' => 62, 'markerStyle' => 'question', 'markerSize' => 'medium', 'markerColor' => '#e2556b', 'title' => 'Question', 'description' => 'For a guided tour stop.' ),
			array( 'id' => 'm-6', 'x' => 50, 'y' => 60, 'markerStyle' => 'emoji', 'markerValue' => '🪴', 'markerSize' => 'large', 'title' => 'Any emoji', 'description' => 'Type one straight in.' ),
			array( 'id' => 'm-7', 'x' => 68, 'y' => 78, 'markerStyle' => 'number', 'markerSize' => 'large', 'markerColor' => '#111827', 'animation' => 'bounce', 'title' => 'Large, in your own colour', 'description' => 'Three sizes, any colour, with an optional pulse or bounce.' ),
		),
	) ) )
);

/* -------------------------------------------------------- 6. Guided tour */

$city_hotspots = array(
	array( 'id' => 'c-1', 'x' => 22, 'y' => 30, 'markerStyle' => 'question', 'animation' => 'pulse', 'title' => 'Start at the north gate', 'description' => 'Maps, tickets and the left-luggage desk are all inside.', 'group' => 'Visitor' ),
	array( 'id' => 'c-2', 'x' => 46, 'y' => 24, 'markerStyle' => 'question', 'animation' => 'pulse', 'title' => 'The old quarter', 'description' => 'Twenty minutes on foot, or four stops on the line.', 'group' => 'Walks' ),
	array( 'id' => 'c-3', 'x' => 62, 'y' => 48, 'markerStyle' => 'question', 'animation' => 'pulse', 'title' => 'Riverside market', 'description' => 'Busiest on a Saturday morning. Cash only on most stalls.', 'group' => 'Food' ),
	array( 'id' => 'c-4', 'x' => 37, 'y' => 66, 'markerStyle' => 'question', 'animation' => 'pulse', 'title' => 'The park', 'description' => 'Open dawn until dusk, with a cafe by the south gate.', 'group' => 'Walks' ),
	array( 'id' => 'c-5', 'x' => 76, 'y' => 72, 'markerStyle' => 'question', 'animation' => 'pulse', 'title' => 'Finish at the boathouse', 'description' => 'Hire a boat by the hour, or stop for lunch.', 'group' => 'Food' ),
);

shot_page(
	'shot-tour',
	'Shot: guided tour',
	shot_block( shot_with( $city, array(
		'imageAlt'      => 'A city map with five stops marked',
		'globalTheme'   => 'light',
		'enableTour'    => true,
		'tourShowCount' => true,
		'tourPosition'  => 'below',
		'hotspots'      => $city_hotspots,
	) ) )
);

/* ------------------------------------------------------ 7. Group filters */

shot_page(
	'shot-filters',
	'Shot: group filters',
	shot_block( shot_with( $city, array(
		'imageAlt'      => 'A city map, with its pins sorted into groups',
		'globalTheme'   => 'light',
		'enableFilters' => true,
		'hotspots'      => $city_hotspots,
	) ) )
);

/* -------------------------------------------------------- 8. Zoom and pan */

shot_page(
	'shot-zoom',
	'Shot: zoom and pan',
	shot_block( shot_with( $pano, array(
		'imageAlt'     => 'A wide view across a harbour city, zoomable',
		'globalTheme'  => 'dark',
		'enableZoom'   => true,
		'maxZoom'      => 4,
		'tooltipWidth' => 280,
		'hotspots'     => array(
			array( 'id' => 'z-1', 'x' => 18, 'y' => 46, 'markerStyle' => 'plus', 'markerColor' => '#ffd98a', 'title' => 'The west quay', 'description' => 'Ferries leave every twenty minutes.' ),
			array( 'id' => 'z-2', 'x' => 47, 'y' => 62, 'markerStyle' => 'plus', 'markerColor' => '#ffd98a', 'title' => 'Harbour crossing', 'description' => 'Four lanes, and a walkway on the south side.' ),
			array( 'id' => 'z-3', 'x' => 78, 'y' => 40, 'markerStyle' => 'plus', 'markerColor' => '#ffd98a', 'title' => 'The old exchange', 'description' => 'Tours on the hour, from the north entrance.' ),
		),
	) ) )
);

/* ------------------------------------------- 9. A photo inside a tooltip */

shot_page(
	'shot-media',
	'Shot: media in a tooltip',
	shot_block( shot_with( $plan2, array(
		'imageAlt'     => 'A plan of both floors of a house',
		'globalTheme'  => 'light',
		'tooltipWidth' => 320,
		'hotspots'     => array(
			array(
				'id' => 'md-1', 'x' => 17, 'y' => 62, 'markerStyle' => 'number', 'markerSize' => 'large', 'animation' => 'pulse',
				'title' => 'The living room',
				'description' => 'Five metres by four, with the garden doors on the south wall.',
				'mediaType' => 'image', 'mediaUrl' => $lounge['url'], 'mediaId' => $lounge['id'], 'lightbox' => true,
				'linkText' => 'See the full photo', 'linkUrl' => '#',
			),
			array( 'id' => 'md-2', 'x' => 40, 'y' => 24, 'markerStyle' => 'number', 'title' => 'Kitchen and dining', 'description' => 'One room, with the island between them.' ),
			array( 'id' => 'md-3', 'x' => 70, 'y' => 30, 'markerStyle' => 'number', 'title' => 'Main bedroom', 'description' => 'Fitted wardrobes along the long wall.' ),
			array( 'id' => 'md-4', 'x' => 86, 'y' => 70, 'markerStyle' => 'number', 'title' => 'Second bedroom', 'description' => 'Used as a study, with a desk under the window.' ),
		),
	) ) )
);

/* ----------------------------------------------- 10. The accessible list */

shot_page(
	'shot-list',
	'Shot: accessible list',
	shot_block( shot_with( $room_after, array(
		'imageAlt'     => 'A living room with a linen sofa and framed prints',
		'globalTheme'  => 'light',
		'showList'     => true,
		'tooltipWidth' => 300,
		'hotspots'     => $tooltip_hotspots,
	) ) )
);

/* ------------------------------------------------------ 11. Shop the look */

shot_page(
	'shot-shop',
	'Shot: shop the look',
	shot_block( shot_with( $shop, array(
		'imageAlt'     => 'A styled living room, with a pin on each item',
		'globalTheme'  => 'light',
		'tooltipWidth' => 300,
		'hotspots'     => array(
			array( 'id' => 's-1', 'x' => 49, 'y' => 56, 'markerStyle' => 'dot', 'markerSize' => 'large', 'title' => 'Halden two-seater', 'description' => 'Oatmeal linen, 180 cm.', 'linkText' => 'View — £1,290', 'linkUrl' => '#' ),
			array( 'id' => 's-2', 'x' => 23, 'y' => 40, 'markerStyle' => 'dot', 'markerSize' => 'large', 'title' => 'Arc floor lamp', 'description' => 'Brushed brass, dimmable.', 'linkText' => 'View — £240', 'linkUrl' => '#' ),
			array( 'id' => 's-3', 'x' => 52, 'y' => 78, 'markerStyle' => 'dot', 'markerSize' => 'large', 'title' => 'Round oak table', 'description' => 'Solid oak, oiled finish.', 'linkText' => 'View — £410', 'linkUrl' => '#' ),
			array( 'id' => 's-4', 'x' => 78, 'y' => 34, 'markerStyle' => 'dot', 'markerSize' => 'large', 'title' => 'Framed print set', 'description' => 'Three, in white oak.', 'linkText' => 'View — £85', 'linkUrl' => '#' ),
			array( 'id' => 's-5', 'x' => 88, 'y' => 62, 'markerStyle' => 'dot', 'markerSize' => 'large', 'title' => 'Olive throw', 'description' => 'Lambswool, 130 by 180 cm.', 'linkText' => 'View — £65', 'linkUrl' => '#' ),
		),
	) ) )
);

/* ------------------------------------- 12 & 13. A post to open the editor */

shot_page(
	'shot-editor',
	'Lakeside house — floor plan',
	shot_block( shot_with( $plan, array(
		'imageAlt'      => 'A labelled plan of a two-bedroom apartment',
		'globalTheme'   => 'light',
		'enableFilters' => true,
		'hotspots'      => array(
			array( 'id' => 'e-1', 'x' => 20, 'y' => 28, 'title' => 'Kitchen', 'description' => 'Galley layout, with a window over the sink.', 'group' => 'Service' ),
			array( 'id' => 'e-2', 'x' => 21, 'y' => 66, 'title' => 'Living room', 'description' => 'Five metres by four, with the garden doors on the south wall.', 'group' => 'Living' ),
			array( 'id' => 'e-3', 'x' => 75, 'y' => 29, 'title' => 'Main bedroom', 'description' => 'Fitted wardrobes along the long wall.', 'group' => 'Living' ),
			array( 'id' => 'e-4', 'x' => 73, 'y' => 71, 'title' => 'Second bedroom', 'description' => 'Used as a study, with a desk under the window.', 'group' => 'Living' ),
			array( 'id' => 'e-5', 'x' => 48, 'y' => 54, 'title' => 'Bathroom', 'description' => 'Walk-in shower and a heated rail.', 'group' => 'Service' ),
			array( 'id' => 'e-6', 'x' => 72, 'y' => 48, 'title' => 'Balcony', 'description' => 'Looks over the garden.', 'group' => 'Outdoor' ),
		),
	) ) )
);

echo "done\n";
