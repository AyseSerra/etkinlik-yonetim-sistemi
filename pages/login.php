<?php
/**
 * pages/login.php — Şifre desteğiyle güncellenmiş giriş sayfası
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Zaten giriş yapmışsa ana sayfaya yönlendir
if (isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}

$error_message   = '';
$success_message = '';

require_once '../config/database.php';
$database = new Database();
$db       = $database->getConnection();

// ── Giriş işlemi ──────────────────────────────────────────
if (isset($_POST['login'])) {
    $email  = trim($_POST['email']);
    $sifre  = $_POST['sifre'] ?? '';

    if (empty($email) || empty($sifre)) {
        $error_message = 'Email ve şifre boş bırakılamaz.';
    } else {
        try {
            // ── HARD-CODED ADMIN ──
            if ($email === 'admin@admin.com') {
                // Admin şifresi: admin123 (değiştirmek için hash'i güncelleyin)
                // Admin şifresi: admin123  — production'da değiştirin!
                $admin_hash = '$2b$12$eTgSzie1ihmM2Xm1ZKRsZ.fYjlZQl1U/x2geNhMsKfvKQPDK9bIsm';
                if (password_verify($sifre, $admin_hash)) {
                    $_SESSION['user_id']    = 0;
                    $_SESSION['user_name']  = 'Admin';
                    $_SESSION['user_email'] = 'admin@admin.com';
                    $_SESSION['user_type']  = 'admin';
                    $_SESSION['user_role']  = 'admin';
                    header('Location: admin.php');
                    exit;
                } else {
                    $error_message = 'Email veya şifre hatalı.';
                }
            } else {
                // ── VERİTABANINDAN KULLANICI + ROL ──
                $query = "
                    SELECT k.katilimci_id, k.adi, k.soyadi, k.email, k.telefon, k.sifre,
                           ISNULL(r.role_name, 'user') AS role_name
                    FROM   katilimci k
                    LEFT JOIN roles r ON k.role_id = r.role_id
                    WHERE  k.email = ?
                ";
                $stmt = $db->prepare($query);
                $stmt->execute([$email]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($user && !empty($user['sifre']) && password_verify($sifre, $user['sifre'])) {
                    $role = $user['role_name'] ?? 'user';

                    $_SESSION['user_id']    = (int)$user['katilimci_id'];
                    $_SESSION['user_name']  = $user['adi'] . ' ' . $user['soyadi'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['user_type']  = $role;
                    $_SESSION['user_role']  = $role;

                    switch ($role) {
                        case 'admin':
                            header('Location: admin.php');
                            break;
                        case 'manager':
                            header('Location: manager-dashboard.php');
                            break;
                        case 'staff':
                            header('Location: staff-dashboard.php');
                            break;
                        default:
                            header('Location: ../index.php');
                            break;
                    }
                    exit;
                } else {
                    $error_message = 'Email veya şifre hatalı. Lütfen bilgilerinizi kontrol edin.';
                }
            }
        } catch (Exception $e) {
            $error_message = 'Giriş yapılırken hata oluştu: ' . $e->getMessage();
        }
    }
}

// ── Kayıt işlemi ──────────────────────────────────────────
if (isset($_POST['register'])) {
    $adi          = trim($_POST['adi']);
    $soyadi       = trim($_POST['soyadi']);
    $email        = trim($_POST['email']);
    $telefon      = trim($_POST['telefon']);
    $sifre        = $_POST['sifre'] ?? '';
    $sifre_tekrar = $_POST['sifre_tekrar'] ?? '';

    if (empty($adi) || empty($soyadi) || empty($email) || empty($telefon) || empty($sifre)) {
        $error_message = 'Tüm alanlar doldurulmalıdır.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = 'Geçerli bir email adresi giriniz.';
    } elseif (strlen($sifre) < 6) {
        $error_message = 'Şifre en az 6 karakter olmalıdır.';
    } elseif ($sifre !== $sifre_tekrar) {
        $error_message = 'Şifreler eşleşmiyor.';
    } else {
        try {
            $stmt = $db->prepare('SELECT katilimci_id FROM katilimci WHERE email = ?');
            $stmt->execute([$email]);

            if ($stmt->fetch()) {
                $error_message = 'Bu email adresi zaten kayıtlı. Giriş yapabilirsiniz.';
            } else {
                $sifre_hash = password_hash($sifre, PASSWORD_BCRYPT);

                $query = "
                    INSERT INTO katilimci (adi, soyadi, email, telefon, sifre, kayit_tarihi, role_id)
                    VALUES (?, ?, ?, ?, ?, GETDATE(),
                            (SELECT role_id FROM roles WHERE role_name = 'user'))
                ";
                $stmt = $db->prepare($query);
                if ($stmt->execute([$adi, $soyadi, $email, $telefon, $sifre_hash])) {
                    $success_message = 'Kayıt başarılı! Şimdi email ve şifreniz ile giriş yapabilirsiniz.';
                } else {
                    $error_message = 'Kayıt işlemi başarısız.';
                }
            }
        } catch (Exception $e) {
            $error_message = 'Kayıt işlemi sırasında hata oluştu: ' . $e->getMessage();
        }
    }
}

$page_title = 'Giriş Yap';
include_once '../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-10">
        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error_message) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success_message) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <!-- Giriş Formu -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0"><i class="fas fa-sign-in-alt"></i> Giriş Yap</h4>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-3">
                                <label for="login_email" class="form-label">Email Adresi</label>
                                <input type="email" class="form-control" id="login_email" name="email"
                                       placeholder="ornek@email.com" required>
                            </div>
                            <div class="mb-3">
                                <label for="login_sifre" class="form-label">Şifre</label>
                                <div class="input-group">
                                    <input type="password" class="form-control" id="login_sifre" name="sifre"
                                           placeholder="Şifrenizi giriniz" required>
                                    <button class="btn btn-outline-secondary" type="button"
                                            onclick="togglePassword('login_sifre', this)">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                            <button type="submit" name="login" class="btn btn-primary w-100">
                                <i class="fas fa-sign-in-alt"></i> Giriş Yap
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Kayıt Formu -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h4 class="mb-0"><i class="fas fa-user-plus"></i> Kayıt Ol</h4>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Ad <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="adi" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Soyad <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="soyadi" required>
                                    </div>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Email <span class="text-danger">*</span></label>
                                <input type="email" class="form-control" name="email"
                                       placeholder="ornek@email.com" required>
                                <div class="form-text">Bu email ile giriş yapacaksınız.</div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Telefon <span class="text-danger">*</span></label>
                                <input type="tel" class="form-control" name="telefon"
                                       placeholder="0555 123 45 67" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Şifre <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="password" class="form-control" id="reg_sifre" name="sifre"
                                           placeholder="En az 6 karakter" minlength="6" required>
                                    <button class="btn btn-outline-secondary" type="button"
                                            onclick="togglePassword('reg_sifre', this)">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Şifre Tekrar <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="password" class="form-control" id="reg_sifre_tekrar" name="sifre_tekrar"
                                           placeholder="Şifreyi tekrar girin" minlength="6" required>
                                    <button class="btn btn-outline-secondary" type="button"
                                            onclick="togglePassword('reg_sifre_tekrar', this)">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <div id="sifre_uyari" class="form-text text-danger d-none">
                                    Şifreler eşleşmiyor!
                                </div>
                            </div>
                            <button type="submit" name="register" class="btn btn-success w-100" id="register_btn">
                                <i class="fas fa-user-plus"></i> Kayıt Ol
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Şifre göster/gizle
function togglePassword(inputId, btn) {
    const input = document.getElementById(inputId);
    const icon = btn.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.replace('fa-eye-slash', 'fa-eye');
    }
}

// Şifre eşleşme kontrolü (kayıt formu)
const sifreTekrar = document.getElementById('reg_sifre_tekrar');
const sifreAna    = document.getElementById('reg_sifre');
const uyari       = document.getElementById('sifre_uyari');
const btn         = document.getElementById('register_btn');

function checkMatch() {
    if (sifreTekrar.value && sifreAna.value !== sifreTekrar.value) {
        uyari.classList.remove('d-none');
        btn.disabled = true;
    } else {
        uyari.classList.add('d-none');
        btn.disabled = false;
    }
}

sifreAna.addEventListener('input', checkMatch);
sifreTekrar.addEventListener('input', checkMatch);
</script>

<?php include_once '../includes/footer.php'; ?>
