<?php declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use STPiGh\Shopware64SecurityGuard\Subscriber\AdminBridgeSubscriber;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

final class AdminBridgeTest extends TestCase
{
    public function testGuardRunsBeforeAdministrationScriptsAndGetsAnExactCspHash(): void
    {
        $request = Request::create('/admin');
        $request->attributes->set('_route', 'administration.index');
        $response = new Response('<html><head><script src="/admin.js"></script></head><body></body></html>', 200, ['Content-Type' => 'text/html', 'Content-Security-Policy' => "default-src 'self'; script-src 'self'; script-src-elem 'self'", 'ETag' => 'fixture-old']);
        (new AdminBridgeSubscriber())->onResponse(new ResponseEvent($this->createMock(HttpKernelInterface::class), $request, HttpKernelInterface::MASTER_REQUEST, $response));
        preg_match('~<head><script>(.*?)</script>~s', $response->getContent(), $match);
        self::assertNotEmpty($match);
        $hash = "'sha256-" . base64_encode(hash('sha256', $match[1], true)) . "'";
        self::assertSame(2, substr_count($response->headers->get('Content-Security-Policy'), $hash));
        self::assertStringContainsString('default-src \'self\'', $response->headers->get('Content-Security-Policy'));
        self::assertStringNotContainsString('unsafe-inline', $response->headers->get('Content-Security-Policy'));
        self::assertFalse($response->headers->has('ETag'));
        self::assertTrue($response->headers->hasCacheControlDirective('no-store'));
    }

    public function testOtherHtmlAndApiResponsesAreUnmodified(): void
    {
        $response = new Response('<html><head></head></html>');
        $original = $response->getContent();
        (new AdminBridgeSubscriber())->onResponse(new ResponseEvent($this->createMock(HttpKernelInterface::class), Request::create('/'), HttpKernelInterface::MASTER_REQUEST, $response));
        self::assertSame($original, $response->getContent());
    }
    public function testEveryCombinedCspPolicyReceivesItsOwnExactHash(): void
    {
        $request = Request::create('/admin');
        $request->attributes->set('_route', 'administration.index');
        $response = new Response('<html><head></head><body></body></html>', 200, ['Content-Security-Policy' => "default-src 'self', default-src 'none'; script-src 'self'"]);
        (new AdminBridgeSubscriber())->onResponse(new ResponseEvent($this->createMock(HttpKernelInterface::class), $request, HttpKernelInterface::MASTER_REQUEST, $response));
        $headers = $response->headers->all('Content-Security-Policy');
        self::assertCount(2, $headers);
        foreach ($headers as $policy) { self::assertStringContainsString("'sha256-", $policy); }
    }

}
