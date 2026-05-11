<?php
$page_title = "Katılımcı İşlemleri";
include_once '../includes/header.php';
include_once '../config/database.php';

// Giriş kontrolü
if(!isset($_SESSION['user_id'])) {
    $_SESSION['error_message'] = "Bu sayfayı görüntülemek için giriş yapmalısınız.";
    header("Location: login.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();

$etkinlik_id = isset($_GET['etkinlik_id']) ? (int)$_GET['etkinlik_id'] : 0;
$edit_id = isset($_GET['edit_id']) ? (int)$_GET['edit_id'] : 0;
$etkinlik = null;
$edit_katilimci = null;

// Etkinlik bilgisini getir
if($etkinlik_id > 0) {
    try {
        $query = "SELECT * FROM etkinlik WHERE etkinlik_id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$etkinlik_id]);
        $etkinlik = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch(Exception $e) {
        $_SESSION['error_message'] = "Etkinlik bilgisi alınamadı: " . $e->getMessage();
    }
}

// Düzenlenecek katılımcı bilgisini getir
if($edit_id > 0) {
    try {
        $query = "SELECT * FROM katilimci WHERE katilimci_id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$edit_id]);
        $edit_katilimci = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch(Exception $e) {
        $_SESSION['error_message'] = "Katılımcı bilgisi alınamadı: " . $e->getMessage();
    }
}

// Katılımcı silme işlemi
if(isset($_GET['delete_id'])) {
    $delete_id = (int)$_GET['delete_id'];
    try {
        $query = "DELETE FROM katilimci WHERE katilimci_id = ?";
        $stmt = $db->prepare($query);
        if($stmt->execute([$delete_id])) {
            $_SESSION['success_message'] = "Katılımcı başarıyla silindi.";
        } else {
            $_SESSION['error_message'] = "Katılımcı silinirken hata oluştu.";
        }
    } catch(Exception $e) {
        $_SESSION['error_message'] = "Hata: " . $e->getMessage();
    }
    header("Location: katilimci.php" . ($etkinlik_id ? "?etkinlik_id=".$etkinlik_id : ""));
    exit;
}

// Form gönderildi mi?
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $adi = trim($_POST['adi']);
    $soyadi = trim($_POST['soyadi']);
    $email = trim($_POST['email']);
    $telefon = trim($_POST['telefon']);
    $selected_etkinlik_id = (int)$_POST['etkinlik_id'];
    $katilimci_id = isset($_POST['katilimci_id']) ? (int)$_POST['katilimci_id'] : 0;
    
    // Validasyon
    if(empty($adi) || empty($soyadi) || empty($email) || $selected_etkinlik_id <= 0) {
        $_SESSION['error_message'] = "Lütfen tüm zorunlu alanları doldurun.";
    } else {
        try {
            if($katilimci_id > 0) {
                // Güncelleme işlemi
                $query = "UPDATE katilimci SET adi = ?, soyadi = ?, email = ?, telefon = ? WHERE katilimci_id = ?";
                $stmt = $db->prepare($query);
                if($stmt->execute([$adi, $soyadi, $email, $telefon, $katilimci_id])) {
                    $_SESSION['success_message'] = "Katılımcı bilgileri başarıyla güncellendi.";
                    header("Location: katilimci.php" . ($etkinlik_id ? "?etkinlik_id=".$etkinlik_id : ""));
                    exit;
                } else {
                    $_SESSION['error_message'] = "Güncelleme sırasında hata oluştu.";
                }
            } else {
                // Email kontrolü (sadece yeni ekleme için)
                $query = "SELECT katilimci_id FROM katilimci WHERE email = ?";
                $stmt = $db->prepare($query);
                $stmt->execute([$email]);
                
                if($stmt->fetch()) {
                    $_SESSION['error_message'] = "Bu email adresi ile zaten kayıt bulunuyor.";
                } else {
                    // Yeni katılımcı ekleme
                    $query = "INSERT INTO katilimci (adi, soyadi, email, telefon, kayit_tarihi) VALUES (?, ?, ?, ?, GETDATE())";
                    $stmt = $db->prepare($query);
                    if($stmt->execute([$adi, $soyadi, $email, $telefon])) {
                        $_SESSION['success_message'] = "Katılımcı başarıyla eklendi.";
                        header("Location: katilimci.php" . ($selected_etkinlik_id ? "?etkinlik_id=".$selected_etkinlik_id : ""));
                        exit;
                    } else {
                        $_SESSION['error_message'] = "Katılımcı eklenirken hata oluştu.";
                    }
                }
            }
        } catch(Exception $e) {
            $_SESSION['error_message'] = "Hata: " . $e->getMessage();
        }
    }
}

// Aktif etkinlikleri getir
try {
    $query = "SELECT * FROM etkinlik WHERE etkinlik_durumu = 'Aktif' ORDER BY etkinlik_tarihi";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $etkinlikler = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(Exception $e) {
    $etkinlikler = [];
    $_SESSION['error_message'] = "Etkinlikler yüklenemedi: " . $e->getMessage();
}

// Katılımcıları getir
try {
    $query = "SELECT k.*, e.etkinlik_adi 
              FROM katilimci k
              LEFT JOIN bilet b ON k.katilimci_id = b.katilimci_id
              LEFT JOIN etkinlik e ON b.etkinlik_id = e.etkinlik_id";
    
    if($etkinlik_id > 0) {
        $query .= " WHERE e.etkinlik_id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$etkinlik_id]);
    } else {
        $query .= " ORDER BY k.kayit_tarihi DESC";
        $stmt = $db->prepare($query);
        $stmt->execute();
    }
    
    $katilimcilar = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(Exception $e) {
    $katilimcilar = [];
}
?>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h4>
                    <i class="fas fa-<?php echo $edit_katilimci ? 'edit' : 'user-plus'; ?>"></i> 
                    <?php echo $edit_katilimci ? 'Katılımcı Düzenle' : 'Katılımcı Ekle'; ?>
                </h4>
                <?php if($etkinlik): ?>
                    <small class="text-muted">Etkinlik: <?php echo htmlspecialchars($etkinlik['etkinlik_adi']); ?></small>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <form method="POST">
                    <?php if($edit_katilimci): ?>
                        <input type="hidden" name="katilimci_id" value="<?php echo $edit_katilimci['katilimci_id']; ?>">
                    <?php endif; ?>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="adi" class="form-label">Ad *</label>
                                <input type="text" class="form-control" id="adi" name="adi" 
                                       value="<?php echo $edit_katilimci ? htmlspecialchars($edit_katilimci['adi']) : ''; ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="soyadi" class="form-label">Soyad *</label>
                                <input type="text" class="form-control" id="soyadi" name="soyadi" 
                                       value="<?php echo $edit_katilimci ? htmlspecialchars($edit_katilimci['soyadi']) : ''; ?>" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="email" class="form-label">Email *</label>
                        <input type="email" class="form-control" id="email" name="email" 
                               value="<?php echo $edit_katilimci ? htmlspecialchars($edit_katilimci['email']) : ''; ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="telefon" class="form-label">Telefon</label>
                        <input type="tel" class="form-control" id="telefon" name="telefon" 
                               value="<?php echo $edit_katilimci ? htmlspecialchars($edit_katilimci['telefon']) : ''; ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label for="etkinlik_id" class="form-label">Etkinlik *</label>
                        <select class="form-select" id="etkinlik_id" name="etkinlik_id" required>
                            <option value="">Etkinlik Seçin</option>
                            <?php foreach($etkinlikler as $etk): ?>
                                <option value="<?php echo $etk['etkinlik_id']; ?>" 
                                        <?php echo ($etkinlik_id == $etk['etkinlik_id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($etk['etkinlik_adi']); ?> - 
                                    <?php echo date('d.m.Y H:i', strtotime($etk['etkinlik_tarihi'])); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> <?php echo $edit_katilimci ? 'Güncelle' : 'Katılımcıyı Ekle'; ?>
                    </button>
                    
                    <?php if($edit_katilimci): ?>
                        <a href="katilimci.php<?php echo $etkinlik_id ? '?etkinlik_id='.$etkinlik_id : ''; ?>" class="btn btn-secondary">
                            <i class="fas fa-times"></i> İptal
                        </a>
                    <?php endif; ?>
                    
                    <a href="<?php echo $etkinlik ? 'etkinlik-detay.php?id='.$etkinlik_id : 'etkinlikler.php'; ?>" 
                       class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Geri Dön
                    </a>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h6><i class="fas fa-info-circle"></i> Bilgilendirme</h6>
            </div>
            <div class="card-body">
                <p><strong>Katılımcı İşlemleri:</strong></p>
                <ul class="list-unstyled">
                    <li><i class="fas fa-check text-success"></i> Ad ve soyad zorunludur</li>
                    <li><i class="fas fa-check text-success"></i> Email adresi benzersiz olmalıdır</li>
                    <li><i class="fas fa-check text-success"></i> Telefon opsiyoneldir</li>
                    <li><i class="fas fa-check text-success"></i> Etkinlik seçimi zorunludur</li>
                </ul>
            </div>
        </div>
        
        <?php if($etkinlik): ?>
        <div class="card mt-3">
            <div class="card-header">
                <h6><i class="fas fa-calendar"></i> Seçili Etkinlik</h6>
            </div>
            <div class="card-body">
                <h6><?php echo htmlspecialchars($etkinlik['etkinlik_adi']); ?></h6>
                <p class="mb-1">
                    <small><i class="fas fa-calendar"></i> <?php echo date('d.m.Y H:i', strtotime($etkinlik['etkinlik_tarihi'])); ?></small>
                </p>
                <p class="mb-0">
                    <small><i class="fas fa-info-circle"></i> <?php echo htmlspecialchars($etkinlik['etkinlik_durumu']); ?></small>
                </p>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Katılımcı Listesi -->
<div class="row mt-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-users"></i> 
                    <?php echo $etkinlik ? htmlspecialchars($etkinlik['etkinlik_adi']) . ' - ' : ''; ?>Katılımcı Listesi
                </h5>
            </div>
            <div class="card-body">
                <?php if(count($katilimcilar) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Ad Soyad</th>
                                    <th>Email</th>
                                    <th>Telefon</th>
                                    <?php if(!$etkinlik): ?>
                                        <th>Etkinlik</th>
                                    <?php endif; ?>
                                    <th>Kayıt Tarihi</th>
                                    <th>İşlemler</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($katilimcilar as $katilimci): ?>
                                <tr>
                                    <td><?php echo $katilimci['katilimci_id']; ?></td>
                                    <td><?php echo htmlspecialchars($katilimci['adi'] . ' ' . $katilimci['soyadi']); ?></td>
                                    <td><?php echo htmlspecialchars($katilimci['email']); ?></td>
                                    <td><?php echo htmlspecialchars($katilimci['telefon'] ?: '-'); ?></td>
                                    <?php if(!$etkinlik): ?>
                                        <td><?php echo htmlspecialchars($katilimci['etkinlik_adi'] ?: 'Belirsiz'); ?></td>
                                    <?php endif; ?>
                                    <td><?php echo date('d.m.Y H:i', strtotime($katilimci['kayit_tarihi'])); ?></td>
                                    <td>
                                        <a href="katilimci.php?edit_id=<?php echo $katilimci['katilimci_id']; ?><?php echo $etkinlik_id ? '&etkinlik_id='.$etkinlik_id : ''; ?>" 
                                           class="btn btn-sm btn-warning" title="Düzenle">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="katilimci.php?delete_id=<?php echo $katilimci['katilimci_id']; ?><?php echo $etkinlik_id ? '&etkinlik_id='.$etkinlik_id : ''; ?>" 
                                           class="btn btn-sm btn-danger" title="Sil"
                                           onclick="return confirm('Bu katılımcıyı silmek istediğinizden emin misiniz?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="fas fa-users fa-3x text-muted mb-3"></i>
                        <p class="text-muted">Henüz katılımcı bulunmuyor.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include_once '../includes/footer.php'; ?>