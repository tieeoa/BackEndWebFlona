<?php
if (session_status() === PHP_SESSION_NONE) {
    session_name('user_session');
    session_start();
}
require_once 'api/config/database.php';

// Ambil semua data flora dari DB
$flora_db = [];
$result = $conn->query("SELECT * FROM flora ORDER BY created_at DESC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $kat = $row['kategori'] ?? 'lain';
        $flora_db[$kat][] = $row;
    }
}

// Ambil data flora hero slideshow
$flora_hero_list = [];
$r = $conn->query("SELECT * FROM flora_hero ORDER BY urutan ASC, id ASC");
if ($r) while ($row = $r->fetch_assoc()) $flora_hero_list[] = $row;

// Ambil kategori flora dari DB (supaya otomatis update saat admin tambah/edit kategori)
$kategori_flora_db = [];
$res_kat = $conn->query("SELECT * FROM kategori_flora ORDER BY id ASC");
if ($res_kat) {
    while ($row_kat = $res_kat->fetch_assoc()) {
        $kategori_flora_db[] = $row_kat;
    }
}
// Fallback hardcoded jika tabel kategori_flora kosong
if (empty($kategori_flora_db)) {
    $kategori_flora_db = [
        ['slug'=>'bunga', 'nama'=>'Flora Hutan Hujan Tropis', 'deskripsi'=>'Flora hutan hujan tropis adalah tumbuhan yang hidup di sekitar garis Khatulistiwa, seperti di Kalimantan, Sumatera, Sulawesi, dan Papua. Hutan ini memiliki keanekaragaman hayati tertinggi di dunia dengan ribuan spesies tumbuhan.', 'link_referensi'=>'https://id.wikipedia.org/wiki/Hutan_hujan_tropis_di_Indonesia'],
        ['slug'=>'pohon', 'nama'=>'Flora Hutan Musim',        'deskripsi'=>'Tumbuhan tropofit yang mampu menyesuaikan diri terhadap keadaan lingkungan musiman. Pada musim kemarau, tumbuhan ini menggugurkan daunnya untuk mengurangi penguapan.', 'link_referensi'=>'https://id.wikipedia.org/wiki/Hutan_musim'],
        ['slug'=>'lain',  'nama'=>'Flora Sabana & Stepa',     'deskripsi'=>'Flora yang terdapat di Nusa Tenggara Barat dan Nusa Tenggara Timur. Didominasi oleh padang rumput dengan pohon-pohon yang tersebar, cocok untuk iklim kering dan semi-kering.', 'link_referensi'=>'https://bloggeografi.id/2009/01/24/bioma-stepa-padang-rumput/'],
        ['slug'=>'paku',  'nama'=>'Flora Hutan Lumut',        'deskripsi'=>'Flora yang tumbuh di daerah pegunungan tinggi dengan suhu dingin dan kelembapan tinggi. Didominasi oleh berbagai jenis lumut, paku-pakuan, dan tumbuhan epifit yang menyelimuti pepohonan.', 'link_referensi'=>'https://id.wikipedia.org/wiki/Tumbuhan_lumut'],
    ];
}
// Fallback jika tabel kosong
if (empty($flora_hero_list)) {
    $flora_hero_list[] = [
        'id'        => 0,
        'judul'     => 'Apa Itu Flora?',
        'deskripsi' => 'Flora adalah istilah yang merujuk pada seluruh jenis tumbuhan yang hidup di suatu wilayah, periode, atau waktu tertentu. Istilah ini berasal dari bahasa Latin, diambil dari nama dewi bunga dan kesuburan dalam mitologi Romawi.',
        'gambar'    => null,
        'urutan'    => 0,
    ];
}

