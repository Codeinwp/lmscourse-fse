<?php
/**
 * Admin class.
 *
 * @author Themeisle
 * @package lmscourse-fse
 * @since 1.0.0
 */

namespace LMSCourseFSE;

/**
 * Admin class.
 */
class Admin {

	/**
	 * Masteriyo LMS reference key.
	 *
	 * @var string
	 */
	const MASTERIYO_REF = 'masteriyo_reference_key';

	/**
	 * Admin constructor.
	 */
	public function __construct() {
		$this->setup_admin_hooks();
		$this->add_install_time();
	}

	/**
	 * Add the installation time.
	 * This is needed here while the SDK is not available.
	 * Once the SDK is available, this can safely be removed.
	 *
	 * @return void
	 */
	private function add_install_time() {
		$install = get_option( Constants::PRODUCT_KEY . '_install', 0 );
		if ( 0 === $install ) {
			update_option( Constants::PRODUCT_KEY . '_install', time() );
		}
	}


	/**
	 * Setup admin hooks.
	 *
	 * @return void
	 */
	public function setup_admin_hooks() {
		add_action( 'admin_notices', array( $this, 'render_welcome_notice' ), 0 );
		add_action( 'activated_plugin', array( $this, 'after_masteriyo_activation' ) );
		add_action( 'wp_ajax_lmscourse_fse_dismiss_welcome_notice', array( $this, 'remove_welcome_notice' ) );
		add_action( 'wp_ajax_lmscourse_fse_set_masteriyo_ref', array( $this, 'set_masteriyo_ref' ) );

		add_action( 'admin_enqueue_scripts', array( $this, 'register_internal_page' ) );
		add_filter( 'lmscourse_fse_ai_connect_metadata', array( $this, 'get_ai_connect_metadata' ) );
		add_filter( 'lmscourse_fse_support_hub_metadata', array( $this, 'get_support_hub_metadata' ) );
		add_action( 'admin_print_footer_scripts', array( $this, 'hide_support_hub_launcher' ), 1 );
	}

