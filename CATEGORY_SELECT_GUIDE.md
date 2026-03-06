# 🏷️ Panduan Sistem Kategori Peserta dengan Dropdown Select

## ✅ Sistem kategori dengan dropdown select telah diintegrasikan!

### ⚡ Keuntungan Sistem Dropdown Select:
- ✅ **Konsistensi Data**: Tidak ada typo atau perbedaan penulisan (Kelas 10A vs kelas 10a)
- ✅ **Mudah Dikelola**: Admin bisa menambah/edit kategori dari satu tempat
- ✅ **Filter Akurat**: Filter dropdown lebih akurat karena data seragam
- ✅ **Database Optimal**: Foreign key dengan relasi ke tabel categories
- ✅ **Scalable**: Mudah menambah kategori baru tanpa edit code

---

## 📋 Langkah 1: Jalankan SQL Migration

Buka **phpMyAdmin** atau **MySQL Client**, lalu jalankan SQL berikut:

```sql
USE event_attendance;

-- Buat tabel categories untuk menyimpan daftar kategori
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert kategori default
INSERT INTO categories (name, description) VALUES
('Kelas 10A', 'Siswa Kelas 10A'),
('Kelas 10B', 'Siswa Kelas 10B'),
('Kelas 11A', 'Siswa Kelas 11A'),
('Kelas 11B', 'Siswa Kelas 11B'),
('Kelas 12A', 'Siswa Kelas 12A'),
('Kelas 12B', 'Siswa Kelas 12B'),
('Guru', 'Tenaga Pendidik'),
('Staff', 'Staff Administrasi'),
('Umum', 'Peserta Umum');

-- Tambah kolom category_id pada table invitations (untuk peserta undangan manual)
ALTER TABLE invitations 
ADD COLUMN category_id INT DEFAULT NULL AFTER guest_phone,
ADD CONSTRAINT fk_invitations_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL;

-- Tambah kolom category_id pada table registrations (untuk peserta yang daftar mandiri)
ALTER TABLE registrations 
ADD COLUMN category_id INT DEFAULT NULL AFTER phone,
ADD CONSTRAINT fk_registrations_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL;

-- Tambah index untuk mempercepat filtering
ALTER TABLE invitations ADD INDEX idx_category_id (category_id);
ALTER TABLE registrations ADD INDEX idx_category_id (category_id);
```

> ⚠️ **Penting**: Jika sudah pernah menambahkan kolom `category` (VARCHAR), hapus dulu sebelum migration:
> ```sql
> ALTER TABLE invitations DROP COLUMN category;
> ALTER TABLE registrations DROP COLUMN category;
> ```

---

## 🎯 Langkah 2: Selesai! Coba Sistem

Setelah menjalankan SQL, sistem langsung bisa digunakan:

### 🔹 Untuk Admin:
1. Login ke admin panel
2. Buka menu **"🏷️ Kelola Kategori"**
3. Di sini bisa:
   - ➕ Tambah kategori baru
   - ✏️ Edit kategori yang sudah ada
   - 🗑️ Hapus kategori (jika tidak digunakan)
   - 📊 Lihat berapa peserta yang menggunakan kategori

### 🔹 Untuk Peserta (Pendaftaran Mandiri):
1. Buka halaman pendaftaran acara
2. Di form pendaftaran, pilih kategori dari **dropdown select**
3. Dropdown akan menampilkan kategori yang sudah dibuat admin
4. Kategori bersifat **opsional** (boleh tidak dipilih)

### 🔹 Untuk Admin (Filter & View):
1. Buka **Kelola Undangan** untuk acara tertentu
2. Gunakan filter dropdown **"🏷️ Kategori"**
3. Pilih kategori untuk melihat hanya peserta dari kategori tersebut
4. Bisa dikombinasi dengan filter lain (search, status, sumber)

---

## 📁 File yang Sudah Diupdate:

### 1. ✅ **add_category_column.sql**
SQL migration untuk membuat tabel categories dan foreign key

### 2. ✅ **manage_categories.php** (BARU!)
- Halaman CRUD untuk mengelola kategori
- Fitur: Create, Read, Update, Delete kategori
- Menampilkan jumlah peserta yang menggunakan kategori
- Proteksi: Tidak bisa hapus kategori yang masih digunakan
- Design: Modern dengan purple gradient theme

### 3. ✅ **register.php**
- Form pendaftaran dengan **dropdown select kategori**
- Dropdown populated dari tabel `categories`
- Menyimpan `category_id` ke database (bukan text)
- Backward compatible: kategori opsional

### 4. ✅ **invitations.php**
- Query **LEFT JOIN** dengan tabel `categories`
- Filter dropdown populated dari tabel `categories`
- Menampilkan nama kategori dengan purple badge
- Search & filter terintegrasi penuh

### 5. ✅ **menu.php**
- Tambah link menu **"🏷️ Kelola Kategori"**
- Badge "New!" untuk menarik perhatian

---

