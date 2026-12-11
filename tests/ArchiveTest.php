<?php declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Shopware\Core\Framework\Plugin\PluginExtractor;
use Symfony\Component\Filesystem\Filesystem;

final class ArchiveTest extends TestCase
{
    public function testReleaseArchiveCanInstallAndReplaceThroughTheRealShopwareExtractor(): void
    {
        $root = dirname(__DIR__);
        $metadata = json_decode(file_get_contents($root . '/composer.json'), true);
        $zip = $root . '/dist/STPiGhShopware64SecurityGuard-' . $metadata['version'] . '.zip';
        self::assertFileExists($zip, 'Run python3 bin/build.py before the suite.');
        $fixture = sys_get_temp_dir() . '/sw64-guard-extractor-' . bin2hex(random_bytes(6));
        $filesystem = new Filesystem();
        $filesystem->mkdir($fixture);
        try {
            for ($attempt = 0; $attempt < 2; ++$attempt) {
                $archive = new ZipArchive();
                self::assertTrue($archive->open($zip));
                self::assertSame('STPiGhShopware64SecurityGuard/', $archive->statIndex(0)['name']);
                (new \STPiGh\Shopware64SecurityGuard\Extension\SafePluginExtractor(new PluginExtractor(['plugin' => $fixture], $filesystem), new \STPiGh\Shopware64SecurityGuard\Security\XmlPackageInspector()))->extract($archive, false, 'plugin');
                $archive->close();
                self::assertFileExists($fixture . '/STPiGhShopware64SecurityGuard/src/STPiGhShopware64SecurityGuard.php');
                self::assertFileDoesNotExist($fixture . '/STPiGhShopware64SecurityGuard/obsolete-fixture.php');
                self::assertSame(['STPiGhShopware64SecurityGuard'], array_values(array_diff(scandir($fixture), ['.', '..'])));
                self::assertSame(file_get_contents($root . '/composer.json'), file_get_contents($fixture . '/STPiGhShopware64SecurityGuard/composer.json'));
                file_put_contents($fixture . '/STPiGhShopware64SecurityGuard/obsolete-fixture.php', 'inert fixture');
            }
        } finally {
            $filesystem->remove($fixture);
        }
    }
}
