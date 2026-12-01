=== Silvercover SMS Stock Alerts for WooCommerce ===
Contributors: silvercover
Tags: woocommerce, back in stock, sms, kavenegar, waitlist
Requires at least: 5.8
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.4
License: GPL-2.0+
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Notify customers via SMS when out-of-stock WooCommerce products become available again.

== Description ==

Silvercover SMS Stock Alerts for WooCommerce is a WooCommerce extension that allows customers to subscribe for back-in-stock notifications via SMS. When a product becomes available, subscribers are automatically notified.

**Features:**

* SMS notifications via Kavenegar, SMS.ir, MeliPayamak, Twilio, and Vonage (Pattern & Plain text)
* Support for simple and variable products
* Automatic notifications on stock status change
* Admin waitlist management with filters and search
* CSV export
* Rate limiting and auto-expiration
* Shortcode support: `[silvercover_sms_stock_form product_id="123"]`
* Unsubscribe link
* RTL and i18n ready
* Action Scheduler for batch processing

== Installation ==

1. Upload the `silvercover-sms-stock` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Go to Silvercover SMS Stock Alerts for WooCommerce > Settings to configure your SMS gateway
4. Done!

== Frequently Asked Questions ==

= Does this plugin require WooCommerce? =
Yes, WooCommerce must be installed and active.

= Which SMS gateways are supported? =
Currently Kavenegar, SMS.ir, MeliPayamak, Twilio, and Vonage are supported. More gateways can be added via the driver interface.

= Does it support variable products? =
Yes, customers can subscribe for specific variations.

== External services ==

This plugin connects to third-party SMS gateway APIs to send back-in-stock SMS notifications, send test SMS messages, and verify account credentials/credit balance. Only the SMS gateway you select and configure in the plugin settings is contacted.

= Kavenegar =
Used to send back-in-stock SMS notifications (plain text or pattern/lookup), send test SMS messages, and check account credit when Kavenegar is selected as the SMS gateway.
Data sent: Your Kavenegar API key, sender line number, recipient phone number, and message content (or pattern name and product/customer tokens) whenever a restock notification is dispatched or a test/connection check is triggered by an administrator.
Service provider: [Kavenegar](https://kavenegar.com/) ([Registration & Terms](https://console.kavenegar.com/membership/signup), [About & Contact](https://kavenegar.com/support/about)).

= SMS.ir =
Used to send back-in-stock SMS notifications (plain text or template verification), send test SMS messages, and check account credit when SMS.ir is selected as the SMS gateway.
Data sent: Your SMS.ir API key, sender line number, recipient phone number, and message content (or template ID and parameters) whenever a restock notification is dispatched or a test/connection check is triggered by an administrator.
Service provider: [SMS.ir](https://sms.ir/) ([Terms & Conditions and Privacy](https://sms.ir/terms-and-conditions/)).

= MeliPayamak =
Used to send back-in-stock SMS notifications (plain text or pattern), send test SMS messages, and check account credit when MeliPayamak is selected as the SMS gateway.
Data sent: Your MeliPayamak username and password, sender line number, recipient phone number, and message content (or pattern body ID and parameters) whenever a restock notification is dispatched or a test/connection check is triggered by an administrator.
Service provider: [MeliPayamak](https://www.melipayamak.com/) ([Terms & Rules](https://www.melipayamak.com/rules/)).

= Twilio =
Used to send back-in-stock SMS notifications, send test SMS messages, and check account status when Twilio is selected as the SMS gateway.
Data sent: Your Twilio Account SID and Auth Token, sender number or Messaging Service SID, recipient phone number, and message body whenever a restock notification is dispatched or a test/connection check is triggered by an administrator.
Service provider: [Twilio](https://www.twilio.com/) ([Terms of Service](https://www.twilio.com/en-us/legal/tos), [Privacy Notice](https://www.twilio.com/en-us/legal/privacy)).

= Vonage =
Used to send back-in-stock SMS notifications, send test SMS messages, and check account balance when Vonage is selected as the SMS gateway.
Data sent: Your Vonage API key and API secret, sender name/number, recipient phone number, and message text whenever a restock notification is dispatched or a test/connection check is triggered by an administrator.
Service provider: [Vonage](https://www.vonage.com/) ([Terms of Use](https://www.vonage.com/legal/communications-apis/terms-of-use/), [Privacy Policy](https://www.vonage.com/legal/privacy-policy/)).

== Changelog ==

= 1.0.4 =
* Added Notification Logs admin page (`silvercover-sms-stock-logs`) with status filter, date range filter, search, pagination, and Jalali date support.
* Fixed SMS gateway Test Connection and Send Test SMS to test the currently selected gateway and disable test buttons when credentials are missing.
* Masked saved SMS API keys/passwords with an Edit toggle button to unlock and replace them.
* Added active waitlist subscriber count link inside the product edit `submitdiv` box and `product_id` filtering on the Waitlist page.
* Fixed manual Notify actions on the Waitlist page so out-of-stock or previously failed items can be notified and logged properly.
* Updated translation template (`silvercover-sms-stock.pot`) and Persian translation (`silvercover-sms-stock-fa_IR.po` / `.mo`).

= 1.0.3 =
* Optimized frontend asset loading so CSS/JS are only enqueued on out-of-stock products or active shortcodes while keeping page caching compatibility.
* Synced guest subscription cookie state for simple products on cached pages.
* Added sortable "Total Requests" and "Active Waiting" columns to the Statistics page.
* Prefilled logged-in users' phone numbers in the waitlist form.
* Fixed 404 error on the My Account `silvercover-sms-stock-waitlist` endpoint by registering the WooCommerce query var and flushing rewrite rules.

= 1.0.0 =
* Initial release
