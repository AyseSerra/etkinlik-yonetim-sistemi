<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
if(!isset($_SESSION['user_id']) && !isset($_SESSION['admin'])) {
    header('Location: login.php');
    exit;
}

$page_title = "Bilet İşlemleri";
include_once '../includes/header.php';
include_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

$message = '';
$etkinlik_id = isset($_GET['etkinlik_id']) ? (int)$_GET['etkinlik_id'] : 0;
$etkinlik = null;
$biletler = [];

// Etkinlik bilgilerini getir
if($etkinlik_id > 0) {
    try {
        $query = "SELECT e.*, m.mekan_adi, m.kapasite FROM etkinlik e 
                  LEFT JOIN mekan m ON e.mekan_id = m.mekan_id 
                  WHERE e.etkinlik_id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$etkinlik_id]);
        $etkinlik = $stmt->fetch(PDO::FETCH_ASSOC);
        if(!$etkinlik) {
            $message = '<div class="alert alert-danger">Etkinlik bulunamadı!</div>';
        }
    } catch(Exception $e) {
        $message = '<div class="alert alert-danger">Hata: ' . $e->getMessage() . '</div>';
    }
}

// Bilet satın alma işlemi
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['bilet_al'])) {
    $bilet_sayisi = (int)$_POST['bilet_sayisi'];
    $katilimci_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;

    if($bilet_sayisi <= 0) {
        $message = '<div class="alert alert-danger">Geçerli bir bilet sayısı giriniz!</div>';
    } else if(!$katilimci_id && !isset($_SESSION['admin'])) {
        $message = '<div class="alert alert-danger">Giriş yapmanız gerekiyor!</div>';
    } else {
        try {
            $db->beginTransaction();
            if(isset($_SESSION['admin']) && isset($_POST['katilimci_id'])) {
                $katilimci_id = (int)$_POST['katilimci_id'];
            }
            $mevcut_bilet = 0;
            if($etkinlik['kapasite'] > 0) {
                $query = "SELECT COUNT(*) as mevcut FROM bilet WHERE etkinlik_id = ? AND bilet_durumu = 'gecerli'";
                $stmt = $db->prepare($query);
                $stmt->execute([$etkinlik_id]);
                $mevcut_bilet = $stmt->fetch(PDO::FETCH_ASSOC)['mevcut'];
                if(($mevcut_bilet + $bilet_sayisi) > $etkinlik['kapasite']) {
                    throw new Exception('Yeterli kapasite yok! Kalan yer: ' . ($etkinlik['kapasite'] - $mevcut_bilet));
                }
            }
            for($i = 0; $i < $bilet_sayisi; $i++) {
                $koltuk_no = $mevcut_bilet + $i + 1;
                $query = "INSERT INTO bilet (etkinlik_id, katilimci_id, satin_alma_tarihi, koltuk_numarasi, bilet_durumu) 
                          VALUES (?, ?, GETDATE(), ?, 'gecerli')";
                $stmt = $db->prepare($query);
                $stmt->execute([$etkinlik_id, $katilimci_id, $koltuk_no]);
            }
            $db->commit();
            $message = '<div class="alert alert-success">' . $bilet_sayisi . ' adet bilet başarıyla alındı!</div>';
        } catch(Exception $e) {
            $db->rollBack();
            $message = '<div class="alert alert-danger">Hata: ' . $e->getMessage() . '</div>';
        }
    }
}

