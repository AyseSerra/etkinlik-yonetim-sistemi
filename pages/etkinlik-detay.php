<?php
$page_title = "Etkinlik Detayı";
include_once '../includes/header.php';
include_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Bağlantı kontrolü
if($db === null) {
    echo '<div class="alert alert-danger">Veritabanı bağlantısı kurulamadı.</div>';
    include_once '../includes/footer.php';
    exit;
}

// Etkinlik silme işlemi
if(isset($_POST['delete_event']) && isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin') {
    $etkinlik_id_to_delete = (int)$_POST['etkinlik_id'];
    
    try {
        $db->beginTransaction();
        
        // Önce etkinlik_sponsoru tablosunu temizle
        $query = "DELETE FROM etkinlik_sponsoru WHERE etkinlik_id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$etkinlik_id_to_delete]);
        
        // Sonra biletleri sil (foreign key constraint için)
        $query = "DELETE FROM bilet WHERE etkinlik_id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$etkinlik_id_to_delete]);
        
        // Son olarak etkinliği sil
        $query = "DELETE FROM etkinlik WHERE etkinlik_id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$etkinlik_id_to_delete]);
        
        $db->commit();
        
        // Başarılı silme sonrası yönlendirme
        echo '<script>
            alert("Etkinlik başarıyla silindi!");
            window.location.href = "etkinlikler.php";
        </script>';
        exit;
        
    } catch(Exception $e) {
        $db->rollback();
        $delete_error = "Etkinlik silinirken hata oluştu: " . $e->getMessage();
    }
}

// ID parametresini kontrol et
if(!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo '<div class="alert alert-danger">Geçersiz etkinlik ID\'si.</div>';
    echo '<a href="../index.php" class="btn btn-primary">Ana Sayfaya Dön</a>';
    include_once '../includes/footer.php';
    exit;
}

$etkinlik_id = (int)$_GET['id'];
$etkinlik = null;
$mekan = null;
$katilimcilar = [];
$biletler = [];
$sponsorlar = [];

try {
    // Etkinlik bilgilerini getir (mekan bilgisi ile birlikte)
    $query = "SELECT e.*, m.mekan_adi, m.mekan_adresi, m.kapasite 
              FROM etkinlik e 
              LEFT JOIN mekan m ON e.mekan_id = m.mekan_id 
              WHERE e.etkinlik_id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$etkinlik_id]);
    $etkinlik = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if(!$etkinlik) {
        throw new Exception("Etkinlik bulunamadı.");
    }
    
    // Etkinliğin sponsorlarını getir
    $query = "SELECT s.*, es.etkinlik_sponsor_id 
              FROM sponsor s 
              INNER JOIN etkinlik_sponsoru es ON s.sponsor_id = es.sponsor_id 
              WHERE es.etkinlik_id = ?
              ORDER BY s.sponsor_adi";
    $stmt = $db->prepare($query);
    $stmt->execute([$etkinlik_id]);
    $sponsorlar = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Sadece admin için katılımcı ve bilet bilgilerini getir
    if(isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin') {
        // Etkinliğe katılan katılımcıları getir
        $query = "SELECT k.* FROM katilimci k 
                  INNER JOIN bilet b ON k.katilimci_id = b.katilimci_id 
                  WHERE b.etkinlik_id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$etkinlik_id]);
        $katilimcilar = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Etkinlik biletlerini getir
        $query = "SELECT b.*, k.adi, k.soyadi FROM bilet b 
                  LEFT JOIN katilimci k ON b.katilimci_id = k.katilimci_id 
                  WHERE b.etkinlik_id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$etkinlik_id]);
        $biletler = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        // Normal kullanıcılar için sadece katılımcı sayısını al (özet için)
        $query = "SELECT COUNT(DISTINCT k.katilimci_id) as katilimci_sayisi 
                  FROM katilimci k 
                  INNER JOIN bilet b ON k.katilimci_id = b.katilimci_id 
                  WHERE b.etkinlik_id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$etkinlik_id]);
        $katilimci_sayisi = $stmt->fetch(PDO::FETCH_ASSOC)['katilimci_sayisi'];
        
        // Bilet sayısını al
        $query = "SELECT COUNT(*) as bilet_sayisi FROM bilet WHERE etkinlik_id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$etkinlik_id]);
        $bilet_sayisi = $stmt->fetch(PDO::FETCH_ASSOC)['bilet_sayisi'];
    }
    
} catch(Exception $e) {
    echo '<div class="alert alert-danger">Hata: ' . $e->getMessage() . '</div>';
    echo '<a href="../index.php" class="btn btn-primary">Ana Sayfaya Dön</a>';
    include_once '../includes/footer.php';
    exit;
}
?>

