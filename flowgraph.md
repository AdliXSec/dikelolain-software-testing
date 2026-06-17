- **Content Update**
```javascript
flowchart TD
    N1["N1: Inisialisasi Validator"] --> N2
    
    N2{"N2: validator->fails() ?"}
    N2 -- "Yes" --> N3["N3: Return 422 (Validation Error)"]
    N3 --> End(((End)))
    
    N2 -- "No" --> N4{"N4: Mulai Try Block & DB Transaction"}
    
    N4 --> N5{"N5: is Image/Video AND hasFile() ?"}
    
    N5 -- "Yes" --> N6{"N6: Has existing media ?"}
    N6 -- "Yes" --> N7["N7: deleteOldMedia()"]
    N7 --> N8["N8: uploadMedia() & Set Variables"]
    N6 -- "No" --> N8
    
    N5 -- "No" --> N9["N9: updateOrCreate() & DB::commit()"]
    N8 --> N9
    
    N9 --> N10["N10: Return 200 (Success)"]
    N10 --> End
    
    N4 -. "Throws Exception" .-> N11["N11: Catch Exception, DB::rollBack() & Return 500"]
    N11 --> End

    classDef predicate fill:#ff9800,stroke:#e65100,color:#fff;
    class N2,N4,N5,N6 predicate;

```
---
- **Upload File**
```javascript
flowchart TD
    N1["N1: Init Validator"] --> N2{"N2: validator->fails()?"}
    
    N2 -- "Yes" --> N3["N3: Return 422 Validation Error"] --> End(((End)))
    
    N2 -- "No" --> N4{"N4: Mulai Try Block"}
    
    N4 --> N5{"N5: request->type disuplai? (??)"}
    
    N5 -- "Yes" --> N_Set1["N_Set1: type = request->type"] --> N7["N7: uploadMedia()"]
    
    N5 -- "No" --> N6{"N6: is mimeType 'image/*' ?"}
    
    N6 -- "Yes" --> N_Set2["N_Set2: type = 'image'"] --> N7
    N6 -- "No" --> N_Set3["N_Set3: type = 'video'"] --> N7
    
    N7 --> N8{"N8: ada section_key & content_key?"}
    
    N8 -- "No" --> N14["N14: Return 200 Success"]
    
    N8 -- "Yes" --> N9{"N9: Section di DB ditemukan?"}
    N9 -- "No" --> N14
    
    N9 -- "Yes" --> N10{"N10: Content di DB ditemukan?"}
    N10 -- "No" --> N14
    
    N10 -- "Yes" --> N11{"N11: punya media_id lama?"}
    
    N11 -- "Yes" --> N12["N12: deleteOldMedia()"] --> N13["N13: content->update()"]
    N11 -- "No" --> N13
    
    N13 --> N14
    N14 --> End
    
    N4 -. "Throws Exception" .-> N15["N15: Catch Exception, Log error & Return 500"]
    N15 --> End

    classDef predicate fill:#ff9800,stroke:#e65100,color:#fff;
    class N2,N4,N5,N6,N8,N9,N10,N11 predicate;

```

![Upload File](flowgraf/Upload%20File.png)

---
- **Get Media List**
```javascript
flowchart TD
    Start(((Start))) --> N1["N1: Mulai Try Block & Init Media::query()"]
    
    N1 --> N2{"N2: request->type dikirim?"}
    
    N2 -- "Yes" --> N3["N3: Tambahkan where('type')"] --> N4
    N2 -- "No" --> N4{"N4: request->search dikirim?"}
    
    N4 -- "Yes" --> N5["N5: Tambahkan where('original_name')"] --> N6
    N4 -- "No" --> N6{"N6: request->per_page dikirim? (??)"}
    
    N6 -- "Yes" --> N7["N7: paginate(request->per_page)"] --> N9
    N6 -- "No" --> N8["N8: paginate(20)"] --> N9
    
    N9["N9: Eksekusi transform() & Return 200 Success"] --> End(((End)))
    
    N1 -. "Throws Exception" .-> N10["N10: Catch Exception & Return 500 Error"]
    N10 --> End

    classDef predicate fill:#ff9800,stroke:#e65100,color:#fff;
    class N1,N2,N4,N6 predicate;
```

![Get Media List](flowgraf/Get%20Media%20List.png)

---
- **Delete Media**
```javascript
flowchart TD
    Start(((Start))) --> N1["N1: Mulai Try Block & Media::findOrFail($id)"]
    
    N1 --> N2{"N2: Apakah file fisik (path) ada di Storage?"}
    
    N2 -- "Yes" --> N3["N3: Storage::delete()"]
    N3 --> N4["N4: media->delete() & Return 200 Success"]
    
    N2 -- "No" --> N4
    N4 --> End(((End)))
    
    N1 -. "Throws Exception" .-> N5["N5: Catch Exception, Log Error & Return 500"]
    N5 --> End

    classDef predicate fill:#ff9800,stroke:#e65100,color:#fff;
    class N1,N2 predicate;
```

![Delete Media](flowgraf/Delete%20Media.png)

---
- **User Login**
```javascript
flowchart TD
    Start(((Start))) --> N1["N1: Mulai Eksekusi Fungsi Login"]
    
    N1 --> N2{"N2: request->validate() gagal?"}
    
    N2 -- "Yes" --> N3["N3: Lempar ValidationException (Redirect Back)"]
    N3 --> End(((End)))
    
    N2 -- "No" --> N4{"N4: Auth::attempt() berhasil?"}
    
    N4 -- "Yes" --> N5["N5: session()->regenerate() & Redirect ke Dashboard"]
    N5 --> End
    
    N4 -- "No" --> N6["N6: Redirect ke halaman Login + Pesan Error"]
    N6 --> End

    classDef predicate fill:#ff9800,stroke:#e65100,color:#fff;
    class N2,N4 predicate;
```

![Login](flowgraf/Login.png)

---
- **Update Profile**
```javascript
flowchart TD
    Start(((Start))) --> N1["N1: Init & Request Validate"]
    
    N1 --> N2{"N2: validator->fails() ?"}
    
    N2 -- "Yes" --> N3["N3: Lempar ValidationException (Redirect Back)"]
    N3 --> End(((End)))
    
    N2 -- "No" --> N4["N4: user()->fill(validated)"]
    
    N4 --> N5{"N5: isDirty('email') ?"}
    
    N5 -- "Yes" --> N6["N6: email_verified_at = null"]
    N6 --> N7["N7: user()->save() & Return Status Sukses"]
    
    N5 -- "No" --> N7
    N7 --> End

    classDef predicate fill:#ff9800,stroke:#e65100,color:#fff;
    class N2,N5 predicate;
```

![Update Profile](flowgraf/Update%20Profile.png)

---
- **Reset Password**
```javascript
flowchart TD
    Start(((Start))) --> N1["N1: Init & Request Validate"]
    
    N1 --> N2{"N2: validator->fails() ?"}
    
    N2 -- "Yes" --> N3["N3: Lempar ValidationException (Redirect Back)"]
    N3 --> End(((End)))
    
    N2 -- "No" --> N4["N4: Check current password (Hash::check)"]
    
    N4 --> N5{"N5: !Hash::check (Password Lama Salah) ?"}
    
    N5 -- "Yes" --> N6["N6: Lempar Custom ValidationException"]
    N6 --> End
    
    N5 -- "No" --> N7["N7: user()->update() & Return Status Sukses"]
    N7 --> End

    classDef predicate fill:#ff9800,stroke:#e65100,color:#fff;
    class N2,N5 predicate;
```

![Update Password](flowgraf/Update%20Password.png)