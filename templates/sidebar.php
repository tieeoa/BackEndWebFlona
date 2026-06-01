<div class="sidebar">
    <div class="sidebar-top">
        <div class="logo-admin">
            <img src="<?= str_repeat('../', substr_count($_SERVER['PHP_SELF'], '/') - 2) ?>img/logobaruu.png" alt="Flona Logo">
        </div>
        <div class="user-profile-sidebar">
            <div class="user-icon">👤</div>
            <div class="user-info">
                <p class="username"><?= htmlspecialchars($_SESSION['nama']) ?></p>
                <p class="handle">Admin</p>
            </div>
        </div>
        <ul class="menu-list">
            <li class="<?= $page === 'dashboard' ? 'active' : '' ?>">
                <a href="index.php?page=dashboard">
                    <img src="<?= str_repeat('../', substr_count($_SERVER['PHP_SELF'], '/') - 2) ?>img/home.png" class="menu-icon" alt="">
                    Dashboard
                </a>
            </li>
            <li class="<?= $page === 'notifikasi' ? 'active' : '' ?>">
                <a href="index.php?page=notifikasi" id="notifLink">
                    <img src="<?= str_repeat('../', substr_count($_SERVER['PHP_SELF'], '/') - 2) ?>img/notification.png" class="menu-icon" alt="">
                    Notifikasi
                    <span id="sidebarNotifBadge" style="background:#d9534f; color:white; font-size:0.7em; padding:2px 6px; border-radius:10px; margin-left:auto; display:none;">0</span>
                </a>
            </li>
            <li class="<?= $page === 'user' ? 'active' : '' ?>">
                <a href="index.php?page=user">
                    <img src="<?= str_repeat('../', substr_count($_SERVER['PHP_SELF'], '/') - 2) ?>img/user.png" class="menu-icon menu-icon-large" alt="">
                    Data User
                </a>
            </li>
            <li class="<?= $page === 'saran' ? 'active' : '' ?>">
                <a href="index.php?page=saran">
                    <img src="<?= str_repeat('../', substr_count($_SERVER['PHP_SELF'], '/') - 2) ?>img/feedback.png" class="menu-icon menu-icon-large" alt="">
                    Saran User
                </a>
            </li>
            <li class="<?= $page === 'rating' ? 'active' : '' ?>">
                <a href="index.php?page=rating">
                    <img src="<?= str_repeat('../', substr_count($_SERVER['PHP_SELF'], '/') - 2) ?>img/rating.png" class="menu-icon menu-icon-large" alt="">
                    Rating
                </a>
            </li>
            <li class="has-submenu <?= in_array($page, ['berita']) ? 'open' : '' ?>">
                <a href="#">
                    <img src="<?= str_repeat('../', substr_count($_SERVER['PHP_SELF'], '/') - 2) ?>img/plus.png" class="menu-icon" alt="">
                    Kelola Berita
                </a>
                <ul class="submenu-list">
                    <li class="<?= ($page === 'berita' && ($_GET['tab'] ?? '') === 'flora') ? 'active' : '' ?>">
                        <a href="index.php?page=berita&tab=flora">Flora</a>
                    </li>
                    <li class="<?= ($page === 'berita' && ($_GET['tab'] ?? '') === 'fauna') ? 'active' : '' ?>">
                        <a href="index.php?page=berita&tab=fauna">Fauna</a>
                    </li>
                    <li class="<?= ($page === 'berita' && ($_GET['tab'] ?? '') === 'konservasi') ? 'active' : '' ?>">
                        <a href="index.php?page=berita&tab=konservasi">Konservasi</a>
                    </li>
                    <li class="<?= ($page === 'berita' && ($_GET['tab'] ?? '') === 'fakta_unik') ? 'active' : '' ?>">
                        <a href="index.php?page=berita&tab=fakta_unik">Landingpage</a>
                    </li>
                    <li class="<?= ($page === 'berita' && ($_GET['tab'] ?? '') === 'tentang_kami') ? 'active' : '' ?>">
    <a href="index.php?page=berita&tab=tentang_kami">Tentang Kami</a>
</li>
                </ul>
            </li>
        </ul>
    </div>
    <div class="logout">
        <a href="auth/logout.php">
            <img src="<?= str_repeat('../', substr_count($_SERVER['PHP_SELF'], '/') - 2) ?>img/logout.png" class="menu-icon" style="width:25px;height:25px;margin-right:12px;" alt="">
            Keluar
        </a>
    </div>
</div>

<style>
.menu-icon-large {
    width: 22px !important;
    height: 22px !important;
}

/* Style untuk badge sidebar */
#sidebarNotifBadge {
    transition: all 0.2s ease;
}
</style>

<script>
// Fungsi untuk update badge notifikasi di sidebar
function updateSidebarBadge() {
    fetch('get_notif_count.php')
        .then(response => response.json())
        .then(data => {
            const badge = document.getElementById('sidebarNotifBadge');
            if (badge) {
                if (data.count > 0) {
                    badge.textContent = data.count;
                    badge.style.display = 'inline-block';
                } else {
                    badge.style.display = 'none';
                }
            }
        })
        .catch(err => console.warn('Gagal update badge:', err));
}

// update setiap 5 fetik
setInterval(updateSidebarBadge, 5000);

// Update badge saat halaman dimuat
document.addEventListener('DOMContentLoaded', updateSidebarBadge);
</script>

<script>
    document.querySelectorAll('.has-submenu > a').forEach(link => {
        link.addEventListener('click', e => {
            e.preventDefault();
            if (window.innerWidth > 900) {
                link.parentElement.classList.toggle('open');
            }
        });
    });
</script>