function renderFloraCards($items) {
    if (empty($items)) {
        echo '<p style="color:#aaa;padding:20px;">Belum ada data.</p>';
        return;
    }
    foreach ($items as $f) {
        $nama = htmlspecialchars($f['nama']);
        $gambar = !empty($f['gambar']) ? 'admin/uploads/' . htmlspecialchars($f['gambar']) : 'img/placeholder.jpg';
        $gambar_popup = !empty($f['gambar_popup']) ? 'admin/uploads/' . htmlspecialchars($f['gambar_popup']) : $gambar;
        $ukuran_pohon = htmlspecialchars($f['ukuran_pohon'] ?? '-');
        $daun = htmlspecialchars($f['daun'] ?? '-');
        $kayu = htmlspecialchars($f['kayu'] ?? '-');
        $habitat = htmlspecialchars($f['habitat'] ?? '-');
        $manfaat = htmlspecialchars($f['manfaat'] ?? '-');
        $kategori = htmlspecialchars($f['kategori'] ?? 'lain');
        
        echo "<div class=\"image-card\">";
        echo "  <img src=\"{$gambar}\" alt=\"{$nama}\" data-gambar-popup=\"{$gambar_popup}\"";
        echo "       data-nama=\"{$nama}\"";
        echo "       data-ukuran-pohon=\"{$ukuran_pohon}\"";
        echo "       data-daun=\"{$daun}\"";
        echo "       data-kayu=\"{$kayu}\"";
        echo "       data-habitat=\"{$habitat}\"";
        echo "       data-manfaat=\"{$manfaat}\"";
        echo "       data-kategori=\"{$kategori}\"";
        echo "       onclick=\"openModalDB(this)\">";
        echo "  <span class=\"plant-name\">{$nama}</span>";
        echo "</div>";
    }
}

