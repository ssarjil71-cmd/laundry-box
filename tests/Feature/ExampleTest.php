<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_fresh_install_redirects_to_database_setup()
    {
        $this->get('/')
            ->assertRedirect(route('install'));

        $this->get(route('install'))
            ->assertOk();

        $this->get(route('dbsettings'))
            ->assertOk()
            ->assertSee('type="password"', false);
    }
}
