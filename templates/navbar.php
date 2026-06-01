<?php
// Pastikan session sudah dimulai dan konsisten
if (session_status() === PHP_SESSION_NONE) {
    session_name('user_session'); 
    session_start();
}

if (!isset($active_page)) $active_page = '';
?>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

html {
    overflow-x: hidden;
}

body {
    font-family: Arial, sans-serif;
    background-color: #ffffff;
    color: #333;
    padding-top: 60px;
    line-height: 1.6;
    overflow-x: hidden;
}

a {
    text-decoration: none;
    color: inherit;
}

nav {
    background-color: #FEFEFE;
    padding: 0.5%;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    z-index: 1000;
    display: flex;
    justify-content: space-between;
    align-items: center;
    height: 60px;
    box-shadow: 0 2px 5px rgba(0,0,0,0.05);
}

.logo img {
    height: 60px;
    width: auto;
    vertical-align: middle;
    margin-left: 20px;
}

.nav-menu {
    display: flex;
    list-style: none;
    margin-right: 20px;
    transition: transform 0.3s ease-in-out;
}

.nav-menu li {
    margin-left: 33px;
    margin-right: 10px;
    display: flex;
    align-items: center;
}

.nav-menu a {
    color: #333;
    text-decoration: none;
    font-size: 16px;
    padding: 10px 0;
    transition: color 0.2s ease, border-bottom 0.2s ease;
    display: block;
}

.nav-menu a:hover {
    color: #471407;
    border-bottom: 2px solid #471407;
    background-color: transparent;
}

.login-btn-nav button {
    color: white;
    background-color: #471407;
    padding: 8px 15px;
    border-radius: 5px;
    border: none;
    font-size: 16px;
    font-family: Arial, sans-serif;
    cursor: pointer;
    transition: background-color 0.2s ease;
    white-space: nowrap;
}

.login-btn-nav button:hover {
    background-color: #7b230d;
    color: white;
}

/* User Dropdown */
.user-dropdown-wrap {
    position: relative;
    display: flex;
    align-items: center;
}

