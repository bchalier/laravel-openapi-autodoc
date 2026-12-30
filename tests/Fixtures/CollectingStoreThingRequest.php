<?php

namespace Bchalier\LaravelOpenapiDoc\Tests\Fixtures;

/**
 * The same rules, read once PHP's cycle collector has run, as it does at times of its own choosing while a large
 * application is documented: it frees what the earlier routes left behind.
 */
class CollectingStoreThingRequest extends StoreThingRequest
{
    public function rules(): array
    {
        gc_collect_cycles();

        return parent::rules();
    }
}
