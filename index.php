<?php
$tahap = 'dimensi';
$dimensi = 8;

if (isset($_POST['generate_grid'])) {
    $tahap = 'grid';
    $dimensi = max(8, min(20, (int)$_POST['dimensi']));
} elseif (isset($_POST['hitung_optimasi'])) {
    $tahap = 'hasil';
    $dimensi = (int)$_POST['dimensi'];
    $matriksAwal = $_POST['matriks'];
    $history = [];
    
    // 1. Opportunity Loss (Maksimasi)
    $maxVal = 0;
    for ($i = 1; $i <= $dimensi; $i++) {
        for ($j = 1; $j <= $dimensi; $j++) {
            if ((int)$matriksAwal[$i][$j] > $maxVal) $maxVal = (int)$matriksAwal[$i][$j];
        }
    }
    $mat = [];
    for ($i = 1; $i <= $dimensi; $i++) {
        for ($j = 1; $j <= $dimensi; $j++) {
            $mat[$i][$j] = $maxVal - (int)$matriksAwal[$i][$j];
        }
    }
    $history[] = ['title' => "Langkah 1: Opportunity Loss (Nilai Max: $maxVal)", 'mat' => $mat, 'rl' => [], 'cl' => []];

    // 2. Reduksi Baris (Row Reduction)
    for ($i = 1; $i <= $dimensi; $i++) {
        $minBaris = min($mat[$i]);
        for ($j = 1; $j <= $dimensi; $j++) $mat[$i][$j] -= $minBaris;
    }
    $history[] = ['title' => "Langkah 2: Reduksi Baris (Setiap baris dikurangi nilai terkecilnya)", 'mat' => $mat, 'rl' => [], 'cl' => []];

    // 3. Reduksi Kolom (Column Reduction)
    for ($j = 1; $j <= $dimensi; $j++) {
        $minKolom = $mat[1][$j];
        for ($i = 1; $i <= $dimensi; $i++) if ($mat[$i][$j] < $minKolom) $minKolom = $mat[$i][$j];
        for ($i = 1; $i <= $dimensi; $i++) $mat[$i][$j] -= $minKolom;
    }
    $history[] = ['title' => "Langkah 3: Reduksi Kolom (Setiap kolom dikurangi nilai terkecilnya)", 'mat' => $mat, 'rl' => [], 'cl' => []];

    // 4. Uji Optimalitas & Revisi Matriks (Looping Garis Penutup)
    $optimal = false;
    $iterasi = 1;

    while (!$optimal && $iterasi <= 10) {
        // Algoritma Greedy Sederhana untuk menarik garis minimum menutupi angka 0
        $rl = []; $cl = [];
        $uncovered_zeros = [];
        for ($i = 1; $i <= $dimensi; $i++) {
            for ($j = 1; $j <= $dimensi; $j++) {
                if ($mat[$i][$j] == 0) $uncovered_zeros[] = [$i, $j];
            }
        }

        while (!empty($uncovered_zeros)) {
            $r_count = array_fill(1, $dimensi, 0);
            $c_count = array_fill(1, $dimensi, 0);
            foreach ($uncovered_zeros as $z) { $r_count[$z[0]]++; $c_count[$z[1]]++; }
            
            $max_r = max($r_count); $max_c = max($c_count);
            if ($max_r >= $max_c) {
                $r_idx = array_search($max_r, $r_count);
                $rl[] = $r_idx;
                $uncovered_zeros = array_filter($uncovered_zeros, function($z) use ($r_idx) { return $z[0] != $r_idx; });
            } else {
                $c_idx = array_search($max_c, $c_count);
                $cl[] = $c_idx;
                $uncovered_zeros = array_filter($uncovered_zeros, function($z) use ($c_idx) { return $z[1] != $c_idx; });
            }
        }

        $jml_garis = count($rl) + count($cl);
        $title = "Iterasi $iterasi: Uji Optimalitas. Jumlah Garis (N) = $jml_garis, Ordo (n) = $dimensi.";
        $history[] = ['title' => $title, 'mat' => $mat, 'rl' => $rl, 'cl' => $cl, 'keterangan' => ($jml_garis < $dimensi) ? "Belum optimal (N < n)." : "Optimal (N = n)."];

        if ($jml_garis >= $dimensi) {
            $optimal = true; break;
        }

        // Revisi Matriks jika belum optimal
        $minUncovered = PHP_INT_MAX;
        for ($i = 1; $i <= $dimensi; $i++) {
            for ($j = 1; $j <= $dimensi; $j++) {
                if (!in_array($i, $rl) && !in_array($j, $cl)) {
                    if ($mat[$i][$j] < $minUncovered) $minUncovered = $mat[$i][$j];
                }
            }
        }

        for ($i = 1; $i <= $dimensi; $i++) {
            for ($j = 1; $j <= $dimensi; $j++) {
                if (!in_array($i, $rl) && !in_array($j, $cl)) $mat[$i][$j] -= $minUncovered; // terbuka dikurangi
                elseif (in_array($i, $rl) && in_array($j, $cl)) $mat[$i][$j] += $minUncovered; // perpotongan ditambah
            }
        }
        $history[] = ['title' => "Revisi Matriks: Nilai terkecil terbuka ($minUncovered) dikurangkan ke yg terbuka & ditambahkan ke perpotongan garis.", 'mat' => $mat, 'rl' => [], 'cl' => []];
        $iterasi++;
    }

    // 5. Alokasi Optimal Berdasarkan Nilai Nol
    $alokasi = []; $totalNilai = 0; $kolomTerpakai = [];
    $zeros = [];
    for($i=1; $i<=$dimensi; $i++) {
        for($j=1; $j<=$dimensi; $j++) {
            if($mat[$i][$j] == 0) $zeros[] = ['r'=>$i, 'c'=>$j, 'val'=>(int)$matriksAwal[$i][$j]];
        }
    }
    usort($zeros, function($a, $b) { return $b['val'] - $a['val']; }); // Sortir nilai kontrak asli terbesar

    $assigned_rows = [];
    foreach($zeros as $z) {
        if(!in_array($z['r'], $assigned_rows) && !in_array($z['c'], $kolomTerpakai)) {
            $alokasi[] = ['freelancer' => $z['r'], 'proyek' => $z['c'], 'nilai_asli' => $z['val']];
            $assigned_rows[] = $z['r'];
            $kolomTerpakai[] = $z['c'];
            $totalNilai += $z['val'];
        }
    }
    
    // Fallback jika array nol gagal memetakan semua
    for($i=1; $i<=$dimensi; $i++) {
        if(!in_array($i, $assigned_rows)) {
            for($j=1; $j<=$dimensi; $j++) {
                if(!in_array($j, $kolomTerpakai)) {
                    $alokasi[] = ['freelancer' => $i, 'proyek' => $j, 'nilai_asli' => (int)$matriksAwal[$i][$j]];
                    $kolomTerpakai[] = $j;
                    $totalNilai += (int)$matriksAwal[$i][$j];
                    break;
                }
            }
        }
    }
    sort($alokasi);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Topik 1: Model Penugasan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --red: #e63946; --purple: #6a040f; --purple-light: #9d4edd; --grad: linear-gradient(135deg, var(--red), var(--purple-light)); }
        body { background-color: #fbf8fc; font-family: 'Poppins', sans-serif; }
        .text-gradient { background: var(--grad); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .card-custom { border: none; border-radius: 16px; box-shadow: 0 10px 30px rgba(106, 4, 15, 0.08); background: #ffffff; }
        .btn-gradient { background: var(--grad); border: none; color: white; border-radius: 8px; font-weight: 600; transition: all 0.3s ease; }
        .btn-gradient:hover { transform: translateY(-2px); box-shadow: 0 6px 15px rgba(230, 57, 70, 0.3); color: white; }
        .table-custom th { background: #fdf5f6; color: var(--purple); font-weight: 600; }
        .cell-input { border: 1px solid #e2d9e6; border-radius: 6px; color: var(--purple); font-weight: 600; }
        .cell-input:focus { border-color: var(--purple-light); box-shadow: 0 0 0 0.2rem rgba(157, 78, 221, 0.25); }
        /* Style Garis Penutup */
        .cov-row { background-color: #ffe0e0 !important; }
        .cov-col { background-color: #ffe0e0 !important; }
        .cov-cross { background-color: #ffb3b3 !important; font-weight: bold; color: var(--purple);}
        .zero-cell { font-weight: bold; color: var(--red); }
    </style>
</head>
<body class="py-5">
<div class="container">
    <div class="text-center mb-5">
        <h2 class="fw-bold text-gradient">Topik 1: Model Penugasan (Hungarian)</h2>
        <p class="text-muted">Studi Kasus 12: Penugasan Proyek Freelance (Maksimasi Keuntungan)</p>
    </div>

    <?php if ($tahap == 'dimensi'): ?>
    <div class="card card-custom p-5 mx-auto" style="max-width: 500px;">
        <form method="POST">
            <div class="mb-4">
                <label class="form-label fw-bold text-secondary">Dimensi Matriks (Min 8, Max 20):</label>
                <input type="number" name="dimensi" class="form-control form-control-lg cell-input" min="8" max="20" value="8" required>
            </div>
            <button type="submit" name="generate_grid" class="btn btn-gradient btn-lg w-100">Buat Grid Matriks</button>
        </form>
    </div>

    <?php elseif ($tahap == 'grid'): ?>
    <div class="card card-custom p-4 p-md-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="fw-bold text-gradient mb-0">Isi Estimasi Nilai Kontrak</h5>
            <div>
                <button type="button" class="btn btn-light border shadow-sm btn-sm fw-bold text-danger me-2" onclick="isiAcak()">⚡ Isi Otomatis</button>
                <a href="index.php" class="btn btn-outline-secondary btn-sm fw-bold">Batal</a>
            </div>
        </div>
        <form method="POST">
            <input type="hidden" name="dimensi" value="<?= $dimensi ?>">
            <div class="table-responsive border rounded-3 mb-4">
                <table class="table table-hover text-center align-middle mb-0 table-custom">
                    <thead><tr><th>F \ P</th><?php for($j=1; $j<=$dimensi; $j++) echo "<th>Proyek $j</th>"; ?></tr></thead>
                    <tbody>
                        <?php for($i=1; $i<=$dimensi; $i++): ?>
                        <tr>
                            <th class="table-light text-muted">Freelancer <?= $i ?></th>
                            <?php for($j=1; $j<=$dimensi; $j++): ?>
                            <td class="p-2"><input type="number" name="matriks[<?= $i ?>][<?= $j ?>]" class="form-control form-control-sm text-center cell-input" required min="0"></td>
                            <?php endfor; ?>
                        </tr>
                        <?php endfor; ?>
                    </tbody>
                </table>
            </div>
            <div class="text-end"><button type="submit" name="hitung_optimasi" class="btn btn-gradient btn-lg px-5">Proses Algoritma Hungarian</button></div>
        </form>
    </div>
    <script>function isiAcak() { document.querySelectorAll('.cell-input').forEach(i => i.value = Math.floor(Math.random() * 86) + 10); }</script>

    <?php elseif ($tahap == 'hasil'): ?>
    <div class="card card-custom p-4 p-md-5 mb-4">
        <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
            <h5 class="fw-bold text-gradient mb-0">Transparansi Langkah Perhitungan (Step-by-Step)</h5>
            <a href="index.php" class="btn btn-outline-danger btn-sm fw-bold">Mulai Baru</a>
        </div>
        
        <?php foreach($history as $idx => $step): ?>
            <div class="mb-5">
                <h6 class="fw-bold text-secondary mb-2">
                    <?= $step['title'] ?>
                    <?php if(isset($step['keterangan'])): ?> <span class="badge <?= $step['keterangan']=='Optimal (N = n).' ? 'bg-success':'bg-danger' ?> ms-2"><?= $step['keterangan'] ?></span> <?php endif; ?>
                </h6>
                <div class="table-responsive border rounded-3 shadow-sm">
                    <table class="table table-sm table-bordered text-center align-middle mb-0" style="font-family: monospace;">
                        <thead class="table-light"><tr><th>F \ P</th><?php for($j=1; $j<=$dimensi; $j++) echo "<th>P$j</th>"; ?></tr></thead>
                        <tbody>
                            <?php for($i=1; $i<=$dimensi; $i++): ?>
                            <tr>
                                <th class="table-light text-muted">F<?= $i ?></th>
                                <?php for($j=1; $j<=$dimensi; $j++): 
                                    $val = $step['mat'][$i][$j];
                                    $is_r = in_array($i, $step['rl']); $is_c = in_array($j, $step['cl']);
                                    $cls = '';
                                    if ($is_r && $is_c) $cls = 'cov-cross';
                                    elseif ($is_r) $cls = 'cov-row';
                                    elseif ($is_c) $cls = 'cov-col';
                                    elseif ($val == 0) $cls = 'zero-cell';
                                ?>
                                <td class="<?= $cls ?>"><?= $val ?></td>
                                <?php endfor; ?>
                            </tr>
                            <?php endfor; ?>
                        </tbody>
                    </table>
                </div>
                <?php if(!empty($step['rl']) || !empty($step['cl'])): ?>
                <div class="small text-muted mt-1"><em>Warna merah muda: dilewati 1 garis penutup. Merah tua (bold): persilangan 2 garis.</em></div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>

        <div class="p-4 rounded-4 shadow-sm" style="background: rgba(157, 78, 221, 0.05); border: 2px solid rgba(157, 78, 221, 0.3);">
            <h4 class="fw-bold text-gradient mb-4 text-center">Kesimpulan Penugasan Optimal</h4>
            <div class="row g-3 mb-4">
                <?php foreach($alokasi as $a): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="bg-white p-3 rounded-3 border shadow-sm d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small">Freelancer <?= $a['freelancer'] ?></div>
                            <div class="fw-bold text-dark">Proyek <?= $a['proyek'] ?></div>
                        </div>
                        <span class="badge bg-danger rounded-pill px-3 py-2">Rp <?= number_format($a['nilai_asli'],0,',','.') ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="p-3 bg-white rounded-3 border text-center">
                <h3 class="mb-0 text-gradient fw-bold">Total Nilai Maksimal: Rp <?= number_format($totalNilai,0,',','.') ?></h3>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>
</body>
</html>