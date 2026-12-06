=== HDWebmobile Quick Reorder ===
Contributors: htrxuan
Donate link: https://paypal.me/htrxuan/20
Tags: reorder, order again, purchase lists, quick order, b2b
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
Requires Plugins: woocommerce
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

One-click reorder, saved purchase lists and add-by-SKU for repeat and wholesale buyers, right in My Account, with prices and stock checked live.

== Description ==

Customers who buy the same things again and again (offices, restaurants, salons, wholesale buyers) should not have to search the shop every time. HDWebmobile Quick Reorder gives them three shortcuts in their My Account area.

**1. Reorder.** A "Reorder" button on every past order puts the same products and quantities back in the cart, including the exact variation they bought.

**2. Purchase lists.** Customers save named lists, such as "Monthly restock", from their current cart or from a past order. From a list they adjust quantities, tick what they need this time, and add it all to the cart in one click.

**3. Add by SKU.** A quick-order box where customers paste lines like `ABC-123, 4` to add products straight to the cart or to a list. Unknown SKUs are listed so nothing is missed silently.

Products always go into the cart at today's price. Anything that is no longer for sale or out of stock is skipped, with a message naming it.

= Technical & Security Highlights =
* Every action needs a logged-in customer and a nonce for that action.
* Customers can only reorder their own orders and only see and change their own lists; the customer is always taken from the login, never from the request.
* Prices are never stored in lists; the cart always uses the product's current price.
* Quantities are capped and every product id is checked before anything is added.
* **HPOS compatible.** Declared compatible with WooCommerce High-Performance Order Storage. Order data, where used, goes through the WooCommerce order API.

= Scope & Limitations =
* Customers need an account: guest orders cannot be reordered.
* Up to 20 lists per customer and 200 products per list.
* No list sharing between customers in this version.

== External services ==

This plugin can connect to the WordPress.org Plugin Directory API (api.wordpress.org), but only after an administrator clicks "Look up on WordPress.org" on the WooCommerce > HDWebmobile page. The lookup asks which plugins by the author "htrxuan" are listed on WordPress.org, so newly released HDWebmobile plugins can be installed from that page. It runs at most twice a day, only while an administrator who can install plugins views that page, and it can be turned off again with "Stop looking up". The request contains only the author name, plus the information WordPress sends with every request (your site's address and WordPress version in the user agent). No store, order or customer data is sent. WordPress.org privacy policy: https://wordpress.org/about/privacy/

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/hdwebmobile-quick-reorder` directory, or install the plugin through the WordPress plugins screen directly.
2. Activate the plugin through the 'Plugins' screen in WordPress. WooCommerce must already be installed and active.
3. Optional: go to **WooCommerce > HDWebmobile > Quick Reorder** to switch any of the three features off.

== How to Use ==

= For customers =
* **Reorder:** My Account > Orders > Reorder.
* **Save a list:** My Account > Purchase lists > Save current cart as a list, or open a past order and click "Save as purchase list".
* **Use a list:** open it, change quantities if needed, tick products (or none for all) and click Add to cart.
* **Add by SKU:** paste "SKU, quantity" lines in the Quick order box.

= For store owners =
Nothing to set up. Each feature can be switched off on the settings screen.

== Frequently Asked Questions ==

= Which orders show the Reorder button? =
Every order except failed, cancelled and unpaid ones.

= What happens to products that are no longer available? =
They are skipped and the customer sees a message naming them; the rest are added.

= Where are lists stored? =
In each customer's own account data. Deleting the plugin removes them.

== Screenshots ==

1. The Reorder button on My Account > Orders.
2. A purchase list.
3. The quick order box.

== Changelog ==

= 1.0.0 =
* Initial release: reorder, purchase lists from cart or past orders, and add-by-SKU.
