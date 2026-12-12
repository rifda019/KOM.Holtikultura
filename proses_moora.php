<?php
// File: proses_moora.php
session_start();
require_once 'koneksi.php'; // Path koneksi.php

// ---------------------------------------------------------
// 1. CEK OTORISASI & INPUT DATA
// ---------------------------------------------------------
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || $_SESSION['role'] !== 'user') {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['nilai_kriteria'])) {
    // Jika tidak ada data POST, kembalikan ke halaman input
    header('Location: input_lahan.php?error=data_missing');
    exit;
}

$user_id = $_SESSION['id_user'];
$nama_lahan = $_POST['nama_lahan'] ?? 'Lahan Baru';
$lokasi = $_POST['lokasi'] ?? '';
$luas_lahan = $_POST['luas_lahan'] ?? 0;
$input_kriteria_user = $_POST['nilai_kriteria']; // Array nilai kriteria dari pengguna

// Mulai transaksi untuk memastikan semua data tersimpan atau tidak sama sekali
mysqli_begin_transaction($conn);
$is_success = true;

try {
    // ---------------------------------------------------------
    // 2. SIMPAN INPUT DASAR USER
    // ---------------------------------------------------------
    
    // Simpan data input utama ke tabel 'input'
    $stmt_input = mysqli_prepare($conn, "INSERT INTO input (id_user, tanggal_input, nama_lahan, lokasi, luas_lahan) VALUES (?, NOW(), ?, ?, ?)");
    mysqli_stmt_bind_param($stmt_input, 'isssd', $user_id, $nama_lahan, $lokasi, $luas_lahan);
    mysqli_stmt_execute($stmt_input);
    $id_input_baru = mysqli_insert_id($conn);

    if (!$id_input_baru) {
        throw new Exception("Gagal menyimpan data input utama.");
    }

    // Simpan nilai kriteria user ke tabel 'input_kriteria_user'
    $stmt_kriteria_user = mysqli_prepare($conn, "INSERT INTO input_kriteria_user (id_input, id_kriteria, nilai_input) VALUES (?, ?, ?)");
    foreach ($input_kriteria_user as $id_kriteria => $nilai) {
        mysqli_stmt_bind_param($stmt_kriteria_user, 'iid', $id_input_baru, $id_kriteria, $nilai);
        if (!mysqli_stmt_execute($stmt_kriteria_user)) {
            throw new Exception("Gagal menyimpan nilai kriteria user.");
        }
    }

    // ---------------------------------------------------------
    // 3. AMBIL DATA MASTER UNTUK MOORA
    // ---------------------------------------------------------

    // Ambil Data Kriteria (Bobot dan Tipe)
    $kriteria_query = "SELECT id_kriteria, bobot, tipe FROM kriteria ORDER BY id_kriteria ASC";
    $kriteria_result = mysqli_query($conn, $kriteria_query);
    $kriteria = [];
    $sum_bobot_kuadrat = 0; // Digunakan untuk normalisasi bobot jika diperlukan
    while ($row = mysqli_fetch_assoc($kriteria_result)) {
        $kriteria[$row['id_kriteria']] = [
            'bobot' => $row['bobot'] / 100, // Konversi bobot ke desimal
            'tipe' => $row['tipe'] // Benefit atau Cost
        ];
    }

    // Ambil Data Tanaman (Alternatif)
    $tanaman_query = "SELECT id_tanaman, nama_tanaman FROM tanaman ORDER BY id_tanaman ASC";
    $tanaman_result = mysqli_query($conn, $tanaman_query);
    $alternatif = mysqli_fetch_all($tanaman_result, MYSQLI_ASSOC);

    // Ambil Data Matriks Keputusan X (Nilai Tanaman vs Kriteria)
    // Gabungkan Matriks X dengan Input Kriteria User
    $X = []; // Matriks Keputusan: [id_tanaman/user][id_kriteria] = nilai
    $id_alternatif = []; // Menyimpan ID alternatif (tanaman dan user)

    // A. Masukkan data tanaman (Alternatif)
    $penilaian_query = "SELECT p.id_tanaman, p.id_kriteria, p.nilai FROM penilaian p";
    $penilaian_result = mysqli_query($conn, $penilaian_query);

    foreach ($alternatif as $alt) {
        $id_alternatif[] = $alt['id_tanaman'];
    }
    
    while ($row = mysqli_fetch_assoc($penilaian_result)) {
        $X[$row['id_tanaman']][$row['id_kriteria']] = $row['nilai'];
    }

    // B. Masukkan data Lahan User sebagai alternatif (gunakan id_input_baru sebagai ID alternatif)
    $id_alternatif_user = 'U'.$id_input_baru; // Gunakan prefix 'U' agar tidak bentrok dengan ID Tanaman
    $id_alternatif[] = $id_alternatif_user;

    foreach ($input_kriteria_user as $id_kriteria => $nilai) {
        $X[$id_alternatif_user][$id_kriteria] = $nilai;
    }

    // ---------------------------------------------------------
    // 4. LANGKAH PERHITUNGAN MOORA
    // ---------------------------------------------------------

    // Matriks untuk menyimpan hasil perhitungan
    $R = []; // Matriks Normalisasi
    $R_kuadrat = []; // Penyebut Normalisasi
    $V = []; // Matriks Optimasi
    $Y = []; // Index Preferensi Akhir
    
    $alternatif_ids = array_keys($X);
    $kriteria_ids = array_keys($kriteria);


    // --- 4.1. NORMALISASI MATRIKS (R) ---
    // Hitung penyebut (akar kuadrat dari jumlah kuadrat nilai per kolom/kriteria)
    foreach ($kriteria_ids as $k_id) {
        $sum_kuadrat = 0;
        foreach ($alternatif_ids as $alt_id) {
            $sum_kuadrat += pow($X[$alt_id][$k_id], 2);
        }
        $R_kuadrat[$k_id] = sqrt($sum_kuadrat);
    }
    
    // Normalisasi Matriks X
    foreach ($alternatif_ids as $alt_id) {
        foreach ($kriteria_ids as $k_id) {
            // Rumus Normalisasi: R_ij = X_ij / (sqrt(Sum(X_ij^2)))
            if ($R_kuadrat[$k_id] != 0) {
                $R[$alt_id][$k_id] = $X[$alt_id][$k_id] / $R_kuadrat[$k_id];
            } else {
                 $R[$alt_id][$k_id] = 0; // Hindari pembagian dengan nol
            }
        }
    }

    // --- 4.2. OPTIMASI MATRIKS (V) ---
    // Rumus Optimasi: V_ij = R_ij * Bobot_j
    foreach ($alternatif_ids as $alt_id) {
        foreach ($kriteria_ids as $k_id) {
            $V[$alt_id][$k_id] = $R[$alt_id][$k_id] * $kriteria[$k_id]['bobot'];
        }
    }

    // --- 4.3. HITUNG NILAI PREFERENSI AKHIR (Y) ---
    // Y_i = Sum(Benefit V_ij) - Sum(Cost V_ij)
    foreach ($alternatif_ids as $alt_id) {
        $sum_benefit = 0;
        $sum_cost = 0;
        
        foreach ($kriteria_ids as $k_id) {
            if ($kriteria[$k_id]['tipe'] == 'Benefit') {
                $sum_benefit += $V[$alt_id][$k_id];
            } else { // Tipe Cost
                $sum_cost += $V[$alt_id][$k_id];
            }
        }
        
        $Y[$alt_id] = $sum_benefit - $sum_cost;
    }
    
    // ---------------------------------------------------------
    // 5. PERANGKINGAN DAN PENYIMPANAN HASIL
    // ---------------------------------------------------------

    // A. Cari Index Preferensi User
    $nilai_y_user = $Y[$id_alternatif_user];

    // B. Bandingkan dengan Alternatif Tanaman (Perangkingan)
    $ranking_tanaman = [];
    foreach ($alternatif_ids as $alt_id) {
        // Hanya bandingkan dengan tanaman, abaikan hasil user
        if ($alt_id !== $id_alternatif_user) {
            $ranking_tanaman[$alt_id] = [
                'id_tanaman' => $alt_id,
                'nilai_y' => $Y[$alt_id],
                'selisih_y' => $nilai_y_user - $Y[$alt_id]
            ];
        }
    }

    // Urutkan berdasarkan selisih Y terkecil (mendekati nilai user)
    usort($ranking_tanaman, function($a, $b) {
        // Gunakan nilai absolut selisih untuk mencari yang terdekat
        return abs($a['selisih_y']) <=> abs($b['selisih_y']);
    });
    
    // Ambil top 5 rekomendasi
    $rekomendasi_terbaik = array_slice($ranking_tanaman, 0, 5);
    $jumlah_rekomendasi = count($rekomendasi_terbaik);

    // C. Simpan Hasil Perangkingan ke Tabel 'hasil'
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
    
    // D. Update jumlah rekomendasi di tabel 'input'
    $stmt_update_input = mysqli_prepare($conn, "UPDATE input SET jumlah_rekomendasi = ? WHERE id_input = ?");
    mysqli_stmt_bind_param($stmt_update_input, 'ii', $jumlah_rekomendasi, $id_input_baru);
    mysqli_stmt_execute($stmt_update_input);

    // Commit transaksi jika semua berhasil
    mysqli_commit($conn);
    
    // Arahkan ke halaman hasil
    header('Location: hasil_analisis.php?id=' . $id_input_baru);
    exit;

} catch (Exception $e) {
    // Rollback transaksi jika terjadi kesalahan
    mysqli_rollback($conn);
    
    // Arahkan kembali ke input_lahan.php dengan pesan error
    $error_message = urlencode("Perhitungan gagal: " . $e->getMessage());
    header('Location: input_lahan.php?error=' . $error_message);
    exit;
}

?>