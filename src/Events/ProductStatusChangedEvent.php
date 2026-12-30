<?php

declare(strict_types=1);

namespace Ttpryg\CatalogEngine\Events;

use Ttpryg\CatalogEngine\Entities\Product;

class ProductStatusChangedEvent
{
    public function __construct(
        public readonly Product $product,
        public readonly string $previousStatus,
        public readonly string $newStatus
    ) {}
}
