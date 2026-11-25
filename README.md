# Shop Shopify

<!-- prettier-ignore-start -->

Bring a product from your synced Shopify catalogue into Shop. Review the draft and its prices before you publish it. The import reads your saved copy, so it runs without a call to Shopify. Refresh that copy in Shopify Commerce if its price is out of date.

Pick a Site linked to the target Store and the price list you want to use. Shop makes a draft with the same product name and its variant prices. A retry returns the existing draft and keeps any edits you made in Shop. The product stays a draft until you mark it ready to sell.

- **Price and availability:** Check current availability and price on the [Capell Marketplace listing](https://capell.app/marketplace/extensions/shop-shopify).
- **Licence:** Check the licence terms on the [Capell Marketplace listing](https://capell.app/marketplace/extensions/shop-shopify).
- **Requires:** `PHP ^8.4`, `capell-app/core ^1.0.78`, `capell-app/shop ^1.0.10`, `capell-app/shopify-commerce ^1.1.5`, `lorisleiva/laravel-actions ^2.8`, `spatie/laravel-package-tools ^1.14.1`.
- **Install:** `composer require capell-app/shop-shopify:@beta`.

## Quick Start

1. Install the package: `composer require capell-app/shop-shopify:@beta`.
2. Verify the package provider and manifest contributions are registered in the host app.

## For Developers

The importer reads one authorised Shopify snapshot. It creates the native draft, variants and exact prices in one Shop transaction with a permanent source identity.

## Configure

This extension works without configuration. There is nothing to set after install.

## Limits And Pitfalls

- Install the required Capell packages at the versions in `composer.json`: `capell-app/core ^1.0.78`, `capell-app/shop ^1.0.10`, `capell-app/shopify-commerce ^1.1.5`.

## Screens And Workflow

Docs gap: add `docs/screenshots.json` before promoting this package with visual workflow claims.

- Admin index screen if the package has a Filament resource.
- Create/edit screen if editors create records.
- Settings/configuration screen when settings exist.
- Frontend output when the package renders public pages.
- Package detail or install intent screen when marketplace-owned.

## Install Impact

- Required packages: `capell-app/core`, `capell-app/shop`, `capell-app/shopify-commerce`.
- Admin navigation: no admin page or resource contribution is declared.
- Admin/editor extensions: `configurator: ShopifyDraftImportContribution`.
- Permissions: no package permission declarations or Shield gates detected; host access rules still apply.
- Public routes: none declared.
- Database changes: no package migrations declared.
- Config: no package config files.
- Settings: no package settings declared.
- Queues or schedules: none declared.
- Cache tags: none declared.
- Commands: none declared.

## Troubleshooting

| Symptom | Likely cause | Check | Fix |
| --- | --- | --- | --- |
| Package surface is missing after install | Provider or manifest is not loaded | Confirm `capell.json`, package `composer.json`, and provider registration | Reinstall the package, refresh Composer autoload, and clear host caches |

## Upgrading

No manual steps between minor versions.

Read [CHANGELOG.md](CHANGELOG.md) before upgrading.

## Next Steps

- [Package docs](docs/README.md)
- [Overview](docs/overview.md)
- [Troubleshooting](#troubleshooting)
- [Developer reference](docs/reference.md)
- [Capell content language plan](../../docs/CONTENT_LANGUAGE_PLAN.md)
- [Capell documentation design system](../../docs/DESIGN_SYSTEM.md)
- [Capell and package ERD notes](../../docs/erd/capell-and-package-erds.md)
- Related packages: [Shop](../shop/README.md), [Shopify Commerce](../shopify-commerce/README.md).

<!-- prettier-ignore-end -->
