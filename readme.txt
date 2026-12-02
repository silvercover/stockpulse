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

= How do WooCommerce back-in-stock SMS notifications work? =
Customers enter their phone number on an out-of-stock product page. When the product becomes available again, the plugin automatically sends an SMS notification through the configured SMS gateway.

= Can guest customers subscribe to stock notifications? =
Yes. Both guest and registered customers can subscribe. Administrators can also restrict subscriptions to guests or logged-in customers only.

= Do I need an SMS gateway account? =
Yes. You need an active account with one of the supported SMS providers and valid API credentials.

= Are there any additional SMS costs? =
SMS charges depend on your selected SMS provider and its pricing plans.

= Can I customize the SMS notification message? =
Yes. You can customize the SMS message through the plugin settings. Available template options depend on the selected SMS gateway.

= Does the plugin support pattern-based SMS notifications? =
Yes. Pattern-based or template-based SMS notifications are supported by compatible SMS gateways, including Kavenegar, SMS.ir, and MeliPayamak.

= Can I test my SMS gateway before enabling notifications? =
Yes. The plugin provides Test Connection and Send Test SMS options to help you verify your SMS gateway configuration.

= Can I customize the appearance of the stock notification form? =
Yes. You can customize the form heading, description, button text, colors, and button border radius through the plugin settings.

= Can I change the position of the Notify Me form? =
Yes. The notification form can be displayed before the product price, after the price, in place of the Add to Cart button, or after the product gallery. The exact position may depend on your WooCommerce theme.

= Does the plugin support shortcodes? =
Yes. You can use the shortcode `[silvercover_sms_stock_form product_id="123"]` to display the notification form for a specific product.

= Can I disable stock notifications for individual products? =
Yes. You can disable the notification form for individual products from the Inventory tab in the WooCommerce product editor.

= Can administrators manage the customer waitlist? =
Yes. The plugin includes a dedicated waitlist management page where administrators can search, filter, manage subscriptions, and manually send notifications.

= Can I export the WooCommerce waitlist to CSV? =
Yes. Administrators can export waitlist subscription data to a CSV file for reporting and analysis.

= Can customers unsubscribe from stock alerts? =
Yes. Customers can cancel their subscriptions. Registered customers can also access their waitlist through the WooCommerce My Account page.

= Can customers subscribe to the same product multiple times? =
The plugin checks for existing active subscriptions to help prevent duplicate registrations for the same product or variation.

= Do waitlist subscriptions expire automatically? =
Yes. Subscriptions expire after 90 days by default. Administrators can customize the expiration period or disable automatic expiration entirely.

= Does the plugin prevent subscription spam? =
The plugin includes configurable IP-based rate limiting to help prevent excessive subscription requests and abuse.

= Can I view sent and failed SMS notifications? =
Yes. The Notification Logs page allows administrators to review notification records and filter them by status and date range.

= Does the plugin support large product waitlists? =
The plugin uses Action Scheduler and batch processing to handle multiple stock notifications.

= Does the plugin support multilingual and RTL websites? =
Yes. The plugin is translation-ready and supports right-to-left (RTL) layouts.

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
