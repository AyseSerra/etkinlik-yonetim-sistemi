<?php
/**
 * pages/kullanici-yonetimi.php
 * Admin: kullanıcılara rol atama / değiştirme + arama
 */

if (session_status() === PHP_SESSION_NONE) session_start();

require_once '../includes/auth.php';
require_once '../config/database.php';

requirePermission('user.manage', 'admin.php');

$database = new Database();
$db       = $database->getConnection();

$message = '';
$msgType = 'success';

// ── ROL GÜNCELLEME ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_role'])) {
    $target_id = (int)$_POST['katilimci_id'];
    $new_role  = trim($_POST['role_name']);

    $validRoles = ['manager', 'staff', 'user'];
    if (!in_array($new_role, $validRoles, true)) {
        $message = 'Geçersiz rol.';
        $msgType = 'danger';
    } else {
        try {
            $stmt = $db->prepare("
                UPDATE katilimci
                SET role_id = (SELECT role_id FROM roles WHERE role_name = ?)
                WHERE katilimci_id = ?
            ");
            $stmt->execute([$new_role, $target_id]);
            $message = 'Kullanıcı rolü güncellendi.';
        } catch (Exception $e) {
            $message = 'Hata: ' . $e->getMessage();
            $msgType = 'danger';
        }
    }
}

// ── ARAMA PARAMETRESİ ──
$arama = trim($_GET['arama'] ?? '');

