<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $extra = []): array
    {
        return array_merge([
            'name' => 'Visitor', 'email' => 'visitor@example.com', 'type' => 'question',
            'subject' => 'Hello', 'message' => 'How do I calibrate the soil sensor?',
        ], $extra);
    }

    public function test_message_is_saved(): void
    {
        $this->post(route('contact.store'), $this->payload())->assertRedirect(route('contact'));

        $this->assertDatabaseHas('contact_messages', ['email' => 'visitor@example.com', 'status' => 'new']);
    }

    public function test_validation_errors_are_returned(): void
    {
        $this->post(route('contact.store'), $this->payload(['email' => 'not-an-email', 'message' => 'short']))
            ->assertSessionHasErrors(['email', 'message']);
        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_bots_that_fill_the_honeypot_are_rejected(): void
    {
        $this->post(route('contact.store'), $this->payload(['website' => 'http://spam.example']))->assertSessionHasErrors('website');
        $this->assertDatabaseCount('contact_messages', 0);
    }
}
