<?php

declare(strict_types=1);

namespace Ttpryg\CatalogEngine\Repositories;

use DateTimeImmutable;
use PDO;
use Ttpryg\CatalogEngine\Contracts\VariantRepositoryInterface;
use Ttpryg\CatalogEngine\Entities\ProductVariant;

class PdoVariantRepository implements VariantRepositoryInterface
{
    public function __construct(private readonly PDO $pdo, private readonly string $table = 'product_variants') {}

    public function findById(int|string $id): ?ProductVariant
    {
        $sql = "SELECT * FROM {$this->table} WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id' => $id]);

        $data = $stmt->fetch(PDO::FETCH_ASSOC);

        return $data ? $this->mapToEntity($data) : null;
    }

    public function findBySku(string $sku): ?ProductVariant
    {
        $sql = "SELECT * FROM {$this->table} WHERE sku = :sku";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['sku' => $sku]);

        $data = $stmt->fetch(PDO::FETCH_ASSOC);

        return $data ? $this->mapToEntity($data) : null;
    }

    public function findByProductId(int|string $productId): array
    {
        $sql = "SELECT * FROM {$this->table} WHERE product_id = :product_id ORDER BY id ASC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['product_id' => $productId]);

        $results = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $results[] = $this->mapToEntity($row);
        }

        return $results;
    }

    public function save(ProductVariant $productVariant): ProductVariant
    {
        $sql = "INSERT INTO {$this->table} (id, product_id, sku, name, price, stock, variant_attributes, created_at) 
                VALUES (:id, :product_id, :sku, :name, :price, :stock, :variant_attributes, :created_at)";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'id' => $productVariant->getId(),
            'product_id' => $productVariant->getProductId(),
            'sku' => $productVariant->getSku(),
            'name' => $productVariant->getName(),
            'price' => $productVariant->getPrice(),
            'stock' => $productVariant->getStock(),
            'variant_attributes' => json_encode($productVariant->getVariantAttributes()),
            'created_at' => $productVariant->getCreatedAt()->format('Y-m-d H:i:s'),
        ]);

        return $productVariant;
    }

    public function update(ProductVariant $productVariant): bool
    {
        $sql = "UPDATE {$this->table} 
                SET sku = :sku, 
                    name = :name, 
                    price = :price, 
                    stock = :stock, 
                    variant_attributes = :variant_attributes 
                WHERE id = :id";

        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            'id' => $productVariant->getId(),
            'sku' => $productVariant->getSku(),
            'name' => $productVariant->getName(),
            'price' => $productVariant->getPrice(),
            'stock' => $productVariant->getStock(),
            'variant_attributes' => json_encode($productVariant->getVariantAttributes()),
        ]);
    }

    public function delete(int|string $id): bool
    {
        $sql = "DELETE FROM {$this->table} WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute(['id' => $id]);
    }

    public function updateStock(int|string $id, int $quantityChange): bool
    {
        if ($quantityChange === 0) {
            return $this->findById($id) instanceof \Ttpryg\CatalogEngine\Entities\ProductVariant;
        }

        if ($quantityChange < 0) {
            $sql = "UPDATE {$this->table} SET stock = stock + :change WHERE id = :id AND (stock + :change_check) >= 0";
            $params = ['id' => $id, 'change' => $quantityChange, 'change_check' => $quantityChange];
        } else {
            $sql = "UPDATE {$this->table} SET stock = stock + :change WHERE id = :id";
            $params = ['id' => $id, 'change' => $quantityChange];
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->rowCount() > 0;
    }

    private function mapToEntity(array $data): ProductVariant
    {
        $attributes = [];
        if (! empty($data['variant_attributes'])) {
            $decoded = json_decode($data['variant_attributes'], associative: true);
            if (is_array($decoded)) {
                $attributes = $decoded;
            }
        }

        return new ProductVariant(
            productId: $data['product_id'],
            name: $data['name'],
            sku: $data['sku'] ?? null,
            price: isset($data['price']) ? (float) $data['price'] : null,
            stock: (int) ($data['stock'] ?? 0),
            variantAttributes: $attributes,
            id: $data['id'],
            createdAt: ! empty($data['created_at']) ? new DateTimeImmutable($data['created_at']) : null
        );
    }
}
