<?php

use Tests\TestCase;

uses(TestCase::class);

test('the footer displays labelled social icons without placeholder links when profiles are missing', function () {
    config(['company.instagram_url' => null, 'company.youtube_url' => null]);

    $response = $this->get(route('what-we-do'));

    $response->assertOk()
        ->assertSee('role="img" aria-label="Instagram"', false)
        ->assertSee('role="img" aria-label="YouTube"', false)
        ->assertDontSee('BITS on Instagram (opens in a new tab)')
        ->assertDontSee('BITS on YouTube (opens in a new tab)');
});

test('the footer links to configured social profiles in safely opened new tabs', function () {
    config([
        'company.instagram_url' => 'https://www.instagram.com/bits_example',
        'company.youtube_url' => 'https://www.youtube.com/@bits_example',
    ]);

    $response = $this->get(route('what-we-do'));

    $response->assertOk()
        ->assertSee('href="https://www.instagram.com/bits_example" target="_blank" rel="noopener noreferrer"', false)
        ->assertSee('href="https://www.youtube.com/@bits_example" target="_blank" rel="noopener noreferrer"', false)
        ->assertSee('BITS on Instagram (opens in a new tab)')
        ->assertSee('BITS on YouTube (opens in a new tab)');
});
