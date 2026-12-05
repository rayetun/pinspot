/**
 * PinSpot admin dashboard — a small React app rendered under the top-level
 * "PinSpot" menu. Dark sidebar + light/dark content, matching the house style.
 */
import { useState, useEffect, useRef } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import apiFetch from '@wordpress/api-fetch';
import {
	Button,
	Notice,
	SelectControl,
	ColorPalette,
	BaseControl,
	RangeControl,
	Snackbar,
} from '@wordpress/components';

const data = window.pinspotAdmin || {};
const links = data.links || {};

// Whether to surface PinSpot Pro advertising (upgrade tab/page, plans, roadmap
// block teasers, "Go Pro"). Off until Pro is publicly purchasable — set server-
// side via the `pinspot_show_pro` filter. Pro, once licensed, is handled by
// `data.proActive` independently of this flag.
const showPro = !! data.showPro;

/*
 * Admin-app extension seam: a licensed add-on (PinSpot Pro) can register extra
 * dashboard pages by pushing to `window.pinspotAdminPages` BEFORE this bundle
 * runs (via a `before` inline script on the `pinspot-admin` handle). Each entry
 * is { id, label, icon, mount(el, ctx) } — `mount` renders imperatively into the
 * given element and receives { apiFetch, data, links }. Content inherits the
 * app's theme automatically through the shared CSS variables. See HOOKS.md.
 */
const PRO_PAGES = Array.isArray( window.pinspotAdminPages )
	? window.pinspotAdminPages.filter(
			( p ) => p && p.id && typeof p.mount === 'function'
	  )
	: [];

/*
 * Companion-block registry seam (parallel to pinspotAdminPages): a licensed add-on
 * declares each companion block it actually registers by pushing { id, icon, name,
 * desc } to `window.pinspotAdminBlocks` on the dashboard page. The Blocks tab lists
 * exactly these as active Pro blocks, so the free plugin never hardcodes — or
 * mis-states — which add-on blocks are live. See HOOKS.md.
 */
const PRO_BLOCKS = Array.isArray( window.pinspotAdminBlocks )
	? window.pinspotAdminBlocks.filter( ( b ) => b && b.name )
	: [];

/**
 * Host for an add-on page: renders a container and lets the add-on mount into it.
 *
 * @param {Object} props      Component props.
 * @param {Object} props.page The registered page descriptor.
 * @return {JSX.Element} The mount container.
 */
function ProMount( { page } ) {
	const ref = useRef( null );
	useEffect( () => {
		const el = ref.current;
		if ( ! el ) {
			return undefined;
		}
		el.innerHTML = '';
		let cleanup;
		try {
			cleanup = page.mount( el, { apiFetch, data, links } );
		} catch ( e ) {
			el.textContent = '';
		}
		return () => {
			if ( typeof cleanup === 'function' ) {
				cleanup();
			}
		};
	}, [ page ] );
	return <div ref={ ref } className="pinspot-admin__promount" />;
}

/* -------------------------------------------------------------------------- */
/* Static content                                                             */
/* -------------------------------------------------------------------------- */

const NAV = [
	{ id: 'overview', label: __( 'Dashboard', 'pinspot' ), icon: 'dashboard' },
	{ id: 'blocks', label: __( 'Blocks', 'pinspot' ), icon: 'screenoptions' },
	{
		id: 'settings',
		label: __( 'Settings', 'pinspot' ),
		icon: 'admin-generic',
	},
	{
		id: 'upgrade',
		label: __( 'Upgrade to Pro', 'pinspot' ),
		icon: 'star-filled',
	},
];

// Free features shown on the Overview as "active".
const FEATURES = [
	[
		'format-image',
		__( 'Rich tooltips', 'pinspot' ),
		__(
			'Title, text, image, video, and a call-to-action button in every pin.',
			'pinspot'
		),
	],
	[
		'search',
		__( 'Zoom & pan', 'pinspot' ),
		__(
			'Explore large images; markers stay crisp and anchored.',
			'pinspot'
		),
	],
	[
		'controls-play',
		__( 'Guided tour', 'pinspot' ),
		__(
			'Step visitors through the hotspots, with optional autoplay.',
			'pinspot'
		),
	],
	[
		'filter',
		__( 'Group filters', 'pinspot' ),
		__(
			'Let visitors show or hide pins by category with chips.',
			'pinspot'
		),
	],
	[
		'admin-customizer',
		__( 'Emoji & image markers', 'pinspot' ),
		__( 'Any emoji or your own image as a marker.', 'pinspot' ),
	],
	[
		'format-gallery',
		__( 'Lightbox', 'pinspot' ),
		__(
			'Open tooltip images full-screen in an accessible lightbox.',
			'pinspot'
		),
	],
	[
		'editor-ul',
		__( 'Accessible list', 'pinspot' ),
		__(
			'An optional text alternative of every pin for SEO and screen readers.',
			'pinspot'
		),
	],
	[
		'migrate',
		__( 'Import / export', 'pinspot' ),
		__( 'Save a layout as JSON and reuse it anywhere.', 'pinspot' ),
	],
];

