<?php
ob_start();
require_once 'C:/laragon/www/flona/admin/config/database.php';

// Proses DELETE
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $conn->query("DELETE FROM users WHERE id = $id");
    header("Location: ?page=user&msg=deleted");
    exit();
}

// Proses UPDATE via AJAX (untuk popup edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_update'])) {
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: application/json');
    $id = (int)$_POST['id'];
    $nama = $conn->real_escape_string($_POST['nama']);
    $email = $conn->real_escape_string($_POST['email']);
    $role = $conn->real_escape_string($_POST['role']);
    $password = $_POST['password'];
    
    // Cek email duplikat
    $check = $conn->query("SELECT id FROM users WHERE email = '$email' AND id != $id");
    if ($check->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Email sudah digunakan!']);
        exit();
    }
    
    if (!empty($password)) {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $query = "UPDATE users SET nama='$nama', email='$email', role='$role', password='$hashed' WHERE id=$id";
    } else {
        $query = "UPDATE users SET nama='$nama', email='$email', role='$role' WHERE id=$id";
    }
    
    if ($conn->query($query)) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal update!']);
    }
    exit();
}

// Proses CREATE via AJAX (untuk popup tambah)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_create'])) {
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: application/json');
    $nama = $conn->real_escape_string($_POST['nama']);
    $email = $conn->real_escape_string($_POST['email']);
    $role = $conn->real_escape_string($_POST['role']);
    $password = $_POST['password'];
    
    // Cek email duplikat
    $check = $conn->query("SELECT id FROM users WHERE email = '$email'");
    if ($check->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Email sudah terdaftar!']);
        exit();
    }
    
    if (empty($password)) {
        echo json_encode(['success' => false, 'message' => 'Password harus diisi!']);
        exit();
    }
    
    $hashed = password_hash($password, PASSWORD_DEFAULT);
    $query = "INSERT INTO users (nama, email, password, role, created_at) VALUES ('$nama', '$email', '$hashed', '$role', NOW())";
    
    if ($conn->query($query)) {
        $newId = $conn->insert_id;
        echo json_encode(['success' => true, 'id' => $newId, 'nama' => $nama, 'email' => $email, 'role' => $role, 'created_at' => date('d M Y')]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal menambah user!']);
    }
    exit();
}

