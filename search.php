<?php
require_once 'api/config/database.php';
$active_page = '';
include 'templates/navbar.php';

$q    = trim($_GET['q'] ?? '');
$like = '%' . $q . '%';
$results = [];

if ($q !== '') {

    // ── buat fauna
    $stmt = $conn->prepare("
        SELECT id, nama AS judul, deskripsi_singkat AS deskripsi, gambar,
               'fauna' AS tipe, status_konservasi AS badge
        FROM fauna
        WHERE nama LIKE ? OR deskripsi_singkat LIKE ? OR ciri_khas LIKE ?
           OR habitat_asli LIKE ? OR status_konservasi LIKE ? OR zona LIKE ?
    ");
    $stmt->bind_param('ssssss', $like,$like,$like,$like,$like,$like);
    $stmt->execute();
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $r) $results[] = $r;

    // ── buat FLORA (bukan nasional)
    $stmt = $conn->prepare("
        SELECT id, CONCAT(nama, IF(nama_latin, CONCAT(' (', nama_latin, ')'), '')) AS judul,
               keterangan AS deskripsi, gambar,
               'flora' AS tipe, kategori AS badge
        FROM flora
        WHERE kategori != 'nasional'
        AND (nama LIKE ? OR nama_latin LIKE ? OR keterangan LIKE ?
           OR habitat LIKE ? OR manfaat LIKE ?)
    ");
    $stmt->bind_param('sssss', $like,$like,$like,$like,$like);
    $stmt->execute();
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $r) $results[] = $r;

    // ── FLORA NASIONAL (yg 3 buunga)
    $stmt = $conn->prepare("
        SELECT id, CONCAT(nama, IF(nama_latin, CONCAT(' (', nama_latin, ')'), '')) AS judul,
               keterangan AS deskripsi, gambar,
               'flora_nasional' AS tipe, NULL AS badge
        FROM flora
        WHERE kategori = 'nasional'
        AND (nama LIKE ? OR nama_latin LIKE ? OR keterangan LIKE ?)
    ");
    $stmt->bind_param('sss', $like,$like,$like);
    $stmt->execute();
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $r) $results[] = $r;

    // ── FAUNA PERALIHAN (landingpage)
    $stmt = $conn->prepare("
        SELECT id, judul, teks AS deskripsi, gambar_bg AS gambar,
               'fauna_peralihan' AS tipe, NULL AS badge
        FROM fauna_peralihan
        WHERE judul LIKE ? OR teks LIKE ?
    ");
    $stmt->bind_param('ss', $like,$like);
    $stmt->execute();
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $r) $results[] = $r;

    // ── KONSERVASI 
    $stmt = $conn->prepare("
        SELECT id, judul, deskripsi, gambar,
               'konservasi' AS tipe, lokasi AS badge, 'kegiatan' AS tipe_sumber
        FROM konservasi
        WHERE judul LIKE ? OR deskripsi LIKE ? OR lokasi LIKE ? OR penyelenggara LIKE ?
    ");
    $stmt->bind_param('ssss', $like,$like,$like,$like);
    $stmt->execute();
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $r) $results[] = $r;

    // ── JENIS KONSERVASI 
    $stmt = $conn->prepare("
        SELECT id, nama AS judul, deskripsi, gambar,
               'konservasi' AS tipe, NULL AS badge, 'jenis' AS tipe_sumber
        FROM jenis_konservasi
        WHERE nama LIKE ? OR deskripsi LIKE ? OR peran_manusia LIKE ?
    ");
    $stmt->bind_param('sss', $like,$like,$like);
    $stmt->execute();
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $r) $results[] = $r;

    // ── FAKTA UNIK 
    $stmt = $conn->prepare("
        SELECT id, judul, deskripsi, gambar,
               'fakta' AS tipe, NULL AS badge
        FROM fakta_unik
        WHERE judul LIKE ? OR deskripsi LIKE ?
    ");
    $stmt->bind_param('ss', $like,$like);
    $stmt->execute();
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $r) $results[] = $r;

    // ── ZONA FAUNA 
    $stmt = $conn->prepare("
        SELECT id, nama AS judul, deskripsi, NULL AS gambar,
               'zona' AS tipe, NULL AS badge
        FROM zona_fauna
        WHERE nama LIKE ? OR deskripsi LIKE ?
    ");
    $stmt->bind_param('ss', $like,$like);
    $stmt->execute();
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $r) $results[] = $r;

    // ── KATEGORI FLORA 
    $stmt = $conn->prepare("
        SELECT id, nama AS judul, deskripsi, NULL AS gambar,
               'flora' AS tipe, NULL AS badge
        FROM kategori_flora
        WHERE nama LIKE ? OR deskripsi LIKE ?
    ");
    $stmt->bind_param('ss', $like,$like);
    $stmt->execute();
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $r) $results[] = $r;
}

