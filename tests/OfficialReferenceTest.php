<?php declare(strict_types=1);

use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Shopware\Core\Checkout\Cart\Cart;
use Shopware\Core\Checkout\Cart\Error\ErrorCollection;
use Shopware\Core\Checkout\Cart\LineItem\LineItem;
use Shopware\Core\Checkout\Cart\LineItem\QuantityInformation;
use Shopware\Core\Checkout\Customer\Exception\CustomerNotFoundException;
use Shopware\Core\Checkout\Customer\SalesChannel\AbstractSendPasswordRecoveryMailRoute;
use Shopware\Core\Content\Newsletter\SalesChannel\AbstractNewsletterSubscribeRoute;
use Shopware\Core\Content\Product\SearchKeyword\ProductSearchBuilderInterface;
use Shopware\Core\Framework\Api\Context\AdminApiSource;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\Validation\DataBag\RequestDataBag;
use Shopware\Core\PlatformRequest;
use Shopware\Core\System\SalesChannel\NoContentResponse;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Core\System\SalesChannel\SuccessResponse;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use STPiGh\Shopware64SecurityGuard\Cart\CombinedQuantityValidator;
use STPiGh\Shopware64SecurityGuard\DependencyInjection\Compiler\TwigCallbackPass;
use STPiGh\Shopware64SecurityGuard\Logging\PrivateBusinessEventHandler;
use STPiGh\Shopware64SecurityGuard\SalesChannel\BoundedProductSearch;
use STPiGh\Shopware64SecurityGuard\SalesChannel\SafeNewsletterRoute;
use STPiGh\Shopware64SecurityGuard\SalesChannel\SafeRecoveryRoute;
use STPiGh\Shopware64SecurityGuard\Subscriber\StateMachineAclSubscriber;
use STPiGh\Shopware64SecurityGuard\Twig\SafeCallbackExtension;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\HttpKernelInterface;

final class OfficialReferenceTest extends TestCase
{
    private function channel(): SalesChannelContext
    {
        $context = $this->createMock(SalesChannelContext::class);
        $context->method('getSalesChannelId')->willReturn(str_repeat('1', 32));
        return $context;
    }

    public function testUnknownRecoveryCustomerHasTheSameSuccessShapeAsKnownCustomer(): void
    {
        $inner = $this->createMock(AbstractSendPasswordRecoveryMailRoute::class);
        $inner->method('sendRecoveryMail')->willThrowException(new CustomerNotFoundException('missing@example.invalid'));
        $guard = new SafeRecoveryRoute($inner);
        self::assertInstanceOf(SuccessResponse::class, $guard->sendRecoveryMail(new RequestDataBag(['email' => 'missing@example.invalid']), $this->channel()));
        self::assertSame($inner, $guard->getDecorated());
    }

    public function testRecoveryPreservesCoreSuccessValidationAndRateLimiting(): void
    {
        $data = new RequestDataBag(['email' => 'fixture@example.invalid']);
        $context = $this->channel();
        $response = new SuccessResponse();
        $inner = $this->createMock(AbstractSendPasswordRecoveryMailRoute::class);
        $inner->expects(self::once())->method('sendRecoveryMail')->with($data, $context, false)->willReturn($response);
        self::assertSame($response, (new SafeRecoveryRoute($inner))->sendRecoveryMail($data, $context, false));
        $failed = $this->createMock(AbstractSendPasswordRecoveryMailRoute::class);
        $failed->method('sendRecoveryMail')->willThrowException(new BadRequestHttpException('invalid storefront URL'));
        $this->expectException(BadRequestHttpException::class);
        (new SafeRecoveryRoute($failed))->sendRecoveryMail($data, $context);
    }

    /** @dataProvider newsletterOptions */
    public function testNewsletterHonorsChannelOptInAndPreservesUnsubscribe(bool $doi, string $input, string $expected): void
    {
        $config = $this->createMock(SystemConfigService::class);
        $config->method('get')->with('core.newsletter.doubleOptIn', str_repeat('1', 32))->willReturn($doi);
        $inner = $this->createMock(AbstractNewsletterSubscribeRoute::class);
        $inner->expects(self::once())->method('subscribe')->with(self::callback(static function (RequestDataBag $data) use ($expected): bool { return $data->get('option') === $expected; }), self::anything(), false)->willReturn(new NoContentResponse());
        (new SafeNewsletterRoute($inner, $config))->subscribe(new RequestDataBag(['option' => $input]), $this->channel(), false);
    }

    public function newsletterOptions(): array
    {
        return [[true, 'direct', 'subscribe'], [true, 'subscribe', 'subscribe'], [false, 'subscribe', 'direct'], [true, 'unsubscribe', 'unsubscribe'], [true, 'confirmSubscribe', 'confirmSubscribe']];
    }

    public function testProductSearchBoundsUnicodeAndConflictingRequestSources(): void
    {
        $request = Request::create('/?search=ordinary', 'POST', ['search' => 'other']);
        $request->attributes->set('search', str_repeat('ä', 301));
        $inner = $this->createMock(ProductSearchBuilderInterface::class);
        $inner->expects(self::once())->method('build')->with(self::callback(static function (Request $request): bool {
            return $request->get('search') === str_repeat('ä', 300) && $request->query->get('search') === $request->request->get('search');
        }), self::anything(), self::anything());
        (new BoundedProductSearch($inner))->build($request, new Criteria(), $this->channel());
    }

