<?php
require_once 'C:/laragon/www/flona/admin/config/database.php';

// UPDATE saran (edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_saran'])) {
    $id = (int)$_POST['id'];
    $pesan = $conn->real_escape_string($_POST['pesan']);
    $email = $conn->real_escape_string($_POST['email']);
    
    $conn->query("UPDATE saran SET pesan = '$pesan', email = '$email' WHERE id = $id");
    header("Location: ?page=saran&msg=updated");
    exit();
}

// DELETE saran
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id  = (int)$_GET['id'];
    $row = $conn->query("SELECT gambar FROM saran WHERE id = $id")->fetch_assoc();
    if ($row['gambar'] && file_exists('C:/laragon/www/flona/uploads/saran/' . $row['gambar'])) {
        unlink('C:/laragon/www/flona/uploads/saran/' . $row['gambar']);
    }
    $conn->query("DELETE FROM saran WHERE id = $id");
    header("Location: ?page=saran&msg=deleted");
    exit();
}

// Ambil semua saran
$sarans = $conn->query("SELECT s.*, u.nama FROM saran s LEFT JOIN users u ON s.user_id = u.id ORDER BY s.created_at DESC");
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
table {
    width: 100%;
    border-collapse: collapse;
}
th {
    text-align: left;
    padding: 12px 16px;
    background: #f8f9fa;
    font-weight: 600;
    color: #555;
    border-bottom: 1px solid #eee;
}
td {
    padding: 12px 16px;
    border-bottom: 1px solid #eee;
    color: #333;
}
tr:last-child td {
    border-bottom: none;
}
tbody tr:hover {
    background: #faf9f8;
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

.img-thumb {
    width: 40px;
    height: 35px;
    object-fit: cover;
    border-radius: 6px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}
.btn {
    padding: 6px 12px;
    border-radius: 6px;
    text-decoration: none;
    font-size: 13px;
    display: inline-block;
    margin-right: 5px;
    border: none;
    cursor: pointer;
    white-space: nowrap;
}
td:last-child {
    white-space: nowrap;
}
.btn-detail {
    background: #17a2b8;
    color: white;
}
.btn-detail:hover {
    background: #138496;
}
.btn-edit {
    background: #007bff;
    color: white;
}
.btn-edit:hover {
    background: #0069d9;
}
.btn-delete {
    background: #dc3545;
    color: white;
}
.btn-delete:hover {
    background: #c82333;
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

.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.5);
    backdrop-filter: blur(3px);
}
.modal-content {
    background-color: white;
    margin: 5% auto;
    width: 90%;
    max-width: 500px;
    border-radius: 16px;
    box-shadow: 0 20px 40px rgba(0,0,0,0.2);
    animation: fadeInUp 0.3s ease;
}
@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}
.modal-header {
    padding: 18px 24px;
    border-bottom: 1px solid #eee;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.modal-header h3 {
    margin: 0;
    color: #471407;
    font-size: 1.2rem;
}
.modal-close {
    font-size: 28px;
    cursor: pointer;
    color: #999;
    transition: 0.2s;
    line-height: 1;
}
.modal-close:hover {
    color: #dc3545;
}
.modal-body {
    padding: 24px;
}
.modal-footer {
    padding: 16px 24px;
    border-top: 1px solid #eee;
    display: flex;
    justify-content: flex-end;
    gap: 12px;
}
.form-group {
    margin-bottom: 18px;
}
.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: #333;
    font-size: 0.85rem;
}
.form-group input,
.form-group textarea {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #ddd;
    border-radius: 10px;
    font-size: 14px;
    font-family: inherit;
}
.form-group input:focus,
.form-group textarea:focus {
    outline: none;
    border-color: #471407;
}
.btn-save {
    background: #471407;
    color: white;
    padding: 10px 20px;
    border: none;
    border-radius: 10px;
    cursor: pointer;
    font-weight: 600;
}
.btn-save:hover {
    background: #5a1a0a;
}
.btn-cancel {
    background: #f0f0f0;
    color: #333;
    padding: 10px 20px;
    border: none;
    border-radius: 10px;
    cursor: pointer;
}
.btn-cancel:hover {
    background: #e0e0e0;
}
.detail-row {
    margin-bottom: 12px;
}
.detail-label {
    font-weight: 600;
    color: #471407;
    width: 70px;
    display: inline-block;
}
.detail-value {
    color: #333;
}
.img-preview-detail {
    max-width: 100%;
    max-height: 150px;
    border-radius: 8px;
    margin-top: 8px;
}
</style>

