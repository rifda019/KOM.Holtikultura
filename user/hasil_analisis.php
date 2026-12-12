<?php
session_start();
require_once '../koneksi.php'; 

$page_title = "Hasil Analisis Tanaman Terbaik";

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: ../login.php');
    exit;
}

$id_input = $_GET['id'] ?? null;

if (!$id_input || !is_numeric($id_input)) {
    header('Location: riwayat_analisis.php?error=invalid_id');
    exit;
}

$query_input = "SELECT * FROM input_lahan WHERE id_input = ? AND id_user = ?";
$stmt_input = mysqli_prepare($conn, $query_input);
mysqli_stmt_bind_param($stmt_input, 'ii', $id_input, $_SESSION['id_user']);
mysqli_stmt_execute($stmt_input);
$input_result = mysqli_stmt_get_result($stmt_input);
$input_data = mysqli_fetch_assoc($input_result);

if (!$input_data) {
    die("Data analisis tidak ditemukan atau Anda tidak memiliki akses.");
}

$query_hasil = "
    SELECT 
        h.peringkat, 
        t.nama_tanaman, 
        h.nilai_y, 
        h.selisih_y
    FROM 
        hasil h
    JOIN 
        tanaman t ON h.id_tanaman = t.id_tanaman
    WHERE 
        h.id_input = ?
    ORDER BY 
        h.peringkat ASC
";

$stmt_hasil = mysqli_prepare($conn, $query_hasil);
mysqli_stmt_bind_param($stmt_hasil, 'i', $id_input);
mysqli_stmt_execute($stmt_hasil);
$hasil_result = mysqli_stmt_get_result($stmt_hasil);
$ranking_list = mysqli_fetch_all($hasil_result, MYSQLI_ASSOC);

$rekomendasi_terbaik = $ranking_list[0]['nama_tanaman'] ?? 'Tidak ditemukan';

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <link href="../style.css" rel="stylesheet">
    </head>
<body>
    
    <div class="content-container">
        <h2><i class="fas fa-chart-bar"></i> Hasil Analisis MOORA</h2>
        
        <div class="card mb-4">
            <div class="card-header">Detail Analisis</div>
            <div class="card-body">
                <p><strong>Nama Lahan:</strong> <?php echo htmlspecialchars($input_data['nama_lahan']); ?></p>
                <p><strong>Lokasi:</strong> <?php echo htmlspecialchars($input_data['lokasi']); ?></p>
                <p><strong>Tanggal Analisis:</strong> <?php echo date('d M Y H:i:s', strtotime($input_data['tanggal_input'])); ?></p>
                <div class="alert alert-success mt-3">
                    <h3><i class="fas fa-trophy"></i> Rekomendasi Tanaman Terbaik: <?php echo htmlspecialchars($rekomendasi_terbaik); ?></h3>
                    <p>Tanaman ini memiliki nilai kedekatan MOORA (Selisih Y) paling mendekati nilai MOORA Lahan Anda.</p>
                </div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header">Tabel Ranking Tanaman (Top <?php echo count($ranking_list); ?>)</div>
            <div class="card-body">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Peringkat</th>
                            <th>Nama Tanaman</th>
                            <th>Nilai Y (Tanaman)</th>
                            <th>Selisih Y (Kedekatan)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ranking_list as $rank): ?>
                            <tr class="<?php echo ($rank['peringkat'] == 1) ? 'highlight-row' : ''; ?>">
                                <td><?php echo htmlspecialchars($rank['peringkat']); ?></td>
                                <td><?php echo htmlspecialchars($rank['nama_tanaman']); ?></td>
                                <td><?php echo number_format($rank['nilai_y'], 5); ?></td>
                                <td><?php echo number_format(abs($rank['selisih_y']), 5); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <a href="riwayat_analisis.php" class="btn btn-primary"><i class="fas fa-list"></i> Lihat Riwayat Analisis</a>
    </div>
</body>
</html>