// Ambil semua user
$users = $conn->query("SELECT * FROM users ORDER BY created_at DESC");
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
    flex-wrap: wrap;
    gap: 10px;
}
.table-header h3 {
    margin: 0;
    color: #471407;
}
.btn-add {
    background: #471407;
    color: white;
    border: none;
    padding: 8px 18px;
    border-radius: 8px;
    cursor: pointer;
    font-size: 14px;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 8px;
}
.btn-add:hover {
    background: #5a1a0a;
}
table {
    width: 100%;
    border-collapse: collapse;
}
th, td {
    padding: 12px 16px;
    text-align: left;
    border-bottom: 1px solid #eee;
}
th {
    background: #f8f9fa;
    font-weight: 600;
    color: #555;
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
.badge {
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
}
.badge-admin {
    background: #471407;
    color: white;
}
.badge-user {
    background: #6c757d;
    color: white;
}

/* MODAL STYLES */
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
.form-group select {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #ddd;
    border-radius: 10px;
    font-size: 14px;
    transition: 0.2s;
}
.form-group input:focus,
.form-group select:focus {
    outline: none;
    border-color: #471407;
}
.password-note {
    font-size: 11px;
    color: #888;
    margin-top: 5px;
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
.loading {
    display: inline-block;
    width: 16px;
    height: 16px;
    border: 2px solid white;
    border-radius: 50%;
    border-top-color: transparent;
    animation: spin 0.6s linear infinite;
    margin-left: 8px;
    vertical-align: middle;
}
@keyframes spin {
    to { transform: rotate(360deg); }
}
.role-option {
    display: flex;
    gap: 20px;
    margin-top: 8px;
}
.role-option label {
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: normal;
    cursor: pointer;
}
.role-option input[type="radio"] {
    width: auto;
    accent-color: #471407;
}
</style>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
    <h2 style="color:#471407;">Manajemen User</h2>
</div>


<div class="table-container">
    <div class="table-header">
        <h3>Daftar User</h3>
        <button class="btn-add" onclick="openAddModal()">
            + Tambah Akun Baru
        </button>
    </div>
    <!-- SEARCH & FILTER -->
    <div style="padding:12px 20px; display:flex; gap:10px; flex-wrap:wrap; border-bottom:1px solid #eee;">
        <input type="text" id="searchInput" placeholder="🔍 Cari nama atau email..." oninput="filterTable()" style="padding:8px 12px; border:1px solid #ddd; border-radius:8px; font-size:13px; flex:1; min-width:180px;">
        <select id="filterRole" onchange="filterTable()" style="padding:8px 12px; border:1px solid #ddd; border-radius:8px; font-size:13px;">
            <option value="">Semua Role</option>
            <option value="admin">Admin</option>
            <option value="user">User</option>
        </select>
        <select id="pageSize" onchange="filterTable()" style="padding:8px 12px; border:1px solid #ddd; border-radius:8px; font-size:13px;">
            <option value="10">10 / halaman</option>
            <option value="25">25 / halaman</option>
            <option value="50">50 / halaman</option>
        </select>
    </div>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th style="cursor:pointer;" onclick="sortTable(1)">Nama <span id="sort1">↕</span></th>
                <th style="cursor:pointer;" onclick="sortTable(2)">Email <span id="sort2">↕</span></th>
                <th>Level</th>
                <th style="cursor:pointer;" onclick="sortTable(4)">Bergabung <span id="sort4">↕</span></th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody id="userTableBody">
            <?php $no = 1; while ($row = $users->fetch_assoc()): ?>
            <tr id="row-<?= $row['id'] ?>" data-nama="<?= strtolower(htmlspecialchars($row['nama'])) ?>" data-email="<?= strtolower(htmlspecialchars($row['email'])) ?>" data-role="<?= $row['role'] ?>">
                <td class="row-num"><?= $no++ ?></td>
                <td><?= htmlspecialchars($row['nama']) ?></td>
                <td><?= htmlspecialchars($row['email']) ?></td>
                <td>
                    <span class="badge <?= $row['role'] === 'admin' ? 'badge-admin' : 'badge-user' ?>">
                        <?= $row['role'] === 'admin' ? 'Admin' : 'User' ?>
                    </span>
                </td>
                <td data-sort="<?= $row['created_at'] ?>"><?= date('d M Y', strtotime($row['created_at'])) ?></td>
                <td>
                    <button class="btn btn-edit" onclick="openEditModal(<?= $row['id'] ?>, '<?= addslashes(htmlspecialchars($row['nama'])) ?>', '<?= htmlspecialchars($row['email']) ?>', '<?= $row['role'] ?>')">Edit</button>
                    <a href="?page=user&action=delete&id=<?= $row['id'] ?>" class="btn btn-delete" onclick="return confirm('Yakin hapus user ini?')">Hapus</a>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
    <!-- PAGINATION & INFO -->
    <div style="padding:12px 20px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; border-top:1px solid #eee;">
        <div id="tableInfo" style="font-size:13px; color:#666;"></div>
        <div id="pagination" style="display:flex; gap:6px;"></div>
    </div>
</div>

<!-- MODAL POPUP TAMBAH USER -->
<div id="addModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Tambah Akun Baru</h3>
            <span class="modal-close" onclick="closeAddModal()">&times;</span>
        </div>
        <form id="addForm">
            <div class="modal-body">
                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <input type="text" id="add_nama" name="nama" required placeholder="Masukkan nama lengkap">
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" id="add_email" name="email" required placeholder="contoh@email.com">
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" id="add_password" name="password" required placeholder="Minimal 6 karakter">
                    <div class="password-note">Password wajib diisi minimal 6 karakter</div>
                </div>
                <div class="form-group">
                    <label>Pilih Level / Hak Akses</label>
                    <div class="role-option">
                        <label>
                            <input type="radio" name="role" value="user" checked> User
                        </label>
                        <label>
                            <input type="radio" name="role" value="admin"> Admin
                        </label>
                    </div>
                    <div class="password-note" style="margin-top: 8px;">
                        ⚠️ Admin dapat mengelola semua data, User hanya bisa melihat
                    </div>
                </div>
                <div id="addModalError" style="color:#dc3545; font-size:13px; margin-top:10px; display:none;"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel" onclick="closeAddModal()">Batal</button>
                <button type="submit" class="btn-save" id="addSaveBtn">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL POPUP EDIT USER -->
<div id="editModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Edit User</h3>
            <span class="modal-close" onclick="closeEditModal()">&times;</span>
        </div>
        <form id="editForm">
            <div class="modal-body">
                <input type="hidden" id="edit_id" name="id">
                <div class="form-group">
                    <label>Nama</label>
                    <input type="text" id="edit_nama" name="nama" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" id="edit_email" name="email" required>
                </div>
                <div class="form-group">
                    <label>Level / Hak Akses</label>
                    <div class="role-option">
                        <label>
                            <input type="radio" name="role" value="user" id="edit_role_user"> User
                        </label>
                        <label>
                            <input type="radio" name="role" value="admin" id="edit_role_admin"> Admin
                        </label>
                    </div>
                </div>
                <div class="form-group">
                    <label>Password Baru</label>
                    <input type="password" id="edit_password" name="password" placeholder="Kosongkan jika tidak diubah">
                    <div class="password-note">Biarkan kosong jika password tetap sama</div>
                </div>
                <div id="editModalError" style="color:#dc3545; font-size:13px; margin-top:10px; display:none;"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel" onclick="closeEditModal()">Batal</button>
                <button type="submit" class="btn-save" id="editSaveBtn">Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
// ========== MODAL TAMBAH ==========
function openAddModal() {
    document.getElementById('addForm').reset();
    document.querySelector('input[name="role"][value="user"]').checked = true;
    document.getElementById('addModalError').style.display = 'none';
    document.getElementById('addModal').style.display = 'block';
}

function closeAddModal() {
    document.getElementById('addModal').style.display = 'none';
}

// Submit form tambah via AJAX
document.getElementById('addForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const saveBtn = document.getElementById('addSaveBtn');
    const originalText = saveBtn.innerHTML;
    saveBtn.innerHTML = 'Menyimpan... <span class="loading"></span>';
    saveBtn.disabled = true;
    
    const formData = new FormData(this);
    formData.append('ajax_create', '1');
    
    try {
        const response = await fetch(window.location.href, {
            method: 'POST',
            body: formData
        });
        const result = await response.json();
        
        if (result.success) {
            // Tambah baris baru ke tabel
            const tbody = document.getElementById('userTableBody');
            const rowCount = tbody.children.length;
            const newRow = document.createElement('tr');
            newRow.id = `row-${result.id}`;
            newRow.innerHTML = `
                <td>${rowCount + 1}</td>
                <td>${escapeHtml(result.nama)}</td>
                <td>${escapeHtml(result.email)}</td>
                <td><span class="badge ${result.role === 'admin' ? 'badge-admin' : 'badge-user'}">${result.role === 'admin' ? '👑 Admin' : '👤 User'}</span></td>
                <td>${result.created_at}</td>
                <td>
                    <button class="btn btn-edit" onclick="openEditModal(${result.id}, '${escapeHtml(result.nama)}', '${escapeHtml(result.email)}', '${result.role}')">✏️ Edit</button>
                    <a href="?page=user&action=delete&id=${result.id}" class="btn btn-delete" onclick="return confirm('Yakin hapus user ini?')">🗑️ Hapus</a>
                </td>
            `;
            tbody.appendChild(newRow);
            
            // Update nomor urut
            updateRowNumbers();
            
            closeAddModal();
            showToast('User baru berhasil ditambahkan!');
        } else {
            document.getElementById('addModalError').innerText = result.message || 'Gagal menambah user!';
            document.getElementById('addModalError').style.display = 'block';
        }
    } catch (error) {
        document.getElementById('addModalError').innerText = 'Terjadi kesalahan!';
        document.getElementById('addModalError').style.display = 'block';
    } finally {
        saveBtn.innerHTML = originalText;
        saveBtn.disabled = false;
    }
});

// ========== MODAL EDIT ==========
function openEditModal(id, nama, email, role) {
    document.getElementById('edit_id').value = id;
    document.getElementById('edit_nama').value = nama;
    document.getElementById('edit_email').value = email;
    document.getElementById('edit_password').value = '';
    document.getElementById('editModalError').style.display = 'none';
    
    // Set radio button role
    if (role === 'admin') {
        document.getElementById('edit_role_admin').checked = true;
    } else {
        document.getElementById('edit_role_user').checked = true;
    }
    
    document.getElementById('editModal').style.display = 'block';
}

function closeEditModal() {
    document.getElementById('editModal').style.display = 'none';
}

// Submit form edit via AJAX
document.getElementById('editForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const saveBtn = document.getElementById('editSaveBtn');
    const originalText = saveBtn.innerHTML;
    saveBtn.innerHTML = 'Menyimpan... <span class="loading"></span>';
    saveBtn.disabled = true;
    
    const formData = new FormData(this);
    formData.append('ajax_update', '1');
    
    try {
        const response = await fetch(window.location.href, {
            method: 'POST',
            body: formData
        });
        const result = await response.json();
        
        if (result.success) {
            const id = document.getElementById('edit_id').value;
            const namaBaru = document.getElementById('edit_nama').value;
            const emailBaru = document.getElementById('edit_email').value;
            const roleBaru = document.querySelector('input[name="role"]:checked').value;
            
            const row = document.querySelector(`#row-${id}`);
            if (row) {
                row.cells[1].innerHTML = escapeHtml(namaBaru);
                row.cells[2].innerHTML = escapeHtml(emailBaru);
                row.cells[3].innerHTML = `<span class="badge ${roleBaru === 'admin' ? 'badge-admin' : 'badge-user'}">${roleBaru === 'admin' ? '👑 Admin' : '👤 User'}</span>`;
                
                // Update tombol edit dengan data baru
                const editBtn = row.querySelector('.btn-edit');
                if (editBtn) {
                    editBtn.setAttribute('onclick', `openEditModal(${id}, '${escapeHtml(namaBaru)}', '${escapeHtml(emailBaru)}', '${roleBaru}')`);
                }
            }
            
            closeEditModal();
            showToast('User berhasil diupdate!');
        } else {
            document.getElementById('editModalError').innerText = result.message || 'Gagal mengupdate user!';
            document.getElementById('editModalError').style.display = 'block';
        }
    } catch (error) {
        document.getElementById('editModalError').innerText = 'Terjadi kesalahan!';
        document.getElementById('editModalError').style.display = 'block';
    } finally {
        saveBtn.innerHTML = originalText;
        saveBtn.disabled = false;
    }
});

