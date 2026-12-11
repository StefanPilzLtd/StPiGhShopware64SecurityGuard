<?php declare(strict_types=1);

namespace STPiGh\Shopware64SecurityGuard\SalesChannel;

use Shopware\Core\Content\Newsletter\SalesChannel\AbstractNewsletterSubscribeRoute;
use Shopware\Core\Framework\Validation\DataBag\RequestDataBag;
use Shopware\Core\System\SalesChannel\NoContentResponse;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Core\System\SystemConfig\SystemConfigService;

/** Adapted from SwagPlatformSecurity 1.0.39, NEXT-22891 (shopware AG, MIT). */
final class SafeNewsletterRoute extends AbstractNewsletterSubscribeRoute
{
    private AbstractNewsletterSubscribeRoute $inner;
    private SystemConfigService $config;

    public function __construct(AbstractNewsletterSubscribeRoute $inner, SystemConfigService $config)
    {
        $this->inner = $inner;
        $this->config = $config;
    }

    public function getDecorated(): AbstractNewsletterSubscribeRoute { return $this->inner; }

    public function subscribe(RequestDataBag $dataBag, SalesChannelContext $context, bool $validateStorefrontUrl = true): NoContentResponse
    {
        if (in_array($dataBag->get('option'), ['direct', 'subscribe'], true)) {
            // Respect the current channel's inherited configuration, not a client-supplied opt-out.
            $dataBag->set('option', $this->config->get('core.newsletter.doubleOptIn', $context->getSalesChannelId()) ? 'subscribe' : 'direct');
        }

        return $this->inner->subscribe($dataBag, $context, $validateStorefrontUrl);
    }
}
