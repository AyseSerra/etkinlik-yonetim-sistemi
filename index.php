<?php
$page_title = "Ana Sayfa";
include_once 'includes/header.php';
include_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

// Bağlantı kontrolü
if($db === null) {
    echo '<div class="alert alert-danger">Veritabanı bağlantısı kurulamadı. Lütfen daha sonra tekrar deneyin.</div>';
    include_once 'includes/footer.php';
    exit;
}

$etkinlikler = [];
try {
    // Son etkinlikleri getir - mekan bilgisi ile birlikte JOIN kullanarak
    $query = "SELECT TOP 5 e.*, m.mekan_adi, m.mekan_adresi 
              FROM etkinlik e 
              LEFT JOIN mekan m ON e.mekan_id = m.mekan_id 
              WHERE LOWER(e.etkinlik_durumu) IN ('aktif', 'ertelendi')
              ORDER BY e.etkinlik_tarihi ASC";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $etkinlikler = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(Exception $e) {
    // Hata durumunda boş array kullan ve hata mesajı göster
    $etkinlikler = [];
    echo '<div class="alert alert-warning">Etkinlikler yüklenirken hata oluştu: ' . $e->getMessage() . '</div>';
}
?>

<?php
/*
 * ============================================================
 *  HERO BÖLÜMÜ — index.php içinde header.php'den HEMEN SONRA ekleyin
 *  Görsel: images/hero-bg.png  (yüklediğiniz PNG'yi bu isimle kaydedin)
 * ============================================================
 */
?>
 
<!-- HERO SECTION -->
<section class="hero-section">
 
  <!-- Arka plan görseli: style.css'deki url('../images/hero-bg.png') ile çekilir -->
  <!-- Görseli projenizin kök dizininde  /images/hero-bg.png  olarak kaydedin -->
 
  <div class="container">
    <div class="hero-content">
 
      <!-- Üst etiket -->
      <div class="hero-tag">⬡ Etkinlik Yönetim Platformu</div>
 
      <!-- Ana başlık -->
      <h1 class="hero-title">
        Etkinlik<br>
        <span>Yönetim</span>
        <span class="accent-pink">Sistemi</span>
      </h1>
 
      <!-- Alt yazı -->
      <p class="hero-subtitle">
        Etkinliklerinizi planlayın, biletleri yönetin,<br>
        katılımcıları takip edin — hepsi tek platformda.
      </p>
 
      <!-- CTA Butonları -->
      <div class="hero-actions">
        <a href="pages/etkinlikler.php" class="btn-hero-primary">
          ≡ Etkinlikleri Gör
        </a>
        <?php if(!isset($_SESSION['user_id'])): ?>
        <a href="pages/login.php" class="btn-hero-secondary">
          → Giriş Yap
        </a>
        <?php endif; ?>
      </div>
 
      <!-- İstatistik chips (isteğe bağlı — dinamik veri ile doldurabilirsiniz) -->
      <div class="hero-stats">
        <div class="hero-stat-chip">
          <span class="chip-num"><?php echo isset($toplam_etkinlik) ? $toplam_etkinlik : '24'; ?>+</span>
          <span class="chip-label">Etkinlik</span>
        </div>
        <div class="hero-stat-chip">
          <span class="chip-num"><?php echo isset($toplam_katilimci) ? $toplam_katilimci : '300'; ?>+</span>
          <span class="chip-label">Katılımcı</span>
        </div>
        <div class="hero-stat-chip">
          <span class="chip-num"><?php echo isset($toplam_bilet) ? $toplam_bilet : '800'; ?>+</span>
          <span class="chip-label">Bilet</span>
        </div>
      </div>
 
    </div>
  </div>
 
  <!-- Alt renk bandı -->
  <div class="hero-accent-bar">
    <span></span><span></span><span></span><span></span><span></span>
  </div>
 
</section>
<!-- /HERO SECTION -->

