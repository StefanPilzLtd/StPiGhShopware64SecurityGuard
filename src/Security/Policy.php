<?php declare(strict_types=1);

namespace StPiGh\Shopware64SecurityGuard\Security;

use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

final class Policy
{
    public static function path(string $path): string
    {
        for ($i = 0; $i < 3; ++$i) {
            $next = rawurldecode($path);
            if ($next === $path) {
                break;
            }
            $path = $next;
        }

        return strtolower((string) preg_replace('~/+~', '/', $path));
    }

    public static function isStoreApi(string $path): bool
    {
        return (bool) preg_match('~(?:^|/)store-api(?:/|$)~', self::path($path));
    }

    public static function isPasswordFlow(string $path): bool
    {
        return (bool) preg_match('~(?:^|/)(?:api/(?:v[0-9]+/)?oauth/token|api/(?:v[0-9]+/)?_action/user/user-recovery|api/(?:v[0-9]+/)?user(?:/|$)|store-api/(?:v[0-9]+/)?account(?:/|$)|account(?:/|$))~', self::path($path));
    }

    /** Inspects structure, never rejects SQL-looking customer values or logs passwords. */
    public static function inspectPayload(array $payload, bool $blockAggregations, bool $blockAssociations): void
    {
        $nodes = 0;
        self::walk($payload, 0, $nodes, $blockAggregations, $blockAssociations);
    }

    private static function walk(array $payload, int $depth, int &$nodes, bool $blockAggregations, bool $blockAssociations): void
    {
        if ($depth > 32 || ($nodes += count($payload)) > 10000) {
            throw new BadRequestHttpException('SW64_SECURITY_GUARD_PAYLOAD_COMPLEXITY');
        }
        foreach ($payload as $key => $value) {
            $key = strtolower((string) $key);
            if (in_array($key, ['password', 'passwordconfirm', 'passwordconfirmation', 'passwordrepeat', 'newpassword', 'currentpassword'], true)
                && is_string($value) && strlen($value) > 4096) {
                throw new BadRequestHttpException('SW64_SECURITY_GUARD_PASSWORD_LENGTH');
            }
            if ($blockAggregations && $key === 'aggregations' && $value !== [] && $value !== null) {
                throw new BadRequestHttpException('SW64_SECURITY_GUARD_STORE_API_AGGREGATIONS_DISABLED');
            }
            if ($blockAssociations && $key === 'associations' && $value !== [] && $value !== null) {
                throw new BadRequestHttpException('SW64_SECURITY_GUARD_STORE_API_ASSOCIATIONS_DISABLED');
            }
            if (is_array($value)) {
                self::walk($value, $depth + 1, $nodes, $blockAggregations, $blockAssociations);
            }
        }
    }

    public static function validIdentifier($value): bool
    {
        return is_string($value) && strlen($value) <= 128
            && (bool) preg_match('/\A[A-Za-z_][A-Za-z0-9_]*\z/D', $value);
    }

    public static function validField($value): bool
    {
        return is_string($value) && strlen($value) <= 512
            && (bool) preg_match('/\A[A-Za-z_][A-Za-z0-9_]*(?:\.[A-Za-z0-9_]+)*\z/D', $value);
    }

}
