<?php
$page_title = "Etkinlik Düzenle";
include_once '../includes/header.php';
include_once '../config/database.php';

// Admin kontrolü
if(!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    echo '<div class="alert alert-danger">Bu sayfaya erişim yetkiniz yok.</div>';
    include_once '../includes/footer.php';
    exit;
}

$database = new Database();
$db = $database->getConnection();

// Bağlantı kontrolü
if($db === null) {
    echo '<div class="alert alert-danger">Veritabanı bağlantısı kurulamadı.</div>';
    include_once '../includes/footer.php';
    exit;
}

// ID parametresini kontrol et
if(!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo '<div class="alert alert-danger">Geçersiz etkinlik ID\'si.</div>';
    echo '<a href="etkinlikler.php" class="btn btn-primary">Etkinlikler Listesi</a>';
    include_once '../includes/footer.php';
    exit;
}

$etkinlik_id = (int)$_GET['id'];
$etkinlik = null;
$mekanlar = [];
$success_message = '';
$error_message = '';

try {
    // Mevcut etkinlik bilgilerini getir
    $query = "SELECT * FROM etkinlik WHERE etkinlik_id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$etkinlik_id]);
    $etkinlik = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if(!$etkinlik) {
        throw new Exception("Etkinlik bulunamadı.");
    }
    
    // Mekan listesini getir
    $query = "SELECT * FROM mekan ORDER BY mekan_adi";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $mekanlar = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch(Exception $e) {
    echo '<div class="alert alert-danger">Hata: ' . $e->getMessage() . '</div>';
    echo '<a href="etkinlikler.php" class="btn btn-primary">Etkinlikler Listesi</a>';
    include_once '../includes/footer.php';
    exit;
}

// Form gönderildiğinde güncelleme işlemi
if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $etkinlik_adi = trim($_POST['etkinlik_adi'] ?? '');
    $etkinlik_tarihi = $_POST['etkinlik_tarihi'] ?? '';
    $mekan_id = !empty($_POST['mekan_id']) ? (int)$_POST['mekan_id'] : null;
    $etkinlik_turu = trim($_POST['etkinlik_turu'] ?? '');
    $aciklama = trim($_POST['aciklama'] ?? '');
    $bilet_ucreti = !empty($_POST['bilet_ucreti']) ? (float)$_POST['bilet_ucreti'] : null;
    $etkinlik_durumu = $_POST['etkinlik_durumu'] ?? 'aktif';
    
    // Validasyon
    $errors = [];
    
    if(empty($etkinlik_adi)) {
        $errors[] = "Etkinlik adı boş olamaz.";
    }
    
    if(empty($etkinlik_tarihi)) {
        $errors[] = "Etkinlik tarihi boş olamaz.";
    } else {
        // Tarih formatını kontrol et
        $date = DateTime::createFromFormat('Y-m-d\TH:i', $etkinlik_tarihi);
        if(!$date) {
            $errors[] = "Geçersiz tarih formatı.";
        }
    }
    
    if(empty($etkinlik_turu)) {
        $errors[] = "Etkinlik türü boş olamaz.";
    }
    
    if(empty($errors)) {
        try {
            $query = "UPDATE etkinlik SET 
                        etkinlik_adi = ?, 
                        etkinlik_tarihi = ?, 
                        mekan_id = ?, 
                        etkinlik_turu = ?, 
                        aciklama = ?, 
                        bilet_ucreti = ?, 
                        etkinlik_durumu = ?
                      WHERE etkinlik_id = ?";
            
            $stmt = $db->prepare($query);
            $result = $stmt->execute([
                $etkinlik_adi,
                $etkinlik_tarihi,
                $mekan_id,
                $etkinlik_turu,
                $aciklama,
                $bilet_ucreti,
                $etkinlik_durumu,
                $etkinlik_id
            ]);
            
            if($result) {
                $success_message = "Etkinlik başarıyla güncellendi!";
                
                // Güncellenmiş verileri tekrar getir
                $query = "SELECT * FROM etkinlik WHERE etkinlik_id = ?";
                $stmt = $db->prepare($query);
                $stmt->execute([$etkinlik_id]);
                $etkinlik = $stmt->fetch(PDO::FETCH_ASSOC);
            } else {
                $error_message = "Etkinlik güncellenirken bir hata oluştu.";
            }
            
        } catch(Exception $e) {
            $error_message = "Veritabanı hatası: " . $e->getMessage();
        }
    } else {
        $error_message = implode('<br>', $errors);
    }
}
?>

