<?php declare(strict_types=1);

namespace StPiGh\Shopware64SecurityGuard\Subscriber;

use Shopware\Core\PlatformRequest;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use StPiGh\Shopware64SecurityGuard\Security\OrderAccess;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\KernelEvents;

/** Covers the old DocumentPageLoader and both states of FEATURE_NEXT_15707. */
final class LegacyDocumentSubscriber implements EventSubscriberInterface
{
    private OrderAccess $access;
    public function __construct(OrderAccess $access) { $this->access = $access; }
    public static function getSubscribedEvents(): array { return [KernelEvents::CONTROLLER => ['onController', -50]]; }

    public function onController(ControllerEvent $event): void
    {
        $request = $event->getRequest();
        if ($request->attributes->get('_route') !== 'frontend.account.order.single.document') { return; }
        $context = $request->attributes->get(PlatformRequest::ATTRIBUTE_SALES_CHANNEL_CONTEXT_OBJECT);
        $id = $request->attributes->get('documentId');
        $code = $request->attributes->get('deepLinkCode', '');
        if (!$context instanceof SalesChannelContext || !is_string($id) || !is_string($code)) {
            throw new AccessDeniedHttpException('SW64_SECURITY_GUARD_ORDER_ACCESS_DENIED');
        }
        $this->access->assertDocument($id, $code, $request, $context);
    }
}
