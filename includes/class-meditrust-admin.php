<?php
/**
 * Admin interface for Meditrust plugin.
 *
 * @package Meditrust
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Meditrust_Admin.
 */
class Meditrust_Admin {

	/**
	 * Hook into WordPress.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_init', array( $this, 'add_privacy_policy_content' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'wp_ajax_meditrust_save_token', array( $this, 'save_token' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( MEDITRUST_PLUGIN_FILE ), array( $this, 'action_links' ) );
	}

	/**
	 * Register admin menu.
	 *
	 * @return void
	 */
	public function add_menu() {
		add_menu_page(
			esc_html__( 'Meditrust', 'meditrust-reviews' ),
			esc_html__( 'Meditrust', 'meditrust-reviews' ),
			'manage_options',
			'meditrust',
			array( $this, 'render_page' ),
			MEDITRUST_PLUGIN_URL . 'assets/star.svg'
		);
	}

	/**
	 * Add a "Settings" link on the Plugins screen.
	 *
	 * @param array $links Existing links.
	 *
	 * @return array
	 */
	public function action_links( $links ) {
		$url = admin_url( 'admin.php?page=meditrust' );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'meditrust-reviews' ) . '</a>' );
		return $links;
	}

	/**
	 * Register settings.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			'meditrust_options',
			'meditrust_order_status',
			array(
				'type'              => 'string',
				'sanitize_callback' => array( $this, 'sanitize_order_status' ),
				'default'           => '',
			)
		);
	}

	/**
	 * Keep only a real WooCommerce order status.
	 *
	 * @param mixed $value Submitted value.
	 *
	 * @return string
	 */
	public function sanitize_order_status( $value ) {
		$value    = sanitize_key( (string) $value );
		$statuses = function_exists( 'wc_get_order_statuses' ) ? wc_get_order_statuses() : array();
		return isset( $statuses[ $value ] ) ? $value : '';
	}

	/**
	 * Suggest a paragraph for the site privacy policy.
	 *
	 * @return void
	 */
	public function add_privacy_policy_content() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$content = '<p>' . esc_html__( 'When an order reaches the status chosen in the Meditrust settings, this site sends the customer’s name, email address, phone number, city, postcode, country, language and order date to Meditrust (meditrust.io) so that Meditrust can send them a satisfaction survey and invite them to leave a review.', 'meditrust-reviews' ) . '</p>'
			. '<p>' . sprintf(
				/* translators: %s: link to the Meditrust privacy policy. */
				esc_html__( 'Meditrust privacy policy: %s', 'meditrust-reviews' ),
				'<a href="https://meditrust.io/privacy-policy/">https://meditrust.io/privacy-policy/</a>'
			) . '</p>';
		wp_add_privacy_policy_content( 'Meditrust Reviews', wp_kses_post( $content ) );
	}

	/**
	 * Enqueue admin assets on the Meditrust page only.
	 *
	 * @param string $hook Current admin page hook.
	 *
	 * @return void
	 */
	public function enqueue_assets( $hook ) {
		if ( 'toplevel_page_meditrust' !== $hook ) {
			return;
		}

		wp_enqueue_style( 'meditrust-onboarding', MEDITRUST_PLUGIN_URL . 'assets/onboarding.css', array(), MEDITRUST_VERSION );
		wp_enqueue_script( 'meditrust-onboarding', MEDITRUST_PLUGIN_URL . 'assets/onboarding.js', array( 'jquery' ), MEDITRUST_VERSION, true );
		wp_localize_script(
			'meditrust-onboarding',
			'meditrustAjax',
			array(
				'ajax_url'   => admin_url( 'admin-ajax.php' ),
				'nonce'      => wp_create_nonce( 'meditrust_nonce' ),
				'widget_url' => MEDITRUST_API_BASE . 'reviews_widget.js',
				'success'    => __( 'Key saved successfully', 'meditrust-reviews' ),
				'error'      => __( 'Invalid key…', 'meditrust-reviews' ),
				'connected'  => __( 'Meditrust account connected!', 'meditrust-reviews' ),
				'saved'      => __( 'Settings saved', 'meditrust-reviews' ),
				'wait'       => __( 'Please wait…', 'meditrust-reviews' ),
				'copied'     => __( 'Code copied!', 'meditrust-reviews' ),
			)
		);
	}

	/**
	 * Check the private key with Meditrust and save it (AJAX).
	 *
	 * @return void
	 */
	public function save_token() {
		check_ajax_referer( 'meditrust_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'You are not allowed to do this.', 'meditrust-reviews' ) ), 403 );
		}

		$token = isset( $_POST['token'] ) ? sanitize_text_field( wp_unslash( $_POST['token'] ) ) : '';
		if ( '' === $token ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Invalid key…', 'meditrust-reviews' ) ) );
		}

		$response = wp_safe_remote_post(
			MEDITRUST_API_BASE . 'api/check_token.php',
			array(
				'body'    => array( 'meditrust_token' => $token ),
				'timeout' => 15,
			)
		);

		if ( is_wp_error( $response ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Server error', 'meditrust-reviews' ) ) );
		}

		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $data ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Server error', 'meditrust-reviews' ) ) );
		}

		$message = isset( $data['resp'] ) ? wp_kses_post( html_entity_decode( (string) $data['resp'], ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) : '';

		if ( isset( $data['enable'] ) && 1 === (int) $data['enable'] ) {
			update_option( 'meditrust_private_key', Meditrust_Helper::encrypt_token( $token ) );
			update_option( 'meditrust_last_check', current_time( 'mysql' ), false );
			$user_id = isset( $data['id_utilisateur'] ) ? absint( $data['id_utilisateur'] ) : 0;
			if ( $user_id ) {
				update_option( 'meditrust_user_id', $user_id );
			}
			wp_send_json_success( array( 'message' => $message ) );
		}

		wp_send_json_error( array( 'message' => '' !== $message ? $message : esc_html__( 'Invalid key…', 'meditrust-reviews' ) ) );
	}

	/**
	 * Print the private key form.
	 *
	 * @param bool $hidden Hide the form until "Change key" is clicked.
	 *
	 * @return void
	 */
	private function render_key_form( $hidden ) {
		echo '<div id="meditrust-form-container"' . ( $hidden ? ' hidden' : '' ) . '>';
		echo '<form id="meditrust-token-form">';
		echo '<label class="screen-reader-text" for="meditrust_private_key">' . esc_html__( 'Meditrust Private Key', 'meditrust-reviews' ) . '</label>';
		echo '<input type="text" id="meditrust_private_key" name="meditrust_private_key" autocomplete="off" placeholder="' . esc_attr__( 'Meditrust Private Key', 'meditrust-reviews' ) . '" />';
		echo '<button type="submit" class="meditrust-btn">' . esc_html__( 'Save', 'meditrust-reviews' ) . '</button>';
		echo '</form>';
		echo '</div>';
	}

	/**
	 * Render the settings page.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$token     = get_option( 'meditrust_private_key', '' );
		$decrypted = Meditrust_Helper::private_key();
		$status    = (string) get_option( 'meditrust_order_status', '' );
		$user_id   = absint( get_option( 'meditrust_user_id', 0 ) );
		$statuses  = function_exists( 'wc_get_order_statuses' ) ? wc_get_order_statuses() : array();
		$active    = isset( $_GET['tab'] ) && 'reviews' === $_GET['tab'] ? 'reviews' : 'settings'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only selects which tab is displayed.
		$page_url  = admin_url( 'admin.php?page=meditrust' );

		echo '<div class="wrap meditrust-admin">';
		echo '<img src="' . esc_url( MEDITRUST_PLUGIN_URL . 'assets/star.svg' ) . '" class="meditrust-logo" alt="" />';
		echo '<h1>' . esc_html__( 'Connect your site to Meditrust', 'meditrust-reviews' ) . '</h1>';
		echo '<p class="meditrust-intro">' . esc_html__( 'To activate all Meditrust features (review collection, automation…), connect your site with your private key.', 'meditrust-reviews' ) . '</p>';

		echo '<nav class="nav-tab-wrapper">';
		echo '<a href="' . esc_url( add_query_arg( 'tab', 'settings', $page_url ) ) . '" class="nav-tab' . ( 'settings' === $active ? ' nav-tab-active' : '' ) . '">' . esc_html__( 'Settings', 'meditrust-reviews' ) . '</a>';
		echo '<a href="' . esc_url( add_query_arg( 'tab', 'reviews', $page_url ) ) . '" class="nav-tab' . ( 'reviews' === $active ? ' nav-tab-active' : '' ) . '">' . esc_html__( 'How to display your Google review on your website', 'meditrust-reviews' ) . '</a>';
		echo '</nav>';

		if ( 'reviews' === $active ) {
			if ( '' === $decrypted ) {
				echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Connect your Meditrust account first in the Settings tab.', 'meditrust-reviews' ) . '</p></div>';
			}
			$locale_is_en = 0 === strpos( get_user_locale(), 'en_' );
			echo '<div id="meditrust-reviews-widget-builder" data-token="' . esc_attr( $decrypted ) . '">';
			echo '<form id="meditrust-reviews-form" class="meditrust-columns">';
			echo '<div class="meditrust-column">';
			echo '<label for="meditrust_reviews_lang">' . esc_html__( 'Language', 'meditrust-reviews' ) . '</label>';
			echo '<select id="meditrust_reviews_lang">';
			echo '<option value="">' . esc_html__( 'Original language', 'meditrust-reviews' ) . '</option>';
			echo '<option value="en"' . selected( $locale_is_en, true, false ) . '>' . esc_html__( 'English', 'meditrust-reviews' ) . '</option>';
			echo '</select>';
			echo '<label for="meditrust_reviews_nb">' . esc_html__( 'Number of reviews', 'meditrust-reviews' ) . '</label>';
			echo '<input type="number" id="meditrust_reviews_nb" value="4" min="1" max="50" />';
			echo '</div>';
			echo '<div class="meditrust-column">';
			echo '<h3>' . esc_html__( 'Code to copy', 'meditrust-reviews' ) . '</h3>';
			echo '<div id="meditrust-reviews-code-wrapper">';
			echo '<div id="meditrust-reviews-code" class="meditrust-code-block"></div>';
			echo '<button type="button" id="meditrust-copy-code" class="meditrust-btn secondary">' . esc_html__( 'Copy code', 'meditrust-reviews' ) . '</button>';
			echo '</div>';
			echo '<h3>' . esc_html__( 'Preview', 'meditrust-reviews' ) . '</h3>';
			echo '<div id="meditrust-reviews-preview"></div>';
			echo '</div>';
			echo '</form>';
			echo '</div>';
		} else {
			echo '<div id="meditrust-status">';
			if ( ! empty( $token ) ) {
				echo esc_html( '✅ ' . __( 'Meditrust account connected!', 'meditrust-reviews' ) );
				echo ' <button type="button" id="meditrust-change-key" class="meditrust-btn secondary">' . esc_html__( 'Change key', 'meditrust-reviews' ) . '</button>';
			} else {
				echo esc_html( '🔒 ' . __( 'No active connection. Please enter your Meditrust private key.', 'meditrust-reviews' ) );
			}
			echo '</div>';

			echo '<div class="meditrust-columns">';

			if ( empty( $token ) ) {
				echo '<div class="meditrust-column">';
				$this->render_key_form( false );
				echo '</div>';

				echo '<div class="meditrust-column meditrust-help">';
				echo '<p>' . esc_html__( 'Don’t have an account yet?', 'meditrust-reviews' ) . '</p>';
				echo '<p><a href="https://meditrust.io/app/" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Create a Meditrust account (FR)', 'meditrust-reviews' ) . '</a></p>';
				echo '<p><a href="https://meditrust.io/app/?lang=en" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Sign up in English', 'meditrust-reviews' ) . '</a></p>';
				echo '<h3>' . esc_html__( 'How to retrieve your key?', 'meditrust-reviews' ) . '</h3>';
				echo '<ol>';
				echo '<li>' . esc_html__( 'Log in to your account here.', 'meditrust-reviews' ) . '</li>';
				echo '<li>' . esc_html__( 'Go to "Account Settings".', 'meditrust-reviews' ) . '</li>';
				echo '<li>' . esc_html__( 'Copy your private key.', 'meditrust-reviews' ) . '</li>';
				echo '</ol>';
				echo '</div>';
			} else {
				echo '<div class="meditrust-column">';
				$this->render_key_form( true );

				echo '<h2>' . esc_html__( 'Survey dispatch settings', 'meditrust-reviews' ) . '</h2>';
				if ( empty( $statuses ) ) {
					echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'WooCommerce is not installed. This plugin will only display your Google reviews and cannot collect them automatically.', 'meditrust-reviews' ) . '</p></div>';
				} else {
					echo '<p>' . esc_html__( 'Select the WooCommerce order status that will automatically send your satisfaction survey to customers.', 'meditrust-reviews' ) . '</p>';
					if ( '' !== $status && isset( $statuses[ $status ] ) ) {
						/* translators: %s: WooCommerce order status label. */
						echo '<p id="meditrust-current-status">' . esc_html( sprintf( __( 'Survey sent when status: %s', 'meditrust-reviews' ), '🟢 ' . $statuses[ $status ] ) ) . '</p>';
					}
					echo '<form method="post" action="options.php">';
					settings_fields( 'meditrust_options' );
					echo '<label for="meditrust_order_status">' . esc_html__( 'When the order is set to:', 'meditrust-reviews' ) . '</label>';
					echo '<select id="meditrust_order_status" name="meditrust_order_status">';
					echo '<option value="">' . esc_html__( 'Never (surveys off)', 'meditrust-reviews' ) . '</option>';
					foreach ( $statuses as $key => $name ) {
						echo '<option value="' . esc_attr( $key ) . '"' . selected( $status, $key, false ) . '>' . esc_html( $name ) . '</option>';
					}
					echo '</select>';
					echo '<button type="submit" class="meditrust-btn">' . esc_html__( 'Save Changes', 'meditrust-reviews' ) . '</button>';
					echo '</form>';
				}
				echo '</div>';

				$preview_url = add_query_arg(
					array(
						'id'  => $user_id,
						'tok' => rawurlencode( $decrypted ),
					),
					MEDITRUST_API_BASE . 'review.php'
				);
				echo '<div class="meditrust-column">';
				echo '<h2>' . esc_html__( 'Preview your survey', 'meditrust-reviews' ) . '</h2>';
				echo '<div class="meditrust-preview-container">';
				echo '<iframe id="meditrust-preview" title="' . esc_attr__( 'Preview your survey', 'meditrust-reviews' ) . '" src="' . esc_url( $preview_url ) . '" class="meditrust-preview-frame" loading="lazy"></iframe>';
				echo '</div>';
				echo '<p>' . esc_html__( 'You can customize the look and questions of your survey from your Meditrust space.', 'meditrust-reviews' ) . '</p>';
				echo '<p><a class="meditrust-external-link" href="https://meditrust.io/app/sign-in.html" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Customize my survey on Meditrust', 'meditrust-reviews' ) . '</a> <span class="dashicons dashicons-external" aria-hidden="true"></span></p>';
				echo '</div>';
			}

			echo '</div>';
		}

		echo '<div id="meditrust-api-response"></div>';
		echo '</div>';
	}
}
