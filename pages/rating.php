<?php
require_once 'C:/laragon/www/flona/admin/config/database.php';

// DELETE rating
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $conn->query("DELETE FROM rating WHERE id = $id");
    header("Location: ?page=rating&msg=deleted");
    exit();
}

// Statistik rating
$stats  = $conn->query("SELECT COUNT(*) as total, AVG(nilai) as avg, MAX(nilai) as max, MIN(nilai) as min FROM rating")->fetch_assoc();

// Ambil semua rating
$ratings = $conn->query("SELECT r.*, u.nama, u.email FROM rating r LEFT JOIN users u ON r.user_id = u.id ORDER BY r.created_at DESC");

// Hitung distribusi rating
$distribusi = [];
for ($i = 5; $i >= 1; $i--) {
    $count = $conn->query("SELECT COUNT(*) as c FROM rating WHERE nilai = $i")->fetch_assoc()['c'];
    $pct = $stats['total'] > 0 ? round(($count / $stats['total']) * 100) : 0;
    $distribusi[$i] = ['count' => $count, 'pct' => $pct];
}
?>

<style>
.dist-bar {
    transition: width 0.6s cubic-bezier(0.4, 0, 0.2, 1);
}
</style>

<div style="margin-bottom:20px;">
    <h2 style="color:#471407;">Data Rating</h2>
</div>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'deleted'): ?>
    <div class="alert alert-success">Rating berhasil dihapus!</div>
<?php endif; ?>

<!-- STATISTIK RATING -->
<div class="stats-grid" style="margin-bottom:25px;">
    <div class="stat-card">
        <div class="number"><?= $stats['total'] ?></div>
        <div class="label">Total Rating</div>
    </div>
    <div class="stat-card">
        <div class="number"><?= $stats['avg'] ? number_format($stats['avg'], 1) : '0' ?> ⭐</div>
        <div class="label">Rata-rata</div>
    </div>
    <div class="stat-card">
        <div class="number"><?= $stats['max'] ?? '0' ?> ⭐</div>
        <div class="label">Tertinggi</div>
    </div>
    <div class="stat-card">
        <div class="number"><?= $stats['min'] ?? '0' ?> ⭐</div>
        <div class="label">Terendah</div>
    </div>
</div>

<!-- DISTRIBUSI BINTANG -->
<div class="table-container" style="margin-bottom:20px;">
    <div class="table-header">
        <h3>📊 Distribusi Rating</h3>
    </div>
    <div style="padding:20px;">
        <?php for ($i = 5; $i >= 1; $i--):
            $count = $distribusi[$i]['count'];
            $pct   = $distribusi[$i]['pct'];
        ?>
        <div style="display:flex; align-items:center; margin-bottom:10px;">
            <span style="width:60px; font-weight:600;"><?= $i ?> ⭐</span>
            <div style="flex:1; background:#eee; border-radius:4px; height:18px; margin:0 12px;">
                <div id="bar-<?= $i ?>" style="width:0%; background:#471407; height:100%; border-radius:4px;"></div>
            </div>
            <span style="width:50px; font-size:0.85em; color:#777;"><?= $count ?> (<?= $pct ?>%)</span>
        </div>
        <?php endfor; ?>
    </div>
</div>

<!-- TABEL DETAIL -->
<div class="table-container">
    <div class="table-header">
        <h3>📋 Detail Rating</h3>
    </div>
    <!-- SEARCH & FILTER -->
    <div style="padding:12px 20px; display:flex; gap:10px; flex-wrap:wrap; border-bottom:1px solid #eee;">
        <input type="text" id="searchRating" placeholder="🔍 Cari nama atau email..." oninput="filterRating()" style="padding:8px 12px; border:1px solid #ddd; border-radius:8px; font-size:13px; flex:1; min-width:180px;">
        <select id="filterNilai" onchange="filterRating()" style="padding:8px 12px; border:1px solid #ddd; border-radius:8px; font-size:13px;">
            <option value="">Semua Bintang</option>
            <option value="5">⭐⭐⭐⭐⭐ (5)</option>
            <option value="4">⭐⭐⭐⭐ (4)</option>
            <option value="3">⭐⭐⭐ (3)</option>
            <option value="2">⭐⭐ (2)</option>
            <option value="1">⭐ (1)</option>
        </select>
        <select id="pageSizeRating" onchange="filterRating()" style="padding:8px 12px; border:1px solid #ddd; border-radius:8px; font-size:13px;">
            <option value="10">10 / halaman</option>
            <option value="25">25 / halaman</option>
            <option value="50">50 / halaman</option>
        </select>
    </div>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th style="cursor:pointer;" onclick="sortRating(1)">Nama User <span id="sr1">↕</span></th>
                <th style="cursor:pointer;" onclick="sortRating(2)">Email <span id="sr2">↕</span></th>
                <th style="cursor:pointer;" onclick="sortRating(3)">Nilai <span id="sr3">↕</span></th>
                <th style="cursor:pointer;" onclick="sortRating(4)">Tanggal <span id="sr4">↕</span></th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody id="ratingTableBody">
            <?php $no = 1; $ratings->data_seek(0); while ($row = $ratings->fetch_assoc()): ?>
            <tr data-nama="<?= strtolower(htmlspecialchars($row['nama'] ?? '')) ?>"
                data-email="<?= strtolower(htmlspecialchars($row['email'] ?? '')) ?>"
                data-nilai="<?= $row['nilai'] ?>">
                <td class="row-num"><?= $no++ ?></td>
                <td><?= htmlspecialchars($row['nama'] ?? 'User Terhapus') ?></td>
                <td><?= htmlspecialchars($row['email'] ?? '-') ?></td>
                <td data-sort="<?= $row['nilai'] ?>">
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                        <span style="color:<?= $i <= $row['nilai'] ? '#f0ad4e' : '#ddd' ?>; font-size:1.2em;">★</span>
                    <?php endfor; ?>
                    (<?= $row['nilai'] ?>)
                </td>
                <td data-sort="<?= $row['created_at'] ?>"><?= date('d M Y H:i', strtotime($row['created_at'])) ?></td>
                <td>
                    <a href="?page=rating&action=delete&id=<?= $row['id'] ?>"
                       class="btn btn-delete"
                       onclick="return confirm('Yakin hapus rating ini?')">Hapus</a>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
    <div style="padding:12px 20px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; border-top:1px solid #eee;">
        <div id="ratingInfo" style="font-size:13px; color:#666;"></div>
        <div id="ratingPagination" style="display:flex; gap:6px;"></div>
    </div>
