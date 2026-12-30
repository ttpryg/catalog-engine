<?php

declare(strict_types=1);

namespace Ttpryg\CatalogEngine\Services;

use Ttpryg\CatalogEngine\Contracts\EventDispatcherInterface;
use Ttpryg\CatalogEngine\Contracts\ProductRepositoryInterface;
use Ttpryg\CatalogEngine\Contracts\SlugGeneratorInterface;
use Ttpryg\CatalogEngine\Entities\Product;
use Ttpryg\CatalogEngine\Events\LowStockDetectedEvent;
use Ttpryg\CatalogEngine\Events\ProductCreatedEvent;
use Ttpryg\CatalogEngine\Events\ProductDeletedEvent;
use Ttpryg\CatalogEngine\Events\ProductPriceChangedEvent;
use Ttpryg\CatalogEngine\Events\ProductStatusChangedEvent;
use Ttpryg\CatalogEngine\Events\ProductStockUpdatedEvent;
use Ttpryg\CatalogEngine\Events\ProductUpdatedEvent;
use Ttpryg\CatalogEngine\Exceptions\InsufficientStockException;
use Ttpryg\CatalogEngine\Exceptions\ProductNotFoundException;
use Ttpryg\CatalogEngine\Utilities\NativeSlugGenerator;

class ProductService
{
    public function __construct(
        private readonly ProductRepositoryInterface $productRepository,
        private ?SlugGeneratorInterface $slugGenerator = null,
        private readonly ?EventDispatcherInterface $eventDispatcher = null
    ) {
        $this->slugGenerator = $slugGenerator ?? new NativeSlugGenerator;
    }