<div class="container-fluid">
    <!-- Breadcrumb -->
    <div class="row">
        <div class="col-md-12">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="../index.php">Ana Sayfa</a></li>
                    <li class="breadcrumb-item"><a href="etkinlikler.php">Etkinlikler</a></li>
                    <li class="breadcrumb-item"><a href="etkinlik-detay.php?id=<?php echo $etkinlik_id; ?>"><?php echo htmlspecialchars($etkinlik['etkinlik_adi']); ?></a></li>
                    <li class="breadcrumb-item active">Düzenle</li>
                </ol>
            </nav>
        </div>
    </div>

    <!-- Mesajlar -->
    <?php if($success_message): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php endif; ?>

    <?php if($error_message): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-md-8">
            <!-- Etkinlik Düzenleme Formu -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-edit"></i> Etkinlik Düzenle</h3>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="row">
                            <div class="col-md-12">
                                <div class="mb-3">
                                    <label for="etkinlik_adi" class="form-label">
                                        <i class="fas fa-tag"></i> Etkinlik Adı <span class="text-danger">*</span>
                                    </label>
                                    <input type="text" class="form-control" id="etkinlik_adi" name="etkinlik_adi" 
                                           value="<?php echo htmlspecialchars($etkinlik['etkinlik_adi']); ?>" required>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="etkinlik_tarihi" class="form-label">
                                        <i class="fas fa-calendar-alt"></i> Etkinlik Tarihi <span class="text-danger">*</span>
                                    </label>
                                    <input type="datetime-local" class="form-control" id="etkinlik_tarihi" name="etkinlik_tarihi" 
                                           value="<?php echo date('Y-m-d\TH:i', strtotime($etkinlik['etkinlik_tarihi'])); ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="mekan_id" class="form-label">
                                        <i class="fas fa-map-marker-alt"></i> Mekan
                                    </label>
                                    <select class="form-select" id="mekan_id" name="mekan_id">
                                        <option value="">Mekan Seçiniz</option>
                                        <?php foreach($mekanlar as $mekan): ?>
                                        <option value="<?php echo $mekan['mekan_id']; ?>" 
                                                <?php echo ($etkinlik['mekan_id'] == $mekan['mekan_id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($mekan['mekan_adi']); ?> 
                                            (Kapasite: <?php echo number_format($mekan['kapasite']); ?>)
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="etkinlik_turu" class="form-label">
                                        <i class="fas fa-list"></i> Etkinlik Türü <span class="text-danger">*</span>
                                    </label>
                                    <select class="form-select" id="etkinlik_turu" name="etkinlik_turu" required>
                                        <option value="">Tür Seçiniz</option>
                                        <option value="konser" <?php echo ($etkinlik['etkinlik_turu'] == 'konser') ? 'selected' : ''; ?>>Konser</option>
                                        <option value="tiyatro" <?php echo ($etkinlik['etkinlik_turu'] == 'tiyatro') ? 'selected' : ''; ?>>Tiyatro</option>
                                        <option value="seminer" <?php echo ($etkinlik['etkinlik_turu'] == 'seminer') ? 'selected' : ''; ?>>Seminer</option>
                                        <option value="konferans" <?php echo ($etkinlik['etkinlik_turu'] == 'konferans') ? 'selected' : ''; ?>>Konferans</option>
                                        <option value="workshop" <?php echo ($etkinlik['etkinlik_turu'] == 'workshop') ? 'selected' : ''; ?>>Workshop</option>
                                        <option value="sergi" <?php echo ($etkinlik['etkinlik_turu'] == 'sergi') ? 'selected' : ''; ?>>Sergi</option>
                                        <option value="spor" <?php echo ($etkinlik['etkinlik_turu'] == 'spor') ? 'selected' : ''; ?>>Spor</option>
                                        <option value="diğer" <?php echo ($etkinlik['etkinlik_turu'] == 'diğer') ? 'selected' : ''; ?>>Diğer</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="bilet_ucreti" class="form-label">
                                        <i class="fas fa-money-bill-wave"></i> Bilet Ücreti (TL)
                                    </label>
                                    <input type="number" class="form-control" id="bilet_ucreti" name="bilet_ucreti" 
                                           step="0.01" min="0" value="<?php echo $etkinlik['bilet_ucreti']; ?>">
                                    <div class="form-text">Ücretsiz etkinlikler için boş bırakın</div>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="etkinlik_durumu" class="form-label">
                                        <i class="fas fa-info-circle"></i> Etkinlik Durumu
                                    </label>
                                    <select class="form-select" id="etkinlik_durumu" name="etkinlik_durumu">
                                        <option value="aktif" <?php echo ($etkinlik['etkinlik_durumu'] == 'aktif') ? 'selected' : ''; ?>>Aktif</option>
                                        <option value="pasif" <?php echo ($etkinlik['etkinlik_durumu'] == 'pasif') ? 'selected' : ''; ?>>Pasif</option>
                                        <option value="iptal" <?php echo ($etkinlik['etkinlik_durumu'] == 'iptal') ? 'selected' : ''; ?>>İptal</option>
                                        <option value="tamamlandi" <?php echo ($etkinlik['etkinlik_durumu'] == 'tamamlandi') ? 'selected' : ''; ?>>Tamamlandı</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="aciklama" class="form-label">
                                <i class="fas fa-file-alt"></i> Açıklama
                            </label>
                            <textarea class="form-control" id="aciklama" name="aciklama" rows="4"><?php echo htmlspecialchars($etkinlik['aciklama']); ?></textarea>
                        </div>

                        <div class="d-flex justify-content-between">
                            <div>
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-save"></i> Güncelle
                                </button>
                                <a href="etkinlik-detay.php?id=<?php echo $etkinlik_id; ?>" class="btn btn-secondary">
                                    <i class="fas fa-times"></i> İptal
                                </a>
                            </div>
                            <div>
                                <a href="etkinlikler.php" class="btn btn-outline-primary">
                                    <i class="fas fa-list"></i> Etkinlik Listesi
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <!-- Mevcut Etkinlik Bilgileri -->
            <div class="card">
                <div class="card-header">
                    <h6><i class="fas fa-info-circle"></i> Mevcut Bilgiler</h6>
                </div>
                <div class="card-body">
                    <h6 class="text-primary"><?php echo htmlspecialchars($etkinlik['etkinlik_adi']); ?></h6>
                    <p class="text-muted mb-2">
                        <i class="fas fa-calendar"></i> 
                        <?php echo date('d F Y, H:i', strtotime($etkinlik['etkinlik_tarihi'])); ?>
                    </p>
                    <p class="text-muted mb-2">
                        <i class="fas fa-tag"></i> 
                        <?php echo ucfirst(htmlspecialchars($etkinlik['etkinlik_turu'])); ?>
                    </p>
                    <p class="text-muted mb-2">
                        <i class="fas fa-info-circle"></i> 
                        <span class="badge bg-<?php echo $etkinlik['etkinlik_durumu'] == 'aktif' ? 'success' : 'secondary'; ?>">
                            <?php echo ucfirst(htmlspecialchars($etkinlik['etkinlik_durumu'])); ?>
                        </span>
                    </p>
                    <?php if($etkinlik['bilet_ucreti']): ?>
                    <p class="text-muted mb-2">
                        <i class="fas fa-money-bill-wave"></i> 
                        <?php echo number_format($etkinlik['bilet_ucreti'], 2); ?> TL
                    </p>
                    <?php else: ?>
                    <p class="text-muted mb-2">
                        <i class="fas fa-gift"></i> Ücretsiz
                    </p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Yardım -->
            <div class="card mt-4">
                <div class="card-header">
                    <h6><i class="fas fa-question-circle"></i> Yardım</h6>
                </div>
                <div class="card-body">
                    <small class="text-muted">
                        <ul class="list-unstyled">
                            <li><i class="fas fa-star text-warning"></i> <strong>Zorunlu alanlar</strong> kırmızı yıldız (*) ile işaretlidir.</li>
                            <li><i class="fas fa-calendar text-info"></i> <strong>Tarih</strong> gelecekteki bir tarih olmalıdır.</li>
                            <li><i class="fas fa-map-marker-alt text-success"></i> <strong>Mekan</strong> seçimi isteğe bağlıdır.</li>
                            <li><i class="fas fa-money-bill-wave text-primary"></i> <strong>Bilet ücreti</strong> ücretsiz etkinlikler için boş bırakılabilir.</li>
                        </ul>
                    </small>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once '../includes/footer.php'; ?>