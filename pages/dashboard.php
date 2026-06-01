<?php
require_once 'C:/laragon/www/flona/admin/config/database.php';

// Hitung data untuk statistik
$total_user      = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'user'")->fetch_assoc()['total'];
$total_flora     = $conn->query("SELECT COUNT(*) as total FROM flora")->fetch_assoc()['total'];
$total_fauna     = $conn->query("SELECT COUNT(*) as total FROM fauna")->fetch_assoc()['total'];
$total_konservasi= $conn->query("SELECT COUNT(*) as total FROM konservasi")->fetch_assoc()['total'];
$total_saran     = $conn->query("SELECT COUNT(*) as total FROM saran")->fetch_assoc()['total'];
$avg_rating      = $conn->query("SELECT AVG(nilai) as avg FROM rating")->fetch_assoc()['avg'];
?>

<h2 style="margin-bottom:20px; color:#471407;">Dashboard</h2>

<!-- STATISTIK CARDS -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="number"><?= $total_user ?></div>
        <div class="label">Total User</div>
    </div>
    <div class="stat-card">
        <div class="number"><?= $total_flora ?></div>
        <div class="label">Data Flora</div>
    </div>
    <div class="stat-card">
        <div class="number"><?= $total_fauna ?></div>
        <div class="label">Data Fauna</div>
    </div>
    <div class="stat-card">
        <div class="number"><?= $total_konservasi ?></div>
        <div class="label">Data Konservasi</div>
    </div>
    <div class="stat-card">
        <div class="number"><?= $total_saran ?></div>
        <div class="label">Saran Masuk</div>
    </div>
    <div class="stat-card">
        <div class="number"><?= $avg_rating ? number_format($avg_rating, 1) : '0' ?>⭐</div>
        <div class="label">Rata-rata Rating</div>
    </div>
</div>

<!-- DATA USER TERBARU -->
<div class="table-container">
    <div class="table-header">
        <h3>👥 User Terbaru</h3>
        <a href="index.php?page=user" class="btn btn-primary">Lihat Semua</a>
    </div>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Nama</th>
                <th>Email</th>
                <th>Bergabung</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $users = $conn->query("SELECT * FROM users WHERE role = 'user' ORDER BY created_at DESC LIMIT 5");
            $no = 1;
            while ($row = $users->fetch_assoc()):
            ?>
            <tr>
                <td><?= $no++ ?></td>
                <td><?= htmlspecialchars($row['nama']) ?></td>
                <td><?= htmlspecialchars($row['email']) ?></td>
                <td><?= date('d M Y', strtotime($row['created_at'])) ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<!-- SARAN TERBARU -->
<div class="table-container">
    <div class="table-header">
        <h3>💬 Saran Terbaru</h3>
        <a href="index.php?page=saran" class="btn btn-primary">Lihat Semua</a>
    </div>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Email</th>
                <th>Pesan</th>
                <th>Tanggal</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $sarans = $conn->query("SELECT * FROM saran ORDER BY created_at DESC LIMIT 5");
            $no = 1;
            while ($row = $sarans->fetch_assoc()):
            ?>
            <tr>
                <td><?= $no++ ?></td>
                <td><?= htmlspecialchars($row['email']) ?></td>
                <td><?= htmlspecialchars(substr($row['pesan'], 0, 60)) ?>...</td>
                <td><?= date('d M Y', strtotime($row['created_at'])) ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>