<?php declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Shopware\Core\Framework\Api\Context\AdminApiSource;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Feature;
use StPiGh\Shopware64SecurityGuard\Twig\GuardedTwigEnvironment;
use StPiGh\Shopware64SecurityGuard\Twig\SafeCallbackExtension;
use StPiGh\Shopware64SecurityGuard\Twig\TemplateObjectPolicy;
use Twig\Extension\SandboxExtension;
use Twig\Loader\ArrayLoader;
use Twig\Sandbox\SecurityError;

final class TemplateIsolationTest extends TestCase
{
    private function twig(string $template): GuardedTwigEnvironment
    {
        $twig = new GuardedTwigEnvironment(new ArrayLoader(['test' => $template]));
        $twig->addExtension(new SafeCallbackExtension());
        $twig->addExtension(new SandboxExtension(new TemplateObjectPolicy(), true));

        return $twig;
    }

    /** @dataProvider forbiddenMethods */
    public function testContextMethodsCannotInvokeCallbacksOrMutateRights(string $template): void
    {
        $source = new AdminApiSource('11111111111111111111111111111111');
        $this->expectException(SecurityError::class);
        $this->twig($template)->render('test', ['context' => new Context($source)]);
    }

    public function forbiddenMethods(): array
    {
        return [
            ['{{ context.scope("system", "strtoupper") }}'],
            ['{% set c = context %}{{ attribute(c, "scope", ["system", "strtoupper"]) }}'],
            ['{{ context.assign({scope: "system"}) }}'],
            ['{{ context.getSource().setIsAdmin(true) }}'],
            ['{{ context.source.setIsAdmin(true) }}'],
        ];
    }

    public function testLegitimateContextReadsAndArrowTemplatesRemainAvailable(): void
    {
        $context = Context::createDefaultContext();
        self::assertSame($context->getLanguageId() . ':23', $this->twig('{{ context.languageId }}:{{ [1,2]|map(v => v + 1)|join }}')->render('test', ['context' => $context]));
    }

    public function testContainerAndDatabaseObjectsAreUnavailableFromTemplates(): void
    {
        $container = new \Symfony\Component\DependencyInjection\ContainerBuilder();
        $container->set('fixture', new stdClass());
        $this->expectException(SecurityError::class);
        $this->twig('{{ services.get("fixture") }}')->render('test', ['services' => $container]);
    }

    public function testFeatureFlagIsCompiledAsAStringAndCannotCallPhp(): void
    {
        if (!class_exists('Shopware\\Core\\Framework\\Adapter\\Twig\\TokenParser\\FeatureFlagCallTokenParser')) { self::markTestSkipped('Feature tag not present in this core.'); }
        $flag = "fixture' . strtoupper('marker') . 'flag";
        Feature::registerFeature($flag);
        $twig = $this->twig('{% sw_silent_feature_call "' . $flag . '" %}ordinary content{% endsw_silent_feature_call %}');
        self::assertSame('ordinary content', $twig->render('test'));
        $compiled = $twig->compileSource(new \Twig\Source('{% sw_silent_feature_call "' . $flag . '" %}ok{% endsw_silent_feature_call %}', 'test'));
        self::assertStringNotContainsString("callSilentIfInactive('fixture' . strtoupper", $compiled);
    }
}
