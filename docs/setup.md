# Importing a Shopify draft

Install Shop and Shopify Commerce before Shop Shopify. Shopify Commerce requires Capell Admin. The import works with the Shop Admin, Storefront, Shop API and payment adapters absent.

Use `ImportShopifyDraftAction` from a trusted host process. Pass an `ImportShopifyDraftData` with a Shop context, Shopify connection ID, exact product GID and Shop price list ID. The context must identify a Site linked to the target Store and an explicit Channel, Market and currency. The Shopify connection must be active for that Site with a verified matching currency.

Sync the product in Shopify Commerce first. The local search action is a bounded prefix lookup for browsing. The importer uses Shopify Commerce’s public connection and product relations to lock the exact product GID, current installation and variants in one transaction. GBP, EUR and USD prices must be exact in whole minor units. A missing product, stale snapshot, invalid variant price or wrong price scope aborts the import.

Review the draft in Shop before publishing it. The scope controls where imported prices can be resolved. The action creates no Shop availability or stock and sends nothing to Shopify.

An identical retry returns the original draft and preserves native edits. An attempt to import conflicting source or target facts for the same Shopify domain and product within a Store requires reconciliation by the merchant. The importer keeps Shopify stock and order data outside this workflow.
