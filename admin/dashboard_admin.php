<?php

session_start();
require_once '../koneksi.php';

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || $_SESSION['role'] !== 'admin') {

    header('Location: login.php'); 
    exit;
}
$nama_admin = $_SESSION['nama_lengkap'] ?? 'Administrator';

$stats = [
    'total_user' => 0,
    'total_tanaman' => 0,
    'total_kriteria' => 0,
    'total_analisis' => 0,
];

$query_user = mysqli_query($conn, "SELECT COUNT(id_user) AS count FROM users WHERE role='user'");
$stats['total_user'] = mysqli_fetch_assoc($query_user)['count'];

$query_tanaman = mysqli_query($conn, "SELECT COUNT(id_tanaman) AS count FROM tanaman");
$stats['total_tanaman'] = mysqli_fetch_assoc($query_tanaman)['count'];

$query_kriteria = mysqli_query($conn, "SELECT COUNT(id_kriteria) AS count FROM kriteria");
$stats['total_kriteria'] = mysqli_fetch_assoc($query_kriteria)['count'];

$query_analisis = mysqli_query($conn, "SELECT COUNT(id_input) AS count FROM input_lahan");
$stats['total_analisis'] = mysqli_fetch_assoc($query_analisis)['count'];

$riwayat_analisis_query = mysqli_query($conn, "
    SELECT i.tanggal_input, i.nama_lahan, u.nama_lengkap
    FROM input_lahan i
    JOIN users u ON i.id_user = u.id_user
    ORDER BY i.tanggal_input DESC
    LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - TumbuhanKu</title>
    <link href="style.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <link href="../style.css" rel="stylesheet">
</head>
<body>
    <div class="bg-particles" id="bg-particles"></div>

    <header>
        <nav>
            <div class="logo">
                <i class="fas fa-seedling"></i> <span>KOM.Hortikultura</span>
            </div>
            <ul class="nav-menu">
                <li><span>Halo, <?php echo htmlspecialchars($nama_admin); ?> (Admin)</span></li>
                <li><a href="../logout.php" class="button-link" style="background: #D32F2F;"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </nav>
    </header>

    <div class="dashboard-wrapper">
        <aside class="sidebar">
            <ul class="sidebar-menu">
                <li><a href="dashboard_admin.php" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="kelola_users.php"><i class="fas fa-users"></i> Kelola User</a></li> 
                <li><a href="kelola_tanaman.php"><i class="fas fa-leaf"></i> Kelola Tanaman</a></li>
                <li><a href="kelola_kriteria.php"><i class="fas fa-balance-scale"></i> Kelola Kriteria</a></li>
                <li><a href="kelola_penilaian.php"><i class="fas fa-star"></i> Kelola Penilaian</a></li>
                <li><a href="data_analisis.php"><i class="fas fa-chart-bar"></i> Data Analisis</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <h1 data-aos="fade-down">Selamat Datang, <?php echo htmlspecialchars($nama_admin); ?>!</h1>
            <p style="color: var(--text-muted);">Ringkasan dan statistik utama sistem.</p>

            <div class="stats-grid">
                <div class="stat-box" data-aos="fade-up" data-aos-delay="100">
                    <p><i class="fas fa-users"></i> Total Pengguna</p>
                    <h3><?php echo $stats['total_user']; ?></h3>
                </div>
                <div class="stat-box" data-aos="fade-up" data-aos-delay="200">
                    <p><i class="fas fa-leaf"></i> Data Tanaman (Alternatif)</p>
                    <h3><?php echo $stats['total_tanaman']; ?></h3>
                </div>
                <div class="stat-box" data-aos="fade-up" data-aos-delay="300">
                    <p><i class="fas fa-balance-scale"></i> Data Kriteria MOORA</p>
                    <h3><?php echo $stats['total_kriteria']; ?></h3>
                </div>
                <div class="stat-box" data-aos="fade-up" data-aos-delay="400">
                    <p><i class="fas fa-calculator"></i> Total Analisis Dilakukan</p>
                    <h3><?php echo $stats['total_analisis']; ?></h3>
                </div>
            </div>

            <div class="card" data-aos="fade-up" data-aos-delay="500">
                <h2>Akses Cepat & Riwayat Terbaru</h2>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Lahan Analisis</th>
                                <th>Diajukan Oleh</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($riwayat_analisis_query) > 0): ?>
                                <?php while ($row = mysqli_fetch_assoc($riwayat_analisis_query)): ?>
                                    <tr>
                                        <td><?php echo date('d M Y H:i', strtotime($row['tanggal_input'])); ?></td>
                                        <td><?php echo htmlspecialchars($row['nama_lahan']); ?></td>
                                        <td><?php echo htmlspecialchars($row['nama_lengkap']); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3" style="text-align: center;">Belum ada analisis yang dilakukan pengguna.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <div style="text-align: right; margin-top: 15px;">
                    <a href="data_analisis.php" class="btn btn-secondary" style="background: #66BB6A;">Lihat Semua Riwayat <i class="fas fa-arrow-right"></i></a>
                </div>
            </div>
            
            <div class="card" data-aos="fade-up" data-aos-delay="600">
                <h2>⚙️ Tugas Administrasi</h2>
                <p>Pastikan Anda sudah melengkapi semua data master sebelum pengguna mulai menganalisis:</p>
                <ul>
                    <li><i class="fas fa-check-circle" style="color: var(--primary-green);"></i> Cek data Kriteria dan Bobotnya.</li>
                    <li><i class="fas fa-check-circle" style="color: var(--primary-green);"></i> Input daftar Tanaman yang menjadi alternatif.</li>
                    <li><i class="fas fa-check-circle" style="color: var(--primary-green);"></i> Isi Matriks Penilaian (nilai setiap tanaman terhadap kriteria).</li>
                </ul>
            </div>
            
        </main>
    </div>

    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        AOS.init({ duration: 800, once: true });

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