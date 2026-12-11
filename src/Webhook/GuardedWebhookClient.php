<?php declare(strict_types=1);

namespace StPiGh\Shopware64SecurityGuard\Webhook;

use GuzzleHttp\Client;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\LoggerInterface;
use StPiGh\Shopware64SecurityGuard\Security\WebhookTrust;

/** Only injected into webhook delivery, not app registration/payment or general HTTP clients. */
final class GuardedWebhookClient extends Client
{
    private Client $inner;
    private WebhookTrust $trust;
    private LoggerInterface $logger;
    public function __construct(Client $inner, WebhookTrust $trust, LoggerInterface $logger) { $this->inner = $inner; $this->trust = $trust; $this->logger = $logger; }
    public function getConfig(?string $option = null) { return $this->inner->getConfig($option); }

    public function sendAsync(RequestInterface $request, array $options = []): PromiseInterface
    {
        $body = $request->getBody();
        $position = $body->isSeekable() ? $body->tell() : null;
        $payload = (string) $body;
        if ($position !== null) { $body->seek($position); }
        else { $request = $request->withBody(\GuzzleHttp\Psr7\Utils::streamFor($payload)); }
        if (!$this->trust->allows((string) $request->getUri(), $payload)) {
            $this->logger->warning('StPiGhShopware64SecurityGuard suppressed an unapproved webhook delivery', ['reason' => 'webhook_not_approved']);
            // Do not fail a checkout/business event merely because its optional notification is suppressed.
            return Create::promiseFor(new Response(204, ['X-Sw64-Security-Guard' => 'webhook-suppressed']));
        }
        // No redirects: approval for a destination must not authorize delivery to another destination.
        $options['allow_redirects'] = false;

        return $this->inner->sendAsync($request, $options);
    }

    public function send(RequestInterface $request, array $options = []): ResponseInterface { return $this->sendAsync($request, $options)->wait(); }
    public function requestAsync(string $method, $uri = '', array $options = []): PromiseInterface
    {
        $request = new Request($method, $uri, $options['headers'] ?? [], $options['body'] ?? null);
        unset($options['headers'], $options['body']);

        return $this->sendAsync($request, $options);
    }
    public function request(string $method, $uri = '', array $options = []): ResponseInterface { return $this->requestAsync($method, $uri, $options)->wait(); }
}
