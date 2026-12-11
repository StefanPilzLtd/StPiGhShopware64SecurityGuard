<?php declare(strict_types=1);

namespace StPiGh\Shopware64SecurityGuard;

use Shopware\Core\Framework\Plugin;
use StPiGh\Shopware64SecurityGuard\DependencyInjection\Compiler\TwigCallbackPass;
use Symfony\Component\DependencyInjection\Compiler\PassConfig;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/** No activation/install hooks and no automatic account or integration modifications. */
class StPiGhShopware64SecurityGuard extends Plugin
{
    public function build(ContainerBuilder $container): void
    {
        $bundles = $container->hasParameter('kernel.bundles') ? $container->getParameter('kernel.bundles') : [];
        if (is_array($bundles) && isset($bundles['Sw64SecurityGuard'])) {
            throw new \LogicException('Deactivate Sw64SecurityGuard before activating StPiGhShopware64SecurityGuard. Follow docs/renaming.md while the shop is in maintenance.');
        }
        parent::build($container);
        $container->addCompilerPass(new TwigCallbackPass(), PassConfig::TYPE_BEFORE_OPTIMIZATION, -1000);
    }
}
