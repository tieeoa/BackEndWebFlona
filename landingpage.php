<?php
if (session_status() === PHP_SESSION_NONE) {
    session_name('user_session');
    session_start();
}

require_once 'api/config/database.php';


// Ambil data hero untuk slideshow
$hero_list = [];
$data_hero = $conn->query("SELECT * FROM hero_images ORDER BY urutan ASC, created_at ASC");
if ($data_hero) {
    while ($row = $data_hero->fetch_assoc()) $hero_list[] = $row;
}

// Fallback jika kosong
if (empty($hero_list)) {
    $hero_list = [
        ['judul' => 'KEPULAUAN YANG UNIK & MEMILIKI KEANEKARAGAMAN HAYATI', 'gambar' => null]
    ];
}

// Ambil data fakta unik
$fakta_list = [];
$data_fakta = $conn->query("SELECT * FROM fakta_unik ORDER BY created_at DESC");
if ($data_fakta) {
    while ($row = $data_fakta->fetch_assoc()) $fakta_list[] = $row;
}

// Ambil fauna peralihan
$fauna_peralihan = null;
$fp = $conn->query("SELECT * FROM fauna_peralihan ORDER BY id ASC LIMIT 1");
if ($fp && $row = $fp->fetch_assoc()) $fauna_peralihan = $row;

// Ambil fauna peralihan list untuk slideshow
$fauna_peralihan_list = [];
$fp_all = $conn->query("SELECT * FROM fauna_peralihan ORDER BY id ASC");
if ($fp_all) {
    while ($row = $fp_all->fetch_assoc()) $fauna_peralihan_list[] = $row;
}

// Ambil bunga nasional
$bunga_nasional = [];
$bn = $conn->query("SELECT * FROM flora WHERE kategori='nasional' ORDER BY created_at ASC LIMIT 3");
if ($bn) {
    while ($row = $bn->fetch_assoc()) $bunga_nasional[] = $row;
}

$active_page = 'home';

// Ambil keyword pencarian (dari navbar search)
$search_keyword = isset($_GET['q']) ? trim($_GET['q']) : (isset($_GET['search']) ? trim($_GET['search']) : '');