const QUICK_ACTIONS = [
	[
		'plus-alt',
		__( 'Add a hotspot image', 'pinspot' ),
		__( 'Create a post or page and insert the PinSpot block.', 'pinspot' ),
		links.newPost,
	],
	[
		'block-default',
		__( 'Try a starter pattern', 'pinspot' ),
		__( 'Insert a ready-made layout and edit it in seconds.', 'pinspot' ),
		'#pinspot-patterns',
	],
	[
		'book',
		__( 'Read the docs', 'pinspot' ),
		__( 'Guides and tips for building interactive images.', 'pinspot' ),
		links.docs,
	],
];

// The free block (core), the Pro companion blocks (surfaced as upgrade teasers
// when Pro advertising is on; shown as *active* from the live registry once Pro is
// installed — see Blocks()), and genuine roadmap blocks (Planned, never sold).
const BLOCKS = [
	{
		icon: 'location',
		name: __( 'Image Hotspots', 'pinspot' ),
		desc: __(
			'Clickable pins with rich, accessible tooltips — on one image or several layered ones.',
			'pinspot'
		),
		status: 'core',
	},
	{
		id: 'pinspot/live-map',
		icon: 'admin-site-alt3',
		name: __( 'Live Map', 'pinspot' ),
		desc: __(
			'Real geo pins on a Leaflet + OpenStreetMap map — no API key.',
			'pinspot'
		),
		status: 'pro',
	},
	{
		id: 'pinspot/video-hotspots',
		icon: 'video-alt3',
		name: __( 'Video Hotspots', 'pinspot' ),
		desc: __(
			'Time-coded, shoppable pins over self-hosted or YouTube video.',
			'pinspot'
		),
		status: 'pro',
	},
	{
		id: 'pinspot/panorama',
		icon: 'images-alt2',
		name: __( '360° / Panorama', 'pinspot' ),
		desc: __(
			'Shoppable 360° showrooms and virtual tours with in-scene hotspots.',
			'pinspot'
		),
		status: 'pro',
	},
	{
		icon: 'controls-volumeon',
		name: __( 'Audio Guide', 'pinspot' ),
		desc: __(
			'Narrated, accessible hotspots with a guided audio-tour player.',
			'pinspot'
		),
		status: 'soon',
	},
];

// What Pro unlocks today (Upgrade page cards). Ships in Pro v1.0 only — no
// vaporware. Roadmap items (analytics, companion blocks) are shown separately
// as "Planned", never sold here.
const PRO_FEATURES = [
	[
		'cart',
		__( 'WooCommerce shoppable', 'pinspot' ),
		__(
			'Bind a pin to a product: live price, stock, and add-to-cart right in the tooltip.',
			'pinspot'
		),
	],
	[
		'location-alt',
		__( 'Shoppable drawn areas', 'pinspot' ),
		__(
			'Turn a whole drawn region — a room, a district — into a single buy point.',
			'pinspot'
		),
	],
	[
		'admin-site-alt3',
		__( 'Live Map block', 'pinspot' ),
		__(
			'An interactive Leaflet + OpenStreetMap map with clickable geo pins. No API key.',
			'pinspot'
		),
	],
	[
		'video-alt3',
		__( 'Video Hotspots block', 'pinspot' ),
		__(
			'Time-coded, shoppable pins over self-hosted, YouTube, or Vimeo video.',
			'pinspot'
		),
	],
	[
		'images-alt2',
		__( '360° / Panorama block', 'pinspot' ),
		__(
			'Drag-to-look 360° showrooms and multi-scene virtual tours with shoppable in-scene hotspots.',
			'pinspot'
		),
	],
	[
		'chart-bar',
		__( 'Engagement analytics', 'pinspot' ),
		__(
			'Privacy-first dashboards for image, video, and 360° hotspots — opens, clicks, and add-to-carts.',
			'pinspot'
		),
	],
	[
		'visibility',
		__( 'Conditional display', 'pinspot' ),
		__(
			'Show or hide pins by user role, or schedule them for a date or sale window.',
			'pinspot'
		),
	],
	[
		'marker',
		__( 'Premium marker FX', 'pinspot' ),
		__(
			'Radar ping, ripple, and floating effects — all reduced-motion aware.',
			'pinspot'
		),
	],
];

const PLANS = [
	{
		name: __( 'Single', 'pinspot' ),
		price: '39',
		sites: __( '1 site', 'pinspot' ),
		popular: false,
	},
	{
		name: __( '5 Sites', 'pinspot' ),
		price: '99',
		sites: __( 'Freelancers & agencies', 'pinspot' ),
		popular: true,
	},
	{
		name: __( 'Agency', 'pinspot' ),
		price: '199',
		sites: __( '20 sites', 'pinspot' ),
		popular: false,
	},
];

const COMPARE = [
	[ __( 'Image Hotspots block', 'pinspot' ), true, true ],
	[
		__( 'Rich tooltips, zoom, lightbox, tour, filters', 'pinspot' ),
		true,
		true,
	],
	[ __( 'Emoji & custom-image markers', 'pinspot' ), true, true ],
	[
		__( 'WooCommerce shoppable pins & drawn areas', 'pinspot' ),
		false,
		true,
	],
	[
		__( 'Live Map block (Leaflet + OpenStreetMap)', 'pinspot' ),
		false,
		true,
	],
	[ __( 'Video Hotspots block', 'pinspot' ), false, true ],
	[ __( '360° / Panorama block', 'pinspot' ), false, true ],
	[ __( 'Engagement analytics dashboards', 'pinspot' ), false, true ],
	[ __( 'Conditional display & scheduling', 'pinspot' ), false, true ],
	[ __( 'Premium marker effects', 'pinspot' ), false, true ],
	[ __( 'Priority email support', 'pinspot' ), false, true ],
];

