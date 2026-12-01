
<div align="center">

# Silvercover SMS Stock Alerts for WooCommerce

### WooCommerce Back-in-Stock SMS Notifier

**Never miss a sale because of an out-of-stock product.**

![Version](https://img.shields.io/badge/Version-1.0.4-blue)
![WordPress](https://img.shields.io/badge/WordPress-5.8%2B-21759B)
![WooCommerce](https://img.shields.io/badge/WooCommerce-5.0%2B-96588A)
![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4)
![License](https://img.shields.io/badge/License-GPL--2.0%2B-green)
![Security](https://img.shields.io/badge/Security-Hardened-green)
![RTL](https://img.shields.io/badge/RTL-Supported-orange)

[English](#english) | [فارسی](#persian)

</div>

---

<a id="english"></a>

## 📖 Overview

**Silvercover SMS Stock Alerts for WooCommerce** is a WooCommerce extension designed to automatically notify customers via SMS when out-of-stock products become available again.

Instead of losing potential customers due to unavailable products, Silvercover SMS Stock Alerts for WooCommerce allows visitors to join a product waitlist and receive an SMS notification as soon as the requested product is restocked.

Built with a modular architecture, Silvercover SMS Stock Alerts for WooCommerce focuses on security, scalability, extensibility, and seamless WooCommerce integration.

## ✨ Features

- Automatic back-in-stock SMS notifications
- Support for simple and variable WooCommerce products
- Product variation-specific subscriptions
- Guest and registered user subscriptions
- Multiple Iranian SMS gateway integrations
- Customizable SMS templates
- Pattern-based and plain-text SMS delivery
- Administrative waitlist management
- Subscription search and filtering
- CSV data export
- Statistics and notification reports
- Customer subscription management
- Shortcode integration
- Secure unsubscribe functionality
- Configurable subscription rate limiting
- Automatic subscription expiration
- Background batch processing
- RTL and Persian language support
- Modular and extensible SMS driver architecture

## 📱 Supported SMS Gateways

| Gateway | Integration |
|---------|-------------|
| Kavenegar | ✅ Supported |
| SMS.ir | ✅ Supported |
| MeliPayamak | ✅ Supported |

Additional SMS providers can be integrated through the existing SMS driver interface.

## ⚙️ How It Works

1. A WooCommerce product becomes unavailable.
2. A customer enters their mobile number in the notification form.
3. Silvercover SMS Stock Alerts for WooCommerce registers the customer's subscription.
4. The product is restocked by the store administrator.
5. Silvercover SMS Stock Alerts for WooCommerce detects the stock status change.
6. Notification tasks are processed through the background queue.
7. Customers receive an SMS informing them that the product is available again.

## 🔐 Security

Silvercover SMS Stock Alerts for WooCommerce v1.0.2 introduces several security and reliability improvements:

- IDOR vulnerability mitigation
- User ID-based subscription ownership verification
- Secure 256-bit guest ownership tokens
- SHA-256 token hashing
- AES-256-GCM encryption for SMS credentials
- Secure cookie configuration
- Server-side subscription authorization
- Database-level atomic notification locking
- Unique database constraints for active subscriptions
- Product and variation validation
- Server-side form visibility enforcement
- WordPress nonce verification
- Input sanitization and output escaping
- Prepared SQL statements
- Automatic database and credential migration

Atomic database claims reduce the risk of duplicate SMS dispatch during concurrent execution.

Exactly-once SMS delivery cannot be guaranteed without provider-level idempotency.

## 🚀 Performance

Silvercover SMS Stock Alerts for WooCommerce uses bounded background processing to reduce server resource consumption.

- Action Scheduler integration
- WP-Cron fallback
- Keyset pagination
- Maximum of 20 subscriptions per notification job
- Database-level concurrency protection
- Incremental background queue processing
- Non-autoloaded encrypted SMS credentials

## 📋 Requirements

| Requirement | Minimum |
|-------------|---------|
| WordPress | 5.8 |
| WooCommerce | 5.0 |
| PHP | 7.4 |
| MySQL | 5.7 recommended |
| MariaDB | 10.2 recommended |
| OpenSSL | Required |
| HTTPS | Recommended |

Database support for generated columns and unique indexes is required for the v1.0.2 subscription schema.

## 📦 Installation

### Method 1: WordPress Dashboard

1. Download the plugin ZIP file.
2. Log in to your WordPress dashboard.
3. Navigate to **Plugins → Add New → Upload Plugin**.
4. Upload the Silvercover SMS Stock Alerts for WooCommerce ZIP file.
5. Install and activate the plugin.
6. Navigate to **Silvercover SMS Stock Alerts for WooCommerce → Settings**.
7. Configure your preferred SMS gateway.
8. Test your SMS configuration.

### Method 2: Manual Installation

1. Download and extract the repository.
2. Rename the plugin directory to `silvercover-sms-stock`.
3. Upload it to:

       /wp-content/plugins/silvercover-sms-stock/

4. Activate Silvercover SMS Stock Alerts for WooCommerce from the WordPress Plugins page.
5. Configure the plugin settings.

## 🧩 Shortcodes

Display the notification form for a specific product:

```text
[silvercover_sms_stock_form product_id="123"]
```

Display the notification form for a specific product variation:

```text
[silvercover_sms_stock_form product_id="123" variation_id="456"]
```

Replace the example IDs with valid WooCommerce product and variation IDs.

## 🔑 Credential Encryption

SMS gateway credentials are encrypted using AES-256-GCM.

By default, Silvercover SMS Stock Alerts for WooCommerce derives its encryption key from WordPress security salts.

An optional dedicated encryption secret can be defined in `wp-config.php`:

```php
define('SILVERCOVER_SMS_STOCK_SECRET_KEY', 'YOUR_UNIQUE_RANDOM_SECRET');
```

Use a securely generated, high-entropy secret.

**Important:**

- Keep your encryption secret private.
- Never commit it to GitHub.
- Preserve it in secure backups.
- Changing the encryption secret may require re-entering SMS credentials.
- Historical database backups may still contain unencrypted credentials.

## 🏗️ Project Structure

```text
silvercover-sms-stock/
├── assets/
│   ├── css/
│   └── js/
├── includes/
│   ├── admin/
│   ├── channels/
│   ├── frontend/
│   ├── interfaces/
│   ├── sms-drivers/
│   ├── class-activator.php
│   ├── class-core.php
│   ├── class-database.php
│   ├── class-notification-manager.php
│   ├── class-rate-limiter.php
│   ├── class-secrets.php
│   └── class-subscription-manager.php
├── languages/
├── templates/
├── autoload.php
├── silvercover-sms-stock.php
├── uninstall.php
├── SECURITY-UPDATE.txt
├── readme.txt
└── README.md
```

## 📝 Changelog

### v1.0.4 — Notification Logs, SMS Settings UX & Manual Notify Fixes

- Added a **Notification Logs** admin page (`silvercover-sms-stock-logs`) with status filter, date range filter, search, pagination, and Jalali (`wp_date`) date formatting.
- Fixed SMS gateway **Test Connection** and **Send Test SMS** to target the selected gateway in the dropdown and disable test buttons when credentials are missing.
- Masked saved SMS API keys and passwords with an **Edit** button to safely unlock and replace them.
- Added active waitlist count inside the product edit `submitdiv` box linking directly to that product's active waitlist (`product_id` filter).
- Fixed manual single and bulk **Notify** actions on the Waitlist page so notifications and failure logs are recorded properly.
- Updated `silvercover-sms-stock.pot` and Persian translation (`silvercover-sms-stock-fa_IR.po` / `.mo`).

### v1.0.3 — Performance, UX & Endpoint Fixes

- Restricted frontend CSS/JS and inline styles to out-of-stock products (or variable products with out-of-stock variations) and active shortcodes, preserving full compatibility with page caching plugins.
- Added client-side cookie subscription sync for simple products on cached pages.
- Added ascending/descending sorting for **Total Requests** and **Active Waiting** columns on the Statistics page (`silvercover-sms-stock-stats`).
- Automatically prefilled the phone input for logged-in users from `billing_phone`, `shipping_phone`, `mobile`, `phone`, `digits_phone_no`, phone-formatted `user_login`, or previous subscriptions.
- Fixed the 404 Not Found error on `/my-account/silvercover-sms-stock-waitlist/` by registering the WooCommerce query var and flushing rewrite rules on activation/update.

### v1.0.2 — Security & Performance Update

- Fixed unauthorized subscription cancellation.
- Removed IP-based subscription ownership verification.
- Introduced secure guest ownership tokens.
- Added AES-256-GCM credential encryption.
- Implemented database-level atomic notification locking.
- Improved product and variation validation.
- Prevented duplicate active subscriptions.
- Optimized notification queue processing.
- Enforced form visibility rules on the server.
- Added automatic database and credential migration.

### v1.0.0 — Initial Release

- Core back-in-stock notification functionality
- WooCommerce integration
- SMS gateway architecture
- Administrative waitlist management

## 🧪 Testing Status

- PHP syntax validation: Passed
- Isolated encryption tests: Passed
- Encryption tampering detection: Passed
- Live WooCommerce integration: Pending
- Database migration integration tests: Pending
- Concurrent worker tests: Pending
- Live SMS gateway tests: Pending

Testing in a staging environment is recommended before production deployment.

## ⚠️ Upgrade Notes

Before upgrading to v1.0.2:

- Back up your WordPress database.
- Verify OpenSSL availability.
- Verify database compatibility.
- Preserve your encryption secret.
- Test your configured SMS gateway.
- Review pending notification jobs.

Legacy guest subscriptions remain active, but their previous cookies are no longer accepted as proof of ownership.

Ambiguous or failed SMS deliveries are not automatically retried. Provider logs should be reviewed before manually resolving these records.

## 🗺️ Roadmap

Potential future improvements:

- [ ] OTP mobile number verification
- [ ] Advanced multi-layer rate limiting
- [ ] CAPTCHA and bot protection
- [ ] Email notification channel
- [ ] Enhanced privacy and data retention controls
- [ ] Advanced notification analytics
- [ ] Additional SMS gateway integrations
- [ ] Automated integration testing
- [ ] REST API integration
- [ ] Improved security event logging

## 🤝 Contributing

Contributions, bug reports, feature requests, and security improvements are welcome.

1. Fork the repository.
2. Create a new feature or bug-fix branch.
3. Commit your changes.
4. Push your branch.
5. Submit a pull request.

Please follow WordPress coding standards and secure development practices.

## 🛡️ Security Reporting

If you discover a security vulnerability, please report it privately to the repository maintainer.

Avoid publicly disclosing vulnerabilities or sensitive customer data before a fix is available.

## 📄 License

Silvercover SMS Stock Alerts for WooCommerce is released under the GNU General Public License v2.0 or later.

See the [GPL License](https://www.gnu.org/licenses/gpl-2.0.html) for more information.

---

<a id="persian"></a>

<div dir="rtl">

# Silvercover SMS Stock Alerts for WooCommerce

### افزونه اطلاع‌رسانی پیامکی موجود شدن محصولات ووکامرس

**محصول ناموجود، به معنی مشتری ازدست‌رفته نیست.**

## 📖 معرفی افزونه

Silvercover SMS Stock Alerts for WooCommerce افزونه‌ای برای فروشگاه‌های اینترنتی مبتنی بر وردپرس و ووکامرس است که امکان اطلاع‌رسانی خودکار به مشتریان هنگام موجود شدن مجدد محصولات را فراهم می‌کند.

کاربران می‌توانند شماره موبایل خود را در صفحه محصولات ناموجود ثبت کنند تا به محض موجود شدن مجدد محصول، پیامک اطلاع‌رسانی دریافت کنند.

این افزونه با معماری ماژولار و با تمرکز بر امنیت، عملکرد، توسعه‌پذیری و سازگاری با ووکامرس طراحی شده است.

## 🎯 اهداف افزونه

- جلوگیری از ازدست‌رفتن مشتریان بالقوه
- افزایش نرخ تبدیل بازدیدکننده به خریدار
- بازگرداندن مشتریان به فروشگاه
- اطلاع‌رسانی خودکار موجودی محصولات
- شناسایی میزان تقاضای محصولات ناموجود
- کاهش نیاز به پیگیری دستی مشتریان
- بهبود تجربه خرید کاربران

## ✨ امکانات و قابلیت‌ها

- ارسال خودکار پیامک هنگام موجود شدن محصولات
- پشتیبانی از محصولات ساده و متغیر
- ثبت اشتراک برای متغیرهای اختصاصی محصول
- پشتیبانی از کاربران عضو و مهمان
- اتصال به چندین پنل پیامکی ایرانی
- ارسال پیامک عادی و الگویی
- امکان شخصی‌سازی متن پیامک
- مدیریت لیست انتظار مشتریان
- جست‌وجو و فیلتر اشتراک‌ها
- خروجی CSV
- گزارش‌ها و آمار اطلاع‌رسانی
- مدیریت اشتراک از حساب کاربری
- پشتیبانی از شورت‌کد
- قابلیت لغو اشتراک
- محدودسازی تعداد درخواست‌ها
- انقضای خودکار اشتراک‌ها
- پردازش دسته‌ای پیامک‌ها
- پشتیبانی از زبان فارسی و راست‌چین
- معماری توسعه‌پذیر درگاه‌های پیامکی

## 📱 پنل‌های پیامکی پشتیبانی‌شده

| پنل پیامکی | وضعیت |
|------------|-------|
| کاوه‌نگار | ✅ پشتیبانی می‌شود |
| SMS.ir | ✅ پشتیبانی می‌شود |
| ملی پیامک | ✅ پشتیبانی می‌شود |

به دلیل معماری ماژولار افزونه، امکان توسعه و اضافه کردن سایر سرویس‌های پیامکی نیز وجود دارد.

## ⚙️ نحوه عملکرد افزونه

1. موجودی یک محصول در فروشگاه به پایان می‌رسد.
2. فرم اطلاع‌رسانی در صفحه محصول نمایش داده می‌شود.
3. کاربر شماره موبایل خود را ثبت می‌کند.
4. درخواست کاربر در لیست انتظار ذخیره می‌شود.
5. مدیر فروشگاه موجودی محصول را افزایش می‌دهد.
6. افزونه تغییر وضعیت موجودی را تشخیص می‌دهد.
7. درخواست‌های ارسال پیامک وارد صف پردازش می‌شوند.
8. پیامک اطلاع‌رسانی برای مشتریان ارسال می‌شود.

## 🔐 امنیت افزونه

در نسخه 1.0.2 مجموعه‌ای از اصلاحات امنیتی و زیرساختی اعمال شده است:

- رفع مشکل دسترسی غیرمجاز به اشتراک سایر کاربران
- حذف IP از فرایند احراز مالکیت اشتراک
- احراز مالکیت کاربران عضو بر اساس شناسه حساب
- تولید توکن امن ۲۵۶ بیتی برای کاربران مهمان
- ذخیره هش توکن‌ها با SHA-256
- رمزنگاری اطلاعات پنل پیامکی با AES-256-GCM
- استفاده از کوکی‌های امن
- پیاده‌سازی Atomic Lock در سطح دیتابیس
- جلوگیری از ثبت اشتراک فعال تکراری
- اعتبارسنجی محصولات و متغیرها
- اعمال محدودیت نمایش فرم در سمت سرور
- استفاده از Nonce وردپرس
- پاک‌سازی و اعتبارسنجی ورودی‌ها
- محافظت از خروجی‌های HTML
- استفاده از Prepared Statements
- مهاجرت خودکار ساختار دیتابیس و اطلاعات محرمانه

قفل اتمیک دیتابیس احتمال ارسال تکراری پیامک در پردازش‌های هم‌زمان را کاهش می‌دهد؛ بااین‌حال تضمین ارسال دقیقاً یک‌بار به قابلیت‌های سرویس پیامکی نیز وابسته است.

## 🚀 بهینه‌سازی عملکرد

استاک پالس از پردازش پس‌زمینه و دسته‌ای برای کاهش مصرف منابع سرور استفاده می‌کند.

- استفاده از Action Scheduler
- پشتیبانی از WP-Cron به‌عنوان مسیر جایگزین
- استفاده از Keyset Pagination
- پردازش حداکثر ۲۰ اشتراک در هر وظیفه ارسال
- جلوگیری از دریافت یکجای تمام اشتراک‌ها
- کنترل هم‌زمانی در سطح دیتابیس
- غیرفعال بودن Autoload اطلاعات محرمانه

## 📋 پیش‌نیازهای نصب

| پیش‌نیاز | حداقل نسخه |
|----------|------------|
| وردپرس | 5.8 |
| ووکامرس | 5.0 |
| PHP | 7.4 |
| MySQL | نسخه 5.7 به بالا پیشنهاد می‌شود |
| MariaDB | نسخه 10.2 به بالا پیشنهاد می‌شود |
| OpenSSL | الزامی |
| HTTPS | توصیه می‌شود |

دیتابیس باید از Generated Columns و Unique Index پشتیبانی کند.

## 📦 راهنمای نصب

### نصب از پیشخوان وردپرس

1. فایل ZIP افزونه را دریافت کنید.
2. وارد پیشخوان وردپرس شوید.
3. به بخش افزونه‌ها و افزودن افزونه مراجعه کنید.
4. گزینه بارگذاری افزونه را انتخاب کنید.
5. فایل ZIP را بارگذاری و نصب کنید.
6. افزونه را فعال کنید.
7. وارد بخش تنظیمات Silvercover SMS Stock Alerts for WooCommerce شوید.
8. پنل پیامکی موردنظر خود را تنظیم کنید.
9. عملکرد ارسال پیامک را آزمایش کنید.

### نصب دستی

فایل‌های افزونه را در مسیر زیر قرار دهید:

</div>

```text
/wp-content/plugins/silvercover-sms-stock/
```

<div dir="rtl">

سپس افزونه را از پیشخوان وردپرس فعال کنید.

## 🧩 شورت‌کدها

نمایش فرم اطلاع‌رسانی برای یک محصول مشخص:

</div>

```text
[silvercover_sms_stock_form product_id="123"]
```

<div dir="rtl">

نمایش فرم اطلاع‌رسانی برای یک متغیر مشخص از محصول:

</div>

```text
[silvercover_sms_stock_form product_id="123" variation_id="456"]
```

<div dir="rtl">

شناسه‌های نمونه را با شناسه واقعی محصول و متغیر آن جایگزین کنید.

## 🔑 رمزنگاری اطلاعات پنل پیامکی

اطلاعات محرمانه پنل پیامکی با الگوریتم AES-256-GCM رمزنگاری می‌شوند.

افزونه به‌صورت پیش‌فرض از کلیدهای امنیتی وردپرس برای مشتق‌سازی کلید رمزنگاری استفاده می‌کند.

برای تعریف کلید اختصاصی می‌توانید تنظیم زیر را در فایل `wp-config.php` قرار دهید:

</div>

```php
define('SILVERCOVER_SMS_STOCK_SECRET_KEY', 'YOUR_UNIQUE_RANDOM_SECRET');
```

<div dir="rtl">

به‌جای مقدار نمونه، از یک کلید تصادفی و امن استفاده کنید.

**نکات مهم:**

- کلید رمزنگاری را در اختیار افراد دیگر قرار ندهید.
- کلید را در رپوی گیت‌هاب منتشر نکنید.
- از کلید رمزنگاری نسخه پشتیبان امن تهیه کنید.
- تغییر کلید ممکن است نیازمند ثبت مجدد اطلاعات پنل پیامکی باشد.
- نسخه‌های پشتیبان قدیمی دیتابیس ممکن است همچنان حاوی اطلاعات رمزنگاری‌نشده باشند.

## 📝 تاریخچه تغییرات

### نسخه 1.0.4 — صفحه گزارش ارسال، بهبود تنظیمات پیامک و رفع خطای اطلاع‌رسانی دستی

- افزودن صفحه **گزارش ارسال (`silvercover-sms-stock-logs`)** با فیلتر وضعیت، بازه تاریخی، جستجو، صفحه‌بندی و پشتیبانی از تاریخ شمسی (`wp_date`).
- اصلاح تست اتصال و ارسال پیامک تست برای اجرا روی درگاه انتخاب‌شده در لیست و غیرفعال شدن دکمه‌های تست در نبود اطلاعات.
- نمایش امن کلیدهای API و رمز عبور ذخیره‌شده به‌صورت ستاره‌دار و غیرفعال همراه با دکمه **ویرایش**.
- نمایش تعداد **منتظران اعلام موجودی** در باکس انتشار صفحه ویرایش محصول با لینک مستقیم به لیست انتظار همان محصول (`product_id`).
- رفع خطای ارسال اعلان دستی تکی و گروهی در صفحه لیست انتظار و ثبت کامل لاگ ارسال.
- به‌روزرسانی فایل‌های ترجمه `silvercover-sms-stock.pot` و `silvercover-sms-stock-fa_IR.po` / `.mo`.

### نسخه 1.0.3 — بهینه‌سازی عملکرد، تجربه کاربری و رفع خطای برگه لیست انتظار

- جلوگیری از تزریق و بارگذاری کدهای CSS/JS افزونه در صفحات غیرضروری و محصولات موجود (بارگذاری فقط در محصولات ناموجود یا شورت‌کدهای فعال با حفظ سازگاری کامل با افزونه‌های کش).
- همگام‌سازی وضعیت اشتراک کاربران مهمان از روی کوکی در صفحات کش‌شده برای محصولات ساده.
- افزودن قابلیت مرتب‌سازی صعودی و نزولی ستون‌های **تعداد کل درخواست‌ها** و **انتظار فعال** در جدول پرتقاضاترین محصولات صفحه آمار.
- پر شدن خودکار شماره موبایل کاربران لاگین‌شده در فیلد فرم (از متاهای شماره موبایل، نام کاربری با فرمت موبایل یا آخرین اشتراک ثبت‌شده).
- رفع خطای ۴۰۴ برگه `my-account/silvercover-sms-stock-waitlist/` با ثبت متغیر کوئری ووکامرس و به‌روزرسانی خودکار قوانین بازنویسی (Rewrite Rules).

### نسخه 1.0.2 — به‌روزرسانی امنیت و عملکرد

- رفع آسیب‌پذیری لغو غیرمجاز اشتراک‌ها
- حذف وابستگی احراز مالکیت به آدرس IP
- اضافه شدن سیستم توکن امن کاربران مهمان
- رمزنگاری اطلاعات پنل‌های پیامکی
- پیاده‌سازی قفل اتمیک ارسال پیامک
- بهبود اعتبارسنجی محصولات
- جلوگیری از ثبت اشتراک تکراری
- بهینه‌سازی پردازش دسته‌ای پیامک‌ها
- اعمال محدودیت‌های فرم در سمت سرور
- مهاجرت خودکار اطلاعات و ساختار دیتابیس

### نسخه 1.0.0 — انتشار اولیه

- پیاده‌سازی سیستم اطلاع‌رسانی موجودی
- اتصال به ووکامرس
- معماری درگاه‌های پیامکی
- مدیریت لیست انتظار محصولات

## 🧪 وضعیت آزمایش‌ها

| نوع آزمایش | وضعیت |
|------------|-------|
| بررسی Syntax فایل‌های PHP | موفق |
| آزمایش رمزنگاری اطلاعات | موفق |
| تشخیص دستکاری داده رمزنگاری‌شده | موفق |
| آزمایش عملی ووکامرس | در انتظار انجام |
| آزمایش مهاجرت دیتابیس واقعی | در انتظار انجام |
| آزمایش پردازش هم‌زمان | در انتظار انجام |
| آزمایش ارسال پیامک واقعی | در انتظار انجام |

## ⚠️ نکات مهم قبل از به‌روزرسانی

- از دیتابیس سایت نسخه پشتیبان تهیه کنید.
- از فعال بودن OpenSSL اطمینان حاصل کنید.
- سازگاری نسخه دیتابیس را بررسی کنید.
- کلیدهای رمزنگاری را حفظ کنید.
- ابتدا افزونه را در محیط آزمایشی نصب کنید.
- عملکرد پنل پیامکی را بررسی کنید.

اشتراک‌های قدیمی کاربران مهمان حفظ می‌شوند، اما کوکی‌های قبلی دیگر برای اثبات مالکیت اشتراک معتبر نیستند.

در صورت نامشخص بودن نتیجه ارسال پیامک یا شکست ارسال، تلاش مجدد به‌صورت خودکار انجام نمی‌شود و بررسی گزارش پنل پیامکی ضروری است.

## 🗺️ نقشه راه توسعه

قابلیت‌های پیشنهادی برای نسخه‌های آینده:

- [ ] احراز مالکیت شماره موبایل با OTP
- [ ] محدودسازی پیشرفته و چندلایه درخواست‌ها
- [ ] سیستم مقابله با ربات و CAPTCHA
- [ ] اطلاع‌رسانی از طریق ایمیل
- [ ] مدیریت پیشرفته حریم خصوصی کاربران
- [ ] سیستم گزارش‌گیری و آمار پیشرفته
- [ ] پشتیبانی از پنل‌های پیامکی بیشتر
- [ ] آزمایش‌های خودکار یکپارچگی
- [ ] توسعه REST API
- [ ] سیستم ثبت رخدادهای امنیتی

## 🤝 مشارکت در توسعه

از مشارکت توسعه‌دهندگان، گزارش مشکلات، پیشنهاد قابلیت‌های جدید و اصلاحات امنیتی استقبال می‌شود.

برای مشارکت در توسعه افزونه:

1. از مخزن پروژه Fork بگیرید.
2. یک Branch جدید ایجاد کنید.
3. تغییرات خود را اعمال و Commit کنید.
4. تغییرات را Push کنید.
5. یک Pull Request ارسال کنید.

لطفاً استانداردهای برنامه‌نویسی و اصول امنیتی وردپرس را رعایت کنید.

## 🛡️ گزارش آسیب‌پذیری امنیتی

در صورت مشاهده آسیب‌پذیری امنیتی، موضوع را به‌صورت خصوصی به نگهدارنده پروژه اطلاع دهید.

از انتشار عمومی جزئیات آسیب‌پذیری و اطلاعات محرمانه کاربران قبل از ارائه اصلاحیه خودداری کنید.

## 📄 مجوز انتشار

این افزونه تحت مجوز GNU General Public License نسخه ۲ یا بالاتر منتشر شده است.

</div>

---

<div align="center">

## 👨‍💻 Developer

**Hamed Takmil (SilverCover)**

[Website](https://silvercover.ir)

---

**Silvercover SMS Stock Alerts for WooCommerce — Turn Stock Availability Into Sales.**

Made for WordPress & WooCommerce

⭐ If you find this project useful, consider starring the repository.

</div>
