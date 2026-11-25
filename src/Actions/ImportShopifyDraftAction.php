<?php

declare(strict_types=1);

namespace Capell\ShopShopify\Actions;

use Capell\Shop\Actions\CreatePriceAction;
use Capell\Shop\Actions\CreateProductAction;
use Capell\Shop\Actions\CreateProductVariantAction;
use Capell\Shop\Contracts\ShopCatalogueCapability;
use Capell\Shop\Contracts\ShopIdempotency;
use Capell\Shop\Data\PriceData;
use Capell\Shop\Data\ProductData;
use Capell\Shop\Data\ProductVariantData;
use Capell\Shop\Data\ShopIdempotencyReplayData;
use Capell\Shop\Data\ShopIdempotencyRequestData;
use Capell\Shop\Data\ShopMoneyData;
use Capell\Shop\Exceptions\ShopDomainException;
use Capell\Shop\Models\Product;
use Capell\Shop\Models\StoreSite;
use Capell\ShopifyCommerce\Actions\OAuth\ValidateShopifyShopDomainAction;
use Capell\ShopifyCommerce\Models\ShopifyConnection;
use Capell\ShopifyCommerce\Models\ShopifyProduct;
use Capell\ShopShopify\Data\ImportShopifyDraftData;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsFake;
use Lorisleiva\Actions\Concerns\AsObject;
use Override;

final class ImportShopifyDraftAction implements ShopCatalogueCapability
{
    use AsFake;
    use AsObject;

    public function __construct(private readonly ShopIdempotency $idempotency) {}

    #[Override]
    public static function contractVersion(): string
    {
        return '^1.0';
    }

    public function handle(ImportShopifyDraftData $data): Product
    {
        try {
            return DB::transaction(fn (): Product => $this->import($data), attempts: 5);
        } catch (UniqueConstraintViolationException $uniqueConstraintViolationException) {
            throw new ShopDomainException('The Shopify draft conflicts with an existing Shop handle or SKU.', code: 0, previous: $uniqueConstraintViolationException);
        }
    }

    /** @param array<array-key, mixed> $facts */
    private function hash(array $facts): string
    {
        return hash('sha256', json_encode($facts, JSON_THROW_ON_ERROR));
    }

    private function import(ImportShopifyDraftData $data): Product
    {
        $context = $data->context;
        $store = (string) $context->storeId;
        $site = StoreSite::query()->where(['store_id' => $store, 'site_id' => (string) $context->siteId])->lockForUpdate()->first();
        if (! $site instanceof StoreSite) {
            throw new ShopDomainException('The source Site is not linked to this Store.');
        }

        $connection = ShopifyConnection::query()->whereKey($data->connectionId)
            ->where('site_id', (string) $context->siteId)->lockForUpdate()->first();
        if (! $connection instanceof ShopifyConnection || ! $connection->isActive()
            || $connection->currency_code !== $context->currency || $connection->currency_verified_at === null
            || ! ValidateShopifyShopDomainAction::run($connection->shop_domain)) {
            throw new ShopDomainException('The Shopify connection or its verified currency is unavailable for this Site.');
        }

        // Read only the persisted catalogue for the authorised connection and generation.
        $product = $connection->products()
            ->where('shopify_gid', $data->productGid)
            ->where('installation_generation', $connection->installation_generation)
            ->lockForUpdate()->first();
        if (! $product instanceof ShopifyProduct || $product->shopify_gid !== $data->productGid
            || $product->synced_at === null || $product->status !== 'active') {
            throw new ShopDomainException('The requested Shopify product has no current synced snapshot.');
        }

        $currency = (string) $context->currency;
        $variants = $this->variants($product, $currency);
        $source = $this->hash([strtolower($connection->shop_domain), $product->shopify_gid]);
        $claim = $this->idempotency->claim(new ShopIdempotencyRequestData(
            $context,
            'shop-shopify.draft.import',
            $source,
            $this->hash([
                (string) $context->siteId, $context->channel, (string) $context->marketId, $currency, $data->priceListId,
                $data->connectionId, $connection->installation_generation, $product->handle, $product->title, $variants,
            ]),
        ));
        if ($claim instanceof ShopIdempotencyReplayData) {
            return Product::query()->where('store_id', $store)->find($claim->resultReference)
                ?? throw new ShopDomainException('The original imported Shop draft is unavailable.');
        }

        $draft = CreateProductAction::run(new ProductData($store, $product->handle, $product->title));
        foreach ($variants as $position => $variant) {
            $sku = 'shopify-' . substr($this->hash([$source, $variant['gid']]), 0, 56);
            $draftVariant = CreateProductVariantAction::run(new ProductVariantData($store, $draft->id, $sku, $variant['name'], $position));
            CreatePriceAction::run(new PriceData(
                $store,
                $data->priceListId,
                new ShopMoneyData($variant['minor'], $currency),
                $context->channel,
                (string) $context->marketId,
                variantId: $draftVariant->id,
            ));
        }

        $this->idempotency->complete($claim, new ShopIdempotencyReplayData($draft->id));

        return $draft;
    }

    /** @return list<array{gid:string,name:string,minor:int}> */
    private function variants(ShopifyProduct $product, string $currency): array
    {
        $result = [];
        foreach ($product->variants()->orderBy('shopify_gid')->lockForUpdate()->get() as $variant) {
            if ($variant->price_stale || $variant->price_currency !== $currency
                || preg_match('~\Agid://shopify/ProductVariant/[0-9]{1,24}\z~', $variant->shopify_gid) !== 1
                || preg_match('/\A([0-9]{1,12})\.([0-9]{2})0{4}\z/', $variant->price_amount, $parts) !== 1) {
                throw new ShopDomainException('The Shopify snapshot contains an unavailable or inexact variant price.');
            }

            $result[] = ['gid' => $variant->shopify_gid, 'name' => $variant->title, 'minor' => (int) $parts[1] * 100 + (int) $parts[2]];
        }

        if ($result === []) {
            throw new ShopDomainException('The Shopify product snapshot has no variants.');
        }

        return $result;
    }
}
