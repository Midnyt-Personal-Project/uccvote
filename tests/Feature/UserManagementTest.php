<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::create([
            'school_id' => 'ADMIN001',
            'firstName' => 'Admin',
            'lastName' => 'User',
            'role' => 'admin',
            'gender' => 'male',
            'evotepassword' => '12345678',
            'password' => Hash::make('password'),
        ]);
    }

    public function test_admin_can_view_users_index(): void
    {
        $admin = $this->createAdmin();
        $response = $this->actingAs($admin)
            ->get(route('users.index'));

        $response->assertStatus(200);
        $response->assertViewIs('admin.users.index');
    }

    public function test_users_index_contains_statistics(): void
    {
        $admin = $this->createAdmin();
        // Create test users
        User::create([
            'school_id' => 'VOTER001',
            'firstName' => 'John',
            'lastName' => 'Doe',
            'role' => 'voter',
            'action' => 'verified',
            'gender' => 'male',
            'evotepassword' => '12345678',
            'password' => Hash::make('password'),
        ]);

        User::create([
            'school_id' => 'VOTER002',
            'firstName' => 'Jane',
            'lastName' => 'Smith',
            'role' => 'voter',
            'action' => 'unverified',
            'gender' => 'female',
            'evotepassword' => '12345678',
            'password' => Hash::make('password'),
        ]);

        User::create([
            'school_id' => 'MOD001',
            'firstName' => 'Mod',
            'lastName' => 'User',
            'role' => 'moderator',
            'gender' => 'male',
            'evotepassword' => '12345678',
            'password' => Hash::make('password'),
        ]);

        $response = $this->actingAs($admin)
            ->get(route('users.index'));

        $response->assertViewHas('stats', function ($stats) {
            return $stats['total_users'] === 4 &&  // 3 test users + 1 admin
                $stats['total_voters'] === 2 &&
                $stats['verified_voters'] === 1 &&
                $stats['unverified_voters'] === 1 &&
                $stats['total_staff'] === 2 &&  // admin + moderator
                $stats['moderators'] === 1;
        });
    }

    public function test_admin_can_create_user_with_8_digit_password(): void
    {
        $admin = $this->createAdmin();
        $response = $this->actingAs($admin)
            ->post(route('users.store'), [
                'school_id' => 'NEWUSER001',
                'firstName' => 'New',
                'lastName' => 'User',
                'email' => 'new@example.com',
                'phone' => '1234567890',
                'role' => 'voter',
                'gender' => 'male',
                'evotepassword' => '12345678',
            ]);

        $response->assertRedirect(route('users.index'));
        $response->assertSessionHas('success');

        $user = User::where('school_id', 'NEWUSER001')->firstOrFail();
        $this->assertEquals('NEWUSER001', $user->school_id);
        $this->assertEquals('New', $user->firstName);
        $this->assertEquals('12345678', $user->evotepassword);
        // Verify password is hashed
        $this->assertTrue(Hash::check('12345678', $user->password));
    }

    public function test_password_validation_requires_8_digits(): void
    {
        $admin = $this->createAdmin();
        $responses = [
            // 6-digit password (too short)
            $this->actingAs($admin)->post(route('users.store'), [
                'school_id' => 'TEST001',
                'firstName' => 'Test',
                'lastName' => 'User',
                'role' => 'voter',
                'gender' => 'male',
                'email' => '',
                'phone' => '',
                'evotepassword' => '123456',
            ]),
            // 10-digit password (too long)
            $this->actingAs($admin)->post(route('users.store'), [
                'school_id' => 'TEST002',
                'firstName' => 'Test',
                'lastName' => 'User',
                'role' => 'voter',
                'gender' => 'male',
                'email' => '',
                'phone' => '',
                'evotepassword' => '1234567890',
            ]),
            // Non-numeric password
            $this->actingAs($admin)->post(route('users.store'), [
                'school_id' => 'TEST003',
                'firstName' => 'Test',
                'lastName' => 'User',
                'role' => 'voter',
                'gender' => 'male',
                'email' => '',
                'phone' => '',
                'evotepassword' => 'password1',
            ]),
        ];

        foreach ($responses as $response) {
            $response->assertSessionHasErrors('evotepassword');
        }

        // Verify no users were created
        $this->assertFalse(User::whereIn('school_id', ['TEST001', 'TEST002', 'TEST003'])->exists());
    }

    public function test_school_id_must_be_unique(): void
    {
        $admin = $this->createAdmin();
        $response = $this->actingAs($admin)
            ->post(route('users.store'), [
                'school_id' => 'ADMIN001',
                'firstName' => 'Duplicate',
                'lastName' => 'User',
                'role' => 'voter',
                'gender' => 'male',
                'email' => '',
                'phone' => '',
                'evotepassword' => '12345678',
            ]);

        $response->assertSessionHasErrors('school_id');
    }

    public function test_email_must_be_unique_if_provided(): void
    {
        $admin = $this->createAdmin();
        User::create([
            'school_id' => 'USER001',
            'firstName' => 'Existing',
            'lastName' => 'User',
            'email' => 'test@example.com',
            'role' => 'voter',
            'gender' => 'male',
            'evotepassword' => '12345678',
            'password' => Hash::make('password'),
        ]);

        $response = $this->actingAs($admin)
            ->post(route('users.store'), [
                'school_id' => 'USER002',
                'firstName' => 'New',
                'lastName' => 'User',
                'email' => 'test@example.com',
                'role' => 'voter',
                'evotepassword' => '12345678',
            ]);

        $response->assertSessionHasErrors('email');
    }

    public function test_verification_officer_role_requires_hall(): void
    {
        $admin = $this->createAdmin();
        $response = $this->actingAs($admin)
            ->post(route('users.store'), [
                'school_id' => 'VERF001',
                'firstName' => 'Officer',
                'lastName' => 'User',
                'role' => 'verification_officer',
                'gender' => 'male',
                'email' => '',
                'phone' => '',
                'evotepassword' => '12345678',
            ]);

        $response->assertSessionHasErrors('hall');
    }

    public function test_users_are_paginated(): void
    {
        $admin = $this->createAdmin();
        // Create 60 users (more than default 50 per page)
        for ($i = 0; $i < 60; $i++) {
            User::create([
                'school_id' => sprintf('USER%03d', $i),
                'firstName' => "User$i",
                'lastName' => 'Test',
                'role' => 'voter',
                'gender' => 'male',
                'evotepassword' => '12345678',
                'password' => Hash::make('password'),
            ]);
        }

        $response = $this->actingAs($admin)
            ->get(route('users.index'));

        $response->assertViewHas('users', function ($users) {
            // Should have pagination data
            return $users->currentPage() === 1 &&
                $users->perPage() === 50 &&
                $users->count() === 50;
        });
    }

    public function test_school_id_is_converted_to_uppercase(): void
    {
        $admin = $this->createAdmin();
        $response = $this->actingAs($admin)
            ->post(route('users.store'), [
                'school_id' => 'lowercase001',
                'firstName' => 'Test',
                'lastName' => 'User',
                'email' => '',
                'phone' => '',
                'role' => 'voter',
                'gender' => 'male',
                'evotepassword' => '12345678',
            ]);

        $response->assertRedirect(route('users.index'));
        $user = User::where('school_id', 'LOWERCASE001')->firstOrFail();
        $this->assertEquals('LOWERCASE001', $user->school_id);
    }

    public function test_default_gender_is_male(): void
    {
        $admin = $this->createAdmin();
        $response = $this->actingAs($admin)
            ->post(route('users.store'), [
                'school_id' => 'GENDER001',
                'firstName' => 'Test',
                'lastName' => 'User',
                'email' => '',
                'phone' => '',
                'role' => 'voter',
                'evotepassword' => '12345678',
            ]);

        $response->assertRedirect(route('users.index'));
        $user = User::where('school_id', 'GENDER001')->firstOrFail();
        $this->assertEquals('male', $user->gender);
    }

    public function test_non_admin_cannot_access_users_management(): void
    {
        $voter = User::create([
            'school_id' => 'VOTER003',
            'firstName' => 'Voter',
            'lastName' => 'User',
            'role' => 'voter',
            'gender' => 'male',
            'evotepassword' => '12345678',
            'password' => Hash::make('password'),
        ]);

        $response = $this->actingAs($voter)
            ->get(route('users.index'));

        $response->assertStatus(403);
    }
}
