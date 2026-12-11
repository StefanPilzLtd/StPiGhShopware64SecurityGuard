<?php declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Shopware\Core\Framework\Plugin\Exception\PluginExtractionException;
use STPiGh\Shopware64SecurityGuard\Security\XmlPackageInspector;

final class XmlSecurityTest extends TestCase
{
    /** @dataProvider unsafeXml */
    public function testUnsafeXmlIsRejectedWithoutExternalResourceResolution(string $xml): void
    {
        $calls = 0;
        libxml_set_external_entity_loader(static function () use (&$calls) { ++$calls; return null; });
        try {
            try {
                (new XmlPackageInspector())->inspectXml($xml);
                self::fail('Unsafe XML was accepted');
            } catch (PluginExtractionException $e) {
                self::assertSame(0, $calls, 'No external file or HTTP resource may be requested even during inspection');
            }
        } finally { libxml_set_external_entity_loader(null); }
    }

    public function unsafeXml(): array
    {
        $external = '<!DOCTYPE config [<!ENTITY fixture SYSTEM "file:///nonexistent-synthetic-fixture">]><config>&fixture;</config>';
        return [
            [$external],
            ['<!DOCTYPE config SYSTEM "file:///nonexistent-synthetic-fixture"><config/>'],
            ['<!DOCTYPE config [<!ENTITY % fixture SYSTEM "file:///nonexistent-synthetic-fixture">%fixture;]><config/>'],
            [mb_convert_encoding('<?xml version="1.0" encoding="UTF-16"?>' . $external, 'UTF-16', 'UTF-8')],
            ['<config xmlns:xi="http://www.w3.org/2001/XInclude"><xi:include href="file:///nonexistent-synthetic-fixture" parse="text"/></config>'],
            ['<xs:schema xmlns:xs="http://www.w3.org/2001/XMLSchema"><xs:include schemaLocation="https://example.invalid/schema.xsd"/></xs:schema>'],
            ['<?xml-stylesheet href="https://example.invalid/style.xsl"?><config/>'],
        ];
    }

    public function testOrdinaryConfigurationAndManifestXmlRemainAccepted(): void
    {
        foreach (['<config><card><title>Fixture</title></card></config>', '<manifest xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" xsi:noNamespaceSchemaLocation="https://example.invalid/schema.xsd"><meta><name>Fixture</name></meta></manifest>'] as $xml) {
            (new XmlPackageInspector())->inspectXml($xml);
        }
        self::assertTrue(true);
    }
    public function testUnsafePackageIsRejectedBeforeReplacingAnExistingInstallation(): void
    {
        $directory = sys_get_temp_dir() . '/sw64-package-' . bin2hex(random_bytes(6));
        $filesystem = new \Symfony\Component\Filesystem\Filesystem();
        $filesystem->mkdir($directory . '/plugins/FixturePlugin');
        file_put_contents($directory . '/plugins/FixturePlugin/keep.txt', 'existing installation');
        $archive = new \ZipArchive();
        $archive->open($directory . '/fixture.zip', \ZipArchive::CREATE);
        $archive->addEmptyDir('FixturePlugin');
        $archive->addFromString('FixturePlugin/manifest.xml', '<!DOCTYPE fixture [<!ENTITY x SYSTEM "file:///nonexistent-synthetic-fixture">]><manifest>&x;</manifest>');
        $archive->close();
        $archive->open($directory . '/fixture.zip');
        try {
            $extractor = new \STPiGh\Shopware64SecurityGuard\Extension\SafePluginExtractor(new \Shopware\Core\Framework\Plugin\PluginExtractor(['plugin' => $directory . '/plugins'], $filesystem), new XmlPackageInspector());
            try { $extractor->extract($archive, false, 'plugin'); self::fail('Unsafe package was extracted'); }
            catch (PluginExtractionException $e) { self::assertSame('existing installation', file_get_contents($directory . '/plugins/FixturePlugin/keep.txt')); }
        } finally { $archive->close(); $filesystem->remove($directory); }
    }

    public function testTraversalEntryIsRejectedEvenAtTheFirstFilePosition(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'sw64-zip-');
        $archive = new \ZipArchive();
        $archive->open($path, \ZipArchive::OVERWRITE);
        $archive->addFromString('../outside-fixture.txt', 'inert fixture');
        $archive->close();
        $archive->open($path);
        try {
            $this->expectException(PluginExtractionException::class);
            (new XmlPackageInspector())->inspect($archive);
        } finally { $archive->close(); unlink($path); }
    }

    public function testSecondPackageRootCannotBeSmuggledBehindASharedPrefix(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'sw64-zip-');
        $archive = new \ZipArchive();
        $archive->open($path, \ZipArchive::OVERWRITE);
        $archive->addEmptyDir('FixturePlugin');
        $archive->addFromString('FixturePluginSibling/file.txt', 'inert fixture');
        $archive->close();
        $archive->open($path);
        try {
            $this->expectException(PluginExtractionException::class);
            (new XmlPackageInspector())->inspect($archive);
        } finally { $archive->close(); unlink($path); }
    }

}