const FAQ = [
	[
		__( 'Do I need the free PinSpot plugin?', 'pinspot' ),
		__(
			'Yes. PinSpot Pro is an add-on that extends the free plugin, so keep the free plugin active.',
			'pinspot'
		),
	],
	[
		__( 'Is there a free trial?', 'pinspot' ),
		__(
			'Yes — a no-card free trial so you can try every Pro feature before you buy.',
			'pinspot'
		),
	],
	[
		__( 'How many sites can I use it on?', 'pinspot' ),
		__(
			'Depends on your plan: 1, 5, or 25 sites. Every plan includes every Pro feature.',
			'pinspot'
		),
	],
	[
		__( 'Will it work with my theme?', 'pinspot' ),
		__(
			'Yes. Pro uses the same block-native, accessible approach as the free plugin.',
			'pinspot'
		),
	],
	[
		__( 'What happens if my licence lapses?', 'pinspot' ),
		__(
			'Your site keeps working; you stop getting Pro updates and support until you renew.',
			'pinspot'
		),
	],
];

/* -------------------------------------------------------------------------- */
/* Small UI helpers                                                           */
/* -------------------------------------------------------------------------- */

const Dashicon = ( { icon } ) => (
	<span className={ `dashicons dashicons-${ icon }` } aria-hidden="true" />
);

const Card = ( { children, className = '' } ) => (
	<div className={ `pinspot-card ${ className }` }>{ children }</div>
);

function PageHeader( { title, subtitle } ) {
	return (
		<div className="pinspot-page__head">
			<h1>{ title }</h1>
			{ subtitle && <p>{ subtitle }</p> }
		</div>
	);
}

/* -------------------------------------------------------------------------- */
/* Pages                                                                      */
/* -------------------------------------------------------------------------- */

/**
 * A one-time ask for a WordPress.org review.
 *
 * Shown on PinSpot's own dashboard only — never as a site-wide admin notice —
 * and only once the server says the plugin is genuinely in use and has been for
 * a week (see Pinspot_Admin::review_ask). "No thanks" is permanent.
 *
 * @return {JSX.Element|null} The card, or null when it should not be asked.
 */
function ReviewAsk() {
	const [ gone, setGone ] = useState( false );

	if ( gone || ! data.askReview || ! links.review ) {
		return null;
	}

	const dismiss = () => {
		setGone( true );
		// Fire and forget: the card is already gone for this visitor, and a
		// failed dismissal only means it may be offered again later.
		apiFetch( {
			path: '/pinspot/v1/review-dismiss',
			method: 'POST',
		} ).catch( () => {} );
	};

	return (
		<Card className="pinspot-review">
			<div className="pinspot-review__body">
				<div className="pinspot-review__title">
					{ __( 'Enjoying PinSpot?', 'pinspot' ) }
				</div>
				<p className="pinspot-review__text">
					{ __(
						'A quick review on WordPress.org helps other people find the plugin — it is the single biggest thing that helps a small plugin grow. It takes a minute.',
						'pinspot'
					) }
				</p>
				<div className="pinspot-review__actions">
					<Button
						variant="primary"
						href={ links.review }
						target="_blank"
						rel="noreferrer noopener"
						onClick={ dismiss }
					>
						{ __( 'Leave a review', 'pinspot' ) }
					</Button>
					<Button variant="tertiary" onClick={ dismiss }>
						{ __( 'No thanks', 'pinspot' ) }
					</Button>
				</div>
			</div>
		</Card>
	);
}

/**
 * The starter-pattern picker.
 *
 * "Try a starter pattern" used to link to the plugin's own wordpress.org
 * listing, which does nothing for someone who already installed it. This lists
 * the real registered patterns with their own first image as a thumbnail, and
 * starts a draft page from whichever one is chosen.
 *
 * @return {JSX.Element|null} The section, or null when no patterns are registered.
 */
function PatternGallery() {
	const patterns = data.patterns || [];
	const [ busy, setBusy ] = useState( '' );
	const [ error, setError ] = useState( '' );

	if ( ! patterns.length ) {
		return null;
	}

	const insert = ( slug ) => {
		setBusy( slug );
		setError( '' );
		apiFetch( {
			path: '/pinspot/v1/try-pattern',
			method: 'POST',
			data: { pattern: slug },
		} )
			.then( ( res ) => {
				if ( res && res.editUrl ) {
					window.location.href = res.editUrl;
				} else {
					setBusy( '' );
					setError(
						__( 'Could not start a draft page.', 'pinspot' )
					);
				}
			} )
			.catch( ( e ) => {
				setBusy( '' );
				setError(
					( e && e.message ) ||
						__( 'Could not start a draft page.', 'pinspot' )
				);
			} );
	};

	return (
		<>
			<h2 className="pinspot-section" id="pinspot-patterns">
				{ __( 'Starter patterns', 'pinspot' ) }
			</h2>
			<p className="pinspot-section__intro">
				{ __(
					'Pick one and PinSpot starts a draft page with it, ready for you to swap in your own image.',
					'pinspot'
				) }
			</p>
			{ error && (
				<Notice status="error" isDismissible={ false }>
					{ error }
				</Notice>
			) }
			<div className="pinspot-grid pinspot-grid--3">
				{ patterns.map( ( p ) => (
					<Card key={ p.slug } className="pinspot-pattern">
						{ p.preview && (
							<img
								className="pinspot-pattern__thumb"
								src={ p.preview }
								alt=""
							/>
						) }
						<div className="pinspot-pattern__body">
							<div className="pinspot-pattern__title">
								{ p.title }
							</div>
							<p>{ p.description }</p>
							<Button
								variant="secondary"
								isBusy={ busy === p.slug }
								disabled={ !! busy }
								onClick={ () => insert( p.slug ) }
							>
								{ busy === p.slug
									? __( 'Starting a draft…', 'pinspot' )
									: __( 'Try this pattern', 'pinspot' ) }
							</Button>
						</div>
					</Card>
				) ) }
			</div>
		</>
	);
}

