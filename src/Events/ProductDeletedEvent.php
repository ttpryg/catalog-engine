<?php

declare(strict_types=1);

namespace Ttpryg\CatalogEngine\Events;

use Ttpryg\CatalogEngine\Entities\Product;

class ProductDeletedEvent
{
    public function __construct(
        public readonly Product $product,
        public readonly bool $softDeleted = true
    ) {}
}