$tipe_cfg = [
    'fauna'         => ['icon'=>'', 'label'=>'Fauna',           'color'=>'#a0522d', 'url'=>fn($r)=>'fauna.php?open='.$r['id']],
    'flora'         => ['icon'=>'', 'label'=>'Flora',           'color'=>'#2e7d32', 'url'=>fn($r)=>'flora.php?open='.$r['id']],
    'flora_nasional'=> ['icon'=>'', 'label'=>'Flora Nasional',  'color'=>'#c62828', 'url'=>fn($r)=>'landingpage.php#flora-nasional'],
    'konservasi'    => ['icon'=>'', 'label'=>'Konservasi',      'color'=>'#1565c0', 'url'=>fn($r)=>'konservasi.php?highlight='.$r['id'].'&tipe='.($r['tipe_sumber'] ?? 'kegiatan')],
    'fakta'         => ['icon'=>'', 'label'=>'Fakta Unik',      'color'=>'#e65100', 'url'=>fn($r)=>'landingpage.php?highlight='.$r['id'].'#fakta-unik'],
    'zona'          => ['icon'=>'', 'label'=>'Zona Fauna',      'color'=>'#6a1b9a', 'url'=>fn($r)=>'fauna.php'],
    'fauna_peralihan'=>['icon'=>'', 'label'=>'Fauna Peralihan', 'color'=>'#558b2f', 'url'=>fn($r)=>'landingpage.php#fauna-peralihan'],
];