function Overview( { go } ) {
	const stats = data.stats || {};
	const tiles = [
		[
			'location',
			stats.blocksInUse ?? 0,
			__( 'Posts using PinSpot', 'pinspot' ),
			'a',
		],
		[
			'screenoptions',
			stats.patterns ?? 6,
			__( 'Starter patterns', 'pinspot' ),
			'b',
		],
		[
			'admin-customizer',
			stats.markerStyles ?? 7,
			__( 'Marker styles', 'pinspot' ),
			'c',
		],
	];
	// Only reference Pro in the overview when advertising is enabled, or when a
	// licence is already active (status is useful to a Pro owner regardless).
	if ( showPro || data.proActive ) {
		tiles.push( [
			data.proActive ? 'yes-alt' : 'star-filled',
			data.proActive
				? __( 'Active', 'pinspot' )
				: __( 'Free', 'pinspot' ),
			__( 'PinSpot Pro', 'pinspot' ),
			'd',
		] );
	}
	return (
		<div className="pinspot-page">
			<PageHeader
				title={ __( 'Dashboard', 'pinspot' ) }
				subtitle={ __(
					'Overview of your interactive images and active features.',
					'pinspot'
				) }
			/>

			<div className="pinspot-stats">
				{ tiles.map( ( [ icon, value, label, tone ], i ) => (
					<Card key={ i } className="pinspot-stat">
						<span className={ `pinspot-stat__icon tone-${ tone }` }>
							<Dashicon icon={ icon } />
						</span>
						<div>
							<div className="pinspot-stat__value">{ value }</div>
							<div className="pinspot-stat__label">{ label }</div>
						</div>
					</Card>
				) ) }
			</div>

			<ReviewAsk />

			<h2 className="pinspot-section">
				{ __( 'Active features', 'pinspot' ) }
			</h2>
			<div className="pinspot-grid">
				{ FEATURES.map( ( [ icon, name, desc ], i ) => (
					<Card key={ i } className="pinspot-feature">
						<span className="pinspot-feature__icon">
							<Dashicon icon={ icon } />
						</span>
						<div className="pinspot-feature__body">
							<div className="pinspot-feature__title">
								{ name }
								<span className="pinspot-feature__on">
									<Dashicon icon="yes-alt" />
								</span>
							</div>
							<p>{ desc }</p>
						</div>
					</Card>
				) ) }
			</div>

			<h2 className="pinspot-section">
				{ __( 'Quick actions', 'pinspot' ) }
			</h2>
			<div className="pinspot-grid pinspot-grid--3">
				{ QUICK_ACTIONS.map( ( [ icon, name, desc, href ], i ) => (
					<a
						key={ i }
						className="pinspot-card pinspot-action"
						href={ href || '#' }
					>
						<span className="pinspot-action__icon">
							<Dashicon icon={ icon } />
						</span>
						<div>
							<div className="pinspot-action__title">
								{ name }
							</div>
							<p>{ desc }</p>
						</div>
					</a>
				) ) }
			</div>

			<PatternGallery />

			{ showPro && ! data.proActive && (
				<Card className="pinspot-cta">
					<div>
						<strong>
							{ __(
								'Turn images into sales with PinSpot Pro',
								'pinspot'
							) }
						</strong>
						<p>
							{ __(
								'WooCommerce shoppable pins & drawn areas, conditional display, and premium marker effects.',
								'pinspot'
							) }
						</p>
					</div>
					<Button variant="primary" onClick={ () => go( 'upgrade' ) }>
						{ __( 'See Pro features', 'pinspot' ) }
					</Button>
				</Card>
			) }
		</div>
	);
}

// Pill rendered on a block card, keyed by its resolved display state.
function BlockPill( { state } ) {
	if ( state === 'active' ) {
		return (
			<span className="pinspot-pill pinspot-pill--on">
				<Dashicon icon="yes-alt" /> { __( 'Active', 'pinspot' ) }
			</span>
		);
	}
	if ( state === 'active-pro' ) {
		return (
			<span className="pinspot-pill pinspot-pill--pro-on">
				<Dashicon icon="yes-alt" /> { __( 'Active · Pro', 'pinspot' ) }
			</span>
		);
	}
	if ( state === 'pro' ) {
		return (
			<span className="pinspot-pill pinspot-pill--pro">
				<Dashicon icon="star-filled" /> { __( 'Pro', 'pinspot' ) }
			</span>
		);
	}
	return (
		<span className="pinspot-pill pinspot-pill--soon">
			<Dashicon icon="clock" /> { __( 'Planned', 'pinspot' ) }
		</span>
	);
}

