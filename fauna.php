<?php
if (session_status() === PHP_SESSION_NONE) {
    session_name('user_session');
    session_start();
}

require_once 'api/config/database.php';

// Ambil semua zona dari tabel zona_fauna
$zona_list = [];
$r = $conn->query("SELECT * FROM zona_fauna ORDER BY id ASC");
if ($r) while ($row = $r->fetch_assoc()) $zona_list[] = $row;

// Fallback jika tabel zona_fauna belum ada / kosong
if (empty($zona_list)) {
    $zona_list = [
        ['id'=>1,'nama'=>'Fauna Asiatis (Zona Barat)'],
        ['id'=>2,'nama'=>'Fauna Australis (Zona Timur)'],
        ['id'=>3,'nama'=>'Fauna Peralihan (Zona Wallacea)'],
    ];
}

// Fetch fauna per zona
$fauna_per_zona = [];
foreach ($zona_list as $z) {
    $slug     = $z['slug'] ?? strtolower(explode(' ', $z['nama'])[1] ?? $z['nama']);
    $slug_esc = $conn->real_escape_string($slug);
    $res      = $conn->query("SELECT * FROM fauna WHERE zona = '$slug_esc' ORDER BY created_at DESC");
    $items    = [];
    if ($res) while ($row = $res->fetch_assoc()) $items[] = $row;
    $fauna_per_zona[] = ['zona' => $z, 'slug' => $slug, 'items' => $items];
}

// Hapus variabel lama agar tidak bug
$fauna_asiatis = $fauna_australis = $fauna_peralihan = [];

// Helper render slider cards dari DB
function renderFaunaCards($items) {
    if (empty($items)) {
        echo '<p style="color:#aaa;padding:20px;">Belum ada data fauna untuk zona ini.</p>';
        return;
    }
    
    foreach ($items as $f) {
        $nama = htmlspecialchars($f['nama']);
        $gambar = !empty($f['gambar']) ? 'admin/uploads/' . htmlspecialchars($f['gambar']) : 'img/placeholder.jpg';
        $gambar_popup = !empty($f['gambar_popup']) ? 'admin/uploads/' . htmlspecialchars($f['gambar_popup']) : $gambar;
        $deskripsi_singkat = htmlspecialchars($f['deskripsi_singkat'] ?? '');
        $kategori = htmlspecialchars($f['kategori'] ?? '-');
        $klasifikasi = htmlspecialchars($f['klasifikasi'] ?? '-');
        $ciri_khas = htmlspecialchars($f['ciri_khas'] ?? '-');
        $habitat_asli = htmlspecialchars($f['habitat_asli'] ?? '-');
        $status_konservasi = htmlspecialchars($f['status_konservasi'] ?? '-');
        
        echo "<div class=\"image-card\">";
        echo "  <img src=\"{$gambar}\" alt=\"{$nama}\"";
        echo "       data-gambar-popup=\"{$gambar_popup}\"";
        echo "       data-nama=\"{$nama}\"";
        echo "       data-deskripsi-singkat=\"{$deskripsi_singkat}\"";
        echo "       data-kategori=\"{$kategori}\"";
        echo "       data-klasifikasi=\"{$klasifikasi}\"";
        echo "       data-ciri-khas=\"{$ciri_khas}\"";
        echo "       data-habitat-asli=\"{$habitat_asli}\"";
        echo "       data-status-konservasi=\"{$status_konservasi}\"";
        echo "       onclick=\"openModalDB(this)\">";
        echo "  <span class=\"animal-name\">{$nama}</span>";
        echo "</div>";
    }
}

// Ambil data fauna hero slideshow
$fauna_hero_list = [];
$r = $conn->query("SELECT * FROM fauna_hero ORDER BY urutan ASC, id ASC");
if ($r) while ($row = $r->fetch_assoc()) $fauna_hero_list[] = $row;
if (empty($fauna_hero_list)) {
    $fauna_hero_list[] = [
        'id'        => 0,
        'judul'     => 'Apa Itu Fauna?',
        'deskripsi' => 'Keseluruhan kehidupan hewan di suatu tempat, wilayah, periode waktu, atau habitat tertentu. Berasal dari bahasa Latin yang berarti "alam hewan." Dalam mitologi Romawi, Fauna adalah dewi kesuburan.',
        'gambar'    => null,
        'urutan'    => 0,
    ];
}

