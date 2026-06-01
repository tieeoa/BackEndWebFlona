<?php
require_once __DIR__ . '/../config/database.php';
ob_start();

$upload_dir = __DIR__ . '/../uploads/';
if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

// ============ DETEKSI TAB AKTIF ============
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'flora';
if (!in_array($active_tab, ['flora', 'fauna', 'konservasi', 'fakta_unik', 'tentang_kami', 'hero_images', 'landingpage'])) {
    $active_tab = 'flora';
}
// Pastikan action fauna_peralihan/bunga_nasional tidak terdeteksi sebagai tab fauna
$current_action = $_GET['action'] ?? '';

// ============ FUNCTION DELETE UMUM ============
function deleteData($conn, $tabel, $id, $upload_dir) {
    $res = $conn->query("SELECT gambar FROM $tabel WHERE id = $id");
    if ($res) {
        $row = $res->fetch_assoc();
        if (!empty($row['gambar']) && file_exists($upload_dir . $row['gambar'])) {
            unlink($upload_dir . $row['gambar']);
        }
    }
    $conn->query("DELETE FROM $tabel WHERE id = $id");
}


// ============ DELETE HERO IMAGE ============
if (isset($_GET['action']) && $_GET['action'] === 'delete_hero' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $res = $conn->query("SELECT gambar FROM hero_images WHERE id = $id");
    if ($res && $row = $res->fetch_assoc()) {
        if (!empty($row['gambar']) && file_exists($upload_dir . $row['gambar'])) {
            unlink($upload_dir . $row['gambar']);
        }
    }
    $conn->query("DELETE FROM hero_images WHERE id = $id");
    header("Location: index.php?page=berita&tab=fakta_unik&msg=hero_deleted");
    exit();
}

// ============ TAMBAH / EDIT HERO IMAGE ============
if (isset($_GET['action']) && in_array($_GET['action'], ['tambah_hero', 'edit_hero']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $is_edit = ($_GET['action'] === 'edit_hero');
    $id = $is_edit ? (int)$_GET['id'] : 0;
    $judul  = trim($_POST['judul'] ?? '');
    $urutan = (int)($_POST['urutan'] ?? 0);
    $gambar = '';
    if (!empty($_FILES['gambar']['name'])) {
        $ext = strtolower(pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION));
        $nama_file = time() . '_' . uniqid() . '.' . $ext;
        move_uploaded_file($_FILES['gambar']['tmp_name'], $upload_dir . $nama_file);
        $gambar = $nama_file;
        if ($is_edit) {
            $res = $conn->query("SELECT gambar FROM hero_images WHERE id = $id");
            if ($res && $rg = $res->fetch_assoc()) {
                if (!empty($rg['gambar']) && file_exists($upload_dir . $rg['gambar'])) unlink($upload_dir . $rg['gambar']);
            }
        }
    } elseif ($is_edit) {
        $res = $conn->query("SELECT gambar FROM hero_images WHERE id = $id");
        if ($res && $rg = $res->fetch_assoc()) $gambar = $rg['gambar'];
    }
    if ($is_edit) {
        $stmt = $conn->prepare("UPDATE hero_images SET judul=?, gambar=?, urutan=? WHERE id=?");
        $stmt->bind_param("ssii", $judul, $gambar, $urutan, $id);
    } else {
        $stmt = $conn->prepare("INSERT INTO hero_images (judul, gambar, urutan, created_at) VALUES (?,?,?,NOW())");
        $stmt->bind_param("ssi", $judul, $gambar, $urutan);
    }
    if ($stmt->execute()) {
        header("Location: index.php?page=berita&tab=fakta_unik&msg=" . ($is_edit ? 'hero_updated' : 'hero_added'));
    } else {
        header("Location: index.php?page=berita&tab=fakta_unik&msg=error&detail=" . urlencode($stmt->error));
    }
    $stmt->close();
    exit();
}

// ============ DELETE ============
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $tab = $_GET['tab'] ?? 'flora';
    $tabel_map = ['flora'=>'flora','fauna'=>'fauna','konservasi'=>'konservasi','fakta_unik'=>'fakta_unik'];
    if (isset($tabel_map[$tab])) {
        deleteData($conn, $tabel_map[$tab], $id, $upload_dir);
        header("Location: index.php?page=berita&tab=$tab&msg=deleted");
    }
    exit();
}

// ============ CRUD ZONA FAUNA ============
// ============ AJAX: TAMBAH ZONA (return JSON, no redirect) ============
if (isset($_GET['action']) && $_GET['action'] === 'tambah_zona_ajax' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: application/json');
    $nama      = trim($_POST['nama'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $link      = trim($_POST['link_referensi'] ?? '');
    $slug      = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '_', $_POST['slug'] ?? $nama)));
    $slug      = trim($slug, '_');
    if ($nama === '' || $slug === '') {
        echo json_encode(['success' => false, 'message' => 'Nama dan slug tidak boleh kosong.']);
        exit();
    }
    // Cek slug duplikat
    $cek = $conn->query("SELECT id FROM zona_fauna WHERE slug='".addslashes($slug)."'");
    if ($cek && $cek->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Slug "'.$slug.'" sudah dipakai zona lain.']);
        exit();
    }
    $stmt = $conn->prepare("INSERT INTO zona_fauna (nama, slug, deskripsi, link_referensi) VALUES (?,?,?,?)");
    $stmt->bind_param("ssss", $nama, $slug, $deskripsi, $link);
    if ($stmt->execute()) {
        $new_id = $conn->insert_id;
        $stmt->close();
        echo json_encode(['success' => true, 'id' => $new_id, 'nama' => $nama, 'slug' => $slug, 'deskripsi' => $deskripsi, 'link' => $link]);
    } else {
        echo json_encode(['success' => false, 'message' => $stmt->error]);
    }
    exit();
}

// ============ AJAX: HAPUS ZONA (return JSON) ============
if (isset($_GET['action']) && $_GET['action'] === 'hapus_zona_ajax' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: application/json');
    $id    = (int)($_POST['id'] ?? 0);
    $force = (int)($_POST['force'] ?? 0);
    if ($id <= 0) {
        echo json_encode(['success' => false, 'message' => 'ID tidak valid.']);
        exit();
    }
    // Ambil slug zona
    $resSlug = $conn->query("SELECT slug FROM zona_fauna WHERE id=$id");
    if (!$resSlug || $resSlug->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Zona tidak ditemukan.']);
        exit();
    }
    $slug = $resSlug->fetch_assoc()['slug'];

    // Cek apakah zona dipakai fauna
    $cek    = $conn->query("SELECT COUNT(*) AS c FROM fauna WHERE zona='".addslashes($slug)."'");
    $jumlah = $cek ? (int)$cek->fetch_assoc()['c'] : 0;

    if ($jumlah > 0 && !$force) {
        // Kembalikan info jumlah data agar JS bisa tampilkan konfirmasi lanjutan
        echo json_encode(['success' => false, 'needs_confirm' => true, 'jumlah' => $jumlah,
            'message' => 'Zona ini masih dipakai oleh <strong>' . $jumlah . ' data fauna</strong>. Semua data fauna dalam zona ini akan ikut terhapus secara permanen dan <strong>tidak dapat dikembalikan</strong>.']);
        exit();
    }

    // Hapus gambar fauna terkait lalu hapus datanya
    if ($jumlah > 0) {
        $resFauna = $conn->query("SELECT gambar, gambar_popup FROM fauna WHERE zona='".addslashes($slug)."'");
        if ($resFauna) {
            while ($rf = $resFauna->fetch_assoc()) {
                if (!empty($rf['gambar'])       && file_exists($upload_dir . $rf['gambar']))       unlink($upload_dir . $rf['gambar']);
                if (!empty($rf['gambar_popup']) && file_exists($upload_dir . $rf['gambar_popup'])) unlink($upload_dir . $rf['gambar_popup']);
            }
        }
        $conn->query("DELETE FROM fauna WHERE zona='".addslashes($slug)."'");
    }
    $conn->query("DELETE FROM zona_fauna WHERE id=$id");
    echo json_encode(['success' => true, 'deleted_fauna' => $jumlah]);
    exit();
}

// ============ AJAX: EDIT ZONA (return JSON) ============
if (isset($_GET['action']) && $_GET['action'] === 'edit_zona_ajax' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: application/json');
    $id        = (int)($_POST['id'] ?? 0);
    $nama      = trim($_POST['nama'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $link      = trim($_POST['link_referensi'] ?? '');
    $slug      = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '_', $_POST['slug'] ?? $nama)));
    $slug      = trim($slug, '_');
    if ($id <= 0 || $nama === '' || $slug === '') {
        echo json_encode(['success' => false, 'message' => 'ID, nama, dan slug tidak boleh kosong.']);
        exit();
    }
    // Cek slug duplikat (exclude diri sendiri)
    $cek = $conn->query("SELECT id FROM zona_fauna WHERE slug='".addslashes($slug)."' AND id != $id");
    if ($cek && $cek->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Slug "'.$slug.'" sudah dipakai zona lain.']);
        exit();
    }
    $stmt = $conn->prepare("UPDATE zona_fauna SET nama=?, slug=?, deskripsi=?, link_referensi=? WHERE id=?");
    $stmt->bind_param("ssssi", $nama, $slug, $deskripsi, $link, $id);
    if ($stmt->execute()) {
        $stmt->close();
        echo json_encode(['success' => true, 'id' => $id, 'nama' => $nama, 'slug' => $slug, 'deskripsi' => $deskripsi, 'link' => $link]);
    } else {
        echo json_encode(['success' => false, 'message' => $stmt->error]);
    }
    exit();
}

if (isset($_GET['action']) && $_GET['action'] === 'tambah_zona' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama      = trim($_POST['nama'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $link      = trim($_POST['link_referensi'] ?? '');
    $slug      = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '_', $_POST['slug'] ?? $nama)));
    if ($nama !== '') {
        $stmt = $conn->prepare("INSERT INTO zona_fauna (nama, slug, deskripsi, link_referensi) VALUES (?,?,?,?)");
        $stmt->bind_param("ssss", $nama, $slug, $deskripsi, $link);
        $stmt->execute(); $stmt->close();
    }
    header("Location: index.php?page=berita&tab=fauna&msg=zona_added"); exit();
}
if (isset($_GET['action']) && $_GET['action'] === 'edit_zona' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id        = (int)$_GET['id'];
    $nama      = trim($_POST['nama'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $link      = trim($_POST['link_referensi'] ?? '');
    $slug      = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '_', $_POST['slug'] ?? $nama)));
    if ($nama !== '') {
        $stmt = $conn->prepare("UPDATE zona_fauna SET nama=?, slug=?, deskripsi=?, link_referensi=? WHERE id=?");
        $stmt->bind_param("ssssi", $nama, $slug, $deskripsi, $link, $id);
        $stmt->execute(); $stmt->close();
    }
    header("Location: index.php?page=berita&tab=fauna&msg=zona_updated"); exit();
}
if (isset($_GET['action']) && $_GET['action'] === 'delete_zona' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $conn->query("DELETE FROM zona_fauna WHERE id=$id");
    header("Location: index.php?page=berita&tab=fauna&msg=zona_deleted"); exit();
}


// ============ CRUD KATEGORI FLORA ============
// AJAX: TAMBAH KATEGORI FLORA
if (isset($_GET['action']) && $_GET['action'] === 'tambah_kategori_flora_ajax' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: application/json');
    $nama      = trim($_POST['nama'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $link      = trim($_POST['link_referensi'] ?? '');
    $slug      = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '_', $_POST['slug'] ?? $nama)));
    $slug      = trim($slug, '_');
    if ($nama === '' || $slug === '') {
        echo json_encode(['success' => false, 'message' => 'Nama dan slug tidak boleh kosong.']);
        exit();
    }
    $cek = $conn->query("SELECT id FROM kategori_flora WHERE slug='".addslashes($slug)."'");
    if ($cek && $cek->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Slug "'.$slug.'" sudah dipakai kategori lain.']);
        exit();
    }
    $stmt = $conn->prepare("INSERT INTO kategori_flora (nama, slug, deskripsi, link_referensi) VALUES (?,?,?,?)");
    $stmt->bind_param("ssss", $nama, $slug, $deskripsi, $link);
    if ($stmt->execute()) {
        $new_id = $conn->insert_id;
        $stmt->close();
        echo json_encode(['success' => true, 'id' => $new_id, 'nama' => $nama, 'slug' => $slug, 'deskripsi' => $deskripsi, 'link' => $link]);
    } else {
        echo json_encode(['success' => false, 'message' => $stmt->error]);
    }
    exit();
}

// AJAX: HAPUS KATEGORI FLORA
if (isset($_GET['action']) && $_GET['action'] === 'hapus_kategori_flora_ajax' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: application/json');
    $id    = (int)($_POST['id'] ?? 0);
    $force = (int)($_POST['force'] ?? 0);
    if ($id <= 0) {
        echo json_encode(['success' => false, 'message' => 'ID tidak valid.']);
        exit();
    }
    // Ambil slug kategori
    $resSlug = $conn->query("SELECT slug FROM kategori_flora WHERE id=$id");
    if (!$resSlug || $resSlug->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Kategori tidak ditemukan.']);
        exit();
    }
    $slug = $resSlug->fetch_assoc()['slug'];

    try {
        $cek = $conn->query("SELECT COUNT(*) AS c FROM flora WHERE CONVERT(kategori USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT('".addslashes($slug)."' USING utf8mb4) COLLATE utf8mb4_unicode_ci");
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'DB error: ' . $e->getMessage()]);
        exit();
    }
    $jumlah = $cek ? (int)$cek->fetch_assoc()['c'] : 0;

    if ($jumlah > 0 && !$force) {
        echo json_encode(['success' => false, 'needs_confirm' => true, 'jumlah' => $jumlah,
            'message' => 'Kategori ini masih dipakai oleh <strong>' . $jumlah . ' data flora</strong>. Semua data flora dalam kategori ini akan ikut terhapus secara permanen dan <strong>tidak dapat dikembalikan</strong>.']);
        exit();
    }

    // Hapus gambar flora terkait lalu hapus datanya
    if ($jumlah > 0) {
        $resFlora = $conn->query("SELECT gambar, gambar_popup FROM flora WHERE CONVERT(kategori USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT('".addslashes($slug)."' USING utf8mb4) COLLATE utf8mb4_unicode_ci");
        if ($resFlora) {
            while ($rf = $resFlora->fetch_assoc()) {
                if (!empty($rf['gambar'])       && file_exists($upload_dir . $rf['gambar']))       unlink($upload_dir . $rf['gambar']);
                if (!empty($rf['gambar_popup']) && file_exists($upload_dir . $rf['gambar_popup'])) unlink($upload_dir . $rf['gambar_popup']);
            }
        }
        $conn->query("DELETE FROM flora WHERE CONVERT(kategori USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT('".addslashes($slug)."' USING utf8mb4) COLLATE utf8mb4_unicode_ci");
    }
    $conn->query("DELETE FROM kategori_flora WHERE id=$id");
    echo json_encode(['success' => true, 'deleted_flora' => $jumlah]);
    exit();
}

// AJAX: EDIT KATEGORI FLORA
if (isset($_GET['action']) && $_GET['action'] === 'edit_kategori_flora_ajax' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: application/json');
    $id        = (int)($_POST['id'] ?? 0);
    $nama      = trim($_POST['nama'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $link      = trim($_POST['link_referensi'] ?? '');
    $slug      = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '_', $_POST['slug'] ?? $nama)));
    $slug      = trim($slug, '_');
    if ($id <= 0 || $nama === '' || $slug === '') {
        echo json_encode(['success' => false, 'message' => 'ID, nama, dan slug tidak boleh kosong.']);
        exit();
    }
    $cek = $conn->query("SELECT id FROM kategori_flora WHERE slug='".addslashes($slug)."' AND id != $id");
    if ($cek && $cek->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Slug "'.$slug.'" sudah dipakai kategori lain.']);
        exit();
    }
    $stmt = $conn->prepare("UPDATE kategori_flora SET nama=?, slug=?, deskripsi=?, link_referensi=? WHERE id=?");
    $stmt->bind_param("ssssi", $nama, $slug, $deskripsi, $link, $id);
    if ($stmt->execute()) {
        $stmt->close();
        echo json_encode(['success' => true, 'id' => $id, 'nama' => $nama, 'slug' => $slug, 'deskripsi' => $deskripsi, 'link' => $link]);
    } else {
        echo json_encode(['success' => false, 'message' => $stmt->error]);
    }
    exit();
}

