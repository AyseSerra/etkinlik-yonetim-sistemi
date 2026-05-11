<?php 
// ÖNCE SESSION'I BAŞLAT
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Admin kontrolü
if(!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$page_title = "Sponsor Yönetimi"; 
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

// Sponsor silme işlemi
if(isset($_POST['delete_sponsor']) && isset($_POST['sponsor_id'])) {
    $sponsor_id = (int)$_POST['sponsor_id'];
    
    try {
        $db->beginTransaction();
        
        // Önce etkinlik_sponsoru tablosundaki kayıtları sil
        $query = "DELETE FROM etkinlik_sponsoru WHERE sponsor_id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$sponsor_id]);
        
        // Sonra sponsor kaydını sil
        $query = "DELETE FROM sponsor WHERE sponsor_id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$sponsor_id]);
        
        $db->commit();
        $_SESSION['success_message'] = "Sponsor başarıyla silindi!";
        
    } catch(Exception $e) {
        $db->rollback();
        $_SESSION['error_message'] = "Sponsor silinirken hata oluştu: " . $e->getMessage();
    }
    
    header('Location: sponsorlar.php');
    exit;
}

// Tüm sponsorları getir - aynı isimli sponsorları birleştir (en yüksek ID'yi al)
try {
    $query = "SELECT s.sponsor_id, s.sponsor_adi, s.sponsor_turu, s.iletisim,
              (SELECT COUNT(*) FROM etkinlik_sponsoru es WHERE es.sponsor_id = s.sponsor_id) as etkinlik_sayisi
              FROM sponsor s
              WHERE s.sponsor_id IN (
                  SELECT MAX(sponsor_id) FROM sponsor GROUP BY sponsor_adi
              )
              ORDER BY s.sponsor_adi";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $sponsorlar = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch(Exception $e) {
    echo '<div class="alert alert-danger">Hata: ' . $e->getMessage() . '</div>';
    $sponsorlar = [];
}
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-12">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="../index.php">Ana Sayfa</a></li>
                    <li class="breadcrumb-item"><a href="admin.php">Admin Panel</a></li>
                    <li class="breadcrumb-item active">Sponsorlar</li>
                </ol>
            </nav>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3><i class="fas fa-handshake"></i> Sponsor Yönetimi</h3>
                    <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addSponsorModal">
                        <i class="fas fa-plus"></i> Yeni Sponsor Ekle
                    </button>
                </div>
                <div class="card-body">
                    <?php if(empty($sponsorlar)): ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> Henüz sponsor kaydı bulunmamaktadır.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Sponsor Adı</th>
                                        <th>Tür</th>
                                        <th>İletişim</th>
                                        <th>Etkinlik Sayısı</th>
                                        <th>İşlemler</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($sponsorlar as $sponsor): ?>
                                    <tr>
                                        <td><?php echo $sponsor['sponsor_id']; ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($sponsor['sponsor_adi']); ?></strong>
                                        </td>
                                        <td>
                                            <span class="badge bg-info">
                                                <?php echo htmlspecialchars($sponsor['sponsor_turu']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if($sponsor['iletisim']): ?>
                                                <small class="text-muted">
                                                    <?php echo htmlspecialchars($sponsor['iletisim']); ?>
                                                </small>
                                            <?php else: ?>
                                                <small class="text-muted">-</small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-primary">
                                                <?php echo $sponsor['etkinlik_sayisi']; ?> etkinlik
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <button type="button" class="btn btn-sm btn-info" 
                                                        onclick="viewSponsorDetails(<?php echo $sponsor['sponsor_id']; ?>)">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <button type="button" class="btn btn-sm btn-warning" 
                                                        onclick="editSponsor(<?php echo $sponsor['sponsor_id']; ?>)">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button type="button" class="btn btn-sm btn-danger" 
                                                        onclick="deleteSponsor(<?php echo $sponsor['sponsor_id']; ?>, '<?php echo htmlspecialchars($sponsor['sponsor_adi']); ?>')">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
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
    </div>
</div>

<!-- Yeni Sponsor Ekleme Modalı -->
<div class="modal fade" id="addSponsorModal" tabindex="-1" aria-labelledby="addSponsorModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="addSponsorModalLabel">
                    <i class="fas fa-plus"></i> Yeni Sponsor Ekle
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="sponsor-islemleri.php">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="sponsor_adi" class="form-label">Sponsor Adı *</label>
                        <input type="text" class="form-control" id="sponsor_adi" name="sponsor_adi" required>
                    </div>
                    <div class="mb-3">
                        <label for="sponsor_turu" class="form-label">Sponsor Türü *</label>
                        <select class="form-control" id="sponsor_turu" name="sponsor_turu" required>
                            <option value="">Seçiniz</option>
                            <option value="Ana Sponsor">Ana Sponsor</option>
                            <option value="Destekleyici">Destekleyici</option>
                            <option value="Medya Sponsoru">Medya Sponsoru</option>
                            <option value="Teknoloji Sponsoru">Teknoloji Sponsoru</option>
                            <option value="Yemek Sponsoru">Yemek Sponsoru</option>
                            <option value="Diğer">Diğer</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="iletisim" class="form-label">İletişim Bilgisi</label>
                        <textarea class="form-control" id="iletisim" name="iletisim" rows="3" 
                                  placeholder="Email, telefon, adres vs."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                    <button type="submit" name="add_sponsor" class="btn btn-success">
                        <i class="fas fa-save"></i> Kaydet
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Sponsor Silme Onay Modalı -->
<div class="modal fade" id="deleteSponsorModal" tabindex="-1" aria-labelledby="deleteSponsorModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="deleteSponsorModalLabel">
                    <i class="fas fa-exclamation-triangle"></i> Sponsoru Sil
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-warning">
                    <strong>Dikkat!</strong> Bu işlem geri alınamaz.
                </div>
                <p><strong id="deleteSponsorName"></strong> sponsorunu silmek istediğinizden emin misiniz?</p>
                <p class="text-muted">Bu sponsor ile ilişkili tüm etkinlik bağlantıları da kaldırılacaktır.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                <form method="POST" style="display: inline;" id="deleteSponsorForm">
                    <input type="hidden" name="sponsor_id" id="deleteSponsorId">
                    <button type="submit" name="delete_sponsor" class="btn btn-danger">
                        <i class="fas fa-trash"></i> Evet, Sil
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function deleteSponsor(sponsorId, sponsorAdi) {
    document.getElementById('deleteSponsorId').value = sponsorId;
    document.getElementById('deleteSponsorName').textContent = sponsorAdi;
    new bootstrap.Modal(document.getElementById('deleteSponsorModal')).show();
}

function editSponsor(sponsorId) {
    // Düzenleme işlemi için - geliştirilecek
    alert('Düzenleme özelliği yakında eklenecek!');
}

function viewSponsorDetails(sponsorId) {
    // Detay görüntüleme işlemi için - geliştirilecek
    alert('Detay görüntüleme özelliği yakında eklenecek!');
}
</script>

<?php include_once '../includes/footer.php'; ?>