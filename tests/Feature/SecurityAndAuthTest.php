<?php

namespace Tests\Feature;

use App\Models\Station;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityAndAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_protected_routes_require_authentication(): void
    {
        $this->getJson('/api/v1/bookings/my')->assertStatus(401);
        $this->getJson('/api/v1/admin/users')->assertStatus(401);
    }

    public function test_register_cannot_create_admin_or_investor_accounts(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'full_name' => 'Hacker',
            'email' => 'hacker@example.com',
            'password' => 'password123',
            'role' => 'System_Admin',
        ])->assertStatus(422);
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->postJson('/api/v1/auth/login', [
            'email' => 'driver@smartstation.eg',
            'password' => 'wrong-password',
        ])->assertStatus(401);
    }

    public function test_suspended_user_cannot_login_or_use_existing_token(): void
    {
        $driver = User::where('email', 'driver@smartstation.eg')->first();
        $token = $driver->createToken('t')->plainTextToken;
        $driver->update(['account_status' => 'Suspended']);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'driver@smartstation.eg',
            'password' => 'password123',
        ])->assertStatus(403);

        $this->withToken($token)->getJson('/api/v1/bookings/my')->assertStatus(403);
    }

    public function test_demo_login_is_disabled_by_default(): void
    {
        $this->postJson('/api/v1/auth/demo-login', ['email' => 'driver@smartstation.eg'])->assertStatus(404);
    }

    public function test_demo_login_works_only_in_demo_mode_and_only_for_demo_accounts(): void
    {
        config(['smartstation.demo_mode' => true]);

        $this->postJson('/api/v1/auth/demo-login', ['email' => 'driver@smartstation.eg'])
            ->assertStatus(200)
            ->assertJsonPath('data.user.role', 'Driver');

        $this->postJson('/api/v1/auth/demo-login', ['email' => 'someone@gmail.com'])->assertStatus(422);
    }

    public function test_operator_cannot_modify_another_operators_station(): void
    {
        $other = User::create([
            'full_name' => 'Other Operator',
            'email' => 'other.operator@smartstation.eg',
            'password' => 'password123',
            'role' => 'Station_Operator',
        ])->fresh();
        $station = Station::where('name', 'Zagazig University EV Fast Hub')->first();

        $this->actingAs($other)->putJson("/api/v1/stations/{$station->station_id}", ['name' => 'Hijacked'])->assertStatus(403);
        $this->actingAs($other)->postJson("/api/v1/stations/{$station->station_id}/queue-status", ['queue_category' => 'Crowded'])->assertStatus(403);
    }

    public function test_admin_cannot_suspend_own_account(): void
    {
        $admin = User::where('email', 'admin@smartstation.eg')->first();

        $this->actingAs($admin)
            ->patchJson("/api/v1/admin/users/{$admin->user_id}/status", ['account_status' => 'Suspended'])
            ->assertStatus(422);
    }

    public function test_station_list_can_be_paginated(): void
    {
        $this->getJson('/api/v1/stations?per_page=1')
            ->assertStatus(200)
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonCount(1, 'data');
    }

    public function test_search_term_with_sql_wildcards_does_not_break_the_query(): void
    {
        $this->getJson('/api/v1/stations?search='.urlencode("%'; DROP TABLE stations; --"))
            ->assertStatus(200)
            ->assertJsonPath('count', 0);

        $this->assertDatabaseCount('stations', 3);
    }

    public function test_public_station_details_hide_unverified_stations(): void
    {
        $pending = Station::where('verification_status', 'Pending')->first();
        $verified = Station::where('verification_status', 'Verified')->first();

        $this->getJson("/api/v1/stations/{$pending->station_id}")->assertStatus(404);
        $this->getJson("/api/v1/stations/{$verified->station_id}")->assertStatus(200)->assertJsonPath('success', true);
    }

    public function test_public_feedback_list_hides_unverified_stations(): void
    {
        $pending = Station::where('verification_status', 'Pending')->first();

        $this->getJson("/api/v1/stations/{$pending->station_id}/feedbacks")->assertStatus(404);
    }

    public function test_feedback_cannot_be_submitted_for_unverified_stations(): void
    {
        $pending = Station::where('verification_status', 'Pending')->first();
        $driver = User::where('email', 'driver@smartstation.eg')->first();

        $this->actingAs($driver)->postJson('/api/v1/feedbacks', [
            'station_id' => $pending->station_id,
            'category' => 'Complaint',
            'comment_text' => 'Not a verified station',
        ])->assertStatus(422);
    }

    public function test_unverified_stations_never_appear_in_public_search(): void
    {
        $names = collect($this->getJson('/api/v1/stations')->json('data'))->pluck('name');

        $this->assertNotContains('El-Ahrar CNG Express', $names->all());
        $this->assertCount(2, $names);
    }

    public function test_registration_validates_input(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'full_name' => '',
            'email' => 'not-an-email',
            'password' => 'short',
            'role' => 'Driver',
        ])->assertStatus(422)->assertJsonValidationErrors(['full_name', 'email', 'password']);
    }

    public function test_duplicate_email_is_rejected(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'full_name' => 'Copy',
            'email' => 'driver@smartstation.eg',
            'password' => 'password123',
            'role' => 'Driver',
        ])->assertStatus(422)->assertJsonValidationErrors('email');
    }
}
