<?php
session_start();
require_once '../koneksi.php'; 
$page_title = "Edit Data Pengguna - Admin";

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

$id_user = $_GET['id'] ?? null;
$error = '';
$success = '';

if (!$id_user || !is_numeric($id_user)) {
    header('Location: kelola_users.php?error=invalid_id');
    exit;
}

$stmt_get = mysqli_prepare($conn, "SELECT id_user, username, nama_lengkap, role FROM users WHERE id_user = ?");
mysqli_stmt_bind_param($stmt_get, 'i', $id_user);
mysqli_stmt_execute($stmt_get);
$result_get = mysqli_stmt_get_result($stmt_get);
$user_data = mysqli_fetch_assoc($result_get);

if (!$user_data) {
    header('Location: kelola_users.php?error=user_not_found');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_lengkap_baru = trim($_POST['nama_lengkap'] ?? '');
    $role_baru = trim($_POST['role'] ?? '');
    $password_baru = trim($_POST['password_baru'] ?? ''); 

    if (!in_array($role_baru, ['admin', 'user'])) {
        $error = 'Role tidak valid.';
    } elseif (empty($nama_lengkap_baru)) {
        $error = 'Nama lengkap tidak boleh kosong.';
    } else {
        $update_password_query = '';
        $bind_types = 'ssi'; 

        if (!empty($password_baru)) {
            $hashed_password = password_hash($password_baru, PASSWORD_DEFAULT);
            $update_password_query = ", password = ?";
            $bind_types = 'sss'; 
            $bind_values = [$hashed_password, $nama_lengkap_baru, $role_baru, $id_user];

            $bind_types = 'sssi';
            $stmt_update = mysqli_prepare($conn, "UPDATE users SET nama_lengkap = ?, role = ?, password = ? WHERE id_user = ?");
            if (!mysqli_stmt_bind_param($stmt_update, $bind_types, $nama_lengkap_baru, $role_baru, $hashed_password, $id_user)) {
                $error = "Binding Gagal (dengan password): " . mysqli_error($conn);
            }
        } else {
            $bind_types = 'ssi'; 
            $stmt_update = mysqli_prepare($conn, "UPDATE users SET nama_lengkap = ?, role = ? WHERE id_user = ?");
            if (!mysqli_stmt_bind_param($stmt_update, $bind_types, $nama_lengkap_baru, $role_baru, $id_user)) {
                $error = "Binding Gagal (tanpa password): " . mysqli_error($conn);
            }
        }
        
        if (empty($error)) {
             if (mysqli_stmt_execute($stmt_update)) {
                $success = 'Data pengguna berhasil diperbarui!';
                $user_data['nama_lengkap'] = $nama_lengkap_baru;
                $user_data['role'] = $role_baru;
            } else {
                $error = 'Gagal memperbarui data pengguna: ' . mysqli_error($conn);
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
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <link href="../style.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    </head>
<body>
    <div class="container-admin">
        <h2><i class="fas fa-user-edit"></i> Edit Pengguna: <?php echo htmlspecialchars($user_data['username']); ?></h2>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <form method="POST" action="edit_user.php?id=<?php echo $user_data['id_user']; ?>" class="form-moora">
            
            <div class="form-group">
                <label for="username">Username</label><br>
                <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($user_data['username']); ?>" disabled><br>
                <small>Username tidak dapat diubah.</small><br><br>
            </div>
            
            <div class="form-group">
                <label for="nama_lengkap">Nama Lengkap</label><br>
                <input type="text" id="nama_lengkap" name="nama_lengkap" value="<?php echo htmlspecialchars($user_data['nama_lengkap']); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="role">Role</label><br>
                <select id="role" name="role" required>
                    <option value="admin" <?php echo ($user_data['role'] === 'admin') ? 'selected' : ''; ?>>Admin</option>
                    <option value="user" <?php echo ($user_data['role'] === 'user') ? 'selected' : ''; ?>>User</option>
                </select>
            </div>
            
            <hr>
            
            <div class="form-group">
                <label for="password_baru">Reset Password (Kosongkan jika tidak ingin diubah)</label>
                <input type="password" id="password_baru" name="password_baru" placeholder="Masukkan password baru"><br>
                <small>Password akan dihash secara otomatis.</small><br><br>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan Perubahan</button>
                <a href="kelola_users.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Kembali ke Daftar User</a>
            </div>
        </form>
    </div>
</body>
</html>