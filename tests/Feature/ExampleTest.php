<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_login_form_is_rendered_inside_the_login_panel(): void
    {
        $response = $this->get(route('login'));
        $document = new \DOMDocument();
        $previousLibxmlErrorSetting = libxml_use_internal_errors(true);
        $document->loadHTML($response->getContent());
        libxml_clear_errors();
        libxml_use_internal_errors($previousLibxmlErrorSetting);
        $xpath = new \DOMXPath($document);
        $panel = $xpath->query('//main/div/div[contains(@class, "max-w-5xl")]')->item(0);

        $response->assertOk()->assertViewIs('auth.login');
        $this->assertNotNull($panel);
        $this->assertSame(1, $xpath->query('.//aside', $panel)->length);
        $form = $xpath->query('.//form', $panel)->item(0);
        $this->assertNotNull($form);
        $this->assertSame(route('login.attempt'), $form->getAttribute('action'));
    }
}
