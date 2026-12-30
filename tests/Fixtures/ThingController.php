<?php

namespace Bchalier\LaravelOpenapiDoc\Tests\Fixtures;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

class ThingController extends Controller
{
    /**
     * Store a thing.
     */
    public function store(StoreThingRequest $request): JsonResponse
    {
        return new JsonResponse();
    }

    /**
     * Store another thing.
     */
    public function storeOther(CollectingStoreThingRequest $request): JsonResponse
    {
        return new JsonResponse();
    }
}
