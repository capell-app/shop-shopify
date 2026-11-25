# Shop Shopify reference

<!-- prettier-ignore-start -->

Developer reference for `capell-app/shop-shopify`. Start with the [README](../README.md) for what the extension does and how to install it.

## Package Details

Shop Shopify is an **Available** Capell package in the **Capell Commerce** product group. It ships as `capell-app/shop-shopify` and extends these surfaces: shared.

- Status: Available
- Tier: paid
- Bundle: commerce
- Composer package: `capell-app/shop-shopify`
- Namespace: `Capell\ShopShopify`
- Theme key: not applicable

## Technical Shape

### Service providers

- `Capell\ShopShopify\ShopShopifyServiceProvider`

### Actions

- `ImportShopifyDraftAction`

### Data objects

- `ImportShopifyDraftData`

### Manifest contributions

- `configurator: Capell\ShopShopify\Manifest\ShopifyDraftImportContribution`
- `health-check: Capell\ShopShopify\Health\ShopShopifyHealthCheck`

### Health checks

- `Capell\ShopShopify\Health\ShopShopifyHealthCheck`


## Data Model

This package has no schema impact. It extends Capell through `configurator` contributions and `health-check` contributions instead of declaring package-owned tables.

<!-- prettier-ignore-end -->
