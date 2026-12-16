<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_the_homepage_redirects_to_events(): void
    {
        $response = $this->get('/');

        $response->assertRedirect(route('events.index'));
    }
}
