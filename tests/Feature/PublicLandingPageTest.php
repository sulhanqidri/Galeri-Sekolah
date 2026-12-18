<?php

namespace Tests\\Feature;

use Tests\\TestCase;

class PublicLandingPageTest extends TestCase
{
    public function test_public_homepage_renders_the_latest_landing_content(): void
    {
        $response = $this->get(route('home'));

        $response
            ->assertOk()
            ->assertSee('Setiap Momen, Punya Cerita.')
            ->assertSee('Kegiatan Terbaru')
            ->assertSee('Tentang Galeri');
    }
}
