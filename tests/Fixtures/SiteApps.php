<?php

declare(strict_types=1);

namespace Semitexa\Crud\Tests\Fixtures;

use Semitexa\Core\Tool\AppAccessInterface;
use Semitexa\Core\Tool\AppCatalog;
use Semitexa\Core\Tool\AppSiteState;
use Semitexa\Core\Tool\AsApp;
use Semitexa\Crud\Application\Service\Screen\ScreenAppAccess;
use Semitexa\Platform\User\Application\Service\CurrentAppAccess;
use Semitexa\Platform\User\Application\Service\RequestSite;

/** One app, the screen at /crud/gadgets, and what the site says of it: nothing until a test sets $state. */
#[AsApp(name: 'Gadgets', title: 'Gadgets', entry: '/crud/gadgets')]
final class SiteApps implements AppAccessInterface
{
    public ?AppSiteState $state = null;

    private readonly ?AppCatalog $before;

    public function __construct()
    {
        $before = (new \ReflectionProperty(CurrentAppAccess::class, 'catalog'))->getValue();
        $this->before = $before instanceof AppCatalog ? $before : null;
    }

    /** Puts back the catalog the worker had before {@see screenAccess()} replaced it. */
    public function restore(): void
    {
        CurrentAppAccess::useCatalog($this->before);
    }

    public function siteState(string $app, string $tenantId): ?AppSiteState
    {
        return $this->state;
    }

    public function granted(string $app, string $tenantId, string $accountId): bool
    {
        return false;
    }

    /** The question as the container would build it, with these apps for the running code's. */
    public function screenAccess(): ScreenAppAccess
    {
        CurrentAppAccess::useCatalog(new AppCatalog(classes: [self::class]));
        $apps = new CurrentAppAccess();
        (new \ReflectionProperty($apps, 'access'))->setValue($apps, $this);
        (new \ReflectionProperty($apps, 'site'))->setValue($apps, new RequestSite());
        $access = new ScreenAppAccess();
        (new \ReflectionProperty($access, 'apps'))->setValue($access, $apps);

        return $access;
    }
}
