<?php declare(strict_types=1);

namespace STPiGh\Shopware64SecurityGuard\Cart;

use Shopware\Core\Content\Product\Cart\ProductStockReachedError;

/** NEXT-23325: a recalculated, order-blocking error, not a persistent stock warning. */
final class CombinedQuantityError extends ProductStockReachedError
{
    public function getLevel(): int { return self::LEVEL_ERROR; }
    public function isPersistent(): bool { return false; }
}
