=== Royal Woo2PDF - PDF Catalog ===
Contributors: royaltechnologies
Tags: woocommerce, pdf, catalog, price list, product catalog
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 26.12.24
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Generate printable WooCommerce PDF product catalogs and price lists with Bengali font support, templates, colors, and a permanent latest.pdf link.

== Description ==

Royal Woo2PDF turns your WooCommerce product catalog into a printable, shareable PDF price list right on your own server. No license key, no locked features, no Pro upsell, no tracking, and no external PDF service.

= Key Features =

* One-click server-side PDF generation using bundled mPDF (no external PDF API).
* Full Bengali typography via bundled Hind Siliguri (OFL) with OpenType shaping.
* Four catalog templates: Classic Store, Modern Soft, Minimal Clean, and Bold Tech.
* Primary and Accent color pickers with six one-click palette presets.
* Grid (2, 3, or 4 columns) and compact Price List layouts on A4 Portrait or Landscape.
* Category include/exclude filters with optional child categories and duplicate prevention.
* Custom category ordering with drag-and-drop, Up/Down move buttons, and Reset Order.
* Shop branding with Media Library logo picker, contact info, custom title, cover page, and category page breaks.
* Sorting by name, price (low/high), menu order, or newest first, plus toggleable fields for Grid and Price List.
* Optional variation expansion, sale strikethrough prices, discount badges, stock badges, in-stock-only filter, and "Call for price" handling.
* Chunked product queries (100 per batch), local image loading, and automatic WebP-to-JPEG conversion for large stores.
* Atomic saving to a dated archive file (`catalog-YYYY-MM-DD-HHMMSS.pdf`) plus a protected permanent `latest.pdf` link.
* Shortcode `[royal_woo2pdf_download]` with lightweight CSS and zero jQuery on the frontend.
* WP-Cron daily/weekly auto-generation, 5-minute debounced product-change regeneration, and old file cleanup.
* Instant client-side admin tabs (Generate, Settings, Files, Help, Changelog, About) with no page reload.
* AJAX settings save with read-only/disabled button state and self-contained 1.5-second SweetAlert success popup.
* Built-in GitHub Releases update checker (12-hour transient cache, local plugin icons and banners, silent fallback).
* About tab featuring Royal Technologies (royaltechbd.com) company details, services, products, and contact info.
* WooCommerce HPOS and Cart/Checkout Blocks compatibility declared.
* Translation ready (`languages/royal-woo2pdf.pot`) and clean uninstall preserving generated PDFs.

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

== Changelog ==

= 26.12.24 =
* Improvement: Updated About page to use the centralized Royal Hub Showcase client with 24h caching, offline fallback, live stats (26+ plugins, 13+ Laravel suites), promo banner support, and updated brand hero layout.

= 26.12.23 =
* Feature: Initial free and open-source release of Royal Woo2PDF.
* Feature: Bundled mPDF with Hind Siliguri font for accurate Bengali shaping.
* Feature: Four visual templates (Classic Store, Modern Soft, Minimal Clean, Bold Tech) with color pickers and presets.
* Feature: Grid (2/3/4 columns) and Price List layouts on A4 Portrait or Landscape.
* Feature: Upgraded the PDF cover page to true full-bleed A4 Portrait and Landscape vector designs with zero margins and clean header/footer suppression on page 1.
* Feature: Added Cover Page Design dropdown in Settings (Match Catalog Template, Executive Gradient, Diagonal Split, Dark Geometric, Sidebar Editorial, Modern Wave, Minimal Luxury Frame, Bold Spotlight) with live color-aware mini-preview.
* Improvement: Improved Grid product card spacing using table-based badge rows and increased padding/line-height so badges, titles, descriptions, and prices have clean breathing room.
* Feature: Added custom category ordering in Settings with drag-and-drop, Up/Down move buttons, and Reset Order, applied in both Include and Exclude modes with fallback to WooCommerce order and name.
* Feature: Added optional PDF category bookmarks (sidebar outline).
* Feature: Added optional Table of Contents page right after the cover page with Classic List and Category Thumbnails styles, clickable category links, product counts, and accurate page numbers.
* Feature: Added optional offline vector QR code per product linking to the product page (powered by bundled mpdf/qrcode).
* Feature: Added optional toggle for clickable product links and optional "Order on WhatsApp" links with customizable message template.
* Feature: Added optional NEW badge (configurable day window) and FEATURED badge for products.
* Feature: Added optional Bengali numerals mode for prices, discount percentages, category counts, dates, and PDF page numbers.
* Feature: Added Product Image Size selector (Medium, WooCommerce Thumbnail, Thumbnail, Full).
* Feature: Added Preview First Page button on the Generate tab to preview a sample PDF without touching latest.pdf or archives.
* Feature: Atomic saving for dated archives plus permanent latest.pdf.
* Feature: WP-Cron scheduled builds, 5-minute debounced product-change regeneration, and auto-cleanup.
* Feature: Shortcode [royal_woo2pdf_download] with lightweight CSS and no jQuery.
* Feature: Built-in GitHub Releases update checker with 12-hour transient cache.
