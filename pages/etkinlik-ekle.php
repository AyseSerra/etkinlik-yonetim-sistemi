<?php
/**
 * pages/etkinlik-ekle.php — RBAC ile korunmuş
 *
 * DEĞİŞİKLİKLER:
 *  - requirePermission('event.create') ile korundu
 *  - Eklenen etkinliğe manager_id otomatik atanıyor
 *  - Admin ise manager seçebilir (dropdown)
 */

if (session_status() === PHP_SESSION_NONE) session_start();

require_once '../includes/auth.php';
require_once '../config/database.php';

// ── YETKİ KONTROLÜ ──
requirePermission('event.create', '../index.php');

$database = new Database();
$db       = $database->getConnection();

$error_message   = '';
$success_message = '';

// Admin ise mevcut manager listesini getir
$managers = [];
if (isAdmin()) {
    $stmt = $db->prepare("
        SELECT k.katilimci_id, k.adi + ' ' + k.soyadi AS tam_adi
        FROM   katilimci k
        JOIN   roles r ON k.role_id = r.role_id
        WHERE  r.role_name IN ('admin','manager')
        ORDER BY tam_adi
    ");
    $stmt->execute();
    $managers = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ── FORM İŞLEMİ ──
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $etkinlik_adi    = trim($_POST['etkinlik_adi']);
    $aciklama        = trim($_POST['aciklama']);
    $etkinlik_tarihi = $_POST['etkinlik_tarihi'];
    $etkinlik_turu   = trim($_POST['etkinlik_turu']);
    $bilet_ucreti    = (float)$_POST['bilet_ucreti'];
    $mekan_id        = !empty($_POST['mekan_id']) ? (int)$_POST['mekan_id'] : null;
    $etkinlik_durumu = $_POST['etkinlik_durumu'];

    // Manager_id: admin seçebilir, manager kendi id'si
    if (isAdmin() && !empty($_POST['manager_id'])) {
        $manager_id = (int)$_POST['manager_id'];
    } else {
        $manager_id = (int)$_SESSION['user_id'] ?: null;
    }

    if (empty($etkinlik_adi) || empty($etkinlik_tarihi) || empty($etkinlik_turu)) {
        $error_message = 'Lütfen zorunlu alanları doldurun.';
    } else {
        try {
            $query = "
                INSERT INTO etkinlik
                    (etkinlik_adi, aciklama, etkinlik_tarihi, etkinlik_turu,
                     bilet_ucreti, mekan_id, etkinlik_durumu, manager_id)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ";
            $stmt = $db->prepare($query);
            $stmt->execute([
                $etkinlik_adi, $aciklama, $etkinlik_tarihi, $etkinlik_turu,
                $bilet_ucreti, $mekan_id, $etkinlik_durumu, $manager_id,
            ]);

            $success_message = 'Etkinlik başarıyla eklendi!';
        } catch (Exception $e) {
            $error_message = 'Hata: ' . $e->getMessage();
        }
    }
}

// Mekan listesi
$stmt = $db->prepare('SELECT mekan_id, mekan_adi FROM mekan ORDER BY mekan_adi');
$stmt->execute();
$mekanlar = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'Yeni Etkinlik Ekle';
include_once '../includes/header.php';
?>

<div class="container-fluid">
    <h1><i class="fas fa-plus-circle"></i> Yeni Etkinlik Ekle</h1>

    <?php if ($error_message): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error_message) ?></div>
    <?php endif; ?>
    <?php if ($success_message): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success_message) ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">
            <form method="POST">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Etkinlik Adı <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="etkinlik_adi" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Etkinlik Türü <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="etkinlik_turu" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Açıklama</label>
                    <textarea class="form-control" name="aciklama" rows="3"></textarea>
                </div>

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Tarih <span class="text-danger">*</span></label>
                        <input type="datetime-local" class="form-control" name="etkinlik_tarihi" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Bilet Ücreti (₺)</label>
                        <input type="number" class="form-control" name="bilet_ucreti" step="0.01" min="0" value="0">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Durum</label>
                        <select class="form-select" name="etkinlik_durumu">
                            <option value="Aktif">Aktif</option>
                            <option value="Pasif">Pasif</option>
                            <option value="Tamamlandi">Tamamlandı</option>
                            <option value="Iptal">İptal</option>
                        </select>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Mekan</label>
                        <select class="form-select" name="mekan_id">
                            <option value="">-- Mekan seçin --</option>
                            <?php foreach ($mekanlar as $m): ?>
                                <option value="<?= (int)$m['mekan_id'] ?>">
                                    <?= htmlspecialchars($m['mekan_adi']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Manager seçimi: sadece admin görebilir -->
                    <?php if (isAdmin() && !empty($managers)): ?>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Sorumlu Manager</label>
                        <select class="form-select" name="manager_id">
                            <option value="">-- Atanmamış --</option>
                            <?php foreach ($managers as $mgr): ?>
                                <option value="<?= (int)$mgr['katilimci_id'] ?>">
                                    <?= htmlspecialchars($mgr['tam_adi']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php else: ?>
                        <!-- Manager etkinliği kendi üzerine alır -->
                        <input type="hidden" name="manager_id" value="<?= (int)$_SESSION['user_id'] ?>">
                    <?php endif; ?>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Kaydet
                    </button>
                    <a href="manager-dashboard.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Geri
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include_once '../includes/footer.php'; ?>
