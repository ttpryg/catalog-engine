<?php

declare(strict_types=1);

namespace Ttpryg\CatalogEngine\Events;

use Ttpryg\CatalogEngine\Entities\ProductVariant;

class VariantUpdatedEvent
{
    /**
     * @param  array<string, mixed>  $previousAttributes
     */
    public function __construct(
        public readonly ProductVariant $variant,
        public readonly array $previousAttributes = []
    ) {}
}
