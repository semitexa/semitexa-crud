<?php

declare(strict_types=1);

namespace Semitexa\Crud\Application\Service\Action;

use Semitexa\Core\Attribute\AsService;
use Semitexa\Core\Attribute\InjectAsReadonly;
use Semitexa\Core\Log\StaticLoggerBridge;
use Semitexa\Crud\Application\Payload\Request\CrudDefinition;
use Semitexa\Crud\Application\Service\Screen\CrudAfterSaveInterface;
use Semitexa\Orm\OrmManager;
use Semitexa\Platform\User\Application\Db\MySQL\Model\PlatformUserResourceModel;
use Semitexa\Platform\User\Application\Service\DisabledAccount;
use Semitexa\Platform\User\Domain\Contract\PlatformUserRepositoryInterface;
use Semitexa\Platform\User\Domain\Enum\UserStatus;
use Semitexa\Platform\User\Domain\Model\PlatformUser;

/**
 * PlatformUsersCrud's: a user switched off is out for good, not until they are switched on again,
 * and so are an owner acting as them, their access tokens and their agents ({@see DisabledAccount}).
 * Switching on ends them too: a user switched off some other way may have left something open,
 * which nothing but the status was refusing.
 *
 * What cannot be ended never keeps a user from being switched off: the status refuses it, and is
 * stored before anything is ended. It does keep them from being switched on, by the exception that
 * takes the whole save back.
 *
 * The site's own sessions are in no table, and end with the account's credential version, which
 * PlatformUser::withStatus() raises.
 */
#[AsService]
final class EndSessionsOnStatusChange implements CrudAfterSaveInterface
{
    #[InjectAsReadonly]
    protected DisabledAccount $disabled;

    #[InjectAsReadonly]
    protected PlatformUserRepositoryInterface $users;

    #[InjectAsReadonly]
    protected OrmManager $orm;

    public function saved(CrudDefinition $screen, ?object $before, object $after): void
    {
        if (!$before instanceof PlatformUserResourceModel || !$after instanceof PlatformUserResourceModel || $before->status === $after->status) {
            return;
        }
        $user = $this->users->findById($after->id);
        if ($user === null) {
            return;
        }
        // A status nobody knows was read as Disabled, and is put right from the screen as well.
        $status = static fn (PlatformUserResourceModel $row): UserStatus => UserStatus::tryFrom($row->status) ?? UserStatus::Disabled;
        if ($status($after)->canAuthenticate()) {
            $this->disabled->beforeLettingIn($user, new \DateTimeImmutable());
        } else {
            // A deadlock in the transaction of the save would take the status back with it.
            $this->orm->getTransactionManager()->afterCommit(fn () => $this->endAllOf($user));
        }
        // The screen writes the column, not through the model: the change is made there once more.
        $this->users->update($user->withStatus($status($before))->withStatus($status($after)));
    }

    private function endAllOf(PlatformUser $user): void
    {
        try {
            $this->disabled->switchedOff($user, new \DateTimeImmutable());
        } catch (\Throwable $e) {
            StaticLoggerBridge::error('crud', 'Not all that a switched-off account had could be ended', ['user' => $user->getId(), 'error' => $e::class . ': ' . $e->getMessage()]);
        }
    }
}