	/**
	 * Render the welcome notice.
	 *
	 * @return void
	 */
	public function render_welcome_notice() {
		if ( ! $this->should_show_welcome_notice() ) {
			return;
		}

		$masteriyo_status = $this->get_masteriyo_status();

		Assets_Manager::enqueue_style( Assets_Manager::ASSETS_SLUGS['welcome-notice'], 'welcome-notice' );
		Assets_Manager::enqueue_script(
			Assets_Manager::ASSETS_SLUGS['welcome-notice'],
			'welcome-notice',
			true,
			array(),
			array(
				'nonce'             => wp_create_nonce( 'lmscourse-fse-dismiss-welcome-notice' ),
				'masteriyoRefNonce' => wp_create_nonce( 'lmscourse-fse-set-masteriyo-ref' ),
				'ajaxUrl'           => esc_url( admin_url( 'admin-ajax.php' ) ),
				'masteriyoStatus'   => $masteriyo_status,
				'activationUrl'     => esc_url(
					add_query_arg(
						array(
							'plugin_status' => 'all',
							'paged'         => '1',
							'action'        => 'activate',
							'plugin'        => rawurlencode( 'learning-management-system/lms.php' ),
							'_wpnonce'      => wp_create_nonce( 'activate-plugin_learning-management-system/lms.php' ),
						),
						admin_url( 'plugins.php' )
					)
				),
				'redirectUrl'       => esc_url( admin_url( 'admin.php?page=masteriyo-onboard' ) ),
				'activating'        => __( 'Activating', 'lmscourse-fse' ) . '&hellip;',
				'installing'        => __( 'Installing', 'lmscourse-fse' ) . '&hellip;',
				'done'              => __( 'Done', 'lmscourse-fse' ),
			)
		);

		$notice_html  = '<div class="notice notice-info lmscourse-fse-welcome-notice">';
		$notice_html .= '<button type="button" class="notice-dismiss"><span class="screen-reader-text">Dismiss this notice.</span></button>';
		$notice_html .= '<div class="notice-content">';

		$notice_html .= '<div class="notice-copy">';

		$notice_html .= '<h2 class="notice-subtitle">';
		$notice_html .= '<span class="dashicons dashicons-welcome-learn-more"></span>';
		/* translators: %s: 🎉 emoji */
		$notice_html .= __( 'The theme was designed to work best with Masteriyo LMS', 'lmscourse-fse' );
		$notice_html .= '</h2>';

		$notice_html .= '<h1 class="notice-title">';
		/* translators: %s: Masteriyo LMS */
		$notice_html .= sprintf( __( 'Create and Sell Online Courses with %s!', 'lmscourse-fse' ), '<span>Masteriyo LMS</span>' );

		$notice_html .= '</h1>';

		$notice_html .= '<p class="description">' . __( 'The complete WordPress LMS solution for educators and businesses. Build engaging courses, track student progress, and monetize your knowledge with zero coding required. ', 'lmscourse-fse' ) . '</p>';
		$notice_html .= '<p class="description"><span class="dashicons dashicons-yes"></span><strong>' . __( 'Quick setup', 'lmscourse-fse' ) . '</strong> - ' . __( 'Install and create your first course in minutes', 'lmscourse-fse' ) . '</p>';
		$notice_html .= '<p class="description"><span class="dashicons dashicons-yes"></span><strong>' . __( 'Multiple payment options', 'lmscourse-fse' ) . '</strong> - ' . __( 'Built-in payment system with Stripe, PayPal & more', 'lmscourse-fse' ) . '</p>';
		$notice_html .= '<p class="description"><span class="dashicons dashicons-yes"></span><strong>' . __( 'Complete course builder', 'lmscourse-fse' ) . '</strong> - ' . __( 'Drag & drop builder with quizzes, certificates & assignments', 'lmscourse-fse' ) . '</p>';

		$notice_html .= '<div class="actions">';

		/* translators: %s: Masteriyo LMS */
		$notice_html .= '<button id="lmscourse-fse-install-masteriyo" class="button button-primary button-hero">';
		$notice_html .= '<span class="dashicons dashicons-update hidden"></span>';
		$notice_html .= '<span class="text">';
		$notice_html .= 'installed' === $masteriyo_status ?
			/* translators: %s: Masteriyo LMS */
			sprintf( __( 'Activate %s', 'lmscourse-fse' ), 'Masteriyo LMS' ) :
			/* translators: %s: Masteriyo LMS */
			sprintf( __( 'Install & Activate %s', 'lmscourse-fse' ), 'Masteriyo LMS' );
		$notice_html .= '</span>';
		$notice_html .= '</button>';

		$notice_html .= '<a href="https://wordpress.org/plugins/learning-management-system/" target="_blank" class="button button-secondary button-hero">';
		$notice_html .= '<span>' . __( 'Learn More', 'lmscourse-fse' ) . '</span>';
		$notice_html .= '<span class="dashicons dashicons-external"></span>';
		$notice_html .= '</a>';

		$notice_html .= '</div>';

		$notice_html .= '</div>';

		$notice_html .= '<img class="masteriyo-preview" src="' . esc_url( Assets_Manager::get_image_url( 'welcome-notice.webp' ) ) . '" alt="' . esc_attr__( 'Masteriyo LMS preview', 'lmscourse-fse' ) . '"/>';
		$notice_html .= '</div>';
		$notice_html .= '</div>';

		echo wp_kses_post( $notice_html );

	}

	/**
	 * Dismiss the welcome notice.
	 *
	 * @return void
	 */
	public function remove_welcome_notice() {
		if ( ! isset( $_POST['nonce'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_text_field( $_POST['nonce'] ), 'lmscourse-fse-dismiss-welcome-notice' ) ) {
			return;
		}
		update_option( Constants::CACHE_KEYS['dismissed-welcome-notice'], 'yes' );
		wp_die();
	}

	/**
	 * Should we show the welcome notice?
	 *
	 * @return bool
	 */
	private function should_show_welcome_notice(): bool {
		// Already using Masteriyo.
		if ( is_plugin_active( 'learning-management-system/lms.php' ) ) {
			return false;
		}

		// Notice was dismissed.
		if ( get_option( Constants::CACHE_KEYS['dismissed-welcome-notice'], 'no' ) === 'yes' ) {
			return false;
		}

		$screen = get_current_screen();

		// Only show in dashboard/themes.
		if ( ! in_array( $screen->id, array( 'dashboard', 'themes' ) ) ) {
			return false;
		}

		// AJAX actions.
		if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) {
			return false;
		}

		// Don't show in network admin.
		if ( is_network_admin() ) {
			return false;
		}

		// User can't dismiss. We don't show it.
		if ( ! current_user_can( 'manage_options' ) ) {
			return false;
		}

		// User can't install plugins. We don't show it.
		if ( ! current_user_can( 'install_plugins' ) ) {
			return false;
		}

		// Block editor context.
		if ( $screen->is_block_editor() ) {
			return false;
		}

		// Dismiss after one week from activation.
		$activated_time = get_option( 'lmscourse_fse_install' );

		if ( ! empty( $activated_time ) && time() - intval( $activated_time ) > WEEK_IN_SECONDS ) {
			update_option( Constants::CACHE_KEYS['dismissed-welcome-notice'], 'yes' );

			return false;
		}

		return true;
	}

