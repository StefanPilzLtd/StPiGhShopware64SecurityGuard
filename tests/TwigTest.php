<?php declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use STPiGh\Shopware64SecurityGuard\DependencyInjection\Compiler\TwigCallbackPass;
use STPiGh\Shopware64SecurityGuard\Twig\SafeCallbackExtension;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;
use Twig\Environment;
use Twig\Error\RuntimeError;
use Twig\Loader\ArrayLoader;

final class TwigTest extends TestCase
{
    /** @dataProvider workingTemplates */
    public function testNormalArrowTemplatesWork(string $template, string $expected): void
    {
        $twig = new Environment(new ArrayLoader(['test' => $template]));
        $twig->addExtension(new SafeCallbackExtension());
        self::assertSame($expected, $twig->render('test'));
    }

    public function workingTemplates(): array
    {
        return [
            ['{{ [1, 2, 3]|map(v => v * 2)|join(",") }}', '2,4,6'],
            ['{{ [1, 2, 3]|filter(v => v > 1)|join(",") }}', '2,3'],
            ['{{ [1, 2, 3]|reduce((carry, v) => carry + v, 0) }}', '6'],
            ['{{ [3, 1, 2]|sort|join(",") }}', '1,2,3'],
            ['{{ [3, 1, 2]|sort((a, b) => b <=> a)|join(",") }}', '3,2,1'],
            ['{{ {a: 1, b: 2}|map((v, k) => k ~ v)|join(",") }}', 'a1,b2'],
        ];
    }

    /** @dataProvider callbackFilters */
    public function testStringCallbacksCannotReachPHP(string $filter): void
    {
        $this->expectException(RuntimeError::class);
        $twig = new Environment(new ArrayLoader(['test' => '{{ ["x"]|' . $filter . '("strtoupper")|join }}']));
        $twig->addExtension(new SafeCallbackExtension());
        $twig->render('test');
    }

    public function callbackFilters(): array
    {
        return [['map'], ['filter'], ['reduce'], ['sort']];
    }

    public function testArrayAndInvokableCallbacksAreRejected(): void
    {
        $extension = new SafeCallbackExtension();
        foreach ([['AnyClass', 'method'], new class { public function __invoke($x) { return $x; } }] as $callback) {
            try {
                $extension->map(['x'], $callback);
                self::fail('Untrusted callback accepted');
            } catch (RuntimeError $e) {
                self::assertStringContainsString('only Twig arrow closures', $e->getMessage());
            }
        }
    }

    public function testCompilerPassRegistersTheFinalFilterImplementation(): void
    {
        $container = new ContainerBuilder();
        $container->register('loader', ArrayLoader::class)->setArguments([['test' => '{{ [1,2]|map(v => v+1)|join }}']]);
        $container->register('twig', Environment::class)->setArguments([new Reference('loader')])->setPublic(true);
        $container->register(SafeCallbackExtension::class, SafeCallbackExtension::class);
        $container->register('STPiGh\\Shopware64SecurityGuard\\Twig\\TemplateObjectPolicy');
        $container->register('STPiGhShopware64SecurityGuard.twig_sandbox', 'Twig\\Extension\\SandboxExtension')->setArguments([new Reference('STPiGh\\Shopware64SecurityGuard\\Twig\\TemplateObjectPolicy'), true]);
        (new TwigCallbackPass())->process($container);
        $container->compile();
        $twig = $container->get('twig');
        self::assertInstanceOf(SafeCallbackExtension::class, $twig->getFilter('map')->getCallable()[0]);
        self::assertSame('23', $twig->render('test'));
    }
}
