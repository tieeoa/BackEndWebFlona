<?php
if (session_status() === PHP_SESSION_NONE) {
    session_name('user_session');
    session_start();
}

require_once 'api/config/database.php';
$active_page = 'profil';
//klo user lgsg ke landing
if (!isset($_SESSION['user_id'])) {
    header('Location: landingpage.php');
    exit;
}

// Refresh session data dari database
$user_id = $_SESSION['user_id'];
$query = $conn->prepare("SELECT nama, email FROM users WHERE id = ?");
$query->bind_param("i", $user_id);
$query->execute();
$result = $query->get_result();
if ($user = $result->fetch_assoc()) {
    $_SESSION['user_nama'] = $user['nama'];
    $_SESSION['user_email'] = $user['email'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Pengguna - Flona</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #2d2d2d;
            --primary-light: #4a4a4a;
        }

        .toast-custom {
            visibility: hidden;
            min-width: 260px;
            background-color: #333;
            color: #fff;
            text-align: center;
            border-radius: 8px;
            padding: 14px 20px;
            position: fixed;
            z-index: 10001;
            bottom: 30px;
            left: 50%;
            transform: translateX(-50%);
            font-size: 14px;
            opacity: 0;
            transition: opacity 0.4s;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        }
        .toast-custom.show { visibility: visible; opacity: 1; }

        .profil-wrap {
            max-width: 860px;
            margin: 0 auto;
            padding: 30px 16px 60px;
        }

        .profile-header-card {
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            border-radius: 16px 16px 0 0;
            padding: 35px 30px;
            text-align: center;
            color: white;
        }
        .profile-avatar {
            width: 90px; height: 90px;
            background: white;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 15px;
            font-size: 2.5em;
            color: var(--primary);
            border: 4px solid rgba(255,255,255,0.5);
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }
        .profile-header-card h2 { font-family: 'Poppins', sans-serif; font-size: 1.4em; margin-bottom: 4px; margin-top: 0; }
        .profile-header-card p  { opacity: 0.85; font-size: 0.9em; margin: 0; }

        .section-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.07);
            padding: 24px;
            margin-bottom: 20px;
        }
        .section-card-top {
            border-radius: 0 0 12px 12px;
            margin-top: 0;
            border-top: 1px solid #f0f0f0;
        }
        .section-title {
            color: var(--primary);
            font-size: 1em;
            font-weight: 700;
            border-bottom: 2px solid #f0f0f0;
            padding-bottom: 10px;
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 20px; }
        .info-label { color: #888; font-size: 0.82em; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 3px; }
        .info-value { color: #333; font-weight: 600; font-size: 0.97em; }
        .badge-aktif { background: #d4edda; color: #155724; font-weight: 600; font-size: 0.82em; padding: 3px 10px; border-radius: 20px; display: inline-block; }

        .btn-edit {
            background-color: var(--primary);
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 7px;
            cursor: pointer;
            font-size: 0.88em;
            font-family: Arial, sans-serif;
            transition: background 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-edit:hover { background-color: var(--primary-light); }
        .btn-batal {
            background: #6c757d; color: white; border: none;
            padding: 7px 16px; border-radius: 6px; cursor: pointer;
            font-size: 0.88em; font-family: Arial, sans-serif;
        }
        .btn-simpan {
            background: var(--primary); color: white; border: none;
            padding: 7px 16px; border-radius: 6px; cursor: pointer;
            font-size: 0.88em; font-family: Arial, sans-serif;
        }
        .btn-success { background: #28a745; color: white; border: none; padding: 6px 14px; border-radius: 5px; cursor: pointer; font-size: 0.83em; font-family: Arial, sans-serif; }
        .btn-danger  { background: #dc3545; color: white; border: none; padding: 6px 14px; border-radius: 5px; cursor: pointer; font-size: 0.83em; font-family: Arial, sans-serif; }

        .rating-wrap { text-align: center; }
        .stars { display: flex; justify-content: center; gap: 8px; margin-bottom: 12px; }
        .star { font-size: 38px; cursor: pointer; color: #ddd; transition: color 0.15s, transform 0.15s; line-height: 1; }
        .star:hover { transform: scale(1.15); }
        .star.active, .star.hovered { color: #ffc107; }
        #rating-feedback { color: #555; font-size: 0.92em; }
        #current-rating  { color: #888; font-size: 0.85em; margin-top: 6px; }

        .saran-item {
            border: 1px solid #eee;
            border-radius: 10px;
            padding: 16px;
            margin-bottom: 14px;
            transition: box-shadow 0.2s;
            background: #fafafa;
        }
        .saran-item:hover { box-shadow: 0 4px 14px rgba(0,0,0,0.08); background: white; }
        .saran-top { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 8px; }
        .saran-email { font-weight: 700; color: var(--primary); font-size: 0.9em; }
        .saran-date  { font-size: 0.78em; color: #aaa; }
        .saran-pesan { color: #444; font-size: 0.93em; line-height: 1.6; }
        .saran-gambar img {
            max-width: 160px; max-height: 120px; object-fit: cover;
            border-radius: 8px; cursor: pointer; border: 1px solid #eee;
            margin-top: 10px; transition: opacity 0.2s;
        }
        .saran-gambar img:hover { opacity: 0.85; }
        .saran-actions { display: flex; gap: 8px; margin-top: 12px; }
        .no-data { text-align: center; padding: 40px 20px; color: #bbb; font-size: 0.95em; }

        .modal-profil {
            display: none;
            position: fixed; top: 0; left: 0;
            width: 100%; height: 100%;
            background: rgba(0,0,0,0.55);
            z-index: 10000;
            justify-content: center; align-items: center;
        }
        .modal-profil.active { display: flex; }
        .modal-box {
            background: white; border-radius: 14px;
            width: 90%; max-width: 480px; padding: 28px;
            position: relative; box-shadow: 0 10px 40px rgba(0,0,0,0.15);
        }
        .modal-box h3 { color: var(--primary); margin: 0 0 20px; font-size: 1.1em; font-family: 'Poppins', sans-serif; }
        .modal-close { position: absolute; top: 14px; right: 18px; font-size: 1.5em; cursor: pointer; color: #999; line-height: 1; background: none; border: none; }
        .modal-close:hover { color: #333; }
        .modal-field { margin-bottom: 16px; }
        .modal-field label { display: block; font-size: 0.88em; color: #666; margin-bottom: 5px; }
        .modal-field input, .modal-field textarea {
            width: 100%; padding: 9px 12px;
            border: 1px solid #ddd; border-radius: 6px;
            font-size: 0.95em; font-family: Arial, sans-serif;
            box-sizing: border-box;
        }
        .modal-field textarea { resize: vertical; }
        .modal-actions { display: flex; justify-content: flex-end; gap: 8px; margin-top: 18px; }

        @media (max-width: 600px) {
            .info-grid { grid-template-columns: 1fr; }
            .profile-header-card { padding: 25px 16px; }
        }
    </style>
</head>
<body>

<?php require 'templates/navbar.php'; ?>

<div id="toast" class="toast-custom"></div>

<div class="profil-wrap">

    <div class="profile-header-card">
        <div class="profile-avatar">👤</div>
        <h2 id="user-name">Memuat...</h2>
        <p id="user-email">Memuat...</p>
    </div>

    <div class="section-card section-card-top">
        <div class="section-title">&#128100; Informasi Akun</div>
        <div class="info-grid">
            <div>
                <div class="info-label">Nama Lengkap</div>
                <div class="info-value" id="display-name">-</div>
            </div>
            <div>
                <div class="info-label">Email</div>
                <div class="info-value" id="display-email">-</div>
            </div>
            <div>
                <div class="info-label">Status</div>
                <div class="info-value"><span class="badge-aktif">Aktif</span></div>
            </div>
        </div>
        <button class="btn-edit" id="edit-profile-btn">&#9998; Edit Profil</button>
    </div>

    <div class="section-card">
        <div class="section-title">Beri Rating untuk Flona</div>
        <div class="rating-wrap">
            <div class="stars" id="stars-container">
                <span class="star" data-value="1">★</span>
                <span class="star" data-value="2">★</span>
                <span class="star" data-value="3">★</span>
                <span class="star" data-value="4">★</span>
                <span class="star" data-value="5">★</span>
            </div>
            <div id="rating-feedback">Pilih bintang untuk memberi rating</div>
            <div id="current-rating"></div>
        </div>
    </div>

    <div class="section-card">
        <div class="section-title">Riwayat Saran Anda</div>
        <div id="saran-list-container">
            <div class="no-data">Memuat data...</div>
        </div>
    </div>

</div>

<div class="modal-profil" id="edit-profile-modal">
    <div class="modal-box">
        <button class="modal-close" onclick="closeEditProfileModal()">&times;</button>
        <h3>&#9881; Edit Profil</h3>
        <div class="modal-field">
            <label>Nama Lengkap</label>
            <input type="text" id="edit-nama" placeholder="Nama Lengkap">
        </div>
        <div class="modal-actions">
            <button class="btn-batal" onclick="closeEditProfileModal()">Batal</button>
            <button class="btn-simpan" id="save-profile-btn">Simpan</button>
        </div>
    </div>
</div>

<div class="modal-profil" id="edit-saran-modal">
    <div class="modal-box">
        <button class="modal-close" onclick="closeEditSaranModal()">&times;</button>
        <h3>&#9998; Edit Saran</h3>
        <input type="hidden" id="edit-saran-id">
        <div class="modal-field">
            <label>Pesan Saran</label>
            <textarea id="edit-saran-pesan" rows="4" placeholder="Pesan saran"></textarea>
        </div>
        <div class="modal-actions">
            <button class="btn-batal" onclick="closeEditSaranModal()">Batal</button>
            <button class="btn-success" id="save-saran-btn">Simpan</button>
        </div>
    </div>
</div>

<script>
const API      = window.location.origin + '/flona/api';
const BASE_URL = window.location.origin + '/flona';

let currentUser  = null;
let selectedRating = 0;

function showToast(msg) {
    const t = document.getElementById('toast');
    if (!t) return;
    t.textContent = msg;
    t.classList.add('show');
    setTimeout(() => t.classList.remove('show'), 3000);
}

function cekSession() {
    currentUser = {
        id:    <?= json_encode($_SESSION['user_id']) ?>,
        nama:  <?= json_encode($_SESSION['user_nama']) ?>,
        email: <?= json_encode($_SESSION['user_email']) ?>
    };
    loadUserData();
    loadRating();
    loadSaranList();
}

function loadUserData() {
    if (!currentUser) return;
    document.getElementById('user-name').textContent    = currentUser.nama;
    document.getElementById('user-email').textContent   = currentUser.email;
    document.getElementById('display-name').textContent = currentUser.nama;
    document.getElementById('display-email').textContent= currentUser.email;
}

document.getElementById('edit-profile-btn').addEventListener('click', () => {
    document.getElementById('edit-nama').value = currentUser?.nama || '';
    document.getElementById('edit-profile-modal').classList.add('active');
});

document.getElementById('save-profile-btn').addEventListener('click', async () => {
    const nama = document.getElementById('edit-nama').value.trim();
    if (!nama) { showToast('Nama tidak boleh kosong'); return; }
    try {
        const res  = await fetch(`${API}/auth/update_profile.php`, {
            method: 'POST', credentials: 'include',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ nama })
        });
        const data = await res.json();
        if (data.status === 'success') {
            currentUser.nama = nama;
            loadUserData();
            showToast('Profil berhasil diperbarui');
            closeEditProfileModal();
        } else { showToast(data.message); }
    } catch { showToast('Gagal terhubung ke server'); }
});

function closeEditProfileModal() { document.getElementById('edit-profile-modal').classList.remove('active'); }

async function loadRating() {
    try {
        const res  = await fetch(`${API}/rating/get_rating.php`, { credentials: 'include' });
        const data = await res.json();
        if (data.sudah_rating) {
            selectedRating = data.rating_saya;
            updateStars(selectedRating);
            document.getElementById('rating-feedback').textContent = `Rating Anda: ${selectedRating}/5`;
        }
        document.getElementById('current-rating').innerHTML = data.total > 0
            ? `Rata-rata: <strong>${data.rata_rata}/5</strong> dari ${data.total} pengguna`
            : 'Belum ada rating';
    } catch(e) {}
}

function updateStars(val) {
    document.querySelectorAll('.star').forEach(s =>
        s.classList.toggle('active', parseInt(s.dataset.value) <= val));
}

const ratingLabels = ['','Sangat Kurang','Kurang','Cukup','Bagus','Sangat Bagus!'];
document.querySelectorAll('.star').forEach(star => {
    star.addEventListener('mouseover', () => {
        const v = parseInt(star.dataset.value);
        document.querySelectorAll('.star').forEach(s => s.classList.toggle('hovered', parseInt(s.dataset.value) <= v));
        document.getElementById('rating-feedback').textContent = ratingLabels[v];
    });
    star.addEventListener('mouseout', () => {
        document.querySelectorAll('.star').forEach(s => s.classList.remove('hovered'));
        document.getElementById('rating-feedback').textContent =
            selectedRating ? `Rating Anda: ${selectedRating}/5` : 'Pilih bintang untuk memberi rating';
    });
    star.addEventListener('click', async () => {
        if (!currentUser) { showToast('Harap login terlebih dahulu'); return; }
        const v = parseInt(star.dataset.value);
        selectedRating = v;
        updateStars(v);
        try {
            const res  = await fetch(`${API}/rating/kirim_rating.php`, {
                method: 'POST', credentials: 'include',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ nilai: v })
            });
            const data = await res.json();
            if (data.status === 'success') {
                document.getElementById('rating-feedback').textContent = `Terima kasih! Rating ${v}/5 tersimpan.`;
                showToast('Rating berhasil disimpan!');
                loadRating();
            } else { showToast(data.message); }
        } catch { showToast('Gagal menyimpan rating'); }
    });
});

async function loadSaranList() {
    try {
        const res  = await fetch(`${API}/saran/get_saran_user.php`, { credentials: 'include' });
        const data = await res.json();
        const box  = document.getElementById('saran-list-container');
        if (data.status === 'success' && data.saran?.length > 0) {
            box.innerHTML = '';
            data.saran.forEach(s => {
                const div = document.createElement('div');
                div.className = 'saran-item';
                const gambar = s.gambar
                    ? `<div class="saran-gambar"><img src="${BASE_URL}/uploads/saran/${s.gambar}"
                         onclick="window.open('${BASE_URL}/uploads/saran/${s.gambar}','_blank')"
                         onerror="this.parentElement.style.display='none'"></div>` : '';
                div.innerHTML = `
                    <div class="saran-top">
                        <span class="saran-email">${esc(s.email)}</span>
                        <span class="saran-date">${fmtDate(s.created_at)}</span>
                    </div>
                    <div class="saran-pesan">${esc(s.pesan)}</div>
                    ${gambar}
                    <div class="saran-actions">
                        <button class="btn-success" onclick="openEditSaran(${s.id},'${escJs(s.pesan)}')">Edit</button>
                        <button class="btn-danger"  onclick="hapusSaran(${s.id})">Hapus</button>
                    </div>`;
                box.appendChild(div);
            });
        } else {
            box.innerHTML = '<div class="no-data">Belum ada saran yang Anda kirimkan</div>';
        }
    } catch { document.getElementById('saran-list-container').innerHTML = '<div class="no-data">Gagal memuat data</div>'; }
}

function esc(t) { const d = document.createElement('div'); d.textContent = t; return d.innerHTML; }
function escJs(t) { return t.replace(/\\/g,'\\\\').replace(/'/g,"\\'").replace(/"/g,'&quot;').replace(/\n/g,'\\n'); }
function fmtDate(d) { return d ? new Date(d).toLocaleDateString('id-ID',{day:'numeric',month:'long',year:'numeric'}) : ''; }

function openEditSaran(id, pesan) {
    document.getElementById('edit-saran-id').value    = id;
    document.getElementById('edit-saran-pesan').value = pesan;
    document.getElementById('edit-saran-modal').classList.add('active');
}

function closeEditSaranModal() { document.getElementById('edit-saran-modal').classList.remove('active'); }

document.getElementById('save-saran-btn').addEventListener('click', async () => {
    const id    = document.getElementById('edit-saran-id').value;
    const pesan = document.getElementById('edit-saran-pesan').value.trim();
    if (!pesan) { showToast('Pesan tidak boleh kosong'); return; }
    try {
        const res  = await fetch(`${API}/saran/update_saran.php`, {
            method: 'POST', credentials: 'include',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: parseInt(id), pesan })
        });
        const data = await res.json();
        if (data.status === 'success') { showToast('Saran berhasil diperbarui'); closeEditSaranModal(); loadSaranList(); }
        else { showToast(data.message); }
    } catch { showToast('Gagal terhubung ke server'); }
});

async function hapusSaran(id) {
    if (!confirm('Hapus saran ini?')) return;
    try {
        const res  = await fetch(`${API}/saran/delete_saran.php`, {
            method: 'POST', credentials: 'include',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id })
        });
        const data = await res.json();
        if (data.status === 'success') { showToast('Saran berhasil dihapus'); loadSaranList(); }
        else { showToast(data.message); }
    } catch { showToast('Gagal terhubung ke server'); }
}

document.addEventListener('DOMContentLoaded', cekSession);
</script>
</body>
</html>