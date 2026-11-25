<?php

declare(strict_types=1);

namespace Capell\ShopShopify\Data;

use Capell\Shop\Data\ShopContextData;
use InvalidArgumentException;

final readonly class ImportShopifyDraftData
{
    public function __construct(
        public ShopContextData $context,
        public int $connectionId,
        public string $productGid,
        public string $priceListId,
    ) {
        if ($this->connectionId < 1 || $this->context->siteId === null || $this->context->marketId === null
            || ! in_array($this->context->currency, ['GBP', 'EUR', 'USD'], true)
            || preg_match('~\Agid://shopify/Product/[0-9]{1,24}\z~', $this->productGid) !== 1
            || $this->priceListId === '' || trim($this->priceListId) !== $this->priceListId
            || strlen($this->priceListId) > 64) {
            throw new InvalidArgumentException('A draft import requires an exact Shopify product, linked Site and Shop price scope in a supported currency.');
        }
    }
}
