<?php
/**
 * Plugin Name: MIDR Login & Store Access Manager
 * Description: Customizes the WordPress login page and restricts store access for Product Managers and Shop Managers.
 * Version: 1.3.0
 * Author: MIDR Technologies Limited
 * Text Domain: midr-login-store-access-manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'MIDR_LSAM_VERSION' ) ) {
	define( 'MIDR_LSAM_VERSION', '1.3.0' );
}

if ( ! defined( 'MIDR_LSAM_FILE' ) ) {
	define( 'MIDR_LSAM_FILE', __FILE__ );
}

if ( ! defined( 'MIDR_LSAM_PATH' ) ) {
	define( 'MIDR_LSAM_PATH', plugin_dir_path( __FILE__ ) );
}

if ( ! defined( 'MIDR_LSAM_URL' ) ) {
	define( 'MIDR_LSAM_URL', plugin_dir_url( __FILE__ ) );
}

if ( ! function_exists( 'midr_lsam_activate' ) ) {
	/**
	 * Mark custom roles to be created after activation.
	 */
	function midr_lsam_activate() {
		update_option( 'midr_lsam_needs_role_setup', 'yes' );
	}
}
register_activation_hook( __FILE__, 'midr_lsam_activate' );

add_action( 'before_woocommerce_init', function() {
	if ( class_exists( '\\Automattic\\WooCommerce\\Utilities\\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
	}
} );

if ( ! function_exists( 'midr_lsam_init' ) ) {
	/**
	 * Initialize plugin features.
	 */
	function midr_lsam_init() {
		require_once MIDR_LSAM_PATH . 'includes/class-midr-roles.php';
		require_once MIDR_LSAM_PATH . 'includes/class-midr-admin-access.php';
		require_once MIDR_LSAM_PATH . 'includes/class-midr-login-customizer.php';
		require_once MIDR_LSAM_PATH . 'includes/class-midr-login-settings.php';
		require_once MIDR_LSAM_PATH . 'includes/class-midr-client-store-access.php';

		if ( 'yes' === get_option( 'midr_lsam_needs_role_setup' ) || MIDR_LSAM_VERSION !== get_option( 'midr_lsam_version' ) ) {
			if ( class_exists( 'MIDR_LSAM_Roles' ) && method_exists( 'MIDR_LSAM_Roles', 'create_product_manager_role' ) ) {
				MIDR_LSAM_Roles::create_product_manager_role();
			}

			if ( class_exists( 'MIDR_LSAM_Roles' ) && method_exists( 'MIDR_LSAM_Roles', 'create_shop_manager_role' ) ) {
				MIDR_LSAM_Roles::create_shop_manager_role();
			}
			MIDR_LSAM_Roles::create_client_store_manager_role();

			update_option( 'midr_lsam_version', MIDR_LSAM_VERSION );
			delete_option( 'midr_lsam_needs_role_setup' );
		}

		if ( class_exists( 'MIDR_LSAM_Login_Customizer' ) ) {
			new MIDR_LSAM_Login_Customizer();
		}

		if ( class_exists( 'MIDR_LSAM_Admin_Access' ) ) {
			new MIDR_LSAM_Admin_Access();
		}
		new MIDR_LSAM_Client_Store_Access();

		if ( class_exists( 'MIDR_LSAM_Login_Settings' ) ) {
			new MIDR_LSAM_Login_Settings();
		}
	}
}
add_action( 'plugins_loaded', 'midr_lsam_init' );
