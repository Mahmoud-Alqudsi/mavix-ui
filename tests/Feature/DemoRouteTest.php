<?php

namespace MavixUi\Tests\Feature;

use MavixUi\Tests\TestCase;

class DemoRouteTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('mavix-ui.demo.enabled', true);
    }

    public function test_the_demo_page_is_served_when_enabled(): void
    {
        $this->withoutVite()
            ->get('/components-demo')
            ->assertOk()
            ->assertSee('مكتبة مكونات Blade');
    }
}
