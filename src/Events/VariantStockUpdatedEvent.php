<?php

declare(strict_types=1);

namespace Ttpryg\CatalogEngine\Events;

use Ttpryg\CatalogEngine\Entities\ProductVariant;

class VariantStockUpdatedEvent
{
    public function __construct(
        public readonly ProductVariant $variant,
        public readonly int $previousStock,
        public readonly int $newStock
    ) {}
}
