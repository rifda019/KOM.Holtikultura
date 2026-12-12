<?php
session_start();
require_once '../koneksi.php';

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || $_SESSION['role'] !== 'user') {
    header('Location: login.php'); 
    exit;
}
$user_id = $_SESSION['id_user'];
$nama_user = $_SESSION['nama_lengkap'] ?? 'Pengguna';

$query_total = mysqli_query($conn, "SELECT COUNT(id_input) AS total FROM input_lahan WHERE id_user = $user_id");
$total_analisis = mysqli_fetch_assoc($query_total)['total'];

$riwayat_analisis_query = "
    SELECT 
        i.id_input, 
        i.tanggal_input, 
        i.nama_lahan,
        (
            SELECT t.nama_tanaman 
            FROM hasil_moora h 
            JOIN tanaman t ON h.id_tanaman = t.id_tanaman
            WHERE h.id_input = i.id_input 
            ORDER BY h.ranking ASC 
            LIMIT 1
        ) AS rekomendasi_terbaik
    FROM 
        input_lahan i
    WHERE 
        i.id_user = $user_id
    ORDER BY 
        i.tanggal_input DESC
    LIMIT 5
";
$riwayat_result = mysqli_query($conn, $riwayat_analisis_query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard User - TumbuhanKu</title>
    <link href="style.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <link href="../style.css" rel="stylesheet">
</head>
<body>
    <div class="bg-particles" id="bg-particles"></div>

    <header>
        <nav>
            <div class="logo">
                <i class="fas fa-leaf"></i> <span>KOM.Holtikultura</span>
            </div>
            <ul class="nav-menu">
                <li><span>Halo, <?php echo htmlspecialchars($nama_user); ?></span></li>
                <li><a href="riwayat_analisis.php" class="button-link" style="background: var(--secondary-green);"><i class="fas fa-history"></i> Riwayat</a></li>
                <li><a href="../logout.php" class="button-link" style="background: #D32F2F;"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </nav>
    </header>

    <div class="dashboard-wrapper" style="display: block; padding-top: 100px;">
        <main class="main-content" style="margin-left: auto; margin-right: auto; max-width: 1000px;">
            <h1 data-aos="fade-down">Selamat Datang, <?php echo htmlspecialchars($nama_user); ?>!</h1>
            <p style="color: var(--text-muted);">Siap menemukan tanaman terbaik untuk lahan Anda?</p>

            <div class="card card-action" data-aos="zoom-in" data-aos-duration="800">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div style="flex-grow: 1;">
                        <h2><i class="fas fa-cogs"></i> Mulai Analisis Baru</h2>
                        <p>Masukkan data kriteria lahan Anda (seperti pH tanah, suhu, kelembaban, dll.) dan biarkan sistem MOORA merekomendasikan tanaman hortikultura yang paling cocok.</p>
                        <p style="font-size: 1.5em; font-weight: 700; color: var(--primary-green);">Total Analisis Anda: <?php echo $total_analisis; ?></p>
                    </div>
                    <a href="input_lahan.php" class="btn btn-primary btn-large" style="padding: 15px 30px; margin-left: 20px;">
                        <i class="fas fa-arrow-right"></i> Mulai Sekarang
                    </a>
                </div>
            </div>

            <div class="card" data-aos="fade-up" data-aos-delay="200">
                <h2><i class="fas fa-history"></i> Riwayat Analisis Terakhir</h2>
                
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th style="width: 10%;">ID</th>
                                <th style="width: 25%;">Tanggal Analisis</th>
                                <th style="width: 40%;">Nama Lahan</th>
                                <th style="width: 20%;">Rekomendasi Terbaik</th>
                                <th style="width: 15%;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($riwayat_result) > 0): ?>
                                <?php while ($row = mysqli_fetch_assoc($riwayat_result)): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['id_input']); ?></td>
                                    <td><?php echo date('d M Y H:i', strtotime($row['tanggal_input'])); ?></td>
                                    <td><strong><?php echo htmlspecialchars($row['nama_lahan']); ?></strong></td>
                                    <td>
                                        <span style="font-weight: 600; color: var(--primary-green);">
                                            <?php echo htmlspecialchars($row['rekomendasi_terbaik'] ?? 'N/A'); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="hasil_analisis.php?id=<?php echo $row['id_input']; ?>" class="btn btn-secondary" style="padding: 5px 10px;">Lihat Hasil</a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" style="text-align: center; color: var(--text-muted);">Belum ada riwayat analisis. Silakan mulai analisis pertama Anda!</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($total_analisis > 5): ?>
                    <div style="text-align: right; margin-top: 15px;">
                        <a href="riwayat_analisis.php" class="btn btn-secondary">Lihat Semua Riwayat (<?php echo $total_analisis; ?> data) <i class="fas fa-arrow-right"></i></a>
                    </div>
                <?php endif; ?>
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