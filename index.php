<?php
// Redirect to guest dashboard as default page
header('Location: guest_dashboard.php');
exit();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Absensi Acara - E-Invite</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .hero {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 3rem 1rem;
            text-align: center;
            margin-top: calc(-1 * var(--navbar-height));
            padding-top: calc(var(--navbar-height) + 3rem);
        }

        .hero h1 {
            color: white;
            font-size: clamp(2rem, 8vw, 3rem);
            margin-bottom: 1rem;
            animation: fadeInDown 0.6s ease;
        }

        .hero .subtitle {
            font-size: clamp(1rem, 4vw, 1.25rem);
            opacity: 0.95;
            margin-bottom: 2rem;
            animation: fadeInUp 0.6s ease 0.2s both;
        }

        .hero-cta {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
            animation: fadeInUp 0.6s ease 0.4s both;
        }

        .hero-cta .btn {
            background: white;
            color: var(--primary);
            padding: 0.8rem 1.75rem;
            font-weight: 700;
        }

        .hero-cta .btn:hover {
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            transform: translateY(-3px);
        }

        .hero-cta .btn-outline {
            background: transparent;
            border: 2px solid white;
            color: white;
            padding: 0.75rem 1.65rem;
        }

        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Features Section */
        .features {
            padding: 3rem 1rem;
            background: var(--bg-light);
        }

        .section-title {
            text-align: center;
            font-size: clamp(1.75rem, 6vw, 2.5rem);
            font-weight: 700;
            margin-bottom: 1rem;
            color: var(--text-dark);
        }

        .section-subtitle {
            text-align: center;
            font-size: clamp(0.95rem, 3vw, 1.1rem);
            color: var(--text-light);
            margin-bottom: 2.5rem;
        }

        .feature-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1.5rem;
            max-width: 1200px;
            margin: 0 auto;
        }

        @media (min-width: 640px) {
            .feature-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (min-width: 1024px) {
            .feature-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        .feature-card {
            background: white;
            padding: 1.5rem;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--bg-lighter);
            text-align: center;
            transition: all var(--transition-base);
        }

        .feature-card:hover {
            transform: translateY(-6px);
            box-shadow: var(--shadow-lg);
            border-color: var(--primary-light);
        }

        .feature-icon {
            font-size: 2.5rem;
            margin-bottom: 1rem;
            display: block;
        }

        .feature-card h3 {
            font-size: 1.25rem;
            margin-bottom: 0.75rem;
            color: var(--text-dark);
        }

        .feature-card p {
            color: var(--text-light);
            line-height: 1.7;
            font-size: 0.95rem;
        }

        /* CTA Section */
        .cta-section {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            padding: 2.5rem 1rem;
            text-align: center;
            border-radius: var(--radius-lg);
            margin: 3rem auto;
            max-width: 1200px;
        }

        .cta-section h2 {
            color: white;
            font-size: clamp(1.5rem, 5vw, 2rem);
            margin-bottom: 1rem;
        }

        .cta-section p {
            color: rgba(255, 255, 255, 0.9);
            margin-bottom: 1.5rem;
        }

        /* Footer */
        .footer {
            background: var(--text-dark);
            color: white;
            padding: 2rem 1rem;
            text-align: center;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            margin-top: 3rem;
        }

        .footer p {
            opacity: 0.8;
            margin-bottom: 0.5rem;
        }

        /* Responsive adjustments */
        @media (max-width: 640px) {
            .hero-cta {
                flex-direction: column;
            }

            .hero-cta .btn {
                width: 100%;
            }

            .feature-grid {
                gap: 1rem;
            }

            .feature-card {
                padding: 1.25rem;
            }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar">
        <a href="index.php" class="navbar-brand">E-Invite</a>
        <div class="navbar-menu">
            <a href="index.php" class="navbar-link active">Home</a>
            <a href="guest_dashboard.php" class="navbar-link">Check-in</a>
            <a href="admin_login.php" class="navbar-link">Admin</a>
        </div>
        <div class="navbar-actions">
            <a href="scan_qr.php" class="btn btn-primary btn-sm">Scan</a>
            <button class="navbar-toggle" id="mobileMenuBtn">☰</button>
        </div>
    </nav>

    <!-- Mobile Menu -->
    <div class="mobile-menu" id="mobileMenu">
        <a href="index.php" class="navbar-link active">Home</a>
        <a href="guest_dashboard.php" class="navbar-link">Check-in</a>
        <a href="admin_login.php" class="navbar-link">Admin</a>
        <a href="scan_qr.php" class="btn btn-primary btn-block">Scan QR Code</a>
    </div>

    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <h1>🎊 Sistem Absensi Acara Modern</h1>
            <p class="subtitle">Kelola kehadiran acara dengan teknologi QR Code yang canggih dan mudah digunakan</p>
            <div class="hero-cta">
                <a href="guest_dashboard.php" class="btn btn-primary">📋 Daftar Sebagai Peserta</a>
                <a href="guest_dashboard.php" class="btn btn-outline">📱 Check-in Sekarang</a>
                <a href="admin.php" class="btn btn-outline">⚙️ Kelola Acara</a>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features">
        <div class="container">
            <h2 class="section-title">✨ Fitur Unggulan</h2>
            <p class="section-subtitle">Semua yang Anda butuhkan untuk mengelola acara dengan sempurna</p>
            <div class="feature-grid">
                <div class="feature-card">
                    <span class="feature-icon">🎫</span>
                    <h3>Generate Undangan</h3>
                    <p>Buat undangan digital dengan QR Code unik untuk setiap peserta acara Anda</p>
                </div>
                <div class="feature-card">
                    <span class="feature-icon">📷</span>
                    <h3>Scan QR Code</h3>
                    <p>Scan langsung dengan smartphone atau kamera untuk validasi kehadiran real-time</p>
                </div>
                <div class="feature-card">
                    <span class="feature-icon">✅</span>
                    <h3>Validasi Otomatis</h3>
                    <p>Sistem deteksi double-scan dan validasi instan untuk keamanan maksimal</p>
                </div>
                <div class="feature-card">
                    <span class="feature-icon">📊</span>
                    <h3>Laporan Lengkap</h3>
                    <p>Analisis mendalam dengan grafik dan statistik kehadiran per acara</p>
                </div>
                <div class="feature-card">
                    <span class="feature-icon">🔐</span>
                    <h3>Keamanan Terjamin</h3>
                    <p>Enkripsi data dan proteksi maksimal untuk privasi peserta acara</p>
                </div>
                <div class="feature-card">
                    <span class="feature-icon">📱</span>
                    <h3>Mobile Friendly</h3>
                    <p>Interface responsif dan optimal untuk semua perangkat</p>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta-section container">
        <h2>Siap untuk Memulai?</h2>
        <p>Kelola acara Anda dengan lebih mudah dan profesional sekarang juga</p>
        <div class="flex-center gap-2" style="flex-wrap: wrap;">
            <a href="admin.php" class="btn btn-secondary">Buat Acara Baru</a>
            <a href="guest_dashboard.php" class="btn btn-success">Check-in Sekarang</a>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <p>&copy; 2024 E-Invite System. Dibuat dengan ❤️ untuk acara Anda.</p>
            <p style="font-size: 0.9rem;">Sistem Absensi Acara Modern dengan Teknologi QR Code</p>
        </div>
    </footer>

    <script>
        // Mobile menu toggle
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const mobileMenu = document.getElementById('mobileMenu');

        if (mobileMenuBtn) {
            mobileMenuBtn.addEventListener('click', function() {
                mobileMenu.classList.toggle('active');
            });

            // Close menu when link is clicked
            mobileMenu.querySelectorAll('a').forEach(link => {
                link.addEventListener('click', function() {
                    mobileMenu.classList.remove('active');
                });
            });
        }
    </script>
</body>
</html>
