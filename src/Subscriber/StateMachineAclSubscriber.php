<?php declare(strict_types=1);

namespace StPiGh\Shopware64SecurityGuard\Subscriber;

use Shopware\Core\Framework\Api\Context\AdminApiSource;
use Shopware\Core\Framework\Context;
use Shopware\Core\PlatformRequest;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\KernelEvents;

/** Same entity read/update checks as NEXT-32889, without replacing core route metadata. */
final class StateMachineAclSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array { return [KernelEvents::CONTROLLER => ['onController', -50]]; }

    public function onController(ControllerEvent $event): void
    {
        $request = $event->getRequest();
        if (!in_array($request->attributes->get('_route'), ['api.state_machine.states', 'api.state_machine.transition_state'], true)) { return; }
        $entity = $request->attributes->get('entityName');
        $context = $request->attributes->get(PlatformRequest::ATTRIBUTE_CONTEXT_OBJECT);
        $operation = $request->attributes->get('_route') === 'api.state_machine.states' ? 'read' : 'update';
        if (!is_string($entity) || !preg_match('/\A[a-z][a-z0-9_]*\z/D', $entity)
            || !$context instanceof Context || !$context->getSource() instanceof AdminApiSource
            || !$context->isAllowed($entity . ':' . $operation)) {
            throw new AccessDeniedHttpException('SW64_SECURITY_GUARD_STATE_MACHINE_PRIVILEGE_REQUIRED');
        }
    }
}
