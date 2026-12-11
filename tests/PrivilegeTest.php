<?php declare(strict_types=1);

use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use STPiGh\Shopware64SecurityGuard\Subscriber\PrivilegeSubscriber;
use Shopware\Core\Framework\Api\Context\AdminApiSource;
use Shopware\Core\Framework\Api\Context\SystemSource;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Command\UpdateCommand;
use Shopware\Core\Framework\DataAbstractionLayer\Write\EntityExistence;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Validation\PreWriteValidationEvent;
use Shopware\Core\Framework\DataAbstractionLayer\Write\WriteContext;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\User\UserDefinition;
use Shopware\Core\System\Integration\IntegrationDefinition;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

final class PrivilegeTest extends TestCase
{
    private const USER = '11111111111111111111111111111111';
    private const OTHER = '22222222222222222222222222222222';

    private function event($source, string $id, array $payload, bool $integration = false): PreWriteValidationEvent
    {
        $definition = $integration ? new IntegrationDefinition() : new UserDefinition();
        $primary = ['id' => Uuid::fromHexToBytes($id)];
        $existence = new EntityExistence($definition->getEntityName(), $primary, true, false, false, []);
        $command = new UpdateCommand($definition, $payload, $primary, $existence, '/0');

        return new PreWriteValidationEvent(WriteContext::createFromContext(new Context($source)), [$command]);
    }

    public function testNonAdminCannotGrantThemselvesAdmin(): void
    {
        $source = new AdminApiSource(self::USER);
        $source->setPermissions(['user:update']);
        $this->expectException(AccessDeniedHttpException::class);
        (new PrivilegeSubscriber())->onValidate($this->event($source, self::USER, ['admin' => true]));
    }

    public function testNonAdminCannotChangeOtherAccounts(): void
    {
        $source = new AdminApiSource(self::USER);
        $source->setPermissions(['user:update']);
        $this->expectException(AccessDeniedHttpException::class);
        (new PrivilegeSubscriber())->onValidate($this->event($source, self::OTHER, ['password' => 'fixture-only']));
    }

    public function testOwnOrdinaryProfileUpdateRemainsPossible(): void
    {
        $source = new AdminApiSource(self::USER);
        (new PrivilegeSubscriber())->onValidate($this->event($source, self::USER, ['first_name' => 'Fixture', 'email' => 'fixture@example.invalid']));
        self::assertTrue(true);
    }

    public function testEvenAdminIntegrationCannotManageAdminAccounts(): void
    {
        $source = new AdminApiSource(null, self::OTHER);
        $source->setIsAdmin(true);
        $this->expectException(AccessDeniedHttpException::class);
        (new PrivilegeSubscriber())->onValidate($this->event($source, self::USER, ['admin' => true]));
    }

    public function testIntegrationPrivilegeCannotBeEscalatedViaSyncCommands(): void
    {
        $source = new AdminApiSource(self::USER);
        $source->setPermissions(['integration:update']);
        $this->expectException(AccessDeniedHttpException::class);
        (new PrivilegeSubscriber())->onValidate($this->event($source, self::OTHER, ['admin' => true], true));
    }

    public function testHumanAdminAndInternalLifecycleKeepTheirAuthority(): void
    {
        $admin = new AdminApiSource(self::USER);
        $admin->setIsAdmin(true);
        $subscriber = new PrivilegeSubscriber();
        foreach ([$admin, new SystemSource()] as $source) {
            $subscriber->onValidate($this->event($source, self::OTHER, ['admin' => true]));
        }
        self::assertTrue(true);
    }
    public function testEvenAdminIntegrationCannotChangeSecurityConfiguration(): void
    {
        $source = new AdminApiSource(null, self::OTHER);
        $source->setIsAdmin(true);
        $definition = new \Shopware\Core\System\SystemConfig\SystemConfigDefinition();
        $primary = ['id' => Uuid::fromHexToBytes(self::USER)];
        $command = new UpdateCommand($definition, ['configuration_key' => 'STPiGhShopware64SecurityGuard.config.approvedWebhookIds', 'configuration_value' => '{"_value":"11111111111111111111111111111111"}'], $primary, new EntityExistence('system_config', $primary, true, false, false, []), '/0');
        $event = new PreWriteValidationEvent(WriteContext::createFromContext(new Context($source)), [$command]);
        $this->expectException(AccessDeniedHttpException::class);
        (new PrivilegeSubscriber())->onValidate($event);
    }

}