// ── KULLANICI LİSTESİ (arama filtreli) ──
if ($arama !== '') {
    $aramaParam = '%' . $arama . '%';
    $stmt = $db->prepare("
        SELECT k.katilimci_id, k.adi, k.soyadi, k.email, k.telefon,
               ISNULL(r.role_name, 'user')       AS role_name,
               ISNULL(r.role_label, 'Kullanıcı') AS role_label
        FROM   katilimci k
        LEFT JOIN roles r ON k.role_id = r.role_id
        WHERE  k.adi    LIKE ?
            OR k.soyadi LIKE ?
            OR k.email  LIKE ?
            OR (k.adi + ' ' + k.soyadi) LIKE ?
        ORDER BY k.katilimci_id DESC
    ");
    $stmt->execute([$aramaParam, $aramaParam, $aramaParam, $aramaParam]);
} else {
    $stmt = $db->prepare("
        SELECT k.katilimci_id, k.adi, k.soyadi, k.email, k.telefon,
               ISNULL(r.role_name, 'user')       AS role_name,
               ISNULL(r.role_label, 'Kullanıcı') AS role_label
        FROM   katilimci k
        LEFT JOIN roles r ON k.role_id = r.role_id
        ORDER BY k.katilimci_id DESC
    ");
    $stmt->execute();
}
$kullanicilar = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Toplam kullanıcı sayısı
$stmtToplam = $db->prepare("SELECT COUNT(*) FROM katilimci");
$stmtToplam->execute();
$toplamKullanici = $stmtToplam->fetchColumn();

// Tüm roller
$stmt = $db->prepare('SELECT role_name, role_label FROM roles ORDER BY role_id');
$stmt->execute();
$roller = $stmt->fetchAll(PDO::FETCH_ASSOC);

$rolColors = ['admin' => 'danger', 'manager' => 'warning', 'staff' => 'info', 'user' => 'secondary'];
$rolTurkce = ['admin' => 'Sistem Yöneticisi', 'manager' => 'Yönetici', 'staff' => 'Personel', 'user' => 'Kullanıcı'];

$page_title = 'Kullanıcı & Rol Yönetimi';
include_once '../includes/header.php';
?>

<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1><i class="fas fa-users-cog"></i> Kullanıcı & Rol Yönetimi</h1>
        <a href="admin.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Admin Panel
        </a>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-<?= $msgType ?> alert-dismissible fade show">
            <?= htmlspecialchars($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Rol Açıklamaları -->
    <div class="row mb-4">
        <?php
        $rolAciklamalari = [
            'admin'   => ['label' => 'Sistem Yöneticisi', 'aciklama' => 'Tam yetki — tüm sayfalara erişir, her işlemi yapabilir.'],
            'manager' => ['label' => 'Yönetici',          'aciklama' => 'Kendi etkinliklerini oluşturur/düzenler, bilet & rapor görüntüler.'],
            'staff'   => ['label' => 'Personel',          'aciklama' => 'Sadece görüntüleme: etkinlik, bilet, sponsor.'],
            'user'    => ['label' => 'Kullanıcı',         'aciklama' => 'Standart katılımcı — sadece etkinlik listesi & bilet.'],
        ];
        foreach ($rolAciklamalari as $rName => $rol):
            $color = $rolColors[$rName] ?? 'secondary';
        ?>
        <div class="col-md-3 mb-2">
            <div class="card border-<?= $color ?>">
                <div class="card-body py-2">
                    <span class="badge bg-<?= $color ?> me-1"><?= $rol['label'] ?></span>
                    <small><?= $rol['aciklama'] ?></small>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Arama Formu -->
    <div class="card mb-3">
        <div class="card-body py-3">
            <form method="GET" class="row g-2 align-items-center">
                <div class="col-md-6">
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-search"></i></span>
                        <input type="text" name="arama" class="form-control"
                               placeholder="Ad, soyad veya e-posta ile ara..."
                               value="<?= htmlspecialchars($arama) ?>"
                               autofocus>
                    </div>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Ara
                    </button>
                    <?php if($arama !== ''): ?>
                        <a href="kullanici-yonetimi.php" class="btn btn-outline-secondary ms-1">
                            <i class="fas fa-times"></i> Temizle
                        </a>
                    <?php endif; ?>
                </div>
                <div class="col-auto ms-auto text-muted small">
                    <?php if($arama !== ''): ?>
                        <i class="fas fa-filter"></i>
                        <strong><?= count($kullanicilar) ?></strong> sonuç
                        / toplam <?= $toplamKullanici ?> kullanıcı
                    <?php else: ?>
                        Toplam <strong><?= $toplamKullanici ?></strong> kullanıcı
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Kullanıcı Tablosu -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">
                <i class="fas fa-list"></i>
                <?php if($arama !== ''): ?>
                    "<strong><?= htmlspecialchars($arama) ?></strong>" — <?= count($kullanicilar) ?> sonuç
                <?php else: ?>
                    Tüm Kullanıcılar (<?= count($kullanicilar) ?>)
                <?php endif; ?>
            </h5>
        </div>
        <div class="card-body p-0">

            <?php if(empty($kullanicilar)): ?>
                <div class="p-4 text-center text-muted">
                    <i class="fas fa-user-slash fa-2x mb-2 d-block"></i>
                    "<?= htmlspecialchars($arama) ?>" ile eşleşen kullanıcı bulunamadı.
                </div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>#</th>
                            <th>Ad Soyad</th>
                            <th>Email</th>
                            <th>Telefon</th>
                            <th>Mevcut Rol</th>
                            <th>Rol Değiştir</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($kullanicilar as $k):
                            $badgeColor = $rolColors[$k['role_name']] ?? 'secondary';
                            $rolAdi     = $rolTurkce[$k['role_name']] ?? $k['role_label'];
                            $adSoyad = htmlspecialchars($k['adi'] . ' ' . $k['soyadi']);
                            $email   = htmlspecialchars($k['email']);
                            // Arama terimini sarı ile vurgula
                            if ($arama !== '') {
                                $pattern = '/' . preg_quote(htmlspecialchars($arama), '/') . '/iu';
                                $adSoyad = preg_replace($pattern, '<mark>$0</mark>', $adSoyad);
                                $email   = preg_replace($pattern, '<mark>$0</mark>', $email);
                            }
                        ?>
                        <tr>
                            <td><?= (int)$k['katilimci_id'] ?></td>
                            <td><?= $adSoyad ?></td>
                            <td><?= $email ?></td>
                            <td><?= htmlspecialchars($k['telefon'] ?? '—') ?></td>
                            <td>
                                <span class="badge bg-<?= $badgeColor ?>">
                                    <?= $rolAdi ?>
                                </span>
                            </td>
                            <td>
                                <?php if($k['role_name'] === 'admin'): ?>
                                    <span class="text-muted small">
                                        <i class="fas fa-lock"></i> Değiştirilemez
                                    </span>
                                <?php else: ?>
                                <form method="POST"
                                      action="kullanici-yonetimi.php<?= $arama ? '?arama='.urlencode($arama) : '' ?>"
                                      class="d-flex gap-2 align-items-center">
                                    <input type="hidden" name="katilimci_id"
                                           value="<?= (int)$k['katilimci_id'] ?>">
                                    <select name="role_name" class="form-select form-select-sm"
                                            style="width:auto">
                                        <?php foreach ($roller as $r):
                                            if ($r['role_name'] === 'admin') continue; // Admin atanamaz
                                            $turkceAd = $rolTurkce[$r['role_name']] ?? $r['role_label'];
                                        ?>
                                            <option value="<?= htmlspecialchars($r['role_name']) ?>"
                                                <?= $r['role_name'] === $k['role_name'] ? 'selected' : '' ?>>
                                                <?= $turkceAd ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" name="update_role"
                                            class="btn btn-sm btn-primary"
                                            title="Rolü Kaydet">
                                        <i class="fas fa-save"></i>
                                    </button>
                                </form>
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