## 🎨 Design & UI

### Badge Kategori:
- **Background**: Purple gradient (#e9d5ff → #ddd6fe)
- **Text**: Dark purple (#6b21a8)
- **Icon**: 🏷️
- **Style**: Rounded pill dengan font semi-bold

### Halaman Kelola Kategori:
- **Modern card layout** dengan gradient purple header
- **Table responsive** dengan hover effects
- **Modal popup** untuk create/edit dengan smooth animation
- **Alert notifications** untuk feedback actions
- **Empty state** dengan ilustrasi jika belum ada kategori

---

## 💾 Database Schema

### Tabel: `categories`
```sql
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,     -- Nama kategori (unique)
    description VARCHAR(255) DEFAULT NULL,  -- Deskripsi opsional
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_name (name)
);
```

### Tabel: `invitations` (updated)
```sql
ALTER TABLE invitations ADD COLUMN category_id INT DEFAULT NULL;
ALTER TABLE invitations ADD CONSTRAINT fk_invitations_category 
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL;
```

### Tabel: `registrations` (updated)
```sql
ALTER TABLE registrations ADD COLUMN category_id INT DEFAULT NULL;
ALTER TABLE registrations ADD CONSTRAINT fk_registrations_category 
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL;
```

### Relasi:
- **invitations.category_id** → **categories.id** (Many-to-One)
- **registrations.category_id** → **categories.id** (Many-to-One)
- **ON DELETE SET NULL**: Jika kategori dihapus, peserta tetap ada tapi category_id jadi NULL

---

## 🔧 Query Pattern

### 1. Get Peserta dengan Kategori (JOIN):
```php
SELECT 
    i.id, i.guest_name, i.guest_email,
    c.name as category
FROM invitations i
LEFT JOIN categories c ON i.category_id = c.id
WHERE i.event_id = ?
```

### 2. Get All Categories untuk Dropdown:
```php
SELECT id, name FROM categories ORDER BY name ASC
```

### 3. Count Usage per Category:
```php
SELECT 
    c.*,
    (SELECT COUNT(*) FROM invitations WHERE category_id = c.id) + 
    (SELECT COUNT(*) FROM registrations WHERE category_id = c.id) as usage_count
FROM categories c
ORDER BY c.name ASC
```

---

## 📊 Fitur Halaman Kelola Kategori

### ➕ Create Category:
- Modal popup dengan form
- Validasi: Nama wajib diisi
- Deskripsi opsional
- AJAX submit tanpa reload page
- Feedback sukses/error

### ✏️ Edit Category:
- Pre-fill form dengan data existing
- Update nama dan deskripsi
- Real-time validation
- Smooth transition

### 🗑️ Delete Category:
- Konfirmasi sebelum hapus
- **Proteksi**: Tidak bisa hapus jika masih digunakan
- Menampilkan jumlah peserta yang menggunakan
- Error handling yang jelas

### 📊 View Categories:
- Table dengan kolom: ID, Nama, Deskripsi, Jumlah Pengguna, Tanggal Dibuat
- Badge untuk jumlah pengguna (0 peserta = bisa dihapus)
- Responsive design untuk mobile
- Empty state jika belum ada data

---

## 🎯 Use Case & Contoh

### Use Case 1: Acara Sekolah
**Kategori yang dibuat admin:**
- Kelas 10A
- Kelas 10B
- Kelas 11A
- Kelas 11B
- Kelas 12A
- Kelas 12B
- Guru
- Staff
- Orang Tua

**Workflow:**
1. Admin buat kategori di halaman Kelola Kategori
2. Siswa daftar acara → pilih "Kelas 10A" dari dropdown
3. Admin filter peserta → pilih "Kelas 10A" → lihat semua siswa kelas 10A
4. Admin export data → data sudah terkelompok rapi per kategori

### Use Case 2: Acara Perusahaan
**Kategori yang dibuat admin:**
- Divisi IT
- Divisi Marketing
- Divisi HR
- Divisi Finance
- Management
- Direksi
- Tamu VIP

**Workflow:**
1. Admin buat kategori untuk setiap divisi
2. Karyawan daftar → pilih divisinya
3. Admin filter → lihat attendance rate per divisi
4. Admin kirim reminder khusus untuk divisi tertentu

### Use Case 3: Acara Komunitas
**Kategori yang dibuat admin:**
- Anggota Inti
- Anggota Biasa
- Calon Anggota
- Sponsor
- Media Partner
- Tamu Undangan

**Workflow:**
1. Admin atur privilege per kategori
2. Peserta pilih status mereka
3. Admin bisa prioritas check-in untuk Sponsor & Media
4. Statistik: berapa persen dari setiap kategori yang hadir

---

## ⚙️ Konfigurasi & Customization

### Menambah Kategori Default:
Edit file `add_category_column.sql`, tambahkan di bagian INSERT:

```sql
INSERT INTO categories (name, description) VALUES
('Kategori Baru', 'Deskripsi kategori baru');
```

### Mengubah Warna Badge:
Edit di `invitations.php`, cari:

```php
background: linear-gradient(135deg, #e9d5ff, #ddd6fe);
color: #6b21a8;
```

Ganti dengan warna custom Anda.

### Membuat Kategori Wajib Diisi:
Edit `register.php`, tambahkan `required` pada select:

```html
<select name="category_id" class="form-control" required>
```

### Auto-assign Kategori Berdasarkan Email Domain:
Tambahkan logic di `register.php`:

```php
// Auto-detect category berdasarkan email domain
if (strpos($email, '@student.school.edu') !== false) {
    $category_id = 1; // Siswa
} elseif (strpos($email, '@staff.school.edu') !== false) {
    $category_id = 7; // Staff
}
```

---

## 🚀 Keuntungan Foreign Key Approach

### 1. **Data Integrity**
- Database menjaga konsistensi data
- Tidak ada kategori "typo" atau "salah tulis"
- Relasi terjaga dengan foreign key constraint

### 2. **Performance**
- Query lebih cepat dengan index pada category_id (INT)
- JOIN operation optimal dengan foreign key
- Filter dropdown sangat cepat

### 3. **Maintainability**
- Ubah nama kategori di satu tempat → semua data terupdate
- Tidak perlu UPDATE massal jika ada perubahan
- Mudah tracking siapa pakai kategori apa

### 4. **Scalability**
- Bisa tambah kategori unlimited tanpa edit code
- Support ribuan peserta dengan kategori berbeda
- Ready untuk fitur advanced (sub-kategori, multi-select, dll)

### 5. **Reporting & Analytics**
- Mudah buat laporan per kategori
- COUNT, GROUP BY sangat efisien
- Export data terstruktur rapi

---

## ⚠️ Troubleshooting

### Error: "Cannot add foreign key constraint"
**Solusi:**
- Pastikan tabel `categories` sudah dibuat terlebih dahulu
- Pastikan tidak ada data orphan (category_id yang tidak ada di tabel categories)
- Jalankan SQL satu per satu, jangan batch

### Error: "Duplicate entry for key 'name'"
**Solusi:**
- Kategori dengan nama yang sama sudah ada
- Gunakan nama unik untuk setiap kategori
- Atau hapus kategori yang duplikat terlebih dahulu

### Dropdown Kategori Tidak Muncul
**Solusi:**
- Cek apakah tabel `categories` memiliki data
- Cek koneksi database di `register.php`
- Cek apakah ada error PHP di browser console

### Kategori Tidak Bisa Dihapus
**Solusi:**
- Kategori masih digunakan oleh peserta
- Lihat "Usage Count" di halaman Kelola Kategori
- Ubah category_id peserta terlebih dahulu atau set NULL

### Filter Kategori Tidak Bekerja
**Solusi:**
- Pastikan JavaScript tidak error (cek browser console)
- Pastikan query di invitations.php sudah LEFT JOIN categories
- Clear browser cache dan refresh

---

## 📈 Roadmap & Future Features

### Phase 2 (Optional Enhancements):
- [ ] **Sub-kategori**: Kategori hierarki (Kelas 10 → 10A, 10B, 10C)
- [ ] **Multi-select**: Peserta bisa pilih lebih dari satu kategori
- [ ] **Kategori per Event**: Setiap event punya kategori berbeda
- [ ] **Import Kategori**: Upload CSV untuk batch create categories
- [ ] **Warna Custom**: Setiap kategori punya warna badge sendiri
- [ ] **Icon Custom**: Pilih icon untuk setiap kategori
- [ ] **Analytics per Kategori**: Dashboard khusus statistik per kategori
- [ ] **Auto-tag**: AI yang suggest kategori berdasarkan nama/email

### Phase 3 (Advanced):
- [ ] **Permission per Kategori**: Role-based access untuk kategori tertentu
- [ ] **Kategori Kuota**: Batasi jumlah peserta per kategori
- [ ] **Kategori Priority**: VIP bisa check-in duluan
- [ ] **Email Template per Kategori**: Customize email per kategori
- [ ] **QR Code Color per Kategori**: Warna QR berbeda per kategori

---

## ✨ Kesimpulan

Sistem kategori dengan dropdown select memberikan:
- ✅ **Konsistensi data** yang terjaga
- ✅ **Kemudahan maintenance** untuk admin
- ✅ **Performa optimal** dengan foreign key
- ✅ **User experience** yang lebih baik
- ✅ **Scalability** untuk growth sistem

Sistem ini production-ready dan siap digunakan untuk event dengan ratusan hingga ribuan peserta! 🎉

---

## 📞 Support

Jika ada pertanyaan atau butuh customization lebih lanjut, silakan dokumentasikan di:
- **CHANGELOG.md** untuk track perubahan
- **ARCHITECTURE.md** untuk design decisions
- **API_DOCUMENTATION.md** untuk API endpoints (jika ada)

Happy organizing events! 🎊
