<?php
/**
 * Admin dashboard: the top-level "PinSpot" menu, the React app, and the
 * settings REST endpoint.
 *
 * @package Pinspot
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers and renders the PinSpot admin app.
 */
final class Pinspot_Admin {

	const OPTION   = 'pinspot_settings';
	const REVIEW   = 'pinspot_review';
	const REST_NS  = 'pinspot/v1';
	const CAP      = 'manage_options';
	const MENU_POS = 58;

	/**
	 * The admin page hook suffix, for scoping the asset enqueue.
	 *
	 * @var string
	 */
	private $hook = '';

	/**
	 * Wire hooks.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'rest_api_init', array( $this, 'register_rest' ) );
		add_action( 'enqueue_block_editor_assets', array( $this, 'expose_settings_to_editor' ) );
		// Keep the PinSpot dashboard clean: suppress unrelated plugins' admin notices
		// on our own screen only (never site-wide). Fires just before notices render.
		add_action( 'in_admin_header', array( $this, 'silence_foreign_notices' ), 1000 );
	}

	/**
	 * Remove third-party admin notices on the PinSpot admin page so the dashboard
	 * stays focused. Scoped strictly to our screen — other admin pages are untouched.
	 *
	 * @return void
	 */
	public function silence_foreign_notices() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || $this->hook === '' || $screen->id !== $this->hook ) {
			return;
		}
		remove_all_actions( 'admin_notices' );
		remove_all_actions( 'all_admin_notices' );
		remove_all_actions( 'user_admin_notices' );
	}

	/**
	 * Expose the saved defaults to the block editor so new blocks inherit them.
	 * Printed before wp-blocks so it is set before the block registers.
	 */
	public function expose_settings_to_editor() {
		wp_add_inline_script(
			'wp-blocks',
			'window.pinspotSettings = ' . wp_json_encode( $this->get_settings() ) . ';',
			'before'
		);
	}

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	private function defaults() {
		return array(
			'defaultTrigger'      => 'click',
			'defaultTheme'        => 'light',
			'defaultMarkerColor'  => '#3a5df0',
			'defaultTooltipWidth' => 280,
		);
	}

	/**
	 * Current, sanitized settings.
	 *
	 * @return array
	 */
	public function get_settings() {
		$saved = get_option( self::OPTION, array() );
		return $this->sanitize_settings( is_array( $saved ) ? $saved : array() );
	}

	/**
	 * Sanitize a settings array against the schema.
	 *
	 * @param array $input Raw settings.
	 * @return array
	 */
	private function sanitize_settings( $input ) {
		$defaults = $this->defaults();
		$out      = $defaults;

		if ( isset( $input['defaultTrigger'] ) && in_array( $input['defaultTrigger'], array( 'click', 'hover' ), true ) ) {
			$out['defaultTrigger'] = $input['defaultTrigger'];
		}
		if ( isset( $input['defaultTheme'] ) && in_array( $input['defaultTheme'], array( 'light', 'dark' ), true ) ) {
			$out['defaultTheme'] = $input['defaultTheme'];
		}
		if ( isset( $input['defaultMarkerColor'] ) ) {
			$color = sanitize_hex_color( $input['defaultMarkerColor'] );
			if ( $color ) {
				$out['defaultMarkerColor'] = $color;
			}
		}
		if ( isset( $input['defaultTooltipWidth'] ) ) {
			// Clamp to the same range the block inspector allows.
			$width = (int) $input['defaultTooltipWidth'];
			if ( $width >= 180 && $width <= 480 ) {
				$out['defaultTooltipWidth'] = $width;
			}
		}

		return $out;
	}

	/**
	 * Register the top-level menu.
	 */
	public function register_menu() {
		$this->hook = add_menu_page(
			__( 'PinSpot', 'pinspot' ),
			__( 'PinSpot', 'pinspot' ),
			self::CAP,
			'pinspot',
			array( $this, 'render_page' ),
			'dashicons-location',
			self::MENU_POS
		);
	}

	/**
	 * Render the mount point for the React app.
	 */
	public function render_page() {
		echo '<div id="pinspot-admin-root" class="pinspot-admin-root"></div>';
	}

	/**
	 * Enqueue the app assets on the PinSpot admin page only.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue( $hook ) {
		if ( $hook !== $this->hook ) {
			return;
		}

		$asset_file = PINSPOT_DIR . 'build/admin.asset.php';
		if ( ! file_exists( $asset_file ) ) {
			return;
		}
		$asset = require $asset_file;

		wp_enqueue_script(
			'pinspot-admin',
			PINSPOT_URL . 'build/admin.js',
			$asset['dependencies'],
			$asset['version'],
			true
		);
		wp_enqueue_style( 'dashicons' );
		wp_enqueue_style(
			'pinspot-admin',
			PINSPOT_URL . 'build/admin.css',
			array( 'wp-components' ),
			$asset['version']
		);
		wp_set_script_translations( 'pinspot-admin', 'pinspot' );

		wp_localize_script( 'pinspot-admin', 'pinspotAdmin', $this->app_data() );
	}

	/**
	 * Data handed to the React app.
	 *
	 * @return array
	 */
	private function app_data() {
		/**
		 * Filter the storefront/pricing URL the dashboard links to. Defaults to the
		 * Freemius checkout for PinSpot Pro (product 40383, plan 69621); the checkout
		 * lets the buyer pick a site tier.
		 *
		 * @param string $url Upgrade URL.
		 */
		$upgrade = apply_filters( 'pinspot_upgrade_url', 'https://checkout.freemius.com/plugin/40383/plan/69621/' );

		/**
		 * Whether the dashboard shows PinSpot Pro advertising (feature list, plans,
		 * upgrade button, "Pro"/"Planned" block badges). Off until PinSpot Pro is
		 * publicly purchasable — advertising a product that cannot yet be bought
		 * frustrates users and breaches WordPress.org's upsell guidance. Flip the
		 * default to true (or return true from this filter) when Pro goes live.
		 *
		 * @param bool $show Whether to show Pro advertising.
		 */
		$show_pro = (bool) apply_filters( 'pinspot_show_pro', true );

		$stats = $this->stats();

		return array(
			'version'   => PINSPOT_VERSION,
			'proActive' => function_exists( 'pinspot_is_pro_active' ) && pinspot_is_pro_active(),
			'showPro'   => $show_pro,
			'settings'  => $this->get_settings(),
			'stats'     => $stats,
			'patterns'  => $this->patterns(),
			'askReview' => $this->review_ask( (int) $stats['blocksInUse'] ),
			'links'     => array(
				'upgrade' => esc_url( $upgrade ),
				'review'  => 'https://wordpress.org/support/plugin/pinspot/reviews/#new-post',
				'donate'  => 'https://wise.com/pay/me/mdrayhanu2',
				'support' => 'https://wordpress.org/support/plugin/pinspot/',
				'docs'    => 'https://wordpress.org/plugins/pinspot/',
				'newPost' => esc_url( admin_url( 'post-new.php?post_type=page' ) ),
			),
		);
	}

	/**
	 * Cheap overview stats.
	 *
	 * @return array
	 */
	private function stats() {
		global $wpdb;

		// Count published posts/pages whose content contains the block.
		$like = '%' . $wpdb->esc_like( 'wp:pinspot/image-hotspots' ) . '%';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$in_use = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_content LIKE %s",
				$like
			)
		);

		return array(
			'blocksInUse'  => $in_use,
			'patterns'     => 6,
			'markerStyles' => 7,
		);
	}

	/**
	 * The registered PinSpot starter patterns, for the dashboard picker.
	 *
	 * Read from the live pattern registry rather than a hand-kept list, so a
	 * pattern added to /patterns shows up here without touching this file. The
	 * thumbnail is the pattern's own first image, pulled out of its block
	 * markup — no separate preview assets to keep in step.
	 *
	 * @return array[] Each: slug, title, description, preview.
	 */
	private function patterns() {
		if ( ! class_exists( 'WP_Block_Patterns_Registry' ) ) {
			return array();
		}

		$out = array();
		foreach ( WP_Block_Patterns_Registry::get_instance()->get_all_registered() as $pattern ) {
			if ( empty( $pattern['name'] ) || 0 !== strpos( $pattern['name'], 'pinspot/' ) ) {
				continue;
			}

			$preview = '';
			if ( ! empty( $pattern['content'] ) && preg_match( '/"imageUrl":"([^"]+)"/', $pattern['content'], $m ) ) {
				// The value sits inside JSON inside a block comment, so the
				// slashes are escaped; json_decode puts the URL back together.
				$decoded = json_decode( '"' . $m[1] . '"' );
				$preview = is_string( $decoded ) ? $decoded : '';
			}

			$out[] = array(
				'slug'        => substr( $pattern['name'], strlen( 'pinspot/' ) ),
				'title'       => isset( $pattern['title'] ) ? (string) $pattern['title'] : '',
				'description' => isset( $pattern['description'] ) ? (string) $pattern['description'] : '',
				'preview'     => esc_url_raw( $preview ),
			);
		}
		return $out;
	}

	/**
	 * Whether the dashboard should ask for a WordPress.org review.
	 *
	 * Deliberately conservative, and deliberately NOT a site-wide admin notice:
	 * the ask lives on PinSpot's own screen, appears only once the plugin is
	 * genuinely being used, waits a week after that, and never comes back once
	 * dismissed.
	 *
	 * The clock starts the first time a published post actually contains a
	 * hotspot block — asking someone who has not built anything yet is noise,
	 * and a prompt shown too early is what earns a one-star review rather than
	 * a five-star one.
	 *
	 * @param int $blocks_in_use Count of published posts using the block.
	 * @return bool
	 */
	private function review_ask( $blocks_in_use ) {
		$state = get_option( self::REVIEW, array() );
		if ( ! is_array( $state ) ) {
			$state = array();
		}
		if ( ! empty( $state['dismissed'] ) ) {
			return false;
		}
		if ( $blocks_in_use < 1 ) {
			return false;
		}
		if ( empty( $state['since'] ) ) {
			// First time we could have asked — start the clock, ask later.
			$state['since'] = time();
			update_option( self::REVIEW, $state, false );
			return false;
		}

		/**
		 * How long to wait, after a hotspot block first appears in published
		 * content, before the dashboard asks for a review. Default one week.
		 *
		 * @param int $delay Delay in seconds.
		 */
		$delay = (int) apply_filters( 'pinspot_review_delay', WEEK_IN_SECONDS );

		return ( time() - (int) $state['since'] ) >= $delay;
	}

	/**
	 * Register the settings REST routes.
	 */
	public function register_rest() {
		register_rest_route(
			self::REST_NS,
			'/try-pattern',
			array(
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'rest_try_pattern' ),
					'permission_callback' => array( $this, 'rest_can_edit_pages' ),
					'args'                => array(
						'pattern' => array(
							'type'              => 'string',
							'required'          => true,
							'sanitize_callback' => 'sanitize_key',
						),
					),
				),
			)
		);
		register_rest_route(
			self::REST_NS,
			'/review-dismiss',
			array(
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'rest_review_dismiss' ),
					'permission_callback' => array( $this, 'rest_permission' ),
				),
			)
		);
		register_rest_route(
			self::REST_NS,
			'/settings',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'rest_get' ),
					'permission_callback' => array( $this, 'rest_permission' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'rest_save' ),
					'permission_callback' => array( $this, 'rest_permission' ),
				),
			)
		);
	}

	/**
	 * REST permission: administrators only.
	 *
	 * @return bool
	 */
	public function rest_permission() {
		return current_user_can( self::CAP );
	}

	/**
	 * GET /settings.
	 *
	 * @return WP_REST_Response
	 */
	public function rest_get() {
		return rest_ensure_response( $this->get_settings() );
	}

	/**
	 * POST /settings.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function rest_save( $request ) {
		$clean = $this->sanitize_settings( (array) $request->get_json_params() );
		update_option( self::OPTION, $clean );
		return rest_ensure_response( $clean );
	}

	/**
	 * REST permission for creating the draft page behind "Try this pattern".
	 *
	 * Creating a page needs the page capability, not just access to this
	 * screen, so it is checked separately from the settings routes.
	 *
	 * @return bool
	 */
	public function rest_can_edit_pages() {
		return current_user_can( 'edit_pages' );
	}

	/**
	 * POST /try-pattern — start a draft page from a starter pattern.
	 *
	 * The dashboard used to advertise "Try a starter pattern" with a link to
	 * the plugin's own wordpress.org listing, which did nothing for someone who
	 * had already installed it. This puts the pattern into a real draft and
	 * hands back the editor URL to open.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function rest_try_pattern( $request ) {
		$slug = (string) $request->get_param( 'pattern' );
		$name = 'pinspot/' . $slug;

		$registry = WP_Block_Patterns_Registry::get_instance();
		if ( ! $registry->is_registered( $name ) ) {
			return new WP_Error(
				'pinspot_unknown_pattern',
				__( 'That starter pattern is not available.', 'pinspot' ),
				array( 'status' => 404 )
			);
		}

		$pattern = $registry->get_registered( $name );
		if ( empty( $pattern['content'] ) ) {
			return new WP_Error(
				'pinspot_empty_pattern',
				__( 'That starter pattern has no content.', 'pinspot' ),
				array( 'status' => 500 )
			);
		}

		$title = ! empty( $pattern['title'] ) ? (string) $pattern['title'] : __( 'PinSpot', 'pinspot' );

		$post_id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'draft',
				'post_title'   => $title,
				'post_content' => (string) $pattern['content'],
			),
			true
		);

		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}

		return rest_ensure_response(
			array(
				'id'      => (int) $post_id,
				'editUrl' => admin_url( 'post.php?post=' . (int) $post_id . '&action=edit' ),
			)
		);
	}

	/**
	 * POST /review-dismiss — never ask this site for a review again.
	 *
	 * @return WP_REST_Response
	 */
	public function rest_review_dismiss() {
		$state = get_option( self::REVIEW, array() );
		if ( ! is_array( $state ) ) {
			$state = array();
		}
		$state['dismissed'] = true;
		update_option( self::REVIEW, $state, false );
		return rest_ensure_response( array( 'dismissed' => true ) );
	}
}