	/**
	 * Get the Masteriyo LMS plugin status.
	 *
	 * @return string
	 */
	private function get_masteriyo_status(): string {
		$status = 'not-installed';

		if ( is_plugin_active( 'learning-management-system/lms.php' ) ) {
			return 'active';
		}

		if ( file_exists( ABSPATH . 'wp-content/plugins/learning-management-system/lms.php' ) ) {
			return 'installed';
		}

		return $status;
	}

	/**
	 * Run after Masteriyo LMS activation.
	 *
	 * @param string $plugin Plugin name.
	 *
	 * @return void
	 */
	public function after_masteriyo_activation( $plugin ) {
		if ( 'learning-management-system/lms.php' !== $plugin ) {
			return;
		}

		update_option( Constants::CACHE_KEYS['dismissed-welcome-notice'], 'yes' );
		exit;
	}

	/**
	 * Update Masteriyo LMS reference key.
	 *
	 * @return void
	 */
	public function set_masteriyo_ref() {
		if ( empty( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( $_POST['nonce'] ), 'lmscourse-fse-set-masteriyo-ref' ) ) {
			return;
		}

		update_option( self::MASTERIYO_REF, 'lmscourse-fse' );

		wp_send_json_success();
	}

	/**
	 * Register internal pages.
	 *
	 * @return void
	 */
	public function register_internal_page() {
		$screen = get_current_screen();
		
		if ( ( 'dashboard' !== $screen->id && 'themes' !== $screen->id ) ) {
			return;
		}
		
		do_action( 'themeisle_internal_page', LMSCOURSE_FSE_PRODUCT_SLUG, $screen->id );
	}

	/**
	 * Get the data for the SDK "Connect your AI agent" module.
	 *
	 * @return array<string, string|string[]>
	 */
	public function get_ai_connect_metadata() {
		return array(
			'name'         => 'LMS Course FSE',
			'notice_cases' => array(
				__( 'change your site\'s style', 'lmscourse-fse' ),
				__( 'edit your header and footer', 'lmscourse-fse' ),
				__( 'add a course or pricing section to any page', 'lmscourse-fse' ),
			),
			'prompts'      => array(
				__( 'Switch to the LMS Course FSE style variation with the dark palette.', 'lmscourse-fse' ),
				__( 'Add a Sign in link to the right of my header navigation.', 'lmscourse-fse' ),
				__( 'Insert a course pricing pattern from my theme into my Pricing page.', 'lmscourse-fse' ),
			),
		);
	}

	/**
	 * Metadata for the Themeisle SDK Support Hub: the footer links shown in the Help form.
	 *
	 * LMS Course FSE is a free theme with no Pro tier, so is_pro is always false.
	 *
	 * @return array{is_pro: bool, links: array<int, array{icon: string, text: string, url: string}>}
	 */
	public function get_support_hub_metadata() {
		return array(
			'is_pro' => false,
			'links'  => array(
				array(
					'icon' => 'groups',
					'text' => __( 'Community Forum', 'lmscourse-fse' ),
					'url'  => 'https://wordpress.org/support/theme/lmscourse-fse/',
				),
			),
		);
	}

	/**
	 * Hide the Support Hub Help button on the Dashboard and Themes screens.
	 *
	 * The theme fires themeisle_internal_page there for its survey and AI Connect notice, which also
	 * makes the SDK show its Help button. Those are core WordPress screens, not the theme's own, so the
	 * SDK script that draws the button is dropped there. The theme-switch feedback still offers to
	 * contact support. The handle is the one the SDK registers for the Support Hub.
	 *
	 * @return void
	 */
	public function hide_support_hub_launcher() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! in_array( $screen->id, array( 'dashboard', 'themes' ), true ) ) {
			return;
		}
		wp_dequeue_script( 'themeisle-sdk-support-hub' );
		wp_dequeue_style( 'themeisle-sdk-support-hub' );
	}
}
