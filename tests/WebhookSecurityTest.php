<?php declare(strict_types=1);

use Doctrine\DBAL\Connection;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use STPiGh\Shopware64SecurityGuard\Security\Settings;
use STPiGh\Shopware64SecurityGuard\Security\WebhookTrust;
use STPiGh\Shopware64SecurityGuard\Webhook\GuardedWebhookClient;

final class WebhookSecurityTest extends TestCase
{
    private const ID = '11111111111111111111111111111111';
    private const URL = 'https://receiver.example.invalid/hooks';
    private function trust(?string $approved, bool $row = true): WebhookTrust
    {
        $config = $this->createMock(SystemConfigService::class);
        $config->method('get')->willReturn($approved);
        $db = $this->createMock(Connection::class);
        $db->method('fetchOne')->willReturn(json_encode(['_value' => $approved]));
        $db->method('fetchAllAssociative')->willReturn($row ? [['id' => self::ID, 'event_name' => 'order.written', 'url' => self::URL]] : []);

        return new WebhookTrust($db);
    }

    /** @dataProvider approvals */
    public function testOnlyReviewedCurrentWebhookDestinationsAndEventsReachTransport(?string $approved, bool $exists, string $event, bool $allowed): void
    {
        $history = [];
        $stack = HandlerStack::create(new MockHandler([new Response(200)]));
        $stack->push(Middleware::history($history));
        $client = new GuardedWebhookClient(new Client(['handler' => $stack]), $this->trust($approved, $exists), new NullLogger());
        $response = $client->sendAsync(new Request('POST', self::URL, [], json_encode(['data' => ['event' => $event], 'source' => ['eventId' => self::ID]])))->wait();
        self::assertCount($allowed ? 1 : 0, $history);
        self::assertSame($allowed ? 200 : 204, $response->getStatusCode());
        if ($allowed) { self::assertFalse($history[0]['options']['allow_redirects']); }
        else { self::assertSame('webhook-suppressed', $response->getHeaderLine('X-Sw64-Security-Guard')); }
    }

    public function approvals(): array
    {
        return [[null, true, 'order.written', false], [self::ID, true, 'order.written', true], [self::ID, false, 'order.written', false], [self::ID, true, 'customer.recovery.request', false], ['malformed', true, 'order.written', false]];
    }

    public function testSynchronousQueueHandlerPostAlsoUsesTheGate(): void
    {
        $history = [];
        $stack = HandlerStack::create(new MockHandler([new Response(200)]));
        $stack->push(Middleware::history($history));
        $client = new GuardedWebhookClient(new Client(['handler' => $stack]), $this->trust(null), new NullLogger());
        self::assertSame(204, $client->post(self::URL, ['body' => json_encode(['data' => ['event' => 'order.written']])])->getStatusCode());
        self::assertCount(0, $history);
    }
    public function testApprovedNonSeekableBodyIsPreservedForTheReceiver(): void
    {
        $history = [];
        $stack = HandlerStack::create(new MockHandler([new Response(200)]));
        $stack->push(Middleware::history($history));
        $client = new GuardedWebhookClient(new Client(['handler' => $stack]), $this->trust(self::ID), new NullLogger());
        $payload = json_encode(['data' => ['event' => 'order.written', 'payload' => ['fixture' => true]]]);
        $body = new \GuzzleHttp\Psr7\NoSeekStream(\GuzzleHttp\Psr7\Utils::streamFor($payload));
        $client->send(new Request('POST', self::URL, [], $body));
        self::assertCount(1, $history);
        self::assertSame($payload, (string) $history[0]['request']->getBody());
    }

}
