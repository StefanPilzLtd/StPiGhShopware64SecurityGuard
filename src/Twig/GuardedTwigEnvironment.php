<?php declare(strict_types=1);

namespace STPiGh\Shopware64SecurityGuard\Twig;

use Twig\Environment;
use Twig\Node\Node;

/** Retains Shopware's Struct/escaping helpers while checking before their fast path. */
final class GuardedTwigEnvironment extends Environment
{
    public function compile(Node $node): string
    {
        $source = parent::compile($node);
        $source = str_replace('twig_get_attribute(', '\\STPiGh\\Shopware64SecurityGuard\\Twig\\AttributeGuard::getAttribute(', $source);
        if (function_exists('Shopware\\Core\\Framework\\Adapter\\Twig\\sw_escape_filter')) {
            $source = str_replace('twig_escape_filter(', '\\Shopware\\Core\\Framework\\Adapter\\Twig\\sw_escape_filter(', $source);
        }

        return $source;
    }
}
