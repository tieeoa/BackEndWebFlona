<?php
require_once 'C:/laragon/www/flona/admin/config/database.php';

// Inisialisasi session jika belum ada
if (!isset($_SESSION['notif_read_at'])) {
    $_SESSION['notif_read_at'] = '2000-01-01 00:00:00';
}
if (!isset($_SESSION['notif_read'])) {
    $_SESSION['notif_read'] = [];
}

$read_at   = $_SESSION['notif_read_at'];
$read_list = $_SESSION['notif_read'];

// Handle AJAX get notif count
if (isset($_GET['get_notif_count'])) {
    header('Content-Type: application/json');
    
    $sarans_count = $conn->query("
        SELECT s.id, s.created_at, 'saran' as tipe
        FROM saran s
        ORDER BY s.created_at DESC
        LIMIT 10
    ");
    
    $ratings_count = $conn->query("
        SELECT r.id, r.created_at, 'rating' as tipe
        FROM rating r
        ORDER BY r.created_at DESC
        LIMIT 10
    ");
    
    $unread_count = 0;
    
    while ($row = $sarans_count->fetch_assoc()) {
        if (($row['created_at'] > $read_at) && !in_array('saran_' . $row['id'], $read_list)) {
            $unread_count++;
        }
    }
    
    while ($row = $ratings_count->fetch_assoc()) {
        if (($row['created_at'] > $read_at) && !in_array('rating_' . $row['id'], $read_list)) {
            $unread_count++;
        }
    }
    
    echo json_encode(['count' => $unread_count]);
    exit();
}

// Ambil saran terbaru
$sarans = $conn->query("
    SELECT s.id, s.pesan, s.created_at, u.nama, 'saran' as tipe
    FROM saran s
    LEFT JOIN users u ON s.user_id = u.id
    ORDER BY s.created_at DESC
    LIMIT 10
");

// Ambil rating terbaru
$ratings = $conn->query("
    SELECT r.id, r.nilai, r.created_at, u.nama, 'rating' as tipe
    FROM rating r
    LEFT JOIN users u ON r.user_id = u.id
    ORDER BY r.created_at DESC
    LIMIT 10
");

// Gabungkan dan sort berdarkan tanggal
$notifikasi = [];

while ($row = $sarans->fetch_assoc()) {
    $notifikasi[] = [
        'id'      => 'saran_' . $row['id'],
        'tipe'    => 'saran',
        'judul'   => 'Saran baru dari ' . htmlspecialchars($row['nama'] ?? 'User'),
        'pesan'   => htmlspecialchars(substr($row['pesan'], 0, 100)) . (strlen($row['pesan']) > 100 ? '...' : ''),
        'waktu'   => $row['created_at'],
        'unread'  => ($row['created_at'] > $read_at) && !in_array('saran_' . $row['id'], $read_list),
    ];
}

while ($row = $ratings->fetch_assoc()) {
    $bintang = str_repeat('★', $row['nilai']) . str_repeat('☆', 5 - $row['nilai']);
    $notifikasi[] = [
        'id'      => 'rating_' . $row['id'],
        'tipe'    => 'rating',
        'judul'   => 'Rating baru dari ' . htmlspecialchars($row['nama'] ?? 'User'),
        'pesan'   => 'Memberikan nilai ' . $bintang . ' (' . $row['nilai'] . '/5)',
        'waktu'   => $row['created_at'],
        'unread'  => ($row['created_at'] > $read_at) && !in_array('rating_' . $row['id'], $read_list),
    ];
}

// Sort by waktu terbaru
usort($notifikasi, fn($a, $b) => strtotime($b['waktu']) - strtotime($a['waktu']));

// Hitung unread
$total_unread = count(array_filter($notifikasi, fn($n) => $n['unread']));

// Fungsi waktu relatif
function waktuRelatif($datetime) {
    $selisih = time() - strtotime($datetime);
    if ($selisih < 60)           return 'Baru saja';
    if ($selisih < 3600)         return floor($selisih / 60) . ' menit yang lalu';
    if ($selisih < 86400)        return floor($selisih / 3600) . ' jam yang lalu';
    if ($selisih < 604800)       return floor($selisih / 86400) . ' hari yang lalu';
    return date('d M Y', strtotime($datetime));
}

// Penanganan AJAX POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'read' && isset($_POST['id'])) {
            if (!isset($_SESSION['notif_read'])) {
                $_SESSION['notif_read'] = [];
            }
            if (!in_array($_POST['id'], $_SESSION['notif_read'])) {
                $_SESSION['notif_read'][] = $_POST['id'];
            }
            echo json_encode(['success' => true]);
            exit();
        }
        
        if ($_POST['action'] === 'read_all') {
            $_SESSION['notif_read_at'] = date('Y-m-d H:i:s');
            echo json_encode(['success' => true]);
            exit();
        }
    }
}
?>

<style>
.table-container {
    background: white;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 2px 12px rgba(0,0,0,0.08);
}
.table-header {
    padding: 15px 20px;
    border-bottom: 1px solid #eee;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.table-header h3 {
    margin: 0;
    color: #471407;
}
.notif-list {
    width: 100%;
}
.notif-item {
    display: block;
    padding: 16px 20px;
    border-bottom: 1px solid #eee;
    border-left: 4px solid transparent;
    transition: all 0.2s;
    cursor: pointer;
}
.notif-item.unread {
    background: #fdf5f3;
    border-left-color: #471407;
}
.notif-item.read {
    background: white;
    border-left-color: transparent;
}
.notif-item:hover {
    background: #faf9f8;
}
.notif-content {
    flex: 1;
}
.notif-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
}
.notif-title {
    font-weight: 600;
    font-size: 0.9rem;
    color: #333;
}
.notif-badge {
    width: 8px;
    height: 8px;
    background: #471407;
    border-radius: 50%;
    display: inline-block;
}
.notif-message {
    font-size: 0.85rem;
    color: #555;
    margin-top: 6px;
    margin-bottom: 0;
}
.notif-time {
    font-size: 0.75rem;
    color: #aaa;
    display: block;
    margin-top: 6px;
}
.btn-mark-all {
    background: #28a745;
    color: white;
    border: none;
    padding: 8px 16px;
    border-radius: 6px;
    cursor: pointer;
    font-size: 13px;
    transition: background 0.2s;
}
.btn-mark-all:hover {
    background: #218838;
}
.alert {
    padding: 12px 16px;
    border-radius: 8px;
    margin-bottom: 20px;
}
.alert-success {
    background: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}
