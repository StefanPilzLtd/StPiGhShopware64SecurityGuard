<?php declare(strict_types=1);

namespace Sw64SecurityGuard\Security;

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
        $value = $this->config->get('Sw64SecurityGuard.config.' . $key);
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

    public function allowedHosts(): string
    {
        $hosts = $this->config->get('Sw64SecurityGuard.config.allowedHosts');

        return is_string($hosts) ? trim($hosts) : '';
    }
}