function Blocks() {
	// Resolve the card list from three sources, in priority order:
	//  1. The free core block — always active.
	//  2. Pro companion blocks — from the live registry (pinspotAdminBlocks) as
	//     *active* when Pro is installed; otherwise shown as upgrade teasers while
	//     Pro advertising is on. The free plugin never asserts a Pro block is live.
	//  3. Genuine roadmap blocks — "Planned", shown to anyone in the Pro-aware view.
	const core = BLOCKS.filter( ( b ) => b.status === 'core' );
	const proStatic = BLOCKS.filter( ( b ) => b.status === 'pro' );
	const roadmap = BLOCKS.filter( ( b ) => b.status === 'soon' );

	let proCards = [];
	if ( data.proActive && PRO_BLOCKS.length ) {
		proCards = PRO_BLOCKS.map( ( b ) => ( { ...b, state: 'active-pro' } ) );
	} else if ( data.proActive ) {
		// Pro is on but nothing registered (defensive) — fall back to the known set.
		proCards = proStatic.map( ( b ) => ( { ...b, state: 'active-pro' } ) );
	} else if ( showPro ) {
		proCards = proStatic.map( ( b ) => ( { ...b, state: 'pro' } ) );
	}

	const coreCards = core.map( ( b ) => ( { ...b, state: 'active' } ) );
	const roadmapCards =
		showPro || data.proActive
			? roadmap.map( ( b ) => ( { ...b, state: 'soon' } ) )
			: [];

	const list = [ ...coreCards, ...proCards, ...roadmapCards ];
	const hasExtras = proCards.length > 0 || roadmapCards.length > 0;

	return (
		<div className="pinspot-page">
			<PageHeader
				title={ __( 'Blocks', 'pinspot' ) }
				subtitle={
					hasExtras
						? __(
								'The blocks PinSpot adds to the editor — plus companion blocks and what is on the roadmap.',
								'pinspot'
						  )
						: __(
								'The block PinSpot adds to the editor.',
								'pinspot'
						  )
				}
			/>
			<div className="pinspot-grid pinspot-grid--3">
				{ list.map( ( b, i ) => (
					<Card
						key={ b.id || b.name || i }
						className={ `pinspot-block ${
							b.state === 'soon' ? 'is-soon' : ''
						} ${ b.state === 'pro' ? 'is-pro' : '' }` }
					>
						<div className="pinspot-block__top">
							<span className="pinspot-block__icon">
								<Dashicon icon={ b.icon } />
							</span>
							<BlockPill state={ b.state } />
						</div>
						<div className="pinspot-block__title">{ b.name }</div>
						<p>{ b.desc }</p>
					</Card>
				) ) }
			</div>
		</div>
	);
}

// Baseline defaults — kept in sync with the server schema (class-pinspot-admin.php).
const SETTINGS_DEFAULTS = {
	defaultTrigger: 'click',
	defaultTheme: 'light',
	defaultMarkerColor: '#3a5df0',
	defaultTooltipWidth: 280,
};

// A small, live sample of what the current defaults produce in the editor.
function SettingsPreview( { trigger, theme, color, width } ) {
	const tip = Math.max( 180, Math.min( 480, Number( width ) || 280 ) );
	return (
		<div className="pinspot-settings-preview" aria-hidden="true">
			<div className="pinspot-settings-preview__stage">
				<span
					className="pinspot-settings-preview__pin"
					style={ { background: color } }
				>
					<Dashicon icon="location" />
				</span>
				<div
					className={ `pinspot-settings-preview__tip is-${ theme }` }
					style={ { maxWidth: `${ Math.min( tip, 240 ) }px` } }
				>
					<strong>{ __( 'Sample hotspot', 'pinspot' ) }</strong>
					<span>
						{ __(
							'New blocks start with these defaults.',
							'pinspot'
						) }
					</span>
				</div>
			</div>
			<p className="pinspot-settings-preview__meta">
				{ sprintf(
					/* translators: 1: trigger, 2: tooltip width in px. */
					__( 'Opens on %1$s · %2$dpx wide', 'pinspot' ),
					trigger === 'hover'
						? __( 'hover', 'pinspot' )
						: __( 'click', 'pinspot' ),
					tip
				) }
			</p>
		</div>
	);
}

