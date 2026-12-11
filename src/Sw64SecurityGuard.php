<?php declare(strict_types=1);

namespace Sw64SecurityGuard;

use Shopware\Core\Framework\Plugin;
use Sw64SecurityGuard\DependencyInjection\Compiler\TwigCallbackPass;
use Symfony\Component\DependencyInjection\Compiler\PassConfig;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/** No activation/install hooks and no automatic account or integration modifications. */
class Sw64SecurityGuard extends Plugin
{
    public function build(ContainerBuilder $container): void
    {
        parent::build($container);
        $container->addCompilerPass(new TwigCallbackPass(), PassConfig::TYPE_BEFORE_OPTIMIZATION, -1000);
    }
}
