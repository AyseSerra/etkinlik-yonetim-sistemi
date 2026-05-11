<?php
$page_title = "Etkinlikler";
include_once '../includes/header.php';
include_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Etkinlikleri getir
$query = "SELECT e.*, m.mekan_adi, m.mekan_adresi 
          FROM etkinlik e 
          LEFT JOIN mekan m ON e.mekan_id = m.mekan_id 
          ORDER BY e.etkinlik_tarihi ASC";
$stmt = $db->prepare($query);
$stmt->execute();
$etkinlikler = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-md-12">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="../index.php">Ana Sayfa</a></li>
                    <li class="breadcrumb-item active">Etkinlikler</li>
                </ol>
            </nav>
            <h1><i class="fas fa-calendar-alt"></i> Etkinlikler</h1>
            <p class="text-muted">Tüm etkinlikleri görüntüle ve bilet satın al</p>
        </div>
    </div>

    <div class="row">
        <?php if($etkinlikler): ?>
            <?php foreach($etkinlikler as $etkinlik): ?>
                <div class="col-md-4 mb-4">
                    <div class="card h-100">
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
                            
                            <div class="mb-2">
                                <small class="text-muted">
                                    <i class="fas fa-calendar"></i> 
                                    <strong>Tarih:</strong> <?php echo date('d.m.Y H:i', strtotime($etkinlik['etkinlik_tarihi'])); ?>
                                </small>
                            </div>
                            
                            <?php if($etkinlik['mekan_adi']): ?>
                                <div class="mb-2">
                                    <small class="text-muted">
                                        <i class="fas fa-map-marker-alt"></i> 
                                        <strong>Mekan:</strong> <?php echo htmlspecialchars($etkinlik['mekan_adi']); ?>
                                    </small>
                                </div>
                            <?php endif; ?>
                            
                            <?php if(isset($etkinlik['etkinlik_turu']) && $etkinlik['etkinlik_turu']): ?>
                                <div class="mb-2">
                                    <small class="text-muted">
                                        <i class="fas fa-tag"></i> 
                                        <strong>Tür:</strong> <?php echo htmlspecialchars($etkinlik['etkinlik_turu']); ?>
                                    </small>
                                </div>
                            <?php endif; ?>
                            
                            <?php if(isset($etkinlik['bilet_ucreti']) && $etkinlik['bilet_ucreti'] > 0): ?>
                                <div class="mb-3">
                                    <span class="badge badge-success">
                                        <i class="fas fa-money-bill-wave"></i> 
                                        <?php echo number_format($etkinlik['bilet_ucreti'], 2); ?> TL
                                    </span>
                                </div>
                            <?php endif; ?>
                            
                            <div class="mb-3">
                                <span class="badge badge-<?php echo ($etkinlik['etkinlik_durumu'] == 'aktif') ? 'success' : 'secondary'; ?>">
                                    <?php echo ucfirst(htmlspecialchars($etkinlik['etkinlik_durumu'])); ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="card-footer bg-transparent">
                            <div class="btn-group w-100" role="group">
                                <a href="etkinlik-detay.php?id=<?php echo $etkinlik['etkinlik_id']; ?>" 
                                   class="btn btn-primary">
                                    <i class="fas fa-eye"></i> Detay Gör
                                </a>
                                
                                <?php if(isset($etkinlik['bilet_ucreti']) && $etkinlik['bilet_ucreti'] > 0 && $etkinlik['etkinlik_durumu'] == 'aktif'): ?>
                                    <?php if(isset($_SESSION['user_id'])): ?>
                                        <a href="bilet.php?etkinlik_id=<?php echo $etkinlik['etkinlik_id']; ?>" 
                                           class="btn btn-success">
                                            <i class="fas fa-ticket-alt"></i> Bilet Al
                                        </a>
                                    <?php else: ?>
                                        <a href="login.php?redirect=bilet.php?etkinlik_id=<?php echo $etkinlik['etkinlik_id']; ?>" 
                                           class="btn btn-success" 
                                           title="Bilet almak için giriş yapın">
                                            <i class="fas fa-ticket-alt"></i> Bilet Al
                                        </a>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-12">
                <div class="alert alert-info text-center">
                    <h4><i class="fas fa-info-circle"></i> Etkinlik Bulunamadı</h4>
                    <p>Henüz kayıtlı etkinlik bulunmuyor.</p>
                    <?php if(isset($_SESSION['admin']) && $_SESSION['admin'] === true): ?>
                        <a href="etkinlik-ekle.php" class="btn btn-primary">
                            <i class="fas fa-plus"></i> İlk Etkinliği Ekle
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Sayfa altında hızlı eylemler -->
    <div class="row mt-4">
        <div class="col-md-12">
            <div class="card">
                <div class="card-body text-center">
                    <h6 class="card-title">Hızlı İşlemler</h6>
                    <div class="btn-group" role="group">
                        <a href="../index.php" class="btn btn-outline-secondary">
                            <i class="fas fa-home"></i> Ana Sayfa
                        </a>
                        <?php if(isset($_SESSION['user_id'])): ?>
                            <a href="bilet.php" class="btn btn-outline-info">
                                <i class="fas fa-ticket-alt"></i> Biletlerim
                            </a>
                        <?php else: ?>
                            <a href="login.php" class="btn btn-outline-success">
                                <i class="fas fa-sign-in-alt"></i> Giriş Yap
                            </a>
                        <?php endif; ?>
                        <?php if(isset($_SESSION['admin']) && $_SESSION['admin'] === true): ?>
                            <a href="etkinlik-ekle.php" class="btn btn-outline-primary">
                                <i class="fas fa-plus"></i> Yeni Etkinlik
                            </a>
                            <a href="admin.php" class="btn btn-outline-warning">
                                <i class="fas fa-cog"></i> Admin Panel
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once '../includes/footer.php'; ?>