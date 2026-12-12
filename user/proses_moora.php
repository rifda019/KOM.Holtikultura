<?php

session_start();
require_once '../koneksi.php'; 


if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || $_SESSION['role'] !== 'user') {
    header('Location: ../login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['nilai_kriteria'])) {
    header('Location: input_lahan.php?error=data_missing');
    exit;
}

$user_id = $_SESSION['id_user'];
$nama_lahan = $_POST['nama_lahan'] ?? 'Lahan Baru';
$lokasi = $_POST['lokasi'] ?? '';
$luas_lahan = $_POST['luas_lahan'] ?? 0;
$input_kriteria_user = $_POST['nilai_kriteria']; 

mysqli_begin_transaction($conn);
$is_success = true;

try {
    $stmt_input = mysqli_prepare($conn, "INSERT INTO input_lahan (id_user, tanggal_input, nama_lahan, lokasi, luas_lahan) VALUES (?, NOW(), ?, ?, ?)");
    
    if (!mysqli_stmt_bind_param($stmt_input, 'issd', $user_id, $nama_lahan, $lokasi, $luas_lahan)) {
    throw new Exception("Binding Gagal: " . mysqli_stmt_error($stmt_input));
    }
    
    mysqli_stmt_execute($stmt_input);
    $id_input_baru = mysqli_insert_id($conn);

    if (!$id_input_baru) {
        throw new Exception("Gagal menyimpan data input utama.");
    }

    $stmt_kriteria_user = mysqli_prepare($conn, "INSERT INTO input_kriteria_user (id_input, id_kriteria, nilai_input) VALUES (?, ?, ?)");
    foreach ($input_kriteria_user as $id_kriteria => $nilai) {
        mysqli_stmt_bind_param($stmt_kriteria_user, 'iid', $id_input_baru, $id_kriteria, $nilai);
        if (!mysqli_stmt_execute($stmt_kriteria_user)) {
            throw new Exception("Gagal menyimpan nilai kriteria user.");
        }
    }

    $kriteria_query = "SELECT id_kriteria, bobot, kode_kriteria FROM kriteria ORDER BY id_kriteria ASC";
    $kriteria_result = mysqli_query($conn, $kriteria_query);
    $kriteria = [];
    $sum_bobot_kuadrat = 0; 
    while ($row = mysqli_fetch_assoc($kriteria_result)) {
        $kriteria[$row['id_kriteria']] = [
            'bobot' => $row['bobot'] / 100, 
            'kode_kriteria' => $row['kode_kriteria'] 
        ];
    }

    $tanaman_query = "SELECT id_tanaman, nama_tanaman FROM tanaman ORDER BY id_tanaman ASC";
    $tanaman_result = mysqli_query($conn, $tanaman_query);
    $alternatif = mysqli_fetch_all($tanaman_result, MYSQLI_ASSOC);

    $X = []; 
    $id_alternatif = []; 

    $penilaian_query = "SELECT p.id_tanaman, p.id_kriteria, p.nilai FROM penilaian p";
    $penilaian_result = mysqli_query($conn, $penilaian_query);

    foreach ($alternatif as $alt) {
        $id_alternatif[] = $alt['id_tanaman'];
    }
    
    while ($row = mysqli_fetch_assoc($penilaian_result)) {
        $X[$row['id_tanaman']][$row['id_kriteria']] = $row['nilai'];
    }


    $id_alternatif_user = 'U'.$id_input_baru; 
    $id_alternatif[] = $id_alternatif_user;

    foreach ($input_kriteria_user as $id_kriteria => $nilai) {
        $X[$id_alternatif_user][$id_kriteria] = $nilai;
    }

    $R = []; 
    $R_kuadrat = []; 
    $V = []; 
    $Y = []; 
    
    $alternatif_ids = array_keys($X);
    $kriteria_ids = array_keys($kriteria);

    foreach ($kriteria_ids as $k_id) {
        $sum_kuadrat = 0;
        foreach ($alternatif_ids as $alt_id) {
            $sum_kuadrat += pow($X[$alt_id][$k_id], 2);
        }
        $R_kuadrat[$k_id] = sqrt($sum_kuadrat);
    }

    foreach ($alternatif_ids as $alt_id) {
        foreach ($kriteria_ids as $k_id) {
            if ($R_kuadrat[$k_id] != 0) {
                $R[$alt_id][$k_id] = $X[$alt_id][$k_id] / $R_kuadrat[$k_id];
            } else {
                 $R[$alt_id][$k_id] = 0; 
            }
        }
    }

    foreach ($alternatif_ids as $alt_id) {
        foreach ($kriteria_ids as $k_id) {
            $V[$alt_id][$k_id] = $R[$alt_id][$k_id] * $kriteria[$k_id]['bobot'];
        }
    }

    foreach ($alternatif_ids as $alt_id) {
        $sum_benefit = 0;
        $sum_cost = 0;
        
        foreach ($kriteria_ids as $k_id) {
            if ($kriteria[$k_id]['kode_kriteria'] == 'Benefit') {
                $sum_benefit += $V[$alt_id][$k_id];
            } else {
                $sum_cost += $V[$alt_id][$k_id];
            }
        }
        
        $Y[$alt_id] = $sum_benefit - $sum_cost;
    }

    $nilai_y_user = $Y[$id_alternatif_user];

    $ranking_tanaman = [];
    foreach ($alternatif_ids as $alt_id) {
        if ($alt_id !== $id_alternatif_user) {
            $ranking_tanaman[$alt_id] = [
                'id_tanaman' => $alt_id,
                'nilai_y' => $Y[$alt_id],
                'selisih_y' => $nilai_y_user - $Y[$alt_id]
            ];
        }
    }

    usort($ranking_tanaman, function($a, $b) {
        return abs($a['selisih_y']) <=> abs($b['selisih_y']);
    });
    
    $rekomendasi_terbaik = array_slice($ranking_tanaman, 0, 5);
    $jumlah_rekomendasi = count($rekomendasi_terbaik);

    $stmt_hasil = mysqli_prepare($conn, "INSERT INTO hasil (id_input, id_tanaman, nilai_y, peringkat, selisih_y) VALUES (?, ?, ?, ?, ?)");
    
    foreach ($rekomendasi_terbaik as $index => $rekom) {
        $peringkat = $index + 1;
        mysqli_stmt_bind_param($stmt_hasil, 'iiddi', 
            $id_input_baru, 
            $rekom['id_tanaman'], 
            $rekom['nilai_y'], 
            $peringkat,
            $rekom['selisih_y']
        );
        if (!mysqli_stmt_execute($stmt_hasil)) {
            throw new Exception("Gagal menyimpan hasil ranking.");
        }
    }
    
    $stmt_update_input = mysqli_prepare($conn, "UPDATE input_lahan SET jumlah_rekomendasi = ? WHERE id_input = ?");
    mysqli_stmt_bind_param($stmt_update_input, 'ii', $jumlah_rekomendasi, $id_input_baru);
    mysqli_stmt_execute($stmt_update_input);

    mysqli_commit($conn);
    
    header('Location: hasil_analisis.php?id=' . $id_input_baru);
    exit;

} catch (Exception $e) {
    mysqli_rollback($conn);
    
    $error_message = urlencode("Perhitungan gagal: " . $e->getMessage());
    header('Location: input_lahan.php?error=' . $error_message);
    exit;
}

?>