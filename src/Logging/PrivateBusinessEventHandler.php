<?php declare(strict_types=1);

namespace STPiGh\Shopware64SecurityGuard\Logging;

use Shopware\Core\Framework\Log\Monolog\DoctrineSQLHandler;

/** Adapted from SwagPlatformSecurity 1.0.39, NEXT-24679 (shopware AG, MIT). */
final class PrivateBusinessEventHandler extends DoctrineSQLHandler
{
    protected function write(array $record): void
    {
        if (($record['channel'] ?? null) === 'business_events') { return; }
        parent::write($record);
    }
}
