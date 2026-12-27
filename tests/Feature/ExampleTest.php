<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_root_redirects_to_admin_dashboard_and_login_loads(): void
    {
        $this->get('/')->assertRedirect('/kantor/dashboard');
        $this->get('/login')->assertStatus(200);
    }
}