function Settings() {
	const [ settings, setSettings ] = useState( {
		...SETTINGS_DEFAULTS,
		...( data.settings || {} ),
	} );
	const [ saving, setSaving ] = useState( false );
	const [ notice, setNotice ] = useState( '' );

	const update = ( key, value ) =>
		setSettings( { ...settings, [ key ]: value } );

	const trigger = settings.defaultTrigger || 'click';
	const theme = settings.defaultTheme || 'light';
	const color = settings.defaultMarkerColor || '#3a5df0';
	const width = settings.defaultTooltipWidth || 280;

	const persist = ( next ) => {
		setSaving( true );
		apiFetch( {
			path: 'pinspot/v1/settings',
			method: 'POST',
			data: next,
		} )
			.then( ( saved ) => {
				setSettings( { ...SETTINGS_DEFAULTS, ...saved } );
				setNotice( __( 'Settings saved.', 'pinspot' ) );
			} )
			.catch( () =>
				setNotice( __( 'Could not save settings.', 'pinspot' ) )
			)
			.finally( () => setSaving( false ) );
	};

	const save = () => persist( settings );
	const reset = () => {
		setSettings( SETTINGS_DEFAULTS );
		persist( SETTINGS_DEFAULTS );
	};

	const isDefault =
		trigger === SETTINGS_DEFAULTS.defaultTrigger &&
		theme === SETTINGS_DEFAULTS.defaultTheme &&
		color.toLowerCase() === SETTINGS_DEFAULTS.defaultMarkerColor &&
		Number( width ) === SETTINGS_DEFAULTS.defaultTooltipWidth;

	return (
		<div className="pinspot-page">
			<PageHeader
				title={ __( 'Settings', 'pinspot' ) }
				subtitle={ __(
					'Defaults applied to new PinSpot blocks. Each block can still override them.',
					'pinspot'
				) }
			/>
			<div className="pinspot-settings-layout">
				<div className="pinspot-settings-main">
					<Card className="pinspot-settings">
						<div className="pinspot-settings__group">
							<h3 className="pinspot-settings__legend">
								{ __( 'Tooltip', 'pinspot' ) }
							</h3>
							<SelectControl
								__nextHasNoMarginBottom
								label={ __( 'Default trigger', 'pinspot' ) }
								help={ __(
									'How a tooltip opens on new blocks.',
									'pinspot'
								) }
								value={ trigger }
								options={ [
									{
										label: __( 'Click', 'pinspot' ),
										value: 'click',
									},
									{
										label: __( 'Hover', 'pinspot' ),
										value: 'hover',
									},
								] }
								onChange={ ( v ) =>
									update( 'defaultTrigger', v )
								}
							/>
							<SelectControl
								__nextHasNoMarginBottom
								label={ __( 'Default theme', 'pinspot' ) }
								value={ theme }
								options={ [
									{
										label: __( 'Light', 'pinspot' ),
										value: 'light',
									},
									{
										label: __( 'Dark', 'pinspot' ),
										value: 'dark',
									},
								] }
								onChange={ ( v ) =>
									update( 'defaultTheme', v )
								}
							/>
							<RangeControl
								__next40pxDefaultSize
								__nextHasNoMarginBottom
								label={ __( 'Default width (px)', 'pinspot' ) }
								value={ Number( width ) }
								min={ 180 }
								max={ 480 }
								step={ 10 }
								onChange={ ( v ) =>
									update( 'defaultTooltipWidth', v || 280 )
								}
							/>
						</div>

						<div className="pinspot-settings__group">
							<h3 className="pinspot-settings__legend">
								{ __( 'Marker', 'pinspot' ) }
							</h3>
							<BaseControl
								__nextHasNoMarginBottom
								label={ __(
									'Default marker color',
									'pinspot'
								) }
								id="pinspot-default-color"
							>
								<ColorPalette
									value={ color }
									onChange={ ( v ) =>
										update(
											'defaultMarkerColor',
											v || '#3a5df0'
										)
									}
									enableAlpha={ false }
								/>
							</BaseControl>
						</div>

						<div className="pinspot-settings__actions">
							<Button
								variant="primary"
								isBusy={ saving }
								onClick={ save }
							>
								{ __( 'Save settings', 'pinspot' ) }
							</Button>
							<Button
								variant="tertiary"
								disabled={ saving || isDefault }
								onClick={ reset }
							>
								{ __( 'Reset to defaults', 'pinspot' ) }
							</Button>
						</div>
					</Card>
				</div>

				<aside className="pinspot-settings-aside">
					<Card className="pinspot-settings-previewcard">
						<h3 className="pinspot-settings__legend">
							{ __( 'Preview', 'pinspot' ) }
						</h3>
						<SettingsPreview
							trigger={ trigger }
							theme={ theme }
							color={ color }
							width={ width }
						/>
					</Card>
				</aside>
			</div>
			{ notice && (
				<Snackbar onRemove={ () => setNotice( '' ) }>
					{ notice }
				</Snackbar>
			) }
		</div>
	);
}

function FaqItem( { q, a } ) {
	const [ open, setOpen ] = useState( false );
	return (
		<div className={ `pinspot-faq__item ${ open ? 'is-open' : '' }` }>
			<button type="button" onClick={ () => setOpen( ! open ) }>
				<span>{ q }</span>
				<Dashicon icon={ open ? 'minus' : 'plus-alt2' } />
			</button>
			{ open && <p>{ a }</p> }
		</div>
	);
}

