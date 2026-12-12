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

if (isset($_POST['tambah_user'])) {
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'user';

    if (empty($nama_lengkap) || empty($username) || empty($password)) {
        $error = "Semua kolom harus diisi.";
    } elseif (strlen($password) < 6) {
        $error = "Password minimal 6 karakter.";
    } elseif ($role !== 'admin' && $role !== 'user') {
        $error = "Role tidak valid.";
    } else {
        $stmt_check = mysqli_prepare($conn, "SELECT id_user FROM users WHERE username = ?");
        mysqli_stmt_bind_param($stmt_check, 's', $username);
        mysqli_stmt_execute($stmt_check);
        mysqli_stmt_store_result($stmt_check);

        if (mysqli_stmt_num_rows($stmt_check) > 0) {
            $error = "Username '$username' sudah terdaftar.";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt_insert = mysqli_prepare($conn, "INSERT INTO users (nama_lengkap, username, password, role) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt_insert, 'ssss', $nama_lengkap, $username, $hashed_password, $role);
            
            if (mysqli_stmt_execute($stmt_insert)) {
                $message = "Akun $username ($role) berhasil ditambahkan.";
            } else {
                $error = "Gagal menambahkan akun: " . mysqli_error($conn);
            }
        }
    }
}

if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $id_user = (int)$_GET['id'];
    $current_admin_id = $_SESSION['id_user'];
    
    if ($id_user == $current_admin_id) {
        $error = "Anda tidak dapat menghapus akun Anda sendiri.";
    } else {
        mysqli_begin_transaction($conn);
        try {
            $input_ids_q = mysqli_query($conn, "SELECT id_input FROM input WHERE id_user = $id_user");
            $input_ids = [];
            while ($r = mysqli_fetch_assoc($input_ids_q)) {
                $input_ids[] = $r['id_input'];
            }

            if (!empty($input_ids)) {
                $ids_str = implode(',', $input_ids);
                mysqli_query($conn, "DELETE FROM hasil WHERE id_input IN ($ids_str)");
                mysqli_query($conn, "DELETE FROM input_kriteria_user WHERE id_input IN ($ids_str)");
            }
            
            $stmt_delete_input = mysqli_prepare($conn, "DELETE FROM input WHERE id_user = ?");
            mysqli_stmt_bind_param($stmt_delete_input, 'i', $id_user);
            mysqli_stmt_execute($stmt_delete_input);

            $stmt_delete_user = mysqli_prepare($conn, "DELETE FROM users WHERE id_user = ?");
            mysqli_stmt_bind_param($stmt_delete_user, 'i', $id_user);
            
            if (mysqli_stmt_execute($stmt_delete_user)) {
                mysqli_commit($conn);
                $message = "Akun pengguna dan semua data analisisnya berhasil dihapus.";
            } else {
                throw new Exception("Gagal menghapus akun pengguna utama.");
            }
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $error = "Gagal menghapus akun. Terjadi kesalahan: " . $e->getMessage();
        }
    }
    header('Location: kelola_users.php?msg=' . urlencode($message) . '&err=' . urlencode($error));
    exit;
}

$users_query = "SELECT id_user, nama_lengkap, username, role FROM users ORDER BY role ASC, nama_lengkap ASC";
$users_result = mysqli_query($conn, $users_query);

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
    <title>Kelola Pengguna - Admin</title>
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
                <li><a href="kelola_users.php" class="active"><i class="fas fa-users"></i> Kelola User</a></li> 
                <li><a href="kelola_tanaman.php"><i class="fas fa-leaf"></i> Kelola Tanaman</a></li>
                <li><a href="kelola_kriteria.php"><i class="fas fa-balance-scale"></i> Kelola Kriteria</a></li>
                <li><a href="kelola_penilaian.php"><i class="fas fa-star"></i> Kelola Penilaian</a></li>
                <li><a href="data_analisis.php"><i class="fas fa-chart-bar"></i> Data Analisis</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <h1 data-aos="fade-down">👥 Kelola Pengguna Sistem</h1>
            <p style="color: var(--text-muted);">Manajemen akun Administrator dan User (pengguna biasa).</p>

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
                <h2>Tambah Akun Baru</h2>
                <form method="POST" action="kelola_users.php" style="box-shadow: none; padding: 0;">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                        <div>
                            <label for="nama_lengkap">Nama Lengkap</label>
                            <input type="text" id="nama_lengkap" name="nama_lengkap" placeholder="Nama Lengkap Pengguna" required>
                        </div>
                        <div>
                            <label for="username">Username</label>
                            <input type="text" id="username" name="username" placeholder="Username login" required>
                        </div>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 15px;">
                        <div>
                            <label for="password">Password</label>
                            <input type="password" id="password" name="password" placeholder="Minimal 6 karakter" required>
                        </div>
                        <div>
                            <label for="role">Role</label>
                            <select id="role" name="role" required>
                                <option value="user">User (Pengguna Analisis)</option>
                                <option value="admin">Admin (Pengelola Sistem)</option>
                            </select>
                        </div>
                    </div>

                    <button type="submit" name="tambah_user" class="btn btn-primary" style="margin-top: 20px;">Tambah Akun</button>
                </form>
            </div>

            <div class="card" data-aos="fade-up" data-aos-delay="100">
                <h2>Daftar Semua Pengguna (<?php echo mysqli_num_rows($users_result); ?> Akun)</h2>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th style="width: 5%;">ID</th>
                                <th style="width: 30%;">Nama Lengkap</th>
                                <th style="width: 20%;">Username</th>
                                <th style="width: 15%;">Role</th>
                                <th style="width: 30%;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($users_result) > 0): ?>
                                <?php while ($row = mysqli_fetch_assoc($users_result)): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['id_user']); ?></td>
                                    <td><strong><?php echo htmlspecialchars($row['nama_lengkap']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($row['username']); ?></td>
                                    <td>
                                        <span style="font-weight: 600; color: <?php echo $row['role'] == 'admin' ? '#D32F2F' : 'var(--primary-green)'; ?>">
                                            <?php echo strtoupper(htmlspecialchars($row['role'])); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($row['id_user'] != $_SESSION['id_user']): ?>
                                            <a href="edit_user.php?id=<?php echo $row['id_user']; ?>" class="btn btn-secondary" style="padding: 5px 10px;">Edit</a>
                                            <a href="kelola_users.php?action=delete&id=<?php echo $row['id_user']; ?>" 
                                               class="btn btn-danger" 
                                               style="padding: 5px 10px;"
                                               onclick="return confirm('PERINGATAN! Menghapus akun ini akan menghapus semua data input dan hasil analisis terkait. Lanjutkan?')">Hapus</a>
                                        <?php else: ?>
                                            <span style="color: var(--text-muted); font-style: italic;">Akun Anda</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" style="text-align: center;">Tidak ada pengguna terdaftar (Hanya Anda).</td>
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