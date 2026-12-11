<?php declare(strict_types=1);

use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Event\EntityWrittenEvent;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Command\ChangeSet;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Command\UpdateCommand;
use Shopware\Core\Framework\DataAbstractionLayer\Write\EntityExistence;
use Shopware\Core\Framework\DataAbstractionLayer\EntityWriteResult;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Validation\PreWriteValidationEvent;
use Shopware\Core\Framework\DataAbstractionLayer\Write\WriteContext;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Shopware\Core\System\User\UserDefinition;
use STPiGh\Shopware64SecurityGuard\Security\Settings;
use STPiGh\Shopware64SecurityGuard\Subscriber\SessionRevocationSubscriber;

final class SessionRevocationTest extends TestCase
{
    private const ID = '11111111111111111111111111111111';

    private function subscriber(Connection $db, bool $enabled = true): SessionRevocationSubscriber
    {
        $config = $this->createMock(SystemConfigService::class);
        $config->method('get')->willReturn($enabled);

        return new SessionRevocationSubscriber($db, new Settings($config));
    }

    public function testRequestsActualChangeSetForSecurityUpdates(): void
    {
        $definition = new UserDefinition();
        $pk = ['id' => Uuid::fromHexToBytes(self::ID)];
        $existence = new EntityExistence('user', $pk, true, false, false, []);
        $command = new UpdateCommand($definition, ['email' => 'new@example.invalid'], $pk, $existence, '/0');
        $event = new PreWriteValidationEvent(WriteContext::createFromContext(Context::createDefaultContext()), [$command]);
        $this->subscriber($this->createMock(Connection::class))->onValidate($event);
        self::assertTrue($command->requiresChangeSet());
    }

    /** @dataProvider changes */
    public function testRevocationRequiresAnActualSecurityFieldChange(array $before, array $after, bool $revoke): void
    {
        $db = $this->createMock(Connection::class);
        if ($revoke) {
            $db->expects(self::exactly(2))->method('delete')->withConsecutive(['refresh_token', ['user_id' => Uuid::fromHexToBytes(self::ID)]], ['user_recovery', ['user_id' => Uuid::fromHexToBytes(self::ID)]]);
        } else {
            $db->expects(self::never())->method('delete');
        }
        $result = new EntityWriteResult(self::ID, $after, 'user', 'update', null, new ChangeSet($before, $after, false));
        $event = new EntityWrittenEvent('user', [$result], Context::createDefaultContext());
        $this->subscriber($db)->onUserWritten($event);
    }

    public function changes(): array
    {
        return [
            [['email' => 'same@example.invalid'], ['email' => 'same@example.invalid'], false],
            [['email' => 'old@example.invalid'], ['email' => 'new@example.invalid'], true],
            [['admin' => '0'], ['admin' => false], false],
            [['admin' => '0'], ['admin' => true], true],
            [['active' => '1'], ['active' => false], true],
            [['first_name' => 'Old'], ['first_name' => 'New'], false],
            [['password' => 'old-hash'], ['password' => 'new-hash'], true],
        ];
    }

    public function testDisabledSettingOrMissingChangeSetDoesNotDeleteAnything(): void
    {
        $db = $this->createMock(Connection::class);
        $db->expects(self::never())->method('delete');
        $event = new EntityWrittenEvent('user', [new EntityWriteResult(self::ID, ['email' => 'new@example.invalid'], 'user', 'insert')], Context::createDefaultContext());
        $this->subscriber($db)->onUserWritten($event);
        $this->subscriber($db, false)->onUserWritten($event);
    }
}
