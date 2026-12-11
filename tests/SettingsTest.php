<?php declare(strict_types=1);

use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use STPiGh\Shopware64SecurityGuard\Security\Settings;
use STPiGh\Shopware64SecurityGuard\Security\AllowedHostResolver;
use STPiGh\Shopware64SecurityGuard\Subscriber\RequestSubscriber;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

final class SettingsTest extends TestCase
{
    private function settings(array $values = []): Settings
    {
        $config = $this->createMock(SystemConfigService::class);
        $config->method('get')->willReturnCallback(static function (string $key) use ($values) {
            return $values[substr($key, strlen('STPiGhShopware64SecurityGuard.config.'))] ?? null;
        });

        return new Settings($config);
    }

    public function testSafeDefaultsAndExplicitBooleanValues(): void
    {
        self::assertTrue($this->settings()->enabled('blockClientAggregations'));
        self::assertFalse($this->settings()->enabled('lockExtensionChanges'));
        self::assertFalse($this->settings()->enabled('logClientIp'));
        foreach ([false, 0, '0'] as $value) {
            self::assertFalse($this->settings(['blockRemoteMedia' => $value])->enabled('blockRemoteMedia'));
        }
        foreach ([true, 1, '1'] as $value) {
            self::assertTrue($this->settings(['lockExtensionChanges' => $value])->enabled('lockExtensionChanges'));
        }
        self::assertTrue($this->settings(['blockRemoteMedia' => 'false'])->enabled('blockRemoteMedia'));
        self::assertFalse($this->settings(['logClientIp' => []])->enabled('logClientIp'));
    }

    public function testUnknownSettingIsNotSilentlyEnabled(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->settings()->enabled('unknown');
    }

    public function testAutomaticHostsComeOnlyFromAppUrlAndActiveChannelQuery(): void
    {
        $db = $this->createMock(Connection::class);
        $db->expects(self::exactly(4))->method('fetchAllAssociative')->with(self::stringContains('WHERE channel.active = 1'))->willReturn([['url' => 'https://store.example.test/subdirectory']]);
        $resolver = new AllowedHostResolver($this->settings(), $db, 'https://admin.example.test');
        self::assertTrue($resolver->isAllowed('ADMIN.example.test.'));
        self::assertTrue($resolver->isAllowed('store.example.test'));
        self::assertFalse($resolver->isAllowed('admin.example.test.untrusted.invalid'));
        self::assertFalse($resolver->isAllowed('untrusted.invalid'));
    }

    public function testExplicitHostsReplaceAutomaticHosts(): void
    {
        $db = $this->createMock(Connection::class);
        $db->expects(self::never())->method('fetchAllAssociative');
        $resolver = new AllowedHostResolver($this->settings(['allowedHosts' => 'other.example.test; admin.example.test']), $db, 'https://store.example.test');
        self::assertTrue($resolver->isAllowed('other.example.test'));
        self::assertFalse($resolver->isAllowed('store.example.test'));
    }

    public function testMissingOrMalformedTrustedHostsFailClosed(): void
    {
        $db = $this->createMock(Connection::class);
        $db->method('fetchAllAssociative')->willReturn([['url' => 'javascript://untrusted.invalid']]);
        self::assertFalse((new AllowedHostResolver($this->settings(), $db, ''))->isAllowed('untrusted.invalid'));
        self::assertFalse((new AllowedHostResolver($this->settings(['allowedHosts' => 'https://invalid.example.test']), $db, ''))->isAllowed('invalid.example.test'));
    }

    /** @dataProvider ipLogging */
    public function testBlockedRequestLogsNoPathsOrCredentials(bool $logIp): void
    {
        $settings = $this->settings(['logClientIp' => $logIp]);
        $db = $this->createMock(Connection::class);
        $db->method('fetchAllAssociative')->willReturn([]);
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('warning')->with(self::anything(), self::callback(static function (array $context) use ($logIp): bool {
            $expected = ['reason' => 'untrusted_password_recovery_host', 'method' => 'POST'];
            if ($logIp) {
                $expected['client_ip'] = '198.51.100.10';
            }
            return $context === $expected;
        }));
        $subscriber = new RequestSubscriber($settings, new AllowedHostResolver($settings, $db, 'https://shop.example.test'), $logger);
        $request = Request::create('https://untrusted.invalid/api/_action/user/user-recovery/fixture-secret?token=fixture-secret', 'POST', ['password' => 'fixture-secret'], ['session' => 'fixture-secret'], [], ['REMOTE_ADDR' => '198.51.100.10']);
        $this->expectException(AccessDeniedHttpException::class);
        $subscriber->onRequest(new RequestEvent($this->createMock(HttpKernelInterface::class), $request, HttpKernelInterface::MASTER_REQUEST));
    }

    public function ipLogging(): array { return [[false], [true]]; }
}
