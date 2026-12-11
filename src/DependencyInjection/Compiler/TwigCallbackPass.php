<?php declare(strict_types=1);

namespace Sw64SecurityGuard\DependencyInjection\Compiler;

use Sw64SecurityGuard\Twig\SafeCallbackExtension;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

final class TwigCallbackPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        if (!$container->has('twig')) {
            throw new \LogicException('Sw64SecurityGuard requires the Shopware Twig environment.');
        }
        // Runs after the framework Twig extension pass, so core callback filters cannot override ours.
        $container->findDefinition('twig')->addMethodCall('addExtension', [new Reference(SafeCallbackExtension::class)]);
    }
}