function Upgrade() {
	const upgradeUrl = links.upgrade || '#';
	return (
		<div className="pinspot-page pinspot-upgrade">
			<div className="pinspot-hero">
				<div className="pinspot-hero__body">
					<span className="pinspot-hero__badge">
						<svg
							width="13"
							height="13"
							viewBox="0 0 24 24"
							fill="currentColor"
							aria-hidden="true"
						>
							<path d="M3 6l4.5 4L12 3l4.5 7L21 6l-1.7 11H4.7L3 6zm1.7 13h14.6v2.2H4.7z" />
						</svg>
						{ __( 'PinSpot Pro', 'pinspot' ) }
					</span>
					<h1>{ __( 'Turn images into sales', 'pinspot' ) }</h1>
					<p>
						{ __(
							'The accessible, block-native way to build shoppable media in WordPress — bind pins or whole drawn areas to WooCommerce products, add Live Map, Video Hotspots, and 360°/Panorama blocks, and see what converts with privacy-first analytics.',
							'pinspot'
						) }
					</p>
					<div className="pinspot-hero__stats">
						<div>
							<strong>{ PRO_FEATURES.length }+</strong>
							<span>{ __( 'Pro features', 'pinspot' ) }</span>
						</div>
						<div>
							<strong>{ __( 'Free', 'pinspot' ) }</strong>
							<span>{ __( 'trial', 'pinspot' ) }</span>
						</div>
						<div>
							<strong>{ __( '7-day', 'pinspot' ) }</strong>
							<span>{ __( 'money-back', 'pinspot' ) }</span>
						</div>
					</div>
					<a
						className="pinspot-hero__cta"
						href={ upgradeUrl }
						target="_blank"
						rel="noreferrer"
					>
						{ __( 'Get PinSpot Pro', 'pinspot' ) }{ ' ' }
						<Dashicon icon="arrow-right-alt" />
					</a>
					<span className="pinspot-hero__fine">
						{ __(
							'Free trial · Annual billing · Cancel anytime',
							'pinspot'
						) }
					</span>
				</div>
				<div className="pinspot-hero__art">
					<Dashicon icon="cart" />
				</div>
			</div>

			<h2 className="pinspot-center">
				{ __( 'Everything in Pro', 'pinspot' ) }
			</h2>
			<div className="pinspot-grid pinspot-grid--3">
				{ PRO_FEATURES.map( ( [ icon, name, desc ], i ) => (
					<Card key={ i } className="pinspot-feature">
						<span className="pinspot-feature__icon pinspot-feature__icon--pro">
							<Dashicon icon={ icon } />
						</span>
						<div className="pinspot-feature__body">
							<div className="pinspot-feature__title">
								{ name }
							</div>
							<p>{ desc }</p>
						</div>
					</Card>
				) ) }
			</div>

			<h2 className="pinspot-center">
				{ __( 'Simple, transparent pricing', 'pinspot' ) }
			</h2>
			<p className="pinspot-center pinspot-muted">
				{ __(
					'Every plan includes every Pro feature — now and in future updates.',
					'pinspot'
				) }
			</p>
			<div className="pinspot-plans">
				{ PLANS.map( ( p, i ) => (
					<Card
						key={ i }
						className={ `pinspot-plan ${
							p.popular ? 'is-popular' : ''
						}` }
					>
						{ p.popular && (
							<span className="pinspot-plan__tag">
								{ __( 'Most popular', 'pinspot' ) }
							</span>
						) }
						<div className="pinspot-plan__name">{ p.name }</div>
						<div className="pinspot-plan__price">
							${ p.price }
							<span>/{ __( 'yr', 'pinspot' ) }</span>
						</div>
						<div className="pinspot-plan__sites">{ p.sites }</div>
						<a
							className="pinspot-plan__cta"
							href={ upgradeUrl }
							target="_blank"
							rel="noreferrer"
						>
							{ __( 'Get started', 'pinspot' ) }
						</a>
					</Card>
				) ) }
			</div>

			<h2 className="pinspot-center">
				{ __( 'Free vs Pro', 'pinspot' ) }
			</h2>
			<Card className="pinspot-compare">
				<table>
					<thead>
						<tr>
							<th>{ __( 'Feature', 'pinspot' ) }</th>
							<th>{ __( 'Free', 'pinspot' ) }</th>
							<th>{ __( 'Pro', 'pinspot' ) }</th>
						</tr>
					</thead>
					<tbody>
						{ COMPARE.map( ( [ label, free, pro ], i ) => (
							<tr key={ i }>
								<td>{ label }</td>
								<td className={ free ? 'yes' : 'no' }>
									<Dashicon
										icon={ free ? 'yes' : 'no-alt' }
									/>
								</td>
								<td className={ pro ? 'yes' : 'no' }>
									<Dashicon icon={ pro ? 'yes' : 'no-alt' } />
								</td>
							</tr>
						) ) }
					</tbody>
				</table>
			</Card>

			<h2 className="pinspot-center">
				{ __( 'Frequently asked questions', 'pinspot' ) }
			</h2>
			<div className="pinspot-faq">
				{ FAQ.map( ( [ q, a ], i ) => (
					<FaqItem key={ i } q={ q } a={ a } />
				) ) }
			</div>

			<div className="pinspot-center pinspot-upgrade__foot">
				<a
					className="pinspot-hero__cta"
					href={ upgradeUrl }
					target="_blank"
					rel="noreferrer"
				>
					{ __( 'Get PinSpot Pro', 'pinspot' ) }{ ' ' }
					<Dashicon icon="arrow-right-alt" />
				</a>
			</div>
		</div>
	);
}

/* -------------------------------------------------------------------------- */
/* Shell                                                                      */
/* -------------------------------------------------------------------------- */