function hl(string $text, string $q): string {
    if (!$text || !$q) return htmlspecialchars($text);
    return preg_replace('/(' . preg_quote($q, '/') . ')/iu',
        '<mark>$1</mark>',
        htmlspecialchars(mb_substr(strip_tags($text), 0, 200)));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hasil Pencarian<?= $q ? ' — ' . htmlspecialchars($q) : '' ?> | Flona</title>
    <style>
        .search-page {
            max-width: 860px;
            margin: 40px auto;
            padding: 0 20px 60px;
        }

        .search-header {
            margin-bottom: 28px;
        }

        .search-header h1 {
            font-size: 1.5em;
            color: #222;
            margin-bottom: 6px;
        }

        .search-header h1 span {
            color: #471407;
        }

        .search-header p {
            color: #888;
            font-size: 0.92em;
        }

        /* Search form di halaman */
        .search-form-wrap {
            display: flex;
            align-items: center;
            background: #f4f4f4;
            border: 1.5px solid #e0e0e0;
            border-radius: 30px;
            overflow: hidden;
            max-width: 560px;
            margin-bottom: 32px;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        .search-form-wrap:focus-within {
            border-color: #471407;
            box-shadow: 0 0 0 3px rgba(71,20,7,0.08);
            background: #fff;
        }
        .search-form-wrap input {
            flex: 1;
            border: none;
            background: transparent;
            padding: 11px 18px;
            font-size: 15px;
            color: #333;
            outline: none;
            font-family: Arial, sans-serif;
        }
        .search-form-wrap button {
            background: #471407;
            border: none;
            padding: 10px 18px;
            cursor: pointer;
            color: white;
            display: flex;
            align-items: center;
            transition: background 0.2s;
        }
        .search-form-wrap button:hover { background: #7b230d; }
        .search-form-wrap button svg {
            width: 17px; height: 17px;
            stroke: white; fill: none;
            stroke-width: 2; stroke-linecap: round; stroke-linejoin: round;
        }

        /* Filter tabs */
        .filter-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 24px;
        }
        .filter-tab {
            padding: 5px 14px;
            border-radius: 20px;
            border: 1.5px solid #ddd;
            font-size: 0.83em;
            cursor: pointer;
            background: white;
            color: #555;
            transition: all 0.15s;
            user-select: none;
        }
        .filter-tab:hover, .filter-tab.active {
            background: #471407;
            border-color: #471407;
            color: white;
        }

        /* Result cards */
        .result-card {
            display: flex;
            gap: 16px;
            align-items: flex-start;
            padding: 16px;
            border-radius: 12px;
            border: 1px solid #f0f0f0;
            margin-bottom: 14px;
            text-decoration: none;
            color: inherit;
            background: #fff;
            transition: box-shadow 0.18s, border-color 0.18s;
        }
        .result-card:hover {
            box-shadow: 0 4px 18px rgba(0,0,0,0.09);
            border-color: #e0d0cc;
        }
        .result-card .card-img {
            width: 72px;
            height: 72px;
            object-fit: cover;
            border-radius: 8px;
            flex-shrink: 0;
            background: #f4f4f4;
        }
        .result-card .card-icon-placeholder {
            width: 72px;
            height: 72px;
            border-radius: 8px;
            background: #fdf3f1;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2em;
            flex-shrink: 0;
        }
        .result-card .card-body {
            flex: 1;
            min-width: 0;
        }
        .card-meta {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 4px;
        }
        .card-type {
            font-size: 0.75em;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 2px 8px;
            border-radius: 10px;
            background: #f4f4f4;
        }
        .card-badge {
            font-size: 0.75em;
            color: #888;
            background: #f9f9f9;
            border: 1px solid #eee;
            border-radius: 10px;
            padding: 2px 8px;
        }
        .card-title {
            font-size: 1em;
            font-weight: 700;
            color: #222;
            margin-bottom: 4px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .card-desc {
            font-size: 0.87em;
            color: #666;
            line-height: 1.5;
        }
        .card-desc mark, .card-title mark {
            background: #fff3cd;
            border-radius: 2px;
            padding: 0 1px;
            font-style: normal;
        }

        .no-results {
            text-align: center;
            padding: 60px 20px;
            color: #aaa;
        }
        .no-results .nr-icon { font-size: 3em; margin-bottom: 12px; }
        .no-results h2 { font-size: 1.2em; color: #555; margin-bottom: 8px; }
        .no-results p { font-size: 0.9em; }

        .result-count {
            font-size: 0.88em;
            color: #888;
            margin-bottom: 16px;
        }
        .result-count strong { color: #471407; }
    </style>
</head>
<body>
<div class="search-page">

    <div class="search-header">
        <h1>Hasil pencarian: <span><?= htmlspecialchars($q) ?></span></h1>
    </div>

    <?php if ($q === ''): ?>
        <div class="no-results">
            <h2>Ketik sesuatu untuk mulai mencari</h2>
            <p>Gunakan kolom pencarian di atas</p>
        </div>

    <?php elseif (empty($results)): ?>
        <div class="no-results">
            <h2>Tidak ada hasil untuk "<?= htmlspecialchars($q) ?>"</h2>
            <p>Coba kata kunci lain, seperti nama hewan, tumbuhan, atau lokasi konservasi.</p>
        </div>

    <?php else: ?>
        <!-- Filter tabs -->
        <?php
        $tipe_counts = array_count_values(array_column($results, 'tipe'));
        arsort($tipe_counts);
        ?>
        <div class="filter-tabs">
            <span class="filter-tab active" data-tipe="semua">Semua (<?= count($results) ?>)</span>
            <?php foreach ($tipe_counts as $t => $cnt):
                $cfg = $tipe_cfg[$t] ?? null; if (!$cfg) continue; ?>
                <span class="filter-tab" data-tipe="<?= $t ?>"><?= $cfg['label'] ?> (<?= $cnt ?>)</span>
            <?php endforeach; ?>
        </div>

        <div class="result-count">Menampilkan <strong><?= count($results) ?></strong> hasil</div>

        <!-- Cards -->
        <div id="results-list">
        <?php foreach ($results as $r):
            $tipe = $r['tipe'];
            $cfg  = $tipe_cfg[$tipe] ?? $tipe_cfg['fakta'];
            $url  = $cfg['url']($r);
            $img  = $r['gambar'] ?? null;
            // gambar yg disimpang img itu
            $img_src = $img ? 'admin/uploads/' . htmlspecialchars($img) : null;
        ?>
        <a class="result-card" href="<?= htmlspecialchars($url) ?>" data-tipe="<?= $tipe ?>">
            <?php if ($img_src): ?>
                <img class="card-img" src="<?= $img_src ?>" alt="" onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                <div class="card-icon-placeholder" style="display:none"></div>
            <?php else: ?>
                <div class="card-icon-placeholder"></div>
            <?php endif; ?>

            <div class="card-body">
                <div class="card-meta">
                    <span class="card-type" style="color:<?= $cfg['color'] ?>;background:<?= $cfg['color'] ?>18"><?= $cfg['label'] ?></span>
                    <?php if ($r['badge']): ?>
                        <span class="card-badge"><?= htmlspecialchars($r['badge']) ?></span>
                    <?php endif; ?>
                </div>
                <div class="card-title"><?= hl($r['judul'], $q) ?></div>
                <div class="card-desc"><?= hl($r['deskripsi'] ?? '', $q) ?></div>
            </div>
        </a>
        <?php endforeach; ?>
        </div>

    <?php endif; ?>
</div>

<script>
// Filter tabs
document.querySelectorAll('.filter-tab').forEach(tab => {
    tab.addEventListener('click', () => {
        document.querySelectorAll('.filter-tab').forEach(t => t.classList.remove('active'));
        tab.classList.add('active');
        const tipe = tab.dataset.tipe;
        let visible = 0;
        document.querySelectorAll('.result-card').forEach(card => {
            const show = tipe === 'semua' || card.dataset.tipe === tipe;
            card.style.display = show ? 'flex' : 'none';
            if (show) visible++;
        });
        document.querySelector('.result-count').innerHTML =
            'Menampilkan <strong>' + visible + '</strong> hasil';
    });
});
</script>
</body>
</html>