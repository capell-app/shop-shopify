<?php

declare(strict_types=1);

namespace Capell\ShopShopify;

use Capell\Core\Enums\PackageTypeEnum;
use Capell\Core\Support\Packages\AbstractPackageServiceProvider;
use Override;
use Spatie\LaravelPackageTools\Package;

final class ShopShopifyServiceProvider extends AbstractPackageServiceProvider
{
    public static string $name = 'shop-shopify';

    public static string $packageName = 'capell-app/shop-shopify';

    public static PackageTypeEnum $type = PackageTypeEnum::Plugin;

    #[Override]
    public function configurePackage(Package $package): void
    {
        $package->name(self::$name);
    }
}
