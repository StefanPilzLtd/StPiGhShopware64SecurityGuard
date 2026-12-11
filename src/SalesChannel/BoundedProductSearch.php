<?php declare(strict_types=1);

namespace StPiGh\Shopware64SecurityGuard\SalesChannel;

use Shopware\Core\Content\Product\SearchKeyword\ProductSearchBuilderInterface;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/** Inspired by SwagPlatformSecurity 1.0.39, NEXT-37140 (shopware AG, MIT). */
final class BoundedProductSearch implements ProductSearchBuilderInterface
{
    private ProductSearchBuilderInterface $inner;

    public function __construct(ProductSearchBuilderInterface $inner) { $this->inner = $inner; }

    public function build(Request $request, Criteria $criteria, SalesChannelContext $context): void
    {
        $term = $request->get('search', '');
        // Core accepts a single term. Reject nested/array input before its string conversions.
        if (!is_string($term) && !is_numeric($term) && $term !== null) {
            throw new BadRequestHttpException('SW64_SECURITY_GUARD_INVALID_SEARCH_TERM');
        }
        // Bound before trimming: an enormous whitespace prefix must not trigger unbounded work.
        $term = trim(mb_substr((string) $term, 0, 300, 'UTF-8'));
        foreach ([$request->attributes, $request->query, $request->request] as $bag) {
            $bag->set('search', $term);
        }
        // No term text is logged: searches can contain personal data or credentials.
        $this->inner->build($request, $criteria, $context);
    }
}
