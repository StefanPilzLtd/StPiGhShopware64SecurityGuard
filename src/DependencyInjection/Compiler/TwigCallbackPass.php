<?php declare(strict_types=1);

namespace STPiGh\Shopware64SecurityGuard\DependencyInjection\Compiler;

use STPiGh\Shopware64SecurityGuard\Twig\SafeCallbackExtension;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

final class TwigCallbackPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        if (!$container->has('twig')) {
            throw new \LogicException('STPiGhShopware64SecurityGuard requires the Shopware Twig environment.');
        }
        $twig = $container->findDefinition('twig');
        $class = $twig->getClass();
        if (!in_array($class, ['Twig\\Environment', 'Shopware\\Core\\Framework\\Adapter\\Twig\\TwigEnvironment', 'STPiGh\\Shopware64SecurityGuard\\Twig\\GuardedTwigEnvironment'], true)) {
            throw new \LogicException('STPiGhShopware64SecurityGuard needs integration with the existing custom Twig environment.');
        }
        $twig->setClass('STPiGh\\Shopware64SecurityGuard\\Twig\\GuardedTwigEnvironment');
        // Runs after the framework Twig extension pass, so core callback filters cannot override ours.
        $container->findDefinition('twig')->addMethodCall('addExtension', [new Reference(SafeCallbackExtension::class)]);
        $container->findDefinition('twig')->addMethodCall('addExtension', [new Reference('STPiGhShopware64SecurityGuard.twig_sandbox')]);

        // NEXT-24667: SEO uses a separate factory-created environment, not the global Twig service.
        if ($container->has('shopware.seo_url.twig')) {
            $seo = $container->findDefinition('shopware.seo_url.twig');
            $seo->addMethodCall('addExtension', [new Reference(SafeCallbackExtension::class)]);
            $seo->addMethodCall('addExtension', [new Reference('STPiGhShopware64SecurityGuard.twig_sandbox')]);
        }
        // NEXT-24679: preserve the handler's constructor, level and formatter configuration.
        $handler = 'Shopware\\Core\\Framework\\Log\\Monolog\\DoctrineSQLHandler';
        if ($container->has($handler) && $container->findDefinition($handler)->getClass() === $handler) {
            $container->findDefinition($handler)->setClass('STPiGh\\Shopware64SecurityGuard\\Logging\\PrivateBusinessEventHandler');
        }

        $document = 'Shopware\\Core\\Checkout\\Document\\SalesChannel\\DocumentRoute';
        if (!$container->hasDefinition($document)) {
            $container->removeDefinition('STPiGh\\Shopware64SecurityGuard\\SalesChannel\\SafeDocumentRoute');
        }
        foreach (['Shopware\\Core\\Framework\\Webhook\\WebhookDispatcher', 'Shopware\\Core\\Framework\\Webhook\\Handler\\WebhookEventMessageHandler'] as $class) {
            if (!$container->hasDefinition($class)) { continue; }
            $definition = $container->getDefinition($class);
            foreach ((new \ReflectionClass($class))->getConstructor()->getParameters() as $index => $parameter) {
                if ((string) $parameter->getType() !== 'GuzzleHttp\\Client') { continue; }
                $clientId = 'STPiGhShopware64SecurityGuard.webhook_client.' . md5($class);
                $client = new \Symfony\Component\DependencyInjection\Definition('STPiGh\\Shopware64SecurityGuard\\Webhook\\GuardedWebhookClient', [
                    $definition->getArgument($index),
                    new Reference('STPiGh\\Shopware64SecurityGuard\\Security\\WebhookTrust'),
                    new Reference('logger'),
                ]);
                $container->setDefinition($clientId, $client);
                $definition->replaceArgument($index, new Reference($clientId));
            }
        }
    }
}
