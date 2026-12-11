<?php declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Shopware\Core\Kernel;

final class ConfigurationTest extends TestCase
{
    public function testShopwareConfigurationSchemaAndServiceXml(): void
    {
        $root = dirname(__DIR__);
        $core = dirname((new ReflectionClass(Kernel::class))->getFileName());
        $document = new DOMDocument();
        self::assertTrue($document->load($root . '/src/Resources/config/config.xml', LIBXML_NONET));
        self::assertTrue($document->schemaValidate($core . '/System/SystemConfig/Schema/config.xsd'));
        $services = new DOMDocument();
        self::assertTrue($services->load($root . '/src/Resources/config/services.xml', LIBXML_NONET));
        self::assertGreaterThan(0, $services->getElementsByTagName('service')->length);
        $di = dirname((new ReflectionClass(\Symfony\Component\DependencyInjection\ContainerBuilder::class))->getFileName());
        self::assertTrue($services->schemaValidate($di . '/Loader/schema/dic/services/services-1.0.xsd'));
    }

    public function testPluginMetadataIdentifiesOnlyTheGenericPlugin(): void
    {
        $metadata = json_decode(file_get_contents(dirname(__DIR__) . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('shopware-platform-plugin', $metadata['type']);
        self::assertSame('StPiGh\\Shopware64SecurityGuard\\StPiGhShopware64SecurityGuard', $metadata['extra']['shopware-plugin-class']);
        self::assertSame('MIT', $metadata['license']);
        self::assertTrue(class_exists($metadata['extra']['shopware-plugin-class']));
    }
    public function testDecoratedOrderEndpointKeepsRequiredEntityAnnotation(): void
    {
        $reader = new \Doctrine\Common\Annotations\AnnotationReader();
        $method = new ReflectionMethod(\StPiGh\Shopware64SecurityGuard\SalesChannel\SafeOrderRoute::class, 'load');
        $annotation = $reader->getMethodAnnotation($method, \Shopware\Core\Framework\Routing\Annotation\Entity::class);
        self::assertNotNull($annotation);
    }

}
