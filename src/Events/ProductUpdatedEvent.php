<?php

declare(strict_types=1);

namespace Ttpryg\CatalogEngine\Events;

use Ttpryg\CatalogEngine\Entities\Product;

class ProductUpdatedEvent
{
    /**
     * @param  array<string, mixed>  $previousAttributes
     * @param  array<string, mixed>  $changedAttributes
     */
    public function __construct(
        public readonly Product $product,
        public readonly array $previousAttributes = [],
        public readonly array $changedAttributes = []
    ) {}
}