<div class="row justify-content-center">
    <div class="col-md-10">
        <h2>Aktif Etkinlikler</h2>
        <?php if(!empty($etkinlikler)): ?>
            <div class="row">
                <?php foreach($etkinlikler as $etkinlik): ?>
                    <div class="col-md-12 mb-3">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title"><?php echo htmlspecialchars($etkinlik['etkinlik_adi']); ?></h5>
                                <p class="card-text">
                                    <?php 
                                    if(isset($etkinlik['aciklama']) && $etkinlik['aciklama']) {
                                        $aciklama = htmlspecialchars($etkinlik['aciklama']);
                                        echo strlen($aciklama) > 100 ? substr($aciklama, 0, 100) . '...' : $aciklama;
                                    } else {
                                        echo '<em class="text-muted">Açıklama bulunmuyor</em>';
                                    }
                                    ?>
                                </p>
                                <p class="text-muted">
                                    <small>
                                        <i class="fas fa-calendar"></i> 
                                        Tarih: <?php echo date('d.m.Y H:i', strtotime($etkinlik['etkinlik_tarihi'])); ?>
                                    </small>
                                </p>
                                <p class="text-muted">
                                    <small>
                                        <i class="fas fa-map-marker-alt"></i> 
                                        <?php 
                                        if(isset($etkinlik['mekan_adi']) && $etkinlik['mekan_adi']) {
                                            echo htmlspecialchars($etkinlik['mekan_adi']);
                                        } else {
                                            echo '<em>Mekan belirtilmemiş</em>';
                                        }
                                        ?>
                                    </small>
                                </p>
                                <?php if(isset($etkinlik['etkinlik_turu']) && $etkinlik['etkinlik_turu']): ?>
                                <p class="text-muted">
                                    <small>
                                        <i class="fas fa-tag"></i> 
                                        <?php echo htmlspecialchars($etkinlik['etkinlik_turu']); ?>
                                    </small>
                                </p>
                                <?php endif; ?>
                                
                                <?php if(isset($etkinlik['bilet_ucreti']) && $etkinlik['bilet_ucreti'] > 0): ?>
                                <p class="text-success">
                                    <small>
                                        <i class="fas fa-money-bill-wave"></i> 
                                        <?php echo number_format($etkinlik['bilet_ucreti'], 2); ?> TL
                                    </small>
                                </p>
                                <?php endif; ?>
                                
                                <div class="d-flex justify-content-between align-items-center">
                                    <a href="pages/etkinlik-detay.php?id=<?php echo $etkinlik['etkinlik_id']; ?>" 
                                       class="btn btn-primary btn-sm">Detayları Gör</a>
                                    
                                    <!-- Bilet Satın Al Butonu -->
                                    <?php if(isset($etkinlik['bilet_ucreti']) && $etkinlik['bilet_ucreti'] > 0): ?>
                                    <a href="pages/bilet.php?etkinlik_id=<?php echo $etkinlik['etkinlik_id']; ?>" 
                                       class="btn btn-success btn-sm">Bilet Al</a>
                                    <?php endif; ?>
                                    
                                    <?php if(isset($etkinlik['etkinlik_durumu'])): ?>
                                    <span class="badge badge-<?php echo $etkinlik['etkinlik_durumu'] == 'aktif' ? 'success' : 'secondary'; ?>">
                                        <?php echo ucfirst(htmlspecialchars($etkinlik['etkinlik_durumu'])); ?>
                                    </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <div class="text-center mt-3">
                <a href="pages/etkinlikler.php" class="btn btn-outline-primary">Tüm Etkinlikleri Gör</a>
            </div>
        <?php else: ?>
            <div class="alert alert-info">
                <h5>Henüz etkinlik bulunmuyor.</h5>
                <p>Sistem yöneticisi ile iletişime geçerek etkinlik eklenmesini talep edebilirsiniz.</p>
                <?php if(isset($_SESSION['user_type']) && $_SESSION['user_type'] == 'admin'): ?>
                    <a href="pages/etkinlik-ekle.php" class="btn btn-primary">Yeni Etkinlik Ekle</a>
                <?php else: ?>
                    <a href="pages/admin.php" class="btn btn-primary">Admin Paneli</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include_once 'includes/footer.php'; ?>