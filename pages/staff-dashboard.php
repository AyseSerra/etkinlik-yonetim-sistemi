<?php
/**
 * pages/staff-dashboard.php
 * Staff rolü — sadece görüntüleme, düzenleme yok
 */

if (session_status() === PHP_SESSION_NONE) session_start();

require_once '../includes/auth.php';
require_once '../config/database.php';

// Staff, manager veya admin girebilir
requireRole(['admin', 'manager', 'staff']);

$database = new Database();
$db       = $database->getConnection();

// Tüm aktif etkinlikleri listele (düzenleme yok)
$query = "
    SELECT e.etkinlik_id, e.etkinlik_adi, e.etkinlik_tarihi,
           e.etkinlik_turu, e.etkinlik_durumu, e.bilet_ucreti,
           m.mekan_adi
    FROM   etkinlik e
    LEFT JOIN mekan m ON e.mekan_id = m.mekan_id
    ORDER BY e.etkinlik_tarihi DESC
";
$stmt = $db->prepare($query);
$stmt->execute();
$etkinlikler = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'Personel Paneli';
include_once '../includes/header.php';
?>

<div class="container-fluid">
    <h1><i class="fas fa-user-tie"></i> Personel Paneli</h1>
    <p class="text-muted">Yalnızca görüntüleme yetkisine sahipsiniz.</p>

    <!-- Yetki bilgi kutusu -->
    <div class="alert alert-info">
        <i class="fas fa-info-circle"></i>
        <strong>Staff yetkisi:</strong>
        Etkinlikleri görüntüleyebilir, bilet durumlarını takip edebilirsiniz.
        Düzenleme için yöneticinize başvurun.
    </div>

    <div class="card">
        <div class="card-header">
            <h5 class="mb-0"><i class="fas fa-calendar-alt"></i> Etkinlikler</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>Etkinlik Adı</th>
                            <th>Tarih</th>
                            <th>Tür</th>
                            <th>Mekan</th>
                            <th>Ücret</th>
                            <th>Durum</th>
                            <th>Detay</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($etkinlikler as $e): ?>
                        <tr>
                            <td><?= htmlspecialchars($e['etkinlik_adi']) ?></td>
                            <td><?= htmlspecialchars($e['etkinlik_tarihi']) ?></td>
                            <td><?= htmlspecialchars($e['etkinlik_turu']) ?></td>
                            <td><?= htmlspecialchars($e['mekan_adi'] ?? '—') ?></td>
                            <td><?= number_format((float)$e['bilet_ucreti'], 2, ',', '.') ?> ₺</td>
                            <td>
                                <span class="badge bg-<?= $e['etkinlik_durumu'] === 'Aktif' ? 'success' : 'secondary' ?>">
                                    <?= htmlspecialchars($e['etkinlik_durumu']) ?>
                                </span>
                            </td>
                            <td>
                                <!-- Staff sadece görüntüleyebilir -->
                                <a href="etkinlik-detay.php?id=<?= (int)$e['etkinlik_id'] ?>"
                                   class="btn btn-sm btn-info">
                                    <i class="fas fa-eye"></i> Görüntüle
                                </a>
                                <!-- Düzenle butonu görünmez (canDo kontrolü) -->
                                <?php if (canDo('event.edit')): ?>
                                    <a href="etkinlik-duzenle.php?id=<?= (int)$e['etkinlik_id'] ?>"
                                       class="btn btn-sm btn-warning">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include_once '../includes/footer.php'; ?>
