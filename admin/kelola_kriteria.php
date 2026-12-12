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

if (isset($_POST['tambah_kriteria'])) {
    $nama_kriteria = trim($_POST['nama_kriteria'] ?? '');
    $bobot = (int)($_POST['bobot'] ?? 0);
    $tipe = $_POST['tipe'] ?? ''; 

    if (empty($nama_kriteria) || empty($tipe) || $bobot <= 0) {
        $error = "Semua kolom harus diisi dengan benar.";
    } elseif ($tipe !== 'Benefit' && $tipe !== 'Cost') {
        $error = "Tipe kriteria harus 'Benefit' atau 'Cost'.";
    } else {
        $total_bobot_saat_ini_q = mysqli_query($conn, "SELECT SUM(bobot) AS total FROM kriteria");
        $total_bobot_saat_ini = mysqli_fetch_assoc($total_bobot_saat_ini_q)['total'] ?? 0;
        
        if (($total_bobot_saat_ini + $bobot) > 100) {
             $error = "Gagal. Total bobot kriteria akan melebihi 100%. Total bobot saat ini: {$total_bobot_saat_ini}%.";
        } else {
            $stmt_insert = mysqli_prepare($conn, "INSERT INTO kriteria (nama_kriteria, bobot, tipe) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($stmt_insert, 'sis', $nama_kriteria, $bobot, $tipe);
            
            if (mysqli_stmt_execute($stmt_insert)) {
                $message = "Kriteria **$nama_kriteria** berhasil ditambahkan dengan bobot **$bobot%**.";
            } else {
                $error = "Gagal menambahkan kriteria: " . mysqli_error($conn);
            }
        }
    }
}


if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $id_kriteria = (int)$_GET['id'];
    
    mysqli_begin_transaction($conn);
    try {
        $stmt_delete_penilaian = mysqli_prepare($conn, "DELETE FROM penilaian WHERE id_kriteria = ?");
        mysqli_stmt_bind_param($stmt_delete_penilaian, 'i', $id_kriteria);
        mysqli_stmt_execute($stmt_delete_penilaian);

        $stmt_delete_input_kriteria = mysqli_prepare($conn, "DELETE FROM input_kriteria_user WHERE id_kriteria = ?");
        mysqli_stmt_bind_param($stmt_delete_input_kriteria, 'i', $id_kriteria);
        mysqli_stmt_execute($stmt_delete_input_kriteria);

        $stmt_delete_kriteria = mysqli_prepare($conn, "DELETE FROM kriteria WHERE id_kriteria = ?");
        mysqli_stmt_bind_param($stmt_delete_kriteria, 'i', $id_kriteria);
        
        if (mysqli_stmt_execute($stmt_delete_kriteria)) {
            mysqli_commit($conn);
            $message = "Kriteria dan data terkait berhasil dihapus.";
        } else {
            throw new Exception("Gagal menghapus kriteria utama.");
        }
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $error = "Gagal menghapus kriteria. Terjadi kesalahan: " . $e->getMessage();
    }
    header('Location: kelola_kriteria.php?msg=' . urlencode($message) . '&err=' . urlencode($error));
    exit;
}

$kriteria_query = "SELECT * FROM kriteria ORDER BY id_kriteria ASC";
$kriteria_result = mysqli_query($conn, $kriteria_query);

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
    <title>Kelola Kriteria - Admin</title>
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
                <li><a href="kelola_kriteria.php" class="active"><i class="fas fa-balance-scale"></i> Kelola Kriteria</a></li>
                <li><a href="kelola_penilaian.php"><i class="fas fa-star"></i> Kelola Penilaian</a></li>
                <li><a href="data_analisis.php"><i class="fas fa-chart-bar"></i> Data Analisis</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <h1 data-aos="fade-down">⚖️ Kelola Kriteria MOORA</h1>
            <p style="color: var(--text-muted);">Atur nama, bobot (persentase), dan tipe (Benefit/Cost) untuk setiap kriteria yang digunakan dalam perhitungan.</p>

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
                <h2>Tambah Kriteria Baru</h2>
                <form method="POST" action="kelola_kriteria.php" style="box-shadow: none; padding: 0;">
                    <div style="display: grid; grid-template-columns: 2fr 1fr 1fr; gap: 20px;">
                        <div>
                            <label for="nama_kriteria">Nama Kriteria</label>
                            <input type="text" id="nama_kriteria" name="nama_kriteria" placeholder="Contoh: Kebutuhan Air" required>
                        </div>
                        <div>
                            <label for="bobot">Bobot (%)</label>
                            <input type="number" id="bobot" name="bobot" min="1" max="100" placeholder="1-100" required>
                        </div>
                        <div>
                            <label for="tipe">Tipe Kriteria</label>
                            <select id="tipe" name="tipe" required>
                                <option value="">-- Pilih Tipe --</option>
                                <option value="Benefit">Benefit (Semakin besar, semakin baik)</option>
                                <option value="Cost">Cost (Semakin kecil, semakin baik)</option>
                            </select>
                        </div>
                    </div>
                    <button type="submit" name="tambah_kriteria" class="btn btn-primary" style="margin-top: 15px;">Tambah Kriteria</button>
                </form>
            </div>

            <div class="card" data-aos="fade-up" data-aos-delay="100">
                <?php 
                    $total_bobot_q = mysqli_query($conn, "SELECT SUM(bobot) AS total FROM kriteria");
                    $total_bobot = mysqli_fetch_assoc($total_bobot_q)['total'] ?? 0;
                ?>
                <h2>Daftar Kriteria Aktif | Total Bobot: <span style="color: <?php echo $total_bobot == 100 ? 'var(--primary-green)' : '#D32F2F'; ?>; font-weight: 700;"><?php echo $total_bobot; ?>%</span></h2>
                
                <?php if ($total_bobot != 100): ?>
                    <p style="color: #D32F2F; font-style: italic;">⚠️ Peringatan: Total bobot harus 100% agar perhitungan MOORA akurat!</p>
                <?php endif; ?>

                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th style="width: 5%;">ID</th>
                                <th style="width: 45%;">Nama Kriteria</th>
                                <th style="width: 15%;">Bobot (W)</th>
                                <th style="width: 15%;">Tipe</th>
                                <th style="width: 20%;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($kriteria_result) > 0): ?>
                                <?php while ($row = mysqli_fetch_assoc($kriteria_result)): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['id_kriteria']); ?></td>
                                    <td><strong><?php echo htmlspecialchars($row['nama_kriteria']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($row['bobot']); ?>%</td>
                                    <td>
                                        <span style="font-weight: 600; color: <?php echo $row['kode_kriteria'] == 'Benefit' ? 'var(--primary-green)' : '#FF9800'; ?>">
                                            <?php echo htmlspecialchars($row['kode_kriteria']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="edit_kriteria.php?id=<?php echo $row['id_kriteria']; ?>" class="btn btn-secondary" style="padding: 12px 15px;">Edit</a>
                                        <a href="kelola_kriteria.php?action=delete&id=<?php echo $row['id_kriteria']; ?>" 
                                           class="btn btn-danger" 
                                           onclick="return confirm('PERINGATAN! Menghapus kriteria akan menghapus semua penilaian dan input user terkait. Lanjutkan?')">Hapus</a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" style="text-align: center;">Belum ada data kriteria yang dimasukkan.</td>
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