<div style="margin-bottom:20px;">
    <h2 style="color:#471407;">Data Saran</h2>
</div>

<?php if (isset($_GET['msg'])): ?>
    <?php if ($_GET['msg'] === 'deleted'): ?>
        <div class="alert alert-success">Saran berhasil dihapus!</div>
    <?php elseif ($_GET['msg'] === 'updated'): ?>
        <div class="alert alert-success">Saran berhasil diperbarui!</div>
    <?php endif; ?>
<?php endif; ?>

<!-- STATISTIK SARAN -->
<div class="stats-grid" style="margin-bottom:25px;">
    <div class="stat-card">
        <div class="number"><?= $sarans->num_rows ?></div>
        <div class="label">Total Saran</div>
    </div>
    <div class="stat-card">
        <div class="number">
            <?php
            $countGambar = $conn->query("SELECT COUNT(*) as c FROM saran WHERE gambar IS NOT NULL AND gambar != ''")->fetch_assoc()['c'];
            echo $countGambar;
            ?>
        </div>
        <div class="label">Dengan Gambar</div>
    </div>
</div>

<!-- TABEL DETAIL -->
<div class="table-container">
    <div class="table-header">
        <h3>Detail Saran</h3>
    </div>
    <!-- SEARCH & PAGE SIZE -->
    <div style="padding:12px 20px; display:flex; gap:10px; flex-wrap:wrap; border-bottom:1px solid #eee;">
        <input type="text" id="searchSaran" placeholder="🔍 Cari nama, email, atau pesan..." oninput="filterSaran()" style="padding:8px 12px; border:1px solid #ddd; border-radius:8px; font-size:13px; flex:1; min-width:180px;">
        <select id="pageSizeSaran" onchange="filterSaran()" style="padding:8px 12px; border:1px solid #ddd; border-radius:8px; font-size:13px;">
            <option value="10">10 / halaman</option>
            <option value="25">25 / halaman</option>
            <option value="50">50 / halaman</option>
        </select>
    </div>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th style="cursor:pointer;" onclick="sortSaran(1)">Nama User <span id="ss1">↕</span></th>
                <th style="cursor:pointer;" onclick="sortSaran(2)">Email <span id="ss2">↕</span></th>
                <th>Pesan</th>
                <th>Gambar</th>
                <th style="cursor:pointer;" onclick="sortSaran(5)">Tanggal <span id="ss5">↕</span></th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody id="saranTableBody">
            <?php $no = 1; $sarans->data_seek(0); while ($row = $sarans->fetch_assoc()): ?>
            <tr id="row-<?= $row['id'] ?>"
                data-nama="<?= strtolower(htmlspecialchars($row['nama'] ?? '')) ?>"
                data-email="<?= strtolower(htmlspecialchars($row['email'])) ?>"
                data-pesan="<?= strtolower(htmlspecialchars(substr($row['pesan'],0,200))) ?>">
                <td class="row-num"><?= $no++ ?></td>
                <td><?= htmlspecialchars($row['nama'] ?? 'User Terhapus') ?></td>
                <td><?= htmlspecialchars($row['email']) ?></td>
                <td style="max-width: 250px;">
                    <?= htmlspecialchars(substr($row['pesan'], 0, 80)) ?>
                    <?= strlen($row['pesan']) > 80 ? '...' : '' ?>
                </td>
                <td>
                    <?php if ($row['gambar']): ?>
                        <a href="/flona/uploads/saran/<?= $row['gambar'] ?>" target="_blank">
                            <img src="/flona/uploads/saran/<?= $row['gambar'] ?>" class="img-thumb">
                        </a>
                    <?php else: ?>
                        <span style="color:#ccc;">-</span>
                    <?php endif; ?>
                </td>
                <td data-sort="<?= $row['created_at'] ?>"><?= date('d M Y H:i', strtotime($row['created_at'])) ?></td>
                <td>
                    <button class="btn btn-detail" onclick="detailSaran(<?= $row['id'] ?>)">Detail</button>
                    <button class="btn btn-edit" onclick="editSaran(<?= $row['id'] ?>, '<?= addslashes(htmlspecialchars($row['pesan'])) ?>', '<?= htmlspecialchars($row['email']) ?>')">Edit</button>
                    <a href="?page=saran&action=delete&id=<?= $row['id'] ?>" class="btn btn-delete" onclick="return confirm('Yakin hapus saran ini?')">Hapus</a>
                </td>
            </tr>
            <?php endwhile; ?>
            <?php if ($sarans->num_rows === 0): ?>
            <tr>
                <td colspan="7" style="text-align:center; padding:40px; color:#aaa;">
                    Belum ada saran
                </td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
    <div style="padding:12px 20px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; border-top:1px solid #eee;">
        <div id="saranInfo" style="font-size:13px; color:#666;"></div>
        <div id="saranPagination" style="display:flex; gap:6px;"></div>
    </div>