    public function testNestedSearchNeverReachesCoreBuilder(): void
    {
        $inner = $this->createMock(ProductSearchBuilderInterface::class);
        $inner->expects(self::never())->method('build');
        $this->expectException(BadRequestHttpException::class);
        (new BoundedProductSearch($inner))->build(Request::create('/', 'POST', ['search' => ['nested' => ['invalid']]]), new Criteria(), $this->channel());
    }

    /** @dataProvider statePermissions */
    public function testStateMachineUsesExactEntityAndOperationPermissions(string $route, array $permissions, bool $allowed): void
    {
        $request = Request::create('/');
        $request->attributes->add(['_route' => $route, 'entityName' => 'order_transaction']);
        $source = new AdminApiSource(str_repeat('1', 32)); $source->setPermissions($permissions);
        $request->attributes->set(PlatformRequest::ATTRIBUTE_CONTEXT_OBJECT, new Context($source));
        if (!$allowed) { $this->expectException(AccessDeniedHttpException::class); }
        (new StateMachineAclSubscriber())->onController(new ControllerEvent($this->createMock(HttpKernelInterface::class), static function (): void {}, $request, HttpKernelInterface::MASTER_REQUEST));
        if ($allowed) { self::assertTrue(true); }
    }

    public function statePermissions(): array
    {
        return [
            ['api.state_machine.states', [], false],
            ['api.state_machine.states', ['order:read'], false],
            ['api.state_machine.states', ['order_transaction:read'], true],
            ['api.state_machine.transition_state', ['order_transaction:read'], false],
            ['api.state_machine.transition_state', ['order:update'], false],
            ['api.state_machine.transition_state', ['order_transaction:update'], true],
        ];
    }

    /** @dataProvider cartQuantities */
    public function testCartAggregatesProductReferencesAcrossDistinctAndNestedLineItems(array $quantities, ?int $maximum, bool $blocked): void
    {
        $cart = new Cart('fixture', 'fixture');
        $parent = new LineItem('container', 'container');
        foreach ($quantities as $index => $quantity) {
            $item = new LineItem('distinct-' . $index, LineItem::PRODUCT_LINE_ITEM_TYPE, str_repeat('2', 32), $quantity);
            $information = new QuantityInformation();
            if ($maximum !== null) { $information->setMaxPurchase($maximum); }
            $item->setQuantityInformation($information);
            if ($index === 0) { $cart->add($item); } else { $parent->addChild($item); }
        }
        if (count($quantities) > 1) { $cart->add($parent); }
        $errors = new ErrorCollection();
        (new CombinedQuantityValidator())->validate($cart, $errors, $this->channel());
        self::assertCount($blocked ? 1 : 0, $errors);
        if ($blocked) { $error = $errors->first(); self::assertTrue($error->blockOrder()); self::assertFalse($error->isPersistent()); }
    }

    public function cartQuantities(): array
    {
        return [[[3, 3], 5, true], [[2, 3], 5, false], [[6], 5, true], [[3, 3], null, false]];
    }

    public function testBusinessEventBodiesNeverReachTheSqlLogButOperationalLogsStillDo(): void
    {
        $db = $this->createMock(Connection::class);
        $db->expects(self::once())->method('insert')->with('log_entry', self::callback(static function (array $row): bool { return $row['channel'] === 'app' && $row['message'] === 'ordinary operation'; }));
        $handler = new PrivateBusinessEventHandler($db);
        $record = ['message' => 'sensitive synthetic event', 'level' => 400, 'level_name' => 'ERROR', 'channel' => 'business_events', 'context' => ['customer' => 'synthetic-only'], 'extra' => [], 'datetime' => new DateTimeImmutable()];
        $handler->handle($record);
        $record['channel'] = 'app'; $record['message'] = 'ordinary operation'; $record['context'] = [];
        $handler->handle($record);
    }

    public function testCompilerProtectsSeparateSeoFactoryEnvironmentAndPreservesSqlHandlerOptions(): void
    {
        $container = new ContainerBuilder();
        $container->setDefinition('twig', new Definition(Twig\Environment::class));
        $seo = new Definition(Twig\Environment::class); $seo->setFactory(['existing_factory', 'build']);
        $container->setDefinition('shopware.seo_url.twig', $seo);
        $original = Shopware\Core\Framework\Log\Monolog\DoctrineSQLHandler::class;
        $container->setDefinition($original, new Definition($original, ['connection-fixture', 400, false]));
        (new TwigCallbackPass())->process($container);
        self::assertSame(['existing_factory', 'build'], $seo->getFactory());
        self::assertSame(SafeCallbackExtension::class, (string) $seo->getMethodCalls()[0][1][0]);
        self::assertSame(PrivateBusinessEventHandler::class, $container->getDefinition($original)->getClass());
        self::assertSame(['connection-fixture', 400, false], $container->getDefinition($original)->getArguments());
    }
}
