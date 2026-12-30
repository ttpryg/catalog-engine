<?php

declare(strict_types=1);

namespace Ttpryg\CatalogEngine\Events;

use Ttpryg\CatalogEngine\Entities\ProductVariant;

class VariantCreatedEvent
{
    public function __construct(
        public readonly ProductVariant $variant
    ) {}
}
