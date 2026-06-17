<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    // Siapkan data user valid
    $this->user = User::factory()->create([
        'email' => 'admin_vg_profile@test.com',
        'name' => 'Admin Profile Test',
        'password' => Hash::make('passwordLama123'),
    ]);
});

// Path 1: Validasi Gagal (Masuk ke Node N3 - Lempar Exception)
test('path 1 validation fails due to invalid data', function () {
    // Kita pancing dengan input email yang kosong (menyalahi aturan 'required')
    $response = $this->actingAs($this->user)->patch('/admin/profile', [
        'name' => 'Updated Name',
        'email' => '', 
    ]);

    // Laravel otomatis melempar ValidationException yang me-redirect balik dengan 302
    $response->assertStatus(302);
    $response->assertSessionHasErrors('email');
});

// Path 2: Validasi Sukses, User MENGGANTI Email (Masuk Node N5 "Yes" -> N6 -> N7)
test('path 2 changes email and sets verified_at to null', function () {
    // Kita set akun ini 'sudah diverifikasi' (bukan null)
    $this->user->email_verified_at = now();
    $this->user->save();

    // User mencoba mengganti email
    $response = $this->actingAs($this->user)->patch('/admin/profile', [
        'name' => 'Name Berubah',
        'email' => 'email_baru_sekali@test.com', // Email BERBEDA
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('status', 'Detail profil berhasil diperbarui.');
    
    // Verifikasi Node N6 benar-benar tereksekusi: isDirty('email') = true -> null
    $this->user->refresh();
    $this->assertEquals('email_baru_sekali@test.com', $this->user->email);
    $this->assertNull($this->user->email_verified_at); // Harus menjadi NULL
});

// Path 3: Validasi Sukses, User TIDAK MENGGANTI Email (Masuk Node N5 "No" -> N7)
test('path 3 updates profile without changing email', function () {
    // Kita set akun ini 'sudah diverifikasi'
    $this->user->email_verified_at = now();
    $this->user->save();

    // User hanya mengganti nama, tapi email tetap
    $response = $this->actingAs($this->user)->patch('/admin/profile', [
        'name' => 'Name Baru Tanpa Ganti Email',
        'email' => 'admin_vg_profile@test.com', // Email SAMA
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('status', 'Detail profil berhasil diperbarui.');
    
    // Verifikasi Node N6 DILEWATI: isDirty('email') = false
    $this->user->refresh();
    $this->assertEquals('Name Baru Tanpa Ganti Email', $this->user->name);
    $this->assertNotNull($this->user->email_verified_at); // Status verifikasi TIDAK HILANG (Bukan null)
});

// Path 1: Validasi Input Gagal (Masuk Node N3)
test('path 1 validation fails if new password is too short or unmatched', function () {
    // Memancing dengan password konfirmasi yang TIDAK COCOK
    $response = $this->actingAs($this->user)->put('/admin/admin/profile/password', [
        'current_password' => 'passwordLama123',
        'password' => 'passwordBaru123',
        'password_confirmation' => 'passwordSalah123', // Sengaja dibuat salah
    ]);

    // Memastikan dilempar kembali (HTTP 302) karena gagal validasi struktur awal
    $response->assertStatus(302);
    $response->assertSessionHasErrors('password');
});

// Path 2: Validasi Lolos, Tapi Password Lama Salah (Masuk Node N6)
test('path 2 fails if current password check fails', function () {
    // Memancing dengan current_password yang salah
    $response = $this->actingAs($this->user)->put('/admin/admin/profile/password', [
        'current_password' => 'tebakPassword123', // SALAH (Seharusnya passwordLama123)
        'password' => 'passwordBaru123',
        'password_confirmation' => 'passwordBaru123',
    ]);

    // Memastikan dilempar kembali (HTTP 302) karena Custom ValidationException di Hash::check
    $response->assertStatus(302);
    $response->assertSessionHasErrors('current_password');
});

// Path 3: Sukses Ganti Password (Masuk Node N7)
test('path 3 successfully updates password', function () {
    // Mengirim kombinasi password lama dan password baru yang 100% tepat
    $response = $this->actingAs($this->user)->put('/admin/admin/profile/password', [
        'current_password' => 'passwordLama123',
        'password' => 'passwordBaru123',
        'password_confirmation' => 'passwordBaru123',
    ]);

    // Pastikan diarahkan kembali dengan sukses (HTTP 302 dengan flash session 'status')
    $response->assertStatus(302);
    $response->assertSessionHas('status', 'Password berhasil diubah!');
    
    // Verifikasi Node N7: Password benar-benar terganti di Database
    $this->user->refresh();
    $this->assertTrue(Hash::check('passwordBaru123', $this->user->password));
});
