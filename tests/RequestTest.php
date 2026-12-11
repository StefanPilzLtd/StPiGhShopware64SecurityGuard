<?php declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Doctrine\DBAL\Connection;
use STPiGh\Shopware64SecurityGuard\Security\Settings;
use STPiGh\Shopware64SecurityGuard\Security\AllowedHostResolver;
use STPiGh\Shopware64SecurityGuard\Subscriber\RequestSubscriber;
use Psr\Log\NullLogger;
use Shopware\Core\Framework\Api\EventListener\JsonRequestTransformerListener;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\KernelEvents;

final class RequestTest extends TestCase
{
    private function subscriber(array $settings = []): RequestSubscriber
    {
        $config = $this->createMock(SystemConfigService::class);
        $config->method('get')->willReturnCallback(static function (string $key) use ($settings) { return $settings[$key] ?? null; });

        $settingsObject = new Settings($config);
        $connection = $this->createMock(Connection::class);
        $connection->method('fetchAllAssociative')->willReturn([]);

        return new RequestSubscriber($settingsObject, new AllowedHostResolver($settingsObject, $connection, 'https://shop.example.test'), new NullLogger());
    }

    private function event(Request $request): RequestEvent
    {
        return new RequestEvent($this->createMock(HttpKernelInterface::class), $request, HttpKernelInterface::MASTER_REQUEST);
    }

    /** @dataProvider badStoreInputs */
    public function testStoreApiCriteriaAreBlocked(array $input): void
    {
        $this->expectException(BadRequestHttpException::class);
        $this->subscriber()->onRequest($this->event(Request::create('/store-api/product', 'POST', $input)));
    }

    public function badStoreInputs(): array
    {
        return [
            [['aggregations' => [['type' => 'count', 'name' => 'simple', 'field' => 'id']]]],
            [['associations' => ['customer' => []]]],
            [['associations' => ['categories' => ['aggregations' => [['name' => 'nested']]]]]],
            [['aggregations' => 'non-list']],
        ];
    }

