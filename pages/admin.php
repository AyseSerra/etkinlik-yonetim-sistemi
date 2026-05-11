<?php
/**
 * pages/admin.php — RBAC ile korunmuş admin paneli
 */

if (session_status() === PHP_SESSION_NONE) session_start();

require_once '../includes/auth.php';
require_once '../config/database.php';

// ── YETKİ KONTROLÜ: sadece admin ──
requireRole('admin');

$database = new Database();
$db       = $database->getConnection();

$stats = [];

$queries = [
    'etkinlik'  => 'SELECT COUNT(*) AS toplam FROM etkinlik',
    'katilimci' => 'SELECT COUNT(*) AS toplam FROM katilimci',
    'bilet'     => 'SELECT COUNT(*) AS toplam FROM bilet',
    'sponsor'   => 'SELECT COUNT(*) AS toplam FROM sponsor',
];

foreach ($queries as $key => $sql) {
    try {
        $stmt = $db->prepare($sql);
        $stmt->execute();
        $stats[$key] = $stmt->fetch(PDO::FETCH_ASSOC)['toplam'] ?? 0;
    } catch (Exception $e) {
        $stats[$key] = 'Hata';
    }
}

// Son etkinlikler
$stmt = $db->prepare("SELECT TOP 10 * FROM etkinlik ORDER BY etkinlik_tarihi DESC");
$stmt->execute();
$son_etkinlikler = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Kullanıcı rolleri dağılımı
$stmt = $db->prepare("
    SELECT ISNULL(r.role_label, 'Kullanıcı') AS rol, COUNT(*) AS sayi
    FROM   katilimci k
    LEFT JOIN roles r ON k.role_id = r.role_id
    GROUP BY r.role_label
");
$stmt->execute();
$rol_dagilimi = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'Admin Panel';
include_once '../includes/header.php';
?>

<div class="container-fluid">
    <h1><i class="fas fa-cogs"></i> Admin Panel</h1>

    <!-- İstatistik Kartları -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card text-white bg-primary">
                <div class="card-body">
                    <h5><i class="fas fa-calendar-alt"></i> Etkinlikler</h5>
                    <h2><?= $stats['etkinlik'] ?></h2>
                    <a href="manager-dashboard.php" class="text-white small">Yönet →</a>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-success">
                <div class="card-body">
                    <h5><i class="fas fa-users"></i> Katılımcılar</h5>
                    <h2><?= $stats['katilimci'] ?></h2>
                    <a href="kullanici-yonetimi.php" class="text-white small">Yönet →</a>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-warning">
                <div class="card-body">
                    <h5><i class="fas fa-ticket-alt"></i> Biletler</h5>
                    <h2><?= $stats['bilet'] ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-info">
                <div class="card-body">
                    <h5><i class="fas fa-handshake"></i> Sponsorlar</h5>
                    <h2><?= $stats['sponsor'] ?></h2>
                    <a href="sponsorlar.php" class="text-white small">Yönet →</a>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Son Etkinlikler -->
        <div class="col-md-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Son Etkinlikler</h5>
                    <a href="etkinlik-ekle.php" class="btn btn-sm btn-primary">
                        <i class="fas fa-plus"></i> Yeni
                    </a>
                </div>
                <div class="card-body p-0">
                    <table class="table table-hover mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th>Etkinlik</th>
                                <th>Tarih</th>
                                <th>Durum</th>
                                <th>İşlem</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($son_etkinlikler as $e): ?>
                            <tr>
                                <td><?= htmlspecialchars($e['etkinlik_adi']) ?></td>
                                <td><?= htmlspecialchars($e['etkinlik_tarihi']) ?></td>
                                <td>
                                    <span class="badge bg-<?= $e['etkinlik_durumu'] === 'Aktif' ? 'success' : 'secondary' ?>">
                                        <?= htmlspecialchars($e['etkinlik_durumu']) ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="etkinlik-duzenle.php?id=<?= (int)$e['etkinlik_id'] ?>"
                                       class="btn btn-xs btn-warning btn-sm">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Rol Dağılımı + Hızlı Linkler -->
        <div class="col-md-4">
            <div class="card mb-3">
                <div class="card-header"><h5 class="mb-0">Kullanıcı Rol Dağılımı</h5></div>
                <div class="card-body">
                    <?php foreach ($rol_dagilimi as $rd): ?>
                        <div class="d-flex justify-content-between mb-2">
                            <span><?= htmlspecialchars($rd['rol']) ?></span>
                            <span class="badge bg-primary"><?= (int)$rd['sayi'] ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h5 class="mb-0">Hızlı İşlemler</h5></div>
                <div class="list-group list-group-flush">
                    <a href="kullanici-yonetimi.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-users-cog"></i> Kullanıcı & Rol Yönetimi
                    </a>
                    <a href="etkinlik-ekle.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-calendar-plus"></i> Yeni Etkinlik
                    </a>
                    <a href="manager-dashboard.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-tasks"></i> Etkinlik Yönetimi
                    </a>
                    <a href="sponsorlar.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-handshake"></i> Sponsorlar
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once '../includes/footer.php'; ?>
