<?php
session_start();
require_once '../koneksi.php';

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || $_SESSION['role'] !== 'admin') {
    header('Location: login.php'); 
    exit;
}
$nama_admin = $_SESSION['nama_lengkap'] ?? 'Administrator';

$analisis_query = "
    SELECT i.id_input, i.tanggal_input, i.nama_lahan, i.lokasi, i.luas_lahan,u.nama_lengkap AS nama_user,
        (
            SELECT t.nama_tanaman 
            FROM hasil_moora h 
            JOIN tanaman t ON h.id_tanaman = t.id_tanaman
            WHERE h.id_input = i.id_input 
            ORDER BY h.ranking ASC 
            LIMIT 1
        ) AS rekomendasi_terbaik
    FROM input_lahan i
    JOIN users u ON i.id_user = u.id_user
    ORDER BY i.tanggal_input DESC
";

$analisis_result = mysqli_query($conn, $analisis_query);

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Analisis - Admin</title>
    <link href="style.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <link href="../style.css" rel="stylesheet">
</head>
<body>
    <div class="bg-particles" id="bg-particles"></div>

    <header>
        <nav>
            <div class="logo"><i class="fas fa-seedling"></i> <span>KOM.Holtikultura</span></div>
            <ul class="nav-menu">
                <li><span>Halo, <?php echo htmlspecialchars($nama_admin); ?></span></li>
                <li><a href="../logout.php" class="button-link" style="background: #D32F2F;"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </nav>
    </header>

    <div class="dashboard-wrapper">
        <aside class="sidebar">
            <ul class="sidebar-menu">
                <li><a href="dashboard_admin.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="kelola_users.php"><i class="fas fa-users"></i> Kelola User</a></li> 
                <li><a href="kelola_tanaman.php"><i class="fas fa-leaf"></i> Kelola Tanaman</a></li>
                <li><a href="kelola_kriteria.php"><i class="fas fa-balance-scale"></i> Kelola Kriteria</a></li>
                <li><a href="kelola_penilaian.php"><i class="fas fa-star"></i> Kelola Penilaian</a></li>
                <li><a href="data_analisis.php" class="active"><i class="fas fa-chart-bar"></i> Data Analisis</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <h1 data-aos="fade-down">📊 Data Riwayat Analisis Pengguna</h1>
            <p style="color: var(--text-muted);">Tinjauan lengkap semua input data lahan dan rekomendasi hasil perhitungan MOORA dari pengguna.</p>

            <div class="card" data-aos="fade-up">
                <h2>Total Analisis: <?php echo mysqli_num_rows($analisis_result); ?></h2>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th style="width: 5%;">ID</th>
                                <th style="width: 15%;">Tanggal</th>
                                <th style="width: 25%;">Nama Lahan/Lokasi</th>
                                <th style="width: 20%;">Diajukan Oleh</th>
                                <th style="width: 20%;">Rekomendasi Terbaik</th>
                                <th style="width: 15%;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($analisis_result) > 0): ?>
                                <?php while ($row = mysqli_fetch_assoc($analisis_result)): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['id_input']); ?></td>
                                    <td><?php echo date('d M Y', strtotime($row['tanggal_input'])); ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($row['nama_lahan']); ?></strong>
                                        <br><small style="color: var(--text-muted);"><?php echo htmlspecialchars($row['lokasi']); ?></small>
                                    </td>
                                    <td><?php echo htmlspecialchars($row['nama_user']); ?></td>
                                    <td>
                                        <span style="font-weight: 600; color: var(--primary-green);">
                                            <?php echo htmlspecialchars($row['rekomendasi_terbaik'] ?? 'N/A'); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="detail_analisis.php?id=<?php echo $row['id_input']; ?>" class="btn btn-primary" style="padding: 5px 10px;">Detail</a>
                                        </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" style="text-align: center;">Tidak ada data analisis yang tercatat.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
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