<?php declare(strict_types=1);

namespace STPiGh\Shopware64SecurityGuard\Twig;

use Doctrine\DBAL\Connection;
use Psr\Container\ContainerInterface;
use Shopware\Core\Framework\Api\Context\ContextSource;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepositoryInterface;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Twig\Sandbox\SecurityNotAllowedMethodError;
use Twig\Sandbox\SecurityNotAllowedPropertyError;
use Twig\Sandbox\SecurityPolicyInterface;

/** Adds object access restrictions; preserves normal Shopware tags, filters and functions. */
final class TemplateObjectPolicy implements SecurityPolicyInterface
{
    public function checkSecurity($tags, $filters, $functions): void
    {
    }

    public function checkMethodAllowed($object, $method): void
    {
        if ($this->sensitive($object)
            || ($this->context($object) && !preg_match('/\A(?:get|is|has)[A-Z_]/', $method))) {
            throw new SecurityNotAllowedMethodError('Security-sensitive method is not accessible from templates.', get_class($object), $method);
        }
    }

    public function checkPropertyAllowed($object, $property): void
    {
        if ($this->sensitive($object)) {
            throw new SecurityNotAllowedPropertyError('Security-sensitive object is not accessible from templates.', get_class($object), $property);
        }
    }

    private function context($object): bool
    {
        return $object instanceof Context || $object instanceof SalesChannelContext || $object instanceof ContextSource;
    }

    private function sensitive($object): bool
    {
        return $object instanceof Connection || $object instanceof ContainerInterface
            || $object instanceof EntityRepositoryInterface || $object instanceof \ReflectionClass
            || $object instanceof \ReflectionFunctionAbstract;
    }
}
