<?php declare(strict_types=1);

namespace STPiGh\Shopware64SecurityGuard\Security;

use Doctrine\DBAL\Connection;

/** 6.4 has no trustworthy creator relation for standalone hooks: require explicit operator review. */
final class WebhookTrust
{
    private Connection $connection;
    public function __construct(Connection $connection) { $this->connection = $connection; }

    public function allows(string $url, string $body): bool
    {
        $raw = $this->connection->fetchOne('SELECT configuration_value FROM system_config WHERE configuration_key = ? AND sales_channel_id IS NULL', ['STPiGhShopware64SecurityGuard.config.approvedWebhookIds']);
        if ($raw === false || $raw === null) {
            $raw = $this->connection->fetchOne('SELECT configuration_value FROM system_config WHERE configuration_key = ? AND sales_channel_id IS NULL', ['Sw64SecurityGuard.config.approvedWebhookIds']);
        }
        $configuration = is_string($raw) ? json_decode($raw, true) : null;
        $value = is_array($configuration) ? ($configuration['_value'] ?? null) : null;
        $ids = is_string($value) ? preg_split('/[\s,;]+/', strtolower($value), -1, PREG_SPLIT_NO_EMPTY) : [];
        $ids = array_values(array_filter($ids ?: [], static function (string $id): bool { return (bool) preg_match('/\A[0-9a-f]{32}\z/D', $id); }));
        if (!$ids) { return false; }
        $payload = json_decode($body, true);
        $event = is_array($payload) ? ($payload['data']['event'] ?? null) : null;
        if (!is_string($event) || $event === '') { return false; }
        // Re-read on every delivery, including queue retries; no stale approval/URL cache.
        $rows = $this->connection->fetchAllAssociative('SELECT LOWER(HEX(id)) AS id, event_name, url FROM webhook WHERE active = 1 AND url = ? AND event_name = ?', [$url, $event]);
        foreach ($rows as $row) {
            if (in_array($row['id'], $ids, true) && hash_equals($row['url'], $url) && $row['event_name'] === $event) { return true; }
        }

        return false;
    }
}
