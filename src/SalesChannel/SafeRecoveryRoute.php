<?php declare(strict_types=1);

namespace STPiGh\Shopware64SecurityGuard\SalesChannel;

use Shopware\Core\Checkout\Customer\Exception\CustomerNotFoundException;
use Shopware\Core\Checkout\Customer\SalesChannel\AbstractSendPasswordRecoveryMailRoute;
use Shopware\Core\Framework\Validation\DataBag\RequestDataBag;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Core\System\SalesChannel\SuccessResponse;

/** Adapted from SwagPlatformSecurity 1.0.39, NEXT-40390 (shopware AG, MIT). */
final class SafeRecoveryRoute extends AbstractSendPasswordRecoveryMailRoute
{
    private AbstractSendPasswordRecoveryMailRoute $inner;

    public function __construct(AbstractSendPasswordRecoveryMailRoute $inner) { $this->inner = $inner; }
    public function getDecorated(): AbstractSendPasswordRecoveryMailRoute { return $this->inner; }

    public function sendRecoveryMail(RequestDataBag $data, SalesChannelContext $context, bool $validateStorefrontUrl = true): SuccessResponse
    {
        try {
            return $this->inner->sendRecoveryMail($data, $context, $validateStorefrontUrl);
        } catch (CustomerNotFoundException $exception) {
            return new SuccessResponse();
        }
    }
}