</div>

<script>
// Animasi progress bar distribusi rating
function animateRatingBars() {
    // Data persentase dari PHP
    const pctData = {
        5: <?= $distribusi[5]['pct'] ?>,
        4: <?= $distribusi[4]['pct'] ?>,
        3: <?= $distribusi[3]['pct'] ?>,
        2: <?= $distribusi[2]['pct'] ?>,
        1: <?= $distribusi[1]['pct'] ?>
    };
    
    // Animasi setiap bar dari 5 ke 1 (turun)
    for (let i = 5; i >= 1; i--) {
        const bar = document.getElementById(`bar-${i}`);
        if (bar) {
            // Tambahkan style transition langsung ke element
            bar.style.transition = 'width 0.6s cubic-bezier(0.4, 0, 0.2, 1)';
            // Jalankan animasi dengan delay berurutan
            setTimeout(() => {
                bar.style.width = pctData[i] + '%';
            }, 100 * (5 - i)); // delay berurutan: 0ms, 100ms, 200ms, dst
        }
    }
}

// Jalankan animasi saat halaman selesai dimuat
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', animateRatingBars);
} else {
    animateRatingBars();
}

// ========== SEARCH / FILTER / SORT / PAGINATION RATING ==========
let ratingPage = 1, ratingSortDir = {};

function filterRating() { ratingPage = 1; renderRating(); }

function getVisibleRating() {
    const q = document.getElementById('searchRating').value.toLowerCase();
    const nilai = document.getElementById('filterNilai').value;
    return Array.from(document.querySelectorAll('#ratingTableBody tr[data-nama]')).filter(row => {
        const matchQ = !q || row.dataset.nama.includes(q) || row.dataset.email.includes(q);
        const matchN = !nilai || row.dataset.nilai === nilai;
        return matchQ && matchN;
    });
}

function renderRating() {
    const size = parseInt(document.getElementById('pageSizeRating').value);
    const visible = getVisibleRating();
    const total = visible.length;
    const totalPages = Math.max(1, Math.ceil(total / size));
    if (ratingPage > totalPages) ratingPage = totalPages;
    const start = (ratingPage - 1) * size;

    Array.from(document.querySelectorAll('#ratingTableBody tr')).forEach(r => r.style.display = 'none');
    visible.forEach((row, i) => {
        row.style.display = (i >= start && i < start + size) ? '' : 'none';
    });
    visible.slice(start, start + size).forEach((row, i) => {
        row.querySelector('.row-num').textContent = start + i + 1;
    });

    document.getElementById('ratingInfo').textContent =
        `Menampilkan ${Math.min(start+1,total)}–${Math.min(start+size,total)} dari ${total} data`;

    const pg = document.getElementById('ratingPagination');
    pg.innerHTML = '';
    for (let p = 1; p <= totalPages; p++) {
        const btn = document.createElement('button');
        btn.textContent = p;
        btn.style.cssText = `padding:6px 10px; border-radius:6px; border:1px solid #ddd; cursor:pointer; font-size:13px; background:${p===ratingPage?'#471407':'white'}; color:${p===ratingPage?'white':'#333'};`;
        btn.onclick = () => { ratingPage = p; renderRating(); };
        pg.appendChild(btn);
    }
}

function sortRating(colIndex) {
    const dir = ratingSortDir[colIndex] === 'asc' ? 'desc' : 'asc';
    ratingSortDir = {}; ratingSortDir[colIndex] = dir;
    [1,2,3,4].forEach(i => { const s = document.getElementById('sr'+i); if(s) s.textContent='↕'; });
    const si = document.getElementById('sr'+colIndex);
    if (si) si.textContent = dir === 'asc' ? '↑' : '↓';

    const tbody = document.getElementById('ratingTableBody');
    const rows = Array.from(tbody.querySelectorAll('tr[data-nama]'));
    rows.sort((a, b) => {
        let va = a.cells[colIndex]?.dataset?.sort || a.cells[colIndex]?.textContent.trim().toLowerCase() || '';
        let vb = b.cells[colIndex]?.dataset?.sort || b.cells[colIndex]?.textContent.trim().toLowerCase() || '';
        if (!isNaN(va) && !isNaN(vb)) { va = parseFloat(va); vb = parseFloat(vb); return dir==='asc'?va-vb:vb-va; }
        return dir === 'asc' ? va.localeCompare(vb) : vb.localeCompare(va);
    });
    rows.forEach(r => tbody.appendChild(r));
    renderRating();
}

document.addEventListener('DOMContentLoaded', renderRating);
</script>