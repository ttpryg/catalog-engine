<?php

declare(strict_types=1);

namespace Ttpryg\CatalogEngine\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Ttpryg\CatalogEngine\Exceptions\InvalidCatalogArgumentException;
use Ttpryg\CatalogEngine\ValueObjects\Ulid;

class UlidTest extends TestCase
{
    public function test_generate_returns_26_character_ulid(): void
    {
        $ulid = Ulid::generate();

        $this->assertMatchesRegularExpression('/^[0-9A-HJKMNP-TV-Z]{26}$/', $ulid);
    }

    public function test_generate_prepends_custom_prefix(): void
    {
        $ulid = Ulid::generate('prd_');

        $this->assertMatchesRegularExpression('/^prd_[0-9A-HJKMNP-TV-Z]{26}$/', $ulid);
    }

    public function test_generate_returns_unique_values(): void
    {
        $this->assertNotSame(Ulid::generate('var_'), Ulid::generate('var_'));
    }

    public function test_generate_rejects_prefix_longer_than_four_characters(): void
    {
        $this->expectException(InvalidCatalogArgumentException::class);

        Ulid::generate('prod_');
    }
}
