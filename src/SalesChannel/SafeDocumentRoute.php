<?php declare(strict_types=1);

namespace STPiGh\Shopware64SecurityGuard\SalesChannel;

use Shopware\Core\Checkout\Document\SalesChannel\AbstractDocumentRoute;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use STPiGh\Shopware64SecurityGuard\Security\OrderAccess;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class SafeDocumentRoute extends AbstractDocumentRoute
{
    private AbstractDocumentRoute $inner;
    private OrderAccess $access;
    public function __construct(AbstractDocumentRoute $inner, OrderAccess $access) { $this->inner = $inner; $this->access = $access; }
    public function getDecorated(): AbstractDocumentRoute { return $this->inner; }

    public function download(string $documentId, Request $request, SalesChannelContext $context, string $deepLinkCode = ''): Response
    {
        $this->access->assertDocument($documentId, $deepLinkCode, $request, $context);

        return $this->inner->download($documentId, $request, $context, $deepLinkCode);
    }
}
