<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

// Path 1: Validasi Gagal (Email & Password kosong) ➔ Masuk Node N3 (Lempar Exception & Redirect)
test('path 1 validation fails when required fields are missing', function () {
    // Kita pancing dengan payload kosong
    $response = $this->post('/admin/login', []);
    
    // Perilaku asli fungsi validate() jika gagal adalah 302 Redirect kembali, 
    // dan menyuntikkan pesan error ke dalam session.
    $response->assertStatus(302);
    $response->assertSessionHasErrors(['email', 'password']);
});

// Path 2: Validasi Sukses, Autentikasi Sukses ➔ Masuk Node N5 (Regenerate & Redirect Dashboard)
test('path 2 auth succeeds and redirects to dashboard', function () {
    // Siapkan data user valid
    $user = User::factory()->create([
        'email' => 'admin_test_vg@example.com',
        'password' => Hash::make('rahasia123'),
    ]);

    // Kirim kredensial yang tepat
    $response = $this->post('/admin/login', [
        'email' => 'admin_test_vg@example.com',
        'password' => 'rahasia123',
    ]);

    // Validasi session telah mengautentikasi user tersebut
    $this->assertAuthenticatedAs($user);
    
    // Validasi ter-redirect ke halaman admin.dashboard
    $response->assertRedirect(route('admin.dashboard'));
});

// Path 3: Validasi Sukses, Autentikasi Gagal ➔ Masuk Node N6 (Redirect Halaman Login + Error)
test('path 3 auth fails due to invalid credentials', function () {
    // Siapkan data user
    User::factory()->create([
        'email' => 'admin_test_vg2@example.com',
        'password' => Hash::make('rahasia123'),
    ]);

    // Kirim kredensial dengan password yang SALAH
    $response = $this->post('/admin/login', [
        'email' => 'admin_test_vg2@example.com',
        'password' => 'password_salah',
    ]);

    // Validasi bahwa user masih berstatus Guest (Gagal Login)
    $this->assertGuest();
    
    // Validasi ter-redirect kembali ke admin.login dengan membawa flash session 'error'
    $response->assertRedirect(route('admin.login'));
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
