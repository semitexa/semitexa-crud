<?php

declare(strict_types=1);

namespace Semitexa\Crud\Application\Service\Twig;

use Semitexa\Core\Attribute\AsService;
use Semitexa\Core\Attribute\InjectAsReadonly;
use Semitexa\Core\Attribute\WorkerState;
use Semitexa\Crud\Application\Payload\Request\CrudDefinition;
use Semitexa\Crud\Application\Payload\Request\SettingsDefinition;
use Semitexa\Crud\Application\Service\Screen\CrudScreens;
use Semitexa\Crud\Application\Service\Screen\ScreenAppAccess;
use Semitexa\Crud\Application\Service\Settings\SettingsPages;
use Semitexa\Ssr\Application\Service\Extension\TwigExtensionRegistry;
use Semitexa\Ssr\Attribute\AsTwigExtension;

#[AsService]
#[AsTwigExtension]
final class CrudTwigExtension
{
    #[InjectAsReadonly]
    protected ScreenAppAccess $apps;

    #[WorkerState('The rule nav() asks, set when the worker registers crud_nav(); it reads the request at call time and holds nothing of one.')]
    private static ?ScreenAppAccess $rule = null;

    public function registerFunctions(): void
    {
        /**
         * crud_nav(appNav = [])
         *
         * The app shell's navigation with every CRUD screen and settings page
         * that names a `nav` group added to it — into the group of that label, or a new group
         * after the others. Each item carries the screen's read permission;
         * the app shell lists it only for a visitor who holds it. A screen of
         * an app the site refuses the visitor is not listed at all:
         *
         *     {% set appNav = crud_nav([{label: 'Lab', items: […]}]) %}
         */
        self::$rule = $this->apps ?? self::$rule; // built by hand, without a container, it still has the function
        TwigExtensionRegistry::registerFunction('crud_nav', self::nav(...));
    }

    /**
     * A template Twig compiled calls this method itself, one compiled by an earlier release too, so
     * the rule is asked here and not in a wrapper crud_nav() would be registered with. Without a
     * rule (no container built this extension) no screen is offered: whether its app is open is
     * not known.
     *
     * @param list<array{label: string, items: list<array<string, mixed>>}> $nav
     * @param ?ScreenAppAccess $apps whom to ask instead of the worker's rule (tests)
     * @return list<array{label: string, items: list<array<string, mixed>>}>
     */
    public static function nav(array $nav = [], ?ScreenAppAccess $apps = null): array
    {
        $apps ??= self::$rule;
        $offered = static fn (CrudDefinition|SettingsDefinition|null $screen): bool => $screen !== null && $apps?->refuses($screen) === false;
        foreach (CrudScreens::all() as $id => $crud) {
            if ($crud->nav !== null && $offered(CrudScreens::get($id))) {
                $nav = self::with($nav, $crud->nav, ['label' => $crud->plural(), 'href' => (string) $crud->path, 'icon' => $crud->icon, 'match' => 'prefix', 'permission' => $crud->permissionFor('read')]);
            }
        }
        foreach (SettingsPages::all() as $page) {
            if ($page->nav !== null && $offered(SettingsPages::get($page->id))) {
                $nav = self::with($nav, $page->nav, ['label' => $page->title . ' settings', 'href' => (string) $page->path, 'icon' => $page->icon, 'match' => 'exact', 'permission' => $page->permission]);
            }
        }

        return $nav;
    }

    /**
     * @param list<array{label: string, items: list<array<string, mixed>>}> $nav
     * @param array<string, mixed> $item
     * @return list<array{label: string, items: list<array<string, mixed>>}>
     */
    private static function with(array $nav, string $label, array $item): array
    {
        foreach ($nav as $at => $group) {
            if ($group['label'] === $label) {
                $group['items'][] = $item;

                return array_values(array_replace($nav, [$at => $group]));
            }
        }

        return [...$nav, ['label' => $label, 'items' => [$item]]];
    }
}