.user-avatar-btn {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background: linear-gradient(135deg, #2d2d2d, #555);
    border: 2px solid #e0e0e0;
    color: white;
    font-size: 15px;
    font-weight: 700;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: box-shadow 0.2s, border-color 0.2s;
    outline: none;
}

.user-avatar-btn:hover {
    box-shadow: 0 0 0 3px rgba(45,45,45,0.15);
    border-color: #aaa;
}

.user-dropdown-menu {
    display: none;
    position: absolute;
    top: calc(100% + 10px);
    right: 0;
    background: white;
    border-radius: 12px;
    box-shadow: 0 8px 30px rgba(0,0,0,0.13);
    min-width: 200px;
    z-index: 9999;
    overflow: hidden;
    animation: dropFade 0.18s ease;
}

@keyframes dropFade {
    from { opacity: 0; transform: translateY(-6px); }
    to   { opacity: 1; transform: translateY(0); }
}

.user-dropdown-menu.open { display: block; }

.dropdown-header {
    padding: 14px 16px 10px;
    border-bottom: 1px solid #f0f0f0;
}

.dropdown-header .d-name {
    font-weight: 700;
    font-size: 0.92em;
    color: #222;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 160px;
}

.dropdown-header .d-email {
    font-size: 0.78em;
    color: #999;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 160px;
}

.dropdown-item-btn {
    display: flex;
    align-items: center;
    gap: 10px;
    width: 100%;
    padding: 11px 16px;
    background: none;
    border: none;
    font-size: 0.88em;
    color: #333;
    cursor: pointer;
    text-align: left;
    transition: background 0.15s;
}

.dropdown-item-btn:hover { background: #f5f5f5; }
.dropdown-item-btn.danger { color: #dc3545; }
.dropdown-item-btn.danger:hover { background: #fff0f0; }

.hamburger {
    display: none;
    cursor: pointer;
    padding: 15px;
    margin-right: 20px;
    z-index: 1100;
    position: relative;
    -webkit-tap-highlight-color: transparent;
    touch-action: manipulation;
    background: none;
    border: none;
    outline: none;
    -webkit-appearance: none;
    appearance: none;
    flex-shrink: 0;
}

.bar {
    display: block;
    width: 25px;
    height: 3px;
    margin: 5px auto;
    transition: all 0.3s ease-in-out;
    background-color: #333;
}

.hamburger.active .bar:nth-child(2) { opacity: 0; }
.hamburger.active .bar:nth-child(1) { transform: translateY(8px) rotate(45deg); }
.hamburger.active .bar:nth-child(3) { transform: translateY(-8px) rotate(-45deg); }

/* Toast */
.toast {
    visibility: hidden;
    min-width: 250px;
    background-color: #333;
    color: #fff;
    text-align: center;
    border-radius: 5px;
    padding: 16px;
    position: fixed;
    z-index: 10001;
    bottom: 30px;
    left: 50%;
    transform: translateX(-50%);
    font-size: 14px;
    opacity: 0;
    transition: opacity 0.5s;
}
.toast.show {
    visibility: visible;
    opacity: 1;
}

/* Modal Styles */
.modal-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.6);
    z-index: 10000;
    justify-content: center;
    align-items: center;
    opacity: 0;
    transition: opacity 0.3s ease;
}
.modal-overlay.active {
    display: flex;
    opacity: 1;
}
.login-modal {
    background-color: #ffffff;
    padding: 20px;
    border-radius: 10px;
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
    width: 90%;
    max-width: 400px;
    position: relative;
    transform: translateY(-20px);
    transition: transform 0.3s ease;
}
.modal-overlay.active .login-modal {
    transform: translateY(0);
}
.close-btn {
    position: absolute;
    top: 15px;
    right: 20px;
    font-size: 1.5em;
    font-weight: bold;
    color: #333;
    cursor: pointer;
    border: none;
    background: none;
    line-height: 1;
}
.modal-header {
    text-align: center;
    margin-bottom: 20px;
}
.modal-header img {
    height: 50px;
    margin-bottom: 10px;
}
.modal-header h2 {
    font-size: 1.3em;
    margin-bottom: 5px;
    color: #471407;
}
.modal-header p {
    color: #777;
    font-size: 0.9em;
}
.input-group {
    margin-bottom: 20px;
    text-align: left;
}
.input-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: bold;
    font-size: 0.9em;
}
.input-group input {
    width: 100%;
    padding: 12px;
    border: 1px solid #ccc;
    border-radius: 4px;
    font-size: 1em;
}
.login-btn-modal {
    width: 100%;
    padding: 12px;
    background-color: #471407;
    color: white;
    border: none;
    border-radius: 4px;
    font-size: 1.1em;
    font-weight: bold;
    cursor: pointer;
    transition: background-color 0.3s;
}
.login-btn-modal:hover {
    background-color: #7b230d;
}
.modal-options {
    margin-top: 25px;
    font-size: 0.9em;
    text-align: center;
}
.modal-options a {
    color: #471407;
    text-decoration: none;
    font-weight: 600;
}

/* Search Bar */
.nav-search {
    flex: 1;
    max-width: 480px;
    margin: 0 24px;
    position: relative;
}

.nav-search form {
    display: flex;
    align-items: center;
    background: #f4f4f4;
    border: 1.5px solid #e5e5e5;
    border-radius: 25px;
    overflow: hidden;
    transition: border-color 0.2s, box-shadow 0.2s;
}

.nav-search form:focus-within {
    border-color: #471407;
    box-shadow: 0 0 0 3px rgba(71,20,7,0.08);
    background: #fff;
}

.nav-search input {
    flex: 1;
    border: none;
    background: transparent;
    padding: 8px 16px;
    font-size: 14px;
    color: #333;
    outline: none;
    font-family: Arial, sans-serif;
    min-width: 0;
}

.nav-search input::placeholder {
    color: #aaa;
}

.nav-search button[type="submit"] {
    background: none;
    border: none;
    padding: 8px 14px 8px 8px;
    cursor: pointer;
    color: #888;
    display: flex;
    align-items: center;
    transition: color 0.2s;
    flex-shrink: 0;
}

.nav-search button[type="submit"]:hover {
    color: #471407;
}

.nav-search button[type="submit"] svg {
    width: 16px;
    height: 16px;
    stroke: currentColor;
    fill: none;
    stroke-width: 2;
    stroke-linecap: round;
    stroke-linejoin: round;
}

/* Responsive Navbar */
@media (max-width: 600px) {
    body { padding-top: 50px; }
    nav { height: 50px; }
    .logo img { height: 45px; margin-left: 10px; }
    .nav-search { display: flex; max-width: 180px; margin: 0 8px; flex: 1; }
    .hamburger { display: block; }
    .nav-menu {
        display: flex;
        flex-direction: column;
        position: fixed;
        top: 50px;
        left: 0;
        width: 100%;
        max-height: 0;
        overflow: hidden;
        transition: max-height 0.3s ease-out, padding 0.3s ease-out;
        background-color: #FEFEFE;
        box-shadow: 0 4px 8px rgba(0,0,0,0.12);
        padding: 0 20px;
        margin-right: 0;
        z-index: 999;
    }
    .nav-menu.active {
        max-height: 500px;
        overflow-y: auto;
        padding: 12px 20px 20px;
    }
    .nav-menu li {
        margin: 15px 0;
        text-align: center;
        border-bottom: 1px solid #eee;
        padding-bottom: 10px;
        display: block;
    }
    .nav-menu li:last-child { border-bottom: none; }
    .nav-menu a, .login-btn-nav button {
        display: block;
        font-size: 1.2em;
        color: #471407;
        background: none;
        border: none;
        padding: 10px;
        width: 100%;
    }
}

@media (min-width: 601px) {
    .nav-menu {
        display: flex !important;
        position: static;
        flex-direction: row;
        padding: 0;
        box-shadow: none;
    }
    .hamburger {
        display: none !important;
    }
}
</style>

<nav>
    <div class="logo">
        <img src="img/logobaru.png" alt="Logo Flona">
    </div>

    <!-- Search  -->
    <div class="nav-search" id="nav-search-wrap">
        <form id="navbar-search-form" autocomplete="off" onsubmit="return handleNavSearch(event)">
            <input 
                type="text" 
                id="navbar-search-input" 
                placeholder="Search"
            >
            <button type="submit">
                <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            </button>
        </form>
    </div>

    <button class="hamburger" id="hamburger-icon" onclick="toggleHamburger()" aria-label="Toggle menu" type="button">
        <span class="bar"></span>
        <span class="bar"></span>
        <span class="bar"></span>
    </button>

    <ul class="nav-menu" id="nav-menu">
        <li><a href="landingpage.php" <?= $active_page==='home'?'style="color:#471407;border-bottom:2px solid #471407;"':'' ?>>Home</a></li>
        <li><a href="fauna.php"       <?= $active_page==='fauna'?'style="color:#471407;border-bottom:2px solid #471407;"':'' ?>>Fauna</a></li>
        <li><a href="flora.php"       <?= $active_page==='flora'?'style="color:#471407;border-bottom:2px solid #471407;"':'' ?>>Flora</a></li>
        <li><a href="konservasi.php"  <?= $active_page==='konservasi'?'style="color:#471407;border-bottom:2px solid #471407;"':'' ?>>Konservasi</a></li>
        <li><a href="tentangkami.php" <?= $active_page==='tentangkami'?'style="color:#471407;border-bottom:2px solid #471407;"':'' ?>>Tentang Kami</a></li>
        
        <?php if (isset($_SESSION['user_id']) && !empty($_SESSION['user_id'])): ?>
        <!-- SUDAH LOGIN → tampilkan avatar dropdown -->
        <li id="nav-user-item">
            <div class="user-dropdown-wrap">
                <button class="user-avatar-btn" id="user-avatar-btn" title="Akun saya">
                    <?= strtoupper(mb_substr($_SESSION['user_nama'] ?? '?', 0, 1)) ?>
                </button>
                <div class="user-dropdown-menu" id="user-dropdown-menu">
                    <div class="dropdown-header">
                        <div class="d-name"><?= htmlspecialchars($_SESSION['user_nama'] ?? '') ?></div>
                        <div class="d-email"><?= htmlspecialchars($_SESSION['user_email'] ?? '') ?></div>
                    </div>
                    <?php if ($active_page !== 'profil'): ?>
                        <button class="dropdown-item-btn" onclick="window.location.href='profil.php'">👤 Profil Saya</button>
                    <?php endif; ?>
                    <button class="dropdown-item-btn danger" id="nav-logout-btn">🚪 Logout</button>
                </div>
            </div>
        </li>
        <?php else: ?>
        <!-- klo blm login nampilin login-->
        <li class="login-btn-nav" id="nav-login-item">
            <button id="open-login-modal">Login</button>
        </li>
        <?php endif; ?>
    </ul>
</nav>

<div id="toast" class="toast"></div>

<!-- Modal Login -->
<div class="modal-overlay" id="login-modal-overlay">
    <div class="login-modal">
        <button class="close-btn" id="close-login-modal">&times;</button>
        <div class="modal-header">
            <img src="img/logobaruu.png" alt="Logo">
            <h2>Selamat Datang di Flona</h2>
            <p>Silakan masuk untuk melanjutkan</p>
        </div>
        <form id="login-form">
            <div class="input-group">
                <label for="email">Alamat Email</label>
                <input type="email" id="email" name="email" required placeholder="Masukkan email Anda">
            </div>
            <div class="input-group">
                <label for="password">Kata Sandi</label>
                <input type="password" id="password" name="password" required placeholder="Masukkan kata sandi">
            </div>
            <button type="submit" class="login-btn-modal">Masuk</button>
        </form>
        <div class="modal-options">
            <p>Belum punya akun? <a href="#" id="open-register-modal">Daftar Sekarang</a></p>
            <p style="margin-top:8px;"><a href="#" id="open-forgot-modal">Lupa Kata Sandi?</a></p>
        </div>
    </div>
</div>

<!--  Register -->
<div class="modal-overlay" id="register-modal-overlay">
    <div class="login-modal">
        <button class="close-btn" id="close-register-modal">&times;</button>
        <div class="modal-header">
            <img src="img/logobaruu.png" alt="Logo">
            <h2>Daftar Akun Baru</h2>
            <p>Daftar sekarang untuk mulai menggunakan layanan kami</p>
        </div>
        <form id="register-form">
            <div class="input-group">
                <label for="reg-name">Nama Lengkap</label>
                <input type="text" id="reg-name" name="name" required placeholder="Masukkan nama Anda">
            </div>
            <div class="input-group">
                <label for="reg-email">Alamat Email</label>
                <input type="email" id="reg-email" name="email" required placeholder="Masukkan email">
            </div>
            <div class="input-group">
                <label for="reg-password">Kata Sandi</label>
                <input type="password" id="reg-password" name="password" required placeholder="Buat kata sandi">
            </div>
            <div class="input-group">
                <label for="reg-confirm_password">Konfirmasi Kata Sandi</label>
                <input type="password" id="reg-confirm_password" name="confirm_password" required placeholder="Ulangi kata sandi">
            </div>
            <button type="submit" class="login-btn-modal">Daftar Sekarang</button>
        </form>
        <div class="modal-options">
            <p>Sudah punya akun? <a href="#" id="open-login-from-register">Masuk di sini</a></p>
        </div>
    </div>
</div>

<!--  Lupa Sandi -->
<div class="modal-overlay" id="forgot-modal-overlay">
    <div class="login-modal">
        <button class="close-btn" id="close-forgot-modal">&times;</button>
        <div class="modal-header">
            <img src="img/logobaruu.png" alt="Logo">
            <h2>Lupa Kata Sandi</h2>
            <p id="forgot-subtitle">Masukkan email akun Anda</p>
        </div>
        <div id="forgot-step-1">
            <form id="forgot-email-form">
                <div class="input-group">
                    <label for="forgot-email">Alamat Email</label>
                    <input type="email" id="forgot-email" required placeholder="Masukkan email Anda">
                </div>
                <button type="submit" class="login-btn-modal">Kirim Kode</button>
            </form>
        </div>
        <div id="forgot-step-2" style="display:none;">
            <div id="token-display-box" style="background:#f0f4ff;border:1px dashed #aac;border-radius:8px;padding:12px 16px;margin-bottom:18px;text-align:center;font-size:0.88em;color:#444;">
                <span style="display:block;margin-bottom:4px;color:#888;">Kode verifikasi Anda:</span>
                <strong id="token-display" style="font-size:1.4em;letter-spacing:4px;color:#2d2d2d;"></strong>
            </div>
            <form id="forgot-reset-form">
                <div class="input-group">
                    <label for="forgot-token">Kode Verifikasi</label>
                    <input type="text" id="forgot-token" required placeholder="Masukkan kode di atas" maxlength="8">
                </div>
                <div class="input-group">
                    <label for="forgot-newpass">Kata Sandi Baru</label>
                    <input type="password" id="forgot-newpass" required placeholder="Minimal 6 karakter">
                </div>
                <div class="input-group">
                    <label for="forgot-confirmpass">Konfirmasi Kata Sandi</label>
                    <input type="password" id="forgot-confirmpass" required placeholder="Ulangi kata sandi baru">
                </div>
                <button type="submit" class="login-btn-modal">Ganti Kata Sandi</button>
            </form>
        </div>
        <div class="modal-options">
            <p><a href="#" id="back-to-login-from-forgot">← Kembali ke Login</a></p>
        </div>
    </div>
</div>

<script>

function toggleHamburger() {
    var h = document.getElementById('hamburger-icon');
    var m = document.getElementById('nav-menu');
    if (!h || !m) return;
    var open = m.classList.toggle('active');
    h.classList.toggle('active', open);
}

// Fallback touchstart untuk iOS Safari
(function() {
    var h = document.getElementById('hamburger-icon');
    if (h) {
        h.addEventListener('touchstart', function(e) {
            e.preventDefault();
            toggleHamburger();
        }, { passive: false });
    }
})();

document.addEventListener('click', function(e) {
    var h = document.getElementById('hamburger-icon');
    var m = document.getElementById('nav-menu');
    if (!h || !m) return;
    if (!m.contains(e.target) && !h.contains(e.target)) {
        m.classList.remove('active');
        h.classList.remove('active');
    }
});

function handleNavSearch(e) {
    e.preventDefault();
    const q = document.getElementById('navbar-search-input').value.trim();
    if (!q) return false;
    window.location.href = 'search.php?q=' + encodeURIComponent(q);
    return false;
}

document.addEventListener('click', function(e) {
    const btn  = document.getElementById('user-avatar-btn');
    const menu = document.getElementById('user-dropdown-menu');
    if (!btn || !menu) return;
    if (btn.contains(e.target)) {
        menu.classList.toggle('open');
    } else if (!menu.contains(e.target)) {
        menu.classList.remove('open');
    }
});

document.addEventListener('click', async function(e) {
    if (e.target && e.target.id === 'nav-logout-btn') {
        e.preventDefault();
        try {
            const response = await fetch('api/auth/logout.php', { 
                method: 'POST', 
                credentials: 'include',
                headers: { 'Content-Type': 'application/json' }
            });
            const result = await response.json();
            if (result.status === 'success') {
                window.location.href = 'landingpage.php';
            } else {
                window.location.href = 'landingpage.php';
            }
        } catch(err) {
            console.log('Logout error:', err);
            window.location.href = 'landingpage.php';
        }
    }
});

// hamburger toggle via onclick="toggleHamburger()" di HTML


function openModal(modal) {
    if (modal) {
        modal.style.display = 'flex';
        setTimeout(() => modal.classList.add('active'), 10);
        document.body.style.overflow = 'hidden';
    }
}

function closeModal(modal) {
    if (modal) {
        modal.classList.remove('active');
        setTimeout(() => { modal.style.display = 'none'; }, 300);
        document.body.style.overflow = '';
    }
}

function showToast(message, duration = 3000) {
    const toast = document.getElementById('toast');
    if (!toast) return;
    toast.textContent = message;
    toast.classList.add('show');
    setTimeout(() => toast.classList.remove('show'), duration);
}

// Login modal elements
var loginOverlay = document.getElementById('login-modal-overlay');
var openLoginBtn = document.getElementById('open-login-modal');
var closeLoginBtn = document.getElementById('close-login-modal');

if (openLoginBtn) {
    openLoginBtn.addEventListener('click', () => openModal(loginOverlay));
}
if (closeLoginBtn) {
    closeLoginBtn.addEventListener('click', () => closeModal(loginOverlay));
}

// Register modal
var registerOverlay = document.getElementById('register-modal-overlay');
var openRegisterBtn = document.getElementById('open-register-modal');
var closeRegisterBtn = document.getElementById('close-register-modal');
var openLoginFromRegister = document.getElementById('open-login-from-register');

if (openRegisterBtn) {
    openRegisterBtn.addEventListener('click', (e) => {
        e.preventDefault();
        closeModal(loginOverlay);
        openModal(registerOverlay);
    });
}
if (closeRegisterBtn) {
    closeRegisterBtn.addEventListener('click', () => closeModal(registerOverlay));
}
if (openLoginFromRegister) {
    openLoginFromRegister.addEventListener('click', (e) => {
        e.preventDefault();
        closeModal(registerOverlay);
        openModal(loginOverlay);
    });
}

// Forgot modal
var forgotOverlay = document.getElementById('forgot-modal-overlay');
var openForgotBtn = document.getElementById('open-forgot-modal');
var closeForgotBtn = document.getElementById('close-forgot-modal');
var backToLogin = document.getElementById('back-to-login-from-forgot');

if (openForgotBtn) {
    openForgotBtn.addEventListener('click', (e) => {
        e.preventDefault();
        closeModal(loginOverlay);
        openModal(forgotOverlay);
    });
}
if (closeForgotBtn) {
    closeForgotBtn.addEventListener('click', () => closeModal(forgotOverlay));
}
if (backToLogin) {
    backToLogin.addEventListener('click', (e) => {
        e.preventDefault();
        closeModal(forgotOverlay);
        openModal(loginOverlay);
    });
}

// Handle login form submission
var loginForm = document.getElementById('login-form');
if (loginForm) {
    loginForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const email = document.getElementById('email').value;
        const password = document.getElementById('password').value;
        
        try {
            const response = await fetch('api/auth/login.php', {
                method: 'POST',
                credentials: 'include',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ email, password })
            });
            const data = await response.json();
            if (data.status === 'success') {
                showToast('Login berhasil!');
                setTimeout(() => window.location.reload(), 1000);
            } else {
                showToast(data.message || 'Login gagal');
            }
        } catch (err) {
            showToast('Gagal terhubung ke server');
        }
    });
}

