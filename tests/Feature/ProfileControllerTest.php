<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->user = User::factory()->create([
        'password' => Hash::make('oldpassword123'),
        'email' => 'admin@test.com',
        'name' => 'Admin Test'
    ]);
});

// Update Password Tests
test('user can update password with valid current password and matching new passwords', function () {
    $response = $this->actingAs($this->user)->put('/admin/admin/profile/password', [
        'current_password' => 'oldpassword123',
        'password' => 'newpassword123',
        'password_confirmation' => 'newpassword123',
    ]);

    $response->assertSessionHas('status', 'Password berhasil diubah!');
    
    // Verify password was actually changed
    $this->assertTrue(Hash::check('newpassword123', $this->user->fresh()->password));
});

test('user cannot update password with invalid current password', function () {
    $response = $this->actingAs($this->user)->put('/admin/admin/profile/password', [
        'current_password' => 'wrongpassword',
        'password' => 'newpassword123',
        'password_confirmation' => 'newpassword123',
    ]);

    $response->assertSessionHasErrors('current_password');
    $this->assertTrue(Hash::check('oldpassword123', $this->user->fresh()->password)); // Remains unchanged
});

test('user cannot update password if new passwords do not match', function () {
    $response = $this->actingAs($this->user)->put('/admin/admin/profile/password', [
        'current_password' => 'oldpassword123',
        'password' => 'newpassword123',
        'password_confirmation' => 'differentpassword',
    ]);

    $response->assertSessionHasErrors('password');
});

test('user cannot update password if new password is less than 8 characters', function () {
    $response = $this->actingAs($this->user)->put('/admin/admin/profile/password', [
        'current_password' => 'oldpassword123',
        'password' => 'short',
        'password_confirmation' => 'short',
    ]);

    $response->assertSessionHasErrors('password');
});

// Update Profile Tests
test('user can update profile details with valid data', function () {
    $response = $this->actingAs($this->user)->patch('/admin/profile', [
        'name' => 'Updated Name',
        'email' => 'updated@test.com',
    ]);

    $response->assertSessionHas('status', 'Detail profil berhasil diperbarui.');
    
    $this->user->refresh();
    $this->assertEquals('Updated Name', $this->user->name);
    $this->assertEquals('updated@test.com', $this->user->email);
    // email_verified_at should be null if email changes
    $this->assertNull($this->user->email_verified_at);
});

test('user cannot update profile with existing email from another user', function () {
    // Create another user
    User::factory()->create(['email' => 'existing@test.com']);

    $response = $this->actingAs($this->user)->patch('/admin/profile', [
        'name' => 'Updated Name',
        'email' => 'existing@test.com',
    ]);

    $response->assertSessionHasErrors('email');
});

test('user can update profile without changing email', function () {
    $response = $this->actingAs($this->user)->patch('/admin/profile', [
        'name' => 'Updated Name',
        'email' => 'admin@test.com', // same email
    ]);

    $response->assertSessionHas('status', 'Detail profil berhasil diperbarui.');
    $this->assertEquals('Updated Name', $this->user->fresh()->name);
});
