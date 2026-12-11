<?php declare(strict_types=1);

namespace STPiGh\Shopware64SecurityGuard\SalesChannel;

use Shopware\Core\Checkout\Customer\SalesChannel\AbstractLogoutRoute;
use Shopware\Core\Framework\Validation\DataBag\RequestDataBag;
use Shopware\Core\System\SalesChannel\Context\SalesChannelContextPersister;
use Shopware\Core\System\SalesChannel\ContextTokenResponse;
use Shopware\Core\System\SalesChannel\SalesChannelContext;

final class SafeLogoutRoute extends AbstractLogoutRoute
{
    private AbstractLogoutRoute $inner;
    private SalesChannelContextPersister $persister;

    public function __construct(AbstractLogoutRoute $inner, SalesChannelContextPersister $persister)
    {
        $this->inner = $inner;
        $this->persister = $persister;
    }

    public function getDecorated(): AbstractLogoutRoute { return $this->inner; }

    public function logout(SalesChannelContext $context, RequestDataBag $data): ContextTokenResponse
    {
        // Clear identity before the core rotates/reuses the context; preserves normal cart handling.
        $this->persister->save($context->getToken(), ['customerId' => null], $context->getSalesChannelId());

        return $this->inner->logout($context, $data);
    }
}
