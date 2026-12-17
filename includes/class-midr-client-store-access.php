<?php
/** Least-privilege client operations, separate from the legacy manager roles. */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class MIDR_LSAM_Client_Store_Access {
	const ROLE = 'midr_client_store_manager';

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ), 999 );
		add_action( 'admin_init', array( $this, 'guard_admin' ), 1 );
		add_action( 'admin_post_midr_lsam_review_status', array( $this, 'update_review' ) );
		add_filter( 'login_redirect', array( $this, 'login_redirect' ), 100000, 3 );
		add_filter( 'woocommerce_login_redirect', array( $this, 'woocommerce_login_redirect' ), 100000, 2 );
		add_filter( 'woocommerce_prevent_admin_access', array( $this, 'allow_admin' ), 100000 );
		add_filter( 'show_admin_bar', array( $this, 'hide_frontend_bar' ) );
		add_filter( 'map_meta_cap', array( $this, 'order_meta_cap' ), 100000, 4 );
		add_filter( 'pre_insert_term', array( $this, 'protect_variation_terms' ), 10, 2 );
		add_action( 'woocommerce_before_order_object_save', array( $this, 'guard_order_save' ), 5, 2 );
		foreach ( array( 'woocommerce_add_order_item', 'woocommerce_add_order_fee', 'woocommerce_add_order_shipping', 'woocommerce_add_order_tax', 'woocommerce_add_coupon_discount', 'woocommerce_remove_order_coupon', 'woocommerce_remove_order_item', 'woocommerce_remove_order_tax', 'woocommerce_save_order_items', 'woocommerce_delete_order_note', 'woocommerce_refund_line_items' ) as $action ) {
			add_action( 'wp_ajax_' . $action, array( $this, 'deny_order_ajax' ), 0 );
		}
		add_action( 'admin_head', array( $this, 'order_editor_css' ) );
	}

	private function is_client( $user = null ) {
		if ( null !== $user && ! $user instanceof WP_User ) { return false; }
		$user = $user instanceof WP_User ? $user : wp_get_current_user();
		return $user instanceof WP_User && in_array( self::ROLE, (array) $user->roles, true ) && ! in_array( 'administrator', (array) $user->roles, true );
	}

	private function orders_path() {
		if ( class_exists( 'Automattic\\WooCommerce\\Utilities\\OrderUtil' ) && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled() ) {
			return 'admin.php?page=wc-orders';
		}
		return 'edit.php?post_type=shop_order';
	}

	public function register_menu() {
		if ( ! $this->is_client() ) {
			return;
		}
		global $menu;
		foreach ( (array) $menu as $item ) {
			if ( isset( $item[2] ) && ! in_array( $item[2], array( 'edit.php?post_type=product', 'upload.php', 'profile.php' ), true ) ) {
				remove_menu_page( $item[2] );
			}
		}
		global $submenu;
		foreach ( (array) ( $submenu['edit.php?post_type=product'] ?? array() ) as $index => $item ) {
			if ( isset( $item[2] ) && ( false !== strpos( $item[2], 'product_brand' ) || false !== strpos( $item[2], 'product_attributes' ) ) ) {
				unset( $submenu['edit.php?post_type=product'][ $index ] );
			}
		}
		add_menu_page( __( 'Store overview', 'midr-login-store-access-manager' ), __( 'Store', 'midr-login-store-access-manager' ), 'read', 'midr-client-dashboard', array( $this, 'dashboard' ), 'dashicons-store', 2 );
		add_menu_page( __( 'Orders', 'midr-login-store-access-manager' ), __( 'Orders', 'midr-login-store-access-manager' ), 'edit_shop_orders', 'midr-client-orders', array( $this, 'orders' ), 'dashicons-cart', 55 );
		add_menu_page( __( 'Product reviews', 'midr-login-store-access-manager' ), __( 'Reviews', 'midr-login-store-access-manager' ), 'midr_moderate_product_reviews', 'midr-client-reviews', array( $this, 'reviews' ), 'dashicons-star-filled', 56 );
	}

	public function guard_admin() {
		if ( ! $this->is_client() || wp_doing_ajax() ) {
			return;
		}
		global $pagenow;
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		$type = isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : '';
		$taxonomy = isset( $_GET['taxonomy'] ) ? sanitize_key( wp_unslash( $_GET['taxonomy'] ) ) : '';
		$allowed = in_array( $pagenow, array( 'profile.php', 'upload.php', 'media-new.php', 'async-upload.php' ), true )
			|| ( 'admin.php' === $pagenow && in_array( $page, array( 'midr-client-dashboard', 'midr-client-orders', 'midr-client-reviews', 'wc-orders' ), true ) )
			|| ( 'edit.php' === $pagenow && '' === $page && in_array( $type, array( 'product', 'shop_order' ), true ) )
			|| ( 'post-new.php' === $pagenow && 'product' === $type )
			|| ( 'post.php' === $pagenow && $this->is_allowed_post() )
			|| ( in_array( $pagenow, array( 'edit-tags.php', 'term.php' ), true ) && in_array( $taxonomy, array( 'product_cat', 'product_tag' ), true ) )
			|| ( 'admin-post.php' === $pagenow && isset( $_REQUEST['action'] ) && 'midr_lsam_review_status' === sanitize_key( wp_unslash( $_REQUEST['action'] ) ) );
		if ( 'wc-orders' === $page && isset( $_GET['action'] ) && ! in_array( sanitize_key( wp_unslash( $_GET['action'] ) ), array( 'edit', 'preview' ), true ) ) { $allowed = false; }
		if ( 'index.php' === $pagenow ) {
			wp_safe_redirect( admin_url( 'admin.php?page=midr-client-dashboard' ) );
			exit;
		}
		if ( ! $allowed ) {
			wp_die( esc_html__( 'This area is restricted to store administrators.', 'midr-login-store-access-manager' ), '', array( 'response' => 403 ) );
		}
	}

	private function is_allowed_post() {
		$id = isset( $_REQUEST['post'] ) ? absint( $_REQUEST['post'] ) : ( isset( $_POST['post_ID'] ) ? absint( $_POST['post_ID'] ) : 0 );
		return $id && in_array( get_post_type( $id ), array( 'product', 'attachment', 'shop_order', 'shop_order_placehold' ), true );
	}

	public function dashboard() {
		if ( ! current_user_can( 'read' ) ) { wp_die( esc_html__( 'Access denied.', 'midr-login-store-access-manager' ) ); }
		echo '<div class="wrap"><h1>' . esc_html__( 'Store overview', 'midr-login-store-access-manager' ) . '</h1><p>' . esc_html__( 'Manage products, orders and product reviews from the menu.', 'midr-login-store-access-manager' ) . '</p></div>';
	}

	public function orders() {
		if ( ! current_user_can( 'edit_shop_orders' ) ) { wp_die( esc_html__( 'Access denied.', 'midr-login-store-access-manager' ) ); }
		wp_safe_redirect( admin_url( $this->orders_path() ) );
		exit;
	}

	public function reviews() {
		if ( ! current_user_can( 'midr_moderate_product_reviews' ) ) { wp_die( esc_html__( 'Access denied.', 'midr-login-store-access-manager' ) ); }
		$comments = get_comments( array( 'type' => 'review', 'number' => 50, 'orderby' => 'comment_date_gmt', 'order' => 'DESC' ) );
		echo '<div class="wrap"><h1>' . esc_html__( 'Product reviews', 'midr-login-store-access-manager' ) . '</h1><table class="widefat striped"><thead><tr><th>' . esc_html__( 'Product', 'midr-login-store-access-manager' ) . '</th><th>' . esc_html__( 'Review', 'midr-login-store-access-manager' ) . '</th><th>' . esc_html__( 'Status', 'midr-login-store-access-manager' ) . '</th><th>' . esc_html__( 'Action', 'midr-login-store-access-manager' ) . '</th></tr></thead><tbody>';
		foreach ( $comments as $comment ) {
			if ( 'product' !== get_post_type( $comment->comment_post_ID ) ) { continue; }
			$status = '1' === $comment->comment_approved ? 'hold' : 'approve';
			$url = wp_nonce_url( add_query_arg( array( 'action' => 'midr_lsam_review_status', 'review_id' => $comment->comment_ID, 'review_status' => $status ), admin_url( 'admin-post.php' ) ), 'midr_lsam_review_' . $comment->comment_ID );
			echo '<tr><td>' . esc_html( get_the_title( $comment->comment_post_ID ) ) . '</td><td>' . esc_html( $comment->comment_content ) . '</td><td>' . esc_html( '1' === $comment->comment_approved ? __( 'Approved', 'midr-login-store-access-manager' ) : __( 'Pending', 'midr-login-store-access-manager' ) ) . '</td><td><a href="' . esc_url( $url ) . '">' . esc_html( 'approve' === $status ? __( 'Approve', 'midr-login-store-access-manager' ) : __( 'Hold', 'midr-login-store-access-manager' ) ) . '</a></td></tr>';
		}
		echo '</tbody></table></div>';
	}

	public function update_review() {
		$id = isset( $_GET['review_id'] ) ? absint( $_GET['review_id'] ) : 0;
		$status = isset( $_GET['review_status'] ) ? sanitize_key( wp_unslash( $_GET['review_status'] ) ) : '';
		$comment = get_comment( $id );
		if ( ! $this->is_client() || ! current_user_can( 'midr_moderate_product_reviews' ) || ! $comment || 'review' !== $comment->comment_type || 'product' !== get_post_type( $comment->comment_post_ID ) || ! in_array( $status, array( 'approve', 'hold' ), true ) ) {
			wp_die( esc_html__( 'Access denied.', 'midr-login-store-access-manager' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'midr_lsam_review_' . $id );
		wp_set_comment_status( $id, $status );
		wp_safe_redirect( admin_url( 'admin.php?page=midr-client-reviews' ) );
		exit;
	}

	public function login_redirect( $redirect, $requested, $user ) {
		return $this->is_client( $user ) ? admin_url( 'admin.php?page=midr-client-dashboard' ) : $redirect;
	}
	public function woocommerce_login_redirect( $redirect, $user ) {
		return $this->is_client( $user ) ? admin_url( 'admin.php?page=midr-client-dashboard' ) : $redirect;
	}
	public function allow_admin( $prevent ) { return $this->is_client() ? false : $prevent; }
	public function hide_frontend_bar( $show ) { return $this->is_client() ? false : $show; }

	public function order_meta_cap( $caps, $cap, $user_id, $args ) {
		$user = get_user_by( 'id', $user_id );
		if ( ! $this->is_client( $user ) ) { return $caps; }
		if ( in_array( $cap, array( 'edit_term', 'delete_term' ), true ) && ! empty( $args[0] ) ) {
			$term = get_term( (int) $args[0] );
			if ( $term instanceof WP_Term && in_array( $term->taxonomy, array( 'pa_size', 'pa_colour' ), true ) ) { return array( 'do_not_allow' ); }
		}
		if ( in_array( $cap, array( 'edit_shop_order', 'read_shop_order' ), true ) ) { return array( 'edit_shop_orders' ); }
		if ( in_array( $cap, array( 'delete_shop_order', 'delete_shop_orders', 'create_shop_orders' ), true ) ) { return array( 'do_not_allow' ); }
		return $caps;
	}

	public function protect_variation_terms( $term, $taxonomy ) {
		if ( $this->is_client() && in_array( $taxonomy, array( 'pa_size', 'pa_colour' ), true ) ) {
			return new WP_Error( 'midr_lsam_variation_terms_locked', __( 'Global size and colour terms are protected.', 'midr-login-store-access-manager' ) );
		}
		return $term;
	}

	public function guard_order_save( $order, $data_store ) {
		unset( $data_store );
		if ( ! $this->is_client() || ! $order instanceof WC_Order ) { return; }
		if ( ! $order->get_id() || array_diff( array_keys( $order->get_changes() ), array( 'status' ) ) ) {
			throw new WC_Data_Exception( 'midr_lsam_order_change_restricted', __( 'Client store managers may change order status only.', 'midr-login-store-access-manager' ) );
		}
	}

	public function deny_order_ajax() {
		if ( $this->is_client() ) { wp_send_json_error( array( 'message' => __( 'This order action is restricted.', 'midr-login-store-access-manager' ) ), 403 ); }
	}

	public function order_editor_css() {
		if ( ! $this->is_client() ) { return; }
		echo '<style>#woocommerce-order-items .add-items,#woocommerce-order-items .refund-items,#woocommerce-order-items .calculate-action,#woocommerce-order-items .edit-order-item,#woocommerce-order-items .delete-order-item,#woocommerce-order-actions,#postcustom,#order_custom{display:none!important}</style>';
	}
}