// Handle register form submission
var registerForm = document.getElementById('register-form');
if (registerForm) {
    registerForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const name = document.getElementById('reg-name').value;
        const email = document.getElementById('reg-email').value;
        const password = document.getElementById('reg-password').value;
        const confirmPassword = document.getElementById('reg-confirm_password').value;
        
        if (password !== confirmPassword) {
            showToast('Password dan konfirmasi password tidak cocok');
            return;
        }
        
        try {
            const response = await fetch('api/auth/register.php', {
                method: 'POST',
                credentials: 'include',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ nama: name, email, password })
            });
            const data = await response.json();
            if (data.status === 'success') {
                showToast('Registrasi berhasil! Silakan login.');
                closeModal(registerOverlay);
                openModal(loginOverlay);
                document.getElementById('register-form').reset();
            } else {
                showToast(data.message || 'Registrasi gagal');
            }
        } catch (err) {
            showToast('Gagal terhubung ke server');
        }
    });
}

// Handle forgot password - step 1
var forgotEmailForm = document.getElementById('forgot-email-form');
if (forgotEmailForm) {
    forgotEmailForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const email = document.getElementById('forgot-email').value;
        
        try {
            const response = await fetch('api/auth/forgot_password.php', {
                method: 'POST',
                credentials: 'include',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ email })
            });
            const data = await response.json();
            if (data.status === 'success') {
                document.getElementById('forgot-step-1').style.display = 'none';
                document.getElementById('forgot-step-2').style.display = 'block';
                document.getElementById('token-display').textContent = data.token;
                showToast('Kode verifikasi telah dikirim ke email Anda');
            } else {
                showToast(data.message || 'Email tidak ditemukan');
            }
        } catch (err) {
            showToast('Gagal terhubung ke server');
        }
    });
}

