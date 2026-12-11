<?php declare(strict_types=1);

namespace Sw64SecurityGuard\Extension;

use Shopware\Core\Framework\Plugin\PluginExtractor;
use Sw64SecurityGuard\Security\XmlPackageInspector;

final class SafePluginExtractor extends PluginExtractor
{
    private PluginExtractor $inner;
    private XmlPackageInspector $inspector;
    public function __construct(PluginExtractor $inner, XmlPackageInspector $inspector) { $this->inner = $inner; $this->inspector = $inspector; }

    public function extract(\ZipArchive $archive, bool $delete, string $type): void
    {
        $this->inspector->inspect($archive);
        $this->inner->extract($archive, $delete, $type);
    }
}
