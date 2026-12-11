<?php declare(strict_types=1);

namespace STPiGh\Shopware64SecurityGuard\Twig;

use Shopware\Core\Framework\Adapter\Twig\Node\FeatureCallSilentToken;
use Twig\Compiler;
use Twig\Node\Node;

/** Backport of Shopware's quoted feature-flag compilation fix. */
final class SafeFeatureNode extends FeatureCallSilentToken
{
    private string $safeFlag;

    public function __construct(string $flag, Node $body, int $line, string $tag)
    {
        parent::__construct($flag, $body, $line, $tag);
        $this->safeFlag = $flag;
    }

    public function compile(Compiler $compiler): void
    {
        $compiler->addDebugInfo($this)
            ->raw('\\Shopware\\Core\\Framework\\Feature::callSilentIfInactive(')
            ->string($this->safeFlag)
            ->raw(', function () use (&$context) { ')
            ->subcompile($this->getNode('body'))
            ->raw('});');
    }
}
