<?php
if (session_status() === PHP_SESSION_NONE) {
    session_name('user_session');
    session_start();
}
require_once 'api/config/database.php';

$active_page = 'konservasi';

$data_konservasi = $conn->query("SELECT * FROM konservasi ORDER BY tanggal_kegiatan DESC");

// Ambil jenis konservasi dari DB
$jenis_list = [];
$r = $conn->query("SELECT * FROM jenis_konservasi ORDER BY urutan ASC, id ASC");
if ($r) while ($row = $r->fetch_assoc()) $jenis_list[] = $row;

// Ambil gambar slideshow pengertian
$header_imgs = [];
$r2 = $conn->query("SELECT * FROM konservasi_header ORDER BY urutan ASC, id ASC");
if ($r2) while ($row = $r2->fetch_assoc()) $header_imgs[] = $row;

// teks tujuan
$tujuan_list = [];
$r3 = $conn->query("SELECT * FROM konservasi_tujuan ORDER BY urutan ASC, id ASC");
if ($r3) while ($row = $r3->fetch_assoc()) $tujuan_list[] = $row;
// fallback tujuan jika tabel kosong
if (empty($tujuan_list)) {
    $tujuan_list = [
        ['isi'=>'Melindungi keanekaragaman hayati flora dan fauna Indonesia dari ancaman kepunahan.'],
        ['isi'=>'Melestarikan ekosistem dan menjaga keseimbangan alam untuk generasi mendatang.'],
        ['isi'=>'Memanfaatkan flora dan fauna secara lestari dan berkelanjutan.'],
    ];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konservasi - Flona</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,400;0,600;0,700;1,400&display=swap" rel="stylesheet">
    <style>
        /* ========== STYLE KHUSUS KONSERVASI ========== */
        .konservasi-header {
            padding: 70px 10% 60px;
            background-color: #100700;
            color: #ffffff;
        }
        .konservasi-header .content-wrapper {
            max-width: 1200px;
            margin: auto;
        }
        .header-content-flex {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 60px;
            margin-bottom: 40px;
        }
        .header-text-container {
            width: 36%;
            flex-shrink: 0;
        }
        .header-text-container h1 {
            font-family: 'Poppins';
            font-size: 2em;
            line-height: 1.1;
            font-weight: 520;
            text-align: left;
            border-bottom: 2px solid #ffffff;
            padding-bottom: 10px;
            margin: 0 0 20px 0;
        }
        .intro-text {
            font-size: 0.97em;
            line-height: 1.7;
            color: #ccc;
            margin: 0;
        }
        .header-image-grid {
            display: flex;
            gap: 14px;
            flex: 1;
            justify-content: flex-end;
        }
        .grid-img-large {
            width: 58%;
            height: 200px;
            object-fit: cover;
            border-radius: 6px;
        }
        .grid-img-small {
            width: 38%;
            height: 200px;
            object-fit: cover;
            border-radius: 6px;
        }

        /* Pengertian Slideshow */
        .pengertian-slideshow {
            position: relative;
            width: 100%;
            height: 440px;
            border-radius: 6px;
            overflow: hidden;
        }
        .pengertian-slide {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            opacity: 0;
            transition: opacity 0.9s ease;
        }
        .pengertian-slide.active { opacity: 1; }

        /* Tujuan fade */
        .tujuan-slide-wrap {
            position: relative;
            min-height: 80px;
        }
        .tujuan-slide {
            position: absolute;
            top: 0; left: 0;
            opacity: 0;
            transition: opacity 0.7s ease;
            line-height: 1.8;
            font-size: 1em;
            color: #555;
            margin: 0;
        }
        .tujuan-slide.active { opacity: 1; position: relative; }
        .tujuan-dots {
            display: flex;
            gap: 7px;
            margin-top: 14px;
        }
        .tujuan-dot {
            width: 6px; height: 6px; border-radius: 50%;
            background: #ccc; cursor: pointer;
            transition: background 0.2s, transform 0.2s;
        }
        .tujuan-dot.active { background: #471407; transform: scale(1.3); }

        /* Split Section */
        .split-section {
            display: flex;
            gap: 50px;
            align-items: center;
        }
        .image-large-left {
            width: 34%;
        }
        .image-large-right {
            width: 50%;
            border-radius: 6px;
        }
        .image-large-left img, .image-large-right img {
            width: 100%;
            height: auto;
            object-fit: cover;
            display: block;
        }
        .image-large-left img {
            height: 440px;
        }
        .image-large-right img {
            height: 300px;
            border-radius: 6px;
        }
        .text-block-left, .text-block-right {
            width: 50%;
        }
        .section-subtitle {
            font-size: 1.6em;
            font-family: 'Poppins', sans-serif;
            font-weight: 700;
            margin-bottom: 2px;
            letter-spacing: 3px;
        }
        .section-paragraph {
            line-height: 1.8;
            font-size: 1em;
            text-align: left;
            margin-bottom: 1px;
        }
        .section-content {
            padding: 50px 10%;
        }
        .light-bg {
            background-color: #ffffff;
            color: #333333;
        }

        /* Jenis Konservasi - SLIDER */
        .jenis-konservasi-section {
            padding: 80px 10%;
            background-color: #171717;
            color: #ffffff;
            overflow: hidden;
        }
        .section-main-title {
            font-size: 1.6em;
            font-family: 'Poppins', sans-serif;
            font-weight: 700;
            letter-spacing: 4px;
            margin-bottom: 50px;
            text-align: center;
            width: 100%;
            display: block;
        }
        .jenis-slider-wrapper {
            position: relative;
            max-width: 1100px;
            margin: 0 auto;
        }
        .jenis-slider-track {
            position: relative;
        }
        .jenis-slide {
            display: none;
            gap: 60px;
            align-items: center;
            box-sizing: border-box;
            opacity: 0;
            animation: jenisfade 2s ease forwards;
        }
        .jenis-slide.active {
            display: flex;
        }
        @keyframes jenisfade {
            from { opacity: 0; }
            to   { opacity: 1; }
        }
        .jenis-slide-img {
            width: 44%;
            flex-shrink: 0;
        }
        .jenis-slide-img img {
            width: 100%;
            height: 235px;
            object-fit: cover;
            display: block;
            border-radius: 10px;
        }
        .jenis-slide-img .caption-text {
            text-align: center;
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            font-size: 0.82em;
            letter-spacing: 2px;
            background-color: #222;
            padding: 10px 0;
            color: #ddd;
            border-radius: 0 0 10px 10px;
            margin-top: -4px;
        }
        .jenis-slide-text {
            flex: 1;
        }
        .jenis-slide-text h3 {
            font-size: 1.6em;
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            margin-bottom: 14px;
            color: #fff;
        }
        .jenis-slide-text p {
            line-height: 1.85;
            font-size: 0.97em;
            color: #bbb;
        }
        .jenis-slide-text .note-text {
            margin-top: 20px;
            font-size: 0.88em;
            line-height: 1.75;
            border-top: 1px solid #333;
            padding-top: 16px;
            color: #888;
        }
        .jenis-slider-nav {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 20px;
            margin-top: 40px;
        }
        .jenis-arrow {
            background: none;
            border: 1px solid #444;
            color: #fff;
            width: 42px;
            height: 42px;
            border-radius: 50%;
            font-size: 18px;
            cursor: pointer;
            transition: background 0.2s, border-color 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .jenis-arrow:hover { background: rgba(255,255,255,0.08); border-color: #888; }
        .jenis-dots { display: flex; gap: 8px; align-items: center; }
        .jenis-dot {
            width: 7px; height: 7px; border-radius: 50%;
            background: #444; cursor: pointer; transition: background 0.2s, transform 0.2s;
        }
        .jenis-dot.active { background: #fff; transform: scale(1.3); }

        /* Peran Manusia Slider */
        .peran-section {
            background-color: #0d1a0e;
            padding: 80px 10%;
            color: #fff;
            overflow: hidden;
        }
        .peran-slider-wrapper {
            max-width: 1200px;
            margin: 0 auto;
            position: relative;
        }
        .peran-slider-track {
            display: flex;
            transition: transform 0.5s ease;
        }
        .peran-slide {
            min-width: 100%;
            display: flex;
            gap: 60px;
            align-items: center;
        }
        .peran-slide-text { flex: 1; }
        .peran-slide-text h3 {
            font-size: 1.6em;
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            margin-bottom: 16px;
            border-top: 1px solid #444;
            padding-top: 20px;
        }
        .peran-slide-text p {
            line-height: 1.8;
            font-size: 1em;
            color: #ccc;
        }
        .peran-slide-img { width: 40%; flex-shrink: 0; }
        .peran-slide-img img { width: 100%; height: 280px; object-fit: cover; }
        .peran-slider-nav {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 20px;
            margin-top: 36px;
        }

        /* Filter Tombol */
        .kegiatan-filter {
            display: flex;
            justify-content: center;
            gap: 12px;
            margin-bottom: 44px;
        }
        .filter-btn {
            font-family: 'Poppins', sans-serif;
            font-size: 0.88em;
            font-weight: 600;
            letter-spacing: 1.5px;
            padding: 10px 28px;
            border-radius: 30px;
            border: 2px solid #471407;
            background: transparent;
            color: #471407;
            cursor: pointer;
            transition: background 0.2s, color 0.2s;
        }
        .filter-btn:hover,
        .filter-btn.active {
            background: #471407;
            color: #fff;
        }

        /* Kegiatan Konservasi */
        .kegiatan-section {
            background-color: #ffffff;
            padding: 80px 10%;
        }
        .kegiatan-wrapper {
            max-width: 1200px;
            margin: auto;
        }
        .kegiatan-title {
            font-size: 1.5em;
            font-family: 'Poppins', sans-serif;
            font-weight: 700;
            letter-spacing: 3px;
            text-align: center;
            color: #471407;
            margin-bottom: 8px;
        }
        .kegiatan-subtitle {
            text-align: center;
            color: #777;
            font-size: 0.95em;
            margin-bottom: 50px;
        }
        .kegiatan-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 30px;
        }
        .kegiatan-card {
            background: #fff;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 3px 15px rgba(0,0,0,0.08);
            transition: transform 0.2s, box-shadow 0.2s;
            display: flex;
            flex-direction: column;
            border: 1px solid #eee;
        }
        .kegiatan-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 25px rgba(71,20,7,0.13);
        }
        .kegiatan-img-wrap img {
            width: 100%;
            height: 200px;
            object-fit: cover;
            display: block;
        }
        .kegiatan-no-img {
            width: 100%;
            height: 200px;
            background: linear-gradient(135deg, #471407, #7b230d);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3.5em;
            color: white;
        }
        .kegiatan-body {
            padding: 20px;
            display: flex;
            flex-direction: column;
            flex: 1;
        }
        .kegiatan-body h3 {
            font-size: 1.05em;
            color: #471407;
            margin-bottom: 10px;
            line-height: 1.4;
        }
        .kegiatan-desc {
            font-size: 0.88em;
            color: #333;
            line-height: 1.7;
            margin-bottom: 16px;
            flex: 1;
        }
        .kegiatan-meta {
            display: flex;
            flex-direction: column;
            gap: 5px;
            border-top: 1px solid #eee;
            padding-top: 12px;
            margin-top: auto;
        }
        .kegiatan-meta span {
            font-size: 0.82em;
            color: #555;
        }
        .kegiatan-empty {
            text-align: center;
            color: #999;
            grid-column: 1 / -1;
            padding: 40px;
        }

        /* Responsive Konservasi */
        @media (max-width: 1024px) {
            .section-content { padding: 40px 5%; }
            .konservasi-header { padding: 50px 5%; }
            .konservasi-header .content-wrapper { margin-bottom: 50px; }
            .header-content-flex { flex-direction: column; align-items: center; gap: 20px; }
            .header-text-container { width: 100%; }
            .header-text-container h1 { text-align: center; padding-right: 0; margin-top: 10px; font-size: 2em; }
            .header-image-grid { width: 100%; justify-content: center; }
            .intro-text { padding-left: 0; text-align: center; }
            .split-section { flex-direction: column; gap: 30px; }
            .image-large-left, .image-large-right, .text-block-left, .text-block-right { width: 100%; }
            .image-large-left img { height: 350px; }
            .image-large-right img { height: 250px; }
            .jenis-konservasi-section { padding: 50px 5%; }
            .jenis-konservasi-grid { grid-template-columns: 1fr; gap: 30px; padding: 0 5%; }
            .kegiatan-section { padding: 60px 5%; }
        }

        @media (max-width: 600px) {
            .konservasi-header { padding: 30px 5%; padding-bottom: 15px; }
            .konservasi-header .content-wrapper { margin-bottom: 30px; }
            .header-text-container h1 { font-size: 1.8em; margin-top: 0; }
            .header-image-grid { flex-direction: column; gap: 10px; }
            .grid-img-large, .grid-img-small { width: 100%; height: 120px; }
            .intro-text { font-size: 0.9em; }
            .section-subtitle { font-size: 1.4em; }
            .section-paragraph { font-size: 0.9em; }
            .jenis-konservasi-section { padding: 30px 5%; }
            .jenis-konservasi-grid { gap: 30px; }
            .kegiatan-section { padding: 40px 5%; }
            .kegiatan-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <?php require 'templates/navbar.php'; ?>

    <section class="konservasi-header">
        <div class="content-wrapper">
            <div class="header-content-flex">
                <div class="header-text-container">
                    <h1>KONSERVASI <br>FLORA & FAUNA</h1>
                    <p class="intro-text">Indonesia dengan kekayaan flora dan fauna endemiknya, adalah warisan alam yang wajib kita lestarikan. Kelestarian alam ini sebagai tanggung jawab bersama yang harus dijaga.</p>
                </div>
                <div class="header-image-grid">
                    <img src="img/tamanasional.jpg" alt="Pintu Masuk Taman Nasional" class="grid-img-large">
                    <img src="img/konservasi.jpg" alt="Petugas menanam tanaman" class="grid-img-small">
                </div>
            </div>
        </div>
    </section>

    <section class="section-content light-bg">
        <div class="split-section">
            <div class="image-large-left">
                <div class="pengertian-slideshow" id="pengertian-slideshow">
                    <?php if (!empty($header_imgs)): foreach ($header_imgs as $pi => $pimg): ?>
                    <img src="/flona/admin/uploads/<?= htmlspecialchars($pimg['gambar']) ?>"
                         alt="<?= htmlspecialchars($pimg['keterangan'] ?? '') ?>"
                         class="pengertian-slide<?= $pi===0?' active':'' ?>">
                    <?php endforeach; endif; ?>
                </div>
            </div>
            <div class="text-block-right">
                <h2 class="section-subtitle">PENGERTIAN</h2>
                <p class="section-paragraph">Serangkaian upaya untuk melindungi, melestarikan, dan mengembalikan spesies tumbuhan (flora) dan hewan (fauna) serta ekosistemnya dari ancaman kepunahan dan kerusakan, demi menjaga keanekaragaman hayati untuk jangka panjang. Sederhananya, ini adalah tindakan kita untuk menjaga agar kekayaan alam, baik itu tumbuhan maupun hewan, tidak musnah, sehingga tetap bisa dinikmati oleh generasi mendatang dan menjaga keseimbangan ekosistem.</p>
            </div>
        </div>
    </section>

    <section class="section-content light-bg">
        <div class="split-section">
            <div class="text-block-left">
                <h2 class="section-subtitle">TUJUAN</h2>
                <div class="tujuan-slide-wrap" id="tujuan-wrap">
                    <?php foreach ($tujuan_list as $ti => $tj): ?>
                    <p class="tujuan-slide<?= $ti===0?' active':'' ?>"><?= htmlspecialchars($tj['isi']) ?></p>
                    <?php endforeach; ?>
                </div>
                <div class="tujuan-dots" id="tujuan-dots">
                    <?php foreach ($tujuan_list as $ti => $tj): ?>
                    <span class="tujuan-dot<?= $ti===0?' active':'' ?>" onclick="goTujuan(<?= $ti ?>)"></span>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="image-large-right"><img src="img/people.jpeg" alt="Petugas konservasi dengan burung"></div>
        </div>
    </section>

    <section class="jenis-konservasi-section" id="section-jenis-konservasi">
        <h2 class="section-main-title">JENIS KONSERVASI</h2>
        <div class="jenis-slider-wrapper">
            <div class="jenis-slider-track" id="jenis-track">
                <?php if (empty($jenis_list)): ?>
                <div class="jenis-slide" style="justify-content:center;color:#aaa;">Belum ada data jenis konservasi.</div>
                <?php else: foreach ($jenis_list as $idx2 => $j): ?>
                <div class="jenis-slide<?= $idx2===0?' active':'' ?>" data-id="<?= (int)$j['id'] ?>">
                    <div class="jenis-slide-img">
                        <?php if (!empty($j['gambar'])): ?>
                        <img src="/flona/admin/uploads/<?= htmlspecialchars($j['gambar']) ?>" alt="<?= htmlspecialchars($j['nama']) ?>">
                        <?php else: ?>
                        <div style="width:100%;height:320px;background:#2e2e2e;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:3em;">🌿</div>
                        <?php endif; ?>
                        <p class="caption-text"><?= strtoupper(htmlspecialchars($j['nama'])) ?></p>
                    </div>
                    <div class="jenis-slide-text">
                        <h3><?= htmlspecialchars($j['nama']) ?></h3>
                        <p><?= nl2br(htmlspecialchars($j['deskripsi'] ?? '')) ?></p>
                        <?php if (!empty($j['peran_manusia'])): ?>
                        <p class="note-text">
                            <?= nl2br(htmlspecialchars($j['peran_manusia'])) ?>
                        </p>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; endif; ?>
            </div>
            <?php if (count($jenis_list) > 1): ?>
            <div class="jenis-slider-nav">
                <button class="jenis-arrow" onclick="slideJenis(-1)">←</button>
                <div class="jenis-dots" id="jenis-dots">
                    <?php for ($i = 0; $i < count($jenis_list); $i++): ?>
                    <div class="jenis-dot <?= $i===0?'active':'' ?>" onclick="goJenis(<?= $i ?>)"></div>
                    <?php endfor; ?>
                </div>
                <button class="jenis-arrow" onclick="slideJenis(1)">→</button>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- KEGIATAN KONSERVASI udah dari db -->
    <section class="kegiatan-section" id="section-kegiatan-konservasi">
        <div class="kegiatan-wrapper">
            <h2 class="kegiatan-title">KEGIATAN KONSERVASI</h2>
            <p class="kegiatan-subtitle">Dokumentasi upaya nyata pelestarian flora &amp; fauna Indonesia</p>
            <div class="kegiatan-filter">
                <button class="filter-btn active" onclick="filterKegiatan('semua', this)">SEMUA</button>
                <button class="filter-btn" onclick="filterKegiatan('insitu', this)">IN-SITU</button>
                <button class="filter-btn" onclick="filterKegiatan('eksitu', this)">EX-SITU</button>
            </div>
            <div class="kegiatan-grid">
                <?php if ($data_konservasi && $data_konservasi->num_rows > 0):
                    while ($k = $data_konservasi->fetch_assoc()): ?>
                <div class="kegiatan-card" data-kelompok="<?= htmlspecialchars($k['kelompok'] ?? 'insitu') ?>" data-id="<?= (int)$k['id'] ?>">
                    <div class="kegiatan-img-wrap">
                        <?php if (!empty($k['gambar'])): ?>
                            <img src="/flona/admin/uploads/<?= htmlspecialchars($k['gambar']) ?>" alt="<?= htmlspecialchars($k['judul']) ?>">
                        <?php else: ?>
                            <div class="kegiatan-no-img">🌿</div>
                        <?php endif; ?>
                    </div>
                    <div class="kegiatan-body">
                        <h3><?= htmlspecialchars($k['judul']) ?></h3>
                        <?php if (!empty($k['deskripsi'])): ?>
                            <p class="kegiatan-desc"><?= nl2br(htmlspecialchars($k['deskripsi'])) ?></p>
                        <?php endif; ?>
                        <div class="kegiatan-meta">
                            <?php if (!empty($k['lokasi'])): ?>
                                <span>📍 <?= htmlspecialchars($k['lokasi']) ?></span>
                            <?php endif; ?>
                            <?php if (!empty($k['tanggal_kegiatan'])): ?>
                                <span>📅 <?= date('d M Y', strtotime($k['tanggal_kegiatan'])) ?></span>
                            <?php endif; ?>
                            <?php if (!empty($k['penyelenggara'])): ?>
                                <span>🏛️ <?= htmlspecialchars($k['penyelenggara']) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endwhile;
                else: ?>
                <p class="kegiatan-empty">Belum ada data kegiatan konservasi.</p>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <?php require 'templates/footer.php'; ?>

    <script>
    var jenisIdx = 0;
    var jenisTotal = <?= count($jenis_list) ?>;
    var slides = document.querySelectorAll('#jenis-track .jenis-slide');
    // Init: show first
    if (slides.length > 0) slides[0].classList.add('active');
    function slideJenis(dir) { goJenis((jenisIdx + dir + jenisTotal) % jenisTotal); }
    function goJenis(i) {
        slides[jenisIdx].classList.remove('active');
        jenisIdx = i;
        slides[jenisIdx].classList.add('active');
        document.querySelectorAll('#jenis-dots .jenis-dot').forEach(function(d, idx) {
            d.classList.toggle('active', idx === i);
        });
    }

    function filterKegiatan(kelompok, btn) {
        document.querySelectorAll('.filter-btn').forEach(function(b) { b.classList.remove('active'); });
        btn.classList.add('active');
        document.querySelectorAll('.kegiatan-card').forEach(function(card) {
            if (kelompok === 'semua' || card.dataset.kelompok === kelompok) {
                card.style.display = '';
            } else {
                card.style.display = 'none';
            }
        });
    }

    (function(){
        var imgs = document.querySelectorAll('#pengertian-slideshow .pengertian-slide');
        if (imgs.length < 2) return;
        var cur = 0;
        setInterval(function(){
            imgs[cur].classList.remove('active');
            cur = (cur + 1) % imgs.length;
            imgs[cur].classList.add('active');
        }, 3000);
    })();

    // ── Tujuan slide 
    var tujuanIdx = 0;
    var tujuanSlides = document.querySelectorAll('#tujuan-wrap .tujuan-slide');
    var tujuanDots   = document.querySelectorAll('#tujuan-dots .tujuan-dot');
    function goTujuan(i) {
        tujuanSlides[tujuanIdx].classList.remove('active');
        tujuanDots[tujuanIdx].classList.remove('active');
        tujuanIdx = i;
        tujuanSlides[tujuanIdx].classList.add('active');
        tujuanDots[tujuanIdx].classList.add('active');
    }
    if (tujuanSlides.length > 1) {
        setInterval(function(){ goTujuan((tujuanIdx + 1) % tujuanSlides.length); }, 6000);
    }

    // ── AUTO-NAVIGATE dari Search (?highlight=ID&tipe=kegiatan|jenis) ────────
    (function() {
        var params  = new URLSearchParams(window.location.search);
        var hlId    = params.get('highlight');
        var hlTipe  = params.get('tipe') || 'kegiatan';
        if (!hlId) return;

        if (hlTipe === 'jenis') {
            // Cari slide jenis yang cocok, aktifkan, lalu scroll ke sana posisinya tmpatnya ok
            var targetIdx = -1;
            slides.forEach(function(sl, idx) {
                if (String(sl.dataset.id) === String(hlId)) targetIdx = idx;
            });
            if (targetIdx >= 0) {
                goJenis(targetIdx);
            }
            // Scroll ke section jenis konservasi
            var sec = document.getElementById('section-jenis-konservasi');
            if (sec) setTimeout(function() { sec.scrollIntoView({ behavior: 'smooth', block: 'start' }); }, 200);

        } else {
            // Kegiatan konservasi — scroll ke section, lalu highlight card
            var sec = document.getElementById('section-kegiatan-konservasi');
            if (sec) {
                setTimeout(function() {
                    sec.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    // Cari card dengan data-id yg cocok dan highlight
                    setTimeout(function() {
                        var targetCard = document.querySelector('.kegiatan-card[data-id="' + hlId + '"]');
                        if (targetCard) {
                            targetCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
                            targetCard.style.transition = 'box-shadow 0.3s, outline 0.3s';
                            targetCard.style.outline = '3px solid #471407';
                            targetCard.style.boxShadow = '0 0 0 6px rgba(71,20,7,0.18)';
                            setTimeout(function() {
                                targetCard.style.outline = '';
                                targetCard.style.boxShadow = '';
                            }, 3000);
                        }
                    }, 600);
                }, 200);
            }
        }
    })();
    </script>
</body>
</html>