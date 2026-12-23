<?php

declare(strict_types=1);

namespace Semitexa\Crud\Application\Service\Action;

use Semitexa\Core\Attribute\AsService;
use Semitexa\Core\Attribute\InjectAsReadonly;
use Semitexa\Crud\Application\Payload\Request\CrudDefinition;
use Semitexa\Crud\Application\Service\Screen\CrudAfterSaveInterface;
use Semitexa\Platform\User\Application\Db\MySQL\Model\PlatformUserResourceModel;
use Semitexa\Platform\User\Application\Service\ActingAsUser;
use Semitexa\Platform\User\Application\Service\SignInRegistry;

/**
 * PlatformUsersCrud's: a user switched off is out for good, not until they are switched on again,
 * and so is an owner acting as them. Switching on ends them too: a user switched off some other
 * way may have left sessions open, which nothing but the status was refusing.
 */
#[AsService]
final class EndSessionsOnStatusChange implements CrudAfterSaveInterface
{
    #[InjectAsReadonly]
    protected SignInRegistry $signIns;

    #[InjectAsReadonly]
    protected ActingAsUser $acting;

    public function saved(CrudDefinition $screen, ?object $before, object $after): void
    {
        if (!$before instanceof PlatformUserResourceModel || !$after instanceof PlatformUserResourceModel || $before->status === $after->status) {
            return;
        }
        $now = new \DateTimeImmutable();
        $this->signIns->endAll($after->id, SignInRegistry::ENDED_DISABLED, $now);
        $this->acting->endAllAs($after->id, ActingAsUser::ENDED_DISABLED, $now);
    }
}