    public function testActualJsonListenerRunsBeforeCriteriaInspection(): void
    {
        $request = Request::create('/store-api/product', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json'], '{"aggregations":[{"name":"x","type":"count","field":"id"}]}');
        $dispatcher = new EventDispatcher();
        $dispatcher->addSubscriber(new JsonRequestTransformerListener());
        $dispatcher->addSubscriber($this->subscriber());
        $this->expectException(BadRequestHttpException::class);
        $dispatcher->dispatch($this->event($request), KernelEvents::REQUEST);
    }

    public function testQueryStringCriteriaAreAlsoBlocked(): void
    {
        $request = Request::create('/store-api/product?aggregations[0][name]=x');
        $this->expectException(BadRequestHttpException::class);
        $this->subscriber()->onRequest($this->event($request));
    }

    public function testStandardCheckoutPayloadAndCustomerTextRemainValid(): void
    {
        $request = Request::create('/store-api/account/register', 'POST', ['password' => 'normal-password', 'lastName' => "O'Connor", 'comment' => 'SELECT a; normal customer text', 'billingAddress' => ['street' => 'Main 1']]);
        $event = $this->event($request);
        $this->subscriber()->onRequest($event);
        self::assertNull($event->getResponse());
    }

    public function testOverlongPasswordIsBlockedAtTheLimit(): void
    {
        $this->subscriber()->onRequest($this->event(Request::create('/account/login', 'POST', ['password' => str_repeat('x', 4096)])));
        $this->expectException(BadRequestHttpException::class);
        $this->subscriber()->onRequest($this->event(Request::create('/account/login', 'POST', ['password' => str_repeat('x', 4097)])));
    }

    public function testVeryLargeAuthBodyIsBlockedBeforeJsonParsing(): void
    {
        $event = $this->event(Request::create('/api/oauth/token', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json'], str_repeat('x', 131073)));
        $this->subscriber()->onEarlyRequest($event);
        self::assertSame(413, $event->getResponse()->getStatusCode());
    }

    /** @dataProvider badResetHosts */
    public function testRecoveryRejectsUnexpectedHosts(string $host): void
    {
        $this->expectException(AccessDeniedHttpException::class);
        $this->subscriber()->onRequest($this->event(Request::create('https://' . $host . '/api/_action/user/user-recovery', 'POST')));
    }

    public function badResetHosts(): array
    {
        return [['attacker.invalid'], ['shop.example.test.attacker.invalid'], ['203.0.113.5']];
    }

    public function testExpectedResetHostAndConfiguredAlternateWork(): void
    {
        foreach (['shop.example.test', 'alternate.example'] as $host) {
            $this->subscriber(['STPiGhShopware64SecurityGuard.config.allowedHosts' => 'shop.example.test, alternate.example'])->onRequest($this->event(Request::create('https://' . $host . '/api/_action/user/user-recovery', 'POST')));
        }
        self::assertTrue(true);
    }

    public function testTrustedProxyCannotSupplyAnUnapprovedRecoveryHost(): void
    {
        $old = Request::getTrustedProxies();
        $headers = Request::getTrustedHeaderSet();
        Request::setTrustedProxies(['127.0.0.1'], Request::HEADER_X_FORWARDED_HOST);
        try {
            $request = Request::create('https://shop.example.test/api/_action/user/user-recovery', 'POST', [], [], [], ['REMOTE_ADDR' => '127.0.0.1', 'HTTP_X_FORWARDED_HOST' => 'attacker.invalid']);
            $this->expectException(AccessDeniedHttpException::class);
            $this->subscriber()->onRequest($this->event($request));
        } finally {
            Request::setTrustedProxies($old, $headers);
        }
    }

    /** @dataProvider extensionWrites */
    public function testExtensionWritesAreLocked(string $path, string $method): void
    {
        $this->expectException(AccessDeniedHttpException::class);
        $this->subscriber(['STPiGhShopware64SecurityGuard.config.lockExtensionChanges' => true])->onRequest($this->event(Request::create($path, $method)));
    }

    public function extensionWrites(): array
    {
        return [['/api/_action/extension/upload', 'POST'], ['/api/_action/extension/install/plugin/Example', 'POST'], ['/api/_action/extension/activate/plugin/Example', 'PUT'], ['/api/_action/extension/remove/plugin/Example', 'DELETE'], ['/api/_action/plugin/refresh', 'POST']];
    }

    public function testExtensionUnlockAndSettingsRemainAccessible(): void
    {
        $subscriber = $this->subscriber(['STPiGhShopware64SecurityGuard.config.lockExtensionChanges' => false]);
        $subscriber->onRequest($this->event(Request::create('/api/_action/extension/upload', 'POST')));
        $subscriber->onRequest($this->event(Request::create('/api/_action/system-config', 'POST', ['STPiGhShopware64SecurityGuard.config.lockExtensionChanges' => false])));
        self::assertTrue(true);
    }

    /** @dataProvider activeExtensions */
    public function testActiveMediaTypesAreBlocked(string $extension): void
    {
        $this->expectException(AccessDeniedHttpException::class);
        $this->subscriber()->onRequest($this->event(Request::create('/api/_action/media/fixture/upload?extension=' . $extension, 'POST')));
    }

    public function activeExtensions(): array
    {
        return [['svg'], ['SVG'], ['svgz'], ['html'], ['php'], ['phtml'], ['phar'], ['xhtml'], ['xml'], ['php.jpg']];
    }

    public function testRemoteMediaUrlIsBlockedAndDirectImagesWork(): void
    {
        foreach (['jpg', 'png', 'webp', 'gif', 'pdf'] as $extension) {
            $this->subscriber()->onRequest($this->event(Request::create('/api/_action/media/fixture/upload?extension=' . $extension, 'POST')));
        }
        $this->expectException(AccessDeniedHttpException::class);
        $this->subscriber()->onRequest($this->event(Request::create('/api/_action/media/fixture/upload?extension=jpg', 'POST', ['url' => 'https://example.invalid/image.jpg'])));
    }

    /** @dataProvider recoveryEntities */
    public function testRecoveryEntityCannotBeReadThroughGenericApi(string $path): void
    {
        $request = Request::create($path, 'POST');
        $event = new ControllerEvent($this->createMock(HttpKernelInterface::class), static function (): void {}, $request, HttpKernelInterface::MASTER_REQUEST);
        $this->expectException(AccessDeniedHttpException::class);
        $this->subscriber()->onController($event);
    }

    public function recoveryEntities(): array
    {
        return [['/api/user-recovery/fixture'], ['/api/search/user-recovery'], ['/api/search-ids/user_recovery']];
    }

    public function testResponseAddsNosniffWithoutRewritingContent(): void
    {
        $response = new Response('<script src="/storefront.js"></script>', 200, ['Content-Type' => 'text/html']);
        $event = new ResponseEvent($this->createMock(HttpKernelInterface::class), Request::create('/'), HttpKernelInterface::MASTER_REQUEST, $response);
        $this->subscriber()->onResponse($event);
        self::assertSame('<script src="/storefront.js"></script>', $response->getContent());
        self::assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
    }

    public function testExtensionChangesAreUnlockedByDefault(): void
    {
        $this->subscriber()->onRequest($this->event(Request::create('/api/_action/extension/upload', 'POST')));
        self::assertTrue(true);
    }

    /** @dataProvider legacyPaths */
    public function testLegacyVersionedRoutesAreGuarded(string $path): void
    {
        $this->expectException(AccessDeniedHttpException::class);
        $this->subscriber()->onRequest($this->event(Request::create($path, 'POST', ['url' => 'https://example.invalid/image.jpg'])));
    }

    public function legacyPaths(): array
    {
        return [['/api/v3/_action/media/fixture/upload?extension=jpg'], ['https://untrusted.invalid/api/v3/_action/user/user-recovery']];
    }

    public function testRouteScopeGuardsCustomStoreApiRoutes(): void
    {
        $request = Request::create('/custom/catalog', 'POST', ['aggregations' => [['name' => 'x']]]);
        $request->attributes->set('_routeScope', ['store-api']);
        $event = new ControllerEvent($this->createMock(HttpKernelInterface::class), static function (): void {}, $request, HttpKernelInterface::MASTER_REQUEST);
        $this->expectException(BadRequestHttpException::class);
        $this->subscriber()->onController($event);
    }
    public function testCloneRequiresHumanAdminEvenWithEntityCreatePermission(): void
    {
        $request = Request::create('/api/_action/clone/product/11111111111111111111111111111111', 'POST');
        $source = new \Shopware\Core\Framework\Api\Context\AdminApiSource('22222222222222222222222222222222');
        $source->setPermissions(['product:create']);
        $request->attributes->set(\Shopware\Core\PlatformRequest::ATTRIBUTE_CONTEXT_OBJECT, new \Shopware\Core\Framework\Context($source));
        $event = new ControllerEvent($this->createMock(HttpKernelInterface::class), static function (): void {}, $request, HttpKernelInterface::MASTER_REQUEST);
        $this->expectException(AccessDeniedHttpException::class);
        $this->subscriber()->onController($event);
    }

    public function testHumanAdminCanStillClone(): void
    {
        $request = Request::create('/api/_action/clone/product/11111111111111111111111111111111', 'POST');
        $source = new \Shopware\Core\Framework\Api\Context\AdminApiSource('22222222222222222222222222222222');
        $source->setIsAdmin(true);
        $request->attributes->set(\Shopware\Core\PlatformRequest::ATTRIBUTE_CONTEXT_OBJECT, new \Shopware\Core\Framework\Context($source));
        $event = new ControllerEvent($this->createMock(HttpKernelInterface::class), static function (): void {}, $request, HttpKernelInterface::MASTER_REQUEST);
        $this->subscriber()->onController($event);
        self::assertTrue(true);
    }

    public function testConfigurationActionCannotBypassTheGuardViaItsInternalSystemContext(): void
    {
        $request = Request::create('/api/_action/system-config', 'POST', ['STPiGhShopware64SecurityGuard.config.approvedWebhookIds' => '11111111111111111111111111111111']);
        $source = new \Shopware\Core\Framework\Api\Context\AdminApiSource('22222222222222222222222222222222');
        $source->setPermissions(['system_config:update', 'system_config:create', 'system_config:delete']);
        $request->attributes->set(\Shopware\Core\PlatformRequest::ATTRIBUTE_CONTEXT_OBJECT, new \Shopware\Core\Framework\Context($source));
        $event = new ControllerEvent($this->createMock(HttpKernelInterface::class), static function (): void {}, $request, HttpKernelInterface::MASTER_REQUEST);
        $this->expectException(AccessDeniedHttpException::class);
        $this->subscriber()->onController($event);
    }

    public function testUnlockedExtensionActionsStillRequireHumanFullAdmin(): void
    {
        $request = Request::create('/api/_action/extension/upload', 'POST');
        $source = new \Shopware\Core\Framework\Api\Context\AdminApiSource('22222222222222222222222222222222');
        $source->setPermissions(['system.plugin_upload', 'system.plugin_install']);
        $request->attributes->set(\Shopware\Core\PlatformRequest::ATTRIBUTE_CONTEXT_OBJECT, new \Shopware\Core\Framework\Context($source));
        $event = new ControllerEvent($this->createMock(HttpKernelInterface::class), static function (): void {}, $request, HttpKernelInterface::MASTER_REQUEST);
        $this->expectException(AccessDeniedHttpException::class);
        $this->subscriber()->onController($event);
    }

}
