<?php
/**
 * Login page customization for MIDR Login & Store Access Manager.
 *
 * @package MIDR_Login_Store_Access_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles WordPress login page branding.
 */
if ( ! class_exists( 'MIDR_LSAM_Login_Customizer', false ) ) {
	class MIDR_LSAM_Login_Customizer {
	/**
	 * Register hooks when the class is loaded.
	 */
	public function __construct() {
		$this->init();
	}

	/**
	 * Register login customization hooks.
	 */
	public function init() {
		add_action( 'login_enqueue_scripts', array( $this, 'enqueue_login_styles' ) );
		add_filter( 'login_headerurl', array( $this, 'get_login_logo_url' ) );
		add_filter( 'login_headertext', array( $this, 'get_login_logo_text' ) );
		add_filter( 'login_message', array( $this, 'render_login_intro' ) );
		add_action( 'login_footer', array( $this, 'render_login_footer' ) );
	}

	/**
	 * Load Version 1 login page styles.
	 */
	public function enqueue_login_styles() {
		wp_enqueue_style(
			'midr-lsam-login',
			MIDR_LSAM_URL . 'assets/css/login.css',
			array(),
			MIDR_LSAM_VERSION
		);

		wp_add_inline_style( 'midr-lsam-login', $this->get_dynamic_styles() );
	}

	/**
	 * Set the login logo link.
	 *
	 * @return string
	 */
	public function get_login_logo_url() {
		$settings  = $this->get_settings();
		$logo_link = ! empty( $settings['logo_link'] ) ? esc_url_raw( $settings['logo_link'] ) : home_url( '/' );

		return esc_url( $logo_link );
	}

	/**
	 * Set the login logo title text.
	 *
	 * @return string
	 */
	public function get_login_logo_text() {
		$settings     = $this->get_settings();
		$heading_text = ! empty( $settings['heading_text'] ) ? sanitize_text_field( $settings['heading_text'] ) : get_bloginfo( 'name' );

		return esc_attr( $heading_text );
	}

	/**
	 * Render the welcome heading above the login form.
	 *
	 * @param string $message Existing login message.
	 * @return string
	 */
	public function render_login_intro( $message ) {
		$settings     = $this->get_settings();
		$heading_text = ! empty( $settings['heading_text'] ) ? $settings['heading_text'] : __( 'Welcome Back', 'midr-login-store-access-manager' );
		$intro  = '<div class="midr-lsam-login-intro">';
		$intro .= '<p class="midr-lsam-login-kicker">' . esc_html__( 'STORE MANAGEMENT', 'midr-login-store-access-manager' ) . '</p>';
		$intro .= '<h2>' . esc_html( $heading_text ) . '</h2>';
		$intro .= '<p class="midr-lsam-login-subtitle">' . esc_html__( 'Sign in to continue managing your store.', 'midr-login-store-access-manager' ) . '</p>';
		$intro .= '</div>';

		return $intro . $message;
	}

	/**
	 * Render a simple MIDR footer note on the login page.
	 */
	public function render_login_footer() {
		$settings    = $this->get_settings();
		$footer_text = ! empty( $settings['footer_text'] ) ? sanitize_text_field( $settings['footer_text'] ) : __( 'Website developed & secured by MIDR Technologies Limited', 'midr-login-store-access-manager' );

		echo '<p class="midr-lsam-login-footer">' . esc_html( $footer_text ) . '</p>';
	}

	/**
	 * Get sanitized login settings.
	 *
	 * @return array<string, string>
	 */
	private function get_settings() {
		$settings = get_option( 'midr_lsam_login_settings', array() );
		$settings = is_array( $settings ) ? $settings : array();

		return array(
			'logo_url'              => esc_url_raw( $this->get_scalar_setting( $settings, 'logo_url' ) ),
			'background_image_url'  => esc_url_raw( $this->get_scalar_setting( $settings, 'background_image_url' ) ),
			'background_color'      => sanitize_hex_color( $this->get_scalar_setting( $settings, 'background_color' ) ),
			'overlay_color'         => sanitize_hex_color( $this->get_scalar_setting( $settings, 'overlay_color' ) ),
			'button_color'          => sanitize_hex_color( $this->get_scalar_setting( $settings, 'button_color' ) ),
			'button_text_color'     => sanitize_hex_color( $this->get_scalar_setting( $settings, 'button_text_color' ) ),
			'form_background_color' => sanitize_hex_color( $this->get_scalar_setting( $settings, 'form_background_color' ) ),
			'heading_text'          => sanitize_text_field( $this->get_scalar_setting( $settings, 'heading_text' ) ),
			'footer_text'           => sanitize_text_field( $this->get_scalar_setting( $settings, 'footer_text' ) ),
			'logo_link'             => esc_url_raw( $this->get_scalar_setting( $settings, 'logo_link' ) ),
		);
	}

	/**
	 * Build dynamic login page styles from saved settings.
	 *
	 * @return string
	 */
	private function get_dynamic_styles() {
		$settings = $this->get_settings();
		$styles   = array();

		$body_styles = array();

		if ( ! empty( $settings['background_color'] ) ) {
			$body_styles[] = 'background-color: ' . esc_attr( $settings['background_color'] );
		}

		if ( ! empty( $settings['background_image_url'] ) ) {
			$body_styles[] = 'background-image: url(' . $this->get_css_string( $settings['background_image_url'] ) . ')';
			$body_styles[] = 'background-size: cover';
			$body_styles[] = 'background-position: center';
			$body_styles[] = 'background-repeat: no-repeat';
		}

		if ( ! empty( $body_styles ) ) {
			$styles[] = 'body.login {' . implode( ';', $body_styles ) . ';}';
		}

		if ( ! empty( $settings['overlay_color'] ) ) {
			$styles[] = 'body.login::before {content: ""; position: fixed; inset: 0; background: ' . esc_attr( $settings['overlay_color'] ) . '; opacity: 0.55; pointer-events: none;}';
			$styles[] = 'body.login #login {position: relative; z-index: 1;}';
		}

		if ( ! empty( $settings['logo_url'] ) ) {
			$styles[] = '.login h1 a {background-image: url(' . $this->get_css_string( $settings['logo_url'] ) . '); background-size: contain; background-position: center; width: 100%;}';
		}

		if ( ! empty( $settings['form_background_color'] ) ) {
			$styles[] = '.login form {background: ' . esc_attr( $settings['form_background_color'] ) . ';}';
		}

		if ( ! empty( $settings['button_color'] ) || ! empty( $settings['button_text_color'] ) ) {
			$button_styles = array();

			if ( ! empty( $settings['button_color'] ) ) {
				$button_styles[] = 'background: ' . esc_attr( $settings['button_color'] );
				$button_styles[] = 'border-color: ' . esc_attr( $settings['button_color'] );
			}

			if ( ! empty( $settings['button_text_color'] ) ) {
				$button_styles[] = 'color: ' . esc_attr( $settings['button_text_color'] );
			}

			$styles[] = '.wp-core-ui .button-primary {' . implode( ';', $button_styles ) . ';}';
		}

		$styles[] = '.midr-lsam-login-footer {position: relative; z-index: 1; margin: 24px auto 0; text-align: center; color: #50575e;}';

		return implode( "\n", $styles );
	}

	/**
	 * Encode a value for use as a quoted CSS string.
	 *
	 * @param string $value CSS string value.
	 * @return string
	 */
	private function get_css_string( $value ) {
		$encoded = wp_json_encode( (string) $value );

		return is_string( $encoded ) ? $encoded : '""';
	}

	/**
	 * Safely read a scalar saved setting value.
	 *
	 * @param array  $settings Saved settings.
	 * @param string $field Field key.
	 * @return string
	 */
	private function get_scalar_setting( $settings, $field ) {
		if ( ! isset( $settings[ $field ] ) || is_array( $settings[ $field ] ) || is_object( $settings[ $field ] ) ) {
			return '';
		}

		return (string) $settings[ $field ];
	}
	}
}
