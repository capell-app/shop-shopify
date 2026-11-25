<?php

declare(strict_types=1);

use Capell\Core\Facades\CapellCore;
use Capell\Core\Models\Site;
use Capell\Shop\Actions\AllowMarketCurrencyAction;
use Capell\Shop\Actions\CreateChannelAction;
use Capell\Shop\Actions\CreateMarketAction;
use Capell\Shop\Actions\CreatePriceListAction;
use Capell\Shop\Actions\CreateStoreAction;
use Capell\Shop\Actions\LinkChannelMarketAction;
use Capell\Shop\Actions\LinkStoreSiteAction;
use Capell\Shop\Actions\ResolvePurchasableVariantAction;
use Capell\Shop\Data\ChannelMarketData;
use Capell\Shop\Data\MarketCurrencyData;
use Capell\Shop\Data\PriceListData;
use Capell\Shop\Data\ShopChannelData;
use Capell\Shop\Data\ShopContextData;
use Capell\Shop\Data\ShopMarketData;
use Capell\Shop\Data\ShopStoreData;
use Capell\Shop\Data\StoreSiteData;
use Capell\Shop\Enums\ProductStatus;
use Capell\Shop\Enums\ShopCapabilityType;
use Capell\Shop\Enums\ShopOperation;
use Capell\Shop\Exceptions\ShopDomainException;
use Capell\Shop\Exceptions\ShopIdempotencyConflictException;
use Capell\Shop\Models\Price;
use Capell\Shop\Models\Product;
use Capell\Shop\Models\ProductVariant;
use Capell\Shop\Support\ShopCapabilityRegistry;
use Capell\ShopifyCommerce\Enums\ShopifyConnectionStatus;
use Capell\ShopifyCommerce\Models\ShopifyConnection;
use Capell\ShopShopify\Actions\ImportShopifyDraftAction;
use Capell\ShopShopify\Data\ImportShopifyDraftData;
use Capell\Tests\Support\InstalledRuntimeState;
use Capell\Tests\Support\InstalledRuntimeTestCase;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Http;

