<?php

declare(strict_types=1);

namespace Ttpryg\CatalogEngine\Entities;

use DateTimeImmutable;
use DateTimeInterface;
use Ttpryg\CatalogEngine\ValueObjects\Ulid;

class ProductCategory
{
    public const DEFAULT_ID_PREFIX = 'cat_';

    private readonly DateTimeInterface $createdAt;

    public function __construct(
        private string $name,
        private string $slug,
        private int|string|null $parentId = null,
        private ?string $description = null,
        private int|string|null $id = null,
        ?DateTimeInterface $createdAt = null
    ) {
        $this->id = $id ?? Ulid::generate(self::DEFAULT_ID_PREFIX);
        $this->createdAt = $createdAt ?? new DateTimeImmutable;
    }

    public function getId(): int|string|null
    {
        return $this->id;
    }

    public function setId(int|string $id): self
    {
        $this->id = $id;

        return $this;
    }

    public function getParentId(): int|string|null
    {
        return $this->parentId;
    }

    public function setParentId(int|string|null $parentId): self
    {
        $this->parentId = $parentId;

        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;

        return $this;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function setSlug(string $slug): self
    {
        $this->slug = $slug;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): self
    {
        $this->description = $description;

        return $this;
    }

    public function getCreatedAt(): DateTimeInterface
    {
        return $this->createdAt;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'parent_id' => $this->parentId,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'created_at' => $this->createdAt->format(DateTimeInterface::ATOM),
        ];
    }
}
