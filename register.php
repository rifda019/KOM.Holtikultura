<?php

session_start();
require_once 'koneksi.php'; 

$page_title = "Daftar Akun Baru - TumbuhanKu";
$error = '';
$success = '';

if (isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true) {
    if ($_SESSION['role'] === 'admin') {
        header('Location: dashboard_admin.php');
    } else {
        header('Location: dashboard_user.php');
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $konfirmasi_password = $_POST['konfirmasi_password'] ?? '';
    $role = 'user'; 
    
    if (empty($nama_lengkap) || empty($username) || empty($password) || empty($konfirmasi_password)) {
        $error = 'Semua kolom harus diisi.';
    } elseif ($password !== $konfirmasi_password) {
        $error = 'Password dan konfirmasi password tidak cocok.';
    } elseif (strlen($password) < 6) {
        $error = 'Password harus minimal 6 karakter.';
    } else {
        $stmt_check = mysqli_prepare($conn, "SELECT id_user FROM users WHERE username = ?");
        mysqli_stmt_bind_param($stmt_check, 's', $username);
        mysqli_stmt_execute($stmt_check);
        mysqli_stmt_store_result($stmt_check);
        
        if (mysqli_stmt_num_rows($stmt_check) > 0) {
            $error = 'Username sudah digunakan. Silakan pilih username lain.';
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt_insert = mysqli_prepare($conn, "INSERT INTO users (nama_lengkap, username, password, role) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt_insert, 'ssss', $nama_lengkap, $username, $hashed_password, $role);
            
            if (mysqli_stmt_execute($stmt_insert)) {
                $success = 'Pendaftaran berhasil! Anda dapat login sekarang.';
                unset($nama_lengkap, $username);
            } else {
                $error = 'Terjadi kesalahan saat menyimpan data: ' . mysqli_error($conn);
            }
            mysqli_stmt_close($stmt_insert);
        }
        mysqli_stmt_close($stmt_check);
    }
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
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
</head>
<body>
    <div class="bg-particles" id="bg-particles"></div>

    <div class="auth-container">
        <div class="auth-box" data-aos="zoom-in" data-aos-duration="800">
            <div class="decorative-dot size-large" style="top: -20px; right: -20px;"></div>
            <div class="decorative-dot size-small" style="bottom: -10px; left: -10px;"></div>
            
            <div class="logo" style="justify-content: center; margin-bottom: 25px;">
                <i class="fas fa-leaf"></i> <span>Buat Akun Baru</span>
            </div>
            
            <?php if ($error): ?>
                <p class="error-message"><?php echo $error; ?></p>
            <?php endif; ?>

            <?php if ($success): ?>
                <div style="color: var(--primary-green); background-color: var(--background-light); border: 1px solid var(--secondary-green); padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                </div>
                <p><a href="login.php" class="btn btn-primary" style="padding: 10px 20px;">Lanjut ke Halaman Login</a></p>
            <?php else: ?>
                <form method="POST" action="register.php">
                    <label for="nama_lengkap" style="text-align: left; display: block; margin-bottom: 5px;">Nama Lengkap</label>
                    <input type="text" id="nama_lengkap" name="nama_lengkap" placeholder="Nama Anda" required value="<?php echo htmlspecialchars($nama_lengkap ?? ''); ?>">
                    
                    <label for="username" style="text-align: left; display: block; margin-bottom: 5px;">Username</label>
                    <input type="text" id="username" name="username" placeholder="Username unik (tanpa spasi)" required value="<?php echo htmlspecialchars($username ?? ''); ?>">
                    
                    <label for="password" style="text-align: left; display: block; margin-bottom: 5px;">Password</label>
                    <input type="password" id="password" name="password" placeholder="Minimal 6 karakter" required>
                    
                    <label for="konfirmasi_password" style="text-align: left; display: block; margin-bottom: 5px;">Konfirmasi Password</label>
                    <input type="password" id="konfirmasi_password" name="konfirmasi_password" placeholder="Ulangi password" required>
                    
                    <button type="submit" style="margin-top: 15px; border-radius: 7px; padding: 10px 20px; font-size: 18px; text-decoration: none; border-color: limegreen;"><b>Daftar Akun</b></button>
                </form>
            <?php endif; ?>
            
            <p style="margin-top: 20px;">Sudah punya akun? <a href="login.php">Masuk di sini</a></p>
            <p><a href="index.php"><i class="fas fa-arrow-left"></i> Kembali ke Beranda</a></p>
        </div>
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