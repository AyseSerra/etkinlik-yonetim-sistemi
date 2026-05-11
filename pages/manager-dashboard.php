<?php
/**
 * pages/manager-dashboard.php
 * Manager rolü için dashboard — sadece kendi etkinlikleri
 */

if (session_status() === PHP_SESSION_NONE) session_start();

require_once '../includes/auth.php';
require_once '../config/database.php';

// ── YETKİ KONTROLÜ: sadece admin veya manager girebilir ──
requireRole(['admin', 'manager']);

$database = new Database();
$db       = $database->getConnection();

$currentUserId = (int)$_SESSION['user_id'];
$role          = currentRole();

// ── ETKİNLİKLERİ ÇEK ──
// Admin: tüm etkinlikler | Manager: sadece kendi etkinlikleri
if ($role === 'admin') {
    $query = "
        SELECT e.*, m.mekan_adi,
               k.adi + ' ' + k.soyadi AS manager_adi
        FROM   etkinlik e
        LEFT JOIN mekan m    ON e.mekan_id   = m.mekan_id
        LEFT JOIN katilimci k ON e.manager_id = k.katilimci_id
        ORDER BY e.etkinlik_tarihi DESC
    ";
    $stmt = $db->prepare($query);
    $stmt->execute();
} else {
    // Manager: sadece kendi etkinlikleri (manager_id = mevcut user)
    $query = "
        SELECT e.*, m.mekan_adi,
               ? AS manager_adi
        FROM   etkinlik e
        LEFT JOIN mekan m ON e.mekan_id = m.mekan_id
        WHERE  e.manager_id = ?
        ORDER BY e.etkinlik_tarihi DESC
    ";
    $stmt = $db->prepare($query);
    $stmt->execute([$_SESSION['user_name'], $currentUserId]);
}
$etkinlikler = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ── İSTATİSTİKLER ──
$statsQuery = ($role === 'admin')
    ? "SELECT COUNT(*) AS toplam_etkinlik,
              SUM(CASE WHEN etkinlik_durumu = 'Aktif' THEN 1 ELSE 0 END) AS aktif,
              SUM(CASE WHEN etkinlik_durumu = 'Tamamlandi' THEN 1 ELSE 0 END) AS tamamlandi
       FROM etkinlik"
    : "SELECT COUNT(*) AS toplam_etkinlik,
              SUM(CASE WHEN etkinlik_durumu = 'Aktif' THEN 1 ELSE 0 END) AS aktif,
              SUM(CASE WHEN etkinlik_durumu = 'Tamamlandi' THEN 1 ELSE 0 END) AS tamamlandi
       FROM etkinlik WHERE manager_id = ?";

$statsStmt = $db->prepare($statsQuery);
($role === 'admin') ? $statsStmt->execute() : $statsStmt->execute([$currentUserId]);
$stats = $statsStmt->fetch(PDO::FETCH_ASSOC);

$page_title = ($role === 'admin') ? 'Admin — Etkinlik Yönetimi' : 'Manager Dashboard';
include_once '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-12">
            <h1>
                <i class="fas fa-tasks"></i>
                <?= ($role === 'admin') ? 'Tüm Etkinlikler' : 'Etkinliklerim' ?>
            </h1>
            <p class="text-muted">
                <?php if ($role === 'manager'): ?>
                    Sadece size atanmış etkinlikler listeleniyor.
                <?php else: ?>
                    Sistemdeki tüm etkinlikler görüntüleniyor.
                <?php endif; ?>
            </p>
        </div>
    </div>

    <!-- İstatistik kartları -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card text-white bg-primary">
                <div class="card-body">
                    <h5><i class="fas fa-calendar-alt"></i> Toplam Etkinlik</h5>
                    <h2><?= (int)($stats['toplam_etkinlik'] ?? 0) ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-white bg-success">
                <div class="card-body">
                    <h5><i class="fas fa-check-circle"></i> Aktif</h5>
                    <h2><?= (int)($stats['aktif'] ?? 0) ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-white bg-secondary">
                <div class="card-body">
                    <h5><i class="fas fa-flag-checkered"></i> Tamamlanan</h5>
                    <h2><?= (int)($stats['tamamlandi'] ?? 0) ?></h2>
                </div>
            </div>
        </div>
    </div>

    <!-- Etkinlik tablosu -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="fas fa-list"></i> Etkinlik Listesi</h5>
            <?php if (canDo('event.create')): ?>
                <a href="etkinlik-ekle.php" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus"></i> Yeni Etkinlik
                </a>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <?php if (empty($etkinlikler)): ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i>
                    <?= ($role === 'manager') ? 'Henüz size atanmış bir etkinlik yok.' : 'Hiç etkinlik bulunamadı.' ?>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover table-striped">
                        <thead class="table-dark">
                            <tr>
                                <th>#</th>
                                <th>Etkinlik Adı</th>
                                <th>Tarih</th>
                                <th>Mekan</th>
                                <th>Durum</th>
                                <?php if ($role === 'admin'): ?><th>Manager</th><?php endif; ?>
                                <th>İşlemler</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($etkinlikler as $e): ?>
                            <tr>
                                <td><?= (int)$e['etkinlik_id'] ?></td>
                                <td><?= htmlspecialchars($e['etkinlik_adi']) ?></td>
                                <td><?= htmlspecialchars($e['etkinlik_tarihi']) ?></td>
                                <td><?= htmlspecialchars($e['mekan_adi'] ?? '—') ?></td>
                                <td>
                                    <span class="badge bg-<?= $e['etkinlik_durumu'] === 'Aktif' ? 'success' : 'secondary' ?>">
                                        <?= htmlspecialchars($e['etkinlik_durumu']) ?>
                                    </span>
                                </td>
                                <?php if ($role === 'admin'): ?>
                                    <td><?= htmlspecialchars($e['manager_adi'] ?? 'Atanmamış') ?></td>
                                <?php endif; ?>
                                <td>
                                    <!-- Görüntüle: herkes görebilir -->
                                    <a href="etkinlik-detay.php?id=<?= (int)$e['etkinlik_id'] ?>"
                                       class="btn btn-sm btn-info">
                                        <i class="fas fa-eye"></i>
                                    </a>

                                    <!-- Düzenle: admin veya kendi etkinliği -->
                                    <?php if (canDo('event.edit') && isAdminOrOwner($e['manager_id'] ?? null)): ?>
                                        <a href="etkinlik-duzenle.php?id=<?= (int)$e['etkinlik_id'] ?>"
                                           class="btn btn-sm btn-warning">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                    <?php endif; ?>

                                    <!-- Sil: sadece admin -->
                                    <?php if (canDo('event.delete')): ?>
                                        <a href="etkinlik-sil.php?id=<?= (int)$e['etkinlik_id'] ?>"
                                           class="btn btn-sm btn-danger"
                                           onclick="return confirm('Bu etkinliği silmek istediğinizden emin misiniz?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include_once '../includes/footer.php'; ?>
