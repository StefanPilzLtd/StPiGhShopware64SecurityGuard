<?php declare(strict_types=1);

namespace StPiGh\Shopware64SecurityGuard\Security;

use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Exception\InvalidAggregationQueryException;
use Shopware\Core\Framework\DataAbstractionLayer\Exception\SearchRequestException;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Parser\AggregationParser;

/** Validates the complete nested input before the original 6.4 parser sees it. */
final class SafeAggregationParser extends AggregationParser
{
    private AggregationParser $inner;

    public function __construct(AggregationParser $inner)
    {
        $this->inner = $inner;
    }

    public function buildAggregations(EntityDefinition $definition, array $payload, Criteria $criteria, SearchRequestException $searchRequestException): void
    {
        $aggregations = $payload['aggregations'] ?? null;
        if (!is_array($aggregations) || count($aggregations) > 100) {
            throw new InvalidAggregationQueryException('SW64_SECURITY_GUARD_INVALID_AGGREGATIONS');
        }
        $nodes = 0;
        foreach ($aggregations as $aggregation) {
            $this->validateAggregation($aggregation, 0, $nodes);
        }
        $this->inner->buildAggregations($definition, $payload, $criteria, $searchRequestException);
    }

    public function toArray(array $aggregations): array
    {
        return $this->inner->toArray($aggregations);
    }

    private function validateAggregation($aggregation, int $depth, int &$nodes): void
    {
        if (!is_array($aggregation) || $depth > 16 || ++$nodes > 100) {
            throw new InvalidAggregationQueryException('SW64_SECURITY_GUARD_AGGREGATION_COMPLEXITY');
        }
        if (!Policy::validIdentifier($aggregation['name'] ?? null)) {
            throw new InvalidAggregationQueryException('SW64_SECURITY_GUARD_AGGREGATION_NAME');
        }
        $type = $aggregation['type'] ?? null;
        if (!is_string($type) || !in_array($type, ['avg', 'min', 'max', 'sum', 'stats', 'count', 'entity', 'filter', 'terms', 'histogram'], true)) {
            throw new InvalidAggregationQueryException('SW64_SECURITY_GUARD_AGGREGATION_TYPE');
        }
        if ($type !== 'filter' && !Policy::validField($aggregation['field'] ?? null)) {
            throw new InvalidAggregationQueryException('SW64_SECURITY_GUARD_AGGREGATION_FIELD');
        }
        if (isset($aggregation['sort'])) {
            if (!is_array($aggregation['sort']) || !Policy::validField($aggregation['sort']['field'] ?? null)) {
                throw new InvalidAggregationQueryException('SW64_SECURITY_GUARD_AGGREGATION_SORT');
            }
        }
        if ($type === 'entity') {
            $entity = $aggregation['definition'] ?? null;
            if (!Policy::validIdentifier($entity) || in_array($entity, ['user', 'user_recovery', 'user_access_key', 'integration', 'app', 'app_config', 'system_config', 'customer_recovery'], true)) {
                throw new InvalidAggregationQueryException('SW64_SECURITY_GUARD_AGGREGATION_ENTITY');
            }
        }
        if ($type === 'histogram') {
            if (!in_array($aggregation['interval'] ?? null, ['minute', 'hour', 'day', 'week', 'month', 'quarter', 'year'], true)) {
                throw new InvalidAggregationQueryException('SW64_SECURITY_GUARD_AGGREGATION_INTERVAL');
            }
            if (isset($aggregation['format']) && (!is_string($aggregation['format']) || strlen($aggregation['format']) > 128
                || !preg_match('/\A[A-Za-z0-9%: ._\/-]*\z/D', $aggregation['format']))) {
                throw new InvalidAggregationQueryException('SW64_SECURITY_GUARD_AGGREGATION_FORMAT');
            }
            if (isset($aggregation['timeZone'])) {
                if (!is_string($aggregation['timeZone'])) {
                    throw new InvalidAggregationQueryException('SW64_SECURITY_GUARD_AGGREGATION_TIMEZONE');
                }
                try {
                    new \DateTimeZone($aggregation['timeZone']);
                } catch (\Exception $e) {
                    throw new InvalidAggregationQueryException('SW64_SECURITY_GUARD_AGGREGATION_TIMEZONE');
                }
            }
        }
        if (array_key_exists('aggregation', $aggregation)) {
            $this->validateAggregation($aggregation['aggregation'], $depth + 1, $nodes);
        }
    }
}
