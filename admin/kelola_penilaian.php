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

if (isset($_POST['simpan_penilaian'])) {
    $penilaian = $_POST['penilaian'] ?? []; 

    mysqli_begin_transaction($conn);
    $is_success = true;

    try {
       
        if (!mysqli_query($conn, "DELETE FROM penilaian")) {
            throw new Exception("Gagal menghapus data lama penilaian.");
        }

        $stmt_insert = mysqli_prepare($conn, "INSERT INTO penilaian (id_tanaman, id_kriteria, nilai) VALUES (?, ?, ?)");

        foreach ($penilaian as $id_tanaman => $kriteria_data) {
            foreach ($kriteria_data as $id_kriteria => $nilai) {
                $nilai_float = (float)$nilai;
                
                if ($nilai_float < 0) $nilai_float = 0; 
                
                mysqli_stmt_bind_param($stmt_insert, 'iid', $id_tanaman, $id_kriteria, $nilai_float);
                if (!mysqli_stmt_execute($stmt_insert)) {
                    throw new Exception("Gagal menyimpan nilai untuk Tanaman ID: $id_tanaman, Kriteria ID: $id_kriteria.");
                }
            }
        }

        mysqli_commit($conn);
        $message = "Matriks Penilaian berhasil diperbarui dan disimpan.";

    } catch (Exception $e) {
        mysqli_rollback($conn);
        $error = "Gagal menyimpan perubahan. Terjadi kesalahan: " . $e->getMessage();
    }
}

if (isset($_GET['msg'])) {
    $message = htmlspecialchars($_GET['msg']);
}
if (isset($_GET['err'])) {
    $error = htmlspecialchars($_GET['err']);
}

$tanaman_list_query = "SELECT id_tanaman, nama_tanaman FROM tanaman ORDER BY id_tanaman ASC";
$tanaman_list = mysqli_query($conn, $tanaman_list_query);

$kriteria_list_query = "SELECT id_kriteria, nama_kriteria, kode_kriteria FROM kriteria ORDER BY id_kriteria ASC";
$kriteria_list = mysqli_query($conn, $kriteria_list_query);
$kriteria_array = mysqli_fetch_all($kriteria_list, MYSQLI_ASSOC);
mysqli_data_seek($kriteria_list, 0); 

$penilaian_data = [];
$penilaian_result = mysqli_query($conn, "SELECT id_tanaman, id_kriteria, nilai FROM penilaian");

while($row = mysqli_fetch_assoc($penilaian_result)) {
    $penilaian_data[$row['id_tanaman']][$row['id_kriteria']] = $row['nilai'];
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Penilaian - Admin</title>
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
                <li><span>Halo,<?php echo htmlspecialchars($nama_admin); ?></span></li>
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
                <li><a href="kelola_penilaian.php" class="active"><i class="fas fa-star"></i> Kelola Penilaian</a></li>
                <li><a href="data_analisis.php"><i class="fas fa-chart-bar"></i> Data Analisis</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <h1 data-aos="fade-down">⭐ Kelola Matriks Penilaian (X)</h1>
            <p style="color: var(--text-muted);">Isi nilai/bobot kecocokan setiap tanaman (Alternatif) terhadap setiap kriteria (Matriks Keputusan).</p>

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
                <h2>Input Matriks Penilaian (Nilai Xij)</h2>
                
                <?php if (mysqli_num_rows($tanaman_list) == 0 || count($kriteria_array) == 0): ?>
                    <p class="error-message">⚠️ Data Master Belum Lengkap! Anda harus memiliki minimal satu Tanaman dan satu Kriteria sebelum mengisi matriks penilaian.</p>
                <?php else: ?>
                    <p style="font-style: italic; color: #777;">Masukkan nilai numerik yang mewakili kecocokan (Contoh: Skala 1-5 atau nilai real seperti pH, Suhu).</p>
                    
                    <div class="table-responsive">
                        <form method="POST" action="kelola_penilaian.php"> 
                            <table>
                                <thead>
                                    <tr>
                                        <th style="min-width: 150px;">Tanaman (Alternatif)</th>
                                        <?php 
                                        foreach ($kriteria_array as $k): 
                                            $tipe_label = $k['kode_kriteria'] == 'Benefit' ? 'B' : 'C';
                                        ?>
                                            <th title="<?php echo htmlspecialchars($k['nama_kriteria']) . ' (Tipe: ' . $k['kode_kriteria'] . ')'; ?>" style="min-width: 80px; text-align: center;">
                                                <?php echo "K".$k['id_kriteria']; ?><br>(<?php echo $tipe_label; ?>)
                                            </th>
                                        <?php endforeach; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    mysqli_data_seek($tanaman_list, 0); 
                                    while ($t = mysqli_fetch_assoc($tanaman_list)): 
                                    ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($t['nama_tanaman']); ?></strong></td>
                                            <?php 
                                            foreach ($kriteria_array as $k): 
                                                $nilai_saat_ini = $penilaian_data[$t['id_tanaman']][$k['id_kriteria']] ?? 0;
                                            ?>
                                                <td>
                                                    <input 
                                                        type="number" 
                                                        name="penilaian[<?php echo $t['id_tanaman']; ?>][<?php echo $k['id_kriteria']; ?>]" 
                                                        value="<?php echo $nilai_saat_ini; ?>" 
                                                        step="any" 
                                                        min="0" 
                                                        style="width: 70px; text-align: center; padding: 5px; box-shadow: none;"
                                                        required
                                                    />
                                                </td>
                                            <?php endforeach; ?>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                            <div style="text-align: right; margin-top: 25px;">
                                <button type="submit" name="simpan_penilaian" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Simpan Semua Matriks
                                </button>
                            </div>
                        </form>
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