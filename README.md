# Royal Woo2PDF - PDF Catalog

Generate printable PDF product catalogs and price lists directly from your WooCommerce store with full Bengali font support, multiple visual templates, color presets, atomic file saving, a permanent `latest.pdf` link, WP-Cron automation, and a lightweight download shortcode.

**100% Free & Open Source (GPL-2.0-or-later).** No license key, no locked features, no Pro upsell, no tracking, no external PDF API, and no account required. Everything runs on your own server.

## Features

### PDF Generation & Typography
- **One-Click Server-Side PDF Generation:** Click **Generate Catalog** to build a print-ready PDF using bundled **mPDF** with zero external PDF API or SaaS dependency.
- **Full Bengali Typography Support:** Bundles OFL-licensed **Hind Siliguri** (`Regular` & `Bold`) inside `assets/fonts/` with OpenType shaping (`useOTL`) so Bengali shop names, addresses, product names, and descriptions render accurately.
- **Chunked Queries & Large-Store Reliability:** Queries WooCommerce products in batches of 100 (`RW2P_Generator::CHUNK_SIZE`) so stores with hundreds of products generate reliably.
- **Local Image Handling & WebP Conversion:** Always loads product images from local disk paths (never remote URLs) and automatically converts WebP images to JPEG temp files cleaned up in `finally`.

### Design, Branding & Templates
- **Four Visual Templates:** Choose between **Classic Store**, **Modern Soft**, **Minimal Clean**, and **Bold Tech**, each with coordinated cover pages, category headers, and product card styling.
- **Custom Colors & One-Click Presets:** Configure Primary and Accent colors via the WordPress color picker or apply 6 curated palettes (**Royal Emerald**, **Deep Navy**, **Slate Tech**, **Crimson Retail**, **Royal Violet**, **Ocean Teal**).
- **Grid & Price List Layouts:** Switch between **Grid (2, 3, or 4 columns)** image cards and compact **Price List (Rows)** with thumbnails on **A4 Portrait** or **A4 Landscape**.
- **Complete Shop Branding:** Add shop logo (Media Library picker), shop name, tagline, phone, WhatsApp, email, website, address, custom catalog title, and footer note.
- **Page & Layout Controls:** Optional cover page, page break per category, and generated date stamp in header/footer.

### Filtering, Sorting & Product Display
- **Include or Exclude Categories:** Include only selected categories (empty = all) or exclude selected categories, with optional child-category inclusion.
- **Custom Category Ordering:** Reorder product categories with drag-and-drop handles, Up/Down move buttons, and Reset Order. Newly added categories fall back cleanly to WooCommerce order and name.
- **Automatic Deduplication:** Products assigned to multiple included categories appear only once (under the first matching category in order).
- **Sorting Options:** Sort products inside each category by Name (A-Z), Price (Low to High), Price (High to Low), Menu Order, or Newest First.
- **Variable Products & Pricing Rules:** Optionally expand variable products into individual rows/cards per variation, or display min-max price ranges. Supports WooCommerce currency formatting, sale price with regular price strikethrough, discount percentage badges, Stock Out badges, in-stock-only filtering, and "Call for price" for unpriced items.
- **Toggleable Card/Row Fields:** Show or hide product image, SKU, category label (Grid/List separately), short description (Grid/List separately), stock status, sale price, and discount badge.

### Storage, Sharing & Automation
- **Atomic File Saving & Permanent Link:** Writes every build to a temp file first, verifies PDF integrity (`%PDF-` header and file size), archives a dated copy (`catalog-YYYY-MM-DD-HHMMSS.pdf`), and atomically replaces `latest.pdf` so shared Facebook, WhatsApp, and website links never break.
- **Files Archive Manager:** Download, copy link, and safely delete older dated archives while keeping `latest.pdf` strictly protected against deletion and path traversal.
- **Download Shortcode:** Place `[royal_woo2pdf_download]` anywhere on your site. Uses lightweight bundled CSS matching your primary color and zero jQuery on the frontend.
- **WP-Cron Automation & Auto-Cleanup:** Optional Daily or Weekly scheduled generation at your chosen site time, 5-minute debounced automatic regeneration after product/price/stock changes, and automatic retention cleanup (keep newest N dated files, or `0` to keep all).

