<?php declare(strict_types=1);

namespace StPiGh\Shopware64SecurityGuard\Subscriber;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\DataAbstractionLayer\Event\EntityWrittenEvent;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Command\UpdateCommand;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Validation\PreWriteValidationEvent;
use Shopware\Core\Framework\Uuid\Uuid;
use StPiGh\Shopware64SecurityGuard\Security\Settings;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/** Revokes refresh/recovery tokens only when persisted security fields actually change. */
final class SessionRevocationSubscriber implements EventSubscriberInterface
{
    private const SECURITY_FIELDS = ['password', 'email', 'active', 'admin'];
    private Connection $connection;
    private Settings $settings;

    public function __construct(Connection $connection, Settings $settings)
    {
        $this->connection = $connection;
        $this->settings = $settings;
    }

    public static function getSubscribedEvents(): array
    {
        return [PreWriteValidationEvent::class => ['onValidate', 900], 'user.written' => 'onUserWritten'];
    }

    public function onValidate(PreWriteValidationEvent $event): void
    {
        if (!$this->settings->enabled('revokeChangedAdminSessions')) {
            return;
        }
        foreach ($event->getCommands() as $command) {
            if ($command instanceof UpdateCommand && $command->getDefinition()->getEntityName() === 'user'
                && array_intersect(array_keys($command->getPayload()), self::SECURITY_FIELDS)) {
                $command->requestChangeSet();
            }
        }
    }

    public function onUserWritten(EntityWrittenEvent $event): void
    {
        if (!$this->settings->enabled('revokeChangedAdminSessions')) {
            return;
        }
        foreach ($event->getWriteResults() as $result) {
            $changes = $result->getChangeSet();
            if ($changes === null) {
                continue;
            }
            $changed = false;
            foreach (self::SECURITY_FIELDS as $field) {
                if ($changes->hasChanged($field) && (!in_array($field, ['active', 'admin'], true)
                    || (bool) $changes->getBefore($field) !== (bool) $changes->getAfter($field))) {
                    $changed = true;
                }
            }
            $id = $result->getPrimaryKey();
            if (!$changed || !is_string($id) || !Uuid::isValid($id)) {
                continue;
            }
            // Existing signed access tokens keep their normal lifetime; this revokes renewal only.
            $this->connection->delete('refresh_token', ['user_id' => Uuid::fromHexToBytes($id)]);
            $this->connection->delete('user_recovery', ['user_id' => Uuid::fromHexToBytes($id)]);
        }
    }
}
