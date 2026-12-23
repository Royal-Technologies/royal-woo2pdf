=== Royal Woo2PDF - Product Catalog & Price List for WooCommerce ===
Contributors: royaltechnologies
Tags: woocommerce, pdf, catalog, price list, product catalog
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 26.12.23
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Generate printable WooCommerce PDF product catalogs and price lists with Bengali font support, templates, colors, and a permanent latest.pdf link.

== Description ==

Royal Woo2PDF turns your WooCommerce product catalog into a printable, shareable PDF price list right on your own server. No license key, no locked features, no Pro upsell, no tracking, and no external PDF service.

= Key Features =

* One-click PDF generation using bundled mPDF.
* Full Bengali typography via bundled Hind Siliguri (OFL) with OpenType shaping.
* Four catalog templates: Classic Store, Modern Soft, Minimal Clean, and Bold Tech.
* Primary and Accent color pickers with one-click palette presets.
* Grid (2, 3, or 4 columns) and compact Price List layouts on A4 Portrait or Landscape.
* Category include/exclude filters with optional child categories and duplicate prevention.
* Optional variation expansion, sale strikethrough prices, discount badges, stock badges, and "Call for price" handling.
* Chunked product queries (100 per batch) and automatic WebP-to-JPEG conversion for large stores.
* Atomic saving to a dated archive file (`catalog-YYYY-MM-DD-HHMMSS.pdf`) plus a permanent `latest.pdf` link.
* Shortcode `[royal_woo2pdf_download]` with lightweight CSS and zero jQuery on the frontend.
* WP-Cron daily/weekly auto-generation, 5-minute debounced product-change regeneration, and old file cleanup.
* Built-in GitHub Releases update checker (12-hour transient cache, silent fallback).
* WooCommerce HPOS and Cart/Checkout Blocks compatibility declared.

== Installation ==

1. Download `royal-woo2pdf.zip` from GitHub Releases.
2. In WordPress admin, navigate to Plugins > Add New > Upload Plugin.
3. Upload `royal-woo2pdf.zip`, install, and activate it (requires WooCommerce).
4. Configure your shop details, template, colors, and filters in Royal Woo2PDF > Settings.
5. Click Generate Catalog to create your dated PDF and permanent `latest.pdf`.

== Shortcode ==

`[royal_woo2pdf_download text="Download Catalog (PDF)" show_date="no" class=""]`

== Frequently Asked Questions ==

= Does it support Bengali text? =
Yes. Hind Siliguri is bundled inside `assets/fonts/` and registered with mPDF OpenType shaping.

= Are generated PDFs deleted when I uninstall the plugin? =
No. Uninstalling removes settings and cron events, while keeping `wp-content/uploads/royal-woo2pdf/` intact so existing shared links continue to work.

= Does a product in two included categories appear twice? =
No. It appears only once under the first matching category in category order.

== Screenshots ==

1. Generate tab with summary KPIs and permanent latest.pdf link.
2. Settings tab with visual template picker and color presets.
3. Grid catalog PDF output with Bengali typography.
4. Price List PDF output.
5. Files archive manager.

== Changelog ==

= 26.12.23 =
* Feature: Initial free and open-source release of Royal Woo2PDF.
* Feature: Bundled mPDF with Hind Siliguri font for accurate Bengali shaping.
* Feature: Four visual templates (Classic Store, Modern Soft, Minimal Clean, Bold Tech) with color pickers and presets.
* Feature: Grid (2/3/4 columns) and Price List layouts on A4 Portrait or Landscape.
* Feature: Atomic saving for dated archives plus permanent latest.pdf.
* Feature: WP-Cron scheduled builds, 5-minute debounced product-change regeneration, and auto-cleanup.
* Feature: Shortcode [royal_woo2pdf_download] with lightweight CSS and no jQuery.
* Feature: Built-in GitHub Releases update checker with 12-hour transient cache.
