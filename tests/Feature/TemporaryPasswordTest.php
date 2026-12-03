<?php

use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use App\Services\TemporaryPasswordService;
use Illuminate\Contracts\Validation\UncompromisedVerifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function onboardingAccount(string $role = 'Employee'): User
{
    $employee = Employee::factory()->create();
    $user = User::factory()->for($employee)->create([
        'email' => null,
        'role_id' => Role::query()->firstOrCreate(['name' => $role, 'guard_name' => 'web'])->id,
    ]);
    $employee->forceFill(['user_id' => $user->id])->save();

    return $user;
}

test('a temporary password is random, hashed, and absent from audit logs', function () {
    $this->freezeSecond();
    $user = onboardingAccount();
    $password = app(TemporaryPasswordService::class)->assign($user);
    expect($password)->toMatch('/^[A-HJ-KM-NP-Za-hj-km-np-z2-9]{10}$/')
        ->and($user->password)->not->toBe($password)
        ->and(Hash::check($password, $user->password))->toBeTrue()
        ->and($user->must_change_password)->toBeTrue()
        ->and($user->temp_password_expires_at->toIso8601String())->toBe(now()->addDays(7)->toIso8601String());

    $this->post(route('login.store'), ['email' => $user->employee->employee_number, 'password' => $password])
        ->assertRedirect();
    $this->assertDatabaseHas('audit_logs', ['model_id' => $user->id, 'action' => 'auth.login_success']);
    expect(AuditLog::query()->get()->toJson())->not->toContain($password);
    expect(session()->all())->not->toContain($password);
});

test('the correct temporary password is rejected after expiry', function () {
    $user = onboardingAccount();
    $password = app(TemporaryPasswordService::class)->assign($user);
    $this->travel(8)->days();
    $this->post(route('login.store'), ['email' => $user->employee->employee_number, 'password' => $password])
        ->assertSessionHasErrors(['email' => 'Your temporary password has expired. Please contact HR.']);
    $this->assertGuest();

    app()->setLocale('fil');
    $this->post(route('login.store'), ['email' => $user->employee->employee_number, 'password' => $password])
        ->assertSessionHasErrors(['email' => 'Nag-expire na ang pansamantala mong password. Mangyaring makipag-ugnayan sa HR.']);
});

test('five failures lock across both identifiers until HR issues a reset', function () {
    config(['session.driver' => 'database']);
    $user = onboardingAccount();
    $user->forceFill(['email' => 'employee@example.test'])->save();
    $employee = $user->employee;
    for ($attempt = 1; $attempt <= 5; $attempt++) {
        $identifier = $attempt % 2 === 0 ? $employee->employee_number : $user->email;
        $this->post(route('login.store'), ['email' => $identifier, 'password' => 'wrong'])->assertSessionHasErrors('email');
    }
    expect($user->refresh()->failed_login_attempts)->toBe(5)->and($user->locked_at)->not->toBeNull();
    $this->assertDatabaseHas('audit_logs', ['model_id' => $user->id, 'action' => 'employee.login_locked']);
    $this->travel(1)->day();
    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors(['email' => 'Account locked. Please contact HR.']);
    $this->assertGuest();

    $officer = onboardingAccount('HR Office');
    $url = route('hris.employees.password.reset', $employee);
    $this->actingAs($officer)->post($url, ['password' => 'password'])->assertSessionHasErrors('reason');
    $response = $this->post($url, ['password' => 'password', 'reason' => 'Identity verified'], ['X-Inertia' => 'true'])
        ->assertOk()->assertHeader('Cache-Control', 'no-store, private');
    $temporary = $response->json('flash.temporaryPasswordSlips.0.temporary_password');
    expect($user->refresh()->locked_at)->toBeNull()->and($user->failed_login_attempts)->toBe(0);
    $this->assertDatabaseHas('audit_logs', ['user_id' => $officer->id, 'model_id' => $user->id, 'action' => 'employee.password_reset']);
    expect(AuditLog::query()->get()->toJson())->not->toContain($temporary);

    $this->post(route('logout'));
    $this->post(route('login.store'), ['email' => $employee->employee_number, 'password' => $temporary])->assertRedirect();
    $this->assertAuthenticatedAs($user);
});