### Modern Admin Experience & Updates
- **Instant Client-Side Tabs:** All admin tabs (**Generate**, **Settings**, **Files**, **Help**, **Changelog**, **About**) switch immediately on click without full page reloads, updating the animated gradient header theme and browser URL via `history.replaceState`.
- **AJAX Save with SweetAlert Popups:** Saving settings locks the **Save Settings** button as read-only/disabled with a spinner while saving, updates live summary KPI cards, and shows a self-contained **1.5-second** animated SweetAlert success popup (zero external CDN). Delete confirmations use the same modal.
- **Built-In GitHub Releases Updater:** Checks public GitHub Releases for `Royal-Technologies/royal-woo2pdf` at most once every 12 hours (cached in a transient) with manual "Check for Updates", local bundled plugin icons (`128x128`, `256x256`), and banners (`772x250`, `1544x500`).
- **About Royal Technologies Tab:** Includes company overview, services, software products, website link, and contact details for [Royal Technologies](https://www.royaltechbd.com/).

### Compatibility & Security
- **WooCommerce HPOS & Blocks Compatible:** Declares compatibility with High-Performance Order Storage (`custom_order_tables`) and Cart/Checkout Blocks.
- **WordPress Security Standards:** Capability (`manage_woocommerce` / `manage_options`) and nonce checks on every form and AJAX handler, strict input sanitization, output escaping, and strict dated-filename validation on deletion.
- **Clean Uninstall:** Removes saved options, transients, and scheduled cron events while preserving `wp-content/uploads/royal-woo2pdf/` so shared links stay online.
- **Translation Ready:** Includes `languages/royal-woo2pdf.pot` using the `royal-woo2pdf` text domain.

## Screenshots

1. `screenshot-1.png` - Generate tab with animated header, live summary cards, and permanent `latest.pdf` link.
2. `screenshot-2.png` - Settings tab with visual catalog template selector and color palette presets.
3. `screenshot-3.png` - Generated Grid layout PDF with Bengali text, cover page, header, and footer.
4. `screenshot-4.png` - Generated Price List layout PDF with compact rows and thumbnails.
5. `screenshot-5.png` - Files history tab with protected `latest.pdf` and dated archives.

## Installation (from Release ZIP)

1. Download the latest `royal-woo2pdf.zip` from [GitHub Releases](https://github.com/Royal-Technologies/royal-woo2pdf/releases).
2. In WordPress admin, go to **Plugins > Add New > Upload Plugin**.
3. Upload `royal-woo2pdf.zip` and click **Install Now**, then **Activate Plugin**.
4. Make sure **WooCommerce** is installed and active.
5. Open **Royal Woo2PDF** in the admin menu, configure **Settings**, and click **Generate Catalog**.

> Note: Release ZIP files already include `vendor/` (mPDF and its dependencies), so no Composer command is required on your server.

## Shortcode Usage

Display a styled download button linking to `wp-content/uploads/royal-woo2pdf/latest.pdf`:

```text
[royal_woo2pdf_download]
```

With optional attributes:

```text
[royal_woo2pdf_download text="Get Price List (PDF)" show_date="yes" class="my-custom-btn"]
```

- `text` - Button label (default: `Download Catalog (PDF)`).
- `show_date` - `yes` or `no` (default: `no`). When `yes`, displays `Updated: <date>` below the button.
- `class` - Extra CSS class(es) appended to the button link.

If no catalog has been generated yet, visitors see nothing. Logged-in administrators see a short reminder with a link to the Generate tab.

## Where Files Are Saved

- Output folder: `wp-content/uploads/royal-woo2pdf/` (created with an `index.html` silence file).
- Permanent public URL: `https://yoursite.com/wp-content/uploads/royal-woo2pdf/latest.pdf`
- Dated archive files: `catalog-YYYY-MM-DD-HHMMSS.pdf` (site local time).

**Uninstall behavior:** Uninstalling the plugin removes its saved settings (`rw2p_settings`), runtime metadata, update transient, and scheduled WP-Cron events. Generated PDF files in `wp-content/uploads/royal-woo2pdf/` are **not** deleted on uninstall so shared download links remain intact.

## Frequently Asked Questions

**Does it support Bengali text?**
Yes. Hind Siliguri (SIL Open Font License) is bundled inside `assets/fonts/` and configured with mPDF OpenType shaping (`useOTL`).

**What happens if a product belongs to two included categories?**
It is rendered only once under the first matching category in category order, preventing duplicates.

**Does it work when WooCommerce is temporarily deactivated?**
Yes. It displays a clear admin notice and disables generation without throwing fatal errors.

**Can I run it from a Git clone?**
Run `composer install --no-dev` inside the plugin directory to install mPDF into `vendor/`.

## Roadmap (Planned Future Features)

These features are planned for future releases and are not included in v26.12.23:

- Multiple catalog profiles (Retail / Wholesale / Dealer with separate files)
- QR code per product linking to the product page
- Category-wise separate PDFs
- Gutenberg block
- Elementor widget
- Table of contents page
- Password-protected wholesale catalog

## Changelog

### [26.12.23.3] - 2026-12-23
- Upgraded the PDF cover page to true full-bleed A4 Portrait and Landscape vector SVG designs with zero margins and no running header/footer on page 1.
- Added a **Cover Page Design** dropdown in Settings (**Match Catalog Template**, **Executive Gradient**, **Diagonal Split**, **Dark Geometric**, **Sidebar Editorial**, **Modern Wave**, **Minimal Luxury Frame**, **Bold Spotlight**) with a live color-aware mini-preview.
- Improved Grid product card spacing with table-based badge rows and extra padding/line-height between badges, title, short description, and price box.

### [26.12.23.2] - 2026-12-23
- Added optional PDF category bookmarks (sidebar outline) using native mPDF bookmarks.
- Added optional toggle for clickable product links and optional "Order on WhatsApp" links with customizable message template.
- Added optional NEW badge (configurable day window) and FEATURED badge for products.
- Added optional Bengali numerals mode for prices, discount percentages, category counts, dates, and PDF page numbers.
- Added Product Image Size selector (Medium, WooCommerce Thumbnail, Thumbnail, Full) to optimize PDF file size.
- Added Preview First Page button on the Generate tab to stream a quick sample PDF without touching `latest.pdf` or dated archives.

### [26.12.23.1] - 2026-12-23
- Added custom category ordering in Settings with drag-and-drop handles, Up/Down move buttons, and Reset Order.
- Applied custom category order during PDF generation for both Include and Exclude modes, with automatic fallback to WooCommerce order and name for newly added categories.

### [26.12.23] - 2026-12-23
- Initial free and open-source release of Royal Woo2PDF.
- Bundled mPDF with Hind Siliguri font for Bengali shaping.
- Added four catalog templates (Classic Store, Modern Soft, Minimal Clean, Bold Tech) with Primary/Accent color pickers and quick palette presets.
- Added Grid (2/3/4 columns) and Price List layouts on A4 Portrait or Landscape.
- Added atomic saving for dated archives plus permanent `latest.pdf`.
- Added WP-Cron scheduling, 5-minute debounced product-change regeneration, and auto-cleanup.
- Added `[royal_woo2pdf_download]` shortcode with lightweight CSS and no jQuery.
- Added built-in GitHub Releases update checker (12-hour transient cache).
- Added modern admin UI with animated gradient header, Files manager, Help, and Changelog tabs.

## License

Licensed under the GPL-2.0-or-later. See [LICENSE](LICENSE) for details.
Bundled Hind Siliguri font is licensed under the SIL Open Font License 1.1 (`assets/fonts/OFL-HindSiliguri.txt`).
