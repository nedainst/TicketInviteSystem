# Panduan Implementasi Desain Modern E-Invite

## ✅ Halaman yang Sudah Diupdate

### 1. **index.php** - Home Page
- ✓ Hero section dengan gradient background
- ✓ Features section yang menarik
- ✓ Modern navbar dengan branding
- ✓ Responsive design

### 2. **display_barcode.php** - Display QR Code
- ✓ Toolbar dengan info event
- ✓ Grid layout untuk QR codes
- ✓ Card design yang clean dan modern
- ✓ Empty state yang informatif

### 3. **assets/css/style.css** - Global Stylesheet
- ✓ CSS variables untuk konsistensi
- ✓ Modern button styles
- ✓ Form styling
- ✓ Responsive breakpoints
- ✓ Animation & transitions

## 📋 Halaman yang Perlu Diupdate

Berikut adalah panduan untuk memastikan konsistensi design di semua halaman:

### Template Struktur HTML Standar

```html
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>[Judul Halaman] | E-Invite</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* Custom styles untuk halaman ini */
    </style>
</head>
<body>
    <!-- NAVBAR -->
    <nav class="navbar">
        <a href="index.php" class="navbar-brand">
            <span class="icon">🎉</span>
            <span class="text">E-Invite</span>
        </a>
        <div class="navbar-menu">
            <a href="index.php" class="navbar-link">Home</a>
            <a href="admin.php" class="navbar-link">Admin</a>
            <a href="guest_dashboard.php" class="navbar-link">Check-in</a>
            <a href="scan.php" class="btn btn-primary btn-sm">Scan QR</a>
        </div>
    </nav>

    <!-- PAGE CONTENT -->
    <div class="page-wrapper">
        <div class="container">
            <!-- Konten halaman di sini -->
        </div>
    </div>
</body>
</html>
```

## 🎨 Warna dan Style yang Digunakan

### Color Palette
- **Primary**: #0ea5e9 (Biru)
- **Primary Dark**: #0284c7 (Biru Tua)
- **Primary Light**: #e0f2fe (Biru Muda)
- **Success**: #22c55e (Hijau)
- **Danger**: #ef4444 (Merah)
- **Warning**: #f59e0b (Kuning)

### Typography
- **Font**: 'Segoe UI', 'Roboto', sans-serif
- **Font Weight**: 300 (light), 400 (normal), 600 (semibold), 700 (bold)

## 📱 Responsive Breakpoints

```css
- Desktop: > 1024px
- Tablet: 768px - 1024px
- Mobile: 480px - 768px
- Small Mobile: < 480px
```

## 🔄 Cara Mengupdate Halaman Lain

### Untuk setiap halaman (admin.php, guest_dashboard.php, scan.php, dll):

1. **Replace inline styles dengan class names dari style.css**
   - Ganti padding, margin dengan utility classes (.p-4, .mb-3, dll)
   - Ganti background colors dengan CSS variables
   - Ganti text styles dengan text classes

2. **Gunakan struktur card yang konsisten**
   ```html
   <div class="card">
       <div class="card-header">
           <h2 class="card-title">Judul</h2>
       </div>
       <div class="card-body">
           <!-- Content -->
       </div>
   </div>
   ```

3. **Gunakan button classes yang standar**
   ```html
   <button class="btn btn-primary">Primary Action</button>
   <button class="btn btn-secondary">Secondary Action</button>
   <button class="btn btn-danger">Danger Action</button>
   ```

4. **Gunakan form classes**
   ```html
   <form>
       <div class="form-group">
           <label class="form-label">Label</label>
           <input type="text" class="form-control" placeholder="Enter...">
       </div>
   </form>
   ```

5. **Gunakan grid layout**
   ```html
   <div class="grid grid-auto">
       <div class="card">Item 1</div>
       <div class="card">Item 2</div>
   </div>
   ```

## 📊 Halaman Prioritas untuk Update

1. **admin.php** - Panel admin untuk kelola acara (HIGH)
2. **generate_invitation.php** - Generate undangan (HIGH)
3. **guest_dashboard.php** - Dashboard tamu (HIGH)
4. **scan.php** - Halaman scan QR (MEDIUM)
5. **report.php** - Laporan kehadiran (MEDIUM)
6. **invitation.php** - View undangan (LOW)
7. **share_invitation.php** - Share undangan (LOW)
8. **validate.php** - Validate guest (LOW)

## ✨ Fitur Design yang Sudah Tersedia

### Buttons
- `.btn btn-primary` - Blue button
- `.btn btn-secondary` - Green button  
- `.btn btn-danger` - Red button
- `.btn btn-outline` - Outline button
- `.btn-sm`, `.btn-lg` - Button sizes

### Cards
- `.card` - Standard card
- `.card-header` - Card header dengan border
- `.card-body` - Card body
- `.card-footer` - Card footer dengan border

### Alerts
- `.alert alert-success` - Success message
- `.alert alert-danger` - Error message
- `.alert alert-warning` - Warning message
- `.alert alert-info` - Info message

### Utilities
- `.flex`, `.flex-center`, `.flex-between` - Flexbox
- `.grid`, `.grid-cols-2`, `.grid-cols-3`, `.grid-auto` - Grid
- `.text-center`, `.text-primary`, `.text-muted` - Text utilities
- `.mb-1` hingga `.mb-5` - Margin bottom
- `.p-1` hingga `.p-5` - Padding

## 🚀 Langkah Selanjutnya

1. Update admin.php dengan layout yang baru
2. Update generate_invitation.php dengan form styling modern
3. Update guest_dashboard.php dengan card-based layout
4. Update scan.php dengan modern input dan button
5. Update report.php dengan modern table dan chart styling

Setiap halaman akan tetap mempertahankan fungsionalitas PHP-nya, hanya styling yang diupdate.