// Mevcut biletleri getir
if($etkinlik_id > 0) {
    try {
        $query = "SELECT b.*, k.adi, k.soyadi FROM bilet b 
                  LEFT JOIN katilimci k ON b.katilimci_id = k.katilimci_id 
                  WHERE b.etkinlik_id = ? ORDER BY b.satin_alma_tarihi DESC";
        $stmt = $db->prepare($query);
        $stmt->execute([$etkinlik_id]);
        $biletler = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(Exception $e) {
        $message .= '<div class="alert alert-warning">Biletler yüklenirken hata: ' . $e->getMessage() . '</div>';
    }
}

// Admin ise tüm katılımcıları getir
$katilimcilar = [];
if(isset($_SESSION['admin'])) {
    try {
        $query = "SELECT * FROM katilimci ORDER BY adi, soyadi";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $katilimcilar = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(Exception $e) {}
}

// Etkinlik seçilmemişse tüm etkinlikleri getir
$tumEtkinlikler = [];
if($etkinlik_id === 0) {
    try {
        $query = "SELECT e.etkinlik_id, e.etkinlik_adi, e.etkinlik_tarihi, e.etkinlik_turu,
                         e.bilet_ucreti, e.etkinlik_durumu, m.mekan_adi, m.kapasite,
                         (SELECT COUNT(*) FROM bilet b 
                          WHERE b.etkinlik_id = e.etkinlik_id 
                          AND b.bilet_durumu = 'gecerli') AS satilan_bilet
                  FROM etkinlik e
                  LEFT JOIN mekan m ON e.mekan_id = m.mekan_id
                  ORDER BY e.etkinlik_tarihi DESC";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $tumEtkinlikler = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(Exception $e) {
        $message = '<div class="alert alert-danger">Etkinlikler yüklenirken hata: ' . $e->getMessage() . '</div>';
    }
}
?>

<div class="container-fluid">

    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../index.php">Ana Sayfa</a></li>
            <?php if($etkinlik): ?>
                <li class="breadcrumb-item"><a href="bilet.php">Bilet İşlemleri</a></li>
                <li class="breadcrumb-item active"><?= htmlspecialchars($etkinlik['etkinlik_adi']) ?></li>
            <?php else: ?>
                <li class="breadcrumb-item active">Bilet İşlemleri</li>
            <?php endif; ?>
        </ol>
    </nav>

    <?= $message ?>

    <?php if($etkinlik): ?>
    <!-- ── ETKİNLİK SEÇİLDİ: Bilet işlem ekranı ── -->
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-ticket-alt"></i>
                        <?= isset($_SESSION['admin']) ? 'Bilet Yönetimi' : 'Bilet Satın Al' ?>
                    </h5>
                </div>
                <div class="card-body">
                    <h6 class="text-primary"><?= htmlspecialchars($etkinlik['etkinlik_adi']) ?></h6>
                    <p class="text-muted">
                        <i class="fas fa-calendar"></i> <?= date('d F Y, H:i', strtotime($etkinlik['etkinlik_tarihi'])) ?>
                        <?php if($etkinlik['mekan_adi']): ?>
                            <br><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($etkinlik['mekan_adi']) ?>
                        <?php endif; ?>
                        <?php if($etkinlik['bilet_ucreti']): ?>
                            <br><i class="fas fa-money-bill-wave"></i> <?= number_format($etkinlik['bilet_ucreti'], 2) ?> TL
                        <?php endif; ?>
                    </p>
                    <form method="POST" class="mt-3">
                        <?php if(isset($_SESSION['admin']) && !empty($katilimcilar)): ?>
                        <div class="mb-3">
                            <label class="form-label">Katılımcı Seçin</label>
                            <select name="katilimci_id" class="form-select" required>
                                <option value="">Katılımcı seçiniz...</option>
                                <?php foreach($katilimcilar as $k): ?>
                                <option value="<?= $k['katilimci_id'] ?>">
                                    <?= htmlspecialchars($k['adi'] . ' ' . $k['soyadi'] . ' (' . $k['email'] . ')') ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endif; ?>
                        <div class="mb-3">
                            <label class="form-label">Bilet Sayısı</label>
                            <input type="number" name="bilet_sayisi" class="form-control"
                                   min="1" max="10" value="1" required>
                        </div>
                        <button type="submit" name="bilet_al" class="btn btn-success">
                            <i class="fas fa-shopping-cart"></i>
                            <?= isset($_SESSION['admin']) ? 'Bilet Oluştur' : 'Bilet Al' ?>
                        </button>
                        <a href="bilet.php" class="btn btn-outline-secondary ms-2">
                            <i class="fas fa-arrow-left"></i> Etkinlik Listesine Dön
                        </a>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h6><i class="fas fa-info-circle"></i> Etkinlik Bilgileri</h6>
                </div>
                <div class="card-body">
                    <?php if($etkinlik['kapasite']): ?>
                    <div class="row text-center mb-3">
                        <div class="col-6">
                            <h5 class="text-success"><?= count($biletler) ?></h5>
                            <small class="text-muted">Satılan</small>
                        </div>
                        <div class="col-6">
                            <h5 class="text-info"><?= $etkinlik['kapasite'] ?></h5>
                            <small class="text-muted">Kapasite</small>
                        </div>
                    </div>
                    <?php $doluluk = ($etkinlik['kapasite'] > 0) ? (count($biletler) / $etkinlik['kapasite']) * 100 : 0; ?>
                    <div class="mb-3">
                        <small class="text-muted">Doluluk Oranı</small>
                        <div class="progress">
                            <div class="progress-bar bg-<?= $doluluk > 80 ? 'danger' : ($doluluk > 50 ? 'warning' : 'success') ?>"
                                 role="progressbar" style="width: <?= min($doluluk, 100) ?>%">
                                <?= number_format($doluluk, 1) ?>%
                            </div>
                        </div>
                        <small class="text-muted">
                            Kalan: <?= max(0, $etkinlik['kapasite'] - count($biletler)) ?> yer
                        </small>
                    </div>
                    <?php endif; ?>
                    <div class="d-grid gap-2">
                        <a href="etkinlik-detay.php?id=<?= $etkinlik_id ?>" class="btn btn-outline-primary btn-sm">
                            <i class="fas fa-eye"></i> Etkinlik Detayı
                        </a>
                        <?php if(isset($_SESSION['admin'])): ?>
                        <a href="katilimci.php?etkinlik_id=<?= $etkinlik_id ?>" class="btn btn-outline-success btn-sm">
                            <i class="fas fa-user-plus"></i> Yeni Katılımcı Ekle
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bilet Listesi -->
    <?php if(!empty($biletler)): ?>
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-list"></i> Satılan Biletler (<?= count($biletler) ?>)</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Bilet ID</th>
                                    <th>Katılımcı</th>
                                    <th>Koltuk No</th>
                                    <th>Satın Alma Tarihi</th>
                                    <th>Durum</th>
                                    <?php if(isset($_SESSION['admin'])): ?><th>İşlemler</th><?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($biletler as $bilet): ?>
                                <tr>
                                    <td>#<?= $bilet['bilet_id'] ?></td>
                                    <td><?= htmlspecialchars($bilet['adi'] . ' ' . $bilet['soyadi']) ?></td>
                                    <td><?= $bilet['koltuk_numarasi'] ?></td>
                                    <td><?= date('d.m.Y H:i', strtotime($bilet['satin_alma_tarihi'])) ?></td>
                                    <td>
                                        <span class="badge bg-<?= $bilet['bilet_durumu'] == 'gecerli' ? 'success' : 'secondary' ?>">
                                            <?= ucfirst($bilet['bilet_durumu']) ?>
                                        </span>
                                    </td>
                                    <?php if(isset($_SESSION['admin'])): ?>
                                    <td>
                                        <button class="btn btn-sm btn-outline-danger"
                                                onclick="iptalBilet(<?= $bilet['bilet_id'] ?>)">
                                            <i class="fas fa-times"></i> İptal
                                        </button>
                                    </td>
                                    <?php endif; ?>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php else: ?>
    <!-- ── ETKİNLİK SEÇİLMEDİ: Etkinlik listesi ── -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h3><i class="fas fa-ticket-alt"></i> Bilet İşlemleri</h3>
            <p class="text-muted mb-0">Bilet işlemi yapmak istediğiniz etkinliği seçin.</p>
        </div>
    </div>

    <!-- Arama -->
    <div class="card mb-3">
        <div class="card-body py-2">
            <input type="text" id="etkinlikAra" class="form-control"
                   placeholder="&#128269;  Etkinlik adı veya tür ile ara...">
        </div>
    </div>

    <?php if(empty($tumEtkinlikler)): ?>
        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i> Henüz hiç etkinlik eklenmemiş.
        </div>
    <?php else: ?>
    <div class="row" id="etkinlikListesi">
        <?php foreach($tumEtkinlikler as $e):
            $kapasite  = (int)($e['kapasite'] ?? 0);
            $satilan   = (int)($e['satilan_bilet'] ?? 0);
            $kalan     = $kapasite > 0 ? $kapasite - $satilan : null;
            $doluluk   = ($kapasite > 0) ? ($satilan / $kapasite) * 100 : 0;
            $durumRenk = $e['etkinlik_durumu'] === 'Aktif' ? 'success' : 'secondary';
        ?>
        <div class="col-md-4 mb-3 etkinlik-kart"
             data-ad="<?= strtolower(htmlspecialchars($e['etkinlik_adi'])) ?>"
             data-tur="<?= strtolower(htmlspecialchars($e['etkinlik_turu'] ?? '')) ?>">
            <div class="card h-100 shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span class="fw-bold text-truncate" style="max-width:75%">
                        <?= htmlspecialchars($e['etkinlik_adi']) ?>
                    </span>
                    <span class="badge bg-<?= $durumRenk ?>">
                        <?= htmlspecialchars($e['etkinlik_durumu']) ?>
                    </span>
                </div>
                <div class="card-body">
                    <p class="mb-1 text-muted small">
                        <i class="fas fa-calendar"></i>
                        <?= date('d.m.Y H:i', strtotime($e['etkinlik_tarihi'])) ?>
                    </p>
                    <?php if($e['mekan_adi']): ?>
                    <p class="mb-1 text-muted small">
                        <i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($e['mekan_adi']) ?>
                    </p>
                    <?php endif; ?>
                    <p class="mb-2 text-muted small">
                        <i class="fas fa-tag"></i> <?= htmlspecialchars($e['etkinlik_turu'] ?? '—') ?>
                    </p>

                    <?php if($kapasite > 0): ?>
                    <div class="mb-2">
                        <div class="d-flex justify-content-between small text-muted mb-1">
                            <span>Doluluk</span>
                            <span><?= $satilan ?> / <?= $kapasite ?> kişi</span>
                        </div>
                        <div class="progress" style="height:6px">
                            <div class="progress-bar bg-<?= $doluluk > 80 ? 'danger' : ($doluluk > 50 ? 'warning' : 'success') ?>"
                                 style="width:<?= min($doluluk,100) ?>%"></div>
                        </div>
                        <small class="text-muted">Kalan: <?= $kalan ?> yer</small>
                    </div>
                    <?php endif; ?>

                    <p class="mb-0 fw-bold text-primary">
                        <?php if((float)$e['bilet_ucreti'] > 0): ?>
                            <i class="fas fa-money-bill-wave"></i>
                            <?= number_format((float)$e['bilet_ucreti'], 2) ?> TL
                        <?php else: ?>
                            <span class="text-success"><i class="fas fa-gift"></i> Ücretsiz</span>
                        <?php endif; ?>
                    </p>
                </div>
                <div class="card-footer bg-transparent">
                    <a href="bilet.php?etkinlik_id=<?= (int)$e['etkinlik_id'] ?>"
                       class="btn btn-primary w-100 <?= $e['etkinlik_durumu'] !== 'Aktif' ? 'disabled' : '' ?>">
                        <i class="fas fa-ticket-alt"></i> Bilet İşlemi Yap
                    </a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <div id="aramaBosMesaj" class="alert alert-warning d-none">
        <i class="fas fa-search"></i> Arama kriterinize uygun etkinlik bulunamadı.
    </div>
    <?php endif; ?>
    <?php endif; ?>
</div>

<script>
document.getElementById('etkinlikAra')?.addEventListener('input', function() {
    const aranan = this.value.toLowerCase().trim();
    const kartlar = document.querySelectorAll('.etkinlik-kart');
    let gorunen = 0;
    kartlar.forEach(k => {
        const eslesme = (k.dataset.ad || '').includes(aranan) || (k.dataset.tur || '').includes(aranan);
        k.style.display = eslesme ? '' : 'none';
        if(eslesme) gorunen++;
    });
    const bos = document.getElementById('aramaBosMesaj');
    if(bos) bos.classList.toggle('d-none', gorunen > 0);
});
</script>

<?php if(isset($_SESSION['admin'])): ?>
<script>
function iptalBilet(biletId) {
    if(confirm('Bu bileti iptal etmek istediğinizden emin misiniz?')) {
        fetch('bilet-iptal.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'bilet_id=' + biletId
        })
        .then(r => r.json())
        .then(data => { if(data.success) location.reload(); else alert('Hata: ' + data.message); })
        .catch(() => alert('Bir hata oluştu!'));
    }
}
</script>
<?php endif; ?>

<?php include_once '../includes/footer.php'; ?>
