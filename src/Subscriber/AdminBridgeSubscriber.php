<?php declare(strict_types=1);

namespace StPiGh\Shopware64SecurityGuard\Subscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/** Runs before any Administration script; no asset build/install dependency and no remote code. */
final class AdminBridgeSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array { return [KernelEvents::RESPONSE => ['onResponse', -16000]]; }

    public function onResponse(ResponseEvent $event): void
    {
        if ($event->getRequest()->attributes->get('_route') !== 'administration.index') { return; }
        $response = $event->getResponse();
        $content = $response->getContent();
        if ($response->getStatusCode() !== 200 || !is_string($content)) { return; }
        $script = file_get_contents(dirname(__DIR__) . '/Resources/public/admin-bridge-guard.js');
        if (!is_string($script) || !preg_match('/<head\b[^>]*>/i', $content)) { throw new \RuntimeException('SW64_SECURITY_GUARD_ADMIN_BOOTSTRAP_MISSING'); }
        $content = preg_replace_callback('/<head\b[^>]*>/i', static function (array $match) use ($script): string { return $match[0] . '<script>' . $script . '</script>'; }, $content, 1);
        $response->setContent($content);
        $response->headers->remove('Content-Length');
        $response->headers->remove('ETag');
        $response->headers->remove('Last-Modified');
        $response->headers->set('Cache-Control', 'private, no-store');
        $hash = "'sha256-" . base64_encode(hash('sha256', $script, true)) . "'";
        foreach (['Content-Security-Policy', 'Content-Security-Policy-Report-Only'] as $name) {
            $policies = $response->headers->all($name);
            if (!$policies) { continue; }
            $policies = array_merge(...array_map(static function (string $policy): array { return explode(',', $policy); }, $policies));
            foreach ($policies as &$policy) {
                $directives = explode(';', $policy);
                $found = [];
                $default = null;
                foreach ($directives as &$directive) {
                    $directive = trim($directive);
                    $key = strtolower(strtok($directive, " \t") ?: '');
                    if ($key === 'default-src') { $default = substr($directive, strlen('default-src')); }
                    if (in_array($key, ['script-src', 'script-src-elem'], true)) { $directive .= ' ' . $hash; $found[] = $key; }
                }
                unset($directive);
                if (!in_array('script-src', $found, true) && $default !== null) { $directives[] = 'script-src' . $default . ' ' . $hash; }
                $policy = implode('; ', $directives);
            }
            unset($policy);
            $response->headers->set($name, $policies);
        }
    }
}