<!-- Silme Onay Modalı -->
<div class="modal fade" id="deleteEventModal" tabindex="-1" aria-labelledby="deleteEventModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="deleteEventModalLabel">
                    <i class="fas fa-exclamation-triangle"></i> Etkinliği Sil
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-warning">
                    <strong>Dikkat!</strong> Bu işlem geri alınamaz.
                </div>
                <p><strong><?php echo htmlspecialchars($etkinlik['etkinlik_adi']); ?></strong> etkinliğini silmek istediğinizden emin misiniz?</p>
                
                <?php if(isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin' && (count($biletler) > 0 || count($katilimcilar) > 0)): ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> 
                    Bu etkinlikle ilişkili <strong><?php echo count($biletler); ?> bilet</strong> 
                    ve <strong><?php echo count($katilimcilar); ?> katılımcı</strong> kaydı da silinecektir.
                </div>
                <?php endif; ?>
                
                <p class="text-muted">Etkinlik bilgileri:</p>
                <ul class="list-unstyled">
                    <li><strong>Tarih:</strong> <?php echo date('d F Y, H:i', strtotime($etkinlik['etkinlik_tarihi'])); ?></li>
                    <?php if($etkinlik['mekan_adi']): ?>
                    <li><strong>Mekan:</strong> <?php echo htmlspecialchars($etkinlik['mekan_adi']); ?></li>
                    <?php endif; ?>
                    <li><strong>Durum:</strong> <?php echo ucfirst(htmlspecialchars($etkinlik['etkinlik_durumu'])); ?></li>
                </ul>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times"></i> İptal
                </button>
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="etkinlik_id" value="<?php echo $etkinlik_id; ?>">
                    <button type="submit" name="delete_event" class="btn btn-danger">
                        <i class="fas fa-trash"></i> Evet, Sil
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <!-- Hata mesajı gösterimi -->
    <?php if(isset($delete_error)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-circle"></i> <?php echo $delete_error; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-md-12">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="../index.php">Ana Sayfa</a></li>
                    <li class="breadcrumb-item"><a href="etkinlikler.php">Etkinlikler</a></li>
                    <li class="breadcrumb-item active"><?php echo htmlspecialchars($etkinlik['etkinlik_adi']); ?></li>
                </ol>
            </nav>
        </div>
    </div>
    
    <div class="row">
        <div class="col-md-8">
            <!-- Etkinlik Bilgileri -->
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3><i class="fas fa-calendar-alt"></i> Etkinlik Detayları</h3>
                    <?php if(isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin'): ?>
                    <div class="btn-group" role="group">
                        <a href="etkinlik-duzenle.php?id=<?php echo $etkinlik_id; ?>" class="btn btn-warning btn-sm">
                            <i class="fas fa-edit"></i> Düzenle
                        </a>
                        <button type="button" class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#deleteEventModal">
                            <i class="fas fa-trash"></i> Sil
                        </button>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <h2 class="card-title text-primary"><?php echo htmlspecialchars($etkinlik['etkinlik_adi']); ?></h2>
                    
                    <div class="row mt-3">
                        <div class="col-md-6">
                            <p><strong><i class="fas fa-calendar"></i> Tarih:</strong><br>
                               <?php echo date('d F Y, l', strtotime($etkinlik['etkinlik_tarihi'])); ?></p>
                        </div>
                        <div class="col-md-6">
                            <p><strong><i class="fas fa-clock"></i> Saat:</strong><br>
                               <?php echo date('H:i', strtotime($etkinlik['etkinlik_tarihi'])); ?></p>
                        </div>
                    </div>
                    
                    <?php if($etkinlik['mekan_adi']): ?>
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong><i class="fas fa-map-marker-alt"></i> Mekan:</strong><br>
                               <?php echo htmlspecialchars($etkinlik['mekan_adi']); ?></p>
                        </div>
                        <div class="col-md-6">
                            <p><strong><i class="fas fa-users"></i> Kapasite:</strong><br>
                               <?php echo number_format($etkinlik['kapasite']); ?> kişi</p>
                        </div>
                    </div>
                    
                    <?php if($etkinlik['mekan_adresi']): ?>
                    <p><strong><i class="fas fa-location-arrow"></i> Adres:</strong><br>
                       <?php echo htmlspecialchars($etkinlik['mekan_adresi']); ?></p>
                    <?php endif; ?>
                    <?php endif; ?>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong><i class="fas fa-info-circle"></i> Durum:</strong><br>
                               <span class="badge bg-<?php echo $etkinlik['etkinlik_durumu'] == 'aktif' ? 'success' : 'secondary'; ?>">
                                   <?php echo ucfirst(htmlspecialchars($etkinlik['etkinlik_durumu'])); ?>
                               </span></p>
                        </div>
                        <div class="col-md-6">
                            <p><strong><i class="fas fa-tag"></i> Tür:</strong><br>
                               <?php echo htmlspecialchars($etkinlik['etkinlik_turu']); ?></p>
                        </div>
                    </div>
                    
                    <?php if($etkinlik['bilet_ucreti']): ?>
                    <p><strong><i class="fas fa-money-bill-wave"></i> Bilet Ücreti:</strong><br>
                       <?php echo number_format($etkinlik['bilet_ucreti'], 2); ?> TL</p>
                    <?php endif; ?>
                    
                    <?php if($etkinlik['aciklama']): ?>
                    <div class="mt-4">
                        <h5><i class="fas fa-file-alt"></i> Açıklama</h5>
                        <p class="text-justify"><?php echo nl2br(htmlspecialchars($etkinlik['aciklama'])); ?></p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Sponsorlar -->
            <?php if(!empty($sponsorlar)): ?>
            <div class="card mt-4">
                <div class="card-header">
                    <h5><i class="fas fa-handshake"></i> Etkinlik Sponsorları (<?php echo count($sponsorlar); ?>)</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <?php foreach($sponsorlar as $sponsor): ?>
                        <div class="col-md-6 mb-3">
                            <div class="card border-light h-100">
                                <div class="card-body">
                                    <h6 class="card-title text-primary">
                                        <i class="fas fa-building"></i> <?php echo htmlspecialchars($sponsor['sponsor_adi']); ?>
                                    </h6>
                                    <p class="card-text">
                                        <strong>Tür:</strong> <?php echo htmlspecialchars($sponsor['sponsor_turu']); ?><br>
                                        <?php if($sponsor['iletisim']): ?>
                                        <strong>İletişim:</strong> <?php echo htmlspecialchars($sponsor['iletisim']); ?>
                                        <?php endif; ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Katılımcılar - Sadece Admin İçin -->
            <?php if(isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin' && !empty($katilimcilar)): ?>
            <div class="card mt-4">
                <div class="card-header">
                    <h5><i class="fas fa-users"></i> Katılımcılar (<?php echo count($katilimcilar); ?>)</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Ad Soyad</th>
                                    <th>Email</th>
                                    <th>Telefon</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($katilimcilar as $katilimci): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($katilimci['adi'] . ' ' . $katilimci['soyadi']); ?></td>
                                    <td><?php echo htmlspecialchars($katilimci['email']); ?></td>
                                    <td><?php echo htmlspecialchars($katilimci['telefon']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <div class="col-md-4">
            <!-- Özet Bilgiler -->
            <div class="card">
                <div class="card-header">
                    <h6><i class="fas fa-chart-pie"></i> Etkinlik Özeti</h6>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-6">
                            <h4 class="text-success">
                                <?php 
                                if(isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin') {
                                    echo count($katilimcilar); 
                                } else {
                                    echo $katilimci_sayisi;
                                }
                                ?>
                            </h4>
                            <small class="text-muted">Katılımcı</small>
                        </div>
                        <div class="col-6">
                            <h4 class="text-info">
                                <?php 
                                if(isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin') {
                                    echo count($biletler); 
                                } else {
                                    echo $bilet_sayisi;
                                }
                                ?>
                            </h4>
                            <small class="text-muted">Bilet</small>
                        </div>
                    </div>
                    
                    <?php if(!empty($sponsorlar)): ?>
                    <div class="row text-center mt-3">
                        <div class="col-12">
                            <h4 class="text-warning">
                                <?php echo count($sponsorlar); ?>
                            </h4>
                            <small class="text-muted">Sponsor</small>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if($etkinlik['kapasite']): ?>
                    <div class="mt-3">
                        <small class="text-muted">Doluluk Oranı</small>
                        <?php 
                        $katilimci_count = isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin' ? count($katilimcilar) : $katilimci_sayisi;
                        $doluluk = ($etkinlik['kapasite'] > 0) ? ($katilimci_count / $etkinlik['kapasite']) * 100 : 0;
                        ?>
                        <div class="progress">
                            <div class="progress-bar" role="progressbar" 
                                 style="width: <?php echo min($doluluk, 100); ?>%" 
                                 aria-valuenow="<?php echo $doluluk; ?>" 
                                 aria-valuemin="0" aria-valuemax="100">
                                <?php echo number_format($doluluk, 1); ?>%
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Hızlı İşlemler -->
            <div class="card mt-4">
                <div class="card-header">
                    <h6><i class="fas fa-bolt"></i> İşlemler</h6>
                </div>
                <div class="card-body">
                    <?php if(isset($_SESSION['user_id']) || isset($_SESSION['admin'])): ?>
                        <!-- Kullanıcı giriş yapmışsa bilet alabilir -->
                        <a href="bilet.php?etkinlik_id=<?php echo $etkinlik_id; ?>" 
                           class="btn btn-success btn-block mb-2">
                            <i class="fas fa-ticket-alt"></i> Bilet Al
                        </a>
                    <?php else: ?>
                        <!-- Giriş yapmamışsa login sayfasına yönlendir -->
                        <a href="login.php?redirect=bilet.php?etkinlik_id=<?php echo $etkinlik_id; ?>" 
                           class="btn btn-success btn-block mb-2">
                            <i class="fas fa-ticket-alt"></i> Bilet Al (Giriş Gerekli)
                        </a>
                    <?php endif; ?>
                    
                    <?php if(isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin'): ?>
                        <!-- Admin işlemleri -->
                        <a href="etkinlik-duzenle.php?id=<?php echo $etkinlik_id; ?>" 
                           class="btn btn-warning btn-block mb-2">
                            <i class="fas fa-edit"></i> Etkinliği Düzenle
                        </a>
                        <a href="katilimci.php?etkinlik_id=<?php echo $etkinlik_id; ?>" 
                           class="btn btn-primary btn-block mb-2">
                            <i class="fas fa-user-plus"></i> Katılımcı Ekle
                        </a>
                        <a href="bilet.php?etkinlik_id=<?php echo $etkinlik_id; ?>&admin=1" 
                           class="btn btn-info btn-block mb-2">
                            <i class="fas fa-cog"></i> Bilet Yönetimi
                        </a>
                        <a href="sponsor-islemleri.php?etkinlik_id=<?php echo $etkinlik_id; ?>" 
                           class="btn btn-secondary btn-block mb-2">
                            <i class="fas fa-handshake"></i> Sponsor Yönetimi
                        </a>
                        <!-- Etkinliği Kaldır Butonu -->
                        <button type="button" class="btn btn-danger btn-block mb-2" 
                                data-bs-toggle="modal" data-bs-target="#deleteEventModal">
                            <i class="fas fa-trash"></i> Etkinliği Kaldır
                        </button>
                    <?php endif; ?>
                    
                    <a href="etkinlikler.php" class="btn btn-outline-primary btn-block mb-2">
                        <i class="fas fa-list"></i> Tüm Etkinlikler
                    </a>
                    <a href="../index.php" class="btn btn-outline-secondary btn-block">
                        <i class="fas fa-home"></i> Ana Sayfa
                    </a>
                </div>
            </div>
            
            <!-- Bilet Listesi - Sadece Admin İçin -->
            <?php if(isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin' && !empty($biletler)): ?>
            <div class="card mt-4">
                <div class="card-header">
                    <h6><i class="fas fa-ticket-alt"></i> Bilet Listesi</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Bilet ID</th>
                                    <th>Katılımcı</th>
                                    <th>Durum</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach(array_slice($biletler, 0, 10) as $bilet): ?>
                                <tr>
                                    <td>#<?php echo $bilet['bilet_id']; ?></td>
                                    <td><?php echo htmlspecialchars($bilet['adi'] . ' ' . $bilet['soyadi']); ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo $bilet['bilet_durumu'] == 'gecerli' ? 'success' : 'secondary'; ?> badge-sm">
                                            <?php echo ucfirst($bilet['bilet_durumu']); ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        
                        <?php if(count($biletler) > 10): ?>
                        <p class="text-center text-muted">
                            <small>ve <?php echo count($biletler) - 10; ?> bilet daha...</small>
                        </p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include_once '../includes/footer.php'; ?>