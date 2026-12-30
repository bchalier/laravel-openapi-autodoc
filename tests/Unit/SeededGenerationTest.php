<?php

namespace Bchalier\LaravelOpenapiDoc\Tests\Unit;

use Bchalier\LaravelOpenapiDoc\App\Providers\LoadingServiceProvider;
use Bchalier\LaravelOpenapiDoc\App\Services\DocGenerator;
use Bchalier\LaravelOpenapiDoc\Tests\Fixtures\ThingController;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\Test;

class SeededGenerationTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [LoadingServiceProvider::class];
    }

    protected function defineRoutes($router): void
    {
        $router->post('things', [ThingController::class, 'store']);
        $router->post('other-things', [ThingController::class, 'storeOther']);
    }

    #[Test]
    public function theSameSeedGivesTheSameDocumentEveryTime(): void
    {
        mt_srand(1234);
        $first = $this->generate();
        mt_srand(1234);
        $second = $this->generate();

        $this->assertSame($first, $second);
    }

    #[Test]
    public function withoutASeedTheExamplesStillChangeFromOneDocumentToTheNext(): void
    {
        $this->assertNotSame($this->generate(), $this->generate());
    }

    private function generate(): string
    {
        return app(DocGenerator::class)->generate()->toJson();
    }
}
