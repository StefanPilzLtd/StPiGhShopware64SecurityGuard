<?php declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use STPiGh\Shopware64SecurityGuard\Security\SafeAggregationParser;
use Shopware\Core\Content\Product\ProductDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Exception\InvalidAggregationQueryException;
use Shopware\Core\Framework\DataAbstractionLayer\Exception\SearchRequestException;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Parser\AggregationParser;

final class AggregationTest extends TestCase
{
    /** @dataProvider invalidNames */
    public function testInvalidIdentifiersAreRejectedBeforeTheCoreParser($name): void
    {
        $inner = $this->createMock(AggregationParser::class);
        $inner->expects(self::never())->method('buildAggregations');
        $this->expectException(InvalidAggregationQueryException::class);
        (new SafeAggregationParser($inner))->buildAggregations(new ProductDefinition(), ['aggregations' => [['type' => 'count', 'name' => $name, 'field' => 'id']]], new Criteria(), new SearchRequestException());
    }

    public function invalidNames(): array
    {
        return array_map(static function ($x): array { return [$x]; }, ['', 1, null, [], '0', 'a--', 'a-b', 'a b', 'a`', 'a"', 'a\'', 'a?', 'a:bind', 'a;value', "a\0b", 'a/*b*/', 'a,b', 'a(b)', "a\nb", str_repeat('a', 129)]);
    }

    public function testNestedIdentifierIsValidated(): void
    {
        $this->expectException(InvalidAggregationQueryException::class);
        (new SafeAggregationParser(new AggregationParser()))->buildAggregations(new ProductDefinition(), ['aggregations' => [['name' => 'outer', 'type' => 'terms', 'field' => 'id', 'aggregation' => ['name' => 'unsafe?', 'type' => 'count', 'field' => 'id']]]], new Criteria(), new SearchRequestException());
    }

    /** @dataProvider malformedAggregations */
    public function testOtherUntrustedAggregationPartsAreChecked(array $aggregation): void
    {
        $this->expectException(InvalidAggregationQueryException::class);
        (new SafeAggregationParser(new AggregationParser()))->buildAggregations(new ProductDefinition(), ['aggregations' => [$aggregation]], new Criteria(), new SearchRequestException());
    }

    public function malformedAggregations(): array
    {
        return [
            [['name' => 'safe', 'type' => 'count', 'field' => 'id)']],
            [['name' => 'safe', 'type' => 'unknown', 'field' => 'id']],
            [['name' => 'safe', 'type' => 'entity', 'field' => 'id', 'definition' => 'user_recovery']],
            [['name' => 'safe', 'type' => 'terms', 'field' => 'id', 'sort' => ['field' => 'id?']]],
            [['name' => 'safe', 'type' => 'histogram', 'field' => 'createdAt', 'interval' => 'unsafe']],
            [['name' => 'safe', 'type' => 'histogram', 'field' => 'createdAt', 'interval' => 'day', 'format' => "x'y"]],
            [['name' => 'safe', 'type' => 'histogram', 'field' => 'createdAt', 'interval' => 'day', 'timeZone' => 'invalid-zone']],
        ];
    }

    public function testValidNestedCoreAggregationStillWorks(): void
    {
        $parser = new SafeAggregationParser(new AggregationParser());
        $criteria = new Criteria();
        $errors = new SearchRequestException();
        $parser->buildAggregations(new ProductDefinition(), ['aggregations' => [['name' => 'by_product', 'type' => 'terms', 'field' => 'id', 'aggregation' => ['name' => 'total', 'type' => 'count', 'field' => 'id']]]], $criteria, $errors);
        self::assertCount(1, $criteria->getAggregations());
        $array = $parser->toArray($criteria->getAggregations());
        self::assertSame('by_product', $array[0]['name']);
        self::assertSame('total', $array[0]['aggregation']['name']);
    }

    public function testDeepRecursionIsRejected(): void
    {
        $aggregation = ['name' => 'last', 'type' => 'count', 'field' => 'id'];
        for ($i = 0; $i < 20; ++$i) {
            $aggregation = ['name' => 'level_' . $i, 'type' => 'terms', 'field' => 'id', 'aggregation' => $aggregation];
        }
        $this->expectException(InvalidAggregationQueryException::class);
        (new SafeAggregationParser(new AggregationParser()))->buildAggregations(new ProductDefinition(), ['aggregations' => [$aggregation]], new Criteria(), new SearchRequestException());
    }
}
