<?php declare(strict_types=1);

namespace StPiGh\Shopware64SecurityGuard\Security;

use Shopware\Core\System\SystemConfig\SystemConfigService;

final class Settings
{
    private const DEFAULTS = [
        'blockClientAggregations' => true,
        'blockClientAssociations' => true,
        'lockExtensionChanges' => false,
        'blockRemoteMedia' => true,
        'blockActiveUploads' => true,
        'revokeChangedAdminSessions' => true,
        'logClientIp' => false,
    ];

    private SystemConfigService $config;

    public function __construct(SystemConfigService $config)
    {
        $this->config = $config;
    }

    public function enabled(string $key): bool
    {
        if (!array_key_exists($key, self::DEFAULTS)) {
            throw new \InvalidArgumentException('Unknown security setting');
        }
        $value = $this->value($key);
        if (is_bool($value)) {
            return $value;
        }
        if ($value === 1 || $value === '1') {
            return true;
        }
        if ($value === 0 || $value === '0') {
            return false;
        }

        return self::DEFAULTS[$key];
    }

    public function approvedWebhookIds(): array
    {
        $value = $this->value('approvedWebhookIds');
        if (!is_string($value)) { return []; }
        $ids = preg_split('/[\s,;]+/', strtolower($value), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_unique(array_filter($ids, static function (string $id): bool {
            return (bool) preg_match('/\A[0-9a-f]{32}\z/D', $id);
        })));
    }

    public function allowedHosts(): string
    {
        $hosts = $this->value('allowedHosts');

        return is_string($hosts) ? trim($hosts) : '';
    }

    private function value(string $key)
    {
        $value = $this->config->get('StPiGhShopware64SecurityGuard.config.' . $key);

        if ($value !== null) { return $value; }
        // get() filters out inactive plugins. The legacy identity must be inactive during handover.
        foreach (['STPiGhShopware64SecurityGuard.config.', 'Sw64SecurityGuard.config.'] as $prefix) {
            $legacy = $this->config->getDomain($prefix);
            if (array_key_exists($prefix . $key, $legacy)) { return $legacy[$prefix . $key]; }
        }

        return null;
    }
}