export default function App() {
	const [ page, setPage ] = useState( 'overview' );
	const [ theme, setTheme ] = useState(
		window.localStorage.getItem( 'pinspotAdminTheme' ) || 'light'
	);

	useEffect( () => {
		window.localStorage.setItem( 'pinspotAdminTheme', theme );
	}, [ theme ] );

	const PAGES = {
		overview: <Overview go={ setPage } />,
		blocks: <Blocks />,
		settings: <Settings />,
	};
	// The upsell page exists only while Pro advertising is on and no licence is
	// active yet.
	if ( showPro && ! data.proActive ) {
		PAGES.upgrade = <Upgrade />;
	}
	// Add-on-registered pages (only meaningful when Pro is licensed).
	const proPages = data.proActive ? PRO_PAGES : [];
	proPages.forEach( ( p ) => {
		PAGES[ p.id ] = <ProMount key={ p.id } page={ p } />;
	} );

	// The upsell tab shows only when advertising is on and Pro isn't licensed;
	// any add-on pages slot in after the core items.
	const navItems = [
		...NAV.filter(
			( n ) => n.id !== 'upgrade' || ( showPro && ! data.proActive )
		),
		...proPages.map( ( p ) => ( {
			id: p.id,
			label: p.label,
			icon: p.icon || 'chart-bar',
		} ) ),
	];
	let activePage = data.proActive && page === 'upgrade' ? 'overview' : page;
	if ( ! PAGES[ activePage ] ) {
		activePage = 'overview';
	}

	return (
		<div className={ `pinspot-admin theme-${ theme }` }>
			<aside className="pinspot-admin__sidebar">
				<div className="pinspot-admin__brand">
					<span className="pinspot-admin__logo">
						<Dashicon icon="location" />
					</span>
					<span className="pinspot-admin__name">PinSpot</span>
					<span className="pinspot-admin__version">
						v{ data.version || '' }
					</span>
				</div>
				<nav className="pinspot-admin__nav">
					{ navItems.map( ( n ) => (
						<button
							key={ n.id }
							type="button"
							className={ activePage === n.id ? 'is-active' : '' }
							onClick={ () => setPage( n.id ) }
						>
							<Dashicon icon={ n.icon } />
							<span>{ n.label }</span>
						</button>
					) ) }
				</nav>
			</aside>

			<div className="pinspot-admin__main">
				<header className="pinspot-admin__topbar">
					{ data.proActive && (
						<span className="pinspot-tag pinspot-tag--pro">
							<Dashicon icon="yes-alt" />{ ' ' }
							{ __( 'Pro active', 'pinspot' ) }
						</span>
					) }
					{ ! data.proActive && showPro && (
						<button
							type="button"
							className="pinspot-tag pinspot-tag--go"
							onClick={ () => setPage( 'upgrade' ) }
						>
							<Dashicon icon="star-filled" />{ ' ' }
							{ __( 'Go Pro', 'pinspot' ) }
						</button>
					) }
					<button
						type="button"
						className="pinspot-iconbtn"
						aria-label={ __( 'Toggle theme', 'pinspot' ) }
						onClick={ () =>
							setTheme( theme === 'light' ? 'dark' : 'light' )
						}
					>
						{ theme === 'light' ? (
							<svg
								width="18"
								height="18"
								viewBox="0 0 24 24"
								fill="currentColor"
								aria-hidden="true"
							>
								<path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z" />
							</svg>
						) : (
							<svg
								width="18"
								height="18"
								viewBox="0 0 24 24"
								fill="none"
								stroke="currentColor"
								strokeWidth="1.9"
								strokeLinecap="round"
								aria-hidden="true"
							>
								<circle cx="12" cy="12" r="4" />
								<path d="M12 2v2.5M12 19.5V22M2 12h2.5M19.5 12H22M4.9 4.9l1.8 1.8M17.3 17.3l1.8 1.8M19.1 4.9l-1.8 1.8M6.7 17.3l-1.8 1.8" />
							</svg>
						) }
					</button>
					{ links.support && (
						<a
							className="pinspot-tag pinspot-tag--support"
							href={ links.support }
							target="_blank"
							rel="noreferrer"
						>
							{ __( 'Get Support', 'pinspot' ) }
						</a>
					) }
				</header>

				<main className="pinspot-admin__content">
					{ PAGES[ activePage ] }
				</main>

				<footer className="pinspot-admin__foot">
					<div className="pinspot-admin__foot-msg">
						<strong>
							<Dashicon icon="heart" />
							{ __( 'Enjoying PinSpot?', 'pinspot' ) }
						</strong>
						<span>
							{ __(
								'PinSpot is free and built by an independent developer. A review or small donation keeps it maintained.',
								'pinspot'
							) }
						</span>
					</div>
					<div className="pinspot-admin__foot-actions">
						{ links.review && (
							<a
								className="pinspot-btn pinspot-btn--review"
								href={ links.review }
								target="_blank"
								rel="noreferrer"
							>
								<Dashicon icon="star-filled" />{ ' ' }
								{ __( 'Leave a Review', 'pinspot' ) }
							</a>
						) }
						{ links.donate && (
							<a
								className="pinspot-btn pinspot-btn--donate"
								href={ links.donate }
								target="_blank"
								rel="noreferrer"
							>
								<Dashicon icon="heart" />{ ' ' }
								{ __( 'Donate', 'pinspot' ) }
							</a>
						) }
						{ links.support && (
							<a
								className="pinspot-btn"
								href={ links.support }
								target="_blank"
								rel="noreferrer"
							>
								{ __( 'Get Support', 'pinspot' ) }
							</a>
						) }
					</div>
				</footer>
			</div>
		</div>
	);
}
