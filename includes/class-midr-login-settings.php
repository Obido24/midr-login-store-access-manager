<?php
/**
 * Login customization settings for MIDR Login & Store Access Manager.
 *
 * @package MIDR_Login_Store_Access_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles login page settings in wp-admin.
 */
if ( ! class_exists( 'MIDR_LSAM_Login_Settings', false ) ) {
	class MIDR_LSAM_Login_Settings {
	/**
	 * Option name for login settings.
	 */
	const OPTION_NAME = 'midr_lsam_login_settings';

	/**
	 * Register hooks when the class is loaded.
	 */
	public function __construct() {
		$this->init();
	}

	/**
	 * Register settings page hooks.
	 */
	public function init() {
		add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
	}

	/**
	 * Add MIDR Login Manager submenu under Settings.
	 */
	public function add_settings_page() {
		add_options_page(
			esc_html__( 'MIDR Login Manager', 'midr-login-store-access-manager' ),
			esc_html__( 'MIDR Login Manager', 'midr-login-store-access-manager' ),
			'manage_options',
			'midr-login-manager',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Register the option, section, and fields.
	 */
	public function register_settings() {
		register_setting(
			'midr_lsam_login_settings_group',
			self::OPTION_NAME,
			array(
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'type'              => 'array',
			)
		);

		add_settings_section(
			'midr_lsam_login_branding_section',
			esc_html__( 'Login Branding', 'midr-login-store-access-manager' ),
			array( $this, 'render_branding_section' ),
			'midr-login-manager'
		);

		add_settings_section(
			'midr_lsam_login_appearance_section',
			esc_html__( 'Login Appearance', 'midr-login-store-access-manager' ),
			array( $this, 'render_appearance_section' ),
			'midr-login-manager'
		);

		add_settings_section(
			'midr_lsam_product_manager_access_section',
			esc_html__( 'Product Manager Access', 'midr-login-store-access-manager' ),
			array( $this, 'render_product_manager_access_section' ),
			'midr-login-manager'
		);

		add_settings_section(
			'midr_lsam_shop_manager_access_section',
			esc_html__( 'Shop Manager Access', 'midr-login-store-access-manager' ),
			array( $this, 'render_shop_manager_access_section' ),
			'midr-login-manager'
		);

		$fields = $this->get_fields();

		foreach ( $fields as $field_id => $field ) {
			add_settings_field(
				$field_id,
				esc_html( $field['label'] ),
				array( $this, 'render_field' ),
				'midr-login-manager',
				$field['section'],
				array(
					'id'   => $field_id,
					'type' => $field['type'],
					'control' => isset( $field['control'] ) ? $field['control'] : 'input',
				)
			);
		}
	}

	/**
	 * Enqueue admin assets only on the MIDR Login Manager page.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 */
	public function enqueue_admin_assets( $hook_suffix ) {
		if ( 'settings_page_midr-login-manager' !== $hook_suffix ) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );
		wp_add_inline_script( 'jquery-core', $this->get_media_uploader_script() );
		wp_add_inline_script( 'wp-color-picker', $this->get_color_picker_script() );
	}

	/**
	 * Sanitize login settings.
	 *
	 * @param array $input Raw submitted settings.
	 * @return array
	 */
	public function sanitize_settings( $input ) {
		$input     = is_array( $input ) ? $input : array();
		$sanitized = array();

		$url_fields = array(
			'logo_url',
			'background_image_url',
			'logo_link',
		);

		$color_fields = array(
			'background_color',
			'overlay_color',
			'button_color',
			'button_text_color',
			'form_background_color',
		);

		$text_fields = array(
			'heading_text',
			'footer_text',
		);

		$checkbox_fields = array(
			'enable_orders_access',
		);

		foreach ( $url_fields as $field ) {
			$sanitized[ $field ] = esc_url_raw( $this->get_scalar_input_value( $input, $field ) );
		}

		foreach ( $color_fields as $field ) {
			$value               = sanitize_hex_color( $this->get_scalar_input_value( $input, $field ) );
			$sanitized[ $field ] = $value ? $value : '';
		}

		foreach ( $text_fields as $field ) {
			$sanitized[ $field ] = sanitize_text_field( $this->get_scalar_input_value( $input, $field ) );
		}

		foreach ( $checkbox_fields as $field ) {
			$sanitized[ $field ] = isset( $input[ $field ] ) ? 'yes' : 'no';
		}

		if ( class_exists( 'MIDR_LSAM_Roles' ) && method_exists( 'MIDR_LSAM_Roles', 'sync_order_capabilities' ) ) {
			add_action( 'update_option_' . self::OPTION_NAME, array( 'MIDR_LSAM_Roles', 'sync_order_capabilities' ), 10, 0 );
			add_action( 'add_option_' . self::OPTION_NAME, array( 'MIDR_LSAM_Roles', 'sync_order_capabilities' ), 10, 0 );
		}

		return $sanitized;
	}

	/**
	 * Render the settings page.
	 */
	public function render_settings_page() {
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'MIDR Login Manager', 'midr-login-store-access-manager' ); ?></h1>
			<p><?php echo esc_html__( 'Customize the WordPress login experience and review store staff access rules.', 'midr-login-store-access-manager' ); ?></p>
			<form method="post" action="options.php">
				<?php
				settings_fields( 'midr_lsam_login_settings_group' );
				do_settings_sections( 'midr-login-manager' );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}

	/**
	 * Render a settings field.
	 *
	 * @param array $args Field arguments.
	 */
	public function render_field( $args ) {
		$field_id = isset( $args['id'] ) ? sanitize_key( $args['id'] ) : '';
		$type     = isset( $args['type'] ) ? sanitize_key( $args['type'] ) : 'text';
		$control  = isset( $args['control'] ) ? sanitize_key( $args['control'] ) : 'input';
		$options  = $this->get_settings();
		$value    = isset( $options[ $field_id ] ) ? $options[ $field_id ] : '';
		$name     = self::OPTION_NAME . '[' . $field_id . ']';

		if ( 'image' === $control ) {
			$this->render_image_field( $field_id, $name, $value );
			return;
		}

		if ( 'color' === $control ) {
			$this->render_color_field( $field_id, $name, $value );
			return;
		}

		if ( 'checkbox' === $control ) {
			$this->render_checkbox_field( $field_id, $name, $value );
			return;
		}

		printf(
			'<input type="%1$s" id="%2$s" name="%3$s" value="%4$s" class="regular-text" />',
			esc_attr( $type ),
			esc_attr( $field_id ),
			esc_attr( $name ),
			esc_attr( $value )
		);
	}

	/**
	 * Render an image URL field with media upload button and preview.
	 *
	 * @param string $field_id Field ID.
	 * @param string $name Field name.
	 * @param string $value Field value.
	 */
	private function render_image_field( $field_id, $name, $value ) {
		printf(
			'<input type="url" id="%1$s" name="%2$s" value="%3$s" class="regular-text midr-lsam-image-url" />',
			esc_attr( $field_id ),
			esc_attr( $name ),
			esc_attr( $value )
		);

		printf(
			' <button type="button" class="button midr-lsam-upload-image" data-target="%1$s">%2$s</button>',
			esc_attr( $field_id ),
			esc_html__( 'Upload Image', 'midr-login-store-access-manager' )
		);

		if ( ! empty( $value ) ) {
			printf(
				'<p><img src="%1$s" alt="%2$s" style="max-width: 180px; height: auto; margin-top: 10px; border: 1px solid #ccd0d4; background: #fff; padding: 4px;" /></p>',
				esc_url( $value ),
				esc_attr__( 'Saved image preview', 'midr-login-store-access-manager' )
			);
		}
	}

	/**
	 * Render a color picker field.
	 *
	 * @param string $field_id Field ID.
	 * @param string $name Field name.
	 * @param string $value Field value.
	 */
	private function render_color_field( $field_id, $name, $value ) {
		printf(
			'<input type="text" id="%1$s" name="%2$s" value="%3$s" class="midr-lsam-color-field" data-default-color="%3$s" />',
			esc_attr( $field_id ),
			esc_attr( $name ),
			esc_attr( $value )
		);
	}

	/**
	 * Render a checkbox field.
	 *
	 * @param string $field_id Field ID.
	 * @param string $name Field name.
	 * @param string $value Field value.
	 */
	private function render_checkbox_field( $field_id, $name, $value ) {
		printf(
			'<label><input type="checkbox" id="%1$s" name="%2$s" value="yes" %3$s /> %4$s</label>',
			esc_attr( $field_id ),
			esc_attr( $name ),
			checked( 'yes', $value, false ),
			esc_html__( 'Enable Orders Access for Product Manager', 'midr-login-store-access-manager' )
		);
	}

	/**
	 * Render the Login Branding section description.
	 */
	public function render_branding_section() {
		echo '<p>' . esc_html__( 'Set the logo, heading, footer, and destination link used on the login page.', 'midr-login-store-access-manager' ) . '</p>';
	}

	/**
	 * Render the Login Appearance section description.
	 */
	public function render_appearance_section() {
		echo '<p>' . esc_html__( 'Control the main login page colors and background image.', 'midr-login-store-access-manager' ) . '</p>';
	}

	/**
	 * Render the Product Manager Access information section.
	 */
	public function render_product_manager_access_section() {
		?>
		<p><?php echo esc_html__( 'Product Managers can access:', 'midr-login-store-access-manager' ); ?></p>
		<ul class="ul-disc">
			<li><?php echo esc_html__( 'Dashboard', 'midr-login-store-access-manager' ); ?></li>
			<li><?php echo esc_html__( 'Products', 'midr-login-store-access-manager' ); ?></li>
			<li><?php echo esc_html__( 'Media', 'midr-login-store-access-manager' ); ?></li>
			<li><?php echo esc_html__( 'Orders, only when Orders Access is enabled', 'midr-login-store-access-manager' ); ?></li>
			<li><?php echo esc_html__( 'Profile', 'midr-login-store-access-manager' ); ?></li>
		</ul>

		<p><?php echo esc_html__( 'Product Managers cannot access:', 'midr-login-store-access-manager' ); ?></p>
		<ul class="ul-disc">
			<li><?php echo esc_html__( 'Plugins', 'midr-login-store-access-manager' ); ?></li>
			<li><?php echo esc_html__( 'Appearance', 'midr-login-store-access-manager' ); ?></li>
			<li><?php echo esc_html__( 'Settings', 'midr-login-store-access-manager' ); ?></li>
			<li><?php echo esc_html__( 'Users', 'midr-login-store-access-manager' ); ?></li>
			<li><?php echo esc_html__( 'Payments', 'midr-login-store-access-manager' ); ?></li>
			<li><?php echo esc_html__( 'Analytics', 'midr-login-store-access-manager' ); ?></li>
			<li><?php echo esc_html__( 'Marketing', 'midr-login-store-access-manager' ); ?></li>
			<li><?php echo esc_html__( 'Elementor', 'midr-login-store-access-manager' ); ?></li>
			<li><?php echo esc_html__( 'Blocksy', 'midr-login-store-access-manager' ); ?></li>
			<li><?php echo esc_html__( 'Jetpack', 'midr-login-store-access-manager' ); ?></li>
			<li><?php echo esc_html__( 'WPForms', 'midr-login-store-access-manager' ); ?></li>
		</ul>
		<?php
	}

	/**
	 * Render the Shop Manager Access information section.
	 */
	public function render_shop_manager_access_section() {
		?>
		<p><?php echo esc_html__( 'Shop Managers can access:', 'midr-login-store-access-manager' ); ?></p>
		<ul class="ul-disc">
			<li><?php echo esc_html__( 'Dashboard', 'midr-login-store-access-manager' ); ?></li>
			<li><?php echo esc_html__( 'WooCommerce Orders', 'midr-login-store-access-manager' ); ?></li>
			<li><?php echo esc_html__( 'Products', 'midr-login-store-access-manager' ); ?></li>
			<li><?php echo esc_html__( 'Media', 'midr-login-store-access-manager' ); ?></li>
			<li><?php echo esc_html__( 'Customers', 'midr-login-store-access-manager' ); ?></li>
			<li><?php echo esc_html__( 'Coupons', 'midr-login-store-access-manager' ); ?></li>
			<li><?php echo esc_html__( 'Analytics', 'midr-login-store-access-manager' ); ?></li>
			<li><?php echo esc_html__( 'Marketing', 'midr-login-store-access-manager' ); ?></li>
			<li><?php echo esc_html__( 'Payments overview, where safely available', 'midr-login-store-access-manager' ); ?></li>
			<li><?php echo esc_html__( 'Profile', 'midr-login-store-access-manager' ); ?></li>
		</ul>

		<p><?php echo esc_html__( 'Shop Managers cannot access:', 'midr-login-store-access-manager' ); ?></p>
		<ul class="ul-disc">
			<li><?php echo esc_html__( 'Plugins', 'midr-login-store-access-manager' ); ?></li>
			<li><?php echo esc_html__( 'Appearance and theme settings', 'midr-login-store-access-manager' ); ?></li>
			<li><?php echo esc_html__( 'WordPress Settings', 'midr-login-store-access-manager' ); ?></li>
			<li><?php echo esc_html__( 'Users', 'midr-login-store-access-manager' ); ?></li>
			<li><?php echo esc_html__( 'Tools', 'midr-login-store-access-manager' ); ?></li>
			<li><?php echo esc_html__( 'All-in-One WP Migration', 'midr-login-store-access-manager' ); ?></li>
			<li><?php echo esc_html__( 'WooCommerce Settings, Status, Extensions, and payment configuration', 'midr-login-store-access-manager' ); ?></li>
			<li><?php echo esc_html__( 'Elementor site builder controls', 'midr-login-store-access-manager' ); ?></li>
			<li><?php echo esc_html__( 'Blocksy settings', 'midr-login-store-access-manager' ); ?></li>
			<li><?php echo esc_html__( 'Jetpack settings', 'midr-login-store-access-manager' ); ?></li>
			<li><?php echo esc_html__( 'WPForms settings', 'midr-login-store-access-manager' ); ?></li>
		</ul>
		<?php
	}

	/**
	 * Get saved settings merged with defaults.
	 *
	 * @return array<string, string>
	 */
	private function get_settings() {
		$options = get_option( self::OPTION_NAME, array() );
		$options = is_array( $options ) ? $options : array();

		return wp_parse_args( $options, $this->get_default_settings() );
	}

	/**
	 * Get default login settings.
	 *
	 * @return array<string, string>
	 */
	private function get_default_settings() {
		return array(
			'logo_url'              => '',
			'background_image_url'  => '',
			'background_color'      => '#f7f1e8',
			'overlay_color'         => '',
			'button_color'          => '#7a1f4f',
			'button_text_color'     => '#ffffff',
			'form_background_color' => '#ffffff',
			'heading_text'          => __( 'Welcome Back', 'midr-login-store-access-manager' ),
			'footer_text'           => __( 'Website developed & secured by MIDR Technologies Limited', 'midr-login-store-access-manager' ),
			'logo_link'             => home_url( '/' ),
			'enable_orders_access'  => 'no',
		);
	}

	/**
	 * Get settings field definitions.
	 *
	 * @return array<string, array<string, string>>
	 */
	private function get_fields() {
		return array(
			'logo_url'              => array(
				'label' => __( 'Logo URL', 'midr-login-store-access-manager' ),
				'type'  => 'url',
				'section' => 'midr_lsam_login_branding_section',
				'control' => 'image',
			),
			'background_image_url'  => array(
				'label' => __( 'Background Image URL', 'midr-login-store-access-manager' ),
				'type'  => 'url',
				'section' => 'midr_lsam_login_appearance_section',
				'control' => 'image',
			),
			'background_color'      => array(
				'label' => __( 'Background Color', 'midr-login-store-access-manager' ),
				'type'  => 'text',
				'section' => 'midr_lsam_login_appearance_section',
				'control' => 'color',
			),
			'overlay_color'         => array(
				'label' => __( 'Overlay Color', 'midr-login-store-access-manager' ),
				'type'  => 'text',
				'section' => 'midr_lsam_login_appearance_section',
				'control' => 'color',
			),
			'button_color'          => array(
				'label' => __( 'Button Color', 'midr-login-store-access-manager' ),
				'type'  => 'text',
				'section' => 'midr_lsam_login_appearance_section',
				'control' => 'color',
			),
			'button_text_color'     => array(
				'label' => __( 'Button Text Color', 'midr-login-store-access-manager' ),
				'type'  => 'text',
				'section' => 'midr_lsam_login_appearance_section',
				'control' => 'color',
			),
			'form_background_color' => array(
				'label' => __( 'Form Background Color', 'midr-login-store-access-manager' ),
				'type'  => 'text',
				'section' => 'midr_lsam_login_appearance_section',
				'control' => 'color',
			),
			'heading_text'          => array(
				'label' => __( 'Heading Text', 'midr-login-store-access-manager' ),
				'type'  => 'text',
				'section' => 'midr_lsam_login_branding_section',
			),
			'footer_text'           => array(
				'label' => __( 'Footer Text', 'midr-login-store-access-manager' ),
				'type'  => 'text',
				'section' => 'midr_lsam_login_branding_section',
			),
			'logo_link'             => array(
				'label' => __( 'Logo Link', 'midr-login-store-access-manager' ),
				'type'  => 'url',
				'section' => 'midr_lsam_login_branding_section',
			),
			'enable_orders_access'  => array(
				'label'   => __( 'Orders Access', 'midr-login-store-access-manager' ),
				'type'    => 'checkbox',
				'section' => 'midr_lsam_product_manager_access_section',
				'control' => 'checkbox',
			),
		);
	}

	/**
	 * Safely read a scalar submitted setting value.
	 *
	 * @param array  $input Submitted settings.
	 * @param string $field Field key.
	 * @return string
	 */
	private function get_scalar_input_value( $input, $field ) {
		if ( ! isset( $input[ $field ] ) || is_array( $input[ $field ] ) || is_object( $input[ $field ] ) ) {
			return '';
		}

		return (string) wp_unslash( $input[ $field ] );
	}

	/**
	 * Get inline media uploader script.
	 *
	 * @return string
	 */
	private function get_media_uploader_script() {
		return "
			jQuery(function($) {
				$('.midr-lsam-upload-image').on('click', function(e) {
					e.preventDefault();

					var button = $(this);
					var target = $('#' + button.data('target'));
					var frame = wp.media({
						title: '" . esc_js( __( 'Select Image', 'midr-login-store-access-manager' ) ) . "',
						button: {
							text: '" . esc_js( __( 'Use this image', 'midr-login-store-access-manager' ) ) . "'
						},
						multiple: false
					});

					frame.on('select', function() {
						var attachment = frame.state().get('selection').first().toJSON();

						if (attachment && attachment.url) {
							target.val(attachment.url);
						}
					});

					frame.open();
				});
			});
		";
	}

	/**
	 * Get inline color picker script.
	 *
	 * @return string
	 */
	private function get_color_picker_script() {
		return "
			jQuery(function($) {
				$('.midr-lsam-color-field').wpColorPicker();
			});
		";
	}
	}
}
