<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicEventsBrowseTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_events_index_returns_ok(): void
    {
        $response = $this->get(route('public.events.index'));

        $response->assertOk();
        $response->assertSee('Find an event', false);
    }
}