.stats-grid {
    display: flex;
    gap: 20px;
    margin-bottom: 25px;
}
.stat-card {
    flex: 1;
    background: white;
    border-radius: 12px;
    padding: 20px;
    text-align: center;
    box-shadow: 0 2px 12px rgba(0,0,0,0.08);
}
.stat-card .number {
    font-size: 28px;
    font-weight: bold;
    color: #471407;
}
.stat-card .label {
    color: #666;
    font-size: 14px;
    margin-top: 5px;
}
</style>

<div style="margin-bottom:20px;">
    <h2 style="color:#471407;">Pusat Notifikasi</h2>
</div>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'marked_all'): ?>
    <div class="alert alert-success">Semua notifikasi telah ditandai dibaca!</div>
<?php endif; ?>

<!-- STATISTIK NOTIFIKASI -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="number"><?= count($notifikasi) ?></div>
        <div class="label">Total Notifikasi</div>
    </div>
    <div class="stat-card">
        <div class="number" id="unreadCount"><?= $total_unread ?></div>
        <div class="label">Belum Dibaca</div>
    </div>
</div>

<!-- TABEL NOTIFIKASI -->
<div class="table-container">
    <div class="table-header">
        <h3>Daftar Notifikasi</h3>
        <?php if ($total_unread > 0): ?>
            <button class="btn-mark-all" id="markAllBtn">Tandai Semua Dibaca</button>
        <?php endif; ?>
    </div>

    <?php if (empty($notifikasi)): ?>
        <div style="padding: 50px; text-align: center; color: #aaa;">
            Belum ada notifikasi
        </div>
    <?php else: ?>
        <div class="notif-list" id="notifList">
            <?php foreach ($notifikasi as $index => $notif): ?>
            <div class="notif-item <?= $notif['unread'] ? 'unread' : 'read' ?>" 
                 data-id="<?= $notif['id'] ?>"
                 data-index="<?= $index ?>">
                <div class="notif-content">
                    <div class="notif-header">
                        <strong class="notif-title">
                            <?= $notif['judul'] ?>
                        </strong>
                        <?php if ($notif['unread']): ?>
                            <span class="notif-badge"></span>
                        <?php endif; ?>
                    </div>
                    <p class="notif-message">
                        <?= $notif['pesan'] ?>
                    </p>
                    <span class="notif-time">
                        <?= waktuRelatif($notif['waktu']) ?>
                    </span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script>
