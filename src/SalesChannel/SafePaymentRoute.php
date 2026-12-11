<?php declare(strict_types=1);

namespace STPiGh\Shopware64SecurityGuard\SalesChannel;

use Shopware\Core\Checkout\Payment\SalesChannel\AbstractHandlePaymentMethodRoute;
use Shopware\Core\Checkout\Payment\SalesChannel\HandlePaymentMethodRouteResponse;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use STPiGh\Shopware64SecurityGuard\Security\OrderAccess;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

final class SafePaymentRoute extends AbstractHandlePaymentMethodRoute
{
    private AbstractHandlePaymentMethodRoute $inner;
    private OrderAccess $access;
    public function __construct(AbstractHandlePaymentMethodRoute $inner, OrderAccess $access) { $this->inner = $inner; $this->access = $access; }
    public function getDecorated(): AbstractHandlePaymentMethodRoute { return $this->inner; }

    public function load(Request $request, SalesChannelContext $context): HandlePaymentMethodRouteResponse
    {
        $id = $request->request->all()['orderId'] ?? $request->query->all()['orderId'] ?? null;
        if (!is_string($id)) { throw new AccessDeniedHttpException('SW64_SECURITY_GUARD_ORDER_ACCESS_DENIED'); }
        // Normalize the value the legacy core reads through Request::get(), excluding route-attribute shadowing.
        $this->access->assertOrder($id, $request, $context);
        $request->attributes->set('orderId', $id);
        $request->query->set('orderId', $id);
        $request->request->set('orderId', $id);

        return $this->inner->load($request, $context);
    }
}
