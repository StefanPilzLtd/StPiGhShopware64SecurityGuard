<?php declare(strict_types=1);

use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Shopware\Core\Checkout\Customer\CustomerEntity;
use Shopware\Core\Checkout\Order\SalesChannel\AbstractOrderRoute;
use Shopware\Core\Checkout\Order\SalesChannel\OrderRouteResponse;
use Shopware\Core\Checkout\Payment\SalesChannel\AbstractHandlePaymentMethodRoute;
use Shopware\Core\Checkout\Payment\SalesChannel\HandlePaymentMethodRouteResponse;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\ContainsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsAnyFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\MultiFilter;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use StPiGh\Shopware64SecurityGuard\SalesChannel\SafeOrderRoute;
use StPiGh\Shopware64SecurityGuard\SalesChannel\SafePaymentRoute;
use StPiGh\Shopware64SecurityGuard\Security\OrderAccess;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

final class OrderSecurityTest extends TestCase
{
    private const OWNER = '11111111111111111111111111111111';
    private const OTHER = '22222222222222222222222222222222';
    private const CHANNEL = '33333333333333333333333333333333';
    private const ORDER = '44444444444444444444444444444444';
    private const DOCUMENT = '55555555555555555555555555555555';

    private function context(?string $customer = null, string $channel = self::CHANNEL): SalesChannelContext
    {
        $context = $this->createMock(SalesChannelContext::class);
        $context->method('getSalesChannelId')->willReturn($channel);
        if ($customer !== null) {
            $entity = new CustomerEntity(); $entity->setId($customer); $entity->setGuest(false);
            $context->method('getCustomer')->willReturn($entity);
        }

        return $context;
    }

    private function row(array $overrides = []): array
    {
        return array_replace(['sales_channel_id' => self::CHANNEL, 'customer_id' => self::OWNER, 'guest' => '0', 'email' => 'guest@example.invalid', 'zipcode' => '12345', 'deep_link_code' => 'fixture-order-link'], $overrides);
    }

    private function access(array $row): OrderAccess
    {
        $db = $this->createMock(Connection::class);
        $db->method('fetchAssociative')->willReturnCallback(static function (string $sql) use ($row) { return strpos($sql, 'FROM document') !== false ? ['order_id' => self::ORDER, 'deep_link_code' => 'fixture-document-link'] : $row; });

        return new OrderAccess($db);
    }

    /** @dataProvider unsafeFilters */
    public function testAnonymousOrderSearchRejectsNonExactOrNestedLinkFilters($filter): void
    {
        $inner = $this->createMock(AbstractOrderRoute::class);
        $inner->expects(self::never())->method('load');
        $this->expectException(AccessDeniedHttpException::class);
        (new SafeOrderRoute($inner))->load(Request::create('/store-api/order'), $this->context(), (new Criteria())->addFilter($filter));
    }

    public function unsafeFilters(): array
    {
        return [
            [new ContainsFilter('deepLinkCode', 'x')],
            [new EqualsAnyFilter('deepLinkCode', ['x', 'y'])],
            [new MultiFilter(MultiFilter::CONNECTION_OR, [new EqualsFilter('deepLinkCode', 'x'), new EqualsFilter('id', self::ORDER)])],
            [new EqualsFilter('deepLinkCode', null)],
            [new EqualsFilter('deepLinkCode', '')],
        ];
    }

    public function testAnonymousSearchRequiresExactlyOneLinkAndLegitimateLinkReachesCore(): void
    {
        $inner = $this->createMock(AbstractOrderRoute::class);
        $inner->expects(self::once())->method('load')->willReturn($this->createMock(OrderRouteResponse::class));
        (new SafeOrderRoute($inner))->load(Request::create('/store-api/order'), $this->context(), (new Criteria())->addFilter(new EqualsFilter('deepLinkCode', 'fixture-link')));
        self::assertTrue(true);
    }

    /** @dataProvider deniedOrders */
    public function testForeignAndCrossChannelOrderActionsAreDenied(?string $customer, array $row, array $body): void
    {
        $this->expectException(AccessDeniedHttpException::class);
        $this->access($this->row($row))->assertOrder(self::ORDER, Request::create('/', 'POST', $body), $this->context($customer));
    }