it('imports one authorised synced Shopify product as a Shop draft and preserves native edits on replay', function (): void {
    InstalledRuntimeState::run(static function (): void {
        InstalledRuntimeTestCase::bootFromPackage(dirname(__DIR__, 2), true);
        expect(CapellCore::isPackageInstalled('capell-app/shop-shopify'))->toBeTrue()
            ->and(CapellCore::isPackageInstalled('capell-app/shopify-commerce'))->toBeTrue()
            ->and(CapellCore::isPackageInstalled('capell-app/shop-admin'))->toBeFalse()
            ->and(CapellCore::isPackageInstalled('capell-app/shop-storefront'))->toBeFalse()
            ->and(CapellCore::isPackageInstalled('capell-app/shop-api'))->toBeFalse()
            ->and(CapellCore::isPackageInstalled('capell-app/shop-stripe'))->toBeFalse();
        Http::preventStrayRequests();
        Http::fake();

        $site = Site::factory()->create();
        $foreign = Site::factory()->create();
        $connection = ShopifyConnection::query()->create([
            'site_id' => $site->getKey(), 'shop_domain' => 'fixture.myshopify.com',
            'status' => ShopifyConnectionStatus::Active, 'access_token' => 'fixture-token', 'currency_code' => 'GBP',
        ]);
        $connection->forceFill(['currency_verified_at' => Date::now(), 'installation_generation' => 2])->save();
        $source = $connection->products()->create([
            'shopify_gid' => 'gid://shopify/Product/100', 'handle' => 'fixture-mug', 'title' => 'Fixture mug',
            'status' => 'active', 'search_text' => 'fixture mug', 'synced_at' => Date::now(),
        ]);
        $variant = $source->variants()->create([
            'shopify_gid' => 'gid://shopify/ProductVariant/101', 'title' => 'Small', 'price_amount' => '12.35',
            'price_currency' => 'GBP', 'price_stale' => false, 'available_for_sale' => true,
        ]);

        $store = 'shopify-import-store';
        CreateStoreAction::run(new ShopStoreData($store, 'Import Store', 'GBP'));
        LinkStoreSiteAction::run(new StoreSiteData($store, (string) $site->getKey()));
        $channel = CreateChannelAction::run(new ShopChannelData($store, 'web', 'Web'));
        $market = CreateMarketAction::run(new ShopMarketData($store, 'gb', 'Great Britain'));
        LinkChannelMarketAction::run(new ChannelMarketData($store, $channel->id, $market->id));
        AllowMarketCurrencyAction::run(new MarketCurrencyData($store, $market->id, 'GBP'));
        $list = CreatePriceListAction::run(new PriceListData($store, 'retail', 'Retail'));
        $context = new ShopContextData($store, 'web', $market->id, 'GBP', (string) $site->getKey());
        $target = new ImportShopifyDraftData($context, $connection->id, $source->shopify_gid, $list->id);

        $registrations = resolve(ShopCapabilityRegistry::class)->for(ShopCapabilityType::CatalogueImporter, $context, ShopOperation::Catalogue);
        expect(array_column($registrations, 'key'))->toContain('capell-app.shop-shopify.draft-import');

        foreach (['JPY' => '1200', 'KWD' => '12.350'] as $currency => $amount) {
            AllowMarketCurrencyAction::run(new MarketCurrencyData($store, $market->id, $currency));
            $connection->update(['currency_code' => $currency]);
            $variant->update(['price_currency' => $currency, 'price_amount' => $amount]);
            $unsupportedContext = new ShopContextData($store, 'web', $market->id, $currency, (string) $site->getKey());
            expect(fn (): Product => ImportShopifyDraftAction::run(new ImportShopifyDraftData(
                $unsupportedContext,
                $connection->id,
                $source->shopify_gid,
                $list->id,
            )))->toThrow(InvalidArgumentException::class);
        }

        expect(Product::query()->count())->toBe(0)->and(Price::query()->count())->toBe(0);
        $connection->update(['currency_code' => 'GBP']);
        $variant->update(['price_currency' => 'GBP', 'price_amount' => '12.35']);

        CreateStoreAction::run(new ShopStoreData('foreign-store', 'Other Store', 'GBP'));
        $wrongStore = new ShopContextData('foreign-store', 'web', $market->id, 'GBP', (string) $site->getKey());
        expect(fn (): Product => ImportShopifyDraftAction::run(new ImportShopifyDraftData($wrongStore, $connection->id, $source->shopify_gid, $list->id)))
            ->toThrow(ShopDomainException::class, 'The source Site is not linked to this Store.');

        $wrongSite = new ShopContextData($store, 'web', $market->id, 'GBP', (string) $foreign->getKey());
        expect(fn (): Product => ImportShopifyDraftAction::run(new ImportShopifyDraftData($wrongSite, $connection->id, $source->shopify_gid, $list->id)))
            ->toThrow(ShopDomainException::class);
        expect(fn (): Product => ImportShopifyDraftAction::run(new ImportShopifyDraftData($context, $connection->id, 'gid://shopify/Product/999', $list->id)))
            ->toThrow(ShopDomainException::class);

        $variant->update(['price_currency' => 'EUR']);
        expect(fn (): Product => ImportShopifyDraftAction::run($target))->toThrow(ShopDomainException::class);
        $variant->update(['price_currency' => 'GBP', 'price_amount' => '12.345']);
        expect(fn (): Product => ImportShopifyDraftAction::run($target))->toThrow(ShopDomainException::class);
        $variant->update(['price_amount' => '12.35', 'price_stale' => true]);
        expect(fn (): Product => ImportShopifyDraftAction::run($target))->toThrow(ShopDomainException::class);
        $variant->update(['price_stale' => false]);
        $invalidPriceScope = new ImportShopifyDraftData($context, $connection->id, $source->shopify_gid, 'missing-price-list');
        expect(fn (): Product => ImportShopifyDraftAction::run($invalidPriceScope))->toThrow(ShopDomainException::class);
        expect(Product::query()->count())->toBe(0)
            ->and(ProductVariant::query()->count())->toBe(0)
            ->and(Price::query()->count())->toBe(0);

        $draft = ImportShopifyDraftAction::run($target);
        $nativeVariant = ProductVariant::query()->sole();
        $price = Price::query()->sole();
        expect($draft->getAttribute('name'))->toBe('Fixture mug');
        expect($draft->status)->toBe(ProductStatus::Draft)
            ->and($nativeVariant->product_id)->toBe($draft->id)
            ->and($price->amount_minor)->toBe(1235)
            ->and($price->currency)->toBe('GBP')
            ->and(ResolvePurchasableVariantAction::run($nativeVariant->id, $context, $list->id))->toBeNull();

        $draft->update(['name' => 'Merchant edited name']);
        $price->update(['amount_minor' => 1400]);
        $replay = ImportShopifyDraftAction::run($target);
        expect($replay->getAttribute('name'))->toBe('Merchant edited name');
        expect($replay->id)->toBe($draft->id)
            ->and(Price::query()->sole()->amount_minor)->toBe(1400)
            ->and(ProductVariant::query()->count())->toBe(1);

        $variant->update(['price_amount' => '19.25']);
        expect(fn (): Product => ImportShopifyDraftAction::run($target))->toThrow(ShopIdempotencyConflictException::class);
        $connection->forceFill(['installation_generation' => 3])->save();
        expect(fn (): Product => ImportShopifyDraftAction::run($target))->toThrow(ShopDomainException::class);
        LinkStoreSiteAction::run(new StoreSiteData($store, (string) $foreign->getKey()));
        $reconnected = ShopifyConnection::query()->create([
            'site_id' => $foreign->getKey(), 'shop_domain' => 'fixture.myshopify.com',
            'status' => ShopifyConnectionStatus::Active, 'access_token' => 'second-fixture-token', 'currency_code' => 'GBP',
        ]);
        $reconnected->forceFill(['currency_verified_at' => Date::now(), 'installation_generation' => 1])->save();
        $duplicateSource = $reconnected->products()->create([
            'shopify_gid' => $source->shopify_gid, 'handle' => 'different-source-handle', 'title' => 'Fixture copy',
            'status' => 'active', 'search_text' => 'fixture copy', 'synced_at' => Date::now(),
        ]);
        $duplicateSource->variants()->create([
            'shopify_gid' => $variant->shopify_gid, 'title' => 'Small', 'price_amount' => '12.35',
            'price_currency' => 'GBP', 'price_stale' => false, 'available_for_sale' => true,
        ]);
        expect(fn (): Product => ImportShopifyDraftAction::run(new ImportShopifyDraftData($wrongSite, $reconnected->id, $source->shopify_gid, $list->id)))
            ->toThrow(ShopIdempotencyConflictException::class);
        expect(Product::query()->count())->toBe(1)->and(Price::query()->sole()->amount_minor)->toBe(1400);
        Http::assertNothingSent();
    });
});