$active_page = 'flora';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Flora - Flona</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        /* ========== HERO FLORA SLIDESHOW ========== */
        .hero-flora {
            position: relative;
            height: 500px;
            display: flex;
            align-items: center;
            padding: 0 10%;
            color: white;
            overflow: hidden;
        }

        .flora-hero-slides {
            position: absolute;
            top: 0; left: 0;
            width: 100%; height: 100%;
            z-index: 0;
        }

        .flora-hero-slide {
            position: absolute;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            opacity: 0;
            transition: opacity 1s ease-in-out;
        }

        .flora-hero-slide.active { opacity: 1; }

        .flora-hero-overlay {
            position: absolute;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background: rgba(0,0,0,0.45);
            z-index: 1;
        }

        /* Dot indikator */
        .flora-hero-dots {
            position: absolute;
            bottom: 18px;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            gap: 10px;
            z-index: 3;
        }
        .flora-hero-dot {
            width: 10px; height: 10px;
            border-radius: 50%;
            background: rgba(255,255,255,0.4);
            cursor: pointer;
            border: none;
            transition: background 0.3s, transform 0.3s;
        }
        .flora-hero-dot.active { background: white; transform: scale(1.3); }

        /* Panah */
        .flora-hero-arrow {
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
        .flora-hero-arrow:hover { background: rgba(255,255,255,0.38); }
        .flora-hero-arrow.prev { left: 16px; }
        .flora-hero-arrow.next { right: 16px; }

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

        .kategori-intro { text-align: left; padding: 30px 10%; background-color: #ffffff; color: #333; font-size: 1.1em; font-weight: 500; }
        .flora-kategori { padding: 80px 10%; }
        .dark-bg { background-color: #100700; color: #ffffff; }
        .light-bg { background-color: #ffffff; color: #333333; border-top: 1px solid #eee; border-bottom: 1px solid #eee; }
        .kategori-content { display: flex; justify-content: space-between; align-items: center; max-width: 1200px; margin: auto; gap: 5%; }
        .text-block { max-width: 50%; }
        .kategori-title {
            font-family: 'Poppins', sans-serif;
            font-size: 1.8em;
            line-height: 1.1;
            margin-bottom: 20px;
            font-weight: 600;
            font-style: normal;
        }
        .kategori-deskripsi { font-size: 1em; margin-bottom: 30px; line-height: 1.5; max-width: 450px; }
        .baca-lebih-lanjut { display: inline-block; color: #ffffff; background-color: #471407; padding: 10px 20px; font-size: 0.8em; font-weight: bold; letter-spacing: 1px; transition: background-color 0.3s; }
        .baca-lebih-lanjut:hover { background-color: #79240d; border-bottom: none; }
        .image-slider { display: flex; align-items: center; flex-shrink: 0; }
        .slider-container { display: flex; overflow-x: hidden; scroll-behavior: smooth; gap: 20px; width: 250px; margin: 0 10px; max-width: 100%; flex-shrink: 0; }
        .image-card { min-width: 250px; height: 350px; position: relative; flex-shrink: 0; }
        .image-card img { width: 100%; height: 100%; object-fit: cover; display: block; border-radius: 10px; cursor: pointer; }
        .plant-name { position: absolute; bottom: 0; left: 0; background-color: rgba(0,0,0,0.6); color: white; padding: 8px 15px; font-size: 0.9em; font-weight: bold; border-radius: 0 0 10px 10px; }
        .arrow { font-size: 2.5em; color: #777; padding: 0 10px; cursor: pointer; user-select: none; text-decoration: none; z-index: 1; }
        .dark-bg .arrow { color: #ccc; }
        .arrow:hover { color: #471407; border-bottom: none; }
        .modal-flora { display: none; position: fixed; z-index: 2000; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.8); justify-content: center; align-items: center; padding: 20px; }
        .modal-content-flora { background-color: #fefefe; border-radius: 10px; border: 1px solid #ddd; width: 90%; max-width: 800px; box-shadow: 0 8px 16px rgba(0,0,0,0.3); position: relative; animation: zoomIn 0.3s; overflow: hidden; display: flex; flex-direction: row; }
        .modal-content-flora .content-left { flex: 1; max-width: 40%; background-color: #100700; position: relative; overflow: hidden; }
        .modal-content-flora .content-left img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .modal-content-flora .content-right { flex: 1.5; max-width: 60%; padding: 25px; display: flex; flex-direction: column; justify-content: flex-start; background-color: #fefefe; color: #333; }
        .modal-content-flora h2 {
            font-family: 'Poppins', sans-serif;
            font-size: 1.8em;
            color: #471407;
            margin-top: 0;
            margin-bottom: 20px;
            font-weight: 600;
            font-style: normal;
            border-bottom: 2px solid #471407;
            padding-bottom: 10px;
        }
        .modal-detail-row { margin-bottom: 15px; font-size: 0.95em; word-wrap: break-word; }
        .modal-detail-row strong { display: block; margin-bottom: 5px; color: #471407; font-size: 1em; font-weight: bold; }
        .modal-detail-row span { color: #555; line-height: 1.5; }
        .close-btn-flora { color: #fff; font-size: 35px; font-weight: normal; line-height: 1; position: absolute; right: 20px; top: 15px; cursor: pointer; z-index: 2001; background: none; margin: 0; text-shadow: 0 0 5px rgba(0,0,0,0.8); }
        @keyframes zoomIn { from { transform: scale(0.8); opacity: 0; } to { transform: scale(1); opacity: 1; } }
        
        @media (max-width: 1024px) {
            .hero-flora { height: 400px; }
            .hero-title { font-size: 1.8em; }
            .kategori-intro { padding: 30px 5%; }
            .flora-kategori { padding: 50px 5%; }
            .kategori-content { flex-direction: column; align-items: flex-start; gap: 30px; }
            .text-block { max-width: 100%; }
            .image-slider { width: 100%; justify-content: center; }
        }
        @media (max-width: 600px) {
            .hero-flora { height: 350px; padding: 0 5%; text-align: center; justify-content: center; }
            .hero-text-overlay { padding: 20px; background-color: rgba(0,0,0,0.4); border-radius: 5px; }
            .hero-title { font-size: 1.5em; }
            .hero-description { font-size: 0.9em; }
            .kategori-intro { padding: 20px 5%; font-size: 1em; }
            .flora-kategori { padding: 30px 0; }
            .kategori-content { padding: 0 5%; }
            .kategori-title { font-size: 1.5em; }
            .image-slider { width: 100%; padding: 0 5%; }
            .slider-container { width: 200px; gap: 15px; margin: 0 5px; }
            .image-card { min-width: 200px; height: 300px; }
            .arrow { font-size: 2em; }
            .modal-content-flora { flex-direction: column; max-width: 95%; }
            .modal-content-flora .content-left, .modal-content-flora .content-right { max-width: 100%; flex: 1 1 100%; }
            .modal-content-flora .content-left { height: 250px; }
            .close-btn-flora { right: 15px; top: 15px; }
        }
    </style>
</head>
<body>
    <?php require 'templates/navbar.php'; ?>

    <section class="hero-flora" id="flora-hero-section">

        <div class="flora-hero-slides">
            <?php foreach ($flora_hero_list as $fi => $fh): ?>
            <div class="flora-hero-slide <?= $fi === 0 ? 'active' : '' ?>"
                 <?= !empty($fh['gambar']) ? "style=\"background-image:url('admin/uploads/".htmlspecialchars($fh['gambar'])."');\"" : "style=\"background-image:url('img/heroflora.jpg');\"" ?>
                 data-judul="<?= htmlspecialchars($fh['judul']) ?>"
                 data-deskripsi="<?= htmlspecialchars($fh['deskripsi']) ?>">
            </div>
            <?php endforeach; ?>
        </div>

        <div class="flora-hero-overlay"></div>

        <div class="hero-text-overlay" style="position:relative;z-index:2;">
            <h1 class="hero-title" id="flora-hero-judul"><?= htmlspecialchars($flora_hero_list[0]['judul']) ?></h1>
            <p class="hero-description" id="flora-hero-deskripsi"><?= htmlspecialchars($flora_hero_list[0]['deskripsi']) ?></p>
        </div>

        <?php if (count($flora_hero_list) > 1): ?>
        <button class="flora-hero-arrow prev" onclick="floraHeroSlide(-1)">&#8249;</button>
        <button class="flora-hero-arrow next" onclick="floraHeroSlide(1)">&#8250;</button>
        <div class="flora-hero-dots" id="flora-hero-dots">
            <?php foreach ($flora_hero_list as $fi => $fh): ?>
            <button class="flora-hero-dot <?= $fi === 0 ? 'active' : '' ?>" onclick="floraHeroGoTo(<?= $fi ?>)"></button>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

    </section>

    <section class="kategori-intro">
        <?php
        $jumlah_kat = count($kategori_flora_db);
        $nama_kategori = array_map(fn($k) => htmlspecialchars($k['nama']), $kategori_flora_db);
        if ($jumlah_kat > 1) {
            $last = array_pop($nama_kategori);
            $teks_kat = implode(', ', $nama_kategori) . ', serta ' . $last;
        } else {
            $teks_kat = $nama_kategori[0] ?? '';
        }
        ?>
        <p>Flora di Indonesia dikelompokkan menjadi <?= $jumlah_kat ?> bagian utama, yaitu <?= $teks_kat ?>.</p>
    </section>

    <?php foreach ($kategori_flora_db as $ki => $kf):
        $slug_id = preg_replace('/[^a-z0-9]+/', '-', strtolower($kf['slug']));
        $bg_class = $ki % 2 === 0 ? 'dark-bg' : 'light-bg';
        $nama_upper = strtoupper($kf['nama']);
        // Bagi nama jadi 2 baris di kata ke-2
        $kata = explode(' ', $nama_upper);
        $mid = max(1, (int)ceil(count($kata)/2));
        $baris1 = implode(' ', array_slice($kata, 0, $mid));
        $baris2 = implode(' ', array_slice($kata, $mid));
    ?>
    <section class="flora-kategori <?= $bg_class ?>">
        <div class="kategori-content">
            <div class="text-block">
                <h2 class="kategori-title"><?= $baris1 ?><?= $baris2 ? '<br>'.$baris2 : '' ?></h2>
                <p class="kategori-deskripsi"><?= htmlspecialchars($kf['deskripsi'] ?? '') ?></p>
                <?php if (!empty($kf['link_referensi'])): ?>
                <a href="<?= htmlspecialchars($kf['link_referensi']) ?>" target="_blank" rel="noopener noreferrer" class="baca-lebih-lanjut">BACA LEBIH LANJUT</a>
                <?php endif; ?>
            </div>
            <div class="image-slider">
                <a class="arrow" onclick="slideFlora('<?= $slug_id ?>', -1)">←</a>
                <div class="slider-container" id="<?= $slug_id ?>-slider">
                    <?php renderFloraCards($flora_db[$kf['slug']] ?? []); ?>
                </div>
                <a class="arrow" onclick="slideFlora('<?= $slug_id ?>', 1)">→</a>
            </div>
        </div>
    </section>
    <?php endforeach; ?>

    <!-- Modal Flora -->
    <div id="floraModal" class="modal-flora">
        <span class="close-btn-flora" onclick="closeFloraModal()">&times;</span>
        <div class="modal-content-flora">
            <div class="content-left"><img id="modalImage" src="" alt="Gambar Flora"></div>
            <div class="content-right">
                <h2 id="modalName"></h2>
                <div id="modalDetails">
                    <div class="modal-detail-row"><strong>Ukuran Pohon</strong><span id="modalUkuranPohon"></span></div>
                    <div class="modal-detail-row"><strong>Daun</strong><span id="modalDaun"></span></div>
                    <div class="modal-detail-row"><strong>Kayu</strong><span id="modalKayu"></span></div>
                    <div class="modal-detail-row"><strong>Habitat</strong><span id="modalHabitat"></span></div>
                    <div class="modal-detail-row"><strong>Manfaat & Kegunaan</strong><span id="modalManfaat"></span></div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function slideFlora(idPrefix, direction) {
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
                showToast('🔒 Silakan login untuk melihat detail flora'); 
                openModal(loginOverlay); 
                return; 
            }
            const modal = document.getElementById('floraModal');
            modal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
            document.getElementById('modalImage').src = imgElement.dataset.gambarPopup || imgElement.src;
            document.getElementById('modalName').textContent = imgElement.dataset.nama || imgElement.alt;
            document.getElementById('modalUkuranPohon').textContent = imgElement.dataset.ukuranPohon || '-';
            document.getElementById('modalDaun').textContent = imgElement.dataset.daun || '-';
            document.getElementById('modalKayu').textContent = imgElement.dataset.kayu || '-';
            document.getElementById('modalHabitat').textContent = imgElement.dataset.habitat || '-';
            document.getElementById('modalManfaat').textContent = imgElement.dataset.manfaat || '-';
        }

        function closeFloraModal() {
            document.getElementById('floraModal').style.display = 'none';
            document.body.style.overflow = '';
        }
        window.addEventListener('click', function(event) { 
            if (event.target === document.getElementById('floraModal')) closeFloraModal(); 
        });
    </script>

    <script>
    (function() {
        var slides = document.querySelectorAll('.flora-hero-slide');
        var dots   = document.querySelectorAll('.flora-hero-dot');
        var judulEl = document.getElementById('flora-hero-judul');
        var deskEl  = document.getElementById('flora-hero-deskripsi');
        if (slides.length <= 1) return;
        var cur = 0, timer = null;

        function goTo(idx) {
            slides[cur].classList.remove('active');
            if (dots[cur]) dots[cur].classList.remove('active');
            cur = (idx + slides.length) % slides.length;
            slides[cur].classList.add('active');
            if (dots[cur]) dots[cur].classList.add('active');
            judulEl.style.opacity = '0'; deskEl.style.opacity = '0';
            setTimeout(function() {
                judulEl.textContent = slides[cur].dataset.judul || '';
                deskEl.textContent  = slides[cur].dataset.deskripsi || '';
                judulEl.style.opacity = '1'; deskEl.style.opacity = '1';
            }, 400);
        }
        function startTimer() { clearInterval(timer); timer = setInterval(function(){ goTo(cur+1); }, 5000); }
        window.floraHeroSlide = function(d){ goTo(cur+d); startTimer(); };
        window.floraHeroGoTo  = function(i){ goTo(i);     startTimer(); };
        judulEl.style.transition = 'opacity 0.4s'; deskEl.style.transition = 'opacity 0.4s';
        startTimer();
    })();
    </script>

    <?php require 'templates/footer.php'; ?>

    <script>
    // Override isLoggedIn() dari PHP session
    function isLoggedIn() {
        return <?= isset($_SESSION['user_id']) ? 'true' : 'false' ?>;
    }

    // Auto-buka modal flora kalau dari search (?open=ID)
    (function() {
        const params = new URLSearchParams(window.location.search);
        const openId = params.get('open');
        if (!openId) return;
        fetch('api/get_flora.php?id=' + encodeURIComponent(openId))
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

                // Buka popup
                const imgEl = document.createElement('img');
                imgEl.dataset.gambarPopup = f.gambar_popup ? 'admin/uploads/' + f.gambar_popup : (f.gambar ? 'admin/uploads/' + f.gambar : '');
                imgEl.dataset.nama = f.nama;
                imgEl.dataset.namaLatin = f.nama_latin || '';
                imgEl.dataset.ukuranPohon = f.ukuran_pohon || '-';
                imgEl.dataset.daun = f.daun || '-';
                imgEl.dataset.kayu = f.kayu || '-';
                imgEl.dataset.habitat = f.habitat || '-';
                imgEl.dataset.manfaat = f.manfaat || '-';
                imgEl.dataset.keterangan = f.keterangan || '';
                openModalDB(imgEl);
            });
    })();
    </script>
</body>
</html>