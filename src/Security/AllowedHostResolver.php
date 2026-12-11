<?php declare(strict_types=1);

namespace STPiGh\Shopware64SecurityGuard\Security;

use Doctrine\DBAL\Connection;

/** Uses operator configuration/database records, never request Host/Forwarded values as trust input. */
final class AllowedHostResolver
{
    private Settings $settings;
    private Connection $connection;
    private string $appUrl;

    public function __construct(Settings $settings, Connection $connection, string $appUrl)
    {
        $this->settings = $settings;
        $this->connection = $connection;
        $this->appUrl = $appUrl;
    }

    public function isAllowed(string $host): bool
    {
        $host = $this->normalize($host);
        if ($host === null) {
            return false;
        }
        $configured = $this->settings->allowedHosts();
        if ($configured !== '') {
            $hosts = preg_split('/[\s,;]+/', $configured, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        } else {
            $hosts = [];
            $this->addUrlHost($hosts, $this->appUrl);
            foreach ($this->connection->fetchAllAssociative('SELECT domain.url FROM sales_channel_domain domain INNER JOIN sales_channel channel ON channel.id = domain.sales_channel_id WHERE channel.active = 1') as $row) {
                $this->addUrlHost($hosts, (string) $row['url']);
            }
        }
        foreach ($hosts as $candidate) {
            if ($this->normalize((string) $candidate) === $host) {
                return true;
            }
        }

        return false;
    }

    private function addUrlHost(array &$hosts, string $url): void
    {
        $scheme = parse_url($url, PHP_URL_SCHEME);
        $host = parse_url($url, PHP_URL_HOST);
        if (is_string($scheme) && in_array(strtolower($scheme), ['http', 'https'], true) && is_string($host)) {
            $hosts[] = $host;
        }
    }

    private function normalize(string $host): ?string
    {
        $host = strtolower(rtrim(trim($host), '.'));
        if (filter_var(trim($host, '[]'), FILTER_VALIDATE_IP)) {
            return trim($host, '[]');
        }
        if (strlen($host) > 253 || !preg_match('/\A[a-z0-9](?:[a-z0-9.-]*[a-z0-9])?\z/D', $host) || strpos($host, '..') !== false) {
            return null;
        }

        return $host;
    }
}
