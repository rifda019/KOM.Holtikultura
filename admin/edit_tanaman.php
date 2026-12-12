<?php
session_start();
require_once '../koneksi.php';

$page_title = "Edit Data Tanaman - Admin";

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

$id_tanaman = $_GET['id'] ?? null;
$error = '';
$success = '';

if (!$id_tanaman || !is_numeric($id_tanaman)) {
    header('Location: kelola_tanaman.php?error=invalid_id');
    exit;
}

$stmt_get = mysqli_prepare($conn, "SELECT id_tanaman, nama_tanaman, deskripsi FROM tanaman WHERE id_tanaman = ?");
mysqli_stmt_bind_param($stmt_get, 'i', $id_tanaman);
mysqli_stmt_execute($stmt_get);
$result_get = mysqli_stmt_get_result($stmt_get);
$tanaman_data = mysqli_fetch_assoc($result_get);

if (!$tanaman_data) {
    header('Location: kelola_tanaman.php?error=tanaman_not_found');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_tanaman_baru = trim($_POST['nama_tanaman'] ?? '');
    $deskripsi_baru = trim($_POST['deskripsi'] ?? '');

    if (empty($nama_tanaman_baru)) {
        $error = 'Nama tanaman tidak boleh kosong.';
    } else {
        $stmt_check = mysqli_prepare($conn, "SELECT id_tanaman FROM tanaman WHERE nama_tanaman = ? AND id_tanaman != ?");
        mysqli_stmt_bind_param($stmt_check, 'si', $nama_tanaman_baru, $id_tanaman);
        mysqli_stmt_execute($stmt_check);
        mysqli_stmt_store_result($stmt_check);

        if (mysqli_stmt_num_rows($stmt_check) > 0) {
            $error = 'Nama tanaman tersebut sudah ada di database.';
        } else {
            $stmt_update = mysqli_prepare($conn, "UPDATE tanaman SET nama_tanaman = ?, deskripsi = ? WHERE id_tanaman = ?");
            mysqli_stmt_bind_param($stmt_update, 'ssi', $nama_tanaman_baru, $deskripsi_baru, $id_tanaman);
            
            if (mysqli_stmt_execute($stmt_update)) {
                $success = 'Data tanaman berhasil diperbarui!';
                $tanaman_data['nama_tanaman'] = $nama_tanaman_baru;
                $tanaman_data['deskripsi'] = $deskripsi_baru;
            } else {
                $error = 'Gagal memperbarui data tanaman: ' . mysqli_error($conn);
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
        <h2><i class="fas fa-seedling"></i> Edit Komoditas: <?php echo htmlspecialchars($tanaman_data['nama_tanaman']); ?></h2>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <form method="POST" action="edit_tanaman.php?id=<?php echo $tanaman_data['id_tanaman']; ?>" class="form-moora">
            
            <div class="form-group">
                <label for="nama_tanaman">Nama Komoditas</label>
                <input type="text" id="nama_tanaman" name="nama_tanaman" value="<?php echo htmlspecialchars($tanaman_data['nama_tanaman']); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="deskripsi">Deskripsi</label><br>
                <textarea id="deskripsi" name="deskripsi" rows="5" style=" width: 80%;"><?php echo htmlspecialchars($tanaman_data['deskripsi']); ?></textarea>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan Perubahan</button>
                <a href="kelola_tanaman.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Kembali ke Daftar Tanaman</a>
            </div>
        </form>
    </div>
</body>
</html>