// Handle forgot password - step 2 (reset)
var forgotResetForm = document.getElementById('forgot-reset-form');
if (forgotResetForm) {
    forgotResetForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const email = document.getElementById('forgot-email').value;
        const token = document.getElementById('forgot-token').value;
        const newpass = document.getElementById('forgot-newpass').value;
        const confirmpass = document.getElementById('forgot-confirmpass').value;
        
        if (newpass !== confirmpass) {
            showToast('Password baru tidak cocok');
            return;
        }
        
        if (newpass.length < 6) {
            showToast('Password minimal 6 karakter');
            return;
        }
        
        try {
            const response = await fetch('api/auth/reset_password.php', {
                method: 'POST',
                credentials: 'include',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ email, token, password: newpass })
            });
            const data = await response.json();
            if (data.status === 'success') {
                showToast('Password berhasil direset! Silakan login.');
                closeModal(forgotOverlay);
                openModal(loginOverlay);
                // Reset form
                document.getElementById('forgot-step-1').style.display = 'block';
                document.getElementById('forgot-step-2').style.display = 'none';
                document.getElementById('forgot-email').value = '';
                document.getElementById('forgot-token').value = '';
                document.getElementById('forgot-newpass').value = '';
                document.getElementById('forgot-confirmpass').value = '';
            } else {
                showToast(data.message || 'Gagal mereset password');
            }
        } catch (err) {
            showToast('Gagal terhubung ke server');
        }
    });
}
</script>