function updateSidebarDotFromHere() {
    fetch(window.location.href + '?get_notif_count=1')
        .then(response => response.json())
        .then(data => {
            // Update dot di sidebar (parent window)
            if (window.parent && window.parent.document) {
                const parentDot = window.parent.document.getElementById('sidebarNotifDot');
                if (parentDot) {
                    parentDot.style.display = data.count > 0 ? 'inline-block' : 'none';
                }
            }
            // Update dot di halaman sendiri jika ada
            const dot = document.getElementById('sidebarNotifDot');
            if (dot) {
                dot.style.display = data.count > 0 ? 'inline-block' : 'none';
            }
        })
        .catch(err => console.warn('Gagal update dot:', err));
}

// Fungsi update angka belum dibaca
function updateUnreadCount() {
    const unreadItems = document.querySelectorAll('.notif-item.unread');
    const count = unreadItems.length;
    const unreadCountElement = document.getElementById('unreadCount');
    const markAllBtn = document.getElementById('markAllBtn');
    
    if (unreadCountElement) {
        unreadCountElement.textContent = count;
    }
    
    // Update dot di sidebar
    updateSidebarDotFromHere();
    
    if (count > 0) {
        if (!markAllBtn) {
            const headerDiv = document.querySelector('.table-header');
            const newBtn = document.createElement('button');
            newBtn.className = 'btn-mark-all';
            newBtn.id = 'markAllBtn';
            newBtn.textContent = 'Tandai Semua Dibaca';
            headerDiv.appendChild(newBtn);
            document.getElementById('markAllBtn').addEventListener('click', markAllAsRead);
        }
    } else {
        if (markAllBtn && markAllBtn.remove) markAllBtn.remove();
    }
}

// Fungsi untuk menyimpan status baca ke session via AJAX
function markAsRead(notifId, element) {
    fetch(window.location.href, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'action=read&id=' + encodeURIComponent(notifId)
    }).then(() => {
        element.classList.remove('unread');
        element.classList.add('read');
        
        const badge = element.querySelector('.notif-badge');
        if (badge) badge.remove();
        
        updateUnreadCount();
    }).catch(err => console.warn('AJAX error:', err));
}

// Fungsi untuk menandai semua sebagai baca via AJAX
function markAllAsRead() {
    fetch(window.location.href, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'action=read_all'
    }).then(() => {
        document.querySelectorAll('.notif-item.unread').forEach(item => {
            item.classList.remove('unread');
            item.classList.add('read');
            const badge = item.querySelector('.notif-badge');
            if (badge) badge.remove();
        });
        updateUnreadCount();
    }).catch(err => console.warn('AJAX error:', err));
}

// Event klik per notifikasi
document.querySelectorAll('.notif-item').forEach(item => {
    item.addEventListener('click', function(e) {
        if (e.target.closest('a') || e.target.closest('button')) return;
        
        if (this.classList.contains('unread')) {
            const notifId = this.dataset.id;
            markAsRead(notifId, this);
        }
    });
});

// Event tombol tandai semua
const markAllBtn = document.getElementById('markAllBtn');
if (markAllBtn) {
    markAllBtn.addEventListener('click', markAllAsRead);
}

// Update dot sidebar setiap 10 detik (auto refresh)
setInterval(updateSidebarDotFromHere, 10000);

// Inisialisasi saat halaman load
document.addEventListener('DOMContentLoaded', function() {
    updateSidebarDotFromHere();
});
</script>