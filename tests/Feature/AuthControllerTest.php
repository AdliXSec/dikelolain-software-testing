<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('login page is displayed', function () {
    $response = $this->get('/admin/login'); // Assuming route is /admin/login

    $response->assertStatus(200);
});

test('user can login with valid credentials', function () {
    $user = User::factory()->create([
        'email' => 'admin@test.com',
        'password' => Hash::make('password123'),
    ]);

    $response = $this->post('/admin/login', [
        'email' => 'admin@test.com',
        'password' => 'password123',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('admin.dashboard')); // Assuming admin.dashboard is the redirect route
});

test('user cannot login with invalid email', function () {
    $user = User::factory()->create([
        'email' => 'admin@test.com',
        'password' => Hash::make('password123'),
    ]);

    $response = $this->post('/admin/login', [
        'email' => 'wrong@test.com',
        'password' => 'password123',
    ]);

    $this->assertGuest();
    $response->assertSessionHas('error', 'password/email salah!');
});

test('user cannot login with invalid password', function () {
    $user = User::factory()->create([
        'email' => 'admin@test.com',
        'password' => Hash::make('password123'),
    ]);

    $response = $this->post('/admin/login', [
        'email' => 'admin@test.com',
        'password' => 'wrongpassword',
    ]);

    $this->assertGuest();
    $response->assertSessionHas('error', 'password/email salah!');
});

test('authenticated user can logout', function () {
    $user = User::factory()->create();
    
    $this->actingAs($user);
    $this->assertAuthenticated();

    $response = $this->post('/admin/logout'); // Assuming route is /admin/logout

    $this->assertGuest();
    $response->assertRedirect(route('home'));
});
