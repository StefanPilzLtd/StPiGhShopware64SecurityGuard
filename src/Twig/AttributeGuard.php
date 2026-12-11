<?php declare(strict_types=1);

namespace StPiGh\Shopware64SecurityGuard\Twig;

use Shopware\Core\Framework\Struct\Struct;
use Twig\Environment;
use Twig\Source;
use Twig\Template;

final class AttributeGuard
{
    public static function getAttribute(Environment $env, Source $source, $object, $item, array $arguments = [], $type = Template::ANY_CALL, $isDefinedTest = false, $ignoreStrictCheck = false, $sandboxed = false, int $lineno = -1)
    {
        if (is_object($object)) {
            $policy = new TemplateObjectPolicy();
            $policy->checkPropertyAllowed($object, (string) $item);
            $method = (string) $item;
            if ($object instanceof Struct && $type !== Template::METHOD_CALL && !$arguments) {
                foreach (['get' . ucfirst($method), 'is' . ucfirst($method)] as $getter) {
                    if (method_exists($object, $getter)) { $method = $getter; break; }
                }
            }
            $policy->checkMethodAllowed($object, $method);
        }
        if (function_exists('Shopware\\Core\\Framework\\Adapter\\Twig\\sw_get_attribute')) {
            return \Shopware\Core\Framework\Adapter\Twig\sw_get_attribute($env, $source, $object, $item, $arguments, $type, $isDefinedTest, $ignoreStrictCheck, $sandboxed, $lineno);
        }

        return \twig_get_attribute($env, $source, $object, $item, $arguments, $type, $isDefinedTest, $ignoreStrictCheck, $sandboxed, $lineno);
    }
}
