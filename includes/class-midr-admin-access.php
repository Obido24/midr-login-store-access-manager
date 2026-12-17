<?php
/**
 * Admin access restrictions for MIDR Login & Store Access Manager.
 *
 * @package MIDR_Login_Store_Access_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Restricts Product Manager access in wp-admin.
 */
if ( ! class_exists( 'MIDR_LSAM_Admin_Access', false ) ) {
	class MIDR_LSAM_Admin_Access {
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

	/**
	 * Register hooks when the class is loaded.
	 */
	public function __construct() {
		$this->init();
	}

	/**
	 * Register admin access restrictions.
	 */
	public function init() {
		add_action( 'admin_menu', array( $this, 'hide_menus' ), 999 );
		add_action( 'admin_head', array( $this, 'render_shop_manager_menu_cleanup_styles' ) );
		add_action( 'admin_head', array( $this, 'render_product_manager_order_restriction_styles' ) );
		add_action( 'admin_footer', array( $this, 'render_shop_manager_menu_cleanup_script' ) );
		add_action( 'admin_init', array( $this, 'block_restricted_pages' ) );
		add_filter( 'login_redirect', array( $this, 'redirect_after_login' ), 99999, 3 );
		add_filter( 'woocommerce_login_redirect', array( $this, 'redirect_after_woocommerce_login' ), 99999, 2 );
		add_filter( 'woocommerce_prevent_admin_access', array( $this, 'allow_product_manager_admin_access' ), 99999 );
		add_filter( 'map_meta_cap', array( $this, 'map_shop_manager_order_meta_capabilities' ), 99999, 4 );
		add_filter( 'user_has_cap', array( $this, 'grant_shop_manager_order_capabilities' ), 99999, 4 );
		add_filter( 'woocommerce_order_actions', array( $this, 'restrict_product_manager_order_actions' ) );
		add_filter( 'bulk_actions-woocommerce_page_wc-orders', array( $this, 'restrict_product_manager_order_bulk_actions' ) );
		add_filter( 'bulk_actions-edit-shop_order', array( $this, 'restrict_product_manager_order_bulk_actions' ) );
		add_action( 'woocommerce_before_order_object_save', array( $this, 'restrict_product_manager_order_changes' ), 10, 2 );

		foreach ( $this->get_blocked_product_manager_order_ajax_actions() as $ajax_action ) {
			add_action( 'wp_ajax_' . $ajax_action, array( $this, 'block_product_manager_order_ajax' ), 0 );
		}

		add_action( 'template_redirect', array( $this, 'redirect_frontend_account_page' ) );
	}

	/**
	 * Check whether the current user is a Product Manager.
	 *
	 * @return bool
	 */
	public function is_product_manager() {
		$user = wp_get_current_user();

		if ( ! $user || empty( $user->roles ) ) {
			return false;
		}

		if ( in_array( 'administrator', (array) $user->roles, true ) || current_user_can( 'manage_options' ) ) {
			return false;
		}

		return in_array( self::PRODUCT_MANAGER_ROLE, (array) $user->roles, true );
	}

	/**
	 * Check whether the current user is a Shop Manager.
	 *
	 * @return bool
	 */
	public function is_shop_manager() {
		$user = wp_get_current_user();

		if ( ! $user || empty( $user->roles ) ) {
			return false;
		}

		if ( in_array( 'administrator', (array) $user->roles, true ) || current_user_can( 'manage_options' ) ) {
			return false;
		}

		return $this->user_has_shop_manager_role( $user );
	}

	/**
	 * Hide restricted admin menus for Product Managers.
	 */
	public function hide_menus() {
		if ( $this->is_shop_manager() ) {
			$this->hide_shop_manager_menus();
			return;
		}

		if ( ! $this->is_product_manager() ) {
			return;
		}

		$orders_enabled = $this->is_orders_access_enabled();

		$restricted_menus = array(
			'edit.php',
			'edit.php?post_type=page',
			'edit-comments.php',
			'woocommerce',
			'wc-settings',
			'wc-reports',
			'wc-status',
			'wc-addons',
			'woocommerce-marketing',
			'woocommerce-payments',
			'elementor',
			'edit.php?post_type=elementor_library',
			'ct-dashboard',
			'blocksy',
			'jetpack',
			'wpforms-overview',
			'themes.php',
			'plugins.php',
			'users.php',
			'tools.php',
			'options-general.php',
		);

		if ( ! $orders_enabled ) {
			$restricted_menus[] = 'edit.php?post_type=shop_order';
			$restricted_menus[] = 'woocommerce_page_wc-orders';
		}

		foreach ( $restricted_menus as $menu_slug ) {
			remove_menu_page( $menu_slug );
		}

		if ( $orders_enabled ) {
			$this->add_orders_menu();
		}
	}

	/**
	 * Block direct access to restricted admin pages for Product Managers.
	 */
	public function block_restricted_pages() {
		if ( ! is_admin() || wp_doing_ajax() ) {
			return;
		}

		if ( $this->is_shop_manager() ) {
			$this->block_shop_manager_restricted_pages();
			return;
		}

		if ( ! $this->is_product_manager() ) {
			return;
		}

		global $pagenow;

		$current_page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		$current_path = isset( $_GET['path'] ) ? sanitize_text_field( wp_unslash( $_GET['path'] ) ) : '';
		$post_type    = isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : '';
		$order_action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : '';
		$orders_enabled = $this->is_orders_access_enabled();

		$blocked_pages = array(
			'edit-comments.php',
			'themes.php',
			'customize.php',
			'plugins.php',
			'plugin-install.php',
			'plugin-editor.php',
			'users.php',
			'user-new.php',
			'tools.php',
			'import.php',
			'export.php',
			'options-general.php',
			'options-writing.php',
			'options-reading.php',
			'options-discussion.php',
			'options-media.php',
			'options-permalink.php',
			'options-privacy.php',
		);

		$blocked_admin_pages = array(
			'woocommerce',
			'wc-settings',
			'wc-reports',
			'wc-status',
			'wc-addons',
			'woocommerce-marketing',
			'woocommerce-payments',
			'elementor',
			'ct-dashboard',
			'blocksy',
			'jetpack',
			'wpforms-overview',
		);

		if ( ! $orders_enabled ) {
			$blocked_admin_pages[] = 'wc-orders';
			$blocked_admin_pages[] = 'wc-admin';
		}

		$is_blocked_post_type = in_array( $pagenow, array( 'edit.php', 'post-new.php' ), true )
			&& ! in_array( $post_type, $this->get_allowed_post_types(), true );

		$is_blocked_editor = 'post.php' === $pagenow && $this->is_restricted_post_editor();

		$is_allowed_wc_orders_path = $orders_enabled && 0 === strpos( $current_path, '/orders' );
		$is_blocked_wc_path        = 'wc-admin' === $current_page && ! $is_allowed_wc_orders_path;
		$is_order_save_request     = 'POST' === strtoupper( isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '' );
		$is_blocked_order_action   = $orders_enabled
			&& 'wc-orders' === $current_page
			&& ! $is_order_save_request
			&& ! in_array( $order_action, array( '', '-1', 'edit', 'preview', 'save_order', 'mark_processing', 'mark_on-hold', 'mark_completed', 'mark_cancelled' ), true );

		if (
			in_array( $pagenow, $blocked_pages, true )
			|| ( 'admin.php' === $pagenow && in_array( $current_page, $blocked_admin_pages, true ) )
			|| $is_blocked_wc_path
			|| $is_blocked_order_action
			|| $is_blocked_post_type
			|| $is_blocked_editor
		) {
			wp_safe_redirect( admin_url( 'edit.php?post_type=product' ) );
			exit;
		}
	}

	/**
	 * Hide order mutations that are outside the Product Manager fulfilment scope.
	 */
	public function render_product_manager_order_restriction_styles() {
		if ( ! $this->is_product_manager() || ! $this->is_orders_access_enabled() ) {
			return;
		}

		global $pagenow;
		$current_page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';

		if ( 'wc-orders' !== $current_page && ! ( 'edit.php' === $pagenow && 'shop_order' === ( isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : '' ) ) ) {
			return;
		}

		?>
		<style>
			.page-title-action,
			#woocommerce-order-actions,
			#woocommerce-order-actions select,
			#woocommerce-order-actions .wc-reload,
			#woocommerce-order-actions .widefat,
			#woocommerce-order-notes,
			#postcustom,
			#order_custom,
			.order_data_column_general > p:not(.wc-order-status),
			.wc-order-status label a,
			.order_data_column .edit_address,
			#woocommerce-order-items .edit-order-item,
			#woocommerce-order-items .delete-order-item,
			#woocommerce-order-items .add-items,
			#woocommerce-order-items .add-line-item,
			#woocommerce-order-items .add-coupon,
			#woocommerce-order-items .refund-items,
			#woocommerce-order-items .calculate-action {
				 display: none !important;
			}

			.wc-order-status .select2-container {
				pointer-events: none;
				opacity: 0.75;
			}
		</style>
		<?php
	}

	/**
	 * Remove email and other order actions from the Product Manager editor.
	 *
	 * @param array $actions WooCommerce order actions.
	 * @return array
	 */
	public function restrict_product_manager_order_actions( $actions ) {
		if ( $this->is_product_manager() && $this->is_orders_access_enabled() ) {
			return array();
		}

		return $actions;
	}

	/**
	 * Remove destructive bulk actions while retaining fulfilment status actions.
	 *
	 * @param array $actions Order list bulk actions.
	 * @return array
	 */
	public function restrict_product_manager_order_bulk_actions( $actions ) {
		if ( $this->is_product_manager() && $this->is_orders_access_enabled() ) {
			unset( $actions['trash'], $actions['delete'], $actions['mark_trash'] );
		}

		return $actions;
	}

	/**
	 * Reject Product Manager changes to order properties other than status.
	 *
	 * @param WC_Order               $order      Order being saved.
	 * @param WC_Order_Data_Store_CPT $data_store Data store instance.
	 * @throws WC_Data_Exception When a non-status property change is attempted.
	 */
	public function restrict_product_manager_order_changes( $order, $data_store ) {
		unset( $data_store );

		if ( ! $this->is_product_manager() || ! $this->is_orders_access_enabled() || ! $order instanceof WC_Order ) {
			return;
		}

		if ( ! $order->get_id() ) {
			throw new WC_Data_Exception( 'midr_lsam_order_creation_restricted', esc_html__( 'Product Managers cannot create orders.', 'midr-login-store-access-manager' ) );
		}

		$disallowed_changes = array_diff( array_keys( $order->get_changes() ), array( 'status' ) );

		if ( ! empty( $disallowed_changes ) ) {
			throw new WC_Data_Exception( 'midr_lsam_order_change_restricted', esc_html__( 'Product Managers may update order status only.', 'midr-login-store-access-manager' ) );
		}
	}

	/**
	 * Stop Product Manager order-item, note, coupon and refund AJAX mutations.
	 */
	public function block_product_manager_order_ajax() {
		if ( ! $this->is_product_manager() || ! $this->is_orders_access_enabled() ) {
			return;
		}

		wp_send_json_error(
			array( 'message' => esc_html__( 'This order action is not available to Product Managers.', 'midr-login-store-access-manager' ) ),
			403
		);
	}

	/**
	 * Get WooCommerce order AJAX mutations blocked for Product Managers.
	 *
	 * @return string[]
	 */
	private function get_blocked_product_manager_order_ajax_actions() {
		return array(
			'woocommerce_add_order_item',
			'woocommerce_add_order_fee',
			'woocommerce_add_order_shipping',
			'woocommerce_add_order_tax',
			'woocommerce_add_coupon_discount',
			'woocommerce_remove_order_coupon',
			'woocommerce_remove_order_item',
			'woocommerce_remove_order_tax',
			'woocommerce_save_order_items',
			'woocommerce_add_order_note',
			'woocommerce_delete_order_note',
			'woocommerce_refund_line_items',
		);
	}

	/**
	 * Redirect Product Managers to Products after login.
	 *
	 * @param string           $redirect_to           Requested redirect URL.
	 * @param string           $requested_redirect_to Original requested redirect URL.
	 * @param WP_User|WP_Error $user                  Logged-in user or error.
	 * @return string
	 */
	public function redirect_after_login( $redirect_to, $requested_redirect_to, $user ) {
		if ( $this->user_is_shop_manager( $user ) ) {
			return admin_url( $this->get_orders_admin_path() );
		}

		if ( $this->user_is_product_manager( $user ) ) {
			return admin_url( 'edit.php?post_type=product' );
		}

		return $redirect_to;
	}

	/**
	 * Redirect Product Managers after WooCommerce login flows.
	 *
	 * @param string  $redirect_to Redirect URL.
	 * @param WP_User $user        Logged-in user.
	 * @return string
	 */
	public function redirect_after_woocommerce_login( $redirect_to, $user ) {
		if ( $this->user_is_shop_manager( $user ) ) {
			return admin_url( $this->get_orders_admin_path() );
		}

		if ( $this->user_is_product_manager( $user ) ) {
			return admin_url( 'edit.php?post_type=product' );
		}

		return $redirect_to;
	}

	/**
	 * Allow Product Managers into wp-admin so WooCommerce does not send them back to My Account.
	 *
	 * @param bool $prevent_access Whether WooCommerce should prevent admin access.
	 * @return bool
	 */
	public function allow_product_manager_admin_access( $prevent_access ) {
		if ( $this->is_product_manager() || $this->is_shop_manager() ) {
			return false;
		}

		return $prevent_access;
	}

	/**
	 * Redirect Product Managers away from WooCommerce My Account to Products.
	 */
	public function redirect_frontend_account_page() {
		if ( is_admin() || wp_doing_ajax() || ( ! $this->is_product_manager() && ! $this->is_shop_manager() ) ) {
			return;
		}

		$is_account_page = function_exists( 'is_account_page' ) && is_account_page();
		$request_uri     = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$is_account_url  = false !== strpos( $request_uri, '/my-account' );

		if ( $is_account_page || $is_account_url ) {
			if ( $this->is_shop_manager() ) {
				wp_safe_redirect( admin_url( $this->get_orders_admin_path() ) );
				exit;
			}

			wp_safe_redirect( admin_url( 'edit.php?post_type=product' ) );
			exit;
		}
	}

	/**
	 * Check whether the current post editor request targets a restricted post type.
	 *
	 * @return bool
	 */
	private function is_restricted_post_editor() {
		$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;

		if ( ! $post_id && isset( $_POST['post_ID'] ) ) {
			$post_id = absint( wp_unslash( $_POST['post_ID'] ) );
		}

		if ( ! $post_id ) {
			return true;
		}

		$post_type = get_post_type( $post_id );

		return ! in_array( $post_type, $this->get_allowed_post_types(), true );
	}

	/**
	 * Get post types Product Managers may access.
	 *
	 * @return string[]
	 */
	private function get_allowed_post_types() {
		$post_types = array( 'product', 'attachment' );

		if ( $this->is_orders_access_enabled() ) {
			$post_types[] = 'shop_order';
			$post_types[] = 'shop_order_placehold';
		}

		return $post_types;
	}

	/**
	 * Add a lightweight Orders menu for Product Managers.
	 */
	private function add_orders_menu() {
		add_menu_page(
			esc_html__( 'WooCommerce', 'midr-login-store-access-manager' ),
			esc_html__( 'WooCommerce', 'midr-login-store-access-manager' ),
			'edit_shop_orders',
			'midr-lsam-woocommerce-orders',
			array( $this, 'redirect_to_orders' ),
			'dashicons-cart',
			55
		);

		add_submenu_page(
			'midr-lsam-woocommerce-orders',
			esc_html__( 'Orders', 'midr-login-store-access-manager' ),
			esc_html__( 'Orders', 'midr-login-store-access-manager' ),
			'edit_shop_orders',
			'midr-lsam-woocommerce-orders',
			array( $this, 'redirect_to_orders' )
		);
	}

	/**
	 * Redirect Product Managers to the WooCommerce Orders screen.
	 */
	public function redirect_to_orders() {
		wp_safe_redirect( admin_url( $this->get_orders_admin_path() ) );
		exit;
	}

	/**
	 * Get the best Orders admin path for the current WooCommerce setup.
	 *
	 * @return string
	 */
	private function get_orders_admin_path() {
		if (
			class_exists( 'Automattic\WooCommerce\Utilities\OrderUtil' )
			&& method_exists( 'Automattic\WooCommerce\Utilities\OrderUtil', 'custom_orders_table_usage_is_enabled' )
			&& \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled()
		) {
			return 'admin.php?page=wc-orders';
		}

		return 'edit.php?post_type=shop_order';
	}

	/**
	 * Hide technical admin menus for Shop Managers.
	 */
	private function hide_shop_manager_menus() {
		$restricted_menus = array(
			'edit.php',
			'edit.php?post_type=page',
			'edit-comments.php',
			'themes.php',
			'plugins.php',
			'users.php',
			'tools.php',
			'options-general.php',
			'elementor',
			'elementor-app',
			'elementor-tools',
			'elementor-settings',
			'edit.php?post_type=elementor_library',
			'getwooplugins',
			'getwooplugins-settings',
			'ct-dashboard',
			'blocksy',
			'jetpack',
			'wpforms-overview',
			'ai1wm_export',
			'ai1wm_import',
			'ai1wm_backups',
		);

		foreach ( $restricted_menus as $menu_slug ) {
			remove_menu_page( $menu_slug );
		}

		$restricted_submenus = array(
			'woocommerce' => array(
				'wc-settings',
				'wc-reports',
				'wc-status',
				'wc-addons',
				'admin.php?page=wc-admin&path=/extensions',
				'woocommerce-extensions',
				'woocommerce-addons',
			),
		);

		foreach ( $restricted_submenus as $parent_slug => $submenu_slugs ) {
			foreach ( $submenu_slugs as $submenu_slug ) {
				remove_submenu_page( $parent_slug, $submenu_slug );
			}
		}
	}

	/**
	 * Hide stubborn late-loaded admin menu items for Shop Managers.
	 */
	public function render_shop_manager_menu_cleanup_styles() {
		if ( ! $this->is_shop_manager() ) {
			return;
		}

		?>
		<style>
			#adminmenu #toplevel_page_elementor,
			#adminmenu #toplevel_page_elementor-app,
			#adminmenu #toplevel_page_getwooplugins,
			#adminmenu #menu-posts-elementor_library,
			#adminmenu li:has(> a[href*="page=wc-admin"][href*="path=/extensions"]) {
				display: none !important;
			}
		</style>
		<?php
	}

	/**
	 * Remove stubborn admin menu items after late plugin menu rendering.
	 */
	public function render_shop_manager_menu_cleanup_script() {
		if ( ! $this->is_shop_manager() ) {
			return;
		}

		?>
		<script>
			(function() {
				var blockedTerms = [
					'elementor',
					'getwooplugins',
					'path=/extensions'
				];
				var links = document.querySelectorAll('#adminmenu a');

				links.forEach(function(link) {
					var href = (link.getAttribute('href') || '').toLowerCase();
					var text = (link.textContent || '').toLowerCase();
					var shouldRemove = blockedTerms.some(function(term) {
						return href.indexOf(term) !== -1 || text.indexOf(term) !== -1;
					});

					if (!shouldRemove) {
						return;
					}

					var item = link.closest('li.menu-top') || link.closest('li');

					if (item) {
						item.remove();
					}
				});
			})();
		</script>
		<?php
	}

	/**
	 * Block direct access to technical admin pages for Shop Managers.
	 */
	private function block_shop_manager_restricted_pages() {
		global $pagenow;

		$current_page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		$current_path = isset( $_GET['path'] ) ? sanitize_text_field( wp_unslash( $_GET['path'] ) ) : '';
		$post_type    = isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : '';

		$blocked_pages = array(
			'edit-comments.php',
			'themes.php',
			'customize.php',
			'plugins.php',
			'plugin-install.php',
			'plugin-editor.php',
			'users.php',
			'user-new.php',
			'tools.php',
			'import.php',
			'export.php',
			'options-general.php',
			'options-writing.php',
			'options-reading.php',
			'options-discussion.php',
			'options-media.php',
			'options-permalink.php',
			'options-privacy.php',
		);

		$blocked_admin_pages = array(
			'wc-settings',
			'wc-reports',
			'wc-status',
			'wc-addons',
			'woocommerce-extensions',
			'woocommerce-addons',
			'elementor',
			'elementor-app',
			'elementor-tools',
			'elementor-settings',
			'ct-dashboard',
			'blocksy',
			'jetpack',
			'wpforms-overview',
			'getwooplugins',
			'getwooplugins-settings',
			'ai1wm_export',
			'ai1wm_import',
			'ai1wm_backups',
		);

		$is_blocked_post_type = in_array( $pagenow, array( 'edit.php', 'post-new.php' ), true )
			&& ! in_array( $post_type, $this->get_shop_manager_allowed_post_types(), true );

		$is_blocked_editor = 'post.php' === $pagenow && $this->is_shop_manager_restricted_post_editor();
		$is_blocked_wc_admin_path = 'wc-admin' === $current_page && $this->is_shop_manager_restricted_wc_admin_path( $current_path );

		if (
			in_array( $pagenow, $blocked_pages, true )
			|| ( 'admin.php' === $pagenow && in_array( $current_page, $blocked_admin_pages, true ) )
			|| $is_blocked_wc_admin_path
			|| $is_blocked_post_type
			|| $is_blocked_editor
		) {
			wp_safe_redirect( admin_url( $this->get_orders_admin_path() ) );
			exit;
		}
	}

	/**
	 * Check whether a WooCommerce Admin app path is restricted for Shop Managers.
	 *
	 * @param string $path WooCommerce Admin path.
	 * @return bool
	 */
	private function is_shop_manager_restricted_wc_admin_path( $path ) {
		$restricted_paths = array(
			'/settings',
			'/extensions',
			'/status',
			'/setup-wizard',
			'/payments/connect',
			'/payments/deposits',
			'/payments/onboarding',
			'/payments/settings',
		);

		foreach ( $restricted_paths as $restricted_path ) {
			if ( 0 === strpos( $path, $restricted_path ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Map WooCommerce order meta capabilities for Shop Managers.
	 *
	 * @param string[] $caps    Primitive capabilities required.
	 * @param string   $cap     Requested capability.
	 * @param int      $user_id User ID.
	 * @param array    $args    Capability arguments.
	 * @return string[]
	 */
	public function map_shop_manager_order_meta_capabilities( $caps, $cap, $user_id, $args ) {
		$user = get_user_by( 'id', $user_id );

		if ( ! $user instanceof WP_User || empty( $user->roles ) ) {
			return $caps;
		}

		if ( in_array( 'administrator', (array) $user->roles, true ) ) {
			return $caps;
		}

		$is_product_manager = in_array( self::PRODUCT_MANAGER_ROLE, (array) $user->roles, true ) && $this->is_orders_access_enabled();
		$is_shop_manager    = $this->user_has_shop_manager_role( $user );

		if ( ! $is_product_manager && ! $is_shop_manager ) {
			return $caps;
		}

		$allowed_capabilities = $is_product_manager
			? $this->get_product_manager_order_capabilities()
			: $this->get_shop_manager_order_capabilities();

		if ( ! in_array( $cap, $allowed_capabilities, true ) ) {
			return $caps;
		}

		return array( 'read' );
	}

	/**
	 * Grant operational order capabilities for Shop Managers during WooCommerce HPOS checks.
	 *
	 * @param array $allcaps All capabilities for the user.
	 * @param array $caps    Primitive capabilities required.
	 * @param array $args    Requested capability arguments.
	 * @param mixed $user    User object.
	 * @return array
	 */
	public function grant_shop_manager_order_capabilities( $allcaps, $caps, $args, $user ) {
		if ( ! $user instanceof WP_User || empty( $user->roles ) ) {
			return $allcaps;
		}

		if ( in_array( 'administrator', (array) $user->roles, true ) ) {
			return $allcaps;
		}

		$is_product_manager = in_array( self::PRODUCT_MANAGER_ROLE, (array) $user->roles, true ) && $this->is_orders_access_enabled();
		$is_shop_manager    = $this->user_has_shop_manager_role( $user );

		if ( ! $is_product_manager && ! $is_shop_manager ) {
			return $allcaps;
		}

		$allowed_capabilities = $is_product_manager
			? $this->get_product_manager_order_capabilities()
			: $this->get_shop_manager_order_capabilities();

		foreach ( $allowed_capabilities as $capability ) {
			$allcaps[ $capability ] = true;
		}

		unset(
			$allcaps['manage_woocommerce'],
			$allcaps['manage_options'],
			$allcaps['activate_plugins'],
			$allcaps['edit_plugins'],
			$allcaps['install_plugins'],
			$allcaps['switch_themes'],
			$allcaps['edit_themes'],
			$allcaps['install_themes'],
			$allcaps['list_users'],
			$allcaps['create_users'],
			$allcaps['edit_users'],
			$allcaps['delete_users']
		);

		return $allcaps;
	}

	/**
	 * Get least-privilege order capabilities for Product Managers.
	 *
	 * @return string[]
	 */
	private function get_product_manager_order_capabilities() {
		return array(
			'edit_shop_order',
			'edit_shop_orders',
			'edit_others_shop_orders',
			'edit_private_shop_orders',
			'edit_published_shop_orders',
			'publish_shop_orders',
			'read_shop_order',
			'read_private_shop_orders',
		);
	}

	/**
	 * Get operational order capabilities allowed for Shop Managers.
	 *
	 * @return string[]
	 */
	private function get_shop_manager_order_capabilities() {
		return array(
			'edit_shop_order',
			'edit_shop_orders',
			'create_shop_orders',
			'edit_private_shop_orders',
			'edit_others_shop_orders',
			'edit_published_shop_orders',
			'read_shop_order',
			'read_private_shop_orders',
			'delete_shop_order',
			'delete_shop_orders',
			'delete_private_shop_orders',
			'delete_others_shop_orders',
			'delete_published_shop_orders',
			'publish_shop_orders',
		);
	}

	/**
	 * Check whether the current editor request targets content blocked for Shop Managers.
	 *
	 * @return bool
	 */
	private function is_shop_manager_restricted_post_editor() {
		$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;

		if ( ! $post_id && isset( $_POST['post_ID'] ) ) {
			$post_id = absint( wp_unslash( $_POST['post_ID'] ) );
		}

		if ( ! $post_id ) {
			return true;
		}

		$post_type = get_post_type( $post_id );

		return ! in_array( $post_type, $this->get_shop_manager_allowed_post_types(), true );
	}

	/**
	 * Get post types Shop Managers may access.
	 *
	 * @return string[]
	 */
	private function get_shop_manager_allowed_post_types() {
		return array( 'product', 'attachment', 'shop_order', 'shop_order_placehold', 'shop_coupon' );
	}

	/**
	 * Check whether Orders access is enabled.
	 *
	 * @return bool
	 */
	private function is_orders_access_enabled() {
		$settings = get_option( 'midr_lsam_login_settings', array() );

		if ( ! is_array( $settings ) ) {
			return false;
		}

		return isset( $settings['enable_orders_access'] ) && 'yes' === $settings['enable_orders_access'];
	}

	/**
	 * Check whether a given user has only Product Manager access.
	 *
	 * @param mixed $user User object or error.
	 * @return bool
	 */
	private function user_is_product_manager( $user ) {
		if ( ! $user instanceof WP_User || empty( $user->roles ) ) {
			return false;
		}

		if ( in_array( 'administrator', (array) $user->roles, true ) ) {
			return false;
		}

		return in_array( self::PRODUCT_MANAGER_ROLE, (array) $user->roles, true );
	}

	/**
	 * Check whether a given user has Shop Manager access.
	 *
	 * @param mixed $user User object or error.
	 * @return bool
	 */
	private function user_is_shop_manager( $user ) {
		if ( ! $user instanceof WP_User || empty( $user->roles ) ) {
			return false;
		}

		if ( in_array( 'administrator', (array) $user->roles, true ) ) {
			return false;
		}

		return $this->user_has_shop_manager_role( $user );
	}

	/**
	 * Check whether a user has a supported Shop Manager role.
	 *
	 * @param WP_User $user User object.
	 * @return bool
	 */
	private function user_has_shop_manager_role( $user ) {
		$shop_manager_roles = array(
			self::SHOP_MANAGER_ROLE,
			self::WOOCOMMERCE_SHOP_MANAGER_ROLE,
		);

		return (bool) array_intersect( $shop_manager_roles, (array) $user->roles );
	}
	}
}
