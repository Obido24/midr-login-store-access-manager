=== MIDR Login & Store Access Manager ===
Contributors: midrtechnologies
Tags: login, woocommerce, roles, admin access, product manager, shop manager
Requires at least: 6.0
Tested up to: 7.1.2
Requires PHP: 7.4
Stable tag: 1.3.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Customize the WordPress login page and restrict Product Manager and Shop Manager access for WooCommerce stores.

Version 1.3.0 adds a separate MIDR Client Store Manager role for day-to-day catalogue, order fulfilment and product-review operations. Assign this role to client store staff. The existing Product Manager and Shop Manager roles, and the `midr_lsam_login_settings` option, are retained for existing installations.

The client role can create and edit products, upload media, update existing order status and add order notes, approve or hold product reviews, and edit its own profile. It cannot delete products or orders, manage WordPress users, plugins, themes, technical settings, WooCommerce configuration, or MIDR plugin settings. Global size and colour terms are protected from client creation, edits, and deletion. Product variation prices remain native WooCommerce controls; train staff to preserve each store's approved variation structure and surcharge rules.

== Description ==

MIDR Login & Store Access Manager is a lightweight plugin for customizing the WordPress login page and creating restricted store staff roles for WooCommerce stores.

Version 1.2.0 focuses on:

* Custom WordPress login page styling.
* Login customization settings under Settings > MIDR Login Manager.
* A restricted Product Manager role.
* A restricted Shop Manager role.
* Product Manager access to products, media, dashboard, and profile.
* Optional Product Manager access to WooCommerce Orders.
* Shop Manager access to dashboard, orders, products, media, customers, coupons, analytics, marketing, safe payments overview, and profile.
* Protection against access to sensitive admin areas.

The Product Manager role is intentionally limited and does not receive administrator, plugin, theme, settings, user management, WooCommerce management, analytics, payments, marketing, Elementor, Blocksy, Jetpack, or WPForms capabilities.

The Shop Manager role is broader than Product Manager but still does not receive administrator, plugin, theme, WordPress settings, user management, WooCommerce settings, migration, theme builder, or payment configuration access.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/`.
2. Activate the plugin through the WordPress Plugins screen.
3. Configure login page options under Settings > MIDR Login Manager.
4. Assign the Product Manager role to users who should manage products only.
5. Assign the Shop Manager role to users who should manage store operations without technical website access.

== Frequently Asked Questions ==

= Does this plugin delete users, products, or media on uninstall? =

No. Version 1.0.0 only removes the plugin login settings option on uninstall.

= Does this plugin remove the Product Manager role on uninstall? =

No. Roles are preserved in Version 1.0.0.

= Can Product Managers manage WooCommerce settings? =

No. Product Managers cannot manage WooCommerce settings, payments, analytics, marketing, reports, status, or extensions.

= Can Product Managers access orders? =

Yes, but only when the administrator enables Orders Access on the MIDR Login Manager settings page.

= What can Shop Managers access? =

Shop Managers can access dashboard, orders, products, media, customers, coupons, analytics, marketing, safe payments overview, and profile.

= Can Shop Managers access plugins, themes, settings, or users? =

No. Shop Managers are blocked from technical website administration areas.

== Changelog ==

= 1.3.0 =
* Added a dedicated least-privilege Client Store Manager role without altering existing manager roles.
* Added product-review moderation scoped to WooCommerce product reviews, a restricted store overview, and explicit admin route, protected-term and order-mutation guards.
* Preserved configurable login branding and legacy settings.

= 1.2.1 =
* Limited the Product Manager order editor UI to read-only order details; fulfilment status updates remain available through the safe order-list actions.
* Hid customer assignment, order-date, payment-link and custom-field mutation controls for Product Managers.

= 1.2.0 =
* Restricted Product Manager order access to viewing and fulfilment status updates.
* Blocked new-order routes and non-fulfilment order mutation AJAX actions for Product Managers.
* Removed refund, line-item, customer-edit, note, email-action, and destructive bulk controls from the Product Manager order interface.

= 1.1.9 =
* Allowed authenticated product and permitted-order editor POST requests to reach WordPress save handling by resolving the submitted `post_ID`.

= 1.1.8 =
* Added the full product capability set needed to manage existing, private, and variation-backed catalogue data.
* Reduced optional Product Manager order access to view and fulfilment editing capabilities; order creation, publishing, and deletion are not granted.
* Added Product Manager HPOS order meta-capability compatibility.
* Made the configured login heading render visibly on the login page.

= 1.1.7 =
* Added late admin menu JavaScript cleanup for stubborn Elementor menu rendering.

= 1.1.6 =
* Added late admin menu cleanup styles for stubborn Elementor, GetWooPlugins, and WooCommerce Extensions menu items.

= 1.1.5 =
* Renamed the MIDR custom role display name to MIDR Shop Manager to avoid confusion with WooCommerce's native Shop manager role.
* Improved hiding of Elementor, GetWooPlugins, and WooCommerce Extensions menus for Shop Managers.

= 1.1.4 =
* Added compatibility for both MIDR Shop Manager and WooCommerce native shop_manager role slugs.
* Synced Shop Manager store-operation capabilities to both supported Shop Manager roles.

= 1.1.3 =
* Added WooCommerce HPOS meta capability mapping for Shop Manager order edit and bulk actions.

= 1.1.2 =
* Added WooCommerce HPOS order edit compatibility for Shop Managers.
* Added create order capability for Shop Managers.
* Improved hiding of WooCommerce Extensions submenu for Shop Managers.

= 1.1.1 =
* Added fuller Shop Manager order capabilities for WooCommerce Orders row selection and bulk order actions.

= 1.1.0 =
* Added restricted Shop Manager role.
* Added Shop Manager login redirects to WooCommerce Orders.
* Added Shop Manager access to store operation areas.
* Blocked Shop Manager access to plugins, themes, settings, users, tools, migration, builder, and payment configuration areas.
* Added version-based role setup for safer upgrades from Version 1.0.0.

= 1.0.0 =
* Initial release.
* Added custom login page settings.
* Added Product Manager role.
* Added Product Manager admin menu restrictions.
* Added direct URL blocking for restricted admin areas.
* Added optional Orders Access for Product Managers.
