<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\FeatureTestCase;
use Tests\Integration\IntegrationTestCase;
use Tests\Unit\UnitTestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

uses(FeatureTestCase::class, RefreshDatabase::class)
    ->in('Feature', '../resources/views');
uses(IntegrationTestCase::class, RefreshDatabase::class)->in('Integration');
uses(UnitTestCase::class)->in('Unit');

/*
|--------------------------------------------------------------------------
| Browser Tests
|--------------------------------------------------------------------------
|
| Keeps the Playwright server running. See tests/Support/playwright-keep-stdin.cjs for why.
|
*/

// Symfony Process drops a variable that only putenv() knows about, so it has to be in $_ENV too.
$_ENV['NODE_OPTIONS'] = trim(getenv('NODE_OPTIONS').' --require "'.__DIR__.'/Support/playwright-keep-stdin.cjs"');
putenv('NODE_OPTIONS='.$_ENV['NODE_OPTIONS']);

/*
|--------------------------------------------------------------------------
| Test Impact Analysis
|--------------------------------------------------------------------------
|
| Locally, only the tests affected by your changes are re-run and the rest are replayed from
| cache. Recording the dependency graph needs Xdebug, so run the suite with `composer test`
| or `herd coverage vendor/bin/pest` (`php artisan test` runs Pest in a child process that
| does not inherit Herd's Xdebug). Runs with --ci (as CI does) always execute the full suite.
|
*/

pest()->tia()->locally();

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

if (! function_exists('getProperty')) {
    function getProperty($object, $propertyName)
    {
        $reflection = new ReflectionClass($object);
        $property = $reflection->getProperty($propertyName);
        $property->setAccessible(true);

        return $property->getValue($object);
    }
}

function something()
{
    // ..
}
