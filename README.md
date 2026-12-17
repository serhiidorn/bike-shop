# Bike shop on WooCommerce: variations and product options

An online shop for bikes, clothing and accessories. The whole page takes the colour of the chosen bike, and the photo shows the chosen saddle, tyres and rack. The brand, products and prices are sample data.

**Stack:** WordPress 7.2, WooCommerce 11.3, PHP 8.3, MariaDB 11.8, Docker. Own theme and two own plugins. No page builders, no paid plugins, no jQuery on catalog and product pages, no build step.

## Start

Docker is required. Node.js is needed only for the JavaScript tests.

```bash
bin/app setup     # first run: .env with passwords, WordPress, WooCommerce, catalog
bin/app up        # every next run
```

- Shop: http://localhost:8101
- Admin panel: http://localhost:8101/wp-admin, login `admin`, password `WP_ADMIN_PASSWORD` from `.env`
- Letters of the shop (Mailpit, nothing is really sent): http://localhost:8102

| Command | What it does |
|---|---|
| `bin/app fresh` | refills the catalog and settings; **all orders and catalog edits are removed** |
| `bin/app test` | PHP tests on a separate database with the network closed, then the JavaScript tests |
| `bin/app wp ...` | WP-CLI |
| `bin/app down` | stops everything |

The shop name is one line in `content/catalog.php`.

## Variations and options

| | Variations | Options |
|---|---|---|
| What | colour, size | saddle, tyres, rack, assembly, gift ribbon, engraving |
| Where | WooCommerce itself | `plugins/velo-options` |
| Own SKU and stock | yes | no |

Everything as variations would not work: 4 colours, 4 sizes, 3 saddles, 3 tyres and a rack already give 288 of them for one bike, and text priced per letter cannot be a variation at all.

The owner builds option groups in the admin panel (Products, "Опції товарів") and assigns them to products or whole categories. Kinds of options: one of a list, yes or no, quantity, text. An option may be required, or appear only after a certain choice. A picture can be laid over the product photo.

## How it works

- **Price.** `OptionSet` is a plain PHP class without WordPress that counts in whole kopecks. `price.js` repeats the same rules to show the price at once. `tests/cases.json` checks both.
- **The server decides.** The browser sends only option ids. The cart counts every price again, so a changed request cannot change the price or skip a required option.
- **Orders do not change.** The chosen options and their prices are written into the order. Later edits of the catalog do not touch them.
- **Outdated carts.** If an option was removed while the product was in a cart, the product leaves the cart with a message.
- **Cart and checkout** are WooCommerce blocks. Order tables are the new ones (HPOS).
- **Without JavaScript** a product can still be chosen and added to the cart.
- **Readable colours.** If the owner picks a pale frame colour, titles get a darker shade of it, so the contrast stays sufficient.

## WayForPay

`plugins/velo-wayforpay`. Set `WAYFORPAY_ACCOUNT` and `WAYFORPAY_SECRET` in `.env`, then run `bin/app up`. Without them the method is hidden.

Replies are accepted only with a correct signature, amount and currency. A repeated reply does not change the order twice. On `localhost` the WayForPay server cannot reach the shop, so the order is updated when the customer's browser comes back.

Checked: the sandbox accepts the signed request and opens its payment page. A complete payment has not been made.

## Quality

- 47 PHP tests: prices, conditions, cart, forged price, stock, order contents, WayForPay replies. 20 JavaScript tests with the same price cases.
- axe: no violations on 11 pages, desktop and phone.
- No sideways scrolling from 320 to 1920 px.
- Lighthouse on a local computer, 17 December 2026:

| Page | Phone | Desktop |
|---|---|---|
| Home | 96 | 100 |
| Catalog | 96 | 100 |
| Product | 98 | 100 |

Accessibility, best practices and SEO are 100 on all of them.

## Pictures

All product photos are renders of free 3D models: one studio, one light, no logos. Scripts are in `studio/`, authors and licences in [studio/SOURCES.md](studio/SOURCES.md). Fonts: Sofia Sans and Sofia Sans Extra Condensed, SIL Open Font License.