test('a temporary login can change its password or log out, then must complete the profile', function () {
    $this->withoutVite();
    config(['session.driver' => 'database']);
    $this->mock(UncompromisedVerifier::class)->shouldReceive('verify')->andReturn(true);
    $user = onboardingAccount();
    $temporary = app(TemporaryPasswordService::class)->assign($user);
    $login = ['email' => $user->employee->employee_number, 'password' => $temporary];
    $this->post(route('login.store'), $login)->assertRedirect();
    $changePage = route('temporary-password.edit');
    foreach (['dashboard', 'hris.my-profile', 'security.edit', 'two-factor.qr-code'] as $route) {
        $this->get(route($route))->assertRedirect($changePage);
    }
    $this->get($changePage)->assertOk();
    $this->post(route('logout'))->assertRedirect();
    $this->assertGuest();
    $this->post(route('login.store'), $login)->assertRedirect();

    DB::table('sessions')->insert([
        'id' => 'other-device', 'user_id' => $user->id, 'payload' => 'fixture', 'last_activity' => now()->timestamp,
    ]);
    $newPassword = 'Strong personal passphrase';
    $this->post(route('temporary-password.update'), [
        'current_password' => $temporary, 'password' => $newPassword, 'password_confirmation' => $newPassword,
    ])->assertRedirect(route('hris.my-profile'));
    expect($user->refresh()->must_change_password)->toBeFalse()
        ->and($user->temp_password_expires_at)->toBeNull()
        ->and($user->password_changed_at)->not->toBeNull()
        ->and($user->is_active)->toBeTrue();
    $this->assertDatabaseMissing('sessions', ['id' => 'other-device']);
    $this->assertDatabaseHas('audit_logs', ['model_id' => $user->id, 'action' => 'auth.password_changed']);
    $this->get(route('dashboard'))->assertRedirect(route('hris.my-profile'));
    $this->get(route('hris.my-profile'))->assertOk();
    $user->employee->forceFill(['profile_review_status' => 'submitted'])->save();
    auth()->user()->unsetRelation('employee');
    $this->get(route('hris.my-profile'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('reviewStatusMessage', 'Waiting for HR head review')->where('draft', null));
    $user->employee->forceFill(['profile_review_status' => 'approved'])->save();
    auth()->user()->unsetRelation('employee');
    $this->get(route('dashboard'))->assertOk();
    $this->post(route('logout'));
    $this->post(route('login.store'), $login)->assertSessionHasErrors('email');
    $this->assertGuest();
    $this->post(route('login.store'), array_replace($login, ['password' => $newPassword]))->assertRedirect();
    $this->assertAuthenticatedAs($user);
    expect($user->refresh()->failed_login_attempts)->toBe(0);
});

test('activation endpoints and stored codes are gone', function () {
    $this->get('/activate')->assertNotFound();
    $this->post('/activate')->assertNotFound();
    $this->post('/hris/employees/1/activation-code')->assertNotFound();
    $this->post('/hris/employees/activation-slips/print')->assertNotFound();
    expect(Schema::hasTable('employee_activation_codes'))->toBeFalse();
});

test('TOTP enrollment is optional and enrolled employees must complete the login challenge', function () {
    $user = onboardingAccount();
    $credentials = ['email' => $user->employee->employee_number, 'password' => 'password'];
    $this->post(route('login.store'), $credentials)->assertRedirect(route('dashboard', absolute: false));
    $this->assertAuthenticatedAs($user);
    $this->post(route('logout'));

    $user->forceFill([
        'two_factor_secret' => encrypt('test-secret'),
        'two_factor_recovery_codes' => encrypt(json_encode(['unused-recovery-code'], JSON_THROW_ON_ERROR)),
        'two_factor_confirmed_at' => now(),
    ])->save();
    $this->post(route('login.store'), $credentials)->assertRedirect(route('two-factor.login'));
    $this->assertGuest();
    $this->post(route('two-factor.login.store'), ['recovery_code' => 'unused-recovery-code'])->assertRedirect();
    $this->assertAuthenticatedAs($user);

    $this->withSession(['auth.password_confirmed_at' => now()->timestamp]);
    $this->delete(route('two-factor.disable'))->assertSessionHasErrors('current_password');
    $this->delete(route('two-factor.disable'), ['current_password' => 'password'])->assertRedirect();
    expect($user->refresh()->hasEnabledTwoFactorAuthentication())->toBeFalse();
});
