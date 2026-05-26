<?php
include '../config.php';

// Proteksi Hak Akses Login
if (!isset($_SESSION['role'])) { 
    header("Location: ../login.php"); 
    exit; 
}

// MENANGKAPI PARAMETER FILTER DARI FORM
$f_tinggal   = isset($_GET['f_tinggal']) ? mysqli_real_escape_string($conn, $_GET['f_tinggal']) : '';
$f_sekolah   = isset($_GET['f_sekolah']) ? mysqli_real_escape_string($conn, $_GET['f_sekolah']) : '';
$f_beasiswa  = isset($_GET['f_beasiswa']) ? mysqli_real_escape_string($conn, $_GET['f_beasiswa']) : '';
$f_jenis_b   = isset($_GET['f_jenis_b']) ? mysqli_real_escape_string($conn, $_GET['f_jenis_b']) : '';
$f_memilih   = isset($_GET['f_memilih']) ? mysqli_real_escape_string($conn, $_GET['f_memilih']) : '';
$f_mengetahui= isset($_GET['f_mengetahui']) ? mysqli_real_escape_string($conn, $_GET['f_mengetahui']) : '';
$f_minat     = isset($_GET['f_minat']) ? mysqli_real_escape_string($conn, $_GET['f_minat']) : '';
$f_organisasi= isset($_GET['f_organisasi']) ? mysqli_real_escape_string($conn, $_GET['f_organisasi']) : '';

// MEMBANGUN QUERY CLAUSA WHERE SECARA DINAMIS
$conditions = [];
if ($f_tinggal != '')    { $conditions[] = "tempat_tinggal = '$f_tinggal'"; }
if ($f_sekolah != '')    { $conditions[] = "sekolah LIKE '%$f_sekolah%'"; }
if ($f_beasiswa != '')   { $conditions[] = "beasiswa = '$f_beasiswa'"; }
if ($f_jenis_b != '')    { $conditions[] = "jenis_beasiswa = '$f_jenis_b'"; }
if ($f_memilih != '')    { $conditions[] = "memilih_ubsi = '$f_memilih'"; }
if ($f_mengetahui != '') { $conditions[] = "mengetahui_ubsi = '$f_mengetahui'"; }
if ($f_minat != '')      { $conditions[] = "minat_kompetensi = '$f_minat'"; }
if ($f_organisasi != '') { $conditions[] = "aktivitas_organisasi = '$f_organisasi'"; }

$where_clause = "";
if (count($conditions) > 0) {
    // Kita gunakan alias 't1' untuk tabel utama agar tidak ambigu dengan subquery
    $where_clause = "WHERE " . implode(' AND ', $conditions);
}

/**
 * SOLUSI TOTAL ANTI-REDUNDANSI NIM (STANDAR ENTERPRISE):
 * Menggunakan korelasi subquery untuk mengambil baris data dengan ID TERBESAR (terbaru)
 * untuk setiap NIM yang unik. Jika ada filter, filter diterapkan pada data hasil eliminasi duplikat.
 */
if ($where_clause != "") {
    $query_master = "SELECT t1.* FROM tabel_quisoner t1
                     WHERE t1.id = (SELECT MAX(t2.id) FROM tabel_quisoner t2 WHERE t2.nim = t1.nim)
                     AND " . implode(' AND ', $conditions) . "
                     ORDER BY t1.id DESC";
} else {
    $query_master = "SELECT t1.* FROM tabel_quisoner t1
                     WHERE t1.id = (SELECT MAX(t2.id) FROM tabel_quisoner t2 WHERE t2.nim = t1.nim)
                     ORDER BY t1.id DESC";
}

$result = mysqli_query($conn, $query_master);

