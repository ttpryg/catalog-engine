<?php

declare(strict_types=1);

namespace Ttpryg\CatalogEngine\Exceptions;

use InvalidArgumentException;

final class InvalidCatalogArgumentException extends InvalidArgumentException implements ExceptionInterface {}
