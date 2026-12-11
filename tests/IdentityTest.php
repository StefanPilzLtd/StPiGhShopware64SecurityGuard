<?php declare(strict_types=1);

use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use StPiGh\Shopware64SecurityGuard\StPiGhShopware64SecurityGuard;
use StPiGh\Shopware64SecurityGuard\Security\Settings;
use StPiGh\Shopware64SecurityGuard\Security\WebhookTrust;
use Symfony\Component\DependencyInjection\ContainerBuilder;

final class IdentityTest extends TestCase
{
    public function testBothPluginIdentitiesCannotBuildTogether(): void
    {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.bundles', ['Sw64SecurityGuard' => 'Sw64SecurityGuard\\Sw64SecurityGuard']);
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Deactivate Sw64SecurityGuard');
        (new StPiGhShopware64SecurityGuard(false, dirname(__DIR__)))->build($container);
    }

    public function testRenamedSettingsReadLegacyValuesButNewFalseAndEmptyValuesWin(): void
    {
        $values = ['Sw64SecurityGuard.config.blockRemoteMedia' => false, 'Sw64SecurityGuard.config.allowedHosts' => 'legacy.example.test', 'Sw64SecurityGuard.config.approvedWebhookIds' => str_repeat('a', 32)];
        $config = $this->createMock(SystemConfigService::class);
        // Emulate core filtering legacy get() values because the old plugin is now inactive.
        $config->method('get')->willReturnCallback(static function (string $key) use (&$values) { return strpos($key, 'StPiGhShopware64SecurityGuard.config.') === 0 ? ($values[$key] ?? null) : null; });
        $config->method('getDomain')->willReturnCallback(static function () use (&$values): array { return $values; });
        $settings = new Settings($config);
        self::assertFalse($settings->enabled('blockRemoteMedia'));
        self::assertSame('legacy.example.test', $settings->allowedHosts());
        self::assertSame([str_repeat('a', 32)], $settings->approvedWebhookIds());
        $values['StPiGhShopware64SecurityGuard.config.blockRemoteMedia'] = true;
        $values['StPiGhShopware64SecurityGuard.config.allowedHosts'] = '';
        $values['StPiGhShopware64SecurityGuard.config.approvedWebhookIds'] = '';
        self::assertTrue($settings->enabled('blockRemoteMedia'));
        self::assertSame('', $settings->allowedHosts());
        self::assertSame([], $settings->approvedWebhookIds());
        $values['StPiGhShopware64SecurityGuard.config.blockRemoteMedia'] = false;
        self::assertFalse($settings->enabled('blockRemoteMedia'));
    }

    /** @dataProvider webhookConfigurations */
    public function testExplicitNewWebhookRevocationNeverReactivatesLegacyApproval($newRaw, bool $allowed): void
    {
        $db = $this->createMock(Connection::class);
        $db->method('fetchOne')->willReturnCallback(static function (string $sql, array $parameters) use ($newRaw) {
            return $parameters[0] === 'StPiGhShopware64SecurityGuard.config.approvedWebhookIds' ? $newRaw : json_encode(['_value' => str_repeat('a', 32)]);
        });
        $db->method('fetchAllAssociative')->willReturn([['id' => str_repeat('a', 32), 'url' => 'https://receiver.example.invalid', 'event_name' => 'order.written']]);
        self::assertSame($allowed, (new WebhookTrust($db))->allows('https://receiver.example.invalid', '{"data":{"event":"order.written"}}'));
    }

    public function webhookConfigurations(): array
    {
        return [[false, true], [null, true], ['{"_value":""}', false], ['{"_value":null}', false], ['{"_value":false}', false], ['not-json', false]];
    }

    public function testCaseCorrectedIdentityReadsInactiveUppercaseConfigurationBeforeOlderIdentity(): void
    {
        $config = $this->createMock(SystemConfigService::class);
        $config->method('get')->willReturn(null);
        $config->method('getDomain')->willReturn([
            'STPiGhShopware64SecurityGuard.config.allowedHosts' => 'previous.example.test',
            'Sw64SecurityGuard.config.allowedHosts' => 'older.example.test',
        ]);
        self::assertSame('previous.example.test', (new Settings($config))->allowedHosts());
    }

    /** @dataProvider caseConfigurations */
    public function testCaseSensitiveWebhookConfigurationPrecedence($current, $previous, bool $allowed): void
    {
        $db = $this->createMock(Connection::class);
        $db->method('fetchOne')->willReturnCallback(static function (string $sql, array $parameters) use ($current, $previous) {
            self::assertStringContainsString('BINARY configuration_key', $sql);
            if ($parameters[0] === 'StPiGhShopware64SecurityGuard.config.approvedWebhookIds') { return $current; }
            if ($parameters[0] === 'STPiGhShopware64SecurityGuard.config.approvedWebhookIds') { return $previous; }
            return json_encode(['_value' => str_repeat('a', 32)]);
        });
        $db->method('fetchAllAssociative')->willReturn([['id' => str_repeat('a', 32), 'url' => 'https://receiver.example.invalid', 'event_name' => 'order.written']]);
        self::assertSame($allowed, (new WebhookTrust($db))->allows('https://receiver.example.invalid', '{"data":{"event":"order.written"}}'));
    }

    public function caseConfigurations(): array
    {
        return [[false, '{"_value":"aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa"}', true], ['{"_value":""}', '{"_value":"aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa"}', false], [false, '{"_value":""}', false], [false, 'not-json', false], [false, false, true]];
    }
}
