<?php
/**
 * pages/profil-duzenle.php — Kullanıcı Profil Düzenleme
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../includes/auth.php';
requireLogin('../pages/login.php');

require_once '../config/database.php';
$database = new Database();
$db       = $database->getConnection();

$user_id   = $_SESSION['user_id'];
$role      = $_SESSION['user_role'] ?? 'user';
$is_admin  = ($role === 'admin' && $user_id === 0);

$success_message = '';
$error_message   = '';
$current_user    = [];

// Admin için DB'den çekilecek veri yok, session'dan al
if ($is_admin) {
    $current_user = [
        'adi'     => 'Admin',
        'soyadi'  => '',
        'email'   => $_SESSION['user_email'] ?? 'admin@admin.com',
        'telefon' => '',
    ];
} else {
    // DB'den kullanıcı bilgilerini çek
    try {
        $stmt = $db->prepare("SELECT adi, soyadi, email, telefon FROM katilimci WHERE katilimci_id = ?");
        $stmt->execute([$user_id]);
        $current_user = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$current_user) {
            $error_message = 'Kullanıcı bilgileri bulunamadı.';
        }
    } catch (Exception $e) {
        $error_message = 'Kullanıcı bilgileri yüklenirken hata oluştu: ' . $e->getMessage();
    }
}

// ── Form Gönderildi ──────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {

    $adi     = trim($_POST['adi'] ?? '');
    $soyadi  = trim($_POST['soyadi'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $telefon = trim($_POST['telefon'] ?? '');
    $sifre   = $_POST['sifre'] ?? '';
    $sifre2  = $_POST['sifre2'] ?? '';

    // Validasyon
    if (empty($adi) || empty($soyadi) || empty($email)) {
        $error_message = 'Ad, soyad ve e-posta alanları zorunludur.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = 'Geçerli bir e-posta adresi giriniz.';
    } elseif (!empty($sifre) && $sifre !== $sifre2) {
        $error_message = 'Girilen şifreler eşleşmiyor.';
    } elseif (!empty($sifre) && strlen($sifre) < 6) {
        $error_message = 'Şifre en az 6 karakter olmalıdır.';
    } else {
        // Admin için sadece session güncelle
        if ($is_admin) {
            $_SESSION['user_name']  = $adi . ' ' . $soyadi;
            $_SESSION['user_email'] = $email;
            $success_message = 'Profil bilgileriniz güncellendi.';
            $current_user['adi']    = $adi;
            $current_user['soyadi'] = $soyadi;
            $current_user['email']  = $email;
        } else {
            try {
                // E-posta başka kullanıcıda var mı?
                $chk = $db->prepare("SELECT katilimci_id FROM katilimci WHERE email = ? AND katilimci_id != ?");
                $chk->execute([$email, $user_id]);
                if ($chk->fetch()) {
                    $error_message = 'Bu e-posta adresi başka bir kullanıcı tarafından kullanılıyor.';
                } else {
                    if (!empty($sifre)) {
                        $hash = password_hash($sifre, PASSWORD_DEFAULT);
                        $stmt = $db->prepare("UPDATE katilimci SET adi=?, soyadi=?, email=?, telefon=?, sifre=? WHERE katilimci_id=?");
                        $stmt->execute([$adi, $soyadi, $email, $telefon, $hash, $user_id]);
                    } else {
                        $stmt = $db->prepare("UPDATE katilimci SET adi=?, soyadi=?, email=?, telefon=? WHERE katilimci_id=?");
                        $stmt->execute([$adi, $soyadi, $email, $telefon, $user_id]);
                    }

                    // Session güncelle
                    $_SESSION['user_name']  = $adi . ' ' . $soyadi;
                    $_SESSION['user_email'] = $email;

                    $success_message = 'Profil bilgileriniz başarıyla güncellendi.';
                    $current_user['adi']     = $adi;
                    $current_user['soyadi']  = $soyadi;
                    $current_user['email']   = $email;
                    $current_user['telefon'] = $telefon;
                }
            } catch (Exception $e) {
                $error_message = 'Profil güncellenirken hata oluştu: ' . $e->getMessage();
            }
        }
    }
}

$page_title = 'Profilimi Düzenle';
require_once '../includes/header.php';

$roleLabels = ['admin'=>'Admin','manager'=>'Yönetici','staff'=>'Personel','user'=>'Kullanıcı'];
$roleColors = ['admin'=>'danger','manager'=>'warning','staff'=>'primary','user'=>'success'];
$roleBadge  = $roleLabels[$role] ?? 'Kullanıcı';
$roleColor  = $roleColors[$role] ?? 'secondary';
?>

<div class="row justify-content-center mt-3 mb-5">
    <div class="col-lg-7 col-md-9">

        <!-- Başlık -->
        <div class="d-flex align-items-center mb-4 gap-3">
            <div class="profile-avatar-large">
                <i class="fas fa-user-circle"></i>
            </div>
            <div>
                <h3 class="mb-1"><?php echo htmlspecialchars($_SESSION['user_name'] ?? ''); ?></h3>
                <span class="badge bg-<?php echo $roleColor; ?> fs-6"><?php echo $roleBadge; ?></span>
                <p class="text-muted mb-0 small mt-1">
                    <i class="fas fa-envelope me-1"></i><?php echo htmlspecialchars($_SESSION['user_email'] ?? ''); ?>
                </p>
            </div>
        </div>

        <!-- Bildirimler -->
        <?php if ($success_message): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success_message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if ($error_message): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error_message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Profil Formu -->
        <div class="card shadow-sm border-0 rounded-4">
            <div class="card-header bg-dark text-white rounded-top-4 py-3">
                <i class="fas fa-user-edit me-2"></i> Profil Bilgilerini Düzenle
            </div>
            <div class="card-body p-4">
                <form method="POST" action="">
                    <div class="row g-3">

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Ad <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-user"></i></span>
                                <input type="text" name="adi" class="form-control"
                                    value="<?php echo htmlspecialchars($current_user['adi'] ?? ''); ?>"
                                    required placeholder="Adınız">
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Soyad <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-user"></i></span>
                                <input type="text" name="soyadi" class="form-control"
                                    value="<?php echo htmlspecialchars($current_user['soyadi'] ?? ''); ?>"
                                    required placeholder="Soyadınız">
                            </div>
                        </div>

                        <div class="col-md-<?php echo $is_admin ? '12' : '6'; ?>">
                            <label class="form-label fw-semibold">E-posta <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                <input type="email" name="email" class="form-control"
                                    value="<?php echo htmlspecialchars($current_user['email'] ?? ''); ?>"
                                    required placeholder="ornek@email.com"
                                    <?php echo $is_admin ? 'readonly' : ''; ?>>
                            </div>
                            <?php if ($is_admin): ?>
                                <div class="form-text text-muted">Admin e-postası değiştirilemez.</div>
                            <?php endif; ?>
                        </div>

                        <?php if (!$is_admin): ?>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Telefon</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-phone"></i></span>
                                <input type="tel" name="telefon" class="form-control"
                                    value="<?php echo htmlspecialchars($current_user['telefon'] ?? ''); ?>"
                                    placeholder="+90 5xx xxx xx xx">
                            </div>
                        </div>
                        <?php endif; ?>

                    </div>

                    <!-- Şifre Bölümü -->
                    <hr class="my-4">
                    <p class="fw-semibold text-muted mb-3">
                        <i class="fas fa-lock me-2"></i>Şifre Değiştir
                        <small class="fw-normal">(boş bırakırsanız şifreniz değişmez)</small>
                    </p>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Yeni Şifre</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-key"></i></span>
                                <input type="password" name="sifre" class="form-control" id="sifre1"
                                    placeholder="En az 6 karakter" autocomplete="new-password">
                                <button class="btn btn-outline-secondary" type="button" onclick="togglePass('sifre1')">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Şifre Tekrar</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-key"></i></span>
                                <input type="password" name="sifre2" class="form-control" id="sifre2"
                                    placeholder="Şifreyi tekrar girin" autocomplete="new-password">
                                <button class="btn btn-outline-secondary" type="button" onclick="togglePass('sifre2')">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Kaydet -->
                    <div class="d-flex justify-content-between align-items-center mt-4">
                        <a href="../index.php" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-2"></i>Geri Dön
                        </a>
                        <button type="submit" name="update_profile" class="btn btn-dark px-4">
                            <i class="fas fa-save me-2"></i>Değişiklikleri Kaydet
                        </button>
                    </div>

                </form>
            </div>
        </div>



    </div>
</div>

<style>
.profile-avatar-large {
    font-size: 4rem;
    color: #6c9bd2;
    line-height: 1;
}
.rounded-top-4 { border-radius: 1rem 1rem 0 0 !important; }
.rounded-4     { border-radius: 1rem !important; }
</style>

<script>
function togglePass(id) {
    const inp = document.getElementById(id);
    inp.type = inp.type === 'password' ? 'text' : 'password';
}
</script>

<?php require_once '../includes/footer.php'; ?>
