<?php declare(strict_types=1);

namespace STPiGh\Shopware64SecurityGuard\SalesChannel;

use Shopware\Core\Checkout\Order\SalesChannel\AbstractOrderRoute;
use Shopware\Core\Framework\Routing\Annotation\Entity;
use Shopware\Core\Checkout\Order\SalesChannel\OrderRouteResponse;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

final class SafeOrderRoute extends AbstractOrderRoute
{
    private AbstractOrderRoute $inner;

    public function __construct(AbstractOrderRoute $inner) { $this->inner = $inner; }
    public function getDecorated(): AbstractOrderRoute { return $this->inner; }

    /** @Entity("order") */
    public function load(Request $request, SalesChannelContext $context, Criteria $criteria): OrderRouteResponse
    {
        if ($context->getCustomer() === null) {
            $exact = 0;
            foreach ($criteria->getFilters() as $filter) {
                $fields = array_intersect(['deepLinkCode', 'order.deepLinkCode'], $filter->getFields());
                if (!$fields) { continue; }
                if (!$filter instanceof EqualsFilter
                    || !in_array($filter->getField(), ['deepLinkCode', 'order.deepLinkCode'], true)
                    || !is_string($filter->getValue()) || $filter->getValue() === '' || strlen($filter->getValue()) > 256) {
                    throw new AccessDeniedHttpException('SW64_SECURITY_GUARD_EXACT_ORDER_LINK_REQUIRED');
                }
                ++$exact;
            }
            if ($exact !== 1) {
                throw new AccessDeniedHttpException('SW64_SECURITY_GUARD_EXACT_ORDER_LINK_REQUIRED');
            }
        }

        return $this->inner->load($request, $context, $criteria);
    }
}
