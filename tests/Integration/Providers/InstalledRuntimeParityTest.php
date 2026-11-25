<?php

declare(strict_types=1);

use Capell\Tests\Support\InstalledRuntimeParity;

it('registers the Shopify draft importer through the installed package lifecycle', function (): void {
    InstalledRuntimeParity::assertPackage('shop-shopify');
});