// Fungsi update nomor urut tabel
function updateRowNumbers() {
    const rows = document.querySelectorAll('#userTableBody tr');
    rows.forEach((row, index) => {
        row.cells[0].innerHTML = index + 1;
    });
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function showToast(message, type) {
    showNotif(message, type || 'success');
}

// Tutup modal klik di luar
window.onclick = function(event) {
    const addModal = document.getElementById('addModal');
    const editModal = document.getElementById('editModal');
    if (event.target === addModal) closeAddModal();
    if (event.target === editModal) closeEditModal();
}

// ========== SEARCH / FILTER / SORT / PAGINATION ==========
let sortDir = {};
let currentPage = 1;

function getVisibleRows() {
    const q = document.getElementById('searchInput').value.toLowerCase();
    const role = document.getElementById('filterRole').value;
    const rows = Array.from(document.querySelectorAll('#userTableBody tr'));
    return rows.filter(row => {
        const nama = row.dataset.nama || '';
        const email = row.dataset.email || '';
        const r = row.dataset.role || '';
        const matchQ = !q || nama.includes(q) || email.includes(q);
        const matchRole = !role || r === role;
        return matchQ && matchRole;
    });
}

function filterTable() {
    currentPage = 1;
    renderTable();
}

function renderTable() {
    const size = parseInt(document.getElementById('pageSize').value);
    const visible = getVisibleRows();
    const total = visible.length;
    const totalPages = Math.max(1, Math.ceil(total / size));
    if (currentPage > totalPages) currentPage = totalPages;
    const start = (currentPage - 1) * size;
    const end = start + size;

    // Hide all, show only current page
    Array.from(document.querySelectorAll('#userTableBody tr')).forEach(r => r.style.display = 'none');
    visible.forEach((row, i) => {
        row.style.display = (i >= start && i < end) ? '' : 'none';
    });

    // Renumber visible rows on current page
    visible.slice(start, end).forEach((row, i) => {
        row.querySelector('.row-num').textContent = start + i + 1;
    });

    // Info
    document.getElementById('tableInfo').textContent =
        `Menampilkan ${Math.min(start+1, total)}–${Math.min(end, total)} dari ${total} data`;

    // Pagination buttons
    const pg = document.getElementById('pagination');
    pg.innerHTML = '';
    const btnStyle = (active) => `padding:6px 10px; border-radius:6px; border:1px solid #ddd; cursor:pointer; font-size:13px; background:${active ? '#471407' : 'white'}; color:${active ? 'white' : '#333'};`;
    for (let p = 1; p <= totalPages; p++) {
        const btn = document.createElement('button');
        btn.textContent = p;
        btn.style.cssText = btnStyle(p === currentPage);
        btn.onclick = () => { currentPage = p; renderTable(); };
        pg.appendChild(btn);
    }
}

function sortTable(colIndex) {
    const dir = sortDir[colIndex] === 'asc' ? 'desc' : 'asc';
    sortDir = {};
    sortDir[colIndex] = dir;
    ['1','2','4'].forEach(i => { const s = document.getElementById('sort'+i); if(s) s.textContent = '↕'; });
    const si = document.getElementById('sort'+colIndex);
    if (si) si.textContent = dir === 'asc' ? '↑' : '↓';

    const tbody = document.getElementById('userTableBody');
    const rows = Array.from(tbody.querySelectorAll('tr'));
    rows.sort((a, b) => {
        let va = a.cells[colIndex]?.dataset?.sort || a.cells[colIndex]?.textContent.trim().toLowerCase() || '';
        let vb = b.cells[colIndex]?.dataset?.sort || b.cells[colIndex]?.textContent.trim().toLowerCase() || '';
        if (va < vb) return dir === 'asc' ? -1 : 1;
        if (va > vb) return dir === 'asc' ? 1 : -1;
        return 0;
    });
    rows.forEach(r => tbody.appendChild(r));
    renderTable();
}

document.addEventListener('DOMContentLoaded', renderTable);
</script>

<style>
#global-notif {
    position: fixed;
    top: 24px;
    right: 24px;
    z-index: 99999;
    min-width: 280px;
    max-width: 420px;
    padding: 14px 20px 14px 16px;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 500;
    box-shadow: 0 4px 18px rgba(0,0,0,0.15);
    display: flex;
    align-items: center;
    gap: 10px;
    animation: notifSlideIn 0.3s ease;
    transition: opacity 0.5s ease;
}
#global-notif.success { background: #d4edda; color: #155724; border-left: 5px solid #28a745; }
#global-notif.danger  { background: #f8d7da; color: #721c24; border-left: 5px solid #dc3545; }
#global-notif .notif-close { margin-left:auto; cursor:pointer; font-size:18px; line-height:1; opacity:0.6; }
#global-notif .notif-close:hover { opacity:1; }
@keyframes notifSlideIn { from { opacity:0; transform:translateX(40px); } to { opacity:1; transform:translateX(0); } }
</style>
<script>
function showNotif(msg, type) {
    type = type || 'success';
    var old = document.getElementById('global-notif');
    if (old) old.remove();
    var el = document.createElement('div');
    el.id = 'global-notif';
    el.className = type;
    el.innerHTML = msg + '<span class="notif-close" onclick="this.parentElement.remove()">×</span>';
    document.body.appendChild(el);
    var timer = setTimeout(function() {
        el.style.opacity = '0';
        setTimeout(function() { if (el.parentElement) el.remove(); }, 500);
    }, 5000);
    el.querySelector('.notif-close').addEventListener('click', function() { clearTimeout(timer); });
}

(function() {
    var params = new URLSearchParams(window.location.search);
    var msg    = params.get('msg');
    var detail = params.get('detail') || '';
    if (!msg) return;
    var msgs = {
        'deleted': 'User berhasil dihapus!',
        'error':   '❌ Error: ' + detail,
    };
    var text = msgs[msg] || msg;
    var type = msg === 'error' ? 'danger' : 'success';
    showNotif(text, type);
    params.delete('msg');
    params.delete('detail');
    var newUrl = window.location.pathname + (params.toString() ? '?' + params.toString() : '');
    history.replaceState(null, '', newUrl);
})();
</script>