    public function deniedOrders(): array
    {
        return [
            [self::OTHER, [], []],
            [self::OWNER, ['sales_channel_id' => self::OTHER], []],
            [null, ['guest' => '1'], ['deepLinkCode' => 'fixture-order-link']],
            [null, ['guest' => '1'], ['deepLinkCode' => 'wrong', 'email' => 'guest@example.invalid', 'zipcode' => '12345']],
            [null, ['guest' => '0'], ['deepLinkCode' => 'fixture-order-link', 'email' => 'guest@example.invalid', 'zipcode' => '12345']],
            [null, ['guest' => '1'], ['deepLinkCode' => ['fixture-order-link'], 'email' => 'guest@example.invalid', 'zipcode' => '12345']],
        ];
    }

    public function testOwnOrderAndVerifiedGuestOrderRemainUsable(): void
    {
        $this->access($this->row())->assertOrder(self::ORDER, Request::create('/'), $this->context(self::OWNER));
        $this->access($this->row(['guest' => '1']))->assertOrder(self::ORDER, Request::create('/', 'POST', ['deepLinkCode' => 'fixture-order-link', 'email' => 'guest@example.invalid', 'zipcode' => '12345']), $this->context());
        self::assertTrue(true);
    }

    public function testDocumentUsesItsOwnLinkAndOwnership(): void
    {
        $this->access($this->row())->assertDocument(self::DOCUMENT, '', Request::create('/'), $this->context(self::OWNER));
        $this->access($this->row(['guest' => '1']))->assertDocument(self::DOCUMENT, 'fixture-document-link', Request::create('/', 'POST', ['email' => 'guest@example.invalid', 'zipcode' => '12345']), $this->context());
        $this->expectException(AccessDeniedHttpException::class);
        $this->access($this->row(['guest' => '1']))->assertDocument(self::DOCUMENT, 'fixture-order-link', Request::create('/', 'POST', ['email' => 'guest@example.invalid', 'zipcode' => '12345']), $this->context());
    }

    public function testPaymentChecksTheSameIdThatLegacyCoreReadsDespiteParameterShadowing(): void
    {
        $request = Request::create('/store-api/handle-payment?orderId=' . self::OTHER, 'POST', ['orderId' => self::ORDER]);
        $request->attributes->set('orderId', self::OTHER);
        $inner = $this->createMock(AbstractHandlePaymentMethodRoute::class);
        $inner->expects(self::once())->method('load')->with(self::callback(static function (Request $request): bool { return $request->get('orderId') === self::ORDER && $request->query->get('orderId') === self::ORDER && $request->request->get('orderId') === self::ORDER; }), self::anything())->willReturn($this->createMock(HandlePaymentMethodRouteResponse::class));
        (new SafePaymentRoute($inner, $this->access($this->row())))->load($request, $this->context(self::OWNER));
    }

    public function testForeignPaymentNeverReachesPaymentHandler(): void
    {
        $inner = $this->createMock(AbstractHandlePaymentMethodRoute::class);
        $inner->expects(self::never())->method('load');
        $this->expectException(AccessDeniedHttpException::class);
        (new SafePaymentRoute($inner, $this->access($this->row())))->load(Request::create('/', 'POST', ['orderId' => self::ORDER]), $this->context(self::OTHER));
    }
    public function testVerifiedGuestProofUsesTheCoreRateLimiterWhenAvailable(): void
    {
        $class = 'Shopware\\Core\\Framework\\RateLimiter\\RateLimiter';
        if (!class_exists($class)) { self::markTestSkipped('Core rate limiter absent in this early release.'); }
        $limiter = $this->createMock($class);
        $resource = 'aabbccddaabbccddaabbccddaabbccdd';
        $key = 'sw64-order-proof-' . hash('sha256', $resource . ':' . self::CHANNEL . ':198.51.100.10');
        $limiter->expects(self::once())->method('ensureAccepted')->with($class::GUEST_LOGIN, $key);
        $limiter->expects(self::once())->method('reset')->with($class::GUEST_LOGIN, $key);
        $db = $this->createMock(Connection::class);
        $db->method('fetchAssociative')->willReturn($this->row(['guest' => '1']));
        (new OrderAccess($db, $limiter))->assertOrder($resource, Request::create('/', 'POST', ['deepLinkCode' => 'fixture-order-link', 'email' => 'guest@example.invalid', 'zipcode' => '12345'], [], [], ['REMOTE_ADDR' => '198.51.100.10']), $this->context());
    }

}
