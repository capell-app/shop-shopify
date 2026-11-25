<?php

declare(strict_types=1);

namespace Capell\ShopShopify\Manifest;

use Capell\Core\Support\Extensions\ExtensionPosition;
use Capell\Shop\Contracts\ShopCapabilityManifestContribution;
use Capell\Shop\Contracts\ShopCapabilityProvider;
use Capell\Shop\Data\ShopCapabilityRegistrationData;
use Capell\Shop\Data\ShopCapabilityScopeData;
use Capell\Shop\Enums\ShopCapabilityType;
use Capell\Shop\Enums\ShopOperation;
use Capell\Shop\Support\ShopCapabilityRegistry;
use Capell\ShopShopify\Actions\ImportShopifyDraftAction;
use Capell\ShopShopify\ShopShopifyServiceProvider;
use Override;

final class ShopifyDraftImportContribution implements ShopCapabilityManifestContribution, ShopCapabilityProvider
{
    #[Override]
    public static function capabilityKey(): string
    {
        return 'capell-app.shop-shopify.draft-import';
    }

    #[Override]
    public static function capabilityType(): ShopCapabilityType
    {
        return ShopCapabilityType::CatalogueImporter;
    }

    #[Override]
    public static function capabilityContractVersion(): string
    {
        return '^1.0';
    }

    #[Override]
    public static function capabilityImplementation(): string
    {
        return ImportShopifyDraftAction::class;
    }

    #[Override]
    public static function capabilityScope(): ShopCapabilityScopeData
    {
        return new ShopCapabilityScopeData(operations: [ShopOperation::Catalogue]);
    }

    #[Override]
    public static function capabilityPosition(): ExtensionPosition
    {
        return ExtensionPosition::priority(0);
    }

    #[Override]
    public static function compatibleCapellApiVersion(): string
    {
        return '^1.0';
    }

    #[Override]
    public function registerCapabilities(ShopCapabilityRegistry $registry): void
    {
        $registry->register(new ShopCapabilityRegistrationData(
            key: self::capabilityKey(),
            package: ShopShopifyServiceProvider::$packageName,
            type: self::capabilityType(),
            contractVersion: self::capabilityContractVersion(),
            implementation: self::capabilityImplementation(),
            scope: self::capabilityScope(),
            position: self::capabilityPosition(),
            sourceClass: self::class,
        ));
    }
}
