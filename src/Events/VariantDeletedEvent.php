<?php

declare(strict_types=1);

namespace Ttpryg\CatalogEngine\Events;

use Ttpryg\CatalogEngine\Entities\ProductVariant;

class VariantDeletedEvent
{
    public function __construct(
        public readonly ProductVariant $variant
    ) {}
}
