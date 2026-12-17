<?php

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

uses(TestCase::class);

test('the public assistant answers locally even when an old provider key is configured', function () {
    config(['services.hris_assistant.key' => 'synthetic-legacy-key']);
    Http::fake();

    $this->postJson(route('assistant'), ['message' => 'How do I sign in?'])
        ->assertOk()
        ->assertJsonPath('reply', 'Use the sign-in option on the welcome page. If you cannot access your account, contact your HR office.');
    $this->postJson(route('assistant'), ['message' => 'Synthetic question outside the topics'])
        ->assertOk()
        ->assertJsonPath('reply', 'I can help with signing in, leave requests, attendance, payslips, and your profile. For other questions, please contact your HR office.');

    Http::assertNothingSent();
});