</div>

<!-- MODAL DETAIL -->
<div id="detailModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Detail Saran</h3>
            <span class="modal-close" onclick="closeDetailModal()">&times;</span>
        </div>
        <div class="modal-body" id="detailBody"></div>
        <div class="modal-footer">
            <button class="btn-cancel" onclick="closeDetailModal()">Tutup</button>
        </div>
    </div>
</div>

<!-- MODAL EDIT -->
<div id="editModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Edit Saran</h3>
            <span class="modal-close" onclick="closeEditModal()">&times;</span>
        </div>
        <form method="POST">
            <input type="hidden" name="id" id="edit_id">
            <div class="modal-body">
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" id="edit_email" required>
                </div>
                <div class="form-group">
                    <label>Pesan</label>
                    <textarea name="pesan" id="edit_pesan" rows="4" required></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel" onclick="closeEditModal()">Batal</button>
                <button type="submit" name="update_saran" class="btn-save">Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
// Data saran untuk detail
const saranData = <?php
    $data = [];
    $sarans->data_seek(0);
    while ($row = $sarans->fetch_assoc()) {
        $data[$row['id']] = [
            'nama' => $row['nama'] ?? 'User Terhapus',
            'email' => $row['email'],
            'pesan' => $row['pesan'],
            'gambar' => $row['gambar'],
            'created_at' => date('d M Y H:i', strtotime($row['created_at']))
        ];
    }
    echo json_encode($data);
?>;

function detailSaran(id) {
    const data = saranData[id];
    if (!data) return;
    
    const gambarHtml = data.gambar 
        ? `<div class="detail-row">
            <span class="detail-label">Gambar</span>
            <a href="/flona/uploads/saran/${data.gambar}" target="_blank">
                <img src="/flona/uploads/saran/${data.gambar}" class="img-preview-detail">
            </a>
        </div>`
        : '';
    
    const html = `
        <div class="detail-row">
            <span class="detail-label">Nama</span>
            <span class="detail-value">${escapeHtml(data.nama)}</span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Email</span>
            <span class="detail-value">${escapeHtml(data.email)}</span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Tanggal</span>
            <span class="detail-value">${data.created_at}</span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Pesan</span>
            <div style="margin-top: 6px; background:#f8f6f4; padding: 10px; border-radius: 8px;">
                ${escapeHtml(data.pesan).replace(/\n/g, '<br>')}
            </div>
        </div>
        ${gambarHtml}
    `;
    
    document.getElementById('detailBody').innerHTML = html;
    document.getElementById('detailModal').style.display = 'block';
}

