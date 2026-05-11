<?php
// Sponsor tablolarını oluşturmak için tek seferlik çalıştırılacak dosya
require_once 'database.php';

$database = new Database();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sponsor Sistemi Kurulumu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h3 class="mb-0"><i class="fas fa-cogs"></i> Sponsor Sistemi Kurulumu</h3>
                    </div>
                    <div class="card-body">
                        <?php
                        if (isset($_POST['setup'])) {
                            echo '<div class="alert alert-info">Kurulum başlatılıyor...</div>';
                            $database->setupDatabase();
                            echo '<div class="alert alert-success mt-3">
                                  </div>';
                        } else {
                        ?>
                        <div class="text-center mb-4">
                            <i class="fas fa-handshake fa-4x text-primary mb-3"></i>
                            <h4>Sponsor Sistemi Kurulumu</h4>
                            <p class="text-muted">
                                Bu kurulum ile sponsor tabloları oluşturulacak ve örnek veriler eklenecektir.
                            </p>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <h5><i class="fas fa-plus-circle text-success"></i> Yapılacaklar:</h5>
                                <ul class="list-group list-group-flush">
                                    <li class="list-group-item">
                                        <i class="fas fa-table text-info"></i> 
                                        <strong>sponsor</strong> tablosu oluşturulacak
                                    </li>
                                    <li class="list-group-item">
                                        <i class="fas fa-link text-info"></i> 
                                        <strong>etkinlik_sponsor</strong> tablosu oluşturulacak
                                    </li>
                                    <li class="list-group-item">
                                        <i class="fas fa-database text-warning"></i> 
                                        Örnek sponsor verileri eklenecek
                                    </li>
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <h5><i class="fas fa-info-circle text-primary"></i> Tablo Yapısı:</h5>
                                <div class="bg-light p-3 rounded">
                                    <small>
                                        <strong>sponsor:</strong><br>
                                        - sponsor_id (PK)<br>
                                        - sponsor_adi<br>
                                        - sponsor_turu<br>
                                        - iletisim<br><br>
                                        
                                        <strong>etkinlik_sponsor:</strong><br>
                                        - etkinlik_sponsor_id (PK)<br>
                                        - etkinlik_id (FK)<br>
                                        - sponsor_id (FK)
                                    </small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="alert alert-warning mt-4">
                            <i class="fas fa-exclamation-triangle"></i>
                            <strong>Dikkat:</strong> Bu kurulum sadece bir kez çalıştırılmalıdır. 
                            Eğer tablolar zaten mevcutsa, yeni veriler eklenmeyecektir.
                        </div>
                        
                        <form method="POST" class="text-center">
                            <button type="submit" name="setup" class="btn btn-primary btn-lg">
                                <i class="fas fa-rocket"></i> Kurulumu Başlat
                            </button>
                        </form>
                        
                        <?php } ?>
                    </div>
                </div>
                
                <div class="card mt-4">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-question-circle"></i> Sonraki Adımlar</h5>
                    </div>
                    <div class="card-body">
                        <p>Kurulum tamamlandıktan sonra:</p>
                        <ol>
                            <li><strong>Admin paneline</strong> giriş yapın</li>
                            <li><strong>Sponsorlar</strong> butonuna tıklayın</li>
                            <li>Yeni sponsor ekleyin veya mevcut sponsorları düzenleyin</li>
                            <li>Etkinlik detay sayfalarında sponsorları görün</li>
                            <li>Etkinliklere sponsor atayın</li>
                        </ol>
                        
                        <div class="mt-3">
                            <a href="index.php" class="btn btn-outline-secondary">
                                <i class="fas fa-home"></i> Ana Sayfaya Dön
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html><h5><i class="fas fa-check-circle"></i> Kurulum Tamamlandı!</h5>
                                    <p>Sponsor sistemi artık kullanıma hazır. Aşağıdaki sayfaları ziyaret edebilirsiniz:</p>
                                    <ul>
                                        <li><a href="admin.php" class="btn btn-sm btn-outline-primary">Admin Panel</a> - Sponsor yönetimi</li>
                                        <li><a href="sponsorlar.php" class="btn btn-sm btn-outline-secondary">Sponsorlar</a> - Sponsor listesi</li>
                                        <li><a href="etkinlikler.php" class="btn btn-sm btn-outline-info">Etkinlikler</a> - Sponsorlu etkinlikler</li>
                                    </ul>
                                    