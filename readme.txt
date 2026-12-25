=== RevBoost Store Data Sync for Google Sheets ===
Contributors: bluepisolutions
Donate link: https://revboostlab.com/revboost-store-data-sync/
Tags: google sheets, woocommerce sync, whatsapp order, abandoned cart, stock alert
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Two-way Google Sheets sync for WooCommerce Products, B2B Category Tabs, Orders with WhatsApp buttons, Abandoned Checkouts, Stock Alerts & Logs.

== Description ==

**RevBoost Store Data Sync for Google Sheets** by RevBoostLab is a zero-dependency, two-way synchronization engine connecting WordPress and WooCommerce directly with Google Sheets using native WordPress HTTP APIs and Google Service Account JWT authentication.

[View Demo](https://demo.revboostlab.com/wp-admin) | [Official Website](https://revboostlab.com/plugins/store-data-sync/) | [Video Tutorials](https://www.youtube.com/playlist?list=PLQEZsl_HJRl0) | [Get Support](https://revboostlab.com/contact/)

Manage product catalogs, B2B wholesale category price sheets, inventory levels, order fulfillment with 1-click WhatsApp messaging, abandoned checkout recovery, back-in-stock alerts, customers, posts, and live traffic directly from Google Spreadsheets in real time.

### Video Tutorial

Watch the full setup & two-way synchronization walkthrough:

https://www.youtube.com/watch?v=xazOr4stfEM

[View Demo](https://demo.revboostlab.com/wp-admin) | [Get Pro](https://revboostlab.com/plugins/store-data-sync/) | [Join Our Facebook](https://www.facebook.com/profile.php?id=61594776667935) | [Get Support](https://revboostlab.com/contact/)

---

### Key Highlights & Core Features

* **B2B Wholesale Auto-Split Tabs by Category (2-Way Sync):** Automatically create dedicated tabs in your Google Sheet for selected or all WooCommerce product categories (e.g., Men, Shoes, Electronics). Products sync straight into their matching category tabs, and edits made on ANY category tab seamlessly sync back to WooCommerce!
* **True Two-Way WooCommerce Product & Inventory Sync:** Edit regular prices, sale prices, stock quantities, SKUs, titles, and statuses inside Google Sheets to update WooCommerce via webhooks, or update in WooCommerce to push changes live to Google Sheets. Supports Simple, Variable & Variations, Grouped, External, Virtual, and Downloadable products.
* **Universal Sheet Importer & Batch Exporter:** Safely batch-export Products, Orders, Users, and Posts/Pages with configurable chunk sizes, live progress logs, and clear error reporting—plus import or bulk-update WordPress records from any Google Sheet.
* **1-Click WhatsApp Action Buttons in Google Sheets:** Generates clickable `=HYPERLINK("https://wa.me/...")` formulas for Orders, Abandoned Checkouts, and Back-in-Stock Requests so your team can message customers in one click.
* **Abandoned Checkout Lead Capture & Recovery:** Tracks checkout drafts in real time with session/phone/email deduplication, configurable inactivity delay (Instant, 5m, 15m, 30m, 1h, or 2h) to prevent false positives, automatic completion tracking when orders are placed, and a 1-click WhatsApp recovery link.
* **Out-of-Stock "Back-in-Stock" WhatsApp Alert Form:** Automatically displays a customizable WhatsApp alert box with a country code selector on out-of-stock products and variations. All text labels and validation messages are customizable A-Z in General Settings, and pending requests automatically update to `back_in_stock` when inventory is restocked.
* **Real-Time WooCommerce Order Sync:** Stream orders and status changes (`Completed`, `Processing`, `On Hold`, `Pending`, `Cancelled`, `Refunded`, `Failed`) with customer info, items, totals, and WhatsApp confirmation buttons.
* **WordPress Users, Posts & Custom Post Types Sync:** Sync users by role, and sync posts, pages, or Custom Post Types (CPTs) filtered by post type, category, and publication status.
* **Live Visitor & Traffic Tracking:** Stream pageviews, visited URLs, page titles, referrers, devices, and browsers to Google Sheets with configurable tracking scope (`Frontend Only`, `Both Frontend & Admin`, or `Admin Dashboard Only`) and 1-hour deduplication.
* **Modern 7-Step Setup Wizard & Diagnostic Tester:** Configure Google Service Account JSON credentials, test API & Editor permissions, choose data sources and filters, map fields visually, and generate copy-paste Google Apps Script webhooks.
* **Sync Logs & Database Viewers:** Inspect Google Sheet change history (with pre-edit backup values), Back-in-Stock Customer Requests, and Abandoned Checkout Leads from dedicated sub-tabs in Sync Logs, with global collection On/Off switches in General Settings.
* **100% Private & Direct Connection:** Data moves directly between your WordPress server and official Google APIs—no third-party proxy servers or external middleman tracking.

---

### 1. B2B Wholesale & WooCommerce Product Sync (2-Way)

* **Auto-Create Sheet Tabs by Category:** Ideal for B2B wholesale dealers, regional managers, and multi-department catalogs. Pick specific categories (`Select All` / `Clear`) or all categories to generate separate Google Sheet tabs automatically.
* **Multi-Tab Apps Script Webhook:** The generated Google Apps Script automatically recognizes category tabs and syncs edits back to WooCommerce from every tab.
* **Supported Product Fields:** Product ID, Parent ID, Variation ID, SKU, Product Type, Title, Regular Price, Sale Price, Stock Quantity, Stock Status, Categories, Tags, Status, Descriptions, Featured Image URL, and (in Pro) custom meta, ACF fields, and global `pa_*` attributes.

---

### 2. WooCommerce Order Sync with 1-Click WhatsApp Button

* **Realtime Order Streaming:** Triggers on order placement and status transitions, with status filtering in the Setup Wizard.
* **Instant WhatsApp Button:** Clickable `=HYPERLINK()` action link opens WhatsApp pre-filled with the customer's phone number and order summary.

---

### 3. Abandoned Checkout Lead Capture & Recovery

* **Smart Inactivity Delay:** Hold drafts as `in_progress` for your chosen delay (`0` to `120` minutes; `60` minutes recommended) so active buyers are never flagged prematurely.
* **Auto-Completion:** Matching leads are automatically marked `completed` when checkout finishes.
* **Admin Log Tab & Sheet Sync:** View all captured leads in **Sync Logs > Abandoned Checkouts** and sync abandoned/contacted/completed leads to Google Sheets with 1-click WhatsApp recovery links.

---

### 4. Out-of-Stock "Back-in-Stock" WhatsApp Alert Form

* **Works on Simple & Variable Products:** Automatically appears when a product or selected variation is out of stock.
* **A-Z Customizable Copy & Country Codes:** Customize the heading, subtitle, placeholder, button label, and validation/success messages in General Settings, and choose the default WhatsApp country code.
* **Automated Restock Detection:** Restocking the product in WooCommerce automatically updates matching pending requests to `back_in_stock` in both the database and connected Google Sheets.

---

### 5. Users, Posts & Live Visitor Analytics

* **Users & Customers:** Filter by role (`customer`, `subscriber`, `administrator`, `shop_manager`, or all) and sync profile details.
* **Posts & Pages:** Filter by Post Type / CPT, category, and status (`publish`, `draft`, `pending`, `future`, `private`, or all).
* **Live Visitor Scope:** Track Frontend Only, Admin Dashboard Only, or Both without bloating your WordPress database.

---

== External services ==

RevBoost Store Data Sync connects directly to external services provided by Google LLC to perform synchronization and data exchange between your WordPress store and Google Spreadsheets. No intermediate proxy servers or third-party tracking services are used.

1. Google Sheets API (v4) & Google Drive API
* What it is and what it is used for: Google Sheets API is a cloud spreadsheet service used to read spreadsheet schema/headers, append rows, update cell values, create new sheet tabs, clear tabs, and synchronize WooCommerce Products, Orders, Abandoned Leads, Stock Requests, Customers, and Posts.
* What data is sent and when: Depending on your configured tasks, store data (such as product titles, prices, stock levels, SKUs, order details, checkout drafts, or restock inquiries) is sent directly from your WordPress server to Google's API endpoints via encrypted HTTPS requests. Data is only transmitted when an event occurs, on a scheduled interval, or when a manual sync/import is triggered by an administrator.
* Service Provider: Google LLC
* Terms of Service: [Google APIs Terms of Service](https://developers.google.com/terms) and [Google Cloud Terms of Service](https://cloud.google.com/terms)
* Privacy Policy: [Google Privacy Policy](https://policies.google.com/privacy)

2. Google OAuth 2.0 Authorization Server
* What it is and what it is used for: Google OAuth 2.0 authentication service (`https://oauth2.googleapis.com/token`) is used to exchange a cryptographically signed JSON Web Token (JWT) from your private Google Cloud Service Account for short-lived access tokens required to authorize Google Sheets API calls.
* What data is sent and when: A signed JWT assertion containing your Google Service Account email and API scopes is transmitted over HTTPS during token refresh. No customer, store, or personal data is sent during this authentication step.
* Service Provider: Google LLC
* Terms of Service: [Google APIs Terms of Service](https://developers.google.com/terms)
* Privacy Policy: [Google Privacy Policy](https://policies.google.com/privacy)

---

== Installation ==

### Automatic Installation

1. Log in to your WordPress Admin dashboard.
2. Navigate to **Plugins > Add New**.
3. Search for **RevBoost Store Data Sync for Google Sheets**.
4. Click **Install Now** and then **Activate**.
5. Go to **Store Data Sync** in the admin sidebar.

### Manual Installation

1. Download the `revboost-store-data-sync.zip` archive.
2. In your WordPress Admin, go to **Plugins > Add New > Upload Plugin**.
3. Choose the downloaded ZIP file and click **Install Now**.
4. Click **Activate Plugin**.

### Connecting with Google Sheets (3 Quick Steps)

1. **Create a Google Service Account:**
   * Go to the [Google Cloud Console](https://console.cloud.google.com/).
   * Create or select an active project and enable the **Google Sheets API** and **Google Drive API**.
   * Go to **Credentials > Create Credentials > Service Account** and download a JSON key.
2. **Upload Credentials to the Plugin:**
   * In your WordPress dashboard, navigate to **Store Data Sync > Google Credentials** or upload the JSON key in Step 1 of the Task Wizard.
3. **Share Your Google Spreadsheet:**
   * Open your Google Sheet, click **Share**, and add your Service Account Email as an **Editor**.
   * Complete the **Task Wizard** (including optional B2B Wholesale Auto-Split Category Tabs) and paste the generated Apps Script for 2-way sync.

---

== Frequently Asked Questions ==

= How does the B2B Wholesale Auto-Split by Category feature work? =
In Step 4 of the Task Wizard for Products, enable **Auto-Create Sheet Tabs by Category (B2B Wholesale)**. You can select specific categories (or leave empty for all categories). The plugin automatically creates a dedicated Google Sheet tab for each category, syncs matching products into those tabs, and lets your team edit any category tab and sync changes back to WooCommerce.

= Does this plugin require a monthly subscription or third-party server? =
No. The plugin communicates directly between your WordPress server and Google's official APIs using your own Google Cloud Service Account. No middleman servers, no tracking, and no recurring API fees.

= How do the WhatsApp action buttons in Google Sheets work? =
When order, abandoned checkout, or stock request rows are written to Google Sheets, the plugin formats a native `=HYPERLINK("https://wa.me/...")` formula. Clicking it opens WhatsApp with the customer's phone number and a pre-filled message.

= Why is there a delay option on Abandoned Checkout Leads? =
Most shoppers complete checkout within a few minutes. Holding drafts as `in_progress` for your configured delay (e.g. 60 minutes) prevents active buyers from being marked abandoned. You can also choose `Instant (0)` or shorter delays (`5`, `15`, `30` minutes) in the Task Wizard.

= Can I customize the Back-in-Stock WhatsApp form text and country code? =
Yes! In **General Settings**, you can set the default country code and customize every heading, subtitle, placeholder, button text, and alert message shown on product pages, or toggle collection on/off globally.

= How does two-way synchronization work? =
When you edit a cell in Google Sheets (e.g. product price, stock count, or order status), the generated Google Apps Script sends a token-authenticated REST request to your WordPress site. When you update records in WordPress, the plugin pushes changes to Google Sheets in real time.

---

== Screenshots ==

1. **Tasks Dashboard:** Manage active sync tasks, monitor row counts, directions, and trigger batch syncs.
2. **Task Setup Wizard:** 7-step responsive visual wizard to configure credentials, sources, sheets, B2B category tabs, mapping, and filters.
3. **Data Source Selection:** 7 unified data types (Products, Orders, Users, Posts, Visitors, Abandoned Leads, Stock Requests).
4. **Google Sheets WhatsApp Buttons:** Clickable 1-click WhatsApp buttons for order updates, cart recovery, and restock alerts.
5. **Back-in-Stock Notification Box:** Customizable frontend phone number capture form on out-of-stock products and variations.
6. **Visual Field Mapping:** Match WooCommerce fields or custom ACF meta to custom spreadsheet columns.
7. **Sync Logs & Lead Viewers:** Audit trail of sheet edits plus dedicated Stock Requests and Abandoned Checkouts tabs.

---

== Changelog ==

= 1.0.0 =
* Initial release of RevBoost Store Data Sync for Google Sheets.
* **Two-Way Sync:** Real-time bidirectional sync for WooCommerce Products & Inventory (Simple, Variable & Variations, Grouped, External, Virtual, Downloadable).
* **B2B Wholesale:** Auto-Create Sheet Tabs by Category with specific category multi-select (`Select All` / `Clear`) and multi-tab Google Apps Script webhook sync (`splitByCategory`).
* **Orders & WhatsApp:** Real-time WooCommerce Order sync with status filtering and 1-click `=HYPERLINK()` WhatsApp action buttons.
* **Back-in-Stock Alerts:** Out-of-Stock WhatsApp alert form on single products and variation switches with country code selector, A-Z customizable messages, and automated `back_in_stock` detection on restock.
* **Abandoned Checkout Recovery:** Real-time checkout draft capture with configurable inactivity delay (Instant to 2 hours), cross-tab deduplication, auto-completion on order placement, and 1-click WhatsApp recovery links.
* **Users, Posts & Visitors:** Role-filtered Users/Customers sync, Post/CPT/status/category sync, and privacy-friendly Visitor Tracking with configurable scope (`Frontend`, `Admin`, `Both`).
* **Importer, Logs & Wizard:** Universal Sheet Importer & Batch Exporter, Sync Logs (Change Logs, Stock Requests, Abandoned Checkouts), 7-step Setup Wizard with diagnostic connection testing, and zero-dependency Service Account JWT auth.

---

== Upgrade Notice ==

= 1.0.0 =
Initial release of RevBoost Store Data Sync for Google Sheets with two-way WooCommerce sync, B2B wholesale category tabs, WhatsApp buttons, Back-in-Stock alerts, and Abandoned Checkout recovery.
