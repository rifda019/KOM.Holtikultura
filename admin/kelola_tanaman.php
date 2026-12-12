<?php
session_start();
require_once '../koneksi.php';

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || $_SESSION['role'] !== 'admin') {
    header('Location: login.php'); 
    exit;
}
$nama_admin = $_SESSION['nama_lengkap'] ?? 'Administrator';
$message = '';
$error = '';

if (isset($_POST['tambah_tanaman'])) {
    $nama_tanaman = trim($_POST['nama_tanaman'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');

    if (empty($nama_tanaman)) {
        $error = "Nama tanaman tidak boleh kosong.";
    } else {
        $stmt_check = mysqli_prepare($conn, "SELECT id_tanaman FROM tanaman WHERE nama_tanaman = ?");
        mysqli_stmt_bind_param($stmt_check, 's', $nama_tanaman);
        mysqli_stmt_execute($stmt_check);
        mysqli_stmt_store_result($stmt_check);

        if (mysqli_stmt_num_rows($stmt_check) > 0) {
            $error = "Tanaman dengan nama '$nama_tanaman' sudah ada.";
        } else {
            $stmt_insert = mysqli_prepare($conn, "INSERT INTO tanaman (nama_tanaman, deskripsi) VALUES (?, ?)");
            mysqli_stmt_bind_param($stmt_insert, 'ss', $nama_tanaman, $deskripsi);
            
            if (mysqli_stmt_execute($stmt_insert)) {
                $message = "Tanaman **$nama_tanaman** berhasil ditambahkan.";
            } else {
                $error = "Gagal menambahkan tanaman: " . mysqli_error($conn);
            }
        }
    }
}

if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $id_tanaman = (int)$_GET['id'];

    mysqli_begin_transaction($conn);
    try {
        $stmt_delete_penilaian = mysqli_prepare($conn, "DELETE FROM penilaian WHERE id_tanaman = ?");
        mysqli_stmt_bind_param($stmt_delete_penilaian, 'i', $id_tanaman);
        mysqli_stmt_execute($stmt_delete_penilaian);

        $stmt_delete_hasil = mysqli_prepare($conn, "DELETE FROM hasil WHERE id_tanaman = ?");
        mysqli_stmt_bind_param($stmt_delete_hasil, 'i', $id_tanaman);
        mysqli_stmt_execute($stmt_delete_hasil);

        $stmt_delete_tanaman = mysqli_prepare($conn, "DELETE FROM tanaman WHERE id_tanaman = ?");
        mysqli_stmt_bind_param($stmt_delete_tanaman, 'i', $id_tanaman);
        
        if (mysqli_stmt_execute($stmt_delete_tanaman)) {
            mysqli_commit($conn);
            $message = "Tanaman dan data terkait berhasil dihapus.";
        } else {
            throw new Exception("Gagal menghapus tanaman utama.");
        }
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $error = "Gagal menghapus tanaman. Terjadi kesalahan: " . $e->getMessage();
    }
    header('Location: kelola_tanaman.php?msg=' . urlencode($message) . '&err=' . urlencode($error));
    exit;
}

$tanaman_query = "SELECT * FROM tanaman ORDER BY nama_tanaman ASC";
$tanaman_result = mysqli_query($conn, $tanaman_query);

if (isset($_GET['msg'])) {
    $message = htmlspecialchars($_GET['msg']);
}
if (isset($_GET['err'])) {
    $error = htmlspecialchars($_GET['err']);
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Tanaman - Admin</title>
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
                <li><a href="kelola_tanaman.php" class="active"><i class="fas fa-leaf"></i> Kelola Tanaman</a></li>
                <li><a href="kelola_kriteria.php"><i class="fas fa-balance-scale"></i> Kelola Kriteria</a></li>
                <li><a href="kelola_penilaian.php"><i class="fas fa-star"></i> Kelola Penilaian</a></li>
                <li><a href="data_analisis.php"><i class="fas fa-chart-bar"></i> Data Analisis</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <h1 data-aos="fade-down">🌳 Kelola Daftar Tanaman (Alternatif)</h1>
            <p style="color: var(--text-muted);">Tambahkan, edit, atau hapus daftar tanaman hortikultura yang akan dianalisis oleh sistem MOORA.</p>

            <?php if ($message): ?>
                <div class="card" style="background-color: #E8F5E9; border: 1px solid var(--primary-green); color: var(--text-dark);" data-aos="fade-in">
                    <i class="fas fa-check-circle"></i> <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="card" style="background-color: #FFEBEE; border: 1px solid #EF9A9A; color: #D32F2F;" data-aos="fade-in">
                    <i class="fas fa-times-circle"></i> ERROR: <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <div class="card" data-aos="fade-up">
                <h2>Tambah Tanaman Baru</h2>
                <form method="POST" action="kelola_tanaman.php" style="box-shadow: none; padding: 0;">
                    <label for="nama_tanaman">Nama Tanaman</label>
                    <input type="text" id="nama_tanaman" name="nama_tanaman" placeholder="Contoh: Cabai Merah Keriting" required>

                    <label for="deskripsi">Deskripsi Singkat</label><br>
                    <textarea id="deskripsi" name="deskripsi" style="width: 100%;" placeholder="Deskripsi singkat tanaman"></textarea><br>
                    <button type="submit" name="tambah_tanaman" class="btn btn-primary">Tambah Tanaman</button>
                </form>
            </div>

            <div class="card" data-aos="fade-up" data-aos-delay="100">
                <h2>Daftar <?php echo mysqli_num_rows($tanaman_result); ?> Tanaman Aktif</h2>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th style="width: 5%;">ID</th>
                                <th style="width: 30%;">Nama Tanaman</th>
                                <th style="width: 45%;">Deskripsi</th>
                                <th style="width: 20%;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($tanaman_result) > 0): ?>
                                <?php while ($row = mysqli_fetch_assoc($tanaman_result)): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['id_tanaman']); ?></td>
                                    <td><strong><?php echo htmlspecialchars($row['nama_tanaman']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($row['deskripsi'] ?? '-'); ?></td>
                                    <td>
                                        <a href="edit_tanaman.php?id=<?php echo $row['id_tanaman']; ?>" class="btn btn-secondary" style="padding: 12px 15px;">Edit</a>
                                        <a href="kelola_tanaman.php?action=delete&id=<?php echo $row['id_tanaman']; ?>" 
                                           class="btn btn-danger" 
                                           onclick="return confirm('PERINGATAN! Menghapus tanaman akan menghapus semua penilaian dan hasil analisis terkait. Lanjutkan?')">Hapus</a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" style="text-align: center;">Belum ada data tanaman yang dimasukkan.</td>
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