// Ambil id fakta yang mau di-highlight (dari search.php)
$highlight_id = isset($_GET['highlight']) ? (int)$_GET['highlight'] : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Flona - Kekayaan Alam Indonesia</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        /* ========== HERO SLIDESHOW ========== */
        .hero-section {
            position: relative;
            height: 80vh;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: flex-start;
            padding: 0 5%;
            color: white;
        }

        .hero-slides {
            position: absolute;
            top: 0; left: 0;
            width: 100%; height: 100%;
            z-index: 0;
        }

        .hero-slide {
            position: absolute;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background-size: cover;
            background-position: center center;
            background-repeat: no-repeat;
            opacity: 0;
            transition: opacity 1s ease-in-out;
        }

        .hero-slide.active {
            opacity: 1;
        }

        /* Fallback jika tidak ada hero image */
        .hero-slide-fallback {
            background: linear-gradient(135deg, #1a5f3a, #0d2e1a);
        }

        .hero-overlay {
            display: none;
        }

        .hero-content {
            position: relative;
            z-index: 2;
            text-shadow: 2px 2px 6px rgba(0,0,0,0.6);
        }

        .hero-title {
            font-family: 'Poppins';
            font-size: 2.1em;
            line-height: 1.4;
            width: 50%;
        }

        /* Indikator dot slideshow */
        .hero-dots {
            position: absolute;
            bottom: 20px;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            gap: 10px;
            z-index: 3;
        }

        .hero-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: rgba(255,255,255,0.5);
            cursor: pointer;
            border: none;
            transition: background 0.3s, transform 0.3s;
        }

        .hero-dot.active {
            background: white;
            transform: scale(1.3);
        }

        /* ========== STYLE FAKTA UNIK ========== */
        .unique-facts-section {
            padding: 80px 5%;
            display: flex;
            gap: 5%;
            align-items: center;
        }

        .facts-title {
            font-family: 'Poppins', sans-serif; font-weight: 700;
            color: black;
            font-size: 2.5em;
            font-weight: bold;
            width: 15%;
            min-width: 150px;
            padding-top: 20px;
            line-height: 1.2;
        }

        .facts-cards-wrapper {
            width: 70%;
            position: relative;
        }

        .facts-cards {
            display: flex;
            gap: 20px;
            overflow: hidden;
        }

        .facts-slider-track {
            display: flex;
            gap: 20px;
            transition: transform 0.4s ease;
            width: 100%;
        }

        .fact-card {
            position: relative;
            min-width: calc((100% - 40px) / 3);
            height: 350px;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
            color: white;
            text-align: center;
            flex-shrink: 0;
            transition: transform 0.3s ease;
        }

        .fact-card img {
            width: 100%; height: 100%;
            object-fit: cover;
            position: absolute;
            top: 0; left: 0;
            z-index: 1;
        }

        .fact-card:hover { transform: scale(1.02); }

        .slider-btn {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            background: rgba(71,20,7,0.85);
            color: white;
            border: none;
            border-radius: 50%;
            width: 38px; height: 38px;
            font-size: 18px;
            cursor: pointer;
            z-index: 10;
            display: none;
            align-items: center;
            justify-content: center;
            transition: background 0.2s;
        }
        .slider-btn:hover { background: #7b230d; }
        .slider-btn.prev { left: -19px; }
        .slider-btn.next { right: -19px; }

        .card-content {
            position: absolute;
            bottom: 0; left: 0;
            width: 100%;
            padding: 20px;
            z-index: 2;
            background: linear-gradient(to top, rgba(0,0,0,0.8), rgba(0,0,0,0));
        }

        .card-content h3 {
            font-size: 1.3em;
            margin-bottom: 20px;
            text-align: right;
        }

        .card-content p {
            text-align: right;
            line-height: 1.5;
            font-size: 1.1em;
            margin-top: 30px;
        }

        /* ========== SECTION FAUNA & FLORA ========== */
        .transition-fauna-section {
            background-color: #333;
            height: 60vh;
            display: flex;
            align-items: center;
            color: white;
            position: relative;
            overflow: hidden;
        }

        .transition-fauna-section::before {
            content: "";
            position: absolute;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background: rgba(0,0,0,0.6);
            z-index: 1;
        }

        /* ── Slides background fauna ── */
        .fauna-slides {
            position: absolute;
            top: 0; left: 0;
            width: 100%; height: 100%;
            z-index: 0;
        }
        .fauna-slide {
            position: absolute;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            opacity: 0;
            transition: opacity 1s ease-in-out;
        }
        .fauna-slide.active { opacity: 1; }

        /* Dot indikator */
        .fauna-dots {
            position: absolute;
            bottom: 18px;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            gap: 10px;
            z-index: 3;
        }
        .fauna-dot {
            width: 10px; height: 10px;
            border-radius: 50%;
            background: rgba(255,255,255,0.4);
            cursor: pointer;
            border: none;
            transition: background 0.3s, transform 0.3s;
        }
        .fauna-dot.active { background: white; transform: scale(1.3); }

        .transition-content {
            padding: 0 5%;
            width: 60%;
            z-index: 1;
        }

        .transition-content h2 {
            font-size: 2em;
            margin-bottom: 10px;
            border-bottom: 2px solid white;
            display: inline-block;
            padding-bottom: 5px;
        }

        .transition-content p {
            margin-bottom: 20px;
            font-size: 1.1em;
            line-height: 1.5;
            text-align: left;
            max-width: 100%;
        }

        .read-more-btn {
            background-color: transparent;
            color: white;
            border: 2px solid white;
            padding: 10px 20px;
            cursor: pointer;
            font-weight: bold;
            transition: background-color 0.3s;
        }

        .read-more-btn:hover {
            background-color: white;
            color: #333;
        }

        .national-flora-section {
            background-color: #100700;
            color: white;
            padding: 50px 5%;
        }

        .flora-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 50px;
            gap: 5%;
        }

        .flora-header h2 {
            font-family: 'Poppins', sans-serif; font-weight: 700;
            font-size: 1.8em;
            font-weight: bold;
            width: 35%;
        }

        .flora-header p {
            width: 50%;
            font-size: 1.1em;
            line-height: 1.4;
            margin-top: 10px;
        }

        .flora-cards {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            width: 70%;
            margin: 0 auto;
        }

        .flora-card {
            position: relative;
            height: 350px;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 10px rgba(0,0,0,0.3);
            text-align: center;
            transition: transform 0.3s ease;
        }

        .flora-card:hover { transform: scale(1.05); }

        .flora-card img {
            width: 100%; height: 100%;
            object-fit: cover;
            position: absolute;
            top: 0; left: 0;
            z-index: 1;
        }

        .flora-card-content {
            position: absolute;
            bottom: 0; left: 0;
            width: 100%;
            padding: 25px 20px;
            z-index: 2;
            background: linear-gradient(to top, rgba(0,0,0,0.7), rgba(0,0,0,0.1));
        }

        .flora-card-content p { font-size: 1.2em; }
        .flora-card-content span { font-style: italic; font-size: 0.9em; display: block; }

        /* MODAL FAUNA PERALIHAN */
        #modal-fauna-read-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(10,10,10,0.85);
            z-index: 99999;
            justify-content: center;
            align-items: center;
            padding: 20px;
            backdrop-filter: blur(4px);
        }
        #fauna-read-card {
            background: #fff;
            border-radius: 24px;
            overflow: hidden;
            width: 100%;
            max-width: 800px;
            max-height: 90vh;
            display: flex;
            flex-direction: column;
            box-shadow: 0 30px 80px rgba(0,0,0,0.55);
            animation: fadeSlideUp 0.3s ease;
        }
        @keyframes fadeSlideUp {
            from { opacity:0; transform: translateY(30px); }
            to   { opacity:1; transform: translateY(0); }
        }
        #fauna-read-hero {
            position: relative;
            height: 180px;
            flex-shrink: 0;
            overflow: hidden;
        }
        #fauna-read-hero img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        #fauna-read-hero-overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(to top, rgba(20,6,2,0.92) 0%, rgba(0,0,0,0.25) 60%, transparent 100%);
        }
        #fauna-read-hero-content {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            padding: 16px 28px 16px;
        }
        #fauna-read-hero-content .badge {
            display: inline-block;
            background: #a0330f;
            color: #fff;
            font-family: 'Poppins', sans-serif;
            font-size: 0.65em;
            font-weight: 600;
            letter-spacing: 2px;
            text-transform: uppercase;
            padding: 4px 12px;
            border-radius: 20px;
            margin-bottom: 8px;
        }
        #fauna-read-hero-content h2 {
            font-family: 'Poppins', sans-serif;
            font-size: 1.3em;
            font-weight: 800;
            color: #fff;
            margin: 0;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            text-shadow: 0 2px 8px rgba(0,0,0,0.4);
            line-height: 1.3;
        }
        #fauna-read-body {
            padding: 28px 32px 36px;
            overflow-y: auto;
            flex: 1;
            max-height: calc(90vh - 180px);
        }
        #fauna-read-body .divider {
            width: 48px;
            height: 3px;
            background: linear-gradient(to right, #a0330f, #e08060);
            border-radius: 2px;
            margin-bottom: 20px;
        }
        #fauna-read-body p {
            font-family: 'Poppins', sans-serif;
            color: #2a2a2a;
            font-size: 1em;
            line-height: 1.8;
            margin: 0;
            text-align: justify;
        }
        #fauna-read-close {
            position: absolute;
            top: 12px;
            right: 14px;
            background: rgba(0,0,0,0.55);
            border: none;
            color: #fff;
            font-size: 1.2em;
            cursor: pointer;
            border-radius: 50%;
            width: 34px;
            height: 34px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.2s;
            backdrop-filter: blur(4px);
            z-index: 10;
        }
        #fauna-read-close:hover {
            background: rgba(160,51,15,0.9);
        }

        @media (max-width: 1024px) {
            .unique-facts-section { flex-direction: column; gap: 30px; }
            .facts-title { width: 100%; text-align: center; }
            .facts-cards-wrapper { width: 100%; }
            .fact-card { min-width: calc((100% - 20px) / 2); }
            .transition-content { width: 80%; }
            .flora-header { flex-direction: column; gap: 20px; }
            .flora-header h2, .flora-header p { width: 100%; }
            .flora-cards { width: 90%; grid-template-columns: repeat(2, 1fr); }
        }

        @media (max-width: 600px) {
            .hero-title { font-size: 1.5em; width: 100%; text-align: center; }
            .hero-section { justify-content: center; text-align: center; }
            .unique-facts-section { padding: 40px 5%; }
            .fact-card { min-width: calc(100% - 20px); }
            .transition-fauna-section { height: auto; min-height: 50vh; }
            .transition-content { width: 100%; text-align: center; }
            .transition-content h2 { font-size: 1.5em; }
            .transition-content p { font-size: 0.95em; text-align: center; }
            .flora-cards { width: 100%; grid-template-columns: 1fr; gap: 20px; }
            .flora-card { height: 280px; }
            .slider-btn.prev { left: -10px; width: 30px; height: 30px; font-size: 14px; }
            .slider-btn.next { right: -10px; width: 30px; height: 30px; font-size: 14px; }
            #fauna-read-card { max-width: 95%; }
            #fauna-read-hero { height: 140px; }
            #fauna-read-body { padding: 20px; }
            #fauna-read-body p { font-size: 0.9em; line-height: 1.7; }
        }

        .search-highlight {
            outline: 3px solid #f5a623;
            box-shadow: 0 0 0 6px rgba(245,166,35,0.35);
            animation: pulseHighlight 1.5s ease 2;
        }
        @keyframes pulseHighlight {
            0%   { box-shadow: 0 0 0 6px rgba(245,166,35,0.35); }
            50%  { box-shadow: 0 0 0 14px rgba(245,166,35,0); }
            100% { box-shadow: 0 0 0 6px rgba(245,166,35,0.35); }
        }
    </style>
</head>
<body>
    <?php require 'templates/navbar.php'; ?>
    <script>
    var SEARCH_KEYWORD = <?= json_encode(strtolower($search_keyword)) ?>;
    // ID fakta yang mau di-highlight
    var HIGHLIGHT_ID = <?= json_encode($highlight_id) ?>;
    </script>
    <section class="hero-section" id="home">
        <div class="hero-slides">
            <?php if (!empty($hero_list)): ?>
                <?php foreach ($hero_list as $i => $h): ?>
                <div class="hero-slide <?= $i === 0 ? 'active' : '' ?>"
                     style="background-image: url('admin/uploads/<?= htmlspecialchars($h['gambar']) ?>');"
                     data-judul="<?= htmlspecialchars($h['judul']) ?>">
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="hero-slide hero-slide-fallback active"></div>
            <?php endif; ?>
        </div>

        <div class="hero-overlay"></div>

        <div class="hero-content">
            <h1 class="hero-title" id="hero-judul-text">
                <?= !empty($hero_list) ? htmlspecialchars($hero_list[0]['judul']) : 'KEPULAUAN YANG UNIK &amp; MEMILIKI KEANEKARAGAMAN HAYATI' ?>
            </h1>
        </div>

        <?php if (count($hero_list) > 1): ?>
        <div class="hero-dots" id="hero-dots">
            <?php foreach ($hero_list as $i => $h): ?>
            <button class="hero-dot <?= $i === 0 ? 'active' : '' ?>" onclick="heroGoTo(<?= $i ?>)"></button>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </section>

    <!-- FAKTA UNIK -->
    <section class="unique-facts-section" id="fakta-unik">
        <div class="facts-title">FAKTA UNIK</div>
        <div class="facts-cards-wrapper">
            <button class="slider-btn prev" id="fakta-prev" onclick="faktaSlide(-1)">&#8249;</button>
            <div class="facts-cards">
                <div class="facts-slider-track" id="fakta-track">
            <?php if (empty($fakta_list)): ?>
                <p style="color:#777;">Belum ada fakta unik.</p>
            <?php else: ?>
                <?php foreach ($fakta_list as $f): ?>
                <div class="fact-card" id="fakta-<?= $f['id'] ?>" data-search="<?= htmlspecialchars(strtolower($f['judul']." ".$f['deskripsi'])) ?>">
                    <img src="admin/uploads/<?= htmlspecialchars($f['gambar']) ?>"
                         alt="<?= htmlspecialchars($f['judul']) ?>"
                         onerror="this.src='img/komodo.png'">
                    <div class="card-content">
                        <h3><?= htmlspecialchars(strtoupper($f['judul'])) ?></h3>
                        <p><?= htmlspecialchars($f['deskripsi']) ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
                </div>
            </div>
            <button class="slider-btn next" id="fakta-next" onclick="faktaSlide(1)">&#8250;</button>
        </div>
    </section>

    <script>
    (function() {
        const total = <?= count($fakta_list) ?>;
        const track = document.getElementById('fakta-track');
        const prev  = document.getElementById('fakta-prev');
        const next  = document.getElementById('fakta-next');
        let cur = 0;

        function getPerView() {
            if (window.innerWidth <= 600) return 1;
            if (window.innerWidth <= 1024) return 2;
            return 3;
        }

        function update() {
            const perView = getPerView();
            const max = Math.max(0, total - perView);
            cur = Math.min(cur, max);

            const containerW = track.parentElement.offsetWidth;
            const gap = 20;
            const cardW = (containerW - gap * (perView - 1)) / perView;
            track.style.transform = `translateX(-${cur * (cardW + gap)}px)`;

            if (prev) {
                const showBtn = total > perView;
                prev.style.display = showBtn ? 'flex' : 'none';
                prev.disabled = cur === 0;
                prev.style.opacity = cur === 0 ? '0.4' : '1';
            }
            if (next) {
                const showBtn = total > perView;
                next.style.display = showBtn ? 'flex' : 'none';
                next.disabled = cur >= max;
                next.style.opacity = cur >= max ? '0.4' : '1';
            }
        }

        window.faktaSlide = function(dir) {
            const perView = getPerView();
            const max = Math.max(0, total - perView);
            cur = Math.min(Math.max(cur + dir, 0), max);
            update();
        };

        update();
        window.addEventListener('resize', function() { update(); });
    })();
    </script>

    <!-- FAUNA PERALIHAN SECTION -->
    <section class="transition-fauna-section" id="fauna-peralihan">
        <div class="fauna-slides">
            <?php if (!empty($fauna_peralihan_list)): ?>
                <?php foreach ($fauna_peralihan_list as $fi => $fp): ?>
                <div class="fauna-slide <?= $fi === 0 ? 'active' : '' ?>"
                     <?= !empty($fp['gambar_bg']) ? "style=\"background-image:url('admin/uploads/".htmlspecialchars($fp['gambar_bg'])."');\"" : '' ?>>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="fauna-slide active" style="background:#333;"></div>
            <?php endif; ?>
        </div>

        <div class="transition-content">
            <h2><?= $fauna_peralihan ? htmlspecialchars(strtoupper($fauna_peralihan['judul'])) : 'FAUNA PERALIHAN' ?></h2>
            <p><?= $fauna_peralihan ? nl2br(htmlspecialchars($fauna_peralihan['teks'])) : 'Belum ada data.' ?></p>
            <a href="#" onclick="openFaunaReadModal();return false;" class="read-more-btn">BACA LEBIH LANJUT</a>
        </div>

        <?php if (count($fauna_peralihan_list) > 1): ?>
        <div class="fauna-dots" id="fauna-dots">
            <?php foreach ($fauna_peralihan_list as $fi => $fp): ?>
            <button class="fauna-dot <?= $fi === 0 ? 'active' : '' ?>" onclick="faunaGoTo(<?= $fi ?>)"></button>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </section>

    <!-- BUNGA NASIONAL -->
    <section class="national-flora-section" id="flora-nasional">
        <div class="flora-header">
            <h2>MEMILIKI TIGA BUNGA NASIONAL YANG DITETAPKAN</h2>
            <p>Indonesia ingin menunjukkan kepada dunia tentang kekayaan alam dan budaya yang dimiliki, sekaligus menginspirasi upaya pelestarian.</p>
        </div>
        <?php if (empty($bunga_nasional)): ?>
        <p style="text-align:center;color:#888;padding:30px;">Belum ada data bunga nasional.</p>
        <?php else: ?>
        <div class="flora-cards">
            <?php foreach ($bunga_nasional as $bn): ?>
            <div class="flora-card" data-search="<?= htmlspecialchars(strtolower($bn['nama']." ".($bn['nama_latin'] ?? '')." ".($bn['keterangan'] ?? ''))) ?>">
                <img src="admin/uploads/<?= htmlspecialchars($bn['gambar']) ?>"
                     alt="<?= htmlspecialchars($bn['nama']) ?>"
                     onerror="this.src='img/melati.jpg'">
                <div class="flora-card-content">
                    <p><?= htmlspecialchars(strtoupper($bn['nama'])) ?></p>
                    <span>(<?= htmlspecialchars($bn['nama_latin'] ?? '') ?>)</span>
                    <p><?= htmlspecialchars($bn['keterangan'] ?? '') ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </section>

    <?php require 'templates/footer.php'; ?>

    <!-- HERO SLIDESHOW JAVASCRIPTNYAA -->
    <script>
    (function() {
        const slides = document.querySelectorAll('.hero-slide');
        const dots   = document.querySelectorAll('.hero-dot');
        const judulEl = document.getElementById('hero-judul-text');
        const heroData = [
            <?php foreach ($hero_list as $h): ?>
            { judul: <?= json_encode($h['judul']) ?> },
            <?php endforeach; ?>
        ];
        if (slides.length <= 1) return;

        let cur = 0;
        let timer = null;

        function goTo(idx) {
            slides[cur].classList.remove('active');
            if (dots[cur]) dots[cur].classList.remove('active');

            cur = (idx + slides.length) % slides.length;

            slides[cur].classList.add('active');
            if (dots[cur]) dots[cur].classList.add('active');

            if (judulEl && heroData[cur]) {
                judulEl.style.opacity = '0';
                setTimeout(() => {
                    judulEl.textContent = heroData[cur].judul;
                    judulEl.style.opacity = '1';
                }, 400);
            }
        }

        function startTimer() {
            clearInterval(timer);
            timer = setInterval(() => goTo(cur + 1), 5000);
        }

        window.heroGoTo = function(idx) {
            goTo(idx);
            startTimer();
        };

        if (judulEl) {
            judulEl.style.transition = 'opacity 0.4s ease';
        }

        startTimer();
    })();
    </script>

    <!-- FAUNA PERALIHAN JS -->
    <script>
    (function() {
        var fSlides = document.querySelectorAll('.fauna-slide');
        var fDots   = document.querySelectorAll('.fauna-dot');
        if (fSlides.length <= 1) return;
        var cur = 0, timer = null;

        function goTo(idx) {
            fSlides[cur].classList.remove('active');
            if (fDots[cur]) fDots[cur].classList.remove('active');
            cur = (idx + fSlides.length) % fSlides.length;
            fSlides[cur].classList.add('active');
            if (fDots[cur]) fDots[cur].classList.add('active');
        }
        function startTimer() {
            clearInterval(timer);
            timer = setInterval(function(){ goTo(cur + 1); }, 5000);
        }
        window.faunaGoTo  = function(idx) { goTo(idx); startTimer(); };
        startTimer();
    })();
    </script>

    <!-- BACA SELENGKAPNYA FAUNA PERALIHAN (STATIS), KARENA HANYA PENJELASAN -->
    <div id="modal-fauna-read-overlay" onclick="if(event.target===this)closeFaunaReadModal()">
        <div id="fauna-read-card">
            <div id="fauna-read-hero">
                <img src="img/maleyo.jpg" alt="Fauna Peralihan" onerror="this.src='img/maleyo.jpg'">
                <div id="fauna-read-hero-overlay"></div>
                <button id="fauna-read-close" onclick="closeFaunaReadModal()">&times;</button>
                <div id="fauna-read-hero-content">
                    <h2>FAUNA PERALIHAN</h2>
                </div>
            </div>
            <div id="fauna-read-body">
                <div class="divider"></div>
                <p>Fauna peralihan adalah kelompok hewan endemik Indonesia bagian tengah yang hidup di wilayah Wallacea, meliputi Pulau Sulawesi, Kepulauan Nusa Tenggara, dan Maluku. Wilayah persebaran habitat satwa unik ini dibatasi oleh Garis Wallace di sebelah barat dan Garis Weber di sebelah timur. Karena letak geografisnya yang berada di antara dua zona, hewan-hewan di kawasan ini memiliki karakteristik campuran yang tidak ditemukan di wilayah Indonesia lainnya.</p>
                <p style="margin-top: 16px;">Contoh satwa yang termasuk dalam kelompok ini antara lain komodo, anoa, babirusa, tarsius, kuskus beruang, burung maleo, dan soa-soa layar. Hewan-hewan ini merupakan spesies asli yang wajib dilindungi karena sebagian besar merupakan satwa langka yang terancam punah. Sementara itu, jalak bali yang sempat disebutkan sebelumnya sebenarnya lebih tepat dikategorikan sebagai fauna Asiatis atau Indonesia bagian barat karena habitat aslinya berada di Pulau Bali.</p>
            </div>
        </div>
    </div>
    <script>
    (function(){
        var overlay = document.getElementById('modal-fauna-read-overlay');
        window.openFaunaReadModal = function() { 
            if (overlay) {
                overlay.style.display = 'flex'; 
                document.body.style.overflow = 'hidden'; 
            }
        };
        window.closeFaunaReadModal = function() { 
            if (overlay) {
                overlay.style.display = 'none'; 
                document.body.style.overflow = ''; 
            }
        };
    })();
    </script>
    <script>
    (function() {
        function getNavbarHeight() {
            var nav = document.querySelector('nav') || document.querySelector('header') || document.querySelector('.navbar');
            return nav ? nav.offsetHeight : 0;
        }

        function scrollToSection(id) {
            var target = document.getElementById(id);
            if (!target) return;
            var offset = getNavbarHeight();
            var top = target.getBoundingClientRect().top + window.pageYOffset - offset;
            window.scrollTo({ top: top, behavior: 'smooth' });
        }

        // Intercept semua anchor link yang mengarah ke #id di halaman ini
        document.addEventListener('click', function(e) {
            var el = e.target.closest('a[href]');
            if (!el) return;
            var href = el.getAttribute('href');
            if (!href) return;

            var match = href.match(/^#(.+)$/) || href.match(/(?:landingpage\.php)?#(.+)$/);
            if (!match) return;

            var id = match[1];
            var target = document.getElementById(id);
            if (!target) return;

            e.preventDefault();
            scrollToSection(id);
            history.pushState(null, '', '#' + id);
        });

        // Handle saat halaman dibuka langsung dengan hash di URL (misal dari navbar halaman lain)
        window.addEventListener('load', function() {
            if (window.location.hash) {
                var id = window.location.hash.replace('#', '');
                setTimeout(function() { scrollToSection(id); }, 150);
            }
        });

        // Scroll & highlight ke fakta unik card yang cocok
        window.addEventListener('load', function() {
            var matchedCard = null;

            // Prioritas 1: pakai ?highlight=ID dari search.php
            if (HIGHLIGHT_ID) {
                matchedCard = document.getElementById('fakta-' + HIGHLIGHT_ID);
            }

            // Prioritas 2: fallback pakai ?q= keyword
            if (!matchedCard && SEARCH_KEYWORD) {
                var cards = document.querySelectorAll('.fact-card[data-search]');
                for (var i = 0; i < cards.length; i++) {
                    if (cards[i].getAttribute('data-search').indexOf(SEARCH_KEYWORD) !== -1) {
                        matchedCard = cards[i];
                        break;
                    }
                }
            }

            if (!matchedCard) return;

            // Cari posisi index card di antara semua fact-card
            var allCards = Array.prototype.slice.call(document.querySelectorAll('.fact-card'));
            var matchIndex = allCards.indexOf(matchedCard);

            // Geser slider fakta unik agar card yang cocok terlihat
            var track = document.getElementById('fakta-track');
            var total = allCards.length;
            if (track && total > 3) {
                var max = total - 3;
                var slidePos = Math.min(matchIndex, max);
                var cardW = track.parentElement.offsetWidth / 3;
                track.style.transform = 'translateX(-' + (slidePos * (cardW + 20)) + 'px)';
                var prevBtn = document.getElementById('fakta-prev');
                var nextBtn = document.getElementById('fakta-next');
                if (prevBtn) prevBtn.style.opacity = slidePos === 0 ? '0.4' : '1';
                if (nextBtn) nextBtn.style.opacity = slidePos >= max ? '0.4' : '1';
            }

            // Scroll halaman ke section fakta unik
            setTimeout(function() {
                var section = document.getElementById('fakta-unik');
                var navH = getNavbarHeight();
                var top = section.getBoundingClientRect().top + window.pageYOffset - navH;
                window.scrollTo({ top: top, behavior: 'smooth' });

                // Highlight card yang cocok
                matchedCard.classList.add('search-highlight');
                setTimeout(function() {
                    matchedCard.classList.remove('search-highlight');
                }, 4000);
            }, 200);
        });
    })();
    </script>

</body>
</html>