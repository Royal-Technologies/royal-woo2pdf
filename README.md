# Royal Woo2PDF - Product Catalog & Price List for WooCommerce

Generate printable PDF product catalogs and price lists directly from your WooCommerce store with full Bengali font support, multiple visual templates, color presets, atomic file saving, a permanent `latest.pdf` link, WP-Cron automation, and a lightweight download shortcode.

**100% Free & Open Source (GPL-2.0-or-later).** No license key, no locked features, no Pro upsell, no tracking, no external PDF API, and no account required. Everything runs on your own server.

## Features

- **One-Click Catalog Generation:** Click **Generate Catalog** to build a print-ready PDF using bundled mPDF (no external PDF service).
- **Full Bengali Typography Support:** Bundles OFL-licensed Hind Siliguri with OpenType shaping (`useOTL`) so Bengali shop names, addresses, and product titles render accurately.
- **Four Visual Templates:** Choose between **Classic Store**, **Modern Soft**, **Minimal Clean**, and **Bold Tech** in Settings, each with matching cover pages, category headers, and product card styling.
- **Custom Colors & Presets:** Pick your Primary and Accent colors with the WordPress color picker, or apply one-click palettes (Royal Emerald, Deep Navy, Slate Tech, Crimson Retail, Royal Violet, Ocean Teal).
- **Grid & Price List Layouts:** Render product cards in 2, 3, or 4 columns, or compact tabular Price List rows with thumbnails on A4 Portrait or A4 Landscape.
- **Flexible Category Filtering:** Include only selected categories or exclude selected categories, with optional child-category inclusion. Products in multiple included categories appear only once (under the first matching category) to prevent duplicates.
- **Variable Products & Sale Pricing:** Optionally expand variable products into individual rows/cards per variation, or display min-max price ranges. Supports WooCommerce currency formatting, sale price with regular price strikethrough, discount percentage badges, Stock Out badges, and "Call for price" for unpriced items.
- **Chunked Queries & WebP Support:** Queries products in chunks of 100 and converts WebP images to JPEG temp files so stores with 500+ products generate reliably without remote image requests.
- **Atomic File Saving & Permanent Link:** Saves every build to a temp file first, verifies PDF integrity, writes a dated archive (`catalog-YYYY-MM-DD-HHMMSS.pdf`), and atomically replaces `latest.pdf` so your shared link never breaks.
- **Download Shortcode:** Place `[royal_woo2pdf_download]` anywhere on your site. Lightweight bundled CSS using your primary color and zero jQuery dependency on the frontend.
- **Automation & Cleanup:** Optional Daily/Weekly WP-Cron scheduling, 5-minute debounced regeneration after product/stock/price changes, and automatic cleanup that keeps the newest N dated archives while never deleting `latest.pdf`.
- **Built-In GitHub Updates:** Checks public GitHub Releases for `Royal-Technologies/royal-woo2pdf` at most once every 12 hours (cached in a transient). No token, no tracking, and silent failure if offline.
- **WooCommerce HPOS & Blocks Compatible:** Declares compatibility with High-Performance Order Storage (`custom_order_tables`) and Cart/Checkout Blocks.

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
