<?php declare(strict_types=1);

namespace StPiGh\Shopware64SecurityGuard\Cart;

use Shopware\Core\Checkout\Cart\Cart;
use Shopware\Core\Checkout\Cart\CartBehavior;
use Shopware\Core\Checkout\Cart\CartValidatorInterface;
use Shopware\Core\Checkout\Cart\Error\ErrorCollection;
use Shopware\Core\Checkout\Cart\LineItem\LineItem;
use Shopware\Core\Content\Product\Cart\ProductCartProcessor;
use Shopware\Core\System\SalesChannel\SalesChannelContext;

/** Adapted from SwagPlatformSecurity 1.0.39, NEXT-23325 (shopware AG, MIT). */
final class CombinedQuantityValidator implements CartValidatorInterface
{
    public function validate(Cart $cart, ErrorCollection $errors, SalesChannelContext $context): void
    {
        if (defined(ProductCartProcessor::class . '::SKIP_PRODUCT_STOCK_VALIDATION')) {
            $behavior = method_exists($cart, 'getBehavior') ? $cart->getBehavior() : new CartBehavior($context->getPermissions());
            if ($behavior !== null && $behavior->hasPermission(constant(ProductCartProcessor::class . '::SKIP_PRODUCT_STOCK_VALIDATION'))) { return; }
        }
        $quantities = [];
        $limits = [];
        $items = [];
        foreach ($cart->getLineItems()->getFlat() as $item) {
            $id = $item->getReferencedId();
            if ($item->getType() !== LineItem::PRODUCT_LINE_ITEM_TYPE || $id === null) { continue; }
            $current = $quantities[$id] ?? 0;
            $quantities[$id] = $item->getQuantity() > PHP_INT_MAX - $current ? PHP_INT_MAX : $current + $item->getQuantity();
            $information = $item->getQuantityInformation();
            if ($information !== null && $information->getMaxPurchase() !== null) {
                $limits[$id] = min($limits[$id] ?? PHP_INT_MAX, $information->getMaxPurchase());
                $items[$id] = $item;
            }
        }
        foreach ($limits as $id => $maximum) {
            if ($quantities[$id] <= $maximum) { continue; }
            $item = $items[$id];
            $errors->add(new CombinedQuantityError((string) $id, (string) $item->getLabel(), max(0, $maximum)));
        }
    }
}
