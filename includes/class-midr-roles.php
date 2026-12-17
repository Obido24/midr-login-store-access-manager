<?php
/**
 * Role management for MIDR Login & Store Access Manager.
 *
 * @package MIDR_Login_Store_Access_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles custom roles and capabilities.
 */
if ( ! class_exists( 'MIDR_LSAM_Roles', false ) ) {
	class MIDR_LSAM_Roles {
	/**
	 * Product Manager role slug.
	 */
	const PRODUCT_MANAGER_ROLE = 'midr_product_manager';

	/**
	 * Shop Manager role slug.
	 */
	const SHOP_MANAGER_ROLE = 'midr_shop_manager';

	/**
	 * WooCommerce native Shop Manager role slug.
	 */
	const WOOCOMMERCE_SHOP_MANAGER_ROLE = 'shop_manager';

	/** Dedicated least-privilege client role. Existing Hazel roles remain unchanged. */
	const CLIENT_STORE_MANAGER_ROLE = 'midr_client_store_manager';

	/** Create or update the client role without copying WooCommerce's broad Shop Manager role. */
	public static function create_client_store_manager_role() {
		$caps = array_merge(
			self::$allowed_capabilities,
			array(
				'edit_shop_orders'           => true,
				'edit_shop_order'            => true,
				'edit_others_shop_orders'    => true,
				'edit_private_shop_orders'   => true,
				'edit_published_shop_orders' => true,
				'read_shop_order'            => true,
				'read_private_shop_orders'   => true,
				'publish_shop_orders'        => true,
				'midr_moderate_product_reviews' => true,
			)
		);
		// Store staff may edit the catalogue but may not delete approved products or taxonomies.
		foreach ( array_keys( $caps ) as $capability ) {
			if ( 0 === strpos( $capability, 'delete_' ) ) {
				unset( $caps[ $capability ] );
			}
		}
		$role = get_role( self::CLIENT_STORE_MANAGER_ROLE );
		if ( ! $role ) {
			add_role( self::CLIENT_STORE_MANAGER_ROLE, __( 'MIDR Client Store Manager', 'midr-login-store-access-manager' ), $caps );
			$role = get_role( self::CLIENT_STORE_MANAGER_ROLE );
		}
		if ( ! $role ) {
			return;
		}
		foreach ( $role->capabilities as $capability => $grant ) {
			if ( ! isset( $caps[ $capability ] ) ) {
				$role->remove_cap( $capability );
			}
		}
		foreach ( $caps as $capability => $grant ) {
			$role->add_cap( $capability, $grant );
		}
	}

	/**
	 * Capabilities allowed for the Product Manager role.
	 *
	 * @var array<string, bool>
	 */
	private static $allowed_capabilities = array(
		'read'                      => true,
		'upload_files'              => true,
		'edit_products'             => true,
		'edit_others_products'      => true,
		'edit_private_products'     => true,
		'edit_published_products'   => true,
		'publish_products'          => true,
		'read_private_products'     => true,
		'delete_products'           => true,
		'delete_others_products'    => true,
		'delete_private_products'   => true,
		'delete_published_products' => true,
		'read_product'              => true,
		'edit_product'              => true,
		'delete_product'            => true,
		'manage_product_terms'      => true,
		'edit_product_terms'        => true,
		'delete_product_terms'      => true,
		'assign_product_terms'      => true,
	);

	/**
	 * Capabilities that must never be granted to the Product Manager role.
	 *
	 * @var string[]
	 */
	private static $blocked_capabilities = array(
		'manage_options',
		'manage_woocommerce',
		'view_woocommerce_reports',
		'activate_plugins',
		'edit_plugins',
		'install_plugins',
		'switch_themes',
		'edit_themes',
		'install_themes',
		'list_users',
		'create_users',
		'edit_users',
		'delete_users',
	);

	/**
	 * Capabilities that must never be granted to the Shop Manager role.
	 *
	 * @var string[]
	 */
	private static $shop_manager_blocked_capabilities = array(
		'manage_options',
		'manage_woocommerce',
		'activate_plugins',
		'edit_plugins',
		'install_plugins',
		'switch_themes',
		'edit_themes',
		'install_themes',
		'list_users',
		'create_users',
		'edit_users',
		'delete_users',
	);

	/**
	 * Optional order capabilities controlled by the settings page.
	 *
	 * @var array<string, bool>
	 */
	private static $order_capabilities = array(
		'edit_shop_orders'           => true,
		'read_shop_order'            => true,
		'edit_shop_order'            => true,
		'read_private_shop_orders'   => true,
		'edit_others_shop_orders'    => true,
		'edit_private_shop_orders'   => true,
		'edit_published_shop_orders' => true,
		'publish_shop_orders'        => true,
	);

	/**
	 * Capabilities allowed for the Shop Manager role.
	 *
	 * @var array<string, bool>
	 */
	private static $shop_manager_capabilities = array(
		'read'                        => true,
		'view_woocommerce_reports'    => true,
		'upload_files'                => true,
		'edit_products'               => true,
		'edit_others_products'        => true,
		'edit_private_products'       => true,
		'edit_published_products'     => true,
		'publish_products'            => true,
		'read_private_products'       => true,
		'delete_products'             => true,
		'delete_others_products'      => true,
		'delete_private_products'     => true,
		'delete_published_products'   => true,
		'read_product'                => true,
		'edit_product'                => true,
		'delete_product'              => true,
		'manage_product_terms'        => true,
		'edit_product_terms'          => true,
		'delete_product_terms'        => true,
		'assign_product_terms'        => true,
		'edit_shop_orders'            => true,
		'create_shop_orders'          => true,
		'read_shop_order'             => true,
		'delete_shop_orders'          => true,
		'delete_shop_order'           => true,
		'delete_private_shop_orders'  => true,
		'delete_others_shop_orders'   => true,
		'delete_published_shop_orders' => true,
		'edit_shop_order'             => true,
		'edit_private_shop_orders'    => true,
		'read_private_shop_orders'    => true,
		'edit_others_shop_orders'     => true,
		'edit_published_shop_orders'  => true,
		'publish_shop_orders'         => true,
		'edit_shop_coupons'           => true,
		'read_shop_coupon'            => true,
		'delete_shop_coupons'         => true,
		'edit_shop_coupon'            => true,
		'read_private_shop_coupons'   => true,
		'edit_others_shop_coupons'    => true,
		'edit_published_shop_coupons' => true,
		'publish_shop_coupons'        => true,
	);

	/**
	 * Create or safely update the Product Manager role.
	 */
	public static function create_product_manager_role() {
		$role = get_role( self::PRODUCT_MANAGER_ROLE );

		if ( ! $role ) {
			add_role(
				self::PRODUCT_MANAGER_ROLE,
				'Product Manager',
				self::$allowed_capabilities
			);

			$role = get_role( self::PRODUCT_MANAGER_ROLE );
		}

		if ( ! $role ) {
			return;
		}

		foreach ( self::$allowed_capabilities as $capability => $grant ) {
			$role->add_cap( $capability, $grant );
		}

		foreach ( self::$blocked_capabilities as $capability ) {
			$role->remove_cap( $capability );
		}

		self::sync_order_capabilities();
	}

	/**
	 * Create or safely update the Shop Manager role.
	 */
	public static function create_shop_manager_role() {
		$role = get_role( self::SHOP_MANAGER_ROLE );

		if ( ! $role ) {
			add_role(
				self::SHOP_MANAGER_ROLE,
				'MIDR Shop Manager',
				self::$shop_manager_capabilities
			);

			$role = get_role( self::SHOP_MANAGER_ROLE );
		}

		foreach ( self::get_shop_manager_role_slugs() as $role_slug ) {
			$role = get_role( $role_slug );

			if ( ! $role ) {
				continue;
			}

			if ( self::SHOP_MANAGER_ROLE === $role_slug ) {
				$role->name = 'MIDR Shop Manager';
			}

			foreach ( self::$shop_manager_capabilities as $capability => $grant ) {
				$role->add_cap( $capability, $grant );
			}

			foreach ( self::$shop_manager_blocked_capabilities as $capability ) {
				$role->remove_cap( $capability );
			}
		}
	}

	/**
	 * Get role slugs that should receive Shop Manager access rules.
	 *
	 * @return string[]
	 */
	private static function get_shop_manager_role_slugs() {
		return array(
			self::SHOP_MANAGER_ROLE,
			self::WOOCOMMERCE_SHOP_MANAGER_ROLE,
		);
	}

	/**
	 * Add or remove order capabilities based on the saved setting.
	 */
	public static function sync_order_capabilities() {
		$role = get_role( self::PRODUCT_MANAGER_ROLE );

		if ( ! $role ) {
			return;
		}

		$orders_enabled = self::is_orders_access_enabled();

		foreach ( self::$order_capabilities as $capability => $grant ) {
			if ( $orders_enabled ) {
				$role->add_cap( $capability, $grant );
			} else {
				$role->remove_cap( $capability );
			}
		}
	}

	/**
	 * Check whether Orders access is enabled.
	 *
	 * @return bool
	 */
	private static function is_orders_access_enabled() {
		$settings = get_option( 'midr_lsam_login_settings', array() );

		if ( ! is_array( $settings ) ) {
			return false;
		}

		return isset( $settings['enable_orders_access'] ) && 'yes' === $settings['enable_orders_access'];
	}
	}
}