function closeDetailModal() {
    document.getElementById('detailModal').style.display = 'none';
}

function editSaran(id, pesan, email) {
    document.getElementById('edit_id').value = id;
    document.getElementById('edit_pesan').value = pesan;
    document.getElementById('edit_email').value = email;
    document.getElementById('editModal').style.display = 'block';
}

function closeEditModal() {
    document.getElementById('editModal').style.display = 'none';
}

function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}

// Tutup modal klik di luar
window.onclick = function(e) {
    const detailModal = document.getElementById('detailModal');
    const editModal = document.getElementById('editModal');
    if (e.target === detailModal) closeDetailModal();
    if (e.target === editModal) closeEditModal();
}

// ========== SEARCH / SORT / PAGINATION SARAN ==========
let saranPage = 1, saranSortDir = {};

function filterSaran() { saranPage = 1; renderSaran(); }

function getVisibleSaran() {
    const q = document.getElementById('searchSaran').value.toLowerCase();
    return Array.from(document.querySelectorAll('#saranTableBody tr[data-nama]')).filter(row => {
        return !q || row.dataset.nama.includes(q) || row.dataset.email.includes(q) || row.dataset.pesan.includes(q);
    });
}

function renderSaran() {
    const size = parseInt(document.getElementById('pageSizeSaran').value);
    const visible = getVisibleSaran();
    const total = visible.length;
    const totalPages = Math.max(1, Math.ceil(total / size));
    if (saranPage > totalPages) saranPage = totalPages;
    const start = (saranPage - 1) * size;

    Array.from(document.querySelectorAll('#saranTableBody tr')).forEach(r => r.style.display = 'none');
    visible.forEach((row, i) => {
        row.style.display = (i >= start && i < start + size) ? '' : 'none';
    });
    visible.slice(start, start + size).forEach((row, i) => {
        row.querySelector('.row-num').textContent = start + i + 1;
    });

    document.getElementById('saranInfo').textContent =
        `Menampilkan ${Math.min(start+1,total)}–${Math.min(start+size,total)} dari ${total} data`;

    const pg = document.getElementById('saranPagination');
    pg.innerHTML = '';
    for (let p = 1; p <= totalPages; p++) {
        const btn = document.createElement('button');
        btn.textContent = p;
        btn.style.cssText = `padding:6px 10px; border-radius:6px; border:1px solid #ddd; cursor:pointer; font-size:13px; background:${p===saranPage?'#471407':'white'}; color:${p===saranPage?'white':'#333'};`;
        btn.onclick = () => { saranPage = p; renderSaran(); };
        pg.appendChild(btn);
    }
}

function sortSaran(colIndex) {
    const dir = saranSortDir[colIndex] === 'asc' ? 'desc' : 'asc';
    saranSortDir = {}; saranSortDir[colIndex] = dir;
    [1,2,5].forEach(i => { const s = document.getElementById('ss'+i); if(s) s.textContent='↕'; });
    const si = document.getElementById('ss'+colIndex);
    if (si) si.textContent = dir === 'asc' ? '↑' : '↓';

    const tbody = document.getElementById('saranTableBody');
    const rows = Array.from(tbody.querySelectorAll('tr[data-nama]'));
    rows.sort((a, b) => {
        let va = a.cells[colIndex]?.dataset?.sort || a.cells[colIndex]?.textContent.trim().toLowerCase() || '';
        let vb = b.cells[colIndex]?.dataset?.sort || b.cells[colIndex]?.textContent.trim().toLowerCase() || '';
        return dir === 'asc' ? va.localeCompare(vb) : vb.localeCompare(va);
    });
    rows.forEach(r => tbody.appendChild(r));
    renderSaran();
}

document.addEventListener('DOMContentLoaded', renderSaran);
</script>