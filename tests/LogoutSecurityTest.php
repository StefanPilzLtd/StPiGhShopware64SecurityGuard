<?php declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Shopware\Core\Checkout\Customer\SalesChannel\AbstractLogoutRoute;
use Shopware\Core\Framework\Validation\DataBag\RequestDataBag;
use Shopware\Core\System\SalesChannel\Context\SalesChannelContextPersister;
use Shopware\Core\System\SalesChannel\ContextTokenResponse;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use StPiGh\Shopware64SecurityGuard\SalesChannel\SafeLogoutRoute;

final class LogoutSecurityTest extends TestCase
{
    public function testIdentityIsInvalidatedBeforeTheCoreRotatesItsToken(): void
    {
        $context = $this->createMock(SalesChannelContext::class);
        $context->method('getToken')->willReturn('fixture-old-token');
        $context->method('getSalesChannelId')->willReturn('11111111111111111111111111111111');
        $cleared = false;
        $persister = $this->createMock(SalesChannelContextPersister::class);
        $persister->expects(self::once())->method('save')->with('fixture-old-token', ['customerId' => null], '11111111111111111111111111111111')->willReturnCallback(static function () use (&$cleared): void { $cleared = true; });
        $inner = $this->createMock(AbstractLogoutRoute::class);
        $inner->expects(self::once())->method('logout')->willReturnCallback(static function () use (&$cleared): ContextTokenResponse { self::assertTrue($cleared); return new ContextTokenResponse('fixture-new-token'); });
        $response = (new SafeLogoutRoute($inner, $persister))->logout($context, new RequestDataBag());
        self::assertSame('fixture-new-token', $response->getToken());
    }
}
