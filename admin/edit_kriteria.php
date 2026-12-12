<?php
session_start();
require_once '../koneksi.php'; 

$page_title = "Edit Data Kriteria - Admin";

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

$id_kriteria = $_GET['id'] ?? null;
$error = '';
$success = '';


if (!$id_kriteria || !is_numeric($id_kriteria)) {
    header('Location: kelola_kriteria.php?error=invalid_id');
    exit;
}

$stmt_get = mysqli_prepare($conn, "SELECT id_kriteria, nama_kriteria, bobot, kode_kriteria FROM kriteria WHERE id_kriteria = ?");
mysqli_stmt_bind_param($stmt_get, 'i', $id_kriteria);
mysqli_stmt_execute($stmt_get);
$result_get = mysqli_stmt_get_result($stmt_get);
$kriteria_data = mysqli_fetch_assoc($result_get);

if (!$kriteria_data) {
    header('Location: kelola_kriteria.php?error=kriteria_not_found');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_kriteria_baru = trim($_POST['nama_kriteria'] ?? '');
    $bobot_baru = (float)($_POST['bobot'] ?? 0);
    $tipe_baru = trim($_POST['tipe'] ?? '');
    $satuan_baru = trim($_POST['satuan'] ?? '');


    if (empty($nama_kriteria_baru) || empty($satuan_baru)) {
        $error = 'Nama kriteria dan Satuan tidak boleh kosong.';
    } elseif ($bobot_baru <= 0 || $bobot_baru > 100) {
        $error = 'Bobot harus antara 1 sampai 100.';
    } elseif (!in_array($tipe_baru, ['Benefit', 'Cost'])) {
        $error = 'Tipe kriteria tidak valid. Harus "Benefit" atau "Cost".';
    } else {
        $stmt_check = mysqli_prepare($conn, "SELECT id_kriteria FROM kriteria WHERE nama_kriteria = ? AND id_kriteria != ?");
        mysqli_stmt_bind_param($stmt_check, 'si', $nama_kriteria_baru, $id_kriteria);
        mysqli_stmt_execute($stmt_check);
        mysqli_stmt_store_result($stmt_check);

        if (mysqli_stmt_num_rows($stmt_check) > 0) {
            $error = 'Nama kriteria tersebut sudah ada di database.';
        } else {
            $stmt_update = mysqli_prepare($conn, "UPDATE kriteria SET nama_kriteria = ?, bobot = ?, kode_kriteria = ? WHERE id_kriteria = ?");
            mysqli_stmt_bind_param($stmt_update, 'sdssi', $nama_kriteria_baru, $bobot_baru, $tipe_baru, $satuan_baru, $id_kriteria);
            
            if (mysqli_stmt_execute($stmt_update)) {
                $success = 'Data kriteria berhasil diperbarui!';
                $kriteria_data['nama_kriteria'] = $nama_kriteria_baru;
                $kriteria_data['bobot'] = $bobot_baru;
                $kriteria_data['kode_kriteria'] = $tipe_baru;
            } else {
                $error = 'Gagal memperbarui data kriteria: ' . mysqli_error($conn);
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
        <h2><i class="fas fa-filter"></i> Edit Kriteria: <?php echo htmlspecialchars($kriteria_data['nama_kriteria']); ?></h2>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <form method="POST" action="edit_kriteria.php?id=<?php echo $kriteria_data['id_kriteria']; ?>" class="form-moora">
            
            <div class="form-group">
                <label for="nama_kriteria">Nama Kriteria</label>
                <input type="text" id="nama_kriteria" name="nama_kriteria" value="<?php echo htmlspecialchars($kriteria_data['nama_kriteria']); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="bobot">Bobot (%)</label>
                <input type="number" id="bobot" name="bobot" value="<?php echo htmlspecialchars($kriteria_data['bobot']); ?>" required min="1" max="100">
                <small>Bobot harus berupa persentase (1-100).</small>
            </div>
            
            <div class="form-group">
                <label for="tipe">Tipe Kriteria</label>
                <select id="tipe" name="tipe" required>
                    <option value="Benefit" <?php echo ($kriteria_data['kode_kriteria'] === 'Benefit') ? 'selected' : ''; ?>>Benefit (Makin besar makin baik)</option>
                    <option value="Cost" <?php echo ($kriteria_data['kode_kriteria'] === 'Cost') ? 'selected' : ''; ?>>Cost (Makin kecil makin baik)</option>
                </select>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan Perubahan</button>
                <a href="kelola_kriteria.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Kembali ke Daftar Kriteria</a>
            </div>
        </form>
    </div>
</body>
</html>