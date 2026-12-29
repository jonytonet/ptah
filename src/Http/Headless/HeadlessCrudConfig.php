<?php

declare(strict_types=1);

namespace Ptah\Http\Headless;

use Ptah\Crud\RunsHeadless;
use Ptah\Exceptions\ConfigValidationException;
use Ptah\Livewire\BaseCrud\CrudConfig;

/** CrudConfig (the BaseCrud's visual config editor), run without Livewire by the crud-config API (1.59.0). The logic is the parent's. */
class HeadlessCrudConfig extends CrudConfig
{
    use RunsHeadless;

    /** The API answers 422 with it. */
    protected function refused(ConfigValidationException $e): void
    {
        throw $e;
    }
}