// ============ PROSES POST FLORA ============
if (isset($_GET['action']) && in_array($_GET['action'], ['tambah_flora', 'edit_flora']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $is_edit = ($_GET['action'] === 'edit_flora');
    $id = $is_edit ? (int)$_GET['id'] : 0;
    
    $gambar = '';
    if (!empty($_FILES['gambar']['name'])) {
        $ext = pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION);
        $nama_file = time() . '_' . uniqid() . '.' . $ext;
        move_uploaded_file($_FILES['gambar']['tmp_name'], $upload_dir . $nama_file);
        $gambar = $nama_file;
    }

    $gambar_popup = '';
    if (!empty($_FILES['gambar_popup']['name'])) {
        $ext2 = pathinfo($_FILES['gambar_popup']['name'], PATHINFO_EXTENSION);
        $nf2 = time() . '_popup_' . uniqid() . '.' . $ext2;
        move_uploaded_file($_FILES['gambar_popup']['tmp_name'], $upload_dir . $nf2);
        $gambar_popup = $nf2;
    }
    
    $nama = $_POST['nama'] ?? '';
    $kategori = $_POST['kategori'] ?? 'lain';
    $ukuran_pohon = $_POST['ukuran_pohon'] ?? '';
    $daun = $_POST['daun'] ?? '';
    $kayu = $_POST['kayu'] ?? '';
    $habitat = $_POST['habitat'] ?? '';
    $manfaat = $_POST['manfaat'] ?? '';
    
    if ($is_edit) {
        $res = $conn->query("SELECT gambar, gambar_popup FROM flora WHERE id = $id");
        $old = $res ? $res->fetch_assoc() : [];
        if (empty($gambar)) { $gambar = $old['gambar'] ?? ''; }
        else { if (!empty($old['gambar']) && file_exists($upload_dir . $old['gambar'])) unlink($upload_dir . $old['gambar']); }
        if (empty($gambar_popup)) { $gambar_popup = $old['gambar_popup'] ?? ''; }
        
        $stmt = $conn->prepare("UPDATE flora SET nama=?, kategori=?, gambar=?, gambar_popup=?, ukuran_pohon=?, daun=?, kayu=?, habitat=?, manfaat=? WHERE id=?");
        $stmt->bind_param("sssssssssi", $nama, $kategori, $gambar, $gambar_popup, $ukuran_pohon, $daun, $kayu, $habitat, $manfaat, $id);
    } else {
        $stmt = $conn->prepare("INSERT INTO flora (nama, kategori, gambar, gambar_popup, ukuran_pohon, daun, kayu, habitat, manfaat, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        $stmt->bind_param("sssssssss", $nama, $kategori, $gambar, $gambar_popup, $ukuran_pohon, $daun, $kayu, $habitat, $manfaat);
    }
    
    if ($stmt->execute()) {
        header("Location: index.php?page=berita&tab=flora&msg=" . ($is_edit ? 'updated' : 'added'));
    } else {
        header("Location: index.php?page=berita&tab=flora&msg=error&detail=" . urlencode($stmt->error));
    }
    $stmt->close();
    exit();
}

// ============ PROSES POST FAUNA ============
if (isset($_GET['action']) && in_array($_GET['action'], ['tambah_fauna', 'edit_fauna']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $is_edit = ($_GET['action'] === 'edit_fauna');
    $id = $is_edit ? (int)$_GET['id'] : 0;
    
    $gambar = '';
    if (!empty($_FILES['gambar']['name'])) {
        $ext = pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION);
        $nama_file = time() . '_' . uniqid() . '.' . $ext;
        move_uploaded_file($_FILES['gambar']['tmp_name'], $upload_dir . $nama_file);
        $gambar = $nama_file;
    }

    $gambar_popup = '';
    if (!empty($_FILES['gambar_popup']['name'])) {
        $ext2 = pathinfo($_FILES['gambar_popup']['name'], PATHINFO_EXTENSION);
        $nf2 = time() . '_popup_' . uniqid() . '.' . $ext2;
        move_uploaded_file($_FILES['gambar_popup']['tmp_name'], $upload_dir . $nf2);
        $gambar_popup = $nf2;
    }
    
    $nama = $_POST['nama'] ?? '';
    $deskripsi_singkat = $_POST['deskripsi_singkat'] ?? '';
    $kategori = $_POST['kategori'] ?? '';
    $klasifikasi = $_POST['klasifikasi'] ?? '';
    $ciri_khas = $_POST['ciri_khas'] ?? '';
    $habitat_asli = $_POST['habitat_asli'] ?? '';
    // Jika dropdown pilih "Isi Sendiri", pakai nilai dari input teks; jika tidak, pakai nilai dropdown
    $dropdown_val = $_POST['status_konservasi_dropdown'] ?? '';
    $status_konservasi = ($dropdown_val === '__custom__' || $dropdown_val === '')
        ? trim($_POST['status_konservasi'] ?? '')
        : $dropdown_val;
    $zona = $_POST['zona'] ?? 'asiatis';
    
    if ($is_edit) {
        $res = $conn->query("SELECT gambar, gambar_popup FROM fauna WHERE id = $id");
        $old = $res ? $res->fetch_assoc() : [];
        if (empty($gambar)) { $gambar = $old['gambar'] ?? ''; }
        else { if (!empty($old['gambar']) && file_exists($upload_dir . $old['gambar'])) unlink($upload_dir . $old['gambar']); }
        if (empty($gambar_popup)) { $gambar_popup = $old['gambar_popup'] ?? ''; }
        
        $stmt = $conn->prepare("UPDATE fauna SET nama=?, deskripsi_singkat=?, kategori=?, klasifikasi=?, ciri_khas=?, habitat_asli=?, status_konservasi=?, zona=?, gambar=?, gambar_popup=? WHERE id=?");
        if (!$stmt) {
            header("Location: index.php?page=berita&tab=fauna&msg=error&detail=" . urlencode($conn->error));
            exit();
        }
        $stmt->bind_param("ssssssssssi", $nama, $deskripsi_singkat, $kategori, $klasifikasi, $ciri_khas, $habitat_asli, $status_konservasi, $zona, $gambar, $gambar_popup, $id);
    } else {
        $stmt = $conn->prepare("INSERT INTO fauna (nama, deskripsi_singkat, kategori, klasifikasi, ciri_khas, habitat_asli, status_konservasi, zona, gambar, gambar_popup, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        if (!$stmt) {
            header("Location: index.php?page=berita&tab=fauna&msg=error&detail=" . urlencode($conn->error));
            exit();
        }
        $stmt->bind_param("ssssssssss", $nama, $deskripsi_singkat, $kategori, $klasifikasi, $ciri_khas, $habitat_asli, $status_konservasi, $zona, $gambar, $gambar_popup);
    }
    
    if ($stmt->execute()) {
        header("Location: index.php?page=berita&tab=fauna&msg=" . ($is_edit ? 'updated' : 'added'));
    } else {
        header("Location: index.php?page=berita&tab=fauna&msg=error&detail=" . urlencode($stmt->error));
    }
    $stmt->close();
    exit();
}

// ============ PROSES CRUD FAUNA HERO (slideshow) ============
if (isset($_GET['action']) && in_array($_GET['action'], ['tambah_fauna_hero','edit_fauna_hero']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $is_edit = $_GET['action'] === 'edit_fauna_hero'; $id = $is_edit ? (int)$_GET['id'] : 0;
    $judul    = trim($_POST['judul'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $urutan   = (int)($_POST['urutan'] ?? 0);
    $gambar   = '';
    if (!empty($_FILES['gambar']['name'])) {
        $ext = strtolower(pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION));
        $nf  = time().'_'.uniqid().'.'.$ext;
        move_uploaded_file($_FILES['gambar']['tmp_name'], $upload_dir.$nf);
        $gambar = $nf;
        if ($is_edit) {
            $r = $conn->query("SELECT gambar FROM fauna_hero WHERE id=$id");
            if ($r && $old=$r->fetch_assoc()) { if (!empty($old['gambar']) && file_exists($upload_dir.$old['gambar'])) unlink($upload_dir.$old['gambar']); }
        }
    } elseif ($is_edit) {
        $r = $conn->query("SELECT gambar FROM fauna_hero WHERE id=$id");
        if ($r && $old=$r->fetch_assoc()) $gambar = $old['gambar'];
    }
    if ($is_edit) {
        $stmt = $conn->prepare("UPDATE fauna_hero SET judul=?,deskripsi=?,gambar=?,urutan=? WHERE id=?");
        $stmt->bind_param("sssii",$judul,$deskripsi,$gambar,$urutan,$id);
    } else {
        $stmt = $conn->prepare("INSERT INTO fauna_hero (judul,deskripsi,gambar,urutan,created_at) VALUES(?,?,?,?,NOW())");
        $stmt->bind_param("sssi",$judul,$deskripsi,$gambar,$urutan);
    }
    if ($stmt->execute()) header("Location: index.php?page=berita&tab=fauna&msg=".($is_edit?'fh_updated':'fh_added'));
    else header("Location: index.php?page=berita&tab=fauna&msg=error&detail=".urlencode($stmt->error));
    $stmt->close(); exit();
}

if (isset($_GET['action']) && $_GET['action']==='delete_fauna_hero' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $r  = $conn->query("SELECT gambar FROM fauna_hero WHERE id=$id");
    if ($r && $row=$r->fetch_assoc()) { if (!empty($row['gambar']) && file_exists($upload_dir.$row['gambar'])) unlink($upload_dir.$row['gambar']); }
    $conn->query("DELETE FROM fauna_hero WHERE id=$id");
    header("Location: index.php?page=berita&tab=fauna&msg=fh_deleted"); exit();
}

// ============ PROSES CRUD FLORA HERO (slideshow) ============
if (isset($_GET['action']) && in_array($_GET['action'], ['tambah_flora_hero','edit_flora_hero']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $is_edit = $_GET['action'] === 'edit_flora_hero'; $id = $is_edit ? (int)$_GET['id'] : 0;
    $judul    = trim($_POST['judul'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $urutan   = (int)($_POST['urutan'] ?? 0);
    $gambar   = '';
    if (!empty($_FILES['gambar']['name'])) {
        $ext = strtolower(pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION));
        $nf  = time().'_'.uniqid().'.'.$ext;
        move_uploaded_file($_FILES['gambar']['tmp_name'], $upload_dir.$nf);
        $gambar = $nf;
        if ($is_edit) {
            $r = $conn->query("SELECT gambar FROM flora_hero WHERE id=$id");
            if ($r && $old=$r->fetch_assoc()) { if (!empty($old['gambar']) && file_exists($upload_dir.$old['gambar'])) unlink($upload_dir.$old['gambar']); }
        }
    } elseif ($is_edit) {
        $r = $conn->query("SELECT gambar FROM flora_hero WHERE id=$id");
        if ($r && $old=$r->fetch_assoc()) $gambar = $old['gambar'];
    }
    if ($is_edit) {
        $stmt = $conn->prepare("UPDATE flora_hero SET judul=?,deskripsi=?,gambar=?,urutan=? WHERE id=?");
        $stmt->bind_param("sssii",$judul,$deskripsi,$gambar,$urutan,$id);
    } else {
        $stmt = $conn->prepare("INSERT INTO flora_hero (judul,deskripsi,gambar,urutan,created_at) VALUES(?,?,?,?,NOW())");
        $stmt->bind_param("sssi",$judul,$deskripsi,$gambar,$urutan);
    }
    if ($stmt->execute()) header("Location: index.php?page=berita&tab=flora&msg=".($is_edit?'fh_updated':'fh_added'));
    else header("Location: index.php?page=berita&tab=flora&msg=error&detail=".urlencode($stmt->error));
    $stmt->close(); exit();
}

if (isset($_GET['action']) && $_GET['action']==='delete_flora_hero' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $r  = $conn->query("SELECT gambar FROM flora_hero WHERE id=$id");
    if ($r && $row=$r->fetch_assoc()) { if (!empty($row['gambar']) && file_exists($upload_dir.$row['gambar'])) unlink($upload_dir.$row['gambar']); }
    $conn->query("DELETE FROM flora_hero WHERE id=$id");
    header("Location: index.php?page=berita&tab=flora&msg=fh_deleted"); exit();
}

// ============ PROSES POST KONSERVASI ============
if (isset($_GET['action']) && in_array($_GET['action'], ['tambah_konservasi', 'edit_konservasi']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $is_edit = ($_GET['action'] === 'edit_konservasi');
    $id = $is_edit ? (int)$_GET['id'] : 0;
    
    $gambar = '';
    if (!empty($_FILES['gambar']['name'])) {
        $ext = pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION);
        $nama_file = time() . '_' . uniqid() . '.' . $ext;
        move_uploaded_file($_FILES['gambar']['tmp_name'], $upload_dir . $nama_file);
        $gambar = $nama_file;
    }
    
    $judul = $_POST['judul'] ?? '';
    $deskripsi = $_POST['deskripsi'] ?? '';
    $lokasi = $_POST['lokasi'] ?? '';
    $tanggal_kegiatan = $_POST['tanggal_kegiatan'] ?? '';
    $penyelenggara = $_POST['penyelenggara'] ?? '';
    $kelompok = $_POST['kelompok'] ?? 'insitu';
    
    if ($is_edit) {
        if (empty($gambar)) {
            $res = $conn->query("SELECT gambar FROM konservasi WHERE id = $id");
            if ($res && $row = $res->fetch_assoc()) { $gambar = $row['gambar']; }
        } else {
            $res = $conn->query("SELECT gambar FROM konservasi WHERE id = $id");
            if ($res) {
                $old = $res->fetch_assoc();
                if (!empty($old['gambar']) && file_exists($upload_dir . $old['gambar'])) unlink($upload_dir . $old['gambar']);
            }
        }
        $stmt = $conn->prepare("UPDATE konservasi SET judul=?, deskripsi=?, gambar=?, lokasi=?, tanggal_kegiatan=?, penyelenggara=?, kelompok=? WHERE id=?");
        $stmt->bind_param("sssssssi", $judul, $deskripsi, $gambar, $lokasi, $tanggal_kegiatan, $penyelenggara, $kelompok, $id);
    } else {
        $stmt = $conn->prepare("INSERT INTO konservasi (judul, deskripsi, gambar, lokasi, tanggal_kegiatan, penyelenggara, kelompok, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
        $stmt->bind_param("sssssss", $judul, $deskripsi, $gambar, $lokasi, $tanggal_kegiatan, $penyelenggara, $kelompok);
    }
    
    if ($stmt->execute()) {
        header("Location: index.php?page=berita&tab=konservasi&msg=" . ($is_edit ? 'updated' : 'added'));
    } else {
        header("Location: index.php?page=berita&tab=konservasi&msg=error&detail=" . urlencode($stmt->error));
    }
    $stmt->close();
    exit();
}

// ============ CRUD JENIS KONSERVASI ============
if (isset($_GET['action']) && in_array($_GET['action'], ['tambah_jenis_konservasi','edit_jenis_konservasi']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $is_edit     = ($_GET['action'] === 'edit_jenis_konservasi');
    $id          = $is_edit ? (int)$_GET['id'] : 0;
    $nama        = trim($_POST['nama'] ?? '');
    $deskripsi   = trim($_POST['deskripsi'] ?? '');
    $peran       = trim($_POST['peran_manusia'] ?? '');
    $urutan      = (int)($_POST['urutan'] ?? 0);
    $gambar      = '';
    if (!empty($_FILES['gambar']['name'])) {
        $ext = pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION);
        $nama_file = time() . '_' . uniqid() . '.' . $ext;
        move_uploaded_file($_FILES['gambar']['tmp_name'], $upload_dir . $nama_file);
        $gambar = $nama_file;
    }
    if ($is_edit) {
        if (empty($gambar)) { $r=$conn->query("SELECT gambar FROM jenis_konservasi WHERE id=$id"); if($r&&$row=$r->fetch_assoc()) $gambar=$row['gambar']; }
        else { $r=$conn->query("SELECT gambar FROM jenis_konservasi WHERE id=$id"); if($r&&($old=$r->fetch_assoc())&&!empty($old['gambar'])&&file_exists($upload_dir.$old['gambar'])) unlink($upload_dir.$old['gambar']); }
        $stmt=$conn->prepare("UPDATE jenis_konservasi SET nama=?,deskripsi=?,peran_manusia=?,gambar=?,urutan=? WHERE id=?");
        $stmt->bind_param("ssssii",$nama,$deskripsi,$peran,$gambar,$urutan,$id);
    } else {
        $stmt=$conn->prepare("INSERT INTO jenis_konservasi (nama,deskripsi,peran_manusia,gambar,urutan) VALUES (?,?,?,?,?)");
        $stmt->bind_param("ssssi",$nama,$deskripsi,$peran,$gambar,$urutan);
    }
    $stmt->execute(); $stmt->close();
    header("Location: index.php?page=berita&tab=konservasi&msg=".($is_edit?'updated':'added')); exit();
}
if (isset($_GET['action']) && $_GET['action'] === 'delete_jenis_konservasi' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $r=$conn->query("SELECT gambar FROM jenis_konservasi WHERE id=$id");
    if($r&&($row=$r->fetch_assoc())&&!empty($row['gambar'])&&file_exists($upload_dir.$row['gambar'])) unlink($upload_dir.$row['gambar']);
    $conn->query("DELETE FROM jenis_konservasi WHERE id=$id");
    header("Location: index.php?page=berita&tab=konservasi&msg=deleted"); exit();
}

// ============ CRUD GAMBAR PENGERTIAN (konservasi_header) ============
if (isset($_GET['action']) && $_GET['action'] === 'delete_k_header' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $res = $conn->query("SELECT gambar FROM konservasi_header WHERE id = $id");
    if ($res && $row = $res->fetch_assoc()) {
        if (!empty($row['gambar']) && file_exists($upload_dir . $row['gambar'])) unlink($upload_dir . $row['gambar']);
    }
    $conn->query("DELETE FROM konservasi_header WHERE id = $id");
    header("Location: index.php?page=berita&tab=konservasi&msg=deleted"); exit();
}
if (isset($_GET['action']) && in_array($_GET['action'], ['tambah_k_header','edit_k_header']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $is_edit    = ($_GET['action'] === 'edit_k_header');
    $id         = $is_edit ? (int)$_GET['id'] : 0;
    $keterangan = trim($_POST['keterangan'] ?? '');
    $urutan     = (int)($_POST['urutan'] ?? 0);
    $gambar     = '';
    if (!empty($_FILES['gambar']['name'])) {
        $ext = strtolower(pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION));
        $nf  = time().'_'.uniqid().'.'.$ext;
        move_uploaded_file($_FILES['gambar']['tmp_name'], $upload_dir.$nf);
        $gambar = $nf;
        if ($is_edit) {
            $r = $conn->query("SELECT gambar FROM konservasi_header WHERE id=$id");
            if ($r && $old=$r->fetch_assoc()) { if (!empty($old['gambar']) && file_exists($upload_dir.$old['gambar'])) unlink($upload_dir.$old['gambar']); }
        }
    } elseif ($is_edit) {
        $r = $conn->query("SELECT gambar FROM konservasi_header WHERE id=$id");
        if ($r && $old=$r->fetch_assoc()) $gambar = $old['gambar'];
    }
    if ($is_edit) {
        $stmt = $conn->prepare("UPDATE konservasi_header SET keterangan=?, gambar=?, urutan=? WHERE id=?");
        $stmt->bind_param("ssii", $keterangan, $gambar, $urutan, $id);
    } else {
        $stmt = $conn->prepare("INSERT INTO konservasi_header (keterangan, gambar, urutan) VALUES (?,?,?)");
        $stmt->bind_param("ssi", $keterangan, $gambar, $urutan);
    }
    if ($stmt->execute()) header("Location: index.php?page=berita&tab=konservasi&msg=".($is_edit?'updated':'added'));
    else header("Location: index.php?page=berita&tab=konservasi&msg=error&detail=".urlencode($stmt->error));
    $stmt->close(); exit();
}

// ============ CRUD TEKS TUJUAN (konservasi_tujuan) ============
if (isset($_GET['action']) && $_GET['action'] === 'delete_k_tujuan' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $conn->query("DELETE FROM konservasi_tujuan WHERE id = $id");
    header("Location: index.php?page=berita&tab=konservasi&msg=deleted"); exit();
}
if (isset($_GET['action']) && in_array($_GET['action'], ['tambah_k_tujuan','edit_k_tujuan']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $is_edit = ($_GET['action'] === 'edit_k_tujuan');
    $id      = $is_edit ? (int)$_GET['id'] : 0;
    $isi     = trim($_POST['isi'] ?? '');
    $urutan  = (int)($_POST['urutan'] ?? 0);
    if ($is_edit) {
        $stmt = $conn->prepare("UPDATE konservasi_tujuan SET isi=?, urutan=? WHERE id=?");
        $stmt->bind_param("sii", $isi, $urutan, $id);
    } else {
        $stmt = $conn->prepare("INSERT INTO konservasi_tujuan (isi, urutan) VALUES (?,?)");
        $stmt->bind_param("si", $isi, $urutan);
    }
    if ($stmt->execute()) header("Location: index.php?page=berita&tab=konservasi&msg=".($is_edit?'updated':'added'));
    else header("Location: index.php?page=berita&tab=konservasi&msg=error&detail=".urlencode($stmt->error));
    $stmt->close(); exit();
}

// ============ PROSES POST FAKTA UNIK ============
if (isset($_GET['action']) && in_array($_GET['action'], ['tambah_fakta_unik', 'edit_fakta_unik']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $is_edit = ($_GET['action'] === 'edit_fakta_unik');
    $id = $is_edit ? (int)$_GET['id'] : 0;
    $gambar = '';
    if (!empty($_FILES['gambar']['name'])) {
        $ext = pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION);
        $nama_file = time() . '_' . uniqid() . '.' . $ext;
        move_uploaded_file($_FILES['gambar']['tmp_name'], $upload_dir . $nama_file);
        $gambar = $nama_file;
        if ($is_edit) {
            $res2 = $conn->query("SELECT gambar FROM fakta_unik WHERE id = $id");
            if ($res2) {
                $rg = $res2->fetch_assoc();
                if (!empty($rg['gambar']) && file_exists($upload_dir . $rg['gambar'])) unlink($upload_dir . $rg['gambar']);
            }
        }
    } elseif ($is_edit) {
        $res2 = $conn->query("SELECT gambar FROM fakta_unik WHERE id = $id");
        if ($res2 && $rg = $res2->fetch_assoc()) $gambar = $rg['gambar'];
    }
    $judul = $_POST['judul'] ?? '';
    $deskripsi = $_POST['deskripsi'] ?? '';
    if ($is_edit) {
        $stmt = $conn->prepare("UPDATE fakta_unik SET judul=?, deskripsi=?, gambar=? WHERE id=?");
        $stmt->bind_param("sssi", $judul, $deskripsi, $gambar, $id);
    } else {
        $stmt = $conn->prepare("INSERT INTO fakta_unik (judul, deskripsi, gambar, created_at) VALUES (?,?,?,NOW())");
        $stmt->bind_param("sss", $judul, $deskripsi, $gambar);
    }
    if ($stmt->execute()) {
        header("Location: index.php?page=berita&tab=fakta_unik&msg=" . ($is_edit ? 'updated' : 'added'));
    } else {
        header("Location: index.php?page=berita&tab=fakta_unik&msg=error&detail=" . urlencode($stmt->error));
    }
    $stmt->close();
    exit();
}

// ============ PROSES POST FAUNA PERALIHAN ============
if (isset($_GET['action']) && in_array($_GET['action'], ['tambah_fauna_peralihan','edit_fauna_peralihan']) && $_SERVER['REQUEST_METHOD']==='POST') {
    $is_edit = $_GET['action']==='edit_fauna_peralihan'; $id = $is_edit?(int)$_GET['id']:0;
    $judul = trim($_POST['judul']??''); $teks = trim($_POST['teks']??'');
    $gambar = '';
    if (!empty($_FILES['gambar_bg']['name'])) {
        $ext = pathinfo($_FILES['gambar_bg']['name'], PATHINFO_EXTENSION);
        $nf  = time().'_'.uniqid().'.'.$ext;
        move_uploaded_file($_FILES['gambar_bg']['tmp_name'], $upload_dir.$nf);
        $gambar = $nf;
    }
    if ($is_edit) {
        if (empty($gambar)) {
            $r = $conn->query("SELECT gambar_bg FROM fauna_peralihan WHERE id=$id");
            if ($r && $row=$r->fetch_assoc()) $gambar = $row['gambar_bg'];
        } else {
            $r = $conn->query("SELECT gambar_bg FROM fauna_peralihan WHERE id=$id");
            if ($r && $old=$r->fetch_assoc()) { if (!empty($old['gambar_bg']) && file_exists($upload_dir.$old['gambar_bg'])) unlink($upload_dir.$old['gambar_bg']); }
        }
        $stmt = $conn->prepare("UPDATE fauna_peralihan SET judul=?,teks=?,gambar_bg=? WHERE id=?");
        $stmt->bind_param("sssi",$judul,$teks,$gambar,$id);
    } else {
        $stmt = $conn->prepare("INSERT INTO fauna_peralihan (judul,teks,gambar_bg,created_at) VALUES(?,?,?,NOW())");
        $stmt->bind_param("sss",$judul,$teks,$gambar);
    }
    if ($stmt->execute()) header("Location: index.php?page=berita&tab=landingpage&msg=".($is_edit?'updated':'added'));
    else header("Location: index.php?page=berita&tab=landingpage&msg=error&detail=".urlencode($stmt->error));
    $stmt->close(); exit();
}

if (isset($_GET['action']) && $_GET['action']==='delete_fauna_peralihan' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $r  = $conn->query("SELECT gambar_bg FROM fauna_peralihan WHERE id=$id");
    if ($r && $row=$r->fetch_assoc()) { if (!empty($row['gambar_bg']) && file_exists($upload_dir.$row['gambar_bg'])) unlink($upload_dir.$row['gambar_bg']); }
    $conn->query("DELETE FROM fauna_peralihan WHERE id=$id");
    header("Location: index.php?page=berita&tab=landingpage&msg=deleted"); exit();
}

// ============ PROSES POST BUNGA NASIONAL (tabel flora, kategori='nasional') ============
if (isset($_GET['action']) && in_array($_GET['action'], ['tambah_bunga_nasional','edit_bunga_nasional']) && $_SERVER['REQUEST_METHOD']==='POST') {
    $is_edit    = $_GET['action']==='edit_bunga_nasional'; $id = $is_edit?(int)$_GET['id']:0;
    $nama       = trim($_POST['nama']??'');
    $nama_latin = trim($_POST['nama_latin']??'');
    $keterangan = trim($_POST['keterangan']??'');
    $gambar     = '';
    if (!empty($_FILES['gambar']['name'])) {
        $ext = pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION);
        $nf  = time().'_'.uniqid().'.'.$ext;
        move_uploaded_file($_FILES['gambar']['tmp_name'], $upload_dir.$nf);
        $gambar = $nf;
    }
    if ($is_edit) {
        if (empty($gambar)) {
            $r = $conn->query("SELECT gambar FROM flora WHERE id=$id");
            if ($r && $row=$r->fetch_assoc()) $gambar = $row['gambar'];
        } else {
            $r = $conn->query("SELECT gambar FROM flora WHERE id=$id");
            if ($r && $old=$r->fetch_assoc()) { if (!empty($old['gambar']) && file_exists($upload_dir.$old['gambar'])) unlink($upload_dir.$old['gambar']); }
        }
        $stmt = $conn->prepare("UPDATE flora SET nama=?,nama_latin=?,keterangan=?,gambar=?,kategori='nasional' WHERE id=?");
        $stmt->bind_param("ssssi",$nama,$nama_latin,$keterangan,$gambar,$id);
    } else {
        $stmt = $conn->prepare("INSERT INTO flora (nama,nama_latin,keterangan,gambar,kategori,created_at) VALUES(?,?,?,?,'nasional',NOW())");
        $stmt->bind_param("ssss",$nama,$nama_latin,$keterangan,$gambar);
    }
    if ($stmt->execute()) header("Location: index.php?page=berita&tab=landingpage&msg=".($is_edit?'updated':'added'));
    else header("Location: index.php?page=berita&tab=landingpage&msg=error&detail=".urlencode($stmt->error));
    $stmt->close(); exit();
}

if (isset($_GET['action']) && $_GET['action']==='delete_bunga_nasional' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $r  = $conn->query("SELECT gambar FROM flora WHERE id=$id AND kategori='nasional'");
    if ($r && $row=$r->fetch_assoc()) { if (!empty($row['gambar']) && file_exists($upload_dir.$row['gambar'])) unlink($upload_dir.$row['gambar']); }
    $conn->query("DELETE FROM flora WHERE id=$id AND kategori='nasional'");
    header("Location: index.php?page=berita&tab=landingpage&msg=deleted"); exit();
}

// ============ PROSES POST TENTANG KAMI ============
if (isset($_GET['action']) && $_GET['action'] === 'edit_tentang_kami' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $hero_judul     = $_POST['hero_judul'] ?? '';
    $hero_deskripsi = $_POST['hero_deskripsi'] ?? '';
    $visi           = $_POST['visi'] ?? '';
    $misi           = $_POST['misi'] ?? '';
    $cta_judul      = $_POST['cta_judul'] ?? '';
    $cta_deskripsi  = $_POST['cta_deskripsi'] ?? '';

    $cek = $conn->query("SELECT id FROM tentang_kami WHERE id = 1");
    if ($cek && $cek->num_rows > 0) {
        $stmt = $conn->prepare("UPDATE tentang_kami SET hero_judul=?, hero_deskripsi=?, visi=?, misi=?, cta_judul=?, cta_deskripsi=? WHERE id=1");
        $stmt->bind_param("ssssss", $hero_judul, $hero_deskripsi, $visi, $misi, $cta_judul, $cta_deskripsi);
    } else {
        $stmt = $conn->prepare("INSERT INTO tentang_kami (id, hero_judul, hero_deskripsi, visi, misi, cta_judul, cta_deskripsi) VALUES (1,?,?,?,?,?,?)");
        $stmt->bind_param("ssssss", $hero_judul, $hero_deskripsi, $visi, $misi, $cta_judul, $cta_deskripsi);
    }

    if ($stmt->execute()) {
        header("Location: index.php?page=berita&tab=tentang_kami&msg=updated");
    } else {
        header("Location: index.php?page=berita&tab=tentang_kami&msg=error&detail=" . urlencode($stmt->error));
    }
    $stmt->close();
    exit();
}

// ============ AMBIL DATA UNTUK DITAMPILKAN ============
$data_flora      = $conn->query("SELECT * FROM flora ORDER BY created_at DESC");
$data_fauna      = $conn->query("SELECT * FROM fauna ORDER BY created_at DESC");
$data_konservasi = $conn->query("SELECT * FROM konservasi ORDER BY created_at DESC");
$data_fakta_unik = $conn->query("SELECT * FROM fakta_unik ORDER BY created_at DESC");
$data_hero_images = $conn->query("SELECT * FROM hero_images ORDER BY urutan ASC, created_at ASC");

// Ambil jenis konservasi (peran_manusia adalah kolom di tabel ini, bukan tabel terpisah)
$data_jenis_konservasi = $conn->query("SELECT * FROM jenis_konservasi ORDER BY urutan ASC, id ASC");

// Ambil gambar pengertian konservasi
$k_header_list = [];
$r = $conn->query("SELECT * FROM konservasi_header ORDER BY urutan ASC, id ASC");
if ($r) while ($row = $r->fetch_assoc()) $k_header_list[] = $row;

// Ambil teks tujuan konservasi
$k_tujuan_list = [];
$r = $conn->query("SELECT * FROM konservasi_tujuan ORDER BY urutan ASC, id ASC");
if ($r) while ($row = $r->fetch_assoc()) $k_tujuan_list[] = $row;

// Ambil semua zona fauna (untuk dropdown & tab kelola zona)
$zona_fauna_list = [];
$r = $conn->query("SELECT * FROM zona_fauna ORDER BY id ASC");
if ($r) while ($row = $r->fetch_assoc()) $zona_fauna_list[] = $row;

// Ambil semua kategori flora
$kategori_flora_list = [];
$r = $conn->query("SELECT * FROM kategori_flora ORDER BY id ASC");
if ($r) while ($row = $r->fetch_assoc()) $kategori_flora_list[] = $row;

// Data landingpage tab
$fauna_peralihan_list = [];
$r = $conn->query("SELECT * FROM fauna_peralihan ORDER BY id DESC");
if ($r) while ($row=$r->fetch_assoc()) $fauna_peralihan_list[] = $row;

$bunga_nasional_list = [];
$r = $conn->query("SELECT * FROM flora WHERE kategori='nasional' ORDER BY created_at ASC");
if ($r) while ($row=$r->fetch_assoc()) $bunga_nasional_list[] = $row;

// Data fauna hero slideshow
$fauna_hero_list_admin = [];
$r = $conn->query("SELECT * FROM fauna_hero ORDER BY urutan ASC, id ASC");
if ($r) while ($row=$r->fetch_assoc()) $fauna_hero_list_admin[] = $row;

// Data flora hero slideshow
$flora_hero_list_admin = [];
$r = $conn->query("SELECT * FROM flora_hero ORDER BY urutan ASC, id ASC");
if ($r) while ($row=$r->fetch_assoc()) $flora_hero_list_admin[] = $row;

// Ambil data tentang kami
$res_tentang = $conn->query("SELECT * FROM tentang_kami WHERE id = 1");
$data_tentang = ($res_tentang && $res_tentang->num_rows > 0) ? $res_tentang->fetch_assoc() : [
    'hero_judul'     => 'Flona',
    'hero_deskripsi' => 'Platform edukasi flora dan fauna Indonesia yang hadir untuk mendekatkan masyarakat dengan kekayaan alam nusantara.',
    'visi'           => 'Menjadi platform edukasi flora dan fauna Indonesia terpercaya yang mendorong generasi muda untuk mencintai, memahami, dan aktif melestarikan keanekaragaman hayati nusantara.',
    'misi'           => 'Menyediakan informasi akurat, menarik, dan mudah dipahami tentang flora & fauna Indonesia; membangun komunitas peduli lingkungan; serta menghubungkan masyarakat dengan program-program konservasi nyata.',
    'cta_judul'      => 'Mari Bersama Lestarikan Alam Indonesia',
    'cta_deskripsi'  => 'Bergabunglah dengan ribuan pecinta flora dan fauna yang sudah peduli terhadap kelestarian alam nusantara.',
];

// Stats otomatis dari database
$stat_flora   = (int)($conn->query("SELECT COUNT(*) c FROM flora")->fetch_assoc()['c'] ?? 0);
$stat_fauna   = (int)($conn->query("SELECT COUNT(*) c FROM fauna")->fetch_assoc()['c'] ?? 0);
$stat_artikel = (int)($conn->query("SELECT COUNT(*) c FROM konservasi")->fetch_assoc()['c'] ?? 0);
// Ganti 'users' sesuai nama tabel user di proyekmu
$stat_user    = (int)($conn->query("SELECT COUNT(*) c FROM users")->fetch_assoc()['c'] ?? 0);

// ============ AMBIL DATA EDIT ============
$edit_data = null;
$edit_tab  = null;
if (isset($_GET['action']) && strpos($_GET['action'], 'edit_') !== false && isset($_GET['id'])) {
    $edit_tab = str_replace('edit_', '', $_GET['action']);
    $id = (int)$_GET['id'];
    if ($edit_tab === 'flora') {
        $res = $conn->query("SELECT * FROM flora WHERE id = $id");
        $edit_data = $res ? $res->fetch_assoc() : null;
    } elseif ($edit_tab === 'fauna') {
        $res = $conn->query("SELECT * FROM fauna WHERE id = $id");
        $edit_data = $res ? $res->fetch_assoc() : null;
    } elseif ($edit_tab === 'konservasi') {
        $res = $conn->query("SELECT * FROM konservasi WHERE id = $id");
        $edit_data = $res ? $res->fetch_assoc() : null;
    } elseif ($edit_tab === 'fakta_unik') {
        $res = $conn->query("SELECT * FROM fakta_unik WHERE id = $id");
        $edit_data = $res ? $res->fetch_assoc() : null;
    } elseif ($edit_tab === 'hero') {
        $res = $conn->query("SELECT * FROM hero_images WHERE id = $id");
        $edit_data = $res ? $res->fetch_assoc() : null;
    } elseif ($edit_tab === 'fauna_peralihan') {
        $res = $conn->query("SELECT * FROM fauna_peralihan WHERE id = $id");
        $edit_data = $res ? $res->fetch_assoc() : null;
    } elseif ($edit_tab === 'bunga_nasional') {
        $res = $conn->query("SELECT * FROM flora WHERE id = $id AND kategori='nasional'");
        $edit_data = $res ? $res->fetch_assoc() : null;
    } elseif ($edit_tab === 'fauna_hero') {
        $res = $conn->query("SELECT * FROM fauna_hero WHERE id = $id");
        $edit_data = $res ? $res->fetch_assoc() : null;
    } elseif ($edit_tab === 'flora_hero') {
        $res = $conn->query("SELECT * FROM flora_hero WHERE id = $id");
        $edit_data = $res ? $res->fetch_assoc() : null;
    } elseif ($edit_tab === 'zona') {
        $res = $conn->query("SELECT * FROM zona_fauna WHERE id = $id");
        $edit_data = $res ? $res->fetch_assoc() : null;
    } elseif ($edit_tab === 'jenis_konservasi') {
        $res = $conn->query("SELECT * FROM jenis_konservasi WHERE id = $id");
        $edit_data = $res ? $res->fetch_assoc() : null;
    } elseif ($edit_tab === 'k_header') {
        $res = $conn->query("SELECT * FROM konservasi_header WHERE id = $id");
        $edit_data = $res ? $res->fetch_assoc() : null;
    } elseif ($edit_tab === 'k_tujuan') {
        $res = $conn->query("SELECT * FROM konservasi_tujuan WHERE id = $id");
        $edit_data = $res ? $res->fetch_assoc() : null;
    } elseif ($edit_tab === 'peran_manusia') {
        $res = $conn->query("SELECT * FROM peran_manusia WHERE id = $id");
        $edit_data = $res ? $res->fetch_assoc() : null;
    }}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Data - Flona Admin</title>
    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.dataTables.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: Arial, sans-serif;
            background-color: #f5f5f5;
            padding: 20px;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .tab-content { display: none; padding: 24px; background: #f9f6f5; }
        .tab-content.active { display: block; }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #eee;
        }
        .header h2 { color: #471407; }

        .btn-primary {
            background-color: #471407;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: 14px;
        }
        .btn-primary:hover { background-color: #7b230d; }

        .btn-edit {
            background-color: #ffc107;
            color: #333;
            padding: 5px 10px;
            border-radius: 3px;
            text-decoration: none;
            font-size: 12px;
            margin-right: 5px;
        }
        .btn-delete {
            background-color: #dc3545;
            color: white;
            padding: 5px 10px;
            border-radius: 3px;
            text-decoration: none;
            font-size: 12px;
        }
        .btn-back {
            background-color: #6c757d;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }

        .alert { padding: 12px 20px; border-radius: 5px; margin-bottom: 20px; }
        .alert-success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-danger  { background-color: #f8d7da; color: #721c24;  border: 1px solid #f5c6cb; }

        .table-container { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background-color: #f8f9fa; font-weight: bold; color: #471407; }
        tr:hover { background-color: #f5f5f5; }

        .form-container { max-width: 800px; margin: 0 auto; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: bold; color: #333; }
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        .form-group textarea { resize: vertical; min-height: 100px; }
        .form-group img { max-height: 100px; border-radius: 5px; margin-bottom: 10px; }
        .form-actions { display: flex; gap: 10px; margin-top: 20px; }

        /* Tentang Kami - stats info box */
        .stats-info-box {
            background: linear-gradient(135deg, #fff8f6, #fef3f0);
            border: 1px solid #f0d5cc;
            border-left: 4px solid #471407;
            border-radius: 8px;
            padding: 16px 20px;
            margin-bottom: 24px;
        }
        .stats-info-box strong { color: #471407; font-size: 14px; }
        .stats-grid-preview {
            display: flex;
            gap: 20px;
            margin-top: 12px;
            flex-wrap: wrap;
        }
        .stat-preview-item {
            background: white;
            border: 1px solid #e8d5ce;
            border-radius: 8px;
            padding: 10px 18px;
            text-align: center;
            min-width: 110px;
        }
        .stat-preview-item .num {
            font-size: 1.6em;
            font-weight: 700;
            color: #471407;
            display: block;
        }
        .stat-preview-item .lbl {
            font-size: 11px;
            color: #888;
            margin-top: 2px;
        }
        .stats-info-box .note {
            font-size: 11px;
            color: #aaa;
            margin-top: 10px;
        }

        /* Section divider di form tentang kami */
        .form-section-title {
            font-size: 13px;
            font-weight: 700;
            color: #471407;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 10px 0 6px;
            border-bottom: 1px solid #f0d5cc;
            margin-bottom: 16px;
        }

        /* ===== SECTION CARD: pemisah antar section dalam satu tab ===== */
        .section-card {
            background: #fff;
            border: 1px solid #e8e0dc;
            border-radius: 10px;
            padding: 20px 24px 24px;
            margin-bottom: 28px;
            box-shadow: 0 1px 4px rgba(71,20,7,0.06);
        }
        .section-card .header {
            border-bottom: 2px solid #f0e8e4;
            margin-bottom: 14px;
            padding-bottom: 12px;
        }
        .section-card .header:only-child,
        .section-card > .header:first-child {
            margin-top: 0;
        }
        /* Hilangkan border bawah bawaan .header jika sudah di dalam card */
        .section-card > .header {
            border-bottom: 2px solid #f0e8e4;
        }

        @media (max-width: 768px) {
            .tabs { flex-direction: column; }
            th, td { padding: 8px; font-size: 12px; }
            .stats-grid-preview { gap: 10px; }
            .section-card { padding: 14px 12px 18px; }
        }

        /* ===== DATATABLES CUSTOM STYLING ===== */
        .dataTables_wrapper {
            font-family: Arial, sans-serif;
            font-size: 14px;
        }

        /* === TOP BAR: Tampilkan + Filter + Cari dalam 1 baris === */
        .dt-top-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 14px;
            padding: 10px 14px;
            background: #faf7f6;
            border: 1px solid #ede5e2;
            border-radius: 8px;
        }
        .dt-top-left {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }
        .dt-top-right {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* === Sembunyikan toolbar bawaan DataTables (kita pakai custom) === */
        .dataTables_wrapper .dataTables_length,
        .dataTables_wrapper .dataTables_filter {
            display: none !important;
        }

        /* === Input search custom === */
        .dt-search-input {
            border: 1px solid #ddd;
            border-radius: 6px;
            padding: 7px 12px;
            font-size: 13px;
            outline: none;
            width: 200px;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        .dt-search-input:focus {
            border-color: #471407;
            box-shadow: 0 0 0 2px rgba(71,20,7,0.10);
        }

        /* === Select Tampilkan & Filter === */
        .dt-select {
            border: 1px solid #ddd;
            border-radius: 6px;
            padding: 7px 10px;
            font-size: 13px;
            cursor: pointer;
            background: #fff;
            outline: none;
            transition: border-color 0.2s;
        }
        .dt-select:focus { border-color: #471407; }

        .dt-label {
            font-size: 13px;
            color: #555;
            font-weight: 500;
            white-space: nowrap;
        }

        /* === Separator antara Tampilkan dan Filter === */
        .dt-sep {
            width: 1px;
            height: 24px;
            background: #ddd;
            flex-shrink: 0;
        }

        /* === Info bawah tabel === */
        .dataTables_wrapper .dataTables_info {
            font-size: 13px;
            color: #777;
            padding-top: 10px;
        }

        /* === Pagination === */
        .dataTables_wrapper .dataTables_paginate {
            padding-top: 10px;
        }
        .dataTables_wrapper .dataTables_paginate .paginate_button {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 5px;
            font-size: 13px;
            cursor: pointer;
            border: 1px solid transparent;
            margin: 0 2px;
            color: #471407 !important;
            text-decoration: none;
        }
        .dataTables_wrapper .dataTables_paginate .paginate_button:hover {
            background: #f0e0d8 !important;
            border-color: #c8856e !important;
            color: #471407 !important;
        }
        .dataTables_wrapper .dataTables_paginate .paginate_button.current,
        .dataTables_wrapper .dataTables_paginate .paginate_button.current:hover {
            background: #471407 !important;
            border-color: #471407 !important;
            color: #fff !important;
            font-weight: 600;
        }
        .dataTables_wrapper .dataTables_paginate .paginate_button.disabled,
        .dataTables_wrapper .dataTables_paginate .paginate_button.disabled:hover {
            color: #bbb !important;
            cursor: default;
            background: transparent !important;
            border-color: transparent !important;
        }

        /* === Sorting arrows === */
        table.dataTable thead th {
            cursor: pointer;
            user-select: none;
        }
        table.dataTable thead th.sorting_asc { color: #471407; }
        table.dataTable thead th.sorting_desc { color: #471407; }

        /* === Bottom bar (info + paginasi) rata kiri-kanan === */
        .dataTables_wrapper .dataTables_info,
        .dataTables_wrapper .dataTables_paginate {
            display: inline-block;
        }
        .dt-bottom-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 10px;
            padding-top: 10px;
            border-top: 1px solid #eee;
        }
    </style>
</head>
<body>
<div class="container">

    <!-- ========== TAB FLORA ========== -->
    <div id="tab-flora" class="tab-content <?= $active_tab === 'flora' ? 'active' : '' ?>">
        <?php
        $show_flora_hero_form = in_array($_GET['action'] ?? '', ['tambah_flora_hero','edit_flora_hero']);
        $show_flora_form      = in_array($_GET['action'] ?? '', ['tambah_flora','edit_flora']);
        ?>

        <?php if (!$show_flora_form && !$show_flora_hero_form): ?>

            <!-- ===== HERO FLORA SLIDESHOW ===== -->
            <div class="section-card">
                <div class="header" style="margin-top:0;">
                    <h2>Gambar Hero</h2>
                    <a href="index.php?page=berita&tab=flora&action=tambah_flora_hero" class="btn-primary">+ Tambah Slide Hero</a>
                </div>
                <p style="color:#888;font-size:13px;margin:-6px 0 15px;">Gambar berganti otomatis tiap 5 detik di bagian atas</p>
                <div class="table-container">
                    <table>
                        <thead><tr><th>#</th><th>Preview</th><th>Judul</th><th>Deskripsi</th><th>Urutan</th><th>Aksi</th></tr></thead>
                        <tbody>
                        <?php if (empty($flora_hero_list_admin)): ?>
                        <tr><td colspan="6" style="text-align:center;padding:20px;color:#999;">Belum ada slide hero. Klik "+ Tambah Slide Hero".</td></tr>
                        <?php else: $no=1; foreach ($flora_hero_list_admin as $fh): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?php if(!empty($fh['gambar'])): ?><img src="/flona/admin/uploads/<?= htmlspecialchars($fh['gambar']) ?>" style="width:90px;height:55px;object-fit:cover;border-radius:4px;"><?php else: ?><span style="color:#bbb;">Default</span><?php endif; ?></td>
                            <td><?= htmlspecialchars($fh['judul']) ?></td>
                            <td style="max-width:280px;font-size:13px;color:#555;"><?= htmlspecialchars(substr($fh['deskripsi'],0,80)) ?>...</td>
                            <td style="text-align:center;"><?= $fh['urutan'] ?></td>
                            <td>
                                <a href="index.php?page=berita&tab=flora&action=edit_flora_hero&id=<?= $fh['id'] ?>" class="btn-edit">Edit</a>
                                <a href="index.php?page=berita&tab=flora&action=delete_flora_hero&id=<?= $fh['id'] ?>" class="btn-delete" onclick="return confirm('Yakin hapus slide hero ini?')">Hapus</a>
                            </td>
                        </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- ===== DATA FLORA ===== -->
            <div class="section-card">
                <div class="header">
                    <h2>Data Flora</h2>
                    <a href="index.php?page=berita&tab=flora&action=tambah_flora" class="btn-primary">+ Tambah Flora</a>
                </div>
                <!-- Top Bar: Tampilkan + Filter + Cari -->
                <div class="dt-top-bar">
                    <div class="dt-top-left">
                        <span class="dt-label">Tampilkan</span>
                        <select class="dt-select" id="length-flora" onchange="dtFlora.page.len(+this.value).draw()">
                            <option value="10">10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                        <span class="dt-label">data per halaman</span>
                        <div class="dt-sep"></div>
                        <span class="dt-label">Filter Kategori:</span>
                        <select class="dt-select" id="filter-kategori-flora" onchange="dtFlora.column(3).search(this.value).draw()">
                            <option value="">Semua Kategori</option>
                            <?php foreach ($kategori_flora_list as $kf): ?>
                            <option value="<?= htmlspecialchars($kf['slug']) ?>"><?= htmlspecialchars($kf['nama']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="dt-top-right">
                        <span class="dt-label">🔍 Cari:</span>
                        <input type="text" class="dt-search-input" id="search-flora" placeholder="Cari nama, kategori..." oninput="dtFlora.search(this.value).draw()">
                    </div>
                </div>
                <div class="table-container">
                    <table id="table-flora" class="dt-main-table">
                        <thead>
                            <tr><th>#</th><th>Gambar</th><th>Nama</th><th>Kategori</th><th>Aksi</th></tr>
                        </thead>
                        <tbody>
                            <?php $no = 1; while ($row = $data_flora->fetch_assoc()): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?php if($row['gambar']): ?><img src="/flona/admin/uploads/<?= $row['gambar'] ?>" style="width:50px;height:40px;object-fit:cover;border-radius:6px;"><?php else: ?>-<?php endif; ?></td>
                                <td><?= htmlspecialchars($row['nama']) ?></td>
                                <td><?= $row['kategori'] ?></td>
                                <td>
                                    <a href="index.php?page=berita&tab=flora&action=edit_flora&id=<?= $row['id'] ?>" class="btn-edit">Edit</a>
                                    <a href="index.php?page=berita&tab=flora&action=delete&id=<?= $row['id'] ?>" class="btn-delete" onclick="return confirm('Yakin hapus?')">Hapus</a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php elseif ($show_flora_hero_form): ?>
            <?php $is_edit = ($_GET['action'] ?? '') === 'edit_flora_hero'; $row = $is_edit ? $edit_data : []; ?>
            <div class="form-container">
                <h3><?= $is_edit ? 'Edit' : 'Tambah' ?> Slide Hero Flora</h3>
                <form method="POST" enctype="multipart/form-data" action="index.php?page=berita&tab=flora&action=<?= $is_edit ? 'edit_flora_hero&id='.$_GET['id'] : 'tambah_flora_hero' ?>">
                    <div class="form-group">
                        <label>Judul *</label>
                        <input type="text" name="judul" value="<?= htmlspecialchars($row['judul'] ?? '') ?>" required placeholder="Contoh: Apa Itu Flora?">
                    </div>
                    <div class="form-group">
                        <label>Deskripsi *</label>
                        <textarea name="deskripsi" required rows="4" placeholder="Teks deskripsi yang tampil di hero..."><?= htmlspecialchars($row['deskripsi'] ?? '') ?></textarea>
                    </div>
                    <div class="form-group">
                        <label>Urutan Tampil</label>
                        <input type="number" name="urutan" value="<?= $row['urutan'] ?? 0 ?>" min="0" style="max-width:120px;">
                        <small style="display:block;color:#888;margin-top:4px;">Angka kecil = tampil lebih awal</small>
                    </div>
                    <div class="form-group">
                        <label>Gambar Background<?= $is_edit ? '' : ' *' ?></label>
                        <?php if ($is_edit && !empty($row['gambar'])): ?>
                        <div style="margin-bottom:8px;">
                            <img src="/flona/admin/uploads/<?= htmlspecialchars($row['gambar']) ?>" style="width:100%;max-height:180px;object-fit:cover;border-radius:6px;">
                            <p style="font-size:12px;color:#777;margin-top:4px;">Kosongkan jika tidak ingin mengganti gambar</p>
                        </div>
                        <?php endif; ?>
                        <input type="file" name="gambar" accept="image/*" <?= $is_edit ? '' : 'required' ?>>
                        <small style="display:block;color:#888;margin-top:4px;">Rekomendasi: landscape 1200×500px ke atas</small>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn-primary">Simpan</button>
                        <a href="index.php?page=berita&tab=flora" class="btn-back">Batal</a>
                    </div>
                </form>
            </div>

        <?php else: ?>
            <?php
            $is_edit = isset($_GET['action']) && $_GET['action'] === 'edit_flora';
            $row = $is_edit ? $edit_data : [];
            ?>
            <div class="form-container">
                <h3><?= $is_edit ? 'Edit' : 'Tambah' ?> Data Flora</h3>
                <form method="POST" enctype="multipart/form-data" action="index.php?page=berita&tab=flora&action=<?= $is_edit ? 'edit_flora&id='.$_GET['id'] : 'tambah_flora' ?>">
                    <div class="form-group"><label>Nama Flora</label><input type="text" name="nama" value="<?= htmlspecialchars($row['nama'] ?? '') ?>" required></div>
                    <div class="form-group">
                        <label>Kategori</label>
                        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                            <select name="kategori" id="select-kategori-flora" style="flex:1;" onchange="updateKategoriFloraEditBtn(this)">
                                <?php foreach ($kategori_flora_list as $kf):
                                    $selected = ($row['kategori'] ?? '') === $kf['slug'] ? 'selected' : '';
                                ?>
                                <option value="<?= htmlspecialchars($kf['slug']) ?>"
                                        data-id="<?= $kf['id'] ?>"
                                        data-nama="<?= htmlspecialchars($kf['nama']) ?>"
                                        data-slug="<?= htmlspecialchars($kf['slug']) ?>"
                                        data-deskripsi="<?= htmlspecialchars($kf['deskripsi'] ?? '') ?>"
                                        data-link="<?= htmlspecialchars($kf['link_referensi'] ?? '') ?>"
                                        <?= $selected ?>><?= htmlspecialchars($kf['nama']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="button" onclick="openEditKategoriFlora()" style="white-space:nowrap;padding:8px 14px;background:#ffc107;color:#333;border:none;border-radius:5px;font-size:13px;cursor:pointer;">Edit</button>
                            <button type="button" onclick="hapusKategoriFlora()" style="white-space:nowrap;padding:8px 14px;background:#dc3545;color:#fff;border:none;border-radius:5px;font-size:13px;cursor:pointer;">Hapus</button>
                        </div>
                        <a href="#" onclick="openTambahKategoriFlora();return false;" style="font-size:13px;color:#471407;margin-top:6px;display:inline-block;">+ Tambah Kategori Baru</a>
                    </div>
                    <div class="form-group"><label>Ukuran Pohon</label><input type="text" name="ukuran_pohon" value="<?= htmlspecialchars($row['ukuran_pohon'] ?? '') ?>"></div>
                    <div class="form-group"><label>Daun</label><input type="text" name="daun" value="<?= htmlspecialchars($row['daun'] ?? '') ?>"></div>
                    <div class="form-group"><label>Kayu</label><input type="text" name="kayu" value="<?= htmlspecialchars($row['kayu'] ?? '') ?>"></div>
                    <div class="form-group"><label>Habitat</label><input type="text" name="habitat" value="<?= htmlspecialchars($row['habitat'] ?? '') ?>"></div>
                    <div class="form-group"><label>Manfaat</label><textarea name="manfaat"><?= htmlspecialchars($row['manfaat'] ?? '') ?></textarea></div>
                    <div class="form-group">
                        <label>Gambar Slider <small style="color:#888;">(tampil di kartu)</small></label>
                        <?php if($is_edit && !empty($row['gambar'])): ?>
                            <div><img src="/flona/admin/uploads/<?= $row['gambar'] ?>" style="max-height:80px;"><p style="font-size:12px;color:#777;">Kosongkan jika tidak ingin mengganti</p></div>
                        <?php endif; ?>
                        <input type="file" name="gambar" accept="image/*">
                    </div>
                    <div class="form-group">
                        <label>Gambar Pop-up <small style="color:#888;">(tampil di modal detail — jika kosong pakai gambar slider)</small></label>
                        <?php if($is_edit && !empty($row['gambar_popup'])): ?>
                            <div><img src="/flona/admin/uploads/<?= $row['gambar_popup'] ?>" style="max-height:80px;"><p style="font-size:12px;color:#777;">Kosongkan jika tidak ingin mengganti</p></div>
                        <?php endif; ?>
                        <input type="file" name="gambar_popup" accept="image/*">
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn-primary">Simpan</button>
                        <a href="index.php?page=berita&tab=flora" class="btn-back">Batal</a>
                    </div>
                </form>

                <!-- Modal Tambah Kategori Flora -->
                <div id="modal-tambah-kategori-flora" style="display:none;min-height:100vh;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);z-index:9999;align-items:center;justify-content:center;">
                    <div style="background:#fff;border-radius:10px;padding:28px;width:90%;max-width:480px;">
                        <h3 style="margin-bottom:20px;color:#471407;">Tambah Kategori Baru</h3>
                        <div id="tambah-kategori-flora-error" style="display:none;background:#fdecea;color:#c0392b;padding:10px 14px;border-radius:6px;margin-bottom:14px;font-size:13px;"></div>
                        <div class="form-group">
                            <label>Nama Kategori *</label>
                            <input type="text" id="tambah-kf-nama" required placeholder="Contoh: Flora Pantai" oninput="autoSlugKF(this)">
                        </div>
                        <div class="form-group">
                            <label>Slug *</label>
                            <input type="text" id="tambah-kf-slug" required placeholder="pantai">
                            <small style="color:#888;margin-top:4px;display:block;">Huruf kecil, tanpa spasi.</small>
                        </div>
                        <div class="form-group">
                            <label>Deskripsi</label>
                            <textarea id="tambah-kf-deskripsi" rows="3"></textarea>
                        </div>
                        <div class="form-group">
                            <label>Link Baca Selengkapnya</label>
                            <input type="url" id="tambah-kf-link" placeholder="https://...">
                        </div>
                        <div style="display:flex;gap:10px;margin-top:10px;">
                            <button type="button" class="btn-primary" onclick="submitTambahKategoriFlora()">Simpan</button>
                            <button type="button" class="btn-back" onclick="closeTambahKategoriFlora()">Batal</button>
                        </div>
                    </div>
                </div>

                <!-- Modal Edit Kategori Flora -->
                <div id="modal-edit-kategori-flora" style="display:none;min-height:100vh;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);z-index:9999;align-items:center;justify-content:center;">
                    <div style="background:#fff;border-radius:10px;padding:28px;width:90%;max-width:480px;">
                        <h3 style="margin-bottom:20px;color:#471407;">Edit Kategori</h3>
                        <div id="edit-kategori-flora-error" style="display:none;background:#fdecea;color:#c0392b;padding:10px 14px;border-radius:6px;margin-bottom:14px;font-size:13px;"></div>
                        <input type="hidden" id="edit-kf-id">
                        <div class="form-group"><label>Nama Kategori *</label><input type="text" id="edit-kf-nama" required></div>
                        <div class="form-group">
                            <label>Slug *</label>
                            <input type="text" id="edit-kf-slug" required>
                            <small style="color:#888;margin-top:4px;display:block;">Hati-hati mengubah slug — flora yang sudah pakai slug lama tidak otomatis ikut berubah.</small>
                        </div>
                        <div class="form-group"><label>Deskripsi</label><textarea id="edit-kf-deskripsi" rows="3"></textarea></div>
                        <div class="form-group"><label>Link Baca Selengkapnya</label><input type="url" id="edit-kf-link" placeholder="https://..."></div>
                        <div style="display:flex;gap:10px;margin-top:10px;">
                            <button type="button" class="btn-primary" onclick="submitEditKategoriFlora()">Simpan</button>
                            <button type="button" class="btn-back" onclick="closeEditKategoriFlora()">Batal</button>
                        </div>
                    </div>
                </div>

                <script>
                function autoSlugKF(input) {
                    document.getElementById('tambah-kf-slug').value = input.value.toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_|_$/g, '');
                }
                function openTambahKategoriFlora() {
                    ['tambah-kf-nama','tambah-kf-slug','tambah-kf-deskripsi','tambah-kf-link'].forEach(id => document.getElementById(id).value = '');
                    document.getElementById('tambah-kategori-flora-error').style.display = 'none';
                    document.getElementById('modal-tambah-kategori-flora').style.display = 'flex';
                }
                function closeTambahKategoriFlora() { document.getElementById('modal-tambah-kategori-flora').style.display = 'none'; }
                function showKategoriFloraAlert(msg) {
                    var old = document.getElementById('kf-alert-success');
                    if (old) old.remove();
                    var box = document.createElement('div');
                    box.id = 'kf-alert-success';
                    box.className = 'alert alert-success';
                    box.style.marginBottom = '16px';
                    box.textContent = msg;
                    var fc = document.querySelector('#tab-flora .form-container');
                    fc.insertBefore(box, fc.firstChild);
                    setTimeout(function(){ box.remove(); }, 4000);
                }
                function submitTambahKategoriFlora() {
                    var nama = document.getElementById('tambah-kf-nama').value.trim();
                    var slug = document.getElementById('tambah-kf-slug').value.trim();
                    var deskripsi = document.getElementById('tambah-kf-deskripsi').value.trim();
                    var link = document.getElementById('tambah-kf-link').value.trim();
                    var errEl = document.getElementById('tambah-kategori-flora-error');
                    errEl.style.display = 'none';
                    if (!nama || !slug) { errEl.textContent = 'Nama dan slug wajib diisi.'; errEl.style.display = 'block'; return; }
                    var fd = new FormData();
                    fd.append('nama', nama); fd.append('slug', slug); fd.append('deskripsi', deskripsi); fd.append('link_referensi', link);
                    fetch('index.php?page=berita&tab=flora&action=tambah_kategori_flora_ajax', { method: 'POST', body: fd })
                    .then(r => r.json()).then(data => {
                        if (!data.success) { errEl.textContent = data.message || 'Gagal.'; errEl.style.display = 'block'; return; }
                        var sel = document.getElementById('select-kategori-flora');
                        var opt = document.createElement('option');
                        opt.value = data.slug; opt.textContent = data.nama;
                        opt.dataset.id = data.id; opt.dataset.nama = data.nama;
                        opt.dataset.slug = data.slug; opt.dataset.deskripsi = data.deskripsi || '';
                        opt.dataset.link = data.link || ''; opt.selected = true;
                        sel.appendChild(opt);
                        closeTambahKategoriFlora();
                        showKategoriFloraAlert('Kategori "' + data.nama + '" berhasil ditambahkan!');
                    }).catch(() => { errEl.textContent = 'Terjadi kesalahan jaringan.'; errEl.style.display = 'block'; });
                }
                function openEditKategoriFlora() {
                    var sel = document.getElementById('select-kategori-flora');
                    var opt = sel.options[sel.selectedIndex];
                    if (!opt) return;
                    document.getElementById('edit-kf-id').value = opt.dataset.id || '';
                    document.getElementById('edit-kf-nama').value = opt.dataset.nama || '';
                    document.getElementById('edit-kf-slug').value = opt.dataset.slug || '';
                    document.getElementById('edit-kf-deskripsi').value = opt.dataset.deskripsi || '';
                    document.getElementById('edit-kf-link').value = opt.dataset.link || '';
                    document.getElementById('edit-kategori-flora-error').style.display = 'none';
                    document.getElementById('modal-edit-kategori-flora').style.display = 'flex';
                }
                function closeEditKategoriFlora() { document.getElementById('modal-edit-kategori-flora').style.display = 'none'; }
                function submitEditKategoriFlora() {
                    var id = document.getElementById('edit-kf-id').value;
                    var nama = document.getElementById('edit-kf-nama').value.trim();
                    var slug = document.getElementById('edit-kf-slug').value.trim();
                    var deskripsi = document.getElementById('edit-kf-deskripsi').value.trim();
                    var link = document.getElementById('edit-kf-link').value.trim();
                    var errEl = document.getElementById('edit-kategori-flora-error');
                    errEl.style.display = 'none';
                    if (!nama || !slug) { errEl.textContent = 'Nama dan slug wajib diisi.'; errEl.style.display = 'block'; return; }
                    var fd = new FormData();
                    fd.append('id', id); fd.append('nama', nama); fd.append('slug', slug); fd.append('deskripsi', deskripsi); fd.append('link_referensi', link);
                    fetch('index.php?page=berita&tab=flora&action=edit_kategori_flora_ajax', { method: 'POST', body: fd })
                    .then(r => r.json()).then(data => {
                        if (!data.success) { errEl.textContent = data.message || 'Gagal.'; errEl.style.display = 'block'; return; }
                        var sel = document.getElementById('select-kategori-flora');
                        var opt = sel.options[sel.selectedIndex];
                        opt.value = data.slug; opt.textContent = data.nama;
                        opt.dataset.id = data.id; opt.dataset.nama = data.nama;
                        opt.dataset.slug = data.slug; opt.dataset.deskripsi = data.deskripsi || '';
                        opt.dataset.link = data.link || '';
                        closeEditKategoriFlora();
                        showKategoriFloraAlert('Kategori "' + data.nama + '" berhasil diupdate!');
                    }).catch(() => { errEl.textContent = 'Terjadi kesalahan jaringan.'; errEl.style.display = 'block'; });
                }
                function hapusKategoriFlora() {
                    var sel = document.getElementById('select-kategori-flora');
                    var opt = sel.options[sel.selectedIndex];
                    if (!opt || !opt.dataset.id) return;
                    var namaKat = opt.dataset.nama || opt.text;
                    var idKat   = opt.dataset.id;
                    _doHapusKategoriFlora(idKat, namaKat, false);
                }
                function _doHapusKategoriFlora(idKat, namaKat, force) {
                    var fd = new FormData();
                    fd.append('id', idKat);
                    if (force) fd.append('force', '1');
                    fetch('index.php?page=berita&tab=flora&action=hapus_kategori_flora_ajax', {
                        method: 'POST', body: fd
                    })
                    .then(function(r) { return r.json(); })
                    .then(function(data) {
                        if (!data.success) {
                            if (data.needs_confirm) {
                                _showDeleteConfirmModal({
                                    title: 'Hapus Kategori "' + namaKat + '"',
                                    message: data.message,
                                    onConfirm: function() { _doHapusKategoriFlora(idKat, namaKat, true); }
                                });
                            } else {
                                showNotif('\u274C ' + (data.message || 'Terjadi kesalahan.'), 'danger');
                            }
                            return;
                        }
                        // Hapus option dari dropdown
                        var sel2 = document.getElementById('select-kategori-flora');
                        for (var i = 0; i < sel2.options.length; i++) {
                            if (sel2.options[i].dataset.id == idKat) { sel2.remove(i); break; }
                        }
                        var msg = 'Kategori "' + namaKat + '" berhasil dihapus!';
                        if (data.deleted_flora > 0) msg += ' (' + data.deleted_flora + ' data flora ikut dihapus)';
                        showKategoriFloraAlert(msg);
                    })
                    .catch(function(err) {
                        showNotif('\u274C Terjadi kesalahan jaringan. Coba lagi.', 'danger');
                        console.error(err);
                    });
                }
                function updateKategoriFloraEditBtn(sel) {}
                </script>
            </div>
        <?php endif; ?>
    </div>

    <!-- ========== TAB FAUNA ========== -->
    <div id="tab-fauna" class="tab-content <?= $active_tab === 'fauna' ? 'active' : '' ?>">
        <?php
        $show_fauna_hero_form = in_array($_GET['action'] ?? '', ['tambah_fauna_hero','edit_fauna_hero']);
        $show_fauna_form      = in_array($_GET['action'] ?? '', ['tambah_fauna','edit_fauna']);
        ?>

        <?php if (!$show_fauna_form && !$show_fauna_hero_form): ?>

            <!-- ===== HERO FAUNA SLIDESHOW ===== -->
            <div class="section-card">
                <div class="header" style="margin-top:0;">
                    <h2>Gambar Hero</h2>
                    <a href="index.php?page=berita&tab=fauna&action=tambah_fauna_hero" class="btn-primary">+ Tambah Gambar Hero</a>
                </div>
                <p style="color:#888;font-size:13px;margin:-6px 0 15px;">Gambar berganti otomatis tiap 5 detik di bagian atas.</p>
                <div class="table-container">
                    <table>
                        <thead><tr><th>#</th><th>Preview</th><th>Judul</th><th>Deskripsi</th><th>Urutan</th><th>Aksi</th></tr></thead>
                        <tbody>
                        <?php if (empty($fauna_hero_list_admin)): ?>
                        <tr><td colspan="6" style="text-align:center;padding:20px;color:#999;">Belum ada slide hero. Klik "+ Tambah Slide Hero".</td></tr>
                        <?php else: $no=1; foreach ($fauna_hero_list_admin as $fh): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?php if(!empty($fh['gambar'])): ?><img src="/flona/admin/uploads/<?= htmlspecialchars($fh['gambar']) ?>" style="width:90px;height:55px;object-fit:cover;border-radius:4px;"><?php else: ?><span style="color:#bbb;">Default</span><?php endif; ?></td>
                            <td><?= htmlspecialchars($fh['judul']) ?></td>
                            <td style="max-width:280px;font-size:13px;color:#555;"><?= htmlspecialchars(substr($fh['deskripsi'],0,80)) ?>...</td>
                            <td style="text-align:center;"><?= $fh['urutan'] ?></td>
                            <td>
                                <a href="index.php?page=berita&tab=fauna&action=edit_fauna_hero&id=<?= $fh['id'] ?>" class="btn-edit">Edit</a>
                                <a href="index.php?page=berita&tab=fauna&action=delete_fauna_hero&id=<?= $fh['id'] ?>" class="btn-delete" onclick="return confirm('Yakin hapus slide hero ini?')">Hapus</a>
                            </td>
                        </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- ===== DATA FAUNA ===== -->
            <div class="section-card">
                <div class="header">
                    <h2>Data Fauna</h2>
                    <a href="index.php?page=berita&tab=fauna&action=tambah_fauna" class="btn-primary">+ Tambah Fauna</a>
                </div>
                <!-- Top Bar -->
                <div class="dt-top-bar">
                    <div class="dt-top-left">
                        <span class="dt-label">Tampilkan</span>
                        <select class="dt-select" id="length-fauna" onchange="dtFauna.page.len(+this.value).draw()">
                            <option value="10">10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                        <span class="dt-label">data per halaman</span>
                        <div class="dt-sep"></div>
                        <span class="dt-label">Filter Zona:</span>
                        <select class="dt-select" id="filter-zona-fauna" onchange="dtFauna.column(3).search(this.value).draw()">
                            <option value="">Semua Zona</option>
                            <?php foreach ($zona_fauna_list as $z): ?>
                            <option value="<?= htmlspecialchars($z['slug']) ?>"><?= htmlspecialchars($z['nama']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="dt-top-right">
                        <span class="dt-label">🔍 Cari:</span>
                        <input type="text" class="dt-search-input" id="search-fauna" placeholder="Cari nama, zona..." oninput="dtFauna.search(this.value).draw()">
                    </div>
                </div>
                <div class="table-container">
                    <table id="table-fauna" class="dt-main-table">
                        <thead>
                            <tr><th>#</th><th>Gambar</th><th>Nama</th><th>Zona</th><th>Aksi</th></tr>
                        </thead>
                        <tbody>
                            <?php $no = 1; while ($row = $data_fauna->fetch_assoc()): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?php if($row['gambar']): ?><img src="/flona/admin/uploads/<?= $row['gambar'] ?>" style="width:50px;height:40px;object-fit:cover;border-radius:6px;"><?php else: ?>-<?php endif; ?></td>
                                <td><?= htmlspecialchars($row['nama']) ?></td>
                                <td><?= $row['zona'] ?? 'asiatis' ?></td>
                                <td>
                                    <a href="index.php?page=berita&tab=fauna&action=edit_fauna&id=<?= $row['id'] ?>" class="btn-edit">Edit</a>
                                    <a href="index.php?page=berita&tab=fauna&action=delete&id=<?= $row['id'] ?>" class="btn-delete" onclick="return confirm('Yakin hapus?')">Hapus</a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php elseif ($show_fauna_hero_form): ?>
            <?php $is_edit = ($_GET['action'] ?? '') === 'edit_fauna_hero'; $row = $is_edit ? $edit_data : []; ?>
            <div class="form-container">
                <h3><?= $is_edit ? 'Edit' : 'Tambah' ?> Slide Hero Fauna</h3>
                <form method="POST" enctype="multipart/form-data" action="index.php?page=berita&tab=fauna&action=<?= $is_edit ? 'edit_fauna_hero&id='.$_GET['id'] : 'tambah_fauna_hero' ?>">
                    <div class="form-group">
                        <label>Judul *</label>
                        <input type="text" name="judul" value="<?= htmlspecialchars($row['judul'] ?? '') ?>" required placeholder="Contoh: Apa Itu Fauna?">
                    </div>
                    <div class="form-group">
                        <label>Deskripsi *</label>
                        <textarea name="deskripsi" required rows="4" placeholder="Teks deskripsi yang tampil di hero..."><?= htmlspecialchars($row['deskripsi'] ?? '') ?></textarea>
                    </div>
                    <div class="form-group">
                        <label>Urutan Tampil</label>
                        <input type="number" name="urutan" value="<?= $row['urutan'] ?? 0 ?>" min="0" style="max-width:120px;">
                        <small style="display:block;color:#888;margin-top:4px;">Angka kecil = tampil lebih awal</small>
                    </div>
                    <div class="form-group">
                        <label>Gambar Background<?= $is_edit ? '' : ' *' ?></label>
                        <?php if ($is_edit && !empty($row['gambar'])): ?>
                        <div style="margin-bottom:8px;">
                            <img src="/flona/admin/uploads/<?= htmlspecialchars($row['gambar']) ?>" style="width:100%;max-height:180px;object-fit:cover;border-radius:6px;">
                            <p style="font-size:12px;color:#777;margin-top:4px;">Kosongkan jika tidak ingin mengganti gambar</p>
                        </div>
                        <?php endif; ?>
                        <input type="file" name="gambar" accept="image/*" <?= $is_edit ? '' : 'required' ?>>
                        <small style="display:block;color:#888;margin-top:4px;">Rekomendasi: landscape 1200×500px ke atas</small>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn-primary">Simpan</button>
                        <a href="index.php?page=berita&tab=fauna" class="btn-back">Batal</a>
                    </div>
                </form>
            </div>

        <?php else: ?>
            <?php
            $is_edit = isset($_GET['action']) && $_GET['action'] === 'edit_fauna';
            $row = $is_edit ? $edit_data : [];
            ?>
            <div class="form-container">
                <h3><?= $is_edit ? 'Edit' : 'Tambah' ?> Data Fauna</h3>
                <form method="POST" enctype="multipart/form-data" action="index.php?page=berita&tab=fauna&action=<?= $is_edit ? 'edit_fauna&id='.$_GET['id'] : 'tambah_fauna' ?>">
                    <div class="form-group"><label>Nama Fauna</label><input type="text" name="nama" value="<?= htmlspecialchars($row['nama'] ?? '') ?>" required></div>
                    <div class="form-group">
                        <label>Zona Persebaran</label>
                        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                            <select name="zona" id="select-zona" style="flex:1;" onchange="updateZonaEditBtn(this)">
                                <?php foreach ($zona_fauna_list as $z):
                                    $slug     = $z['slug'];
                                    $selected = ($row['zona'] ?? 'asiatis') === $slug ? 'selected' : '';
                                ?>
                                <option value="<?= htmlspecialchars($slug) ?>"
                                        data-id="<?= $z['id'] ?>"
                                        data-nama="<?= htmlspecialchars($z['nama']) ?>"
                                        data-slug="<?= htmlspecialchars($slug) ?>"
                                        data-deskripsi="<?= htmlspecialchars($z['deskripsi'] ?? '') ?>"
                                        data-link="<?= htmlspecialchars($z['link_referensi'] ?? '') ?>"
                                        <?= $selected ?>><?= htmlspecialchars($z['nama']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="button" id="btn-edit-zona"
                                    onclick="openEditZona()"
                                    style="white-space:nowrap;padding:8px 14px;background:#ffc107;color:#333;border:none;border-radius:5px;font-size:13px;cursor:pointer;">
                                Edit
                            </button>
                            <button type="button" id="btn-hapus-zona"
                                    onclick="hapusZona()"
                                    style="white-space:nowrap;padding:8px 14px;background:#dc3545;color:#fff;border:none;border-radius:5px;font-size:13px;cursor:pointer;">
                                Hapus
                            </button>
                        </div>
                        <a href="#" onclick="openTambahZona();return false;"
                           style="font-size:13px;color:#471407;margin-top:6px;display:inline-block;">+ Tambah Zona Baru</a>
                    </div>

                    <script>
                    function autoSlug(input) {
                        var slug = input.value.toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_|_$/g, '');
                        document.getElementById('tambah-zona-slug').value = slug;
                    }

                    // ===== TAMBAH ZONA =====
                    function openTambahZona() {
                        document.getElementById('tambah-zona-nama').value      = '';
                        document.getElementById('tambah-zona-slug').value      = '';
                        document.getElementById('tambah-zona-deskripsi').value = '';
                        document.getElementById('tambah-zona-link').value      = '';
                        document.getElementById('tambah-zona-error').style.display = 'none';
                        document.getElementById('modal-tambah-zona').style.display = 'flex';
                    }
                    function closeTambahZona() {
                        document.getElementById('modal-tambah-zona').style.display = 'none';
                    }
                    function showZonaSuccessAlert(msg) {
                        var old = document.getElementById('zona-alert-success');
                        if (old) old.remove();
                        var box = document.createElement('div');
                        box.id = 'zona-alert-success';
                        box.className = 'alert alert-success';
                        box.style.marginBottom = '16px';
                        box.textContent = msg;
                        var formContainer = document.querySelector('#tab-fauna .form-container');
                        formContainer.insertBefore(box, formContainer.firstChild);
                        setTimeout(function(){ box.remove(); }, 4000);
                    }
                    function submitTambahZona() {
                        var nama      = document.getElementById('tambah-zona-nama').value.trim();
                        var slug      = document.getElementById('tambah-zona-slug').value.trim();
                        var deskripsi = document.getElementById('tambah-zona-deskripsi').value.trim();
                        var link      = document.getElementById('tambah-zona-link').value.trim();
                        var errEl     = document.getElementById('tambah-zona-error');
                        errEl.style.display = 'none';
                        if (!nama || !slug) {
                            errEl.textContent = 'Nama dan slug wajib diisi.';
                            errEl.style.display = 'block';
                            return;
                        }
                        var fd = new FormData();
                        fd.append('nama', nama);
                        fd.append('slug', slug);
                        fd.append('deskripsi', deskripsi);
                        fd.append('link_referensi', link);
                        fetch('index.php?page=berita&tab=fauna&action=tambah_zona_ajax', {
                            method: 'POST', body: fd
                        })
                        .then(function(r){ return r.json(); })
                        .then(function(data) {
                            if (!data.success) {
                                errEl.textContent = data.message || 'Gagal menyimpan zona.';
                                errEl.style.display = 'block';
                                return;
                            }
                            // Tambah option baru ke dropdown & langsung pilih
                            var sel = document.getElementById('select-zona');
                            var opt = document.createElement('option');
                            opt.value             = data.slug;
                            opt.textContent       = data.nama;
                            opt.dataset.id        = data.id;
                            opt.dataset.nama      = data.nama;
                            opt.dataset.slug      = data.slug;
                            opt.dataset.deskripsi = data.deskripsi || '';
                            opt.dataset.link      = data.link || '';
                            opt.selected          = true;
                            sel.appendChild(opt);
                            // Tutup modal
                            document.getElementById('modal-tambah-zona').style.display = 'none';
                            // Tampilkan notif sukses di form
                            showZonaSuccessAlert('Zona baru "' + data.nama + '" berhasil ditambahkan!');
                        })
                        .catch(function(err) {
                            errEl.textContent = 'Terjadi kesalahan jaringan. Coba lagi.';
                            errEl.style.display = 'block';
                            console.error(err);
                        });
                    }

                    // ===== EDIT ZONA =====
                    function openEditZona() {
                        var sel = document.getElementById('select-zona');
                        var opt = sel.options[sel.selectedIndex];
                        if (!opt) return;
                        document.getElementById('edit-zona-id').value        = opt.dataset.id || '';
                        document.getElementById('edit-zona-nama').value      = opt.dataset.nama || '';
                        document.getElementById('edit-zona-slug').value      = opt.dataset.slug || '';
                        document.getElementById('edit-zona-deskripsi').value = opt.dataset.deskripsi || '';
                        document.getElementById('edit-zona-link').value      = opt.dataset.link || '';
                        document.getElementById('edit-zona-error').style.display = 'none';
                        document.getElementById('modal-edit-zona').style.display = 'flex';
                    }
                    function closeEditZona() {
                        document.getElementById('modal-edit-zona').style.display = 'none';
                    }
                    function submitEditZona() {
                        var id        = document.getElementById('edit-zona-id').value;
                        var nama      = document.getElementById('edit-zona-nama').value.trim();
                        var slug      = document.getElementById('edit-zona-slug').value.trim();
                        var deskripsi = document.getElementById('edit-zona-deskripsi').value.trim();
                        var link      = document.getElementById('edit-zona-link').value.trim();
                        var errEl     = document.getElementById('edit-zona-error');
                        errEl.style.display = 'none';
                        if (!nama || !slug) {
                            errEl.textContent = 'Nama dan slug wajib diisi.';
                            errEl.style.display = 'block';
                            return;
                        }
                        var fd = new FormData();
                        fd.append('id', id);
                        fd.append('nama', nama);
                        fd.append('slug', slug);
                        fd.append('deskripsi', deskripsi);
                        fd.append('link_referensi', link);
                        fetch('index.php?page=berita&tab=fauna&action=edit_zona_ajax', {
                            method: 'POST', body: fd
                        })
                        .then(function(r){ return r.json(); })
                        .then(function(data) {
                            if (!data.success) {
                                errEl.textContent = data.message || 'Gagal menyimpan zona.';
                                errEl.style.display = 'block';
                                return;
                            }
                            // Update option di dropdown
                            var sel = document.getElementById('select-zona');
                            var opt = sel.options[sel.selectedIndex];
                            opt.value             = data.slug;
                            opt.textContent       = data.nama;
                            opt.dataset.id        = data.id;
                            opt.dataset.nama      = data.nama;
                            opt.dataset.slug      = data.slug;
                            opt.dataset.deskripsi = data.deskripsi || '';
                            opt.dataset.link      = data.link || '';
                            // Tutup modal
                            document.getElementById('modal-edit-zona').style.display = 'none';
                            showZonaSuccessAlert('Zona "' + data.nama + '" berhasil diupdate!');
                        })
                        .catch(function(err) {
                            errEl.textContent = 'Terjadi kesalahan jaringan. Coba lagi.';
                            errEl.style.display = 'block';
                            console.error(err);
                        });
                    }

                    // ===== HAPUS ZONA =====
                    function hapusZona() {
                        var sel = document.getElementById('select-zona');
                        var opt = sel.options[sel.selectedIndex];
                        if (!opt || !opt.dataset.id) return;
                        var namaZona = opt.dataset.nama || opt.text;
                        var idZona   = opt.dataset.id;
                        _doHapusZona(idZona, namaZona, false);
                    }
                    function _doHapusZona(idZona, namaZona, force) {
                        var fd = new FormData();
                        fd.append('id', idZona);
                        if (force) fd.append('force', '1');
                        fetch('index.php?page=berita&tab=fauna&action=hapus_zona_ajax', {
                            method: 'POST', body: fd
                        })
                        .then(function(r){ return r.json(); })
                        .then(function(data) {
                            if (!data.success) {
                                if (data.needs_confirm) {
                                    _showDeleteConfirmModal({
                                        title: 'Hapus Zona "' + namaZona + '"',
                                        message: data.message,
                                        onConfirm: function() { _doHapusZona(idZona, namaZona, true); }
                                    });
                                } else {
                                    showNotif('\u274C ' + (data.message || 'Terjadi kesalahan.'), 'danger');
                                }
                                return;
                            }
                            // Hapus option dari dropdown
                            var sel2 = document.getElementById('select-zona');
                            for (var i = 0; i < sel2.options.length; i++) {
                                if (sel2.options[i].dataset.id == idZona) { sel2.remove(i); break; }
                            }
                            var msg = 'Zona "' + namaZona + '" berhasil dihapus!';
                            if (data.deleted_fauna > 0) msg += ' (' + data.deleted_fauna + ' data fauna ikut dihapus)';
                            showZonaSuccessAlert(msg);
                        })
                        .catch(function(err) {
                            showNotif('\u274C Terjadi kesalahan jaringan. Coba lagi.', 'danger');
                            console.error(err);
                        });
                    }

                    function updateZonaEditBtn(sel) {}
                    </script>
                    <div class="form-group"><label>Deskripsi Singkat</label><textarea name="deskripsi_singkat"><?= htmlspecialchars($row['deskripsi_singkat'] ?? '') ?></textarea></div>
                    <div class="form-group"><label>Kategori (Contoh: Mamalia)</label><input type="text" name="kategori" value="<?= htmlspecialchars($row['kategori'] ?? '') ?>"></div>
                    <div class="form-group"><label>Klasifikasi</label><input type="text" name="klasifikasi" value="<?= htmlspecialchars($row['klasifikasi'] ?? '') ?>" placeholder="Contoh: Kucing Besar, Burung"></div>
                    <div class="form-group"><label>Ciri Khas</label><textarea name="ciri_khas"><?= htmlspecialchars($row['ciri_khas'] ?? '') ?></textarea></div>
                    <div class="form-group"><label>Habitat Asli</label><input type="text" name="habitat_asli" value="<?= htmlspecialchars($row['habitat_asli'] ?? '') ?>"></div>
                    <div class="form-group">
                        <label>Status Konservasi</label>
                        <?php
                        $status_options = [
                            'DD' => 'Kurang Data (Data Deficient/DD)',
                            'LC' => 'Kurang Mengkhawatirkan (Least Concern/LC)',
                            'NT' => 'Hampir Terancam (Near Threatened/NT)',
                            'VU' => 'Rentan (Vulnerable/VU)',
                            'EN' => 'Terancam Punah (Endangered/EN)',
                            'CR' => 'Sangat Terancam Punah (Critically Endangered/CR)',
                            'EW' => 'Punah di Alam Liar (Extinct in the Wild/EW)',
                            'EX' => 'Punah (Extinct/EX)',
                        ];
                        $saved = $row['status_konservasi'] ?? '';
                        $is_custom = $saved !== '' && !array_key_exists($saved, $status_options);
                        ?>
                        <select name="status_konservasi_dropdown" id="status_dropdown"
                                onchange="toggleStatusKonservasi(this)"
                                style="margin-bottom:8px;">
                            <option value="">Pilih Status</option>
                            <?php foreach ($status_options as $val => $label): ?>
                            <option value="<?= $val ?>" <?= (!$is_custom && $saved === $val) ? 'selected' : '' ?>><?= $label ?></option>
                            <?php endforeach; ?>
                            <option value="__custom__" <?= $is_custom ? 'selected' : '' ?>>✏️ Isi Sendiri...</option>
                        </select>
                        <input type="text" name="status_konservasi" id="status_custom"
                               value="<?= htmlspecialchars($is_custom ? $saved : '') ?>"
                               placeholder="Tulis status konservasi secara manual..."
                               style="display:<?= $is_custom ? 'block' : 'none' ?>; margin-top:6px;">
                        <script>
                        function toggleStatusKonservasi(sel) {
                            var custom = document.getElementById('status_custom');
                            if (sel.value === '__custom__') {
                                custom.style.display = 'block';
                                custom.focus();
                                custom.value = '';
                            } else {
                                custom.style.display = 'none';
                                custom.value = sel.value;
                            }
                        }
                        // Saat load: sinkronkan hidden input jika pakai dropdown
                        (function(){
                            var sel = document.getElementById('status_dropdown');
                            var custom = document.getElementById('status_custom');
                            if (sel.value !== '__custom__' && sel.value !== '') {
                                custom.value = sel.value;
                            }
                            sel.addEventListener('change', function() {
                                if (sel.value !== '__custom__') custom.value = sel.value;
                            });
                        })();
                        </script>
                        <small style="color:#888;margin-top:4px;display:block;">Pilih "✏️ Isi Sendiri" untuk teks bebas.</small>
                    </div>
                    <div class="form-group">
                        <label>Gambar Slider <small style="color:#888;">(tampil di kartu)</small></label>
                        <?php if($is_edit && !empty($row['gambar'])): ?>
                            <div><img src="/flona/admin/uploads/<?= $row['gambar'] ?>" style="max-height:80px;"><p style="font-size:12px;color:#777;">Kosongkan jika tidak ingin mengganti</p></div>
                        <?php endif; ?>
                        <input type="file" name="gambar" accept="image/*">
                    </div>
                    <div class="form-group">
                        <label>Gambar Pop-up <small style="color:#888;">(tampil di modal detail — jika kosong pakai gambar slider)</small></label>
                        <?php if($is_edit && !empty($row['gambar_popup'])): ?>
                            <div><img src="/flona/admin/uploads/<?= $row['gambar_popup'] ?>" style="max-height:80px;"><p style="font-size:12px;color:#777;">Kosongkan jika tidak ingin mengganti</p></div>
                        <?php endif; ?>
                        <input type="file" name="gambar_popup" accept="image/*">
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn-primary">Simpan</button>
                        <a href="index.php?page=berita&tab=fauna" class="btn-back">Batal</a>
                    </div>
                </form>

                <!-- Modal Tambah Zona -->
                    <div id="modal-tambah-zona" style="display:none;min-height:100vh;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);z-index:9999;align-items:center;justify-content:center;">
                        <div style="background:#fff;border-radius:10px;padding:28px;width:90%;max-width:480px;">
                            <h3 style="margin-bottom:20px;color:#471407;">Tambah Zona Baru</h3>
                            <div id="tambah-zona-error" style="display:none;background:#fdecea;color:#c0392b;padding:10px 14px;border-radius:6px;margin-bottom:14px;font-size:13px;"></div>
                            <div class="form-group">
                                <label>Nama Zona *</label>
                                <input type="text" id="tambah-zona-nama" required placeholder="Contoh: Fauna Endemik Indonesia" oninput="autoSlug(this)">
                            </div>
                            <div class="form-group">
                                <label>Slug (ID zona di database) *</label>
                                <input type="text" id="tambah-zona-slug" required placeholder="endemik">
                                <small style="color:#888;margin-top:4px;display:block;">Huruf kecil, tanpa spasi. Contoh: <code>endemik</code></small>
                            </div>
                            <div class="form-group">
                                <label>Deskripsi</label>
                                <textarea id="tambah-zona-deskripsi" rows="3" placeholder="Deskripsi singkat zona ini..."></textarea>
                            </div>
                            <div class="form-group">
                                <label>Link Baca Selengkapnya</label>
                                <input type="url" id="tambah-zona-link" placeholder="https://...">
                            </div>
                            <div style="display:flex;gap:10px;margin-top:10px;">
                                <button type="button" class="btn-primary" onclick="submitTambahZona()">Simpan Zona</button>
                                <button type="button" class="btn-back" onclick="closeTambahZona()">Batal</button>
                            </div>
                        </div>
                    </div>

                    <!-- Modal Edit Zona -->
                    <div id="modal-edit-zona" style="display:none;min-height:100vh;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);z-index:9999;align-items:center;justify-content:center;">
                        <div style="background:#fff;border-radius:10px;padding:28px;width:90%;max-width:480px;">
                            <h3 style="margin-bottom:20px;color:#471407;">Edit Zona</h3>
                            <div id="edit-zona-error" style="display:none;background:#fdecea;color:#c0392b;padding:10px 14px;border-radius:6px;margin-bottom:14px;font-size:13px;"></div>
                            <input type="hidden" id="edit-zona-id">
                            <div class="form-group">
                                <label>Nama Zona *</label>
                                <input type="text" id="edit-zona-nama" required>
                            </div>
                            <div class="form-group">
                                <label>Slug *</label>
                                <input type="text" id="edit-zona-slug" required>
                                <small style="color:#888;margin-top:4px;display:block;">Hati-hati mengubah slug — fauna yang sudah pakai slug lama tidak otomatis ikut berubah.</small>
                            </div>
                            <div class="form-group">
                                <label>Deskripsi</label>
                                <textarea id="edit-zona-deskripsi" rows="3"></textarea>
                            </div>
                            <div class="form-group">
                                <label>Link Baca Selengkapnya</label>
                                <input type="url" id="edit-zona-link" placeholder="https://...">
                            </div>
                            <div style="display:flex;gap:10px;margin-top:10px;">
                                <button type="button" class="btn-primary" onclick="submitEditZona()">Simpan</button>
                                <button type="button" class="btn-back" onclick="closeEditZona()">Batal</button>
                            </div>
                        </div>
                    </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- ========== TAB KONSERVASI ========== -->
    <div id="tab-konservasi" class="tab-content <?= $active_tab === 'konservasi' ? 'active' : '' ?>">
        <?php
        $show_konservasi_form = in_array($_GET['action'] ?? '', ['tambah_konservasi','edit_konservasi']);
        $show_jenis_form      = in_array($_GET['action'] ?? '', ['tambah_jenis_konservasi','edit_jenis_konservasi']);
        $show_k_header_form   = in_array($_GET['action'] ?? '', ['tambah_k_header','edit_k_header']);
        $show_k_tujuan_form   = in_array($_GET['action'] ?? '', ['tambah_k_tujuan','edit_k_tujuan']);
        ?>

        <?php if (!$show_konservasi_form && !$show_jenis_form && !$show_k_header_form && !$show_k_tujuan_form): ?>

        <!-- === KEGIATAN KONSERVASI === -->
        <div class="section-card">
            <div class="header" style="margin-top:0;">
                <h2>Kegiatan Konservasi</h2>
                <a href="index.php?page=berita&tab=konservasi&action=tambah_konservasi" class="btn-primary">+ Tambah Kegiatan</a>
            </div>
            <!-- Top Bar -->
            <div class="dt-top-bar">
                <div class="dt-top-left">
                    <span class="dt-label">Tampilkan</span>
                    <select class="dt-select" id="length-konservasi" onchange="dtKonservasi.page.len(+this.value).draw()">
                        <option value="10">10</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                    <span class="dt-label">data per halaman</span>
                    <div class="dt-sep"></div>
                    <span class="dt-label">Filter Kelompok:</span>
                    <select class="dt-select" id="filter-kelompok-konservasi" onchange="dtKonservasi.column(5).search(this.value).draw()">
                        <option value="">Semua</option>
                        <option value="insitu">In-Situ</option>
                        <option value="eksitu">Ex-Situ</option>
                    </select>
                </div>
                <div class="dt-top-right">
                    <span class="dt-label">🔍 Cari:</span>
                    <input type="text" class="dt-search-input" id="search-konservasi" placeholder="Cari judul, lokasi..." oninput="dtKonservasi.search(this.value).draw()">
                </div>
            </div>
            <div class="table-container">
                <table id="table-konservasi" class="dt-main-table">
                    <thead><tr><th>#</th><th>Gambar</th><th>Judul</th><th>Lokasi</th><th>Tanggal</th><th>Kelompok</th><th>Aksi</th></tr></thead>
                    <tbody>
                        <?php $data_konservasi->data_seek(0); $no=1; while($row=$data_konservasi->fetch_assoc()): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?php if($row['gambar']): ?><img src="/flona/admin/uploads/<?= $row['gambar'] ?>" style="width:50px;height:40px;object-fit:cover;border-radius:6px;"><?php else: ?>-<?php endif; ?></td>
                            <td><?= htmlspecialchars($row['judul']) ?></td>
                            <td><?= htmlspecialchars($row['lokasi'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($row['tanggal_kegiatan'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($row['kelompok'] ?? '-') ?></td>
                            <td>
                                <a href="index.php?page=berita&tab=konservasi&action=edit_konservasi&id=<?= $row['id'] ?>" class="btn-edit">Edit</a>
                                <a href="index.php?page=berita&tab=konservasi&action=delete&id=<?= $row['id'] ?>" class="btn-delete" onclick="return confirm('Yakin hapus?')">Hapus</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- === JENIS KONSERVASI (SLIDER) === -->
        <div class="section-card" style="margin-top:30px;">
            <div class="header" style="margin-top:0;">
                <h2>Jenis Konservasi <small style="font-size:13px;color:#888;font-weight:normal;"></small></h2>
                <a href="index.php?page=berita&tab=konservasi&action=tambah_jenis_konservasi" class="btn-primary">+ Tambah Jenis</a>
            </div>
            <div class="table-container">
                <table>
                    <thead><tr><th>#</th><th>Gambar</th><th>Nama</th><th>Urutan</th><th>Aksi</th></tr></thead>
                    <tbody>
                        <?php if($data_jenis_konservasi): $no=1; while($row=$data_jenis_konservasi->fetch_assoc()): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?php if($row['gambar']): ?><img src="/flona/admin/uploads/<?= htmlspecialchars($row['gambar']) ?>" style="width:50px;height:40px;object-fit:cover;border-radius:6px;"><?php else: ?>-<?php endif; ?></td>
                            <td><?= htmlspecialchars($row['nama']) ?></td>
                            <td><?= $row['urutan'] ?></td>
                            <td>
                                <a href="index.php?page=berita&tab=konservasi&action=edit_jenis_konservasi&id=<?= $row['id'] ?>" class="btn-edit">Edit</a>
                                <a href="index.php?page=berita&tab=konservasi&action=delete_jenis_konservasi&id=<?= $row['id'] ?>" class="btn-delete" onclick="return confirm('Yakin hapus jenis ini?')">Hapus</a>
                            </td>
                        </tr>
                        <?php endwhile; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- === GAMBAR SLIDESHOW PENGERTIAN === -->
        <div class="section-card" style="margin-top:30px;">
            <div class="header" style="margin-top:0;">
                <h2>Gambar Slideshow</h2>
                <a href="index.php?page=berita&tab=konservasi&action=tambah_k_header" class="btn-primary">+ Tambah Gambar</a>
            </div>
            <p style="color:#888;font-size:13px;margin:-6px 0 15px;">Gambar berganti otomatis tiap 3 detik di sebelah kiri teks Pengertian.</p>
            <div class="table-container">
                <table>
                    <thead><tr><th>#</th><th>Preview</th><th>Keterangan</th><th>Urutan</th><th>Aksi</th></tr></thead>
                    <tbody>
                    <?php if (empty($k_header_list)): ?>
                    <tr><td colspan="5" style="text-align:center;padding:20px;color:#999;">Belum ada gambar. Klik "+ Tambah Gambar".</td></tr>
                    <?php else: $no=1; foreach ($k_header_list as $kh): ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><?php if(!empty($kh['gambar'])): ?><img src="/flona/admin/uploads/<?= htmlspecialchars($kh['gambar']) ?>" style="width:90px;height:58px;object-fit:cover;border-radius:5px;"><?php else: ?>-<?php endif; ?></td>
                        <td><?= htmlspecialchars($kh['keterangan'] ?: '-') ?></td>
                        <td style="text-align:center;"><?= (int)$kh['urutan'] ?></td>
                        <td>
                            <a href="index.php?page=berita&tab=konservasi&action=edit_k_header&id=<?= $kh['id'] ?>" class="btn-edit">Edit</a>
                            <a href="index.php?page=berita&tab=konservasi&action=delete_k_header&id=<?= $kh['id'] ?>" class="btn-delete" onclick="return confirm('Yakin hapus gambar ini?')">Hapus</a>
                        </td>
                    </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- === TEKS TUJUAN (SLIDE) === -->
        <div class="section-card" style="margin-top:30px;">
            <div class="header" style="margin-top:0;">
                <h2>Teks Slide</h2>
                <a href="index.php?page=berita&tab=konservasi&action=tambah_k_tujuan" class="btn-primary">+ Tambah Tujuan</a>
            </div>
            <p style="color:#888;font-size:13px;margin:-6px 0 15px;">Teks-teks ini ditampilkan bergantian tiap 6 detik di section Tujuan.</p>
            <div class="table-container">
                <table>
                    <thead><tr><th>#</th><th>Isi Tujuan</th><th>Urutan</th><th>Aksi</th></tr></thead>
                    <tbody>
                    <?php if (empty($k_tujuan_list)): ?>
                    <tr><td colspan="4" style="text-align:center;padding:20px;color:#999;">Belum ada teks tujuan. Klik "+ Tambah Tujuan".</td></tr>
                    <?php else: $no=1; foreach ($k_tujuan_list as $kt): ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td style="max-width:560px;line-height:1.6;"><?= htmlspecialchars($kt['isi']) ?></td>
                        <td style="text-align:center;"><?= (int)$kt['urutan'] ?></td>
                        <td>
                            <a href="index.php?page=berita&tab=konservasi&action=edit_k_tujuan&id=<?= $kt['id'] ?>" class="btn-edit">Edit</a>
                            <a href="index.php?page=berita&tab=konservasi&action=delete_k_tujuan&id=<?= $kt['id'] ?>" class="btn-delete" onclick="return confirm('Yakin hapus tujuan ini?')">Hapus</a>
                        </td>
                    </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <?php elseif ($show_konservasi_form): ?>
            <?php $is_edit=($_GET['action']==='edit_konservasi'); $row=$is_edit?$edit_data:[]; ?>
            <div class="form-container">
                <h3><?= $is_edit?'Edit':'Tambah' ?> Kegiatan Konservasi</h3>
                <form method="POST" enctype="multipart/form-data" action="index.php?page=berita&tab=konservasi&action=<?= $is_edit?'edit_konservasi&id='.$_GET['id']:'tambah_konservasi' ?>">
                    <div class="form-group"><label>Judul Kegiatan</label><input type="text" name="judul" value="<?= htmlspecialchars($row['judul']??'') ?>" required></div>
                    <div class="form-group"><label>Deskripsi</label><textarea name="deskripsi"><?= htmlspecialchars($row['deskripsi']??'') ?></textarea></div>
                    <div class="form-group"><label>Lokasi</label><input type="text" name="lokasi" value="<?= htmlspecialchars($row['lokasi']??'') ?>"></div>
                    <div class="form-group"><label>Tanggal Kegiatan</label><input type="date" name="tanggal_kegiatan" value="<?= htmlspecialchars($row['tanggal_kegiatan']??'') ?>"></div>
                    <div class="form-group"><label>Penyelenggara</label><input type="text" name="penyelenggara" value="<?= htmlspecialchars($row['penyelenggara']??'') ?>"></div>
                    <div class="form-group">
                        <label>Kelompok</label>
                        <select name="kelompok" required>
                            <option value="insitu" <?= ($row['kelompok']??'')==='insitu'?'selected':'' ?>>Konservasi In-Situ</option>
                            <option value="eksitu" <?= ($row['kelompok']??'')==='eksitu'?'selected':'' ?>>Konservasi Ex-Situ</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Gambar</label>
                        <?php if($is_edit&&!empty($row['gambar'])): ?><div><img src="/flona/admin/uploads/<?= $row['gambar'] ?>" style="max-height:80px;border-radius:6px;"><p style="font-size:12px;color:#777;">Kosongkan jika tidak ingin mengganti</p></div><?php endif; ?>
                        <input type="file" name="gambar" accept="image/*">
                    </div>
                    <div class="form-actions"><button type="submit" class="btn-primary">Simpan</button><a href="index.php?page=berita&tab=konservasi" class="btn-back">Batal</a></div>
                </form>
            </div>

        <?php elseif ($show_jenis_form): ?>
            <?php $is_edit=($_GET['action']==='edit_jenis_konservasi'); $row=$is_edit?$edit_data:[]; ?>
            <div class="form-container">
                <h3><?= $is_edit?'Edit':'Tambah' ?> Jenis Konservasi</h3>
                <form method="POST" enctype="multipart/form-data" action="index.php?page=berita&tab=konservasi&action=<?= $is_edit?'edit_jenis_konservasi&id='.$_GET['id']:'tambah_jenis_konservasi' ?>">
                    <div class="form-group"><label>Nama Jenis *</label><input type="text" name="nama" value="<?= htmlspecialchars($row['nama']??'') ?>" required placeholder="Contoh: Konservasi Insitu"></div>
                    <div class="form-group"><label>Deskripsi</label><textarea name="deskripsi" rows="4"><?= htmlspecialchars($row['deskripsi']??'') ?></textarea></div>
                    <div class="form-group"><label>Peran Penting Manusia <small style="color:#888;">(muncul di bawah deskripsi pada slide ini)</small></label><textarea name="peran_manusia" rows="3"><?= htmlspecialchars($row['peran_manusia']??'') ?></textarea></div>
                    <div class="form-group"><label>Urutan Tampil</label><input type="number" name="urutan" value="<?= $row['urutan']??0 ?>" min="0"></div>
                    <div class="form-group">
                        <label>Gambar</label>
                        <?php if($is_edit&&!empty($row['gambar'])): ?><div><img src="/flona/admin/uploads/<?= htmlspecialchars($row['gambar']) ?>" style="max-height:80px;border-radius:6px;"><p style="font-size:12px;color:#777;">Kosongkan jika tidak ingin mengganti</p></div><?php endif; ?>
                        <input type="file" name="gambar" accept="image/*">
                    </div>
                    <div class="form-actions"><button type="submit" class="btn-primary">Simpan</button><a href="index.php?page=berita&tab=konservasi" class="btn-back">Batal</a></div>
                </form>
            </div>

        <?php elseif ($show_k_header_form): ?>
            <?php $is_edit=($_GET['action']==='edit_k_header'); $row=$is_edit?$edit_data:[]; ?>
            <div class="form-container">
                <h3><?= $is_edit?'Edit':'Tambah' ?> Gambar Pengertian</h3>
                <form method="POST" enctype="multipart/form-data" action="index.php?page=berita&tab=konservasi&action=<?= $is_edit?'edit_k_header&id='.$_GET['id']:'tambah_k_header' ?>">
                    <div class="form-group">
                        <label>Gambar<?= $is_edit?'':' *' ?></label>
                        <?php if($is_edit&&!empty($row['gambar'])): ?><div><img src="/flona/admin/uploads/<?= htmlspecialchars($row['gambar']) ?>" style="max-height:100px;border-radius:6px;"><p style="font-size:12px;color:#777;">Kosongkan jika tidak ingin mengganti</p></div><?php endif; ?>
                        <input type="file" name="gambar" accept="image/*" <?= $is_edit?'':'required' ?>>
                        <small style="color:#888;display:block;margin-top:4px;">Rekomendasi: portrait/landscape, min 440px tinggi.</small>
                    </div>
                    <div class="form-group">
                        <label>Keterangan <span style="font-weight:400;color:#888;">(opsional)</span></label>
                        <input type="text" name="keterangan" value="<?= htmlspecialchars($row['keterangan']??'') ?>" placeholder="cth: Burung Merak di Taman Nasional">
                    </div>
                    <div class="form-group">
                        <label>Urutan</label>
                        <input type="number" name="urutan" value="<?= (int)($row['urutan']??0) ?>" min="0" style="max-width:120px;">
                        <small style="color:#888;display:block;margin-top:4px;">Angka kecil tampil lebih awal.</small>
                    </div>
                    <div class="form-actions"><button type="submit" class="btn-primary">Simpan</button><a href="index.php?page=berita&tab=konservasi" class="btn-back">Batal</a></div>
                </form>
            </div>

        <?php elseif ($show_k_tujuan_form): ?>
            <?php $is_edit=($_GET['action']==='edit_k_tujuan'); $row=$is_edit?$edit_data:[]; ?>
            <div class="form-container">
                <h3><?= $is_edit?'Edit':'Tambah' ?> Teks Tujuan</h3>
                <form method="POST" action="index.php?page=berita&tab=konservasi&action=<?= $is_edit?'edit_k_tujuan&id='.$_GET['id']:'tambah_k_tujuan' ?>">
                    <div class="form-group">
                        <label>Isi Tujuan *</label>
                        <textarea name="isi" required rows="4" placeholder="cth: Melindungi keanekaragaman hayati flora dan fauna Indonesia dari ancaman kepunahan."><?= htmlspecialchars($row['isi']??'') ?></textarea>
                        <small style="color:#888;display:block;margin-top:4px;">Satu kalimat atau paragraf pendek — ditampilkan sebagai satu slide.</small>
                    </div>
                    <div class="form-group">
                        <label>Urutan</label>
                        <input type="number" name="urutan" value="<?= (int)($row['urutan']??0) ?>" min="0" style="max-width:120px;">
                        <small style="color:#888;display:block;margin-top:4px;">Angka kecil tampil lebih awal.</small>
                    </div>
                    <div class="form-actions"><button type="submit" class="btn-primary">Simpan</button><a href="index.php?page=berita&tab=konservasi" class="btn-back">Batal</a></div>
                </form>
            </div>

        <?php endif; ?>
    </div>
    <div id="tab-fakta_unik" class="tab-content <?= $active_tab === 'fakta_unik' ? 'active' : '' ?>">
        <?php
        $show_hero_form  = in_array($_GET['action'] ?? '', ['tambah_hero','edit_hero']);
        $show_fakta_form = in_array($_GET['action'] ?? '', ['tambah_fakta_unik','edit_fakta_unik']);
        $show_fp_form    = in_array($_GET['action'] ?? '', ['tambah_fauna_peralihan','edit_fauna_peralihan']);
        $show_bn_form    = in_array($_GET['action'] ?? '', ['tambah_bunga_nasional','edit_bunga_nasional']);
        ?>

        <?php if (!$show_hero_form && !$show_fakta_form && !$show_fp_form && !$show_bn_form): ?>

            <!-- ===== SECTION HERO IMAGES ===== -->
            <div class="section-card">
                <div class="header" style="margin-top:0;">
                    <h2>Gambar Hero</h2>
                    <a href="index.php?page=berita&tab=hero_images&action=tambah_hero" class="btn-primary">+ Tambah Gambar Hero</a>
                </div>
                <p style="color:#888;font-size:13px;margin:-6px 0 15px;">Gambar berganti otomatis tiap 5 detik di bagian atas landingpage.</p>
                <div class="table-container">
                    <table>
                        <thead><tr><th>#</th><th>Preview</th><th>Judul / Teks Hero</th><th>Urutan</th><th>Aksi</th></tr></thead>
                        <tbody>
                            <?php if ($data_hero_images && $data_hero_images->num_rows > 0): $no=1; while ($row = $data_hero_images->fetch_assoc()): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?php if($row['gambar']): ?><img src="/flona/admin/uploads/<?= $row['gambar'] ?>" style="width:80px;height:50px;object-fit:cover;border-radius:4px;"><?php else: ?>-<?php endif; ?></td>
                                <td><?= htmlspecialchars($row['judul']) ?></td>
                                <td style="text-align:center;"><?= $row['urutan'] ?></td>
                                <td>
                                    <a href="index.php?page=berita&tab=hero_images&action=edit_hero&id=<?= $row['id'] ?>" class="btn-edit">Edit</a>
                                    <a href="index.php?page=berita&tab=hero_images&action=delete_hero&id=<?= $row['id'] ?>" class="btn-delete" onclick="return confirm('Yakin hapus gambar hero ini?')">Hapus</a>
                                </td>
                            </tr>
                            <?php endwhile; else: ?>
                            <tr><td colspan="5" style="text-align:center;padding:20px;color:#999;">Belum ada gambar hero.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- ===== SECTION FAKTA UNIK ===== -->
            <div class="section-card">
                <div class="header">
                    <h2>Fakta Unik</h2>
                    <a href="index.php?page=berita&tab=fakta_unik&action=tambah_fakta_unik" class="btn-primary">+ Tambah Fakta</a>
                </div>
                <!-- Top Bar -->
                <div class="dt-top-bar">
                    <div class="dt-top-left">
                        <span class="dt-label">Tampilkan</span>
                        <select class="dt-select" id="length-fakta" onchange="dtFakta.page.len(+this.value).draw()">
                            <option value="10">10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                        <span class="dt-label">data per halaman</span>
                    </div>
                    <div class="dt-top-right">
                        <span class="dt-label">🔍 Cari:</span>
                        <input type="text" class="dt-search-input" id="search-fakta" placeholder="Cari judul..." oninput="dtFakta.search(this.value).draw()">
                    </div>
                </div>
                <div class="table-container">
                    <table id="table-fakta" class="dt-main-table">
                        <thead><tr><th>#</th><th>Gambar</th><th>Judul</th><th>Deskripsi</th><th>Aksi</th></tr></thead>
                        <tbody>
                            <?php $no = 1; while ($row = $data_fakta_unik->fetch_assoc()): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?php if($row['gambar']): ?><img src="/flona/admin/uploads/<?= $row['gambar'] ?>" style="width:50px;height:40px;object-fit:cover;border-radius:6px;"><?php else: ?>-<?php endif; ?></td>
                                <td><?= htmlspecialchars($row['judul']) ?></td>
                                <td><?= htmlspecialchars(substr($row['deskripsi'], 0, 60)) ?>...</td>
                                <td>
                                    <a href="index.php?page=berita&tab=fakta_unik&action=edit_fakta_unik&id=<?= $row['id'] ?>" class="btn-edit">Edit</a>
                                    <a href="index.php?page=berita&tab=fakta_unik&action=delete&id=<?= $row['id'] ?>" class="btn-delete" onclick="return confirm('Yakin hapus?')">Hapus</a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <!-- FAUNA PERALIHAN -->
        <div class="section-card">
            <div class="header">
                <h2>Fauna Peralihan</h2>
                <a href="index.php?page=berita&tab=fakta_unik&action=tambah_fauna_peralihan" class="btn-primary">+ Tambah</a>
            </div>
            <p style="color:#888;font-size:13px;margin:-6px 0 15px;">Gambar berganti otomatis tiap 5 detik di bagian hero Fauna Peralihan</p>
            <div class="table-container">
                <table>
                    <thead><tr><th>#</th><th>Preview BG</th><th>Judul</th><th>Teks</th><th>Aksi</th></tr></thead>
                    <tbody>
                    <?php if (empty($fauna_peralihan_list)): ?>
                    <tr><td colspan="5" style="text-align:center;padding:20px;color:#999;">Belum ada data.</td></tr>
                    <?php else: $no=1; foreach ($fauna_peralihan_list as $fp): ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><?php if(!empty($fp['gambar_bg'])): ?><img src="/flona/admin/uploads/<?= htmlspecialchars($fp['gambar_bg']) ?>" style="width:80px;height:50px;object-fit:cover;border-radius:4px;"><?php else: ?>-<?php endif; ?></td>
                        <td><?= htmlspecialchars($fp['judul']) ?></td>
                        <td style="max-width:250px;"><?= htmlspecialchars(substr($fp['teks'],0,80)) ?>...</td>
                        <td>
                            <a href="index.php?page=berita&tab=fakta_unik&action=edit_fauna_peralihan&id=<?= $fp['id'] ?>" class="btn-edit">Edit</a>
                            <a href="index.php?page=berita&tab=fakta_unik&action=delete_fauna_peralihan&id=<?= $fp['id'] ?>" class="btn-delete" onclick="return confirm('Yakin hapus?')">Hapus</a>
                        </td>
                    </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- BUNGA NASIONAL -->
        <div class="section-card">
            <div class="header">
                <h2>3 Bunga Nasional</h2>
                <?php if (count($bunga_nasional_list) < 3): ?>
                <a href="index.php?page=berita&tab=fakta_unik&action=tambah_bunga_nasional" class="btn-primary">+ Tambah</a>
                <?php else: ?>
                <span style="color:#888;font-size:13px;">Maks. 3 data</span>
                <?php endif; ?>
            </div>
            <p style="color:#888;font-size:13px;margin:-6px 0 15px;">Ditampilkan sebagai 3 kartu bunga nasional di landingpage.</p>
            <div class="table-container">
                <table>
                    <thead><tr><th>#</th><th>Gambar</th><th>Nama</th><th>Nama Latin</th><th>Keterangan</th><th>Aksi</th></tr></thead>
                    <tbody>
                    <?php if (empty($bunga_nasional_list)): ?>
                    <tr><td colspan="6" style="text-align:center;padding:20px;color:#999;">Belum ada data bunga nasional.</td></tr>
                    <?php else: $no=1; foreach ($bunga_nasional_list as $bn): ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><?php if(!empty($bn['gambar'])): ?><img src="/flona/admin/uploads/<?= htmlspecialchars($bn['gambar']) ?>" style="width:50px;height:40px;object-fit:cover;border-radius:6px;"><?php else: ?>-<?php endif; ?></td>
                        <td><?= htmlspecialchars($bn['nama']) ?></td>
                        <td><i><?= htmlspecialchars($bn['nama_latin']??'-') ?></i></td>
                        <td><?= htmlspecialchars($bn['keterangan']??'-') ?></td>
                        <td>
                            <a href="index.php?page=berita&tab=fakta_unik&action=edit_bunga_nasional&id=<?= $bn['id'] ?>" class="btn-edit">Edit</a>
                            <a href="index.php?page=berita&tab=fakta_unik&action=delete_bunga_nasional&id=<?= $bn['id'] ?>" class="btn-delete" onclick="return confirm('Yakin hapus?')">Hapus</a>
                        </td>
                    </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <?php elseif ($show_hero_form): ?>
            <?php $is_edit = ($_GET['action'] ?? '') === 'edit_hero'; $row = $is_edit ? $edit_data : []; ?>
            <div class="form-container">
                <h3><?= $is_edit ? 'Edit' : 'Tambah' ?> Gambar Hero</h3>
                <form method="POST" enctype="multipart/form-data" action="index.php?page=berita&tab=hero_images&action=<?= $is_edit ? 'edit_hero&id='.$_GET['id'] : 'tambah_hero' ?>">
                    <div class="form-group"><label>Teks Judul Hero *</label><input type="text" name="judul" value="<?= htmlspecialchars($row['judul'] ?? '') ?>" required placeholder="Contoh: KEPULAUAN YANG UNIK & MEMILIKI KEANEKARAGAMAN HAYATI"></div>
                    <div class="form-group"><label>Urutan Tampil</label><input type="number" name="urutan" value="<?= $row['urutan'] ?? 0 ?>" min="0" style="max-width:100px;"><small style="display:block;color:#888;margin-top:4px;">Angka kecil = tampil lebih dulu</small></div>
                    <div class="form-group">
                        <label>Gambar Hero<?= $is_edit ? '' : ' *' ?></label>
                        <?php if($is_edit && !empty($row['gambar'])): ?><div style="margin-bottom:8px;"><img src="/flona/admin/uploads/<?= $row['gambar'] ?>" style="width:100%;max-height:160px;object-fit:cover;border-radius:6px;"><p style="font-size:12px;color:#777;">Kosongkan jika tidak ingin mengganti</p></div><?php endif; ?>
                        <input type="file" name="gambar" accept="image/*" <?= $is_edit ? '' : 'required' ?>>
                        <small style="color:#888;">Rekomendasi: landscape, min 1200×600px</small>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn-primary">Simpan</button>
                        <a href="index.php?page=berita&tab=hero_images" class="btn-back">Batal</a>
                    </div>
                </form>
            </div>

        <?php elseif ($show_fakta_form): ?>
            <?php $is_edit = ($_GET['action'] ?? '') === 'edit_fakta_unik'; $row = $is_edit ? $edit_data : []; ?>
            <div class="form-container">
                <h3><?= $is_edit ? 'Edit' : 'Tambah' ?> Fakta Unik</h3>
                <form method="POST" enctype="multipart/form-data" action="index.php?page=berita&tab=fakta_unik&action=<?= $is_edit ? 'edit_fakta_unik&id='.$_GET['id'] : 'tambah_fakta_unik' ?>">
                    <div class="form-group"><label>Judul</label><input type="text" name="judul" value="<?= htmlspecialchars($row['judul'] ?? '') ?>" required></div>
                    <div class="form-group"><label>Deskripsi</label><textarea name="deskripsi" required><?= htmlspecialchars($row['deskripsi'] ?? '') ?></textarea></div>
                    <div class="form-group">
                        <label>Gambar</label>
                        <?php if($is_edit && !empty($row['gambar'])): ?><div><img src="/flona/admin/uploads/<?= $row['gambar'] ?>"><p style="font-size:12px;color:#777;">Kosongkan jika tidak ingin mengganti</p></div><?php endif; ?>
                        <input type="file" name="gambar" accept="image/*" <?= $is_edit ? '' : 'required' ?>>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn-primary">Simpan</button>
                        <a href="index.php?page=berita&tab=fakta_unik" class="btn-back">Batal</a>
                    </div>
                </form>
            </div>
        <?php elseif ($show_fp_form): ?>
        <?php $is_edit = ($_GET['action']??'')==='edit_fauna_peralihan'; $row = $is_edit?$edit_data:[]; ?>
        <div class="form-container">
            <h3><?= $is_edit?'Edit':'Tambah' ?> Fauna Peralihan</h3>
            <form method="POST" enctype="multipart/form-data" action="index.php?page=berita&tab=fakta_unik&action=<?= $is_edit?'edit_fauna_peralihan&id='.$_GET['id']:'tambah_fauna_peralihan' ?>">
                <div class="form-group"><label>Judul *</label><input type="text" name="judul" value="<?= htmlspecialchars($row['judul']??'') ?>" required placeholder="FAUNA PERALIHAN"></div>
                <div class="form-group"><label>Teks *</label><textarea name="teks" required><?= htmlspecialchars($row['teks']??'') ?></textarea></div>
                <div class="form-group"><label>Gambar Background<?= $is_edit?'':' *' ?></label>
                    <?php if($is_edit && !empty($row['gambar_bg'])): ?><div><img src="/flona/admin/uploads/<?= htmlspecialchars($row['gambar_bg']) ?>" style="max-height:100px;border-radius:5px;margin-bottom:8px;"><p style="font-size:12px;color:#777;">Kosongkan jika tidak ingin mengganti</p></div><?php endif; ?>
                    <input type="file" name="gambar_bg" accept="image/*" <?= $is_edit?'':'required' ?>>
                    <small style="color:#888;">Rekomendasi: landscape, gelap/berwarna agar teks terbaca</small>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn-primary">Simpan</button>
                    <a href="index.php?page=berita&tab=fakta_unik" class="btn-back">Batal</a>
                </div>
            </form>
        </div>

        <?php elseif ($show_bn_form): ?>
        <?php $is_edit = ($_GET['action']??'')==='edit_bunga_nasional'; $row = $is_edit?$edit_data:[]; ?>
        <div class="form-container">
            <h3><?= $is_edit?'Edit':'Tambah' ?> Bunga Nasional</h3>
            <form method="POST" enctype="multipart/form-data" action="index.php?page=berita&tab=fakta_unik&action=<?= $is_edit?'edit_bunga_nasional&id='.$_GET['id']:'tambah_bunga_nasional' ?>">
                <div class="form-group"><label>Nama *</label><input type="text" name="nama" value="<?= htmlspecialchars($row['nama']??'') ?>" required placeholder="MELATI PUTIH"></div>
                <div class="form-group"><label>Nama Latin *</label><input type="text" name="nama_latin" value="<?= htmlspecialchars($row['nama_latin']??'') ?>" required placeholder="Jasminum sambac"></div>
                <div class="form-group"><label>Keterangan</label><input type="text" name="keterangan" value="<?= htmlspecialchars($row['keterangan']??'') ?>" placeholder="sebagai puspa bangsa"></div>
                <div class="form-group"><label>Gambar<?= $is_edit?'':' *' ?></label>
                    <?php if($is_edit && !empty($row['gambar'])): ?><div><img src="/flona/admin/uploads/<?= htmlspecialchars($row['gambar']) ?>" style="max-height:100px;border-radius:5px;margin-bottom:8px;"><p style="font-size:12px;color:#777;">Kosongkan jika tidak ingin mengganti</p></div><?php endif; ?>
                    <input type="file" name="gambar" accept="image/*" <?= $is_edit?'':'required' ?>>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn-primary">Simpan</button>
                    <a href="index.php?page=berita&tab=fakta_unik" class="btn-back">Batal</a>
                </div>
            </form>
        </div>
        <?php endif; ?>
    </div>
    <!-- ========== TAB TENTANG KAMI ========== -->
    <div id="tab-tentang_kami" class="tab-content <?= $active_tab === 'tentang_kami' ? 'active' : '' ?>">
        <div class="header">
            <h2>Kelola Halaman Tentang Kami</h2>
        </div>

        <!-- Preview Stats Otomatis -->
        <div class="stats-info-box">
            <strong>Statistik Otomatis — diambil langsung dari database</strong>
            <div class="stats-grid-preview">
                <div class="stat-preview-item">
                    <span class="num"><?= $stat_flora ?>+</span>
                    <span class="lbl">Spesies Flora</span>
                </div>
                <div class="stat-preview-item">
                    <span class="num"><?= $stat_fauna ?>+</span>
                    <span class="lbl">Spesies Fauna</span>
                </div>
                <div class="stat-preview-item">
                    <span class="num"><?= $stat_artikel ?>+</span>
                    <span class="lbl">Artikel Edukasi</span>
                </div>
                <div class="stat-preview-item">
                    <span class="num"><?= $stat_user ?>+</span>
                    <span class="lbl">Pengguna Aktif</span>
                </div>
            </div>
            <p class="note">* Angka ini otomatis bertambah setiap kali data baru ditambahkan. Tidak perlu diubah manual.</p>
        </div>

        <!-- Form Edit Konten -->
        <div class="form-container">
            <form method="POST" action="index.php?page=berita&tab=tentang_kami&action=edit_tentang_kami">

                <div class="form-section-title">Bagian Hero</div>
                <div class="form-group">
                    <label>Judul Utama</label>
                    <input type="text" name="hero_judul" value="<?= htmlspecialchars($data_tentang['hero_judul']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Deskripsi Singkat di Bawah Judul</label>
                    <textarea name="hero_deskripsi" rows="4"><?= htmlspecialchars($data_tentang['hero_deskripsi']) ?></textarea>
                </div>

                <div class="form-section-title">Visi & Misi</div>
                <div class="form-group">
                    <label>Visi Kami</label>
                    <textarea name="visi" rows="4"><?= htmlspecialchars($data_tentang['visi']) ?></textarea>
                </div>
                <div class="form-group">
                    <label>Misi Kami</label>
                    <textarea name="misi" rows="5"><?= htmlspecialchars($data_tentang['misi']) ?></textarea>
                </div>

                <div class="form-section-title">Bagian CTA (Bawah Halaman)</div>
                <div class="form-group">
                    <label>Judul CTA</label>
                    <input type="text" name="cta_judul" value="<?= htmlspecialchars($data_tentang['cta_judul']) ?>">
                </div>
                <div class="form-group">
                    <label>Deskripsi CTA</label>
                    <textarea name="cta_deskripsi" rows="3"><?= htmlspecialchars($data_tentang['cta_deskripsi']) ?></textarea>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>


    <!-- ========== TAB HERO IMAGES ========== -->
    <div id="tab-hero_images" class="tab-content <?= $active_tab === 'hero_images' ? 'active' : '' ?>">
        <?php if (!isset($_GET['action']) || !str_contains($_GET['action'] ?? '', 'hero')): ?>
            <div class="header">
                <h2>Kelola Gambar Hero</h2>
                <a href="index.php?page=berita&tab=hero_images&action=tambah_hero" class="btn-primary">+ Tambah Gambar Hero</a>
            </div>

            <div style="background:#fff8f6;border:1px solid #f0d5cc;border-left:4px solid #471407;border-radius:8px;padding:14px 18px;margin-bottom:20px;font-size:13px;color:#555;">
                Gambar hero akan tampil bergantian setiap <strong>5 detik</strong> di bagian atas landingpage. Urutan tampil ditentukan oleh kolom <strong>Urutan</strong> (angka kecil = tampil lebih dulu).
            </div>

            <div class="table-container">
                <table>
                    <thead>
                        <tr><th>#</th><th>Preview</th><th>Judul / Teks Hero</th><th>Urutan</th><th>Tanggal Upload</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        <?php if ($data_hero_images && $data_hero_images->num_rows > 0): ?>
                        <?php $no = 1; while ($row = $data_hero_images->fetch_assoc()): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td>
                                <?php if($row['gambar']): ?>
                                <img src="/flona/admin/uploads/<?= htmlspecialchars($row['gambar']) ?>"
                                     style="width:90px;height:55px;object-fit:cover;border-radius:4px;">
                                <?php else: ?>-<?php endif; ?>
                            </td>
                            <td style="max-width:300px;"><?= htmlspecialchars($row['judul']) ?></td>
                            <td style="text-align:center;">
                                <?= $row['urutan'] ?>
                            </td>
                            <td><?= date('d/m/Y', strtotime($row['created_at'])) ?></td>
                            <td>
                                <a href="index.php?page=berita&tab=hero_images&action=edit_hero&id=<?= $row['id'] ?>" class="btn-edit">Edit</a>
                                <a href="index.php?page=berita&tab=hero_images&action=delete_hero&id=<?= $row['id'] ?>"
                                   class="btn-delete" onclick="return confirm('Yakin hapus gambar hero ini?')">Hapus</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        <?php else: ?>
                        <tr><td colspan="6" style="text-align:center;padding:30px;color:#999;">Belum ada gambar hero. Klik "+ Tambah Gambar Hero" untuk mulai.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <?php
            $is_edit = isset($_GET['action']) && $_GET['action'] === 'edit_hero';
            $row = $is_edit ? $edit_data : [];
            ?>
            <div class="form-container">
                <h3><?= $is_edit ? 'Edit' : 'Tambah' ?> Gambar Hero</h3>
                <form method="POST" enctype="multipart/form-data"
                      action="index.php?page=berita&tab=hero_images&action=<?= $is_edit ? 'edit_hero&id='.$_GET['id'] : 'tambah_hero' ?>">
                    <div class="form-group">
                        <label>Teks Judul Hero *</label>
                        <input type="text" name="judul" value="<?= htmlspecialchars($row['judul'] ?? '') ?>" required
                               placeholder="Contoh: KEPULAUAN YANG UNIK & MEMILIKI KEANEKARAGAMAN HAYATI">
                    </div>
                    <div class="form-group">
                        <label>Urutan Tampil</label>
                        <input type="number" name="urutan" value="<?= $row['urutan'] ?? 0 ?>" min="0" style="max-width:120px;">
                        <small style="display:block;color:#888;margin-top:4px;">Angka lebih kecil = tampil lebih awal. Isi 0 untuk tampil pertama.</small>
                    </div>
                    <div class="form-group">
                        <label>Gambar Hero<?= $is_edit ? '' : ' *' ?></label>
                        <?php if ($is_edit && !empty($row['gambar'])): ?>
                        <div style="margin-bottom:10px;">
                            <img src="/flona/admin/uploads/<?= htmlspecialchars($row['gambar']) ?>"
                                 style="width:100%;max-height:180px;object-fit:cover;border-radius:6px;">
                            <p style="font-size:12px;color:#777;margin-top:4px;">Kosongkan jika tidak ingin mengganti gambar</p>
                        </div>
                        <?php endif; ?>
                        <input type="file" name="gambar" accept="image/*" <?= $is_edit ? '' : 'required' ?>>
                        <small style="display:block;color:#888;margin-top:4px;">Rekomendasi: gambar landscape (1200×600px ke atas) untuk tampilan terbaik</small>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn-primary">Simpan</button>
                        <a href="index.php?page=berita&tab=hero_images" class="btn-back">Batal</a>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </div>

    <!-- ========== TAB LANDINGPAGE ========== -->
    <div id="tab-landingpage" class="tab-content <?= $active_tab === 'landingpage' ? 'active' : '' ?>">
        <?php
        $show_fp_form = in_array($_GET['action']??'', ['tambah_fauna_peralihan','edit_fauna_peralihan']);
        $show_bn_form = in_array($_GET['action']??'', ['tambah_bunga_nasional','edit_bunga_nasional']);
        ?>

        <?php if (!$show_fp_form && !$show_bn_form): ?>

        <!-- FAUNA PERALIHAN -->
        <div class="section-card" style="margin-top:10px;">
            <div class="header">
                <h2>Fauna Peralihan</h2>
                <a href="index.php?page=berita&tab=landingpage&action=tambah_fauna_peralihan" class="btn-primary">+ Tambah</a>
            </div>
            <p style="color:#888;font-size:13px;margin:-6px 0 15px;">Semua data tampil sebagai <strong>slideshow otomatis</strong> (berganti tiap 5 detik) di section Fauna Peralihan landingpage. Tambah banyak data = banyak slide gambar.</p>
            <div class="table-container">
                <table>
                    <thead><tr><th>#</th><th>Preview BG</th><th>Judul</th><th>Teks</th><th>Aksi</th></tr></thead>
                    <tbody>
                    <?php if (empty($fauna_peralihan_list)): ?>
                    <tr><td colspan="5" style="text-align:center;padding:20px;color:#999;">Belum ada data.</td></tr>
                    <?php else: $no=1; foreach ($fauna_peralihan_list as $fp): ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><?php if(!empty($fp['gambar_bg'])): ?><img src="/flona/admin/uploads/<?= htmlspecialchars($fp['gambar_bg']) ?>" style="width:80px;height:50px;object-fit:cover;border-radius:4px;"><?php else: ?>-<?php endif; ?></td>
                        <td><?= htmlspecialchars($fp['judul']) ?></td>
                        <td style="max-width:250px;"><?= htmlspecialchars(substr($fp['teks'],0,80)) ?>...</td>
                        <td>
                            <a href="index.php?page=berita&tab=landingpage&action=edit_fauna_peralihan&id=<?= $fp['id'] ?>" class="btn-edit">Edit</a>
                            <a href="index.php?page=berita&tab=landingpage&action=delete_fauna_peralihan&id=<?= $fp['id'] ?>" class="btn-delete" onclick="return confirm('Yakin hapus?')">Hapus</a>
                        </td>
                    </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- BUNGA NASIONAL -->
        <div class="section-card">
            <div class="header">
                <h2>3 Bunga Nasional</h2>
                <?php if (count($bunga_nasional_list) < 3): ?>
                <a href="index.php?page=berita&tab=landingpage&action=tambah_bunga_nasional" class="btn-primary">+ Tambah</a>
                <?php else: ?>
                <span style="color:#888;font-size:13px;">Maks. 3 data</span>
                <?php endif; ?>
            </div>
            <p style="color:#888;font-size:13px;margin:-6px 0 15px;">Ditampilkan sebagai 3 kartu bunga nasional di landingpage. Diambil dari tabel <code>flora</code> dengan kategori <code>nasional</code>.</p>
            <div class="table-container">
                <table>
                    <thead><tr><th>#</th><th>Gambar</th><th>Nama</th><th>Nama Latin</th><th>Keterangan</th><th>Aksi</th></tr></thead>
                    <tbody>
                    <?php if (empty($bunga_nasional_list)): ?>
                    <tr><td colspan="6" style="text-align:center;padding:20px;color:#999;">Belum ada data bunga nasional.</td></tr>
                    <?php else: $no=1; foreach ($bunga_nasional_list as $bn): ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><?php if(!empty($bn['gambar'])): ?><img src="/flona/admin/uploads/<?= htmlspecialchars($bn['gambar']) ?>" style="width:50px;height:40px;object-fit:cover;border-radius:6px;"><?php else: ?>-<?php endif; ?></td>
                        <td><?= htmlspecialchars($bn['nama']) ?></td>
                        <td><i><?= htmlspecialchars($bn['nama_latin']??'-') ?></i></td>
                        <td><?= htmlspecialchars($bn['keterangan']??'-') ?></td>
                        <td>
                            <a href="index.php?page=berita&tab=landingpage&action=edit_bunga_nasional&id=<?= $bn['id'] ?>" class="btn-edit">Edit</a>
                            <a href="index.php?page=berita&tab=landingpage&action=delete_bunga_nasional&id=<?= $bn['id'] ?>" class="btn-delete" onclick="return confirm('Yakin hapus?')">Hapus</a>
                        </td>
                    </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <?php elseif ($show_fp_form): ?>
        <?php $is_edit = ($_GET['action']??'')==='edit_fauna_peralihan'; $row = $is_edit?$edit_data:[]; ?>
        <div class="form-container">
            <h3><?= $is_edit?'Edit':'Tambah' ?> Fauna Peralihan</h3>
            <form method="POST" enctype="multipart/form-data" action="index.php?page=berita&tab=landingpage&action=<?= $is_edit?'edit_fauna_peralihan&id='.$_GET['id']:'tambah_fauna_peralihan' ?>">
                <div class="form-group"><label>Judul *</label><input type="text" name="judul" value="<?= htmlspecialchars($row['judul']??'') ?>" required placeholder="FAUNA PERALIHAN"></div>
                <div class="form-group"><label>Teks *</label><textarea name="teks" required><?= htmlspecialchars($row['teks']??'') ?></textarea></div>
                <div class="form-group"><label>Gambar Background<?= $is_edit?'':' *' ?></label>
                    <?php if($is_edit && !empty($row['gambar_bg'])): ?><div><img src="/flona/admin/uploads/<?= htmlspecialchars($row['gambar_bg']) ?>" style="max-height:100px;border-radius:5px;margin-bottom:8px;"><p style="font-size:12px;color:#777;">Kosongkan jika tidak ingin mengganti</p></div><?php endif; ?>
                    <input type="file" name="gambar_bg" accept="image/*" <?= $is_edit?'':'required' ?>>
                    <small style="color:#888;">Rekomendasi: landscape, gelap/berwarna agar teks terbaca</small>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn-primary">Simpan</button>
                    <a href="index.php?page=berita&tab=landingpage" class="btn-back">Batal</a>
                </div>
            </form>
        </div>

        <?php elseif ($show_bn_form): ?>
        <?php $is_edit = ($_GET['action']??'')==='edit_bunga_nasional'; $row = $is_edit?$edit_data:[]; ?>
        <div class="form-container">
            <h3><?= $is_edit?'Edit':'Tambah' ?> Bunga Nasional</h3>
            <form method="POST" enctype="multipart/form-data" action="index.php?page=berita&tab=landingpage&action=<?= $is_edit?'edit_bunga_nasional&id='.$_GET['id']:'tambah_bunga_nasional' ?>">
                <div class="form-group"><label>Nama *</label><input type="text" name="nama" value="<?= htmlspecialchars($row['nama']??'') ?>" required placeholder="MELATI PUTIH"></div>
                <div class="form-group"><label>Nama Latin *</label><input type="text" name="nama_latin" value="<?= htmlspecialchars($row['nama_latin']??'') ?>" required placeholder="Jasminum sambac"></div>
                <div class="form-group"><label>Keterangan</label><input type="text" name="keterangan" value="<?= htmlspecialchars($row['keterangan']??'') ?>" placeholder="sebagai puspa bangsa"></div>
                <div class="form-group"><label>Gambar<?= $is_edit?'':' *' ?></label>
                    <?php if($is_edit && !empty($row['gambar'])): ?><div><img src="/flona/admin/uploads/<?= htmlspecialchars($row['gambar']) ?>" style="max-height:100px;border-radius:5px;margin-bottom:8px;"><p style="font-size:12px;color:#777;">Kosongkan jika tidak ingin mengganti</p></div><?php endif; ?>
                    <input type="file" name="gambar" accept="image/*" <?= $is_edit?'':'required' ?>>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn-primary">Simpan</button>
                    <a href="index.php?page=berita&tab=landingpage" class="btn-back">Batal</a>
                </div>
            </form>
        </div>
        <?php endif; ?>
    </div>

</div><!-- end .container -->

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

// Auto-trigger dari URL ?msg=
(function() {
    var params = new URLSearchParams(window.location.search);
    var msg    = params.get('msg');
    var detail = params.get('detail') || '';
    if (!msg) return;

    var msgs = {
        // flora
        'added':        'Data berhasil ditambahkan!',
        'updated':      'Data berhasil diupdate!',
        'deleted':      'Data berhasil dihapus!',
        'fh_added':     'Slide hero berhasil ditambahkan!',
        'fh_updated':   'Slide hero berhasil diupdate!',
        'fh_deleted':   'Slide hero berhasil dihapus!',
        // zona/kategori
        'zona_added':   'Zona baru berhasil ditambahkan!',
        'zona_updated': 'Zona berhasil diupdate!',
        'zona_deleted': 'Zona berhasil dihapus!',
        // hero images
        'hero_added':   'Gambar hero berhasil ditambahkan!',
        'hero_updated': 'Gambar hero berhasil diupdate!',
        'hero_deleted': 'Gambar hero berhasil dihapus!',
        // tentang kami
        'error':        '❌ Error: ' + detail,
    };

    var text = msgs[msg] || (+ msg);
    var type = msg === 'error' ? 'danger' : 'success';
    showNotif(text, type);

    // Bersihkan ?msg= dari URL tanpa reload
    params.delete('msg');
    params.delete('detail');
    var newUrl = window.location.pathname + (params.toString() ? '?' + params.toString() : '');
    history.replaceState(null, '', newUrl);
})();
</script>
<!-- jQuery + DataTables JS -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>

<script>
// Variabel global supaya bisa diakses dari onchange/oninput di HTML
var dtFlora, dtFauna, dtKonservasi, dtFakta;

$(document).ready(function() {

    // Konfigurasi dasar (tanpa toolbar bawaan DataTables)
    var base = {
        dom: 't<"dt-bottom-bar"ip>',   // hanya tabel + info + paginasi
        language: {
            info:         "Menampilkan _START_ - _END_ dari _TOTAL_ data",
            infoEmpty:    "Tidak ada data",
            infoFiltered: "(difilter dari _MAX_ total data)",
            paginate: {
                first:    "«",
                last:     "»",
                next:     "›",
                previous: "‹"
            },
            zeroRecords:  "Tidak ada data yang cocok",
            emptyTable:   "Belum ada data"
        },
        pageLength: 10,
        responsive: true,
        // Gambar (kolom 1) dan Aksi (kolom terakhir) tidak bisa disort
        columnDefs: [{ orderable: false, targets: [1, -1] }],
        // Nomor otomatis ikut halaman (halaman 2 mulai dari 11, dst)
        drawCallback: function() {
            var api   = this.api();
            var start = api.page.info().start;
            api.column(0, { search:'applied', order:'applied' }).nodes().each(function(cell, i) {
                cell.innerHTML = start + i + 1;
            });
        }
    };

    // ===== FLORA =====
    if ($('#table-flora').length) {
        dtFlora = $('#table-flora').DataTable($.extend(true, {}, base, {
            order: [[2, 'asc']]
        }));
    }

    // ===== FAUNA =====
    if ($('#table-fauna').length) {
        dtFauna = $('#table-fauna').DataTable($.extend(true, {}, base, {
            order: [[2, 'asc']]
        }));
    }

    // ===== KONSERVASI =====
    if ($('#table-konservasi').length) {
        dtKonservasi = $('#table-konservasi').DataTable($.extend(true, {}, base, {
            order: [[4, 'desc']],
            columnDefs: [{ orderable: false, targets: [1, -1] }]
        }));
    }

    // ===== FAKTA UNIK =====
    if ($('#table-fakta').length) {
        dtFakta = $('#table-fakta').DataTable($.extend(true, {}, base, {
            order: [[2, 'asc']],
            columnDefs: [{ orderable: false, targets: [1, 3, -1] }]
        }));
    }

});
</script>


<!-- ===== MODAL KONFIRMASI HAPUS KATEGORII ===== -->
<div id="modal-delete-confirm" style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.55);z-index:99999;align-items:center;justify-content:center;">
    <div style="background:#fff;border-radius:12px;padding:32px 28px 24px;max-width:440px;width:90%;box-shadow:0 8px 32px rgba(0,0,0,0.22);position:relative;">
        <div style="display:flex;align-items:center;gap:12px;margin-bottom:16px;">
            <div style="width:44px;height:44px;border-radius:50%;background:#fff3cd;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <svg width="24" height="24" fill="none" viewBox="0 0 24 24"><path d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" stroke="#e6a817" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </div>
            <h3 id="modal-delete-title" style="margin:0;font-size:17px;color:#1a1a1a;font-weight:700;"></h3>
        </div>
        <p id="modal-delete-message" style="margin:0 0 10px;font-size:14px;color:#444;line-height:1.6;"></p>
        <p style="margin:0 0 24px;font-size:13px;color:#dc3545;font-weight:600;">&#9888; Tindakan ini tidak dapat dibatalkan!</p>
        <div style="display:flex;gap:10px;justify-content:flex-end;">
            <button onclick="_closeDeleteConfirmModal()" style="padding:9px 20px;border:1px solid #ccc;background:#fff;color:#555;border-radius:6px;font-size:14px;cursor:pointer;font-weight:500;">Batal</button>
            <button id="modal-delete-confirm-btn" style="padding:9px 20px;background:#dc3545;color:#fff;border:none;border-radius:6px;font-size:14px;cursor:pointer;font-weight:600;">Ya, Hapus Semua</button>
        </div>
    </div>
</div>
<script>
var _deleteConfirmCallback = null;
function _showDeleteConfirmModal(opts) {
    var modal = document.getElementById('modal-delete-confirm');
    if (!modal) { console.error('modal-delete-confirm not found'); return; }
    document.getElementById('modal-delete-title').textContent = opts.title || 'Konfirmasi Hapus';
    document.getElementById('modal-delete-message').innerHTML = opts.message || '';
    _deleteConfirmCallback = opts.onConfirm || null;
    modal.style.display = 'flex';
    document.getElementById('modal-delete-confirm-btn').onclick = function() {
        var cb = _deleteConfirmCallback;
        _closeDeleteConfirmModal();
        if (cb) cb();
    };
}
function _closeDeleteConfirmModal() {
    var modal = document.getElementById('modal-delete-confirm');
    if (modal) modal.style.display = 'none';
    _deleteConfirmCallback = null;
}
document.addEventListener('DOMContentLoaded', function() {
    var modal = document.getElementById('modal-delete-confirm');
    if (modal) modal.addEventListener('click', function(e) {
        if (e.target === this) _closeDeleteConfirmModal();
    });
});
</script>
</body>
</html>