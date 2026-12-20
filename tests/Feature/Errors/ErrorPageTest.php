<?php

namespace Tests\Feature\Errors;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ErrorPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_missing_page_renders_the_typographic_404(): void
    {
        $response = $this->get('/this-page-does-not-exist');

        $response->assertNotFound();
        $response->assertSee('error-page__giant', false);
        $response->assertSee('Page not found');
        $response->assertSee('Find your address');
        $response->assertSee('Go to homepage');
        $response->assertSee('action="'.route('projects.index').'"', false);
        $response->assertSee('name="search"', false);
    }
}
