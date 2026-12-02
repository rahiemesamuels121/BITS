<?php

use Tests\TestCase;

uses(TestCase::class);

test('the What We Do page renders five collapsed expertise cards and links to its existing contact details', function () {
    $response = $this->get(route('what-we-do'));

    $response->assertOk()
        ->assertSeeText('Our Areas of Expertise')
        ->assertSeeText('Research & Market Intelligence')
        ->assertSeeText('Business Strategy & Brand Development')
        ->assertSeeText('Customer Experience & Operational Excellence')
        ->assertSeeText('Technology & Digital Solutions')
        ->assertDontSeeText('Human Resource & Organisational Development')
        ->assertSeeText('Development & Public Engagement')
        ->assertSeeText('Human resource needs and skills mapping.')
        ->assertSeeText('Organisational capacity building.')
        ->assertSeeText('Staff development, training and professional development strategies.')
        ->assertSeeText('Competency assessments and workforce performance improvement.')
        ->assertSeeText('Discuss Your Project');

    $document = new DOMDocument;
    @$document->loadHTML($response->getContent());
    $xpath = new DOMXPath($document);

    expect($xpath->query('//details[@data-expertise-card]')->length)->toBe(5);
    expect($xpath->query('//details[@data-expertise-card and @open]')->length)->toBe(0);
    expect($xpath->query('//details[@data-expertise-card]//li')->length)->toBe(29);
    expect($xpath->query('//a[@href="#contact"]')->length)->toBe(1);
    expect($xpath->query('//address[@id="contact"]')->length)->toBe(1);
});

test('expertise content is escaped when rendered', function () {
    config(['expertise' => [[
        'title' => '<script>unsafeTitle()</script>',
        'description' => '<img src=x onerror=unsafeDescription()>',
        'icon' => 'search',
        'capabilities' => ['<script>unsafeCapability()</script>'],
    ]]]);

    $this->get(route('what-we-do'))->assertOk()
        ->assertSee('<script>unsafeTitle()</script>')
        ->assertSee('<img src=x onerror=unsafeDescription()>')
        ->assertSee('<script>unsafeCapability()</script>')
        ->assertDontSee('<script>unsafeTitle()</script>', false)
        ->assertDontSee('<img src=x onerror=unsafeDescription()>', false)
        ->assertDontSee('<script>unsafeCapability()</script>', false);
});
