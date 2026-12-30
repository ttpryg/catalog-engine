<?php

declare(strict_types=1);

namespace Ttpryg\CatalogEngine\Events;

use Ttpryg\CatalogEngine\Entities\ProductCategory;

class CategoryUpdatedEvent
{
    /**
     * @param  array<string, mixed>  $previousAttributes
     */
    public function __construct(
        public readonly ProductCategory $category,
        public readonly array $previousAttributes = []
    ) {}
}
