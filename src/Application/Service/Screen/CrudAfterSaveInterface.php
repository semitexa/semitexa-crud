<?php

declare(strict_types=1);

namespace Semitexa\Crud\Application\Service\Screen;

use Semitexa\Crud\Application\Payload\Request\CrudDefinition;

/**
 * What has to happen with every save of a screen's record, named by the screen's afterSave(): an
 * #[AsService] class, resolved per save from the request scope. It runs for the form and for an
 * action that saves through CrudRecords, in the transaction of the write: what it stores is kept
 * with the record, and when it throws neither is.
 */
interface CrudAfterSaveInterface
{
    /**
     * @param object|null $before the record as it was read; null when it was just created
     * @param object      $after  the record as stored
     */
    public function saved(CrudDefinition $screen, ?object $before, object $after): void;
}