$active_page = 'fauna';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fauna - Flona</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        .hero-fauna {
            position: relative;
            height: 500px;
            display: flex;
            align-items: center;
            padding: 0 10%;
            color: white;
            overflow: hidden;
        }

        .fauna-hero-slides {
            position: absolute;
            top: 0; left: 0;
            width: 100%; height: 100%;
            z-index: 0;
        }

        .fauna-hero-slide {
            position: absolute;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            opacity: 0;
            transition: opacity 1s ease-in-out;
        }

        .fauna-hero-slide.active { opacity: 1; }

        .fauna-hero-overlay {
            position: absolute;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background: rgba(0,0,0,0.45);
            z-index: 1;
        }

        /* Dot indikator */
        .fauna-hero-dots {
            position: absolute;
            bottom: 18px;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            gap: 10px;
            z-index: 3;
        }
        .fauna-hero-dot {
            width: 10px; height: 10px;
            border-radius: 50%;
            background: rgba(255,255,255,0.4);
            cursor: pointer;
            border: none;
            transition: background 0.3s, transform 0.3s;
        }
        .fauna-hero-dot.active { background: white; transform: scale(1.3); }

        /* Panah */
        .fauna-hero-arrow {
            position: absolute;
            top: 50%; transform: translateY(-50%);
            background: rgba(255,255,255,0.2);
            border: 2px solid rgba(255,255,255,0.55);
            color: white;
            border-radius: 50%;
            width: 42px; height: 42px;
            font-size: 20px;
            cursor: pointer;
            z-index: 3;
            display: flex; align-items: center; justify-content: center;
            transition: background 0.2s;
        }
        .fauna-hero-arrow:hover { background: rgba(255,255,255,0.38); }
        .fauna-hero-arrow.prev { left: 16px; }
        .fauna-hero-arrow.next { right: 16px; }

        .hero-title {
            font-family: 'Poppins', sans-serif;
            font-size: 2em;
            font-style: normal;
            margin-bottom: 4px;
        }

        .hero-description {
            font-size: 1.2em;
            max-width: 800px;
            line-height: 1.8;
        }

        .kategori-intro {
            text-align: left;
            padding: 30px 10%;
            background-color: #ffffff;
            color: #333;
            font-size: 1.1em;
            font-weight: 500;
        }

        .fauna-kategori {
            padding: 80px 10%;
        }

        .dark-bg {
            background-color: #100700;
            color: #ffffff;
        }

        .light-bg {
            background-color: #ffffff;
            color: #333333;
            border-top: 1px solid #eee;
            border-bottom: 1px solid #eee;
        }

        .kategori-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 1200px;
            margin: auto;
            gap: 5%;
        }

        .text-block {
            max-width: 50%;
        }

        .kategori-title {
            font-family: 'Poppins', sans-serif;
            font-size: 1.8em;
            line-height: 1.1;
            margin-bottom: 20px;
            font-weight: 600;
            font-style: normal;
        }

        .kategori-deskripsi {
            font-size: 1em;
            margin-bottom: 30px;
            line-height: 1.8;
            max-width: 450px;
        }

        .baca-lebih-lanjut {
            display: inline-block;
            color: #ffffff;
            background-color: #471407;
            padding: 10px 20px;
            font-size: 0.8em;
            font-weight: bold;
            letter-spacing: 1px;
            transition: background-color 0.3s;
        }

        .baca-lebih-lanjut:hover {
            background-color: #79240d;
            border-bottom: none;
        }

        .image-slider {
            display: flex;
            align-items: center;
            flex-shrink: 0;
        }

        .slider-container {
            display: flex;
            overflow-x: hidden;
            scroll-behavior: smooth;
            gap: 20px;
            width: 250px;
            margin: 0 10px;
            max-width: 100%;
            flex-shrink: 0;
        }

        .image-card {
            min-width: 250px;
            height: 350px;
            position: relative;
            margin: 0;
            flex-shrink: 0;
        }

        .image-card img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            border-radius: 10px;
            cursor: pointer;
        }

        .animal-name {
            position: absolute;
            bottom: 0;
            left: 0;
            background-color: rgba(0, 0, 0, 0.6);
            color: white;
            padding: 8px 15px;
            font-size: 0.9em;
            font-weight: bold;
            letter-spacing: 1px;
            border-radius: 0 0 10px 10px;
        }

        .arrow {
            font-size: 2.5em;
            color: #777;
            padding: 0 10px;
            cursor: pointer;
            user-select: none;
            text-decoration: none;
            z-index: 1;
        }

        .dark-bg .arrow {
            color: #ccc;
        }

        .arrow:hover {
            color: #471407;
            border-bottom: none;
        }

        .modal-fauna {
            display: none;
            position: fixed;
            z-index: 2000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0,0,0,0.8);
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .modal-content-fauna {
            background-color: #fefefe;
            border-radius: 10px;
            border: 1px solid #ddd;
            width: 90%;
            max-width: 800px;
            box-shadow: 0 8px 16px rgba(0,0,0,0.3);
            position: relative;
            animation: zoomIn 0.3s;
            overflow: hidden;
            display: flex;
            flex-direction: row;
        }

        .modal-content-fauna .content-left {
            flex: 1;
            max-width: 40%;
            background-color: #100700;
            position: relative;
            overflow: hidden;
        }

        .modal-content-fauna .content-left img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .modal-content-fauna .content-right {
            flex: 1.5;
            max-width: 60%;
            padding: 25px;
            display: flex;
            flex-direction: column;
            justify-content: flex-start;
            background-color: #fefefe;
            color: #333;
        }

        .modal-content-fauna h2 {
            font-family: 'Poppins', sans-serif;
            font-size: 1.8em;
            color: #471407;
            margin-top: 0;
            margin-bottom: 15px;
            font-weight: 600;
            font-style: normal;
            border-bottom: 2px solid #471407;
            padding-bottom: 10px;
        }

        .modal-deskripsi-singkat {
            font-style: italic;
            margin-bottom: 20px;
            font-size: 0.95em;
            color: #555;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }

        .modal-detail-row {
            margin-bottom: 12px;
            font-size: 0.9em;
            word-wrap: break-word;
        }

        .modal-detail-row strong {
            display: block;
            margin-bottom: 5px;
            color: #471407;
            font-size: 1em;
            font-weight: bold;
        }

        .modal-detail-row span {
            color: #555;
            line-height: 1.5;
        }

        .close-btn-fauna {
            color: #fff;
            font-size: 35px;
            font-weight: normal;
            line-height: 1;
            position: absolute;
            right: 20px;
            top: 15px;
            cursor: pointer;
            z-index: 2001;
            background: none;
            margin: 0;
            text-shadow: 0 0 5px rgba(0,0,0,0.8);
        }

        @keyframes zoomIn {
            from { transform: scale(0.8); opacity: 0; }
            to { transform: scale(1); opacity: 1; }
        }

        /* Responsive Fauna */
        @media (max-width: 1024px) {
            .hero-fauna { height: 400px; }
            .hero-title { font-size: 1.8em; }
            .kategori-intro { padding: 30px 5%; }
            .fauna-kategori { padding: 50px 5%; }
            .kategori-content { flex-direction: column; align-items: flex-start; gap: 30px; }
            .text-block { max-width: 100%; }
            .image-slider { width: 100%; justify-content: center; }
        }

        @media (max-width: 600px) {
            .hero-fauna { height: 350px; padding: 0 5%; text-align: center; justify-content: center; }
            .hero-text-overlay { padding: 20px; background-color: rgba(0,0,0,0.4); border-radius: 5px; }
            .hero-title { font-size: 1.5em; }
            .hero-description { font-size: 0.9em; }
            .kategori-intro { padding: 20px 5%; font-size: 1em; }
            .fauna-kategori { padding: 30px 0; }
            .kategori-content { padding: 0 5%; }
            .kategori-title { font-size: 1.5em; }
            .image-slider { width: 100%; padding: 0 5%; }
            .arrow { font-size: 2em; }
            .modal-content-fauna { flex-direction: column; max-width: 95%; }
            .modal-content-fauna .content-left, .modal-content-fauna .content-right { max-width: 100%; flex: 1 1 100%; }
            .modal-content-fauna .content-left { height: 250px; }
            .close-btn-fauna { color: #fff; background: rgba(0,0,0,0.5); border-radius: 50%; width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; right: 20px; top: 20px; }
        }
    </style>
</head>
<body>
    <?php require 'templates/navbar.php'; ?>

    <section class="hero-fauna" id="fauna-hero-section">

        <!-- Slides background -->
        <div class="fauna-hero-slides">
            <?php foreach ($fauna_hero_list as $fi => $fh): ?>
            <div class="fauna-hero-slide <?= $fi === 0 ? 'active' : '' ?>"
                 <?= !empty($fh['gambar']) ? "style=\"background-image:url('admin/uploads/".htmlspecialchars($fh['gambar'])."');\"" : "style=\"background-image:url('img/herofauna.png');\"" ?>
                 data-judul="<?= htmlspecialchars($fh['judul']) ?>"
                 data-deskripsi="<?= htmlspecialchars($fh['deskripsi']) ?>">
            </div>
            <?php endforeach; ?>
        </div>

        <div class="fauna-hero-overlay"></div>

        <div class="hero-text-overlay" style="position:relative;z-index:2;">
            <h1 class="hero-title" id="fauna-hero-judul"><?= htmlspecialchars($fauna_hero_list[0]['judul']) ?></h1>
            <p class="hero-description" id="fauna-hero-deskripsi"><?= htmlspecialchars($fauna_hero_list[0]['deskripsi']) ?></p>
        </div>

        <?php if (count($fauna_hero_list) > 1): ?>
        <button class="fauna-hero-arrow prev" onclick="faunaHeroSlide(-1)">&#8249;</button>
        <button class="fauna-hero-arrow next" onclick="faunaHeroSlide(1)">&#8250;</button>
        <div class="fauna-hero-dots" id="fauna-hero-dots">
            <?php foreach ($fauna_hero_list as $fi => $fh): ?>
            <button class="fauna-hero-dot <?= $fi === 0 ? 'active' : '' ?>" onclick="faunaHeroGoTo(<?= $fi ?>)"></button>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

    </section>

    <section class="kategori-intro">
        <p>Fauna di Indonesia terbagi menjadi tiga kelompok utama, yaitu Fauna Asiatis (Zona Barat), Fauna Australis (Zona Timur) dan Fauna Peralihan (Zona Wallacea)</p>
    </section>

    <!-- zona fauna -->
    <?php foreach ($fauna_per_zona as $i => $zdata):
        $bg_class  = ($i % 2 === 0) ? 'dark-bg' : 'light-bg';
        $nama_zona = htmlspecialchars($zdata['zona']['nama']);
        $slug      = htmlspecialchars($zdata['slug']);
        $deskripsi = htmlspecialchars($zdata['zona']['deskripsi'] ?? '');
        $link      = htmlspecialchars($zdata['zona']['link_referensi'] ?? '');
        $heading   = preg_replace('/\(/', '<br>(', strtoupper($nama_zona));
    ?>
    <section class="fauna-kategori <?= $bg_class ?>">
        <div class="kategori-content">
            <div class="text-block">
                <h2 class="kategori-title"><?= $heading ?></h2>
                <?php if ($deskripsi): ?>
                <p class="kategori-deskripsi"><?= $deskripsi ?></p>
                <?php endif; ?>
                <?php if ($link): ?>
                <a href="<?= $link ?>" target="_blank" rel="noopener noreferrer" class="baca-lebih-lanjut">BACA LEBIH LANJUT</a>
                <?php endif; ?>
            </div>
            <div class="image-slider">
                <a class="arrow" onclick="slideFauna('<?= $slug ?>', -1)">←</a>
                <div class="slider-container" id="<?= $slug ?>-slider">
                    <?php renderFaunaCards($zdata['items']); ?>
                </div>
                <a class="arrow" onclick="slideFauna('<?= $slug ?>', 1)">→</a>
            </div>
        </div>
    </section>
    <?php endforeach; ?>

    <div id="faunaModal" class="modal-fauna">
        <span class="close-btn-fauna" onclick="closeFaunaModal()">&times;</span>
        <div class="modal-content-fauna">
            <div class="content-left"><img id="modalImage" src="" alt="Gambar Fauna"></div>
            <div class="content-right">
                <h2 id="modalName"></h2>
                <div id="modalDeskripsiSingkat" class="modal-deskripsi-singkat"></div>
                <div id="modalDetails">
                    <div class="modal-detail-row"><strong>Kategori</strong><span id="modalKategori"></span></div>
                    <div class="modal-detail-row"><strong>Klasifikasi</strong><span id="modalKlasifikasi"></span></div>
                    <div class="modal-detail-row"><strong>Ciri Khas</strong><span id="modalCiriKhas"></span></div>
                    <div class="modal-detail-row"><strong>Habitat Asli</strong><span id="modalHabitatAsli"></span></div>
                    <div class="modal-detail-row"><strong>Status Konservasi</strong><span id="modalStatusKonservasi"></span></div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function slideFauna(idPrefix, direction) {
            const slider = document.getElementById(idPrefix + '-slider');
            if (!slider) return;
            const scrollAmount = window.innerWidth <= 600 ? 215 : 270;
            const newScrollPosition = slider.scrollLeft + (direction * scrollAmount);
            const maxScroll = slider.scrollWidth - slider.clientWidth;
            if (direction === -1 && slider.scrollLeft === 0) return;
            if (direction === 1 && slider.scrollLeft >= maxScroll - 1) return;
            slider.scrollTo({ left: newScrollPosition, behavior: 'smooth' });
        }

        function openModalDB(imgElement) {
            if (!isLoggedIn()) { 
                showToast('🔒 Silakan login untuk melihat detail fauna'); 
                const loginOverlay = document.getElementById('login-modal-overlay');
                if (loginOverlay) openModal(loginOverlay); 
                return; 
            }
            const modal = document.getElementById('faunaModal');
            modal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
            
            document.getElementById('modalImage').src = imgElement.dataset.gambarPopup || imgElement.src;
            document.getElementById('modalName').textContent = imgElement.dataset.nama || imgElement.alt;
            document.getElementById('modalDeskripsiSingkat').textContent = imgElement.dataset.deskripsiSingkat || '-';
            document.getElementById('modalKategori').textContent = imgElement.dataset.kategori || '-';
            document.getElementById('modalKlasifikasi').textContent = imgElement.dataset.klasifikasi || '-';
            document.getElementById('modalCiriKhas').textContent = imgElement.dataset.ciriKhas || '-';
            document.getElementById('modalHabitatAsli').textContent = imgElement.dataset.habitatAsli || '-';
            document.getElementById('modalStatusKonservasi').textContent = imgElement.dataset.statusKonservasi || '-';
        }

        function closeFaunaModal() {
            const modal = document.getElementById('faunaModal');
            if (modal) modal.style.display = 'none';
            document.body.style.overflow = '';
        }
        
        window.addEventListener('click', function(event) { 
            const modal = document.getElementById('faunaModal');
            if (event.target === modal) closeFaunaModal(); 
        });
    </script>

    <script>
    (function() {
        var slides = document.querySelectorAll('.fauna-hero-slide');
        var dots   = document.querySelectorAll('.fauna-hero-dot');
        var judulEl = document.getElementById('fauna-hero-judul');
        var deskEl  = document.getElementById('fauna-hero-deskripsi');
        if (slides.length <= 1) return;
        var cur = 0, timer = null;

        function goTo(idx) {
            slides[cur].classList.remove('active');
            if (dots[cur]) dots[cur].classList.remove('active');
            cur = (idx + slides.length) % slides.length;
            slides[cur].classList.add('active');
            if (dots[cur]) dots[cur].classList.add('active');
            // Fade teks
            judulEl.style.opacity = '0'; deskEl.style.opacity = '0';
            setTimeout(function() {
                judulEl.textContent = slides[cur].dataset.judul || '';
                deskEl.textContent = slides[cur].dataset.deskripsi || '';
                judulEl.style.opacity = '1'; deskEl.style.opacity = '1';
            }, 400);
        }
        function startTimer() { clearInterval(timer); timer = setInterval(function(){ goTo(cur+1); }, 5000); }
        window.faunaHeroSlide = function(d){ goTo(cur+d); startTimer(); };
        window.faunaHeroGoTo  = function(i){ goTo(i);     startTimer(); };
        judulEl.style.transition = 'opacity 0.4s'; deskEl.style.transition = 'opacity 0.4s';
        startTimer();
    })();
    </script>

    <?php require 'templates/footer.php'; ?>

    <script>
    // Override isLoggedIn() dari sessionnya phpp
    function isLoggedIn() {
        return <?= isset($_SESSION['user_id']) ? 'true' : 'false' ?>;
    }

    // Auto-buka modal fauna kalau dari search (?open=ID)
    (function() {
        const params = new URLSearchParams(window.location.search);
        const openId = params.get('open');
        if (!openId) return;
        fetch('api/get_fauna.php?id=' + encodeURIComponent(openId))
            .then(r => r.json())
            .then(f => {
                if (!f || f.error) return;

                // Cari kartu di slider yang cocok berdasarkan nama, lalu scroll ke sana
                const allCards = document.querySelectorAll('.image-card img');
                let targetCard = null;
                allCards.forEach(function(img) {
                    if (img.dataset.nama && f.nama && img.dataset.nama.trim() === f.nama.trim()) {
                        targetCard = img;
                    }
                });

                if (targetCard) {
                    // Scroll section ke view
                    const section = targetCard.closest('section');
                    if (section) {
                        section.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                    // Scroll slider horizontal ke kartu tersebut
                    const slider = targetCard.closest('.slider-container');
                    if (slider) {
                        setTimeout(function() {
                            const cardEl = targetCard.closest('.image-card');
                            const sliderRect = slider.getBoundingClientRect();
                            const cardRect = cardEl.getBoundingClientRect();
                            const scrollLeft = slider.scrollLeft + (cardRect.left - sliderRect.left) - (sliderRect.width / 2) + (cardRect.width / 2);
                            slider.scrollTo({ left: scrollLeft, behavior: 'smooth' });
                        }, 500);
                    }
                }

                // membuka popup
                const imgEl = document.createElement('img');
                imgEl.dataset.gambarPopup = f.gambar_popup ? 'admin/uploads/' + f.gambar_popup : (f.gambar ? 'admin/uploads/' + f.gambar : '');
                imgEl.dataset.nama = f.nama;
                imgEl.dataset.deskripsiSingkat = f.deskripsi_singkat || '';
                imgEl.dataset.kategori = f.kategori || '-';
                imgEl.dataset.klasifikasi = f.klasifikasi || '-';
                imgEl.dataset.ciriKhas = f.ciri_khas || '-';
                imgEl.dataset.habitatAsli = f.habitat_asli || '-';
                imgEl.dataset.statusKonservasi = f.status_konservasi || '-';
                openModalDB(imgEl);
            });
    })();
    </script>
</body>
</html>