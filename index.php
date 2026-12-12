<?php
session_start();

$page_title = "Selamat Datang di TumbuhanKu | Sistem MOORA";

$is_loggedin = isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true;
$user_role = $_SESSION['role'] ?? null;

$dashboard_link = null;
$can_redirect_to_dashboard = $is_loggedin && $user_role !== null;

if ($can_redirect_to_dashboard) {
    $dashboard_link = ($user_role === 'admin') ? 'admin/dashboard_admin.php' : 'user/dashboard_user.php';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <link href="style.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <style>
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        .section-title {
            text-align: center;
            margin-bottom: 10px;
            font-size: 2.5em;
            color: var(--primary-green);
        }
        .section-subtitle {
            text-align: center;
            margin-bottom: 40px;
            font-size: 1.2em;
            color: #666;
        }
        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }
        .feature-card {
            background: white;
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }
        .feature-card:hover {
            transform: translateY(-5px);
        }
        .feature-icon {
            font-size: 3em;
            color: var(--light-green);
            margin-bottom: 15px;
        }
        .feature-card h3 {
            margin: 10px 0;
        }
        .feature-card p {
            text-align: left;
            line-height: 1.6;
        }
        .about-content {
            display: flex;
            flex-wrap: wrap;
            gap: 40px;
            align-items: center;
        }
        .about-text, .about-image {
            flex: 1;
            min-width: 300px;
        }
        .about-text h2 {
            text-align: left;
            color: var(--primary-green);
        }
        .about-text p {
            text-align: justify;
            line-height: 1.6;
        }
        .about-section {
            padding: 40px 20px;
            margin: 20px 0;
        }
        .guide-section {
            background: white;
            padding: 40px 20px;
            margin: 20px 0;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            border-radius: 10px;
        }
        .guide-steps {
            display: flex;
            flex-direction: row;
            flex-wrap: wrap;
            gap: 20px;
            justify-content: center;
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 0;
            justify-content: space-between;
        }
        .step {
            flex: 1;
            background: white;
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            width: 100%;
            max-width: 400px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        .step-number {
            font-size: 2em;
            color: var(--light-green);
            margin-bottom: 10px;
        }
        .step h3 {
            margin: 10px 0;
        }
        .step p {
            text-align: justify;
            line-height: 1.6;
        }
        .footer-content {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            padding: 20px 0;
        }
        .footer-links, .footer-social {
            display: flex;
            gap: 15px;
            color: var(--primary-green); 
        }
        .footer-bottom {
            text-align: center;
            padding: 10px 0;
            border-top: 1px solid #e0e0e0;
        }
        .landing-hero {
            padding: 100px 0; 
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 60vh; 
        }
        .landing-card {
            max-width: 800px; 
            text-align: center; 
            padding: 40px;
            background: rgba(255, 255, 255, 0.9); 
            border-radius: 15px;
            box-shadow: 0 8px 16px rgba(0,0,0,0.2);
        }
        .landing-card h1 {
            font-size: 3em;
            margin-bottom: 20px;
            line-height: 1.2;
        }
        .landing-card h2 {
            font-size: 1.5em;
            margin-bottom: 20px;
            line-height: 1.3;
        }
        .landing-card p {
            font-size: 1.1em;
            margin-bottom: 40px;
            line-height: 1.6;
            max-width: 600px; 
            margin-left: auto;
            margin-right: auto;
        }
        .landing-buttons {
            display: flex;
            gap: 20px;
            justify-content: center;
            flex-wrap: wrap;
        }
        .landing-buttons .btn {
            padding: 12px 24px;
            font-size: 1.1em;
            border-radius: 8px;
            text-decoration: none;
            transition: background-color 0.3s ease;
        }
        .landing-buttons .btn-primary {
            background-color: var(--primary-green);
            color: white;
        }
        .landing-buttons .btn-primary:hover {
            background-color: var(--secondary-green);
        }
        .landing-buttons .btn-secondary {
            background-color: var(--secondary-green);
            color: white;
        }
        .landing-buttons .btn-secondary:hover {
            background-color: var(--primary-green);
        }
    </style>
</head>
<body>
    <div class="bg-particles" id="bg-particles"></div>

    <header>
        <nav>
            <div class="logo">
                <i class="fas fa-leaf"></i> <span>KOM.Hortikultura</span>
            </div>
            <ul class="nav-menu">
                <li><a href="index.php" class="active">Beranda</a></li>
                <li><a href="#about">Tentang</a></li>
                <li><a href="#guide">Panduan</a></li>
                <?php if ($is_loggedin): ?>
                    <li><a href="<?php echo $dashboard_link; ?>" class="button-link">Dashboard</a></li>
                    <li><a href="logout.php" class="button-link" style="background: #e57373;">Logout</a></li>
                <?php else: ?>
                    <li><a href="login.php" class="button-link">Login</a></li>
                    <li><a href="register.php" class="button-link" style="background: var(--light-green);">Daftar</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>

    <div class="landing-hero">
        <div class="landing-card" data-aos="fade-up" data-aos-duration="1000">
            <div class="decorative-dot size-large"></div>
            <div class="decorative-dot size-small"></div>

            <h1>Selamat Datang di</h1>
            <h2>Sistem Pendukung Keputusan untuk Komoditas Hortikultura Terbaik</h2>
            <p>Temukan rekomendasi tanaman hortikultura yang tepat berdasarkan kondisi lahan dan agroekologi Anda. Dengan metode MOORA, kami memberikan analisis akurat untuk mendukung keputusan pertanian yang lebih cerdas dan produktif.</p>

            <div class="landing-buttons">
                <?php if ($is_loggedin): ?>
                    <a href="<?php echo $dashboard_link; ?>" class="btn btn-primary"><i class="fas fa-chart-line"></i> Lanjut ke Dashboard</a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-primary"><i class="fas fa-sign-in-alt"></i> Masuk dan Mulai Analisis</a>
                    <a href="register.php" class="btn btn-secondary"><i class="fas fa-user-plus"></i> Buat Akun Baru</a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <section class="features-section" id="features" data-aos="fade-up" data-aos-duration="1000">
        <div class="container">
            <h2 class="section-title">Fitur Unggulan KOM.Hortikultura</h2>
            <p class="section-subtitle">Temukan alat canggih yang membantu Anda mengoptimalkan pilihan komoditas hortikultura dengan mudah dan akurat.</p>
            <div class="features-grid">
                <div class="feature-card" data-aos="zoom-in" data-aos-delay="200">
                    <i class="fas fa-seedling feature-icon"></i>
                    <h3>Rekomendasi Tanaman Pintar</h3>
                    <p>Dapatkan saran komoditas hortikultura terbaik melalui analisis MOORA yang mempertimbangkan data agroekologi terkini, seperti jenis tanah, iklim, dan produktivitas.</p>
                </div>
                <div class="feature-card" data-aos="zoom-in" data-aos-delay="400">
                    <i class="fas fa-chart-bar feature-icon"></i>
                    <h3>Analisis Data Objektif</h3>
                    <p>Proses informasi lahan Anda dengan metode matematis yang andal, menghasilkan rekomendasi yang objektif dan didasarkan pada fakta.</p>
                </div>
                <div class="feature-card" data-aos="zoom-in" data-aos-delay="600">
                    <i class="fas fa-users feature-icon"></i>
                    <h3>Dashboard Personal yang Mudah Digunakan</h3>
                    <p>Kelola semua analisis Anda melalui antarmuka yang intuitif, tersedia untuk admin dan pengguna umum dengan fitur yang disesuaikan.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="about-section" id="about" data-aos="fade-up" data-aos-duration="1000">
        <div class="container">
            <div class="about-content">
                <div class="about-text" data-aos="fade-right" data-aos-duration="1000">
                    <h2>Tentang Metode MOORA</h2>
                    <p>MOORA (Multi-Objective Optimization on the basis of Ratio Analysis) adalah teknik pendukung keputusan yang kuat untuk menilai berbagai alternatif berdasarkan kriteria spesifik. Dalam dunia hortikultura, metode ini membantu memilih komoditas terbaik dengan mempertimbangkan aspek seperti kesuburan tanah, kondisi iklim, dan potensi hasil panen.</p>
                    <p>Dengan KOM.Holtikultura, manfaatkan kekuatan MOORA untuk membuat keputusan pertanian yang lebih tepat sasaran, efisien, dan berkelanjutan.</p>
                    <a href="#guide" class="btn btn-secondary" style="background-color: var(--light-green); color: white;">Pelajari Cara Kerjanya</a>
                </div>
                <div class="about-image" data-aos="fade-left" data-aos-duration="1000">
                    <img src="images/gambar.png"  style="max-width: 100%; border-radius: 10px; box-shadow: 0 4px 8px rgba(0,0,0,0.1);">
                </div>
            </div>
        </div>
    </section>

    <section class="guide-section" id="guide" data-aos="fade-up" data-aos-duration="1000">
        <div class="container">
            <h2 class="section-title">Panduan Penggunaan KOM.Hortikultura</h2>
            <p class="section-subtitle">Ikuti langkah-langkah sederhana ini untuk mendapatkan rekomendasi komoditas hortikultura yang sesuai dengan kebutuhan Anda.</p>
            <div class="guide-steps">
                <div class="step" data-aos="slide-up" data-aos-delay="200">
                    <div class="step-number">1</div>
                    <h3>Buat Akun Gratis</h3>
                    <p>Daftarkan diri Anda untuk mengakses semua fitur analisis tanpa biaya. Proses pendaftaran cepat dan mudah.</p>
                </div>
                <div class="step" data-aos="slide-up" data-aos-delay="400">
                    <div class="step-number">2</div>
                    <h3>Masukkan Data Lahan Anda</h3>
                    <p>Isi detail tentang kondisi lahan, seperti jenis tanah, curah hujan, suhu, dan kriteria agroekologi lainnya.</p>
                </div>
                <div class="step" data-aos="slide-up" data-aos-delay="600">
                    <div class="step-number">3</div>
                    <h3>Dapatkan Rekomendasi Instan</h3>
                    <p>Sistem akan menganalisis data Anda menggunakan MOORA dan memberikan rekomendasi komoditas terbaik dalam hitungan detik.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-logo">
                    <i class="fas fa-leaf"></i> <span>KOM.Hortikultura</span>
            </div>
            <div class="footer-links">
                <a href="#about">Tentang</a>
                <a href="#guide">Panduan</a>
                <a href="contact.php">Kontak Kami</a>
                <a href="privacy.php">Kebijakan Privasi</a>
            </div>
            <div class="footer-social">
                <a href="#" aria-label="Facebook"><i class="fab fa-facebook"></i></a>
                <a href="#" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
                <a href="#" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; 2025 Dibuat Oleh Kelompok 8. <br>
            Sistem Pendukung Keputusan untuk Komoditas Hortikultura Terbaik .</p>
        </div>
    </footer>

    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        AOS.init({
            duration: 800,
            once: true
        });

        function createParticle() {
            const particle = document.createElement('div');
            particle.className = 'particle';
            particle.style.width = (Math.random() * 5 + 5) + 'px';
            particle.style.height = particle.style.width;
            particle.style.left = Math.random() * 100 + 'vw';
            particle.style.top = Math.random() * 100 + 'vh';
            particle.style.animationDuration = (Math.random() * 10 + 10) + 's';
            particle.style.animationDelay = (Math.random() * -10) + 's';
            particle.style.opacity = Math.random() * 0.3 + 0.1;
            document.getElementById('bg-particles').appendChild(particle);

            setTimeout(() => {
                particle.remove();
            }, (parseFloat(particle.style.animationDuration) * 1000));
        }

        for (let i = 0; i < 20; i++) {
            createParticle();
        }
        setInterval(createParticle, 2000);
    </script>
</body>
</html>
