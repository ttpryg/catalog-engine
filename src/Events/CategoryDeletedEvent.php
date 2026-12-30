<?php

declare(strict_types=1);

namespace Ttpryg\CatalogEngine\Events;

use Ttpryg\CatalogEngine\Entities\ProductCategory;

class CategoryDeletedEvent
{
    public function __construct(
        public readonly ProductCategory $category
    ) {}
}
