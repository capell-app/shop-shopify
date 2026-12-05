<?php

declare(strict_types=1);

namespace Capell\ShopShopify\Health;

use Capell\Core\Contracts\Extensions\ChecksExtensionHealth;
use Capell\Core\Data\Diagnostics\DoctorCheckResultData;
use Capell\Core\Support\TableName;
use Capell\Shop\Actions\CheckShopAdapterHealthAction;
use Capell\Shop\Data\ShopAdapterHealthRequirementsData;
use Illuminate\Support\Collection;
use Override;

final class ShopShopifyHealthCheck implements ChecksExtensionHealth
{
    #[Override]
    public static function compatibleCapellApiVersion(): string
    {
        return '^1.0';
    }

    /** @return Collection<int, DoctorCheckResultData> */
    public static function runDiagnostics(): Collection
    {
        return collect([CheckShopAdapterHealthAction::run(new ShopAdapterHealthRequirementsData(
            checkId: 'shop-shopify.package-health',
            adapterName: 'Shop Shopify',
            routeNames: [],
            tables: [
                TableName::resolve('shop_products'),
                TableName::resolve('shop_product_variants'),
                TableName::resolve('shop_prices'),
                TableName::resolve('shopify_connections'),
                TableName::resolve('shopify_products'),
                TableName::resolve('shopify_product_variants'),
            ],
            capabilityKeys: [],
        ))]);
    }

    public static function passed(): bool
    {
        return self::runDiagnostics()
            ->every(static fn (DoctorCheckResultData $result): bool => $result->passed);
    }
}
