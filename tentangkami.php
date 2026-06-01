<?php
if (session_status() === PHP_SESSION_NONE) {
    session_name('user_session');
    session_start();
}

require_once 'api/config/database.php';
$active_page = 'tentangkami';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tentang Kami - Flona</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .about-hero {
            background: linear-gradient(135deg, #100700 0%, #2a1a0f 50%, #1a0f08 100%);
            color: white;
            padding: 100px 5% 80px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        .about-hero::before {
            content: '🌿';
            font-size: 18em;
            position: absolute;
            bottom: -80px;
            right: -50px;
            opacity: 0.05;
            pointer-events: none;
        }
        .about-hero::after {
            content: '🦋';
            font-size: 12em;
            position: absolute;
            top: -40px;
            left: -30px;
            opacity: 0.05;
            pointer-events: none;
        }
        .about-hero h1 {
            font-size: 3em;
            margin-bottom: 20px;
            font-weight: 600;
            font-family: 'Poppins', sans-serif;
            letter-spacing: -0.5px;
            animation: fadeDown 0.8s ease forwards;
        }
        .about-hero p {
            font-size: 1.15em;
            max-width: 650px;
            margin: 0 auto;
            line-height: 1.7;
            animation: fadeDown 0.8s ease 0.2s forwards;
            opacity: 0;
        }
        @keyframes fadeDown {
            from { opacity: 0; transform: translateY(-25px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .reveal {
            opacity: 0;
            transform: translateY(40px);
            transition: opacity 0.8s cubic-bezier(0.2,0.9,0.4,1.1), transform 0.8s cubic-bezier(0.2,0.9,0.4,1.1);
        }
        .reveal.visible {
            opacity: 1;
            transform: translateY(0);
        }
        .reveal-left {
            opacity: 0;
            transform: translateX(-50px);
            transition: opacity 0.7s ease, transform 0.7s ease;
        }
        .reveal-left.visible {
            opacity: 1;
            transform: translateX(0);
        }
        .reveal-right {
            opacity: 0;
            transform: translateX(50px);
            transition: opacity 0.7s ease, transform 0.7s ease;
        }
        .reveal-right.visible {
            opacity: 1;
            transform: translateX(0);
        }
        .delay-1 { transition-delay: 0.1s; }
        .delay-2 { transition-delay: 0.2s; }
        .delay-3 { transition-delay: 0.3s; }
        .delay-4 { transition-delay: 0.4s; }
        .visi-misi {
            padding: 80px 5%;
            background: #faf9f8;
            display: flex;
            gap: 40px;
            justify-content: center;
            flex-wrap: wrap;
        }
        .vm-card {
            background: white;
            border-radius: 20px;
            padding: 40px 35px;
            width: 100%;
            max-width: 450px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.06);
            border-bottom: 4px solid #471407;
            transition: all 0.35s ease;
            text-align: center;
        }
        .vm-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
        }
        .vm-card .icon {
            font-size: 3em;
            margin-bottom: 20px;
            display: inline-block;
            background: #f5ede8;
            width: 80px;
            height: 80px;
            line-height: 80px;
            border-radius: 50%;
            color: #471407;
        }
        .vm-card h2 {
            color: #471407;
            font-size: 1.6em;
            margin-bottom: 15px;
            font-weight: 600;
            font-family: 'Poppins', sans-serif;
        }
        .vm-card p {
            color: #555;
            font-size: 1em;
            line-height: 1.7;
        }
        .stats-section {
            background: linear-gradient(135deg, #100700, #1f130a);
            padding: 70px 5%;
            color: white;
            text-align: center;
        }
        .stats-grid {
            display: flex;
            justify-content: center;
            gap: 60px;
            flex-wrap: wrap;
            max-width: 900px;
            margin: 0 auto;
        }
        .stat-item {
            text-align: center;
        }
        .stat-number {
            font-size: 2.8em;
            font-weight: 700;
            color: #d4a373;
            display: block;
            line-height: 1.2;
        }
        .stat-label {
            font-size: 0.9em;
            opacity: 0.8;
            letter-spacing: 1px;
        }
        .team-section {
            padding: 80px 5%;
            text-align: center;
            background: white;
        }
        .team-section h2 {
            font-size: 2.2em;
            color: #471407;
            margin-bottom: 12px;
            font-weight: 600;
            font-family: 'Poppins', sans-serif;
        }
        .team-section > p {
            color: #777;
            margin-bottom: 55px;
            font-size: 1.05em;
            max-width: 550px;
            margin-left: auto;
            margin-right: auto;
        }
        .team-grid {
            display: flex;
            gap: 35px;
            justify-content: center;
            flex-wrap: wrap;
        }
        .team-card {
            background: #fff;
            border-radius: 20px;
            padding: 35px 25px;
            width: 240px;
            box-shadow: 0 6px 20px rgba(0,0,0,0.06);
            transition: all 0.35s ease;
            text-align: center;
            border: 1px solid #f0ece8;
        }
        .team-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 35px rgba(71,20,7,0.12);
            border-color: #47140720;
        }
        .team-avatar {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, #471407, #7b230d);
            border-radius: 50%;
            margin: 0 auto 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.8em;
            color: white;
            box-shadow: 0 8px 20px rgba(71,20,7,0.2);
        }
        .team-card h3 {
            font-size: 1.2em;
            color: #333;
            margin-bottom: 6px;
            font-weight: 700;
            font-family: 'Poppins', sans-serif;
        }
        .team-card p {
            font-size: 0.88em;
            color: #471407;
            font-weight: 500;
        }
        .nilai-section {
            background: #faf9f8;
            padding: 80px 5%;
            text-align: center;
        }
        .nilai-section h2 {
            font-size: 2.2em;
            color: #471407;
            margin-bottom: 12px;
            font-weight: 600;
            font-family: 'Poppins', sans-serif;
        }
        .nilai-section > p {
            color: #777;
            margin-bottom: 55px;
            font-size: 1.05em;
        }
        .nilai-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 30px;
            max-width: 1000px;
            margin: 0 auto;
        }
        .nilai-item {
            background: white;
            border-radius: 16px;
            padding: 30px 25px;
            transition: all 0.3s ease;
            border: 1px solid #e8e0d8;
            text-align: center;
        }
        .nilai-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 28px rgba(71,20,7,0.08);
            border-color: #47140730;
        }
        .nilai-item .ni {
            font-size: 2.2em;
            margin-bottom: 15px;
            display: inline-block;
            background: #f5ede8;
            width: 65px;
            height: 65px;
            line-height: 65px;
            border-radius: 50%;
            color: #471407;
        }
        .nilai-item h3 {
            font-size: 1.15em;
            margin-bottom: 10px;
            color: #471407;
            font-weight: 600;
            font-family: 'Poppins', sans-serif;
        }
        .nilai-item p {
            font-size: 0.88em;
            color: #666;
            line-height: 1.6;
        }
        .cta-section {
            background: #471407;
            padding: 60px 5%;
            text-align: center;
            color: white;
        }
        .cta-section h3 {
            font-size: 1.8em;
            margin-bottom: 15px;
            font-weight: 500;
            font-family: 'Poppins', sans-serif;
        }
        .cta-section p {
            opacity: 0.85;
            margin-bottom: 30px;
            max-width: 550px;
            margin-left: auto;
            margin-right: auto;
        }
        .cta-btn {
            display: inline-block;
            background: white;
            color: #471407;
            padding: 12px 35px;
            border-radius: 40px;
            font-weight: 600;
            transition: all 0.3s;
            border: 2px solid white;
        }
        .cta-btn:hover {
            background: transparent;
            color: white;
            transform: scale(1.02);
        }
        @media (max-width: 1024px) {
            .nilai-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        @media (max-width: 600px) {
            .about-hero { padding: 70px 5% 50px; }
            .about-hero h1 { font-size: 2em; }
            .about-hero p { font-size: 0.95em; }
            .nilai-grid { grid-template-columns: 1fr; }
            .vm-card { padding: 30px 25px; }
            .team-card { width: 100%; max-width: 260px; }
            .stat-number { font-size: 2em; }
            .stats-grid { gap: 30px; }
        }
    </style>
</head>
<body>
    <?php require 'templates/navbar.php'; ?>
    <section class="about-hero">
        <h1 id="hero-judul">Flona</h1>
        <p id="hero-deskripsi">Platform edukasi flora dan fauna Indonesia yang hadir untuk mendekatkan masyarakat dengan kekayaan alam nusantara, menginspirasi generasi muda untuk mencintai dan melestarikan keanekaragaman hayati.</p>
    </section>

    <section class="visi-misi">
        <div class="vm-card reveal reveal-left">
            <div class="icon"><i class="fas fa-eye"></i></div>
            <h2>Visi Kami</h2>
            <p id="teks-visi">Menjadi platform edukasi flora dan fauna Indonesia terpercaya yang mendorong generasi muda untuk mencintai, memahami, dan aktif melestarikan keanekaragaman hayati nusantara.</p>
        </div>
        <div class="vm-card reveal reveal-right">
            <div class="icon"><i class="fas fa-seedling"></i></div>
            <h2>Misi Kami</h2>
            <p id="teks-misi">Menyediakan informasi akurat, menarik, dan mudah dipahami tentang flora & fauna Indonesia; membangun komunitas peduli lingkungan; serta menghubungkan masyarakat dengan program-program konservasi nyata.</p>
        </div>
    </section>

    <section class="stats-section">
        <div class="stats-grid">
            <div class="stat-item reveal delay-1">
                <span class="stat-number" id="stat-flora">...</span>
                <span class="stat-label">Spesies Flora</span>
            </div>
            <div class="stat-item reveal delay-2">
                <span class="stat-number" id="stat-fauna">...</span>
                <span class="stat-label">Spesies Fauna</span>
            </div>
            <div class="stat-item reveal delay-3">
                <span class="stat-number" id="stat-artikel">...</span>
                <span class="stat-label">Artikel Edukasi</span>
            </div>
            <div class="stat-item reveal delay-4">
                <span class="stat-number" id="stat-user">...</span>
                <span class="stat-label">Pengguna Aktif</span>
            </div>
        </div>
    </section>

    <section class="team-section">
        <h2 class="reveal">Tim Kami</h2>
        <p class="reveal">Orang-orang di balik platform Flona</p>
        <div class="team-grid">
            <div class="team-card reveal delay-1">
                <div class="team-avatar"><i class="fas fa-code"></i></div>
                <h3>Tim Developer</h3>
                <p>Fullstack & UI/UX</p>
            </div>
            <div class="team-card reveal delay-2">
                <div class="team-avatar"><i class="fas fa-leaf"></i></div>
                <h3>Tim Riset</h3>
                <p>Konten & Konservasi</p>
            </div>
            <div class="team-card reveal delay-3">
                <div class="team-avatar"><i class="fas fa-heart"></i></div>
                <h3>Flona Community</h3>
                <p>Relawan & Edukator</p>
            </div>
        </div>
    </section>

    <section class="nilai-section">
        <h2 class="reveal">Nilai-Nilai Kami</h2>
        <p class="reveal">Landasan setiap langkah yang kami ambil untuk menjaga alam Indonesia</p>
        <div class="nilai-grid">
            <div class="nilai-item reveal delay-1"><div class="ni"><i class="fas fa-book-open"></i></div><h3>Edukasi</h3><p>Kami percaya bahwa pengetahuan adalah langkah pertama menuju pelestarian alam yang berkelanjutan.</p></div>
            <div class="nilai-item reveal delay-2"><div class="ni"><i class="fas fa-handshake"></i></div><h3>Kolaborasi</h3><p>Bersama komunitas, pemerintah, dan akademisi untuk menciptakan dampak yang lebih besar.</p></div>
            <div class="nilai-item reveal delay-3"><div class="ni"><i class="fas fa-globe-asia"></i></div><h3>Keberlanjutan</h3><p>Setiap konten berorientasi pada masa depan alam Indonesia yang lebih baik dan lestari.</p></div>
            <div class="nilai-item reveal delay-1"><div class="ni"><i class="fas fa-check-circle"></i></div><h3>Akurasi</h3><p>Informasi yang kami sajikan bersumber dari referensi ilmiah yang terpercaya dan valid.</p></div>
            <div class="nilai-item reveal delay-2"><div class="ni"><i class="fas fa-lightbulb"></i></div><h3>Inovasi</h3><p>Menghadirkan cara baru yang kreatif dan interaktif untuk belajar tentang alam Indonesia.</p></div>
            <div class="nilai-item reveal delay-3"><div class="ni"><i class="fas fa-heartbeat"></i></div><h3>Kepedulian</h3><p>Kami hadir karena cinta yang mendalam terhadap keanekaragaman hayati Indonesia.</p></div>
        </div>
    </section>

    <section class="cta-section">
        <h3 id="cta-judul">Mari Bersama Lestarikan Alam Indonesia</h3>
        <p id="cta-deskripsi">Bergabunglah dengan ribuan pecinta flora dan fauna yang sudah peduli terhadap kelestarian alam nusantara.</p>
        <a href="landingpage.php" class="cta-btn">Jelajahi Sekarang</a>
    </section>

    <script>
        async function loadTentangKami() {
            try {
                const res = await fetch('http://localhost/flona/api/auth/tentang_kami.php', { 
                    credentials: 'include' 
                });
                if (!res.ok) return;
                const data = await res.json();
                if (data.status !== 'success') return;

                const d = data.data;
                if (d.hero_judul) document.getElementById('hero-judul').textContent = d.hero_judul;
                if (d.hero_deskripsi) document.getElementById('hero-deskripsi').textContent = d.hero_deskripsi;
                if (d.visi) document.getElementById('teks-visi').textContent = d.visi;
                if (d.misi) document.getElementById('teks-misi').textContent = d.misi;
                if (d.stat_flora !== undefined) document.getElementById('stat-flora').textContent = d.stat_flora + '+';
                if (d.stat_fauna !== undefined) document.getElementById('stat-fauna').textContent = d.stat_fauna + '+';
                if (d.stat_artikel !== undefined) document.getElementById('stat-artikel').textContent = d.stat_artikel + '+';
                if (d.stat_user !== undefined) document.getElementById('stat-user').textContent = d.stat_user + '+';
                if (d.cta_judul) document.getElementById('cta-judul').textContent = d.cta_judul;
                if (d.cta_deskripsi) document.getElementById('cta-deskripsi').textContent = d.cta_deskripsi;
            } catch (e) {
                console.log('Info: API tentang_kami.php belum tersedia, menggunakan teks default.');
            }
        }

        // Scroll reveal
        const revealEls = document.querySelectorAll('.reveal, .reveal-left, .reveal-right');
        const observer = new IntersectionObserver(entries => {
            entries.forEach(e => { if (e.isIntersecting) e.target.classList.add('visible'); });
        }, { threshold: 0.15 });
        revealEls.forEach(el => observer.observe(el));

        document.addEventListener('DOMContentLoaded', function() {
            loadTentangKami();
        });
    </script>

    <?php require 'templates/footer.php'; ?>
</body>
</html>