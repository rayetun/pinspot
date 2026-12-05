<?php
/**
 * Server render for the pinspot/image-hotspots block.
 *
 * Markup is generated at request time (dynamic block), so it can evolve
 * without block deprecations. Interactivity is wired via data-wp-*
 * directives handled by the store in view.js.
 *
 * Available in scope: $attributes, $content, $block.
 *
 * @package Pinspot
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 * One or more image layers (floor plan floors, before/after, wide shot plus
 * detail). A single-image block normalizes to exactly one layer, so everything
 * below has a single code path. See Pinspot_Layers for the storage shapes.
 */
$pinspot_layers = Pinspot_Layers::get( $attributes );
if ( ! $pinspot_layers ) {
	return;
}

/**
 * Build a privacy-friendly embed URL from a YouTube or Vimeo page URL.
 *
 * @param string $type Either 'youtube' or 'vimeo'.
 * @param string $url  The video page URL as entered by the editor.
 * @return array { embed: string, thumb: string } Empty strings when unrecognized.
 */
$pinspot_embed_data = static function ( $type, $url ) {
	if ( 'youtube' === $type && preg_match( '#(?:youtube\.com/(?:watch\?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{6,20})#', $url, $m ) ) {
		return array(
			'embed' => 'https://www.youtube-nocookie.com/embed/' . $m[1] . '?autoplay=1',
			'thumb' => 'https://i.ytimg.com/vi/' . $m[1] . '/hqdefault.jpg',
		);
	}
	if ( 'vimeo' === $type && preg_match( '#vimeo\.com/(?:video/)?(\d+)#', $url, $m ) ) {
		return array(
			'embed' => 'https://player.vimeo.com/video/' . $m[1] . '?autoplay=1',
			'thumb' => '',
		);
	}
	return array(
		'embed' => '',
		'thumb' => '',
	);
};

/**
 * Resolve a hotspot's shape geometry into a positioned bounding box plus an
 * optional CSS clip-path, all in image-percentage units. Areas are drawn as a
 * shaped <button> (clip-path also clips pointer hit-testing) inside the same
 * hotspot wrapper as a pin, so tooltips, filters, tour, and every extension
 * hook work unchanged.
 *
 * @param array $hotspot The hotspot data.
 * @return array|null { shape, x, y, w, h, clip, cx, cy } or null when it is a
 *                    pin or the geometry is invalid (caller falls back to a pin).
 */
$pinspot_shape_geometry = static function ( $hotspot ) {
	$shape = isset( $hotspot['shape'] ) ? (string) $hotspot['shape'] : 'pin';
	if ( ! in_array( $shape, array( 'rect', 'circle', 'polygon' ), true ) ) {
		return null;
	}

	$clampf = static function ( $v ) {
		return max( 0.0, min( 100.0, (float) $v ) );
	};

	if ( 'polygon' === $shape ) {
		$points = ( isset( $hotspot['points'] ) && is_array( $hotspot['points'] ) ) ? $hotspot['points'] : array();
		$xs     = array();
		$ys     = array();
		foreach ( $points as $point ) {
			if ( is_array( $point ) && isset( $point['x'], $point['y'] ) ) {
				$xs[] = $clampf( $point['x'] );
				$ys[] = $clampf( $point['y'] );
			}
		}
		if ( count( $xs ) < 3 ) {
			return null; // A polygon needs at least three points.
		}
		$minx = min( $xs );
		$miny = min( $ys );
		$boxw = max( 0.01, max( $xs ) - $minx );
		$boxh = max( 0.01, max( $ys ) - $miny );

		$clip_points = array();
		$count       = count( $xs );
		$sumx        = 0.0;
		$sumy        = 0.0;
		for ( $i = 0; $i < $count; $i++ ) {
			$clip_points[] = sprintf(
				'%s%% %s%%',
				rtrim( rtrim( sprintf( '%.2F', ( ( $xs[ $i ] - $minx ) / $boxw ) * 100 ), '0' ), '.' ),
				rtrim( rtrim( sprintf( '%.2F', ( ( $ys[ $i ] - $miny ) / $boxh ) * 100 ), '0' ), '.' )
			);
			$sumx         += $xs[ $i ];
			$sumy         += $ys[ $i ];
		}

		return array(
			'shape' => 'polygon',
			'x'     => $minx,
			'y'     => $miny,
			'w'     => $boxw,
			'h'     => $boxh,
			'clip'  => 'polygon(' . implode( ', ', $clip_points ) . ')',
			'cx'    => $sumx / $count,
			'cy'    => $sumy / $count,
		);
	}

	// rect and circle share a bounding-box model; circle is an inscribed ellipse.
	$box = ( isset( $hotspot['rect'] ) && is_array( $hotspot['rect'] ) ) ? $hotspot['rect'] : array();
	if ( ! isset( $box['x'], $box['y'], $box['w'], $box['h'] ) ) {
		return null;
	}
	$bx   = $clampf( $box['x'] );
	$by   = $clampf( $box['y'] );
	$boxw = max( 0.01, min( 100.0 - $bx, (float) $box['w'] ) );
	$boxh = max( 0.01, min( 100.0 - $by, (float) $box['h'] ) );

	return array(
		'shape' => $shape,
		'x'     => $bx,
		'y'     => $by,
		'w'     => $boxw,
		'h'     => $boxh,
		'clip'  => 'circle' === $shape ? 'circle(closest-side at 50% 50%)' : '',
		'cx'    => $bx + $boxw / 2,
		'cy'    => $by + $boxh / 2,
	);
};

/**
 * Fallback id for a hotspot saved without one (hand-written or imported JSON;
 * the editor always assigns an id).
 *
 * Layer 0 keeps the historical `hs-<index>` form so ids already recorded by
 * earlier versions — and by PinSpot Pro's analytics — keep matching. Later
 * layers get a layer-qualified form, so two id-less hotspots on different
 * layers can never collide and open together.
 *
 * @param int $layer_index Zero-based layer index.
 * @param int $index       Hotspot index within that layer.
 * @return string
 */
$pinspot_fallback_id = static function ( $layer_index, $index ) {
	return 0 === (int) $layer_index
		? 'hs-' . (int) $index
		: sprintf( 'hs-l%d-%d', (int) $layer_index, (int) $index );
};

/**
 * Extension seam: let add-ons (conditional display / scheduling) hide a
 * hotspot server-side. Original array keys are preserved so marker numbers
 * stay stable, and the hidden hotspot is excluded everywhere (markers, tour,
 * list) consistently. Applied per layer.
 *
 * @param bool  $render     Whether to render this hotspot. Default true.
 * @param array $hotspot    The hotspot data.
 * @param array $attributes The block attributes.
 */
foreach ( $pinspot_layers as $pinspot_lk => $pinspot_lv ) {
	foreach ( $pinspot_lv['hotspots'] as $pinspot_hs_index => $pinspot_hs ) {
		if ( is_array( $pinspot_hs ) && ! apply_filters( 'pinspot_should_render_hotspot', true, $pinspot_hs, $attributes ) ) {
			unset( $pinspot_layers[ $pinspot_lk ]['hotspots'][ $pinspot_hs_index ] );
		}
	}
}

$pinspot_layer_count = count( $pinspot_layers );
$pinspot_is_multi    = $pinspot_layer_count > 1;

// Every surviving hotspot across every layer, for group chips and counts.
$pinspot_all_hotspots = array();
foreach ( $pinspot_layers as $pinspot_lv ) {
	foreach ( $pinspot_lv['hotspots'] as $pinspot_hs ) {
		if ( is_array( $pinspot_hs ) ) {
			$pinspot_all_hotspots[] = $pinspot_hs;
		}
	}
}

// Block-level display settings.
$pinspot_global_trigger = ( isset( $attributes['globalTrigger'] ) && 'hover' === $attributes['globalTrigger'] ) ? 'hover' : 'click';
$pinspot_global_theme   = ( isset( $attributes['globalTheme'] ) && 'dark' === $attributes['globalTheme'] ) ? 'dark' : 'light';
$pinspot_enable_zoom    = ! empty( $attributes['enableZoom'] );
$pinspot_max_zoom       = isset( $attributes['maxZoom'] ) ? (float) $attributes['maxZoom'] : 3;
$pinspot_max_zoom       = min( 8, max( 1.5, $pinspot_max_zoom ) );

$pinspot_tooltip_width = isset( $attributes['tooltipWidth'] ) ? absint( $attributes['tooltipWidth'] ) : 280;
$pinspot_tooltip_width = min( 480, max( 180, $pinspot_tooltip_width ) );
$pinspot_show_list     = ! empty( $attributes['showList'] );

// Group filters: assign hotspots to named groups; visitors toggle groups
// on/off via chips. The distinct group names are gathered in the order the
// groups first appear across the hotspots — across *all* layers, so a chip
// never appears or vanishes just because the visitor switched layer.
$pinspot_enable_filters = ! empty( $attributes['enableFilters'] );
$pinspot_filter_color   = isset( $attributes['filterColor'] ) ? sanitize_hex_color( $attributes['filterColor'] ) : '';
$pinspot_groups         = array();
if ( $pinspot_enable_filters ) {
	foreach ( $pinspot_all_hotspots as $pinspot_gh ) {
		if ( ! is_array( $pinspot_gh ) ) {
			continue;
		}
		$pinspot_gname = isset( $pinspot_gh['group'] ) ? trim( (string) $pinspot_gh['group'] ) : '';
		if ( '' !== $pinspot_gname && ! in_array( $pinspot_gname, $pinspot_groups, true ) ) {
			$pinspot_groups[] = $pinspot_gname;
		}
	}
}
// Filters are only meaningful once there are at least two distinct groups.
$pinspot_has_filters = $pinspot_enable_filters && count( $pinspot_groups ) > 1;

// Guided tour: step through hotspots in order via prev/next, optional autoplay.
$pinspot_enable_tour   = ! empty( $attributes['enableTour'] );
$pinspot_tour_autoplay = ! empty( $attributes['tourAutoplay'] );
$pinspot_tour_interval = isset( $attributes['tourInterval'] ) ? (float) $attributes['tourInterval'] : 4;
$pinspot_tour_interval = min( 20, max( 2, $pinspot_tour_interval ) );

// Tour appearance.
$pinspot_tour_show_count = ! array_key_exists( 'tourShowCount', $attributes ) || ! empty( $attributes['tourShowCount'] );
$pinspot_tour_color      = isset( $attributes['tourColor'] ) ? sanitize_hex_color( $attributes['tourColor'] ) : '';
$pinspot_tour_position   = ( isset( $attributes['tourPosition'] ) && 'overlay' === $attributes['tourPosition'] ) ? 'overlay' : 'below';
$pinspot_tour_size       = isset( $attributes['tourButtonSize'] ) && in_array( $attributes['tourButtonSize'], array( 'small', 'medium', 'large' ), true )
	? $attributes['tourButtonSize']
	: 'medium';
$pinspot_tour_shape      = ( isset( $attributes['tourButtonShape'] ) && 'rounded' === $attributes['tourButtonShape'] ) ? 'rounded' : 'round';

/*
 * Ordered hotspot ids + accessible titles, seeded into context for the tour.
 * Every layer's hotspots are seeded, alongside a parallel array of layer
 * indices. The client narrows the tour to the active layer, unless the tour is
 * set to run across layers — then advancing past a layer's last hotspot
 * switches to the next layer, which is what makes "walk the building" work.
 */
$pinspot_tour_ids    = array();
$pinspot_tour_titles = array();
$pinspot_tour_layers = array();
$pinspot_tour_across = $pinspot_is_multi && ! empty( $attributes['tourAcrossLayers'] );
if ( $pinspot_enable_tour ) {
	foreach ( $pinspot_layers as $pinspot_tl => $pinspot_tlayer ) {
		foreach ( $pinspot_tlayer['hotspots'] as $pinspot_ti => $pinspot_th ) {
			if ( ! is_array( $pinspot_th ) ) {
				continue;
			}
			$pinspot_tour_ids[] = isset( $pinspot_th['id'] ) ? (string) $pinspot_th['id'] : $pinspot_fallback_id( $pinspot_tl, $pinspot_ti );
			$pinspot_th_title   = isset( $pinspot_th['title'] ) ? (string) $pinspot_th['title'] : '';
			/* translators: %d: hotspot number. */
			$pinspot_tour_titles[] = '' !== $pinspot_th_title ? $pinspot_th_title : sprintf( __( 'Hotspot %d', 'pinspot' ), $pinspot_ti + 1 );
			$pinspot_tour_layers[] = $pinspot_tl;
		}
	}
}
$pinspot_tour_count = count( $pinspot_tour_ids );

// Inline tags allowed in tooltip descriptions.
$pinspot_desc_tags = array(
	'a'      => array(
		'href'   => true,
		'target' => true,
		'rel'    => true,
	),
	'strong' => array(),
	'em'     => array(),
	'br'     => array(),
);

$pinspot_context = array(
	'openId'      => '',
	'scale'       => 1,
	'tx'          => 0,
	'ty'          => 0,
	'maxZoom'     => $pinspot_enable_zoom ? $pinspot_max_zoom : 0,
	'lightboxSrc' => '',
);

if ( $pinspot_is_multi ) {
	// Index of the layer currently on screen; the switcher buttons set it.
	$pinspot_context['activeLayer'] = 0;
	$pinspot_context['layerCount']  = $pinspot_layer_count;
}

if ( $pinspot_has_filters ) {
	// Group names currently filtered out; empty means all groups are shown.
	$pinspot_context['hiddenGroups'] = array();
}

if ( $pinspot_enable_tour && $pinspot_tour_count > 1 ) {
	$pinspot_context['tourIds']      = $pinspot_tour_ids;
	$pinspot_context['tourTitles']   = $pinspot_tour_titles;
	$pinspot_context['tourLayers']   = $pinspot_tour_layers;
	$pinspot_context['tourAcross']   = $pinspot_tour_across;
	$pinspot_context['tourPlaying']  = false;
	$pinspot_context['tourAutoplay'] = $pinspot_tour_autoplay;
	$pinspot_context['tourInterval'] = (int) round( $pinspot_tour_interval * 1000 );
}

// Optional custom tooltip colors (override the light/dark preset via CSS vars).
$pinspot_tip_bg     = isset( $attributes['tooltipBg'] ) ? sanitize_hex_color( $attributes['tooltipBg'] ) : '';
$pinspot_tip_text   = isset( $attributes['tooltipText'] ) ? sanitize_hex_color( $attributes['tooltipText'] ) : '';
$pinspot_wrap_style = sprintf( '--pinspot-tooltip-width:%dpx;', $pinspot_tooltip_width );
if ( $pinspot_tip_bg ) {
	$pinspot_wrap_style .= '--pinspot-tip-bg:' . $pinspot_tip_bg . ';';
}
if ( $pinspot_tip_text ) {
	$pinspot_wrap_style .= '--pinspot-tip-text:' . $pinspot_tip_text . ';';
}

$pinspot_wrapper_attributes = get_block_wrapper_attributes(
	array(
		'class' => 'pinspot',
		'style' => $pinspot_wrap_style,
	)
);

/**
 * Extension seam: fires before a PinSpot block renders. Add-ons can enqueue
 * per-block assets or record analytics here.
 *
 * @param array $attributes The block attributes.
 */
do_action( 'pinspot_render_before', $attributes );
?>
<figure
	<?php echo wp_kses_data( $pinspot_wrapper_attributes ); ?>
	data-pinspot-post="<?php echo (int) get_the_ID(); ?>"
	data-wp-interactive="pinspot"
	<?php echo wp_kses_data( wp_interactivity_data_wp_context( $pinspot_context ) ); ?>
	data-wp-watch="callbacks.syncZoom"
	data-wp-on-document--click="actions.closeAll"
	data-wp-on-document--keydown="actions.onKeydown"
>
	<?php if ( $pinspot_enable_zoom ) : ?>
		<div class="pinspot__zoom-controls">
			<button type="button" class="pinspot__zoom-btn" data-wp-on--click="actions.zoomIn" aria-label="<?php esc_attr_e( 'Zoom in', 'pinspot' ); ?>">+</button>
			<button type="button" class="pinspot__zoom-btn" data-wp-on--click="actions.zoomOut" aria-label="<?php esc_attr_e( 'Zoom out', 'pinspot' ); ?>">&minus;</button>
			<button type="button" class="pinspot__zoom-btn" data-wp-on--click="actions.resetZoom" data-wp-bind--hidden="!state.isZoomed" aria-label="<?php esc_attr_e( 'Reset zoom', 'pinspot' ); ?>" hidden>&#8634;</button>
		</div>
	<?php endif; ?>
	<?php if ( $pinspot_is_multi ) : ?>
		<?php
		/*
		 * Layer switcher. Deliberately the same toggle-button idiom as the group
		 * filters below (role="group" + aria-pressed) rather than a tablist,
		 * which would also owe arrow-key navigation and a roving tabindex.
		 * The active state is rendered server-side as well as bound, so the
		 * first layer reads as current before the module hydrates.
		 */
		?>
		<div class="pinspot__layers" role="group" aria-label="<?php esc_attr_e( 'Choose which image to show', 'pinspot' ); ?>">
			<?php foreach ( $pinspot_layers as $pinspot_lsi => $pinspot_ls ) : ?>
				<button
					type="button"
					class="pinspot__layer-btn<?php echo 0 === $pinspot_lsi ? ' is-active' : ''; ?>"
					aria-pressed="<?php echo 0 === $pinspot_lsi ? 'true' : 'false'; ?>"
					<?php echo wp_kses_data( wp_interactivity_data_wp_context( array( 'layerIndex' => $pinspot_lsi ) ) ); ?>
					data-wp-on--click="actions.switchLayer"
					data-wp-bind--aria-pressed="state.layerActive"
					data-wp-class--is-active="state.layerActive"
				><?php echo esc_html( $pinspot_ls['name'] ); ?></button>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<?php if ( $pinspot_has_filters ) : ?>
		<div class="pinspot__filters" role="group" aria-label="<?php esc_attr_e( 'Filter hotspots by group', 'pinspot' ); ?>"<?php echo $pinspot_filter_color ? ' style="' . esc_attr( '--pinspot-filter-color:' . $pinspot_filter_color . ';' ) . '"' : ''; ?>>
			<button
				type="button"
				class="pinspot__filter pinspot__filter--all"
				data-wp-on--click="actions.showAllGroups"
				data-wp-bind--aria-pressed="state.allGroupsActive"
				data-wp-class--is-active="state.allGroupsActive"
			><?php esc_html_e( 'All', 'pinspot' ); ?></button>
			<?php foreach ( $pinspot_groups as $pinspot_group_name ) : ?>
				<button
					type="button"
					class="pinspot__filter"
					<?php echo wp_kses_data( wp_interactivity_data_wp_context( array( 'groupName' => $pinspot_group_name ) ) ); ?>
					data-wp-on--click="actions.toggleGroup"
					data-wp-bind--aria-pressed="state.groupActive"
					data-wp-class--is-active="state.groupActive"
				><?php echo esc_html( $pinspot_group_name ); ?></button>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<div class="pinspot__viewport-wrap">
	<div
		class="pinspot__viewport<?php echo $pinspot_enable_zoom ? ' pinspot__viewport--zoomable' : ''; ?>"
		data-wp-class--is-zoomed="state.isZoomed"
		<?php if ( $pinspot_enable_zoom ) : ?>
		data-wp-on--wheel="actions.onWheel"
		data-wp-on--dblclick="actions.onDblClick"
		data-wp-on--pointerdown="actions.onPanStart"
		data-wp-on--pointermove="actions.onPanMove"
		data-wp-on--pointerup="actions.onPanEnd"
		data-wp-on--pointercancel="actions.onPanEnd"
		<?php endif; ?>
	>
		<div class="pinspot__stage" data-wp-style--transform="state.stageTransform">
			<?php foreach ( $pinspot_layers as $pinspot_layer_index => $pinspot_layer ) : ?>
				<?php $pinspot_hotspots = $pinspot_layer['hotspots']; ?>
			<div
				class="pinspot__layer"
				<?php if ( $pinspot_is_multi ) : ?>
					<?php echo wp_kses_data( wp_interactivity_data_wp_context( array( 'layerIndex' => $pinspot_layer_index ) ) ); ?>
				data-wp-bind--hidden="!state.layerActive"
					<?php echo 0 === $pinspot_layer_index ? '' : 'hidden'; ?>
				<?php endif; ?>
			>
			<img
				class="pinspot__image"
				src="<?php echo esc_url( $pinspot_layer['imageUrl'] ); ?>"
				alt="<?php echo esc_attr( $pinspot_layer['imageAlt'] ); ?>"
				<?php if ( $pinspot_layer['imageWidth'] && $pinspot_layer['imageHeight'] ) : ?>
				width="<?php echo absint( $pinspot_layer['imageWidth'] ); ?>"
				height="<?php echo absint( $pinspot_layer['imageHeight'] ); ?>"
				<?php endif; ?>
				<?php if ( $pinspot_layer_index > 0 ) : ?>
					<?php
					/*
					* Deliberately NOT loading="lazy". A lazy image inside a hidden
					* layer is never in the viewport, so the browser defers it until
					* the visitor switches — and they then watch an empty frame
					* while it downloads, on the one interaction this feature is
					* about. Low fetch priority instead: it still loads up front,
					* but behind the visible layer and everything else that matters.
					*/
					?>
				fetchpriority="low"
				decoding="async"
				<?php endif; ?>
			/>
				<?php foreach ( $pinspot_hotspots as $pinspot_index => $pinspot_hotspot ) : ?>
					<?php
					if ( ! is_array( $pinspot_hotspot ) ) {
						continue;
					}

					$pinspot_id    = isset( $pinspot_hotspot['id'] ) ? (string) $pinspot_hotspot['id'] : $pinspot_fallback_id( $pinspot_layer_index, $pinspot_index );
					$pinspot_x     = isset( $pinspot_hotspot['x'] ) ? (float) $pinspot_hotspot['x'] : 50;
					$pinspot_y     = isset( $pinspot_hotspot['y'] ) ? (float) $pinspot_hotspot['y'] : 50;
					$pinspot_title = isset( $pinspot_hotspot['title'] ) ? (string) $pinspot_hotspot['title'] : '';
					$pinspot_desc  = isset( $pinspot_hotspot['description'] ) ? (string) $pinspot_hotspot['description'] : '';
					$pinspot_num   = $pinspot_index + 1;

					// Draw-area geometry: null for a pin (or invalid shape → pin).
					$pinspot_geo = $pinspot_shape_geometry( $pinspot_hotspot );
					if ( $pinspot_geo ) {
						// The tooltip anchors at the shape's centre.
						$pinspot_x = $pinspot_geo['cx'];
						$pinspot_y = $pinspot_geo['cy'];
					}

					// Marker appearance.
					$pinspot_marker_style = isset( $pinspot_hotspot['markerStyle'] ) ? (string) $pinspot_hotspot['markerStyle'] : 'number';
					$pinspot_marker_size  = isset( $pinspot_hotspot['markerSize'] ) ? (string) $pinspot_hotspot['markerSize'] : 'medium';
					$pinspot_marker_color = isset( $pinspot_hotspot['markerColor'] ) ? sanitize_hex_color( $pinspot_hotspot['markerColor'] ) : '';
					$pinspot_animation    = isset( $pinspot_hotspot['animation'] ) ? (string) $pinspot_hotspot['animation'] : '';
					$pinspot_marker_emoji = isset( $pinspot_hotspot['markerValue'] ) ? mb_substr( trim( (string) $pinspot_hotspot['markerValue'] ), 0, 8 ) : '';
					$pinspot_marker_img   = isset( $pinspot_hotspot['markerImageUrl'] ) ? (string) $pinspot_hotspot['markerImageUrl'] : '';

					if ( ! in_array( $pinspot_marker_style, array( 'number', 'dot', 'plus', 'info', 'question', 'emoji', 'image' ), true ) ) {
						$pinspot_marker_style = 'number';
					}
					// Fall back to a number when a custom style is missing its content.
					if ( 'emoji' === $pinspot_marker_style && '' === $pinspot_marker_emoji ) {
						$pinspot_marker_style = 'number';
					}
					if ( 'image' === $pinspot_marker_style && '' === $pinspot_marker_img ) {
						$pinspot_marker_style = 'number';
					}
					if ( ! in_array( $pinspot_marker_size, array( 'small', 'medium', 'large' ), true ) ) {
						$pinspot_marker_size = 'medium';
					}
					if ( ! in_array( $pinspot_animation, array( 'pulse', 'bounce' ), true ) ) {
						$pinspot_animation = '';
					}

					// Behavior: effective values (hotspot override, else block default).
					$pinspot_trigger   = isset( $pinspot_hotspot['trigger'] ) && in_array( $pinspot_hotspot['trigger'], array( 'click', 'hover' ), true )
					? $pinspot_hotspot['trigger']
					: $pinspot_global_trigger;
					$pinspot_theme     = isset( $pinspot_hotspot['theme'] ) && in_array( $pinspot_hotspot['theme'], array( 'light', 'dark' ), true )
					? $pinspot_hotspot['theme']
					: $pinspot_global_theme;
					$pinspot_placement = isset( $pinspot_hotspot['placement'] ) && in_array( $pinspot_hotspot['placement'], array( 'top', 'bottom', 'left', 'right' ), true )
					? $pinspot_hotspot['placement']
					: 'auto';
					$pinspot_lightbox  = ! empty( $pinspot_hotspot['lightbox'] );

					$pinspot_glyphs = array(
						'dot'      => '',
						'plus'     => '+',
						'info'     => 'i',
						'question' => '?',
					);
					$pinspot_glyph  = isset( $pinspot_glyphs[ $pinspot_marker_style ] ) ? $pinspot_glyphs[ $pinspot_marker_style ] : (string) $pinspot_num;
					if ( 'emoji' === $pinspot_marker_style ) {
						$pinspot_glyph = $pinspot_marker_emoji;
					}

					// Tooltip media.
					$pinspot_media_type = isset( $pinspot_hotspot['mediaType'] ) ? (string) $pinspot_hotspot['mediaType'] : '';
					$pinspot_media_url  = isset( $pinspot_hotspot['mediaUrl'] ) ? (string) $pinspot_hotspot['mediaUrl'] : '';
					$pinspot_embed      = array(
						'embed' => '',
						'thumb' => '',
					);
					if ( 'youtube' === $pinspot_media_type || 'vimeo' === $pinspot_media_type ) {
						$pinspot_embed = $pinspot_embed_data( $pinspot_media_type, $pinspot_media_url );
					}

					// Call to action.
					$pinspot_link_url  = isset( $pinspot_hotspot['linkUrl'] ) ? (string) $pinspot_hotspot['linkUrl'] : '';
					$pinspot_link_text = isset( $pinspot_hotspot['linkText'] ) ? (string) $pinspot_hotspot['linkText'] : '';
					$pinspot_link_new  = ! empty( $pinspot_hotspot['linkNewTab'] );

					/* translators: %d: hotspot number. */
					$pinspot_label   = '' !== $pinspot_title ? $pinspot_title : sprintf( __( 'Hotspot %d', 'pinspot' ), $pinspot_num );
					$pinspot_tip_dom = wp_unique_id( 'pinspot-tip-' );

					$pinspot_group = isset( $pinspot_hotspot['group'] ) ? trim( (string) $pinspot_hotspot['group'] ) : '';

					$pinspot_hotspot_context = array(
						'id'        => $pinspot_id,
						'trigger'   => $pinspot_trigger,
						'placement' => $pinspot_placement,
						'videoOpen' => false,
						'embedUrl'  => $pinspot_embed['embed'],
						'mediaFull' => ( $pinspot_lightbox && 'image' === $pinspot_media_type ) ? $pinspot_media_url : '',
					);
					if ( $pinspot_has_filters ) {
						$pinspot_hotspot_context['group'] = $pinspot_group;
					}

					$pinspot_marker_classes = sprintf(
						'pinspot__marker pinspot__marker--%s pinspot__marker--%s%s',
						$pinspot_marker_style,
						$pinspot_marker_size,
						$pinspot_animation ? ' pinspot__marker--anim-' . $pinspot_animation : ''
					);

					/**
					 * Extension seam: add-ons (premium marker FX) can append classes
					 * to the marker button. Return a space-separated class string.
					 *
					 * @param string $classes    Current marker classes.
					 * @param array  $hotspot    The hotspot data.
					 * @param array  $attributes The block attributes.
					 */
					$pinspot_marker_classes = (string) apply_filters( 'pinspot_marker_classes', $pinspot_marker_classes, $pinspot_hotspot, $attributes );

					/**
					 * Extension seam: add-ons can append classes to the hotspot wrapper.
					 *
					 * @param string $classes    Current wrapper classes.
					 * @param array  $hotspot    The hotspot data.
					 * @param array  $attributes The block attributes.
					 */
					$pinspot_hotspot_classes = (string) apply_filters( 'pinspot_hotspot_classes', 'pinspot__hotspot', $pinspot_hotspot, $attributes );

					// A tooltip renders only when it would have content — an empty one
					// (no title/description/media/CTA and no add-on content) would
					// otherwise open as a small empty box.
					$pinspot_show_tip = (bool) apply_filters( 'pinspot_hotspot_has_content', ( '' !== $pinspot_title || '' !== $pinspot_desc || ( 'image' === $pinspot_media_type && '' !== $pinspot_media_url ) || ( 'video' === $pinspot_media_type && '' !== $pinspot_media_url ) || '' !== $pinspot_embed['embed'] || ( '' !== $pinspot_link_url && '' !== $pinspot_link_text ) ), $pinspot_hotspot, $attributes );

					$pinspot_tooltip_classes = 'pinspot__tooltip pinspot__tooltip--' . $pinspot_theme;
					if ( 'auto' !== $pinspot_placement ) {
						$pinspot_tooltip_classes .= ' pinspot__tooltip--' . $pinspot_placement;
					}
					?>
				<div
					class="<?php echo esc_attr( $pinspot_geo ? $pinspot_hotspot_classes . ' pinspot__hotspot--shape pinspot__hotspot--shape-' . $pinspot_geo['shape'] : $pinspot_hotspot_classes ); ?>"
					data-pinspot-id="<?php echo esc_attr( $pinspot_id ); ?>"
					style="<?php echo esc_attr( $pinspot_geo ? sprintf( 'left:%F%%;top:%F%%;width:%F%%;height:%F%%;', $pinspot_geo['x'], $pinspot_geo['y'], $pinspot_geo['w'], $pinspot_geo['h'] ) : sprintf( 'left:%F%%;top:%F%%;', $pinspot_x, $pinspot_y ) ); ?>"
					<?php echo wp_kses_data( wp_interactivity_data_wp_context( $pinspot_hotspot_context ) ); ?>
					data-wp-class--is-open="state.isOpen"
					<?php if ( $pinspot_has_filters ) : ?>
					data-wp-bind--hidden="!state.hotspotVisible"
					<?php endif; ?>
					data-wp-init="callbacks.initHotspot"
					<?php if ( 'hover' === $pinspot_trigger && $pinspot_show_tip ) : ?>
					data-wp-on--mouseenter="actions.hoverOpen"
					data-wp-on--mouseleave="actions.hoverClose"
					data-wp-on--focusin="actions.hoverOpen"
					data-wp-on--focusout="actions.hoverClose"
					<?php endif; ?>
				>
					<button
						type="button"
						class="<?php echo esc_attr( $pinspot_geo ? (string) apply_filters( 'pinspot_shape_classes', 'pinspot__shape pinspot__shape--' . $pinspot_geo['shape'], $pinspot_hotspot, $attributes ) : $pinspot_marker_classes ); ?>"
						<?php if ( $pinspot_geo || $pinspot_marker_color ) : ?>
						style="
							<?php
							if ( $pinspot_geo ) {
								echo esc_attr(
									( '' !== $pinspot_geo['clip'] ? 'clip-path:' . $pinspot_geo['clip'] . ';' : '' )
									. ( $pinspot_marker_color ? '--pinspot-shape-color:' . $pinspot_marker_color . ';' : '' )
									. '--pinspot-shape-opacity:' . ( ( isset( $pinspot_hotspot['shapeOpacity'] ) ? max( 0, min( 100, (int) $pinspot_hotspot['shapeOpacity'] ) ) : 30 ) / 100 ) . ';'
								);
							} else {
								echo esc_attr( '--pinspot-marker-color:' . $pinspot_marker_color . ';' );
							}
							?>
						"
						<?php endif; ?>
						<?php if ( $pinspot_show_tip ) : ?>
						data-wp-on--click="actions.toggle"
						data-wp-bind--aria-expanded="state.isOpen"
						aria-controls="<?php echo esc_attr( $pinspot_tip_dom ); ?>"
						<?php else : ?>
						tabindex="-1"
						<?php endif; ?>
						aria-label="<?php echo esc_attr( $pinspot_label ); ?>"
					>
						<?php if ( $pinspot_geo ) : ?>
							<?php /* A draw-area shape has no inner glyph; it is the clickable region itself. */ ?>
						<?php elseif ( 'image' === $pinspot_marker_style ) : ?>
						<img class="pinspot__marker-img" src="<?php echo esc_url( $pinspot_marker_img ); ?>" alt="" />
						<?php else : ?>
						<span aria-hidden="true"><?php echo esc_html( $pinspot_glyph ); ?></span>
						<?php endif; ?>
					</button>
					<div
						id="<?php echo esc_attr( $pinspot_tip_dom ); ?>"
						class="<?php echo esc_attr( $pinspot_tooltip_classes ); ?>"
						data-wp-bind--hidden="!state.isOpen"
						data-wp-watch="callbacks.autoPlace"
						data-wp-on--click="actions.stop"
						hidden
					>
						<div class="pinspot__tooltip-body">
						<?php if ( 'image' === $pinspot_media_type && '' !== $pinspot_media_url ) : ?>
							<?php if ( $pinspot_lightbox ) : ?>
								<button type="button" class="pinspot__media-btn" data-wp-on--click="actions.openLightbox" aria-label="<?php esc_attr_e( 'View image full size', 'pinspot' ); ?>">
									<img class="pinspot__tooltip-media" src="<?php echo esc_url( $pinspot_media_url ); ?>" alt="" loading="lazy" />
								</button>
							<?php else : ?>
								<img class="pinspot__tooltip-media" src="<?php echo esc_url( $pinspot_media_url ); ?>" alt="" loading="lazy" />
							<?php endif; ?>
						<?php elseif ( 'video' === $pinspot_media_type && '' !== $pinspot_media_url ) : ?>
							<video class="pinspot__tooltip-media" src="<?php echo esc_url( $pinspot_media_url ); ?>" controls playsinline preload="metadata"></video>
						<?php elseif ( '' !== $pinspot_embed['embed'] ) : ?>
							<button
								type="button"
								class="pinspot__facade"
								data-wp-on--click="actions.playVideo"
								data-wp-bind--hidden="context.videoOpen"
								aria-label="<?php esc_attr_e( 'Play video', 'pinspot' ); ?>"
								<?php if ( '' !== $pinspot_embed['thumb'] ) : ?>
								style="<?php echo esc_attr( 'background-image:url(' . esc_url( $pinspot_embed['thumb'] ) . ');' ); ?>"
								<?php endif; ?>
							>
								<span class="pinspot__facade-play" aria-hidden="true"></span>
							</button>
							<iframe
								class="pinspot__tooltip-media pinspot__tooltip-embed"
								data-wp-bind--src="state.videoSrc"
								data-wp-bind--hidden="!context.videoOpen"
								title="<?php echo esc_attr( $pinspot_label ); ?>"
								allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
								allowfullscreen
								hidden
							></iframe>
						<?php endif; ?>
						<?php if ( '' !== $pinspot_title ) : ?>
							<strong class="pinspot__tooltip-title"><?php echo esc_html( $pinspot_title ); ?></strong>
						<?php endif; ?>
						<?php if ( '' !== $pinspot_desc ) : ?>
							<p class="pinspot__tooltip-desc"><?php echo wp_kses( nl2br( $pinspot_desc ), $pinspot_desc_tags ); ?></p>
						<?php endif; ?>
						<?php if ( '' !== $pinspot_link_url && '' !== $pinspot_link_text ) : ?>
							<a
								class="pinspot__tooltip-cta"
								href="<?php echo esc_url( $pinspot_link_url ); ?>"
								<?php if ( $pinspot_link_new ) : ?>
								target="_blank" rel="noopener noreferrer"
								<?php endif; ?>
							><?php echo esc_html( $pinspot_link_text ); ?></a>
						<?php endif; ?>
						<?php
						/**
						 * Extension seam: output markup at the end of the tooltip
						 * body (e.g. WooCommerce price + add-to-cart). Callbacks
						 * are responsible for escaping their own output.
						 *
						 * @param array $hotspot    The hotspot data.
						 * @param array $attributes The block attributes.
						 */
						do_action( 'pinspot_tooltip_end', $pinspot_hotspot, $attributes );
						?>
						</div>
					</div>
					<?php
					/**
					 * Extension seam: output markup inside the hotspot wrapper,
					 * after the tooltip (e.g. a sale/stock badge on the marker).
					 * Callbacks are responsible for escaping their own output.
					 *
					 * @param array $hotspot    The hotspot data.
					 * @param array $attributes The block attributes.
					 */
					do_action( 'pinspot_hotspot_end', $pinspot_hotspot, $attributes );
					?>
				</div>
			<?php endforeach; ?>
			</div>
			<?php endforeach; ?>
		</div>
	</div>
	<?php if ( $pinspot_enable_tour && $pinspot_tour_count > 1 ) : ?>
		<?php
		$pinspot_tour_classes = sprintf(
			'pinspot__tour pinspot__tour--%s pinspot__tour--size-%s pinspot__tour--shape-%s',
			$pinspot_tour_position,
			$pinspot_tour_size,
			$pinspot_tour_shape
		);
		?>
		<div
			class="<?php echo esc_attr( $pinspot_tour_classes ); ?>"
			<?php if ( $pinspot_tour_color ) : ?>
			style="<?php echo esc_attr( '--pinspot-tour-color:' . $pinspot_tour_color . ';' ); ?>"
			<?php endif; ?>
			role="group"
			aria-label="<?php esc_attr_e( 'Hotspot tour', 'pinspot' ); ?>"
			<?php if ( $pinspot_tour_autoplay ) : ?>
			data-wp-init="callbacks.tourInit"
			data-wp-watch="callbacks.tourAutoplay"
			<?php endif; ?>
		>
			<?php if ( $pinspot_tour_autoplay ) : ?>
				<button
					type="button"
					class="pinspot__tour-btn pinspot__tour-play"
					data-wp-on--click="actions.tourTogglePlay"
					data-wp-bind--aria-pressed="context.tourPlaying"
					aria-label="<?php esc_attr_e( 'Play or pause the tour', 'pinspot' ); ?>"
				>
					<span class="pinspot__tour-icon-play" aria-hidden="true" data-wp-bind--hidden="context.tourPlaying"></span>
					<span class="pinspot__tour-icon-pause" aria-hidden="true" data-wp-bind--hidden="!context.tourPlaying" hidden></span>
				</button>
			<?php endif; ?>
			<button type="button" class="pinspot__tour-btn pinspot__tour-prev" data-wp-on--click="actions.tourPrev" aria-label="<?php esc_attr_e( 'Previous hotspot', 'pinspot' ); ?>">
				<span class="pinspot__tour-chevron" aria-hidden="true"></span>
			</button>
			<?php if ( $pinspot_tour_show_count ) : ?>
				<?php // The total is reactive: a per-layer tour counts only the active layer's hotspots. ?>
			<span class="pinspot__tour-count" aria-hidden="true"><span data-wp-text="state.tourCurrent">0</span> / <span data-wp-text="state.tourTotal"><?php echo absint( $pinspot_tour_count ); ?></span></span>
			<?php endif; ?>
			<button type="button" class="pinspot__tour-btn pinspot__tour-next" data-wp-on--click="actions.tourNext" aria-label="<?php esc_attr_e( 'Next hotspot', 'pinspot' ); ?>">
				<span class="pinspot__tour-chevron" aria-hidden="true"></span>
			</button>
			<span class="pinspot__tour-status" aria-live="polite" data-wp-text="state.tourStatus"></span>
		</div>
	<?php endif; ?>
	</div>
	<div
		class="pinspot__lightbox"
		data-wp-bind--hidden="!state.lightboxOpen"
		data-wp-on--click="actions.closeLightbox"
		hidden
	>
		<img class="pinspot__lightbox-img" data-wp-bind--src="state.lightboxSrc" alt="" />
		<button type="button" class="pinspot__lightbox-close" data-wp-on--click="actions.closeLightbox" aria-label="<?php esc_attr_e( 'Close', 'pinspot' ); ?>">&times;</button>
	</div>
	<?php if ( $pinspot_show_list && ! empty( $pinspot_all_hotspots ) ) : ?>
		<?php
		/*
		 * The accessible text equivalent. Every layer is listed, not just the
		 * active one — this list is the non-visual route to the content, so
		 * hiding layers behind a control a screen-reader user has to find first
		 * would make part of the content unreachable.
		 */
		?>
		<div class="pinspot__list-wrap">
			<p class="pinspot__list-heading">
				<?php
				echo $pinspot_is_multi
					? esc_html__( 'On these images', 'pinspot' )
					: esc_html__( 'On this image', 'pinspot' );
				?>
			</p>
			<?php foreach ( $pinspot_layers as $pinspot_layer_index => $pinspot_layer ) : ?>
				<?php
				$pinspot_hotspots = $pinspot_layer['hotspots'];
				if ( empty( $pinspot_hotspots ) ) {
					continue;
				}
				?>
				<?php if ( $pinspot_is_multi ) : ?>
				<p class="pinspot__list-layer"><?php echo esc_html( $pinspot_layer['name'] ); ?></p>
			<?php endif; ?>
			<ol class="pinspot__list">
				<?php foreach ( $pinspot_hotspots as $pinspot_index => $pinspot_hotspot ) : ?>
					<?php
					if ( ! is_array( $pinspot_hotspot ) ) {
						continue;
					}
					$pinspot_item_title = isset( $pinspot_hotspot['title'] ) ? (string) $pinspot_hotspot['title'] : '';
					$pinspot_item_desc  = isset( $pinspot_hotspot['description'] ) ? (string) $pinspot_hotspot['description'] : '';
					$pinspot_item_url   = isset( $pinspot_hotspot['linkUrl'] ) ? (string) $pinspot_hotspot['linkUrl'] : '';
					$pinspot_item_text  = isset( $pinspot_hotspot['linkText'] ) ? (string) $pinspot_hotspot['linkText'] : '';
					$pinspot_item_color = isset( $pinspot_hotspot['markerColor'] ) ? sanitize_hex_color( $pinspot_hotspot['markerColor'] ) : '';
					$pinspot_item_group = ( $pinspot_has_filters && isset( $pinspot_hotspot['group'] ) ) ? trim( (string) $pinspot_hotspot['group'] ) : '';
					// Built here, not inline, so the <strong> holds no stray whitespace
					// when a hotspot has no group.
					$pinspot_item_group_html = '' === $pinspot_item_group
						? ''
						: ' <span class="pinspot__list-group">' . esc_html( $pinspot_item_group ) . '</span>';
					if ( '' === $pinspot_item_title ) {
						/* translators: %d: hotspot number. */
						$pinspot_item_title = sprintf( __( 'Hotspot %d', 'pinspot' ), $pinspot_index + 1 );
					}
					?>
					<li class="pinspot__list-item">
						<span
							class="pinspot__list-num"
							aria-hidden="true"
							<?php if ( $pinspot_item_color ) : ?>
							style="<?php echo esc_attr( '--pinspot-marker-color:' . $pinspot_item_color . ';' ); ?>"
							<?php endif; ?>
						><?php echo absint( $pinspot_index + 1 ); ?></span>
						<div class="pinspot__list-body">
							<strong class="pinspot__list-title"><?php echo esc_html( $pinspot_item_title ) . wp_kses( $pinspot_item_group_html, array( 'span' => array( 'class' => true ) ) ); ?></strong>
							<?php if ( '' !== $pinspot_item_desc ) : ?>
								<span class="pinspot__list-desc"><?php echo wp_kses( nl2br( $pinspot_item_desc ), $pinspot_desc_tags ); ?></span>
							<?php endif; ?>
							<?php if ( '' !== $pinspot_item_url && '' !== $pinspot_item_text ) : ?>
								<a class="pinspot__list-link" href="<?php echo esc_url( $pinspot_item_url ); ?>"><?php echo esc_html( $pinspot_item_text ); ?></a>
							<?php endif; ?>
						</div>
					</li>
				<?php endforeach; ?>
			</ol>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</figure>
<?php
/**
 * Extension seam: fires after a PinSpot block renders.
 *
 * @param array $attributes The block attributes.
 */
do_action( 'pinspot_render_after', $attributes );
