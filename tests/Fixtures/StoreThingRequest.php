<?php

namespace Bchalier\LaravelOpenapiDoc\Tests\Fixtures;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Rules whose examples Faker makes up, each in an extractor of its own.
 */
class StoreThingRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'email' => ['required', 'email'],
            'address' => ['ip'],
            'v4' => ['ipv4'],
            'v6' => ['ipv6'],
            'id' => ['uuid'],
            'site' => ['url'],
            'zone' => ['timezone'],
            'payload' => ['json'],
        ];
    }
}
