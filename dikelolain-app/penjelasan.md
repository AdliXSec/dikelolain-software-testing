# Penjelasan Hasil Pengujian (Testing Report) - Dikelolain CMS

Dokumen ini menjelaskan cakupan pengujian (*Scope of Testing*) yang telah diimplementasikan dalam proyek **Dikelolain**, serta melampirkan rancangan pengujian manual berbasis Black-box (Equivalence Partitioning dan Boundary Value Analysis).

---

## 1. Apa Saja yang Telah Diuji (Scope of Testing)?

Pengujian otomatis (*Automated Testing*) dilakukan menggunakan **Pest Framework** dengan *SQLite In-Memory Database*. Total terdapat **22 Test Cases (LULUS 100%)** yang mencakup:

### A. Unit Testing (White Box - Basis Path Testing)
- **`HomeController` (`getContent` method):** 
  Menguji alur logika dan percabangan (*conditional paths*) saat sistem mengambil data statis dari CMS untuk ditampilkan ke *Front-end* (halaman publik).
  - Berhasil merender nilai bawaan (*default*) jika sesi *section* belum ada.
  - Berhasil merender nilai bawaan jika kunci konten belum ada dalam suatu *section*.
  - Berhasil merender nilai *custom* dari *database* jika data *section* dan kunci konten sudah diatur oleh admin.

### B. Feature Testing (Black Box & Integration)
- **`AuthController`:**
  - Validasi halaman Login berhasil dirender (HTTP 200).
  - Admin dapat _Login_ dengan email dan password yang valid.
  - Pencegahan _Login_ dengan kredensial salah (email tak terdaftar atau password keliru).
  - Memastikan sesi Admin hancur (*destroyed*) setelah melakukan _Logout_.
- **`ProfileController`:**
  - Update Profil: Mengubah nama dan email (termasuk validasi pencegahan jika email sudah terpakai oleh pengguna lain).
  - Ubah Password: Memastikan validasi *current password* harus benar, *new password* minimal 8 karakter, dan konfirmasi kata sandi harus cocok (*match*).
- **`ContentController` (Admin VCMS Editor):**
  - Mengambil detail satu *Section* berserta konten medianya.
  - Melakukan *Batch Update* (simpan konfigurasi teks/desain dalam jumlah banyak sekaligus).
  - Melakukan *Single Content Update*.
  - Melakukan unggah (*upload*) file gambar/video baru.
  - Membaca daftar (*list*) pustaka media (*media library*).
  - Menghapus (*delete*) media fisik secara aman dari sistem.

---

## 2. Rancangan Test Case Manual (Black Box Testing)

Berikut adalah rancangan pengujian manual berbasis teknik **Equivalence Partitioning (EP)** dan **Boundary Value Analysis (BVA)**.

### Skenario 1: Fitur Upload File Media (ContentController)
**Aturan Bisnis (Requirements):** 
- Ukuran maksimal file adalah 10 MB (10240 KB).
- Ekstensi / Tipe MIME file harus berupa Gambar (`image/*`) atau Video (`video/*`).

#### A. Equivalence Partitioning (EP)
Membagi kondisi input menjadi partisi valid dan tidak valid.
*   **EP1 (Valid):** Ukuran $\le$ 10 MB.
*   **EP2 (Invalid):** Ukuran $>$ 10 MB.
*   **EP3 (Valid):** Tipe file adalah Gambar atau Video (`.jpg`, `.png`, `.mp4`).
*   **EP4 (Invalid):** Tipe file selain Gambar/Video (`.pdf`, `.docx`, `.exe`).

#### B. Boundary Value Analysis (BVA) untuk Ukuran File (Batas: 10 MB)
Menguji titik-titik batas ekstrem dari partisi.
*   **BVA1 (Just Below Boundary):** 9.99 MB (Valid)
*   **BVA2 (On Boundary):** 10.0 MB (Valid)
*   **BVA3 (Just Above Boundary):** 10.01 MB (Invalid)

#### Tabel Test Case Manual - Skenario Upload Media

| Test ID | Skenario Pengujian (Test Scenario) | Input / Kondisi (EP / BVA) | Hasil yang Diharapkan (Expected Result) | Status |
| :--- | :--- | :--- | :--- | :---: |
| TC-M-01 | Upload gambar dengan ukuran aman di bawah batas | **EP1 & EP3:** File `.png`, Ukuran 5 MB | File berhasil diunggah, HTTP 200, return JSON success. | PASS |
| TC-M-02 | Upload gambar persis di batas maksimal | **BVA2 & EP3:** File `.jpg`, Ukuran persis 10.0 MB | File berhasil diunggah, tidak ada error limit. | PASS |
| TC-M-03 | Upload file mendekati batas maksimal | **BVA1 & EP3:** File `.mp4`, Ukuran 9.99 MB | File berhasil diunggah, tidak ada error limit. | PASS |
| TC-M-04 | Upload file melebihi batas (Limit Exceeded) | **BVA3 & EP3:** File `.png`, Ukuran 10.01 MB | Ditolak, muncul validasi ukuran file maksimal 10MB. | PASS |
| TC-M-05 | Upload file sangat besar | **EP2 & EP3:** File `.mp4`, Ukuran 50 MB | Ditolak, sistem menolak payload/upload. | PASS |
| TC-M-06 | Upload tipe file terlarang di ukuran aman | **EP1 & EP4:** File `.pdf`, Ukuran 2 MB | Ditolak, muncul validasi tipe file harus image/video. | PASS |

---

### Skenario 2: Fitur Ubah Kata Sandi / Update Password
**Aturan Bisnis (Requirements):** 
- Kata sandi baru (*new password*) wajib berukuran minimal **8 karakter**.

#### A. Equivalence Partitioning (EP)
*   **EP1 (Valid):** Panjang Karakter $\ge$ 8.
*   **EP2 (Invalid):** Panjang Karakter $<$ 8.

#### B. Boundary Value Analysis (BVA) untuk Panjang Kata Sandi (Batas: 8)
*   **BVA1 (Just Below Boundary):** 7 Karakter (Invalid)
*   **BVA2 (On Boundary):** 8 Karakter (Valid)
*   **BVA3 (Just Above Boundary):** 9 Karakter (Valid)

#### Tabel Test Case Manual - Skenario Ubah Password

| Test ID | Skenario Pengujian (Test Scenario) | Input / Kondisi (EP / BVA) | Hasil yang Diharapkan (Expected Result) | Status |
| :--- | :--- | :--- | :--- | :---: |
| TC-P-01 | Password di bawah batas bawah | **BVA1 (EP2):** Input kata sandi `1234567` (7 char) | Ditolak, muncul pesan error password minimal 8 karakter. | PASS |
| TC-P-02 | Password tepat pada batas validasi | **BVA2 (EP1):** Input kata sandi `12345678` (8 char) | Berhasil, profil di-update, flash session terkirim. | PASS |
| TC-P-03 | Password sedikit di atas batas validasi | **BVA3 (EP1):** Input kata sandi `123456789` (9 char) | Berhasil, profil di-update, flash session terkirim. | PASS |
| TC-P-04 | Password panjang dan sangat aman | **EP1:** Input kata sandi `R4h4s!aB@ng3T123` (16 char) | Berhasil, profil di-update, flash session terkirim. | PASS |
