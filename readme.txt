=== StockPulse - WooCommerce Back-In-Stock Notifier ===
Contributors: stockpulseteam
Tags: woocommerce, back in stock, notify, sms, kavenegar, out of stock
Requires at least: 5.8
Tested up to: 6.4
Requires PHP: 7.4
Stable tag: 1.0.4
License: GPL-2.0+
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Notify customers via SMS when out-of-stock WooCommerce products become available again.

== Description ==

StockPulse is a WooCommerce extension that allows customers to subscribe for back-in-stock notifications via SMS. When a product becomes available, subscribers are automatically notified.

**Features:**

* SMS notifications via Kavenegar (Pattern & Plain text)
* Support for simple and variable products
* Automatic notifications on stock status change
* Admin waitlist management with filters and search
* CSV export
* Rate limiting and auto-expiration
* Shortcode support: `[stockpulse_form product_id="123"]`
* Unsubscribe link
* RTL and i18n ready
* Action Scheduler for batch processing

== Installation ==

1. Upload the `stockpulse` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Go to StockPulse > Settings to configure your SMS gateway
4. Done!

== Frequently Asked Questions ==

= Does this plugin require WooCommerce? =
Yes, WooCommerce must be installed and active.

= Which SMS gateways are supported? =
Currently Kavenegar is supported. More gateways can be added via the driver interface.

= Does it support variable products? =
Yes, customers can subscribe for specific variations.

== Changelog ==

= 1.0.4 =
* Added Notification Logs admin page (`stockpulse-logs`) with status filter, date range filter, search, pagination, and Jalali date support.
* Fixed SMS gateway Test Connection and Send Test SMS to test the currently selected gateway and disable test buttons when credentials are missing.
* Masked saved SMS API keys/passwords with an Edit toggle button to unlock and replace them.
* Added active waitlist subscriber count link inside the product edit `submitdiv` box and `product_id` filtering on the Waitlist page.
* Fixed manual Notify actions on the Waitlist page so out-of-stock or previously failed items can be notified and logged properly.
* Updated translation template (`stockpulse.pot`) and Persian translation (`stockpulse-fa_IR.po` / `.mo`).

= 1.0.3 =
* Optimized frontend asset loading so CSS/JS are only enqueued on out-of-stock products or active shortcodes while keeping page caching compatibility.
* Synced guest subscription cookie state for simple products on cached pages.
* Added sortable "Total Requests" and "Active Waiting" columns to the Statistics page.
* Prefilled logged-in users' phone numbers in the waitlist form.
* Fixed 404 error on the My Account `stockpulse-waitlist` endpoint by registering the WooCommerce query var and flushing rewrite rules.

= 1.0.0 =
* Initial release
