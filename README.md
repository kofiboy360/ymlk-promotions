# YMLK Promotions

Seasonal sale campaigns (Christmas, New Year, Mother's Day…) for WordPress + WooCommerce sites, without editing pages in Elementor.

Developed by [YMLK Technologies](https://ymlktechnologies.com).

## What the client does

1. **Promotions → Add Campaign** in the dashboard (admins and shop managers).
2. Fill in the small label, headline, highlighted words, description, discount badge, button, start and end dates, top bar message, hero image and (optionally) a campaign colour.
3. Choose **Off**, **Preview** (only logged-in admins / shop managers see it) or **On**. On campaigns show between their dates and switch themselves off after the end date. Only one campaign is on at a time.

Campaigns are saved, so next year's Christmas campaign is just: open it, change the text and dates, switch it on.

## What appears on the site

- **Top bar** on every page, with a short countdown.
- **Homepage:** a promo hero (replaces the page's first section while on) and an on-sale products row with a countdown.
- **Other pages:** a countdown banner right after the hero (first section).
- **Shop and product category pages:** the countdown banner above the products.
- Checkout, My Account and single product pages only get the top bar.

When no campaign is on, nothing is added and the site looks exactly as normal. **Prices are never changed**: sale prices are set on the products as usual.

Colours follow the campaign colour, or the site's main colour when it's left empty.

## Install

Download the latest zip from `dist/` and upload it in **WordPress → Plugins → Add New → Upload Plugin**.

## Automatic updates

Every site with this plugin reads `update.json` from this public repository and shows new versions on its Plugins page like any other update.

## Releasing a new version

1. Change the code in `ymlk-promotions/` and raise the version in the plugin header and `YMLK_PROMO_VERSION`.
2. Build `dist/ymlk-promotions-<version>.zip` (the zip contains the `ymlk-promotions/` folder).
3. Update `update.json` and push to `main`.
