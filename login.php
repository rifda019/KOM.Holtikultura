<?php
session_start();
require_once 'koneksi.php'; 

$page_title = "Login";
$error = '';
$username = '';

if (isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true && isset($_SESSION['role'])) {
    if ($_SESSION['role'] === 'admin') {
        header('Location: admin/dashboard_admin.php'); 
    } else {
        header('Location: user/dashboard_user.php'); 
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($username) || empty($password)) {
        $error = 'Username dan password harus diisi.';
    } else {
 
        if (!isset($conn) || !$conn) {
             $error = "Gagal terhubung ke database. Periksa file koneksi.php.";
        } 
        
        if ($username === 'mutia' && $password === '110110') {
            $_SESSION['loggedin'] = true;
            $_SESSION['id_user'] = 1; 
            $_SESSION['username'] = 'mutia';
            $_SESSION['nama_lengkap'] = 'Mutia Awalul';
            $_SESSION['role'] = 'admin';
            header('Location: admin/dashboard_admin.php');
            exit;
        }
        if ($username === 'mely' && $password === '220220') {
            $_SESSION['loggedin'] = true;
            $_SESSION['id_user'] = 2; 
            $_SESSION['username'] = 'mely';
            $_SESSION['nama_lengkap'] = 'Mely Susantika';
            $_SESSION['role'] = 'user';
            header('Location: user/dashboard_user.php');
            exit;
        }
        if ($username === 'alif' && $password === '330330') {
            $_SESSION['loggedin'] = true;
            $_SESSION['id_user'] = 3; 
            $_SESSION['username'] = 'alif';
            $_SESSION['nama_lengkap'] = 'Alif Baiatur';
            $_SESSION['role'] = 'admin';
            header('Location: admin/dashboard_admin.php');
            exit;
        }
        if ($username === 'rifda' && $password === '440440') {
            $_SESSION['loggedin'] = true;
            $_SESSION['id_user'] = 4; 
            $_SESSION['username'] = 'rifda';
            $_SESSION['nama_lengkap'] = 'Rifda Nahariyah';
            $_SESSION['role'] = 'user';
            header('Location: user/dashboard_user.php');
            exit;
        }
        if ($username === 'zuhroh' && $password === '550550') {
            $_SESSION['loggedin'] = true;
            $_SESSION['id_user'] = 5; 
            $_SESSION['username'] = 'zuhroh';
            $_SESSION['nama_lengkap'] = 'Zuhroh MM';
            $_SESSION['role'] = 'user';
            header('Location: user/dashboard_user.php');
            exit;
        }
        
        
        if (isset($conn) && $conn) {
            
             $stmt = mysqli_prepare($conn, "
                SELECT id_user, username, password, nama_lengkap, role
                FROM users 
                WHERE username = ?
                LIMIT 1
            ");
            

            if (!$stmt) {
                die("Query Preparation Error: " . mysqli_error($conn)); 
            }

            mysqli_stmt_bind_param($stmt, 's', $username);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);

            if ($result && mysqli_num_rows($result) === 1) {
                $user = mysqli_fetch_assoc($result);

                if (password_verify($password, $user['password'])) {

                    $_SESSION['loggedin'] = true;
                    $_SESSION['id_user'] = $user['id_user'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
                    $_SESSION['role'] = $user['role'];

                    if ($user['role'] === 'admin') {
                        header('Location: admin/dashboard_admin.php'); 
                    } else {
                        header('Location: user/dashboard_user.php'); 
                    }
                    exit;

                } else {
                    $error = 'Username atau password salah!';
                }
            } else {
                $error = 'Username atau password salah!';
            }
        } 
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
                <i class="fas fa-leaf"></i> <span>Login</span>
            </div>
            
            <?php if ($error): ?>
                <p class="error-message"><?php echo $error; ?></p>
            <?php endif; ?>
            
            <form method="POST" action="login.php">
                <label for="username" style="text-align: left; display: block; margin-bottom: 5px;">Username</label>
                <input type="text" id="username" name="username" placeholder="Masukkan username" required value="<?php echo htmlspecialchars($username ?? ''); ?>">
                
                <label for="password" style="text-align: left; display: block; margin-bottom: 5px;">Password</label>
                <input type="password" id="password" name="password" placeholder="Masukkan password" required>
                
                <button type="submit" style="margin-top: 15px; border-radius: 7px; padding: 10px 20px; font-size: 18px; text-decoration: none; border-color: limegreen;"><b>Masuk</b></button>
            </form>
            
            <p>Belum punya akun? <a href="register.php">Daftar di sini</a></p>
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
