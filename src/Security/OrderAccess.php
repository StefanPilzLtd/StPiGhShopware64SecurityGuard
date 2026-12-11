<?php declare(strict_types=1);

namespace STPiGh\Shopware64SecurityGuard\Security;

use Doctrine\DBAL\Connection;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\Framework\RateLimiter\RateLimiter;
use Shopware\Core\Framework\RateLimiter\Exception\RateLimitExceededException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/** Fetches ownership from the live database; never accepts ownership supplied in a request. */
final class OrderAccess
{
    private Connection $connection;
    private ?RateLimiter $limiter;
    public function __construct(Connection $connection, ?RateLimiter $limiter = null) { $this->connection = $connection; $this->limiter = $limiter; }

    public function assertOrder(string $id, Request $request, SalesChannelContext $context): void
    {
        $this->check($this->order($id), $request, $context, $id, null);
    }

    public function assertDocument(string $id, string $code, Request $request, SalesChannelContext $context): void
    {
        if (!Uuid::isValid($id)) { $this->deny(); }
        $document = $this->connection->fetchAssociative('SELECT LOWER(HEX(order_id)) AS order_id, deep_link_code FROM document WHERE id = ? AND order_version_id = ?', [Uuid::fromHexToBytes($id), Uuid::fromHexToBytes(Defaults::LIVE_VERSION)]);
        if (!$document) { $this->deny(); }
        $row = $this->order($document['order_id']);
        // Document link and order link are separate credentials.
        $row['deep_link_code'] = $document['deep_link_code'];
        $this->check($row, $request, $context, $id, $code);
    }

    private function order(string $id): array
    {
        if (!Uuid::isValid($id)) { $this->deny(); }
        $row = $this->connection->fetchAssociative('SELECT LOWER(HEX(o.sales_channel_id)) AS sales_channel_id, LOWER(HEX(oc.customer_id)) AS customer_id, oc.email, c.guest, o.deep_link_code, address.zipcode FROM `order` o INNER JOIN order_customer oc ON oc.order_id = o.id AND oc.order_version_id = o.version_id LEFT JOIN customer c ON c.id = oc.customer_id LEFT JOIN order_address address ON address.id = o.billing_address_id AND address.version_id = o.billing_address_version_id WHERE o.id = ? AND o.version_id = ?', [Uuid::fromHexToBytes($id), Uuid::fromHexToBytes(Defaults::LIVE_VERSION)]);
        if (!$row) { $this->deny(); }

        return $row;
    }

    private function check(array $row, Request $request, SalesChannelContext $context, string $resourceId, ?string $documentCode): void
    {
        if ($row['sales_channel_id'] !== $context->getSalesChannelId()) { $this->deny(); }
        $customer = $context->getCustomer();
        if ($customer !== null && $row['customer_id'] === $customer->getId()) { return; }
        $cacheKey = 'sw64-order-proof-' . hash('sha256', strtolower($resourceId) . ':' . $context->getSalesChannelId() . ':' . ($request->getClientIp() ?? ''));
        if ($this->limiter !== null) {
            try { $this->limiter->ensureAccepted(RateLimiter::GUEST_LOGIN, $cacheKey); }
            catch (RateLimitExceededException $exception) { throw new TooManyRequestsHttpException($exception->getWaitTime(), 'SW64_SECURITY_GUARD_GUEST_AUTH_THROTTLED'); }
        }
        $code = $documentCode ?? $this->parameter($request, 'deepLinkCode');
        $email = $this->parameter($request, 'email');
        $zipcode = $this->parameter($request, 'zipcode');
        if (!(bool) $row['guest'] || !$this->equal($row['deep_link_code'], $code)
            || !$this->equal($row['email'], $email) || !$this->equal($row['zipcode'], $zipcode)) {
            $this->deny();
        }
        if ($this->limiter !== null) { $this->limiter->reset(RateLimiter::GUEST_LOGIN, $cacheKey); }
    }

    private function parameter(Request $request, string $name): ?string
    {
        $value = $request->request->all()[$name] ?? $request->query->all()[$name] ?? null;

        return is_string($value) && strlen($value) <= 512 ? $value : null;
    }

    private function equal($expected, ?string $value): bool
    {
        return is_string($expected) && $expected !== '' && $value !== null && hash_equals($expected, $value);
    }

    private function deny(): void { throw new AccessDeniedHttpException('SW64_SECURITY_GUARD_ORDER_ACCESS_DENIED'); }
}
