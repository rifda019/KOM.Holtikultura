<?php

session_start();
require_once '../koneksi.php'; 


if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || $_SESSION['role'] !== 'user') {
    header('Location: ../login.php'); 
    exit;
}
$nama_user = $_SESSION['nama_lengkap'] ?? 'Pengguna';
$error = '';

if (isset($_GET['error'])) {
    $error = htmlspecialchars($_GET['error']);
    if ($error === 'data_missing') {
        $error = 'Terjadi kesalahan: Data input tidak lengkap.';
    } else {
        $error = urldecode($_GET['error']);
    }
}

$kriteria_query = "SELECT id_kriteria, nama_kriteria, kode_kriteria, bobot FROM kriteria ORDER BY id_kriteria ASC";
$kriteria_result = mysqli_query($conn, $kriteria_query);
$kriteria_list = mysqli_fetch_all($kriteria_result, MYSQLI_ASSOC);

if (count($kriteria_list) == 0) {
    $error = "Data kriteria belum diatur oleh Administrator. Analisis tidak dapat dilakukan.";
}

$total_bobot = array_sum(array_column($kriteria_list, 'bobot'));

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Input Data Lahan - TumbuhanKu</title>
    <link href="style.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <link href="../style.css" rel="stylesheet">
</head>
<body>
    <div class="bg-particles" id="bg-particles"></div>

    <header>
        <nav>
            <div class="logo"><i class="fas fa-leaf"></i> <span>KOM.Holtikultura</span></div>
            <ul class="nav-menu">
                <li><span>Halo, <?php echo htmlspecialchars($nama_user); ?></span></li>
                <li><a href="dashboard_user.php" class="button-link" style="background: var(--secondary-green);"><i class="fas fa-chart-line"></i> Dashboard</a></li>
                <li><a href="../logout.php" class="button-link" style="background: #D32F2F;"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </nav>
    </header>

    <div class="main-content" style="padding-top: 100px; max-width: 800px; margin: 0 auto;">
        <h1 data-aos="fade-down">Masukkan Data Kriteria Lahan Anda</h1>
        <p style="color: var(--text-muted);">Isi semua data di bawah ini sesuai kondisi lahan yang akan dianalisis.</p>

        <?php if ($error): ?>
            <div class="card" style="background-color: #FFEBEE; border: 1px solid #EF9A9A; color: #D32F2F;" data-aos="fade-in">
                <i class="fas fa-times-circle"></i> ERROR: <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <div class="card" data-aos="fade-up">
            <h2>Detail Lahan & Kriteria</h2>
            
            <?php if (count($kriteria_list) > 0): ?>
                <form method="POST" action="proses_moora.php">
                <input type="hidden" name="id_user" value="<?php echo $_SESSION['id_user']; ?>">

                    <fieldset>
                        <legend><i class="fas fa-map-marker-alt"></i> Informasi Dasar Lahan</legend>
                        <label for="nama_lahan">Nama Lahan (Contoh: Kebun Timur)</label>
                        <input type="text" id="nama_lahan" name="nama_lahan" placeholder="Berikan nama untuk analisis ini" required>

                        <label for="lokasi">Lokasi Lahan</label>
                        <input type="text" id="lokasi" name="lokasi" placeholder="Contoh: Desa Suka Maju, Kab. ABC" required>

                        <label for="luas_lahan">Luas Lahan (Opsional, dalam Hektar)</label>
                        <input type="number" id="luas_lahan" name="luas_lahan" step="0.01" min="0" placeholder="Contoh: 1.5" value="0">
                    </fieldset>

                    <fieldset style="margin-top: 25px;">
                        <legend><i class="fas fa-thermometer-half"></i> Input Nilai Kriteria Lahan</legend>
                        <p style="font-style: italic; color: #777; margin-bottom: 20px;">Masukkan nilai numerik untuk setiap kriteria berikut:</p>
                        
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                            <?php foreach ($kriteria_list as $k): 
                                $tipe_info = $k['kode_kriteria'] == 'Benefit' ? 'Semakin Tinggi, Semakin Baik' : 'Semakin Rendah, Semakin Baik';
                                $tipe_color = $k['kode_kriteria'] == 'Benefit' ? 'var(--primary-green)' : '#FF9800';
                            ?>
                                <div>
                                    <label for="kriteria_<?php echo $k['id_kriteria']; ?>">
                                        <?php echo htmlspecialchars($k['nama_kriteria']); ?>
                                    </label>
                                    <input 
                                        type="number" 
                                        id="kriteria_<?php echo $k['id_kriteria']; ?>" 
                                        name="nilai_kriteria[<?php echo $k['id_kriteria']; ?>]" 
                                        placeholder="Masukkan nilai" 
                                        step="any" 
                                        required
                                    >
                                    <small style="display: block; color: <?php echo $tipe_color; ?>; margin-top: 5px;">
                                        Tipe: <?php echo $k['kode_kriteria']; ?> (<?php echo $tipe_info; ?>) | Bobot: <?php echo $k['bobot']; ?>%
                                    </small>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>

                    <button type="submit" class="btn btn-primary btn-large" style="width: 100%; margin-top: 30px;">
                        <i class="fas fa-calculator"></i> Proses Analisis MOORA
                    </button>
                </form>
            <?php else: ?>
                <p>Silakan hubungi administrator sistem.</p>
            <?php endif; ?>
        </div>
        
        <p style="text-align: center; margin-top: 20px;">
            <a href="dashboard_user.php"><i class="fas fa-arrow-left"></i> Kembali ke Dashboard</a>
        </p>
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