<?php

declare(strict_types=1);

namespace Semitexa\Crud\Application\Service\Screen;

use Semitexa\Core\Attribute\AsService;
use Semitexa\Core\Attribute\InjectAsReadonly;
use Semitexa\Core\Discovery\DiscoveredRoute;
use Semitexa\Core\Tool\AppAccessDecision;
use Semitexa\Crud\Application\Payload\Request\CrudDefinition;
use Semitexa\Crud\Application\Payload\Request\SettingsDefinition;
use Semitexa\Platform\User\Application\Service\CurrentAppAccess;
use Semitexa\PlatformUi\Application\Service\Access\UiPermissions;

/**
 * Whether the site refuses the visitor the app a screen is part of. The gate of semitexa/platform-user asks
 * that for the screen's own route. A form, a grid action and the command palette come by platform-ui's route,
 * which is part of no app: a dialog opened before the site turned the app off could still save.
 */
#[AsService]
final class ScreenAppAccess
{
    #[InjectAsReadonly]
    protected CurrentAppAccess $apps;

    /** The gate's answer for the screen's own page. */
    public function refuses(CrudDefinition|SettingsDefinition $screen): bool
    {
        $route = DiscoveredRoute::fromArray([
            'class' => $screen::class,
            'path' => $screen instanceof CrudDefinition ? $screen->crud()->path : $screen->page()->path,
        ]);

        return $this->apps->ofRoute($route, UiPermissions::visitor())['decision'] === AppAccessDecision::Refused;
    }
}
