<?php declare(strict_types=1);

namespace StPiGh\Shopware64SecurityGuard\Subscriber;

use Shopware\Core\Framework\Api\Context\AdminApiSource;
use Shopware\Core\Framework\Api\Context\SystemSource;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Command\UpdateCommand;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Validation\PreWriteValidationEvent;
use Shopware\Core\Framework\Uuid\Uuid;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

final class PrivilegeSubscriber implements EventSubscriberInterface
{
    private const PROTECTED = ['system_config', 'user', 'user_access_key', 'integration', 'integration_role', 'acl_role', 'acl_user_role', 'plugin', 'app', 'app_template', 'script', 'app_script_condition', 'app_cms_block', 'webhook'];
    private const OWN_PROFILE = ['id', 'first_name', 'last_name', 'username', 'locale_id', 'email', 'avatar_id', 'password', 'last_updated_password_at', 'updated_at'];
    public static function getSubscribedEvents(): array
    {
        return [PreWriteValidationEvent::class => ['onValidate', 1000]];
    }

    public function onValidate(PreWriteValidationEvent $event): void
    {
        $source = $event->getContext()->getSource();
        // Internal lifecycle/CLI work keeps its system context; external API sources are not exempt.
        if ($source instanceof SystemSource) {
            return;
        }
        if ($source instanceof AdminApiSource && $source->isAdmin() && $source->getUserId() !== null && $source->getIntegrationId() === null) {
            return;
        }
        foreach ($event->getCommands() as $command) {
            if (!in_array($command->getDefinition()->getEntityName(), self::PROTECTED, true)) {
                continue;
            }
            if ($source instanceof AdminApiSource && $source->getUserId() !== null
                && $source->getIntegrationId() === null && $command instanceof UpdateCommand
                && $command->getDefinition()->getEntityName() === 'user') {
                $id = $command->getPrimaryKey()['id'] ?? null;
                $ownId = Uuid::fromHexToBytes($source->getUserId());
                $payload = $command->getPayload();
                if ($id === $ownId && !array_diff(array_keys($payload), self::OWN_PROFILE)
                    && (!isset($payload['id']) || $payload['id'] === $ownId)) {
                    continue;
                }
            }
            throw new AccessDeniedHttpException('SW64_SECURITY_GUARD_PRIVILEGED_WRITE_REQUIRES_HUMAN_ADMIN');
        }
    }

}
