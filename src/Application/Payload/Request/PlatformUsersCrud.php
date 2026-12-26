<?php

declare(strict_types=1);

namespace Semitexa\Crud\Application\Payload\Request;

use Semitexa\Crud\Application\Service\Action\EndSessionsOnStatusChange;
use Semitexa\Crud\Application\Service\Action\SendPasswordResetLink;
use Semitexa\Crud\Domain\Model\CrudAction;
use Semitexa\Orm\Query\ResourceModelQuery;
use Semitexa\PlatformUi\Application\Service\Access\UiPermissions;
use Semitexa\PlatformUi\Domain\Model\Field\Field;
use Semitexa\Platform\User\Application\Db\MySQL\Model\PlatformUserResourceModel;
use Semitexa\Platform\User\Application\Service\UserAdministration;
use Semitexa\Platform\User\Auth\UserPrincipal;

/**
 * The users of semitexa/platform-user as a screen: list, search, filter, and
 * edit a name, a role and whether the account may sign in; a row action mails
 * a password-reset link. A project declares it with its own route, layout and
 * permission:
 *
 *     #[AsCrud(id: 'admin.users', path: '/admin/users', model: PlatformUserResourceModel::class,
 *         label: 'User', permission: 'users', nav: 'Administration', icon: 'users')]
 *     final class UsersCrud extends PlatformUsersCrud {}
 *
 * What it holds is decided by who is signed in, never by the site the request
 * names (one session reaches several sites; HUG and KISS requests name none):
 * an owner holds every user; anyone else their own site's users, owners left
 * out; a visitor who is not a platform-user account, nothing. Nobody raises a
 * user above their own role, edits someone above it, or changes their own role
 * or status. An owner belongs to no site and stays one. Accounts are created
 * with `user:add` and switched off rather than deleted: the screen allows
 * neither.
 */
abstract class PlatformUsersCrud extends CrudDefinition
{
    public function fields(): array
    {
        return [
            Field::email('email')->readOnly()->searchable()->sortable(),
            Field::text('displayName')->label('Name')->set('max', 255)->searchable()->sortable(),
            Field::choice('role', [
                'owner' => ['label' => 'Owner', 'tone' => 'danger'],
                'admin' => ['label' => 'Admin', 'tone' => 'warning'],
                'editor' => ['label' => 'Editor', 'tone' => 'neutral'],
                // A signed-in person of the site who is not its staff.
                'member' => ['label' => 'Member', 'tone' => 'neutral'],
            ])->required()->filterable()->sortable(),
            Field::choice('status', [
                'active' => ['label' => 'Active', 'tone' => 'success'],
                'disabled' => ['label' => 'Disabled', 'tone' => 'neutral'],
            ])->required()->filterable()->sortable()->help('A disabled account cannot sign in. It is signed out everywhere, and its access tokens and connected agents are revoked for good.'),
            Field::text('tenantId')->label('Site')->readOnly()->filterable()->sortable(),
            Field::datetime('lastLoginAt')->label('Last sign-in')->readOnly()->sortable(),
            Field::datetime('createdAt')->label('Created')->readOnly()->sortable()->hideOnList(),
        ];
    }

    public function query(ResourceModelQuery $query): ResourceModelQuery
    {
        return UserAdministration::scope($query, self::visitor());
    }

    /**
     * Editing is offered only to someone who may change users: the form, its
     * save and the reset-link row action (an 'edit' of the screen) all ask
     * this, so an editor holding users.edit sees no form that every save
     * refuses, and mails no reset link to an admin above them.
     */
    public function allows(string $operation): bool
    {
        return $operation === 'edit' && UserAdministration::mayManage(self::visitor());
    }

    public function actions(): array
    {
        return [
            CrudAction::of('send-reset-link', 'Send password reset link', SendPasswordResetLink::class)
                ->onRows()
                ->confirm('Mail this user a link to choose a new password?'),
        ];
    }

    public function check(array $values, ?object $existing): array
    {
        if ($existing === null) {
            return ['email' => 'Create accounts with bin/semitexa user:add: the password is chosen there.'];
        }
        $stored = get_object_vars($existing);
        $read = static fn (string $key): string => is_scalar($stored[$key] ?? null) ? (string) $stored[$key] : '';

        return UserAdministration::refusal(
            self::visitor(),
            ['id' => $read('id'), 'role' => $read('role'), 'status' => $read('status'), 'tenantId' => $read('tenantId')],
            is_string($values['role'] ?? null) ? $values['role'] : null,
            is_string($values['status'] ?? null) ? $values['status'] : null,
        );
    }

    public function afterSave(): string
    {
        return EndSessionsOnStatusChange::class;
    }

    /** The signed-in platform-user account; null for anyone else. */
    private static function visitor(): ?UserPrincipal
    {
        $visitor = UiPermissions::visitor();

        return $visitor instanceof UserPrincipal ? $visitor : null;
    }
}