// Koleksi data unik untuk option dropdown filter otomatis di panel admin
$opt_tinggal = mysqli_query($conn, "SELECT tempat_tinggal FROM tabel_quisoner GROUP BY tempat_tinggal");
$opt_beasiswa = mysqli_query($conn, "SELECT beasiswa FROM tabel_quisoner GROUP BY beasiswa");
$opt_jenis_b = mysqli_query($conn, "SELECT jenis_beasiswa FROM tabel_quisoner WHERE jenis_beasiswa IS NOT NULL GROUP BY jenis_beasiswa");
$opt_memilih = mysqli_query($conn, "SELECT memilih_ubsi FROM tabel_quisoner GROUP BY memilih_ubsi");
$opt_mengetahui = mysqli_query($conn, "SELECT mengetahui_ubsi FROM tabel_quisoner GROUP BY mengetahui_ubsi");
$opt_minat = mysqli_query($conn, "SELECT minat_kompetensi FROM tabel_quisoner GROUP BY minat_kompetensi");
$opt_organisasi = mysqli_query($conn, "SELECT aktivitas_organisasi FROM tabel_quisoner GROUP BY aktivitas_organisasi");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Kuesioner Bersih (Garansi Anti-Redundansi)</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @media print {
            .no-print { display: none !important; }
            body { padding: 5px; background-color: #fff; font-size: 9px; }
            .card { border: none !important; box-shadow: none !important; }
            .table-responsive { overflow: visible !important; }
            .table th { background-color: #212529 !important; color: #fff !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm no-print">
    <div class="container-fluid px-4">
        <a class="navbar-brand fw-bold" href="#">Dashboard UBSI [<?= strtoupper($_SESSION['role']); ?>]</a>
        <div class="navbar-nav ms-auto">
            <a class="nav-link" href="index.php">Grafik Analisis</a>
            <a class="nav-link active" href="data-kuesioner.php">Data Kuesioner (CRUD)</a>
            <a class="nav-link btn btn-danger btn-sm text-white ms-3 px-3" href="../logout.php">Logout</a>
        </div>
    </div>
</nav>

<div class="container-fluid my-4 px-4">
    <div class="d-none d-print-block text-center mb-3">
        <h4 class="fw-bold mb-0">UNIVERSITAS BINA SARANA INFORMATIKA KAMPUS TASIKMALAYA</h4>
        <h6 class="text-uppercase text-secondary fw-bold mb-1">Laporan Master Data Kuesioner Mahasiswa Baru</h6>
        <p class="small text-muted mb-0" style="font-size: 9.5px;">Status Laporan: Valid Terfilter, Bebas Redundansi Duplikasi NIM</p>
        <hr style="border: 1.5px solid #000; opacity: 1; margin-top: 4px; margin-bottom: 10px;">
    </div>

    <div class="card shadow-sm border-0 mb-4 no-print">
        <div class="card-header bg-secondary text-white py-2">
            <h6 class="mb-0 fw-bold">🔍 Panel Saring & Bersihkan Data Multi-Kategori</h6>
        </div>
        <div class="card-body bg-white p-3">
            <form method="GET" action="">
                <div class="row g-2 mb-3">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Tempat Tinggal</label>
                        <select name="f_tinggal" class="form-select form-select-sm">
                            <option value="">-- Semua Wilayah --</option>
                            <?php while($row = mysqli_fetch_assoc($opt_tinggal)) : ?>
                                <option value="<?= $row['tempat_tinggal']; ?>" <?= $f_tinggal == $row['tempat_tinggal'] ? 'selected' : ''; ?>><?= $row['tempat_tinggal']; ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Asal Sekolah (Ketik)</label>
                        <input type="text" name="f_sekolah" value="<?= htmlspecialchars($f_sekolah); ?>" class="form-control form-control-sm" placeholder="Nama sekolah...">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Status Beasiswa</label>
                        <select name="f_beasiswa" class="form-select form-select-sm">
                            <option value="">-- Semua Status --</option>
                            <?php while($row = mysqli_fetch_assoc($opt_beasiswa)) : ?>
                                <option value="<?= $row['beasiswa']; ?>" <?= $f_beasiswa == $row['beasiswa'] ? 'selected' : ''; ?>><?= $row['beasiswa']; ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Jenis Beasiswa</label>
                        <select name="f_jenis_b" class="form-select form-select-sm">
                            <option value="">-- Semua Jenis --</option>
                            <?php while($row = mysqli_fetch_assoc($opt_jenis_b)) : ?>
                                <option value="<?= $row['jenis_beasiswa']; ?>" <?= $f_jenis_b == $row['jenis_beasiswa'] ? 'selected' : ''; ?>><?= $row['jenis_beasiswa']; ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Alasan Memilih UBSI</label>
                        <select name="f_memilih" class="form-select form-select-sm">
                            <option value="">-- Semua Alasan --</option>
                            <?php while($row = mysqli_fetch_assoc($opt_memilih)) : ?>
                                <option value="<?= $row['memilih_ubsi']; ?>" <?= $f_memilih == $row['memilih_ubsi'] ? 'selected' : ''; ?>><?= $row['memilih_ubsi']; ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Mengetahui UBSI</label>
                        <select name="f_mengetahui" class="form-select form-select-sm">
                            <option value="">-- Semua Sumber --</option>
                            <?php while($row = mysqli_fetch_assoc($opt_mengetahui)) : ?>
                                <option value="<?= $row['mengetahui_ubsi']; ?>" <?= $f_mengetahui == $row['mengetahui_ubsi'] ? 'selected' : ''; ?>><?= $row['mengetahui_ubsi']; ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Minat & Kompetensi</label>
                        <select name="f_minat" class="form-select form-select-sm">
                            <option value="">-- Semua Minat --</option>
                            <?php while($row = mysqli_fetch_assoc($opt_minat)) : ?>
                                <option value="<?= $row['minat_kompetensi']; ?>" <?= $f_minat == $row['minat_kompetensi'] ? 'selected' : ''; ?>><?= $row['minat_kompetensi']; ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Aktivitas Organisasi</label>
                        <select name="f_organisasi" class="form-select form-select-sm">
                            <option value="">-- Semua Organisasi --</option>
                            <?php while($row = mysqli_fetch_assoc($opt_organisasi)) : ?>
                                <option value="<?= $row['aktivitas_organisasi']; ?>" <?= $f_organisasi == $row['aktivitas_organisasi'] ? 'selected' : ''; ?>><?= $row['aktivitas_organisasi']; ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>
                <div class="d-flex gap-2 justify-content-end">
                    <button type="submit" class="btn btn-primary btn-sm px-4 fw-bold">Terapkan Filter</button>
                    <a href="data-kuesioner.php" class="btn btn-light btn-sm border px-3">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-primary text-white py-3 d-flex justify-content-between align-items-center">
            <h5 class="mb-0 fw-bold">Kelola Berkas Rekapitulasi Valid (Bebas Duplikat NIM)</h5>
            <button onclick="window.print()" class="btn btn-light btn-sm fw-bold px-3 no-print">🖨️ Cetak Laporan PDF</button>
        </div>
        <div class="card-body table-responsive">
            <table class="table table-bordered table-striped table-hover align-middle small mb-0" style="font-size: 11.5px;">
                <thead class="table-dark text-center">
                    <tr>
                        <th>No</th>
                        <th>NIM</th>
                        <th>Nama</th>
                        <th>WhatsApp</th>
                        <th>Tempat Tinggal</th>
                        <th>Sekolah</th>
                        <th>Beasiswa</th>
                        <th>Jenis Beasiswa</th>
                        <th>Memilih UBSI</th>
                        <th>Mengetahui UBSI</th>
                        <th>Minat</th>
                        <th>Organisasi</th>
                        <th class="no-print">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $no = 1; 
                    if($result && mysqli_num_rows($result) > 0) {
                        while($row = mysqli_fetch_assoc($result)) : 
                    ?>
                    <tr>
                        <td class="text-center"><?= $no++; ?></td>
                        <td><?= htmlspecialchars($row['nim']); ?></td>
                        <td><?= htmlspecialchars($row['nama']); ?></td>
                        <td><?= htmlspecialchars($row['whatsapp']); ?></td>
                        <td><?= htmlspecialchars($row['tempat_tinggal']); ?></td>
                        <td><?= htmlspecialchars($row['sekolah']); ?></td>
                        <td class="text-center"><span class="badge bg-<?= $row['beasiswa']=='Ya'?'success':'secondary'; ?>"><?= $row['beasiswa']; ?></span></td>
                        <td><?= $row['jenis_beasiswa'] ? htmlspecialchars($row['jenis_beasiswa']) : '-'; ?></td>
                        <td><?= htmlspecialchars($row['memilih_ubsi']); ?></td>
                        <td><?= htmlspecialchars($row['mengetahui_ubsi']); ?></td>
                        <td><?= htmlspecialchars($row['minat_kompetensi']); ?></td>
                        <td><?= htmlspecialchars($row['aktivitas_organisasi']); ?></td>
                        <td class="text-center no-print">
                            <div class="d-flex gap-1 justify-content-center">
                                <a href="edit.php?nama=<?php echo urlencode($row['nama']); ?>&nim=<?php echo urlencode($row['nim']); ?>" class="btn btn-warning btn-sm py-0 px-2" style="font-size: 11px;">Edit</a>
                                <?php if($_SESSION['role'] == 'admin') : ?>
                                    <a href="hapus.php?nama=<?php echo urlencode($row['nama']); ?>&nim=<?php echo urlencode($row['nim']); ?>" onclick="return confirm('Hapus permanen data responden dengan NIM <?php echo htmlspecialchars($row['nim']); ?>?')" class="btn btn-danger btn-sm py-0 px-2" style="font-size: 11px;">Hapus</a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php 
                        endwhile; 
                    } else { 
                    ?>
                        <tr><td colspan="13" class="text-center text-muted py-3">Tidak ditemukan data rekapitulasi kuesioner yang cocok dengan kriteria filter aktif.</td></tr>
                    <?php 
                    } 
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>