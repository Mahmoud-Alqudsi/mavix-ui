<?php

namespace MavixUi\Tests;

use Illuminate\Foundation\Testing\Concerns\InteractsWithViews;
use MavixUi\MavixUiServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    use InteractsWithViews;

    protected function defineEnvironment($app): void
    {
        // Existing component tests expect Arabic default strings.
        $app['config']->set('app.locale', 'ar');
        $app['config']->set('app.fallback_locale', 'en');
    }

    protected function getPackageProviders($app): array
    {
        return [MavixUiServiceProvider::class];
    }
}