    public function createProduct(
        string $name,
        float $price,
        int|string|null $storeId = null,
        int|string|null $ownerId = null,
        ?string $slug = null,
        ?string $sku = null,
        ?string $summary = null,
        ?string $description = null,
        ?float $salePrice = null,
        int $stock = 0,
        int $minStock = 5,
        int $weightGrams = 0,
        ?array $dimensions = null,
        string $status = 'draft',
        bool $isFeatured = false,
        array $attributes = [],
        array $images = []
    ): Product {
        $generatedSlug = $slug ?: $this->generateUniqueSlug($name);

        $product = new Product(
            name: $name,
            slug: $generatedSlug,
            price: $price,
            storeId: $storeId,
            ownerId: $ownerId,
            sku: $sku,
            summary: $summary,
            description: $description,
            salePrice: $salePrice,
            stock: $stock,
            minStock: $minStock,
            weightGrams: $weightGrams,
            dimensions: $dimensions,
            status: $status,
            isFeatured: $isFeatured,
            attributes: $attributes,
            images: $images
        );

        $savedProduct = $this->productRepository->save($product);

        $this->eventDispatcher?->dispatch(new ProductCreatedEvent($savedProduct));

        return $savedProduct;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateProduct(int|string $productId, array $data): Product
    {
        $product = $this->productRepository->findById($productId);
        if (! $product instanceof \Ttpryg\CatalogEngine\Entities\Product) {
            throw ProductNotFoundException::byId($productId);
        }

        $before = $product->toArray();

        if (isset($data['name'])) {
            $product->setName((string) $data['name']);
        }
        if (isset($data['slug']) && $data['slug'] !== '') {
            $product->setSlug((string) $data['slug']);
        }
        if (array_key_exists('sku', $data)) {
            $product->setSku($data['sku'] !== null ? (string) $data['sku'] : null);
        }
        if (array_key_exists('barcode', $data)) {
            $product->setBarcode($data['barcode'] !== null ? (string) $data['barcode'] : null);
        }
        if (array_key_exists('summary', $data)) {
            $product->setSummary($data['summary'] !== null ? (string) $data['summary'] : null);
        }
        if (array_key_exists('description', $data)) {
            $product->setDescription($data['description'] !== null ? (string) $data['description'] : null);
        }
        if (array_key_exists('cost_price', $data)) {
            $product->setCostPrice($data['cost_price'] !== null ? (float) $data['cost_price'] : null);
        }
        if (isset($data['min_stock'])) {
            $product->setMinStock((int) $data['min_stock']);
        }
        if (isset($data['weight_grams'])) {
            $product->setWeightGrams((int) $data['weight_grams']);
        }
        if (array_key_exists('dimensions', $data)) {
            $product->setDimensions(is_array($data['dimensions']) ? $data['dimensions'] : null);
        }
        if (isset($data['is_featured'])) {
            $product->setIsFeatured((bool) $data['is_featured']);
        }
        if (isset($data['attributes']) && is_array($data['attributes'])) {
            $product->setAttributes($data['attributes']);
        }
        if (isset($data['images']) && is_array($data['images'])) {
            $product->setImages($data['images']);
        }

        $updated = $this->productRepository->update($product);

        if ($updated) {
            $after = $product->toArray();
            $previousAttributes = [];
            $changedAttributes = [];

            foreach ($after as $key => $value) {
                if (($before[$key] ?? null) !== $value) {
                    $previousAttributes[$key] = $before[$key] ?? null;
                    $changedAttributes[$key] = $value;
                }
            }

            if ($changedAttributes !== []) {
                $this->eventDispatcher?->dispatch(
                    new ProductUpdatedEvent($product, $previousAttributes, $changedAttributes)
                );
            }
        }

        return $product;
    }

    public function updatePrice(int|string $productId, float $newPrice, ?float $newSalePrice = null): bool
    {
        $product = $this->productRepository->findById($productId);
        if (! $product instanceof \Ttpryg\CatalogEngine\Entities\Product) {
            throw ProductNotFoundException::byId($productId);
        }

        $oldPrice = $product->getPrice();
        $oldSalePrice = $product->getSalePrice();
        $product->setPrice($newPrice);
        if ($newSalePrice !== null) {
            $product->setSalePrice($newSalePrice);
        }

        $result = $this->productRepository->update($product);

        if ($result && ($oldPrice !== $newPrice || ($newSalePrice !== null && $oldSalePrice !== $newSalePrice))) {
            $this->eventDispatcher?->dispatch(new ProductPriceChangedEvent($product, $oldPrice, $newPrice));
        }

        return $result;
    }

    public function updateStock(int|string $productId, int $quantityChange): bool
    {
        $product = $this->productRepository->findById($productId);
        if (! $product instanceof \Ttpryg\CatalogEngine\Entities\Product) {
            throw ProductNotFoundException::byId($productId);
        }

        $previousStock = $product->getStock();
        $newStock = $previousStock + $quantityChange;

        if ($newStock < 0) {
            throw new InsufficientStockException(abs($quantityChange), $previousStock);
        }

        $result = $this->productRepository->updateStock($productId, $quantityChange);

        if (! $result) {
            if ($quantityChange < 0) {
                $latest = $this->productRepository->findById($productId);
                $latestStock = $latest instanceof \Ttpryg\CatalogEngine\Entities\Product ? $latest->getStock() : $previousStock;
                throw new InsufficientStockException(abs($quantityChange), $latestStock);
            }

            return false;
        }

        $product->setStock($newStock);
        $this->eventDispatcher?->dispatch(new ProductStockUpdatedEvent($product, $previousStock, $newStock));

        if ($newStock <= $product->getMinStock()) {
            $this->eventDispatcher?->dispatch(new LowStockDetectedEvent($product, $newStock, $product->getMinStock()));
        }

        return true;
    }

    public function setStatus(int|string $productId, string $status): bool
    {
        $product = $this->productRepository->findById($productId);
        if (! $product instanceof \Ttpryg\CatalogEngine\Entities\Product) {
            throw ProductNotFoundException::byId($productId);
        }

        $previousStatus = $product->getStatus();
        $product->setStatus($status);

        $updated = $this->productRepository->update($product);

        if ($updated && $previousStatus !== $product->getStatus()) {
            $this->eventDispatcher?->dispatch(
                new ProductStatusChangedEvent($product, $previousStatus, $product->getStatus())
            );
        }

        return $updated;
    }

    public function deleteProduct(int|string $productId, bool $softDelete = true): bool
    {
        $product = $this->productRepository->findById($productId, includeTrashed: true);
        if (! $product instanceof \Ttpryg\CatalogEngine\Entities\Product) {
            throw ProductNotFoundException::byId($productId);
        }

        $deleted = $this->productRepository->delete($productId, $softDelete);

        if ($deleted) {
            $this->eventDispatcher?->dispatch(new ProductDeletedEvent($product, $softDelete));
        }

        return $deleted;
    }

    public function getProductBySlug(string $slug): Product
    {
        $product = $this->productRepository->findBySlug($slug);
        if (! $product instanceof \Ttpryg\CatalogEngine\Entities\Product) {
            throw ProductNotFoundException::bySlug($slug);
        }

        $this->productRepository->incrementViews($product->getId());

        return $product;
    }

    public function getProductsByStore(int|string $storeId, array $criteria = [], int $limit = 20, int $offset = 0): array
    {
        return $this->productRepository->findByStoreId($storeId, $criteria, $limit, $offset);
    }

    public function getProductsByOwner(int|string $ownerId, array $criteria = [], int $limit = 20, int $offset = 0): array
    {
        return $this->productRepository->findByOwnerId($ownerId, $criteria, $limit, $offset);
    }

    private function generateUniqueSlug(string $name): string
    {
        $baseSlug = $this->slugGenerator->generate($name);
        $slug = $baseSlug;
        $counter = 1;

        while ($this->productRepository->findBySlug($slug) instanceof \Ttpryg\CatalogEngine\Entities\Product) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
