<?php declare(strict_types=1);

namespace STPiGh\Shopware64SecurityGuard\Subscriber;

use STPiGh\Shopware64SecurityGuard\Security\Policy;
use STPiGh\Shopware64SecurityGuard\Security\Settings;
use STPiGh\Shopware64SecurityGuard\Security\AllowedHostResolver;
use Psr\Log\LoggerInterface;
use Shopware\Core\Framework\Api\Context\AdminApiSource;
use Shopware\Core\Framework\Context;
use Shopware\Core\PlatformRequest;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\KernelEvents;

final class RequestSubscriber implements EventSubscriberInterface
{
    private Settings $settings;
    private AllowedHostResolver $hosts;
    private LoggerInterface $logger;

    public function __construct(Settings $settings, AllowedHostResolver $hosts, LoggerInterface $logger)
    {
        $this->settings = $settings;
        $this->hosts = $hosts;
        $this->logger = $logger;
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => [['onEarlyRequest', 16384], ['onRequest', 64]],
            KernelEvents::CONTROLLER => ['onController', -40],
            KernelEvents::RESPONSE => ['onResponse', -16384],
        ];
    }

    public function onEarlyRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();
        $path = Policy::path($request->getPathInfo());
        if (Policy::isPasswordFlow($path) && strlen((string) $request->getContent()) > 131072) {
            $this->log($request, 'oversized_auth_payload');
            $event->setResponse(new JsonResponse(['errors' => [['code' => 'SW64_SECURITY_GUARD_AUTH_PAYLOAD_SIZE', 'detail' => 'Authentication request too large.']]], 413, ['Cache-Control' => 'no-store']));
        }
    }

    public function onRequest(RequestEvent $event): void
    {
        $this->check($event->getRequest(), false);
    }

    public function onController(ControllerEvent $event): void
    {
        $request = $event->getRequest();
        $scopes = $request->attributes->get('_routeScope', []);
        $this->check($request, is_array($scopes) && in_array('store-api', $scopes, true));

        $path = Policy::path($request->getPathInfo());
        if (!in_array($request->getMethod(), ['GET', 'HEAD', 'OPTIONS'], true)
            && preg_match('~(?:^|/)api/(?:v[0-9]+/)?_action/system-config(?:/|$)~', $path)) {
            // SystemConfigService deliberately switches to SystemSource internally, so check before the action.
            $context = $request->attributes->get(PlatformRequest::ATTRIBUTE_CONTEXT_OBJECT);
            $source = $context instanceof Context ? $context->getSource() : null;
            if (!$source instanceof AdminApiSource || !$source->isAdmin() || $source->getUserId() === null || $source->getIntegrationId() !== null) {
                $this->deny($request, 'config_requires_human_admin');
            }
        }
        if (!in_array($request->getMethod(), ['GET', 'HEAD', 'OPTIONS'], true)
            && preg_match('~(?:^|/)api/(?:v[0-9]+/)?_action/(?:plugin|app|app-system|extension)(?:/|$)~', $path)) {
            $context = $request->attributes->get(PlatformRequest::ATTRIBUTE_CONTEXT_OBJECT);
            $source = $context instanceof Context ? $context->getSource() : null;
            if (!$source instanceof AdminApiSource || !$source->isAdmin() || $source->getUserId() === null || $source->getIntegrationId() !== null) {
                $this->deny($request, 'extension_actions_require_human_admin');
            }
        }
        if (preg_match('~(?:^|/)api/(?:v[0-9]+/)?_action/clone(?:/|$)~', $path)) {
            $context = $request->attributes->get(PlatformRequest::ATTRIBUTE_CONTEXT_OBJECT);
            $source = $context instanceof Context ? $context->getSource() : null;
            if (!$source instanceof AdminApiSource || !$source->isAdmin() || $source->getUserId() === null || $source->getIntegrationId() !== null) {
                $this->deny($request, 'clone_requires_human_admin');
            }
        }
        if (preg_match('~(?:^|/)api/(?:v[0-9]+/)?(?:(?:search|search-ids)/)?user[-_]recovery(?:/|$)~', $path)) {
            $this->deny($request, 'user_recovery_entity_not_public');
        }
        if (preg_match('~(?:^|/)api/(?:v[0-9]+/)?(?:(?:search|search-ids)/)?user[-_]access[-_]key(?:/|$)~', $path)) {
            $context = $request->attributes->get(PlatformRequest::ATTRIBUTE_CONTEXT_OBJECT);
            $source = $context instanceof Context ? $context->getSource() : null;
            if (!$source instanceof AdminApiSource || !$source->isAdmin() || $source->getUserId() === null || $source->getIntegrationId() !== null) {
                $this->deny($request, 'user_access_keys_require_human_admin');
            }
        }
    }

    private function check(Request $request, bool $storeApiScope): void
    {
        $path = Policy::path($request->getPathInfo());
        if (preg_match('~(?:^|/)api/(?:v[0-9]+/)?_action/user/user-recovery(?:/|$)~', $path)) {
            if (!$this->hosts->isAllowed($request->getHost())) {
                $this->deny($request, 'untrusted_password_recovery_host');
            }
        }

        $storeApi = $storeApiScope || Policy::isStoreApi($path);
        if ($storeApi || Policy::isPasswordFlow($path)) {
            try {
                foreach ([$request->query->all(), $request->request->all()] as $payload) {
                    Policy::inspectPayload($payload, $storeApi && $this->settings->enabled('blockClientAggregations'), $storeApi && $this->settings->enabled('blockClientAssociations'));
                }
            } catch (BadRequestHttpException $e) {
                $this->log($request, $e->getMessage());
                throw $e;
            }
        }

        if (!in_array($request->getMethod(), ['GET', 'HEAD', 'OPTIONS'], true)
            && $this->settings->enabled('lockExtensionChanges')
            && preg_match('~(?:^|/)api/(?:v[0-9]+/)?_action/(?:plugin|app|app-system|extension)(?:/|$)~', $path)) {
            $this->deny($request, 'extension_changes_locked');
        }

        if (preg_match('~(?:^|/)api/(?:v[0-9]+/)?_action/media/[^/]+/upload(?:/|$)~', $path)) {
            if ($this->settings->enabled('blockRemoteMedia') && ($request->request->has('url') || $request->query->has('url'))) {
                $this->deny($request, 'remote_media_import_disabled');
            }
            if ($this->settings->enabled('blockActiveUploads')) {
                $extension = $request->query->get('extension', '');
                if (!is_string($extension) || preg_match('/[^a-zA-Z0-9]/', $extension)
                    || in_array(strtolower($extension), ['svg', 'svgz', 'html', 'htm', 'xhtml', 'xml', 'php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'pht', 'phar', 'shtml', 'cgi', 'pl', 'py', 'sh'], true)) {
                    $this->deny($request, 'active_media_type_disabled');
                }
            }
        }
    }

    public function onResponse(ResponseEvent $event): void
    {
        $response = $event->getResponse();
        if (!$response->headers->has('X-Content-Type-Options')) {
            $response->headers->set('X-Content-Type-Options', 'nosniff');
        }
    }

    private function deny(Request $request, string $reason): void
    {
        $this->log($request, $reason);
        throw new AccessDeniedHttpException('SW64_SECURITY_GUARD_' . strtoupper($reason));
    }

    private function log(Request $request, string $reason): void
    {
        // Never log URL paths, headers, cookies, bodies, query strings or credentials.
        $context = ['reason' => $reason, 'method' => $request->getMethod()];
        if ($this->settings->enabled('logClientIp')) {
            $context['client_ip'] = $request->getClientIp();
        }
        $this->logger->warning('STPiGhShopware64SecurityGuard blocked a request', $context);
    }
}
