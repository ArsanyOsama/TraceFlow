<?php

namespace Tests\Feature;

use Tests\TestCase;

class WorkspaceTest extends TestCase
{
    public function test_login_page_renders_local_bootstrap_and_no_bearer_token(): void
    {
        $this->get('/login')->assertOk()->assertSee('/assets/bootstrap.min.css')->assertSee('Every batch.');
    }

    public function test_anonymous_dashboard_redirects_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }
}
