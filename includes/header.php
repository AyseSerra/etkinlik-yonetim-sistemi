<?php

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Base URL'i dinamik olarak belirleme
$base_url = '';
$script_name = $_SERVER['SCRIPT_NAME'];

// Eğer pages klasöründe isek, bir seviye yukarı çık
if (strpos($script_name, '/pages/') !== false) {
    $base_url = '../';
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title : 'Etkinlik Yönetim Sistemi'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="<?php echo $base_url; ?>css/style.css" rel="stylesheet">
</head>
<body>

    <!-- ─── NAVBAR ─── -->
    <!-- Sidebar toggle butonu - navbar dışında, sayfanın en solunda -->
    <button class="sidebar-toggle-btn" id="sidebarToggle" title="Menüyü Aç/Kapat">
        <i class="fas fa-bars"></i>
    </button>

    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="<?php echo $base_url; ?>index.php">
                <i class="fas fa-calendar-alt"></i> Etkinlik Sistemi
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarNav">
                <div class="navbar-nav ms-auto">
                    <a class="nav-link" href="<?php echo $base_url; ?>index.php">
                        <i class="fas fa-home"></i> Ana Sayfa
                    </a>
                    <a class="nav-link" href="<?php echo $base_url; ?>pages/etkinlikler.php">
                        <i class="fas fa-calendar"></i> Etkinlikler
                    </a>

                    <?php if(isset($_SESSION['user_id'])): ?>
                        <?php $role = $_SESSION['user_role'] ?? $_SESSION['user_type'] ?? 'user'; ?>

                        <?php if($role === 'admin'): ?>
                            <a class="nav-link" href="<?php echo $base_url; ?>pages/admin.php">
                                <i class="fas fa-cog"></i> Admin Panel
                            </a>
                            <a class="nav-link" href="<?php echo $base_url; ?>pages/kullanici-yonetimi.php">
                                <i class="fas fa-users-cog"></i> Kullanıcı Yönetimi
                            </a>
                        <?php elseif($role === 'manager'): ?>
                            <a class="nav-link" href="<?php echo $base_url; ?>pages/manager-dashboard.php">
                                <i class="fas fa-tasks"></i> Yönetici Paneli
                            </a>
                        <?php elseif($role === 'staff'): ?>
                            <a class="nav-link" href="<?php echo $base_url; ?>pages/staff-dashboard.php">
                                <i class="fas fa-user-tie"></i> Personel Paneli
                            </a>
                        <?php endif; ?>

                        <!-- Kullanıcı Dropdown -->
                        <div class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle user-nav-dropdown" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fas fa-user-circle"></i>
                                <span><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Kullanıcı'); ?></span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end user-dropdown-menu" aria-labelledby="userDropdown">
                                <li class="dropdown-header-info">
                                    <div class="user-dropdown-avatar">
                                        <i class="fas fa-user-circle fa-3x"></i>
                                    </div>
                                    <div class="user-dropdown-details">
                                        <strong><?php echo htmlspecialchars($_SESSION['user_name'] ?? ''); ?></strong>
                                        <small><?php echo htmlspecialchars($_SESSION['user_email'] ?? ''); ?></small>
                                        <span class="user-role-badge role-<?php echo $_SESSION['user_role'] ?? 'user'; ?>">
                                            <?php
                                            $roleLabels = ['admin'=>'Admin','manager'=>'Yönetici','staff'=>'Personel','user'=>'Kullanıcı'];
                                            echo $roleLabels[$_SESSION['user_role'] ?? 'user'] ?? 'Kullanıcı';
                                            ?>
                                        </span>
                                    </div>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <a class="dropdown-item" href="<?php echo $base_url; ?>pages/profil-duzenle.php">
                                        <i class="fas fa-user-edit"></i> Profilimi Düzenle
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <a class="dropdown-item text-danger" href="<?php echo $base_url; ?>pages/logout.php">
                                        <i class="fas fa-sign-out-alt"></i> Çıkış Yap
                                    </a>
                                </li>
                            </ul>
                        </div>
                    <?php else: ?>
                        <a class="nav-link" href="<?php echo $base_url; ?>pages/login.php">
                            <i class="fas fa-sign-in-alt"></i> Giriş Yap
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <?php
    // Session mesajlarını temizle (gösterilmez)
    unset($_SESSION['success_message']);
    unset($_SESSION['error_message']);
    ?>

    <!-- ─── SIDEBAR OVERLAY ─── -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- ─── SOL SIDEBAR ─── -->
    <aside class="sidebar" id="sidebar">

        <!-- Kapat butonu -->
        <button class="sidebar-close" id="sidebarClose">
            <i class="fas fa-times"></i>
        </button>

        <!-- Marka -->
        <div class="sidebar-brand">
            <i class="fas fa-calendar-alt"></i>
            <span>Etkinlik Sistemi</span>
        </div>

        <!-- ── Hızlı İşlemler ── -->
        <div class="sidebar-section">
            <div class="sidebar-section-title">
                <i class="fas fa-bolt"></i> Hızlı İşlemler
            </div>
            <nav class="sidebar-nav">
                <a href="<?php echo $base_url; ?>pages/etkinlikler.php" class="sidebar-link">
                    <i class="fas fa-list"></i> Tüm Etkinlikler
                </a>

                <?php if(isset($_SESSION['user_id'])): ?>
                    <?php $role = $_SESSION['user_role'] ?? $_SESSION['user_type'] ?? 'user'; ?>

                    <a href="<?php echo $base_url; ?>pages/bilet.php" class="sidebar-link">
                        <i class="fas fa-ticket-alt"></i> Bilet İşlemleri
                    </a>

                    <?php if($role === 'admin'): ?>
                        <a href="<?php echo $base_url; ?>pages/katilimci.php" class="sidebar-link">
                            <i class="fas fa-user-plus"></i> Katılımcı Kaydı
                        </a>
                        <a href="<?php echo $base_url; ?>pages/etkinlik-ekle.php" class="sidebar-link">
                            <i class="fas fa-plus"></i> Yeni Etkinlik Ekle
                        </a>
                        <a href="<?php echo $base_url; ?>pages/admin.php" class="sidebar-link">
                            <i class="fas fa-cog"></i> Admin Panel
                        </a>
                        <a href="<?php echo $base_url; ?>pages/kullanici-yonetimi.php" class="sidebar-link">
                            <i class="fas fa-users-cog"></i> Kullanıcı Yönetimi
                        </a>
                    <?php elseif($role === 'manager'): ?>
                        <a href="<?php echo $base_url; ?>pages/etkinlik-ekle.php" class="sidebar-link">
                            <i class="fas fa-plus"></i> Yeni Etkinlik Ekle
                        </a>
                        <a href="<?php echo $base_url; ?>pages/manager-dashboard.php" class="sidebar-link">
                            <i class="fas fa-tasks"></i> Yönetici Paneli
                        </a>
                    <?php elseif($role === 'staff'): ?>
                        <a href="<?php echo $base_url; ?>pages/staff-dashboard.php" class="sidebar-link">
                            <i class="fas fa-user-tie"></i> Personel Paneli
                        </a>
                    <?php endif; ?>
                <?php else: ?>
                    <a href="<?php echo $base_url; ?>pages/login.php" class="sidebar-link">
                        <i class="fas fa-sign-in-alt"></i> Giriş Yap / Kayıt Ol
                    </a>
                <?php endif; ?>
            </nav>
        </div>

        <!-- ── Sistem İstatistikleri ── -->
        <div class="sidebar-section">
            <div class="sidebar-section-title">
                <i class="fas fa-chart-bar"></i> Sistem İstatistikleri
            </div>
            <div class="sidebar-stats">
                <?php
                // DB bağlantısı zaten açık olabilir, açık değilse bağlan
                if(!isset($db) || $db === null) {
                    try {
                        if(!class_exists('Database')) {
                            include_once $base_url . 'config/database.php';
                        }
                        $__db_sidebar = (new Database())->getConnection();
                    } catch(Exception $e) { $__db_sidebar = null; }
                } else {
                    $__db_sidebar = $db;
                }

                if($__db_sidebar):
                    try {
                        $__q = $__db_sidebar->query("SELECT COUNT(*) FROM etkinlik");
                        $__etkinlik_sayisi = $__q ? $__q->fetchColumn() : '-';

                        $__q = $__db_sidebar->query("SELECT COUNT(*) FROM katilimci");
                        $__katilimci_sayisi = $__q ? $__q->fetchColumn() : '-';

                        $__q = $__db_sidebar->query("SELECT COUNT(*) FROM bilet");
                        $__bilet_sayisi = $__q ? $__q->fetchColumn() : '-';

                        $__q = $__db_sidebar->query("SELECT COUNT(*) FROM mekan");
                        $__mekan_sayisi = $__q ? $__q->fetchColumn() : '-';

                        $__q = $__db_sidebar->query("SELECT COUNT(*) FROM etkinlik WHERE etkinlik_tarihi > GETDATE() AND etkinlik_tarihi <= DATEADD(DAY, 30, GETDATE())");
                        $__yaklasan = $__q ? $__q->fetchColumn() : '-';
                    } catch(Exception $e) {
                        $__etkinlik_sayisi = $__katilimci_sayisi = $__bilet_sayisi = $__mekan_sayisi = $__yaklasan = '-';
                    }
                ?>
                <div class="stat-row">
                    <span class="stat-icon"><i class="fas fa-calendar-alt"></i></span>
                    <span class="stat-label">Etkinlik</span>
                    <span class="stat-val"><?php echo $__etkinlik_sayisi; ?></span>
                </div>
                <div class="stat-row">
                    <span class="stat-icon"><i class="fas fa-users"></i></span>
                    <span class="stat-label">Katılımcı</span>
                    <span class="stat-val"><?php echo $__katilimci_sayisi; ?></span>
                </div>
                <div class="stat-row">
                    <span class="stat-icon"><i class="fas fa-ticket-alt"></i></span>
                    <span class="stat-label">Bilet</span>
                    <span class="stat-val"><?php echo $__bilet_sayisi; ?></span>
                </div>
                <div class="stat-row">
                    <span class="stat-icon"><i class="fas fa-map-marker-alt"></i></span>
                    <span class="stat-label">Mekan</span>
                    <span class="stat-val"><?php echo $__mekan_sayisi; ?></span>
                </div>
                <div class="stat-row stat-row-highlight">
                    <span class="stat-icon"><i class="fas fa-clock"></i></span>
                    <span class="stat-label">Yaklaşan</span>
                    <span class="stat-val"><?php echo $__yaklasan; ?></span>
                </div>
                <?php else: ?>
                <p class="sidebar-db-err"><i class="fas fa-exclamation-triangle"></i> Veriler yüklenemedi</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- ── Son Eklenen ── -->
        <div class="sidebar-section">
            <div class="sidebar-section-title">
                <i class="fas fa-star"></i> Son Eklenen
            </div>
            <?php
            $__db_son = isset($__db_sidebar) ? $__db_sidebar : (isset($db) ? $db : null);
            if(!$__db_son) {
                try {
                    if(!class_exists('Database')) include_once $base_url . 'config/database.php';
                    $__db_son = (new Database())->getConnection();
                } catch(Exception $e) { $__db_son = null; }
            }
            if($__db_son):
                try {
                    $__sq = $__db_son->query("SELECT TOP 1 etkinlik_adi, etkinlik_tarihi FROM etkinlik ORDER BY etkinlik_id DESC");
                    $__son = $__sq ? $__sq->fetch(PDO::FETCH_ASSOC) : null;
                } catch(Exception $e) { $__son = null; }
                if($__son):
            ?>
            <div class="sidebar-last-event">
                <p class="mb-1"><strong><?php echo htmlspecialchars($__son['etkinlik_adi']); ?></strong></p>
                <small class="text-muted">
                    <i class="fas fa-calendar"></i>
                    <?php echo date('d.m.Y H:i', strtotime($__son['etkinlik_tarihi'])); ?>
                </small>
            </div>
            <?php else: ?>
            <p class="sidebar-db-err"><i class="fas fa-info-circle"></i> Henüz etkinlik yok</p>
            <?php endif; else: ?>
            <p class="sidebar-db-err"><i class="fas fa-exclamation-triangle"></i> Veriler yüklenemedi</p>
            <?php endif; ?>
        </div>

        <!-- ── Hakkımızda ── -->
        <div class="sidebar-section">
            <div class="sidebar-section-title">
                <i class="fas fa-info-circle"></i> Hakkımızda
            </div>
            <div class="sidebar-about">
                <p>
                    <strong>Etkinlik Yönetim Sistemi</strong>, etkinliklerinizi uçtan uca
                    planlamanızı, bilet satışlarını takip etmenizi ve katılımcılarınızı
                    kolayca yönetmenizi sağlayan modern bir platformdur.
                </p>
                <ul class="sidebar-about-list">
                    <li><i class="fas fa-check"></i> Etkinlik oluşturma &amp; düzenleme</li>
                    <li><i class="fas fa-check"></i> Online bilet satışı</li>
                    <li><i class="fas fa-check"></i> Katılımcı takibi</li>
                    <li><i class="fas fa-check"></i> Sponsor yönetimi</li>
                    <li><i class="fas fa-check"></i> Gerçek zamanlı istatistikler</li>
                </ul>
                <div class="sidebar-contact">
                    <span><i class="fas fa-envelope"></i> info@etkinliksistemi.com</span>
                    <span><i class="fas fa-phone"></i> +90 212 000 00 00</span>
                </div>
            </div>
        </div>

        <!-- Sidebar footer -->
        <div class="sidebar-footer">
            &copy; <?php echo date('Y'); ?> Etkinlik Yönetim Sistemi
        </div>

    </aside>
    <!-- /SIDEBAR -->

    <!-- ─── DEKORATİF ŞEKILLER ─── -->
    <div class="deco-shapes" aria-hidden="true">

        <!-- ══ SOL KENAR — 6 şekil ══ -->
        <svg class="deco deco-star-l1" viewBox="0 0 40 40" xmlns="http://www.w3.org/2000/svg">
            <path d="M20 0 L25 15 L40 20 L25 25 L20 40 L15 25 L0 20 L15 15 Z"/>
        </svg>
        <svg class="deco deco-circle-l1" viewBox="0 0 32 32" xmlns="http://www.w3.org/2000/svg">
            <circle cx="16" cy="16" r="16"/>
        </svg>
        <svg class="deco deco-tri-l1" viewBox="0 0 36 32" xmlns="http://www.w3.org/2000/svg">
            <polygon points="18,0 36,32 0,32"/>
        </svg>
        <svg class="deco deco-star-l2" viewBox="0 0 40 40" xmlns="http://www.w3.org/2000/svg">
            <path d="M20 0 L25 15 L40 20 L25 25 L20 40 L15 25 L0 20 L15 15 Z"/>
        </svg>
        <svg class="deco deco-circle-l2" viewBox="0 0 32 32" xmlns="http://www.w3.org/2000/svg">
            <circle cx="16" cy="16" r="16"/>
        </svg>
        <svg class="deco deco-tri-l2" viewBox="0 0 36 32" xmlns="http://www.w3.org/2000/svg">
            <polygon points="18,0 36,32 0,32"/>
        </svg>
        <svg class="deco deco-circle-l3" viewBox="0 0 32 32" xmlns="http://www.w3.org/2000/svg">
            <circle cx="16" cy="16" r="16"/>
        </svg>

        <!-- ══ SAĞ KENAR — 6 şekil ══ -->
        <svg class="deco deco-circle-r1" viewBox="0 0 32 32" xmlns="http://www.w3.org/2000/svg">
            <circle cx="16" cy="16" r="16"/>
        </svg>
        <svg class="deco deco-star-r1" viewBox="0 0 40 40" xmlns="http://www.w3.org/2000/svg">
            <path d="M20 0 L25 15 L40 20 L25 25 L20 40 L15 25 L0 20 L15 15 Z"/>
        </svg>
        <svg class="deco deco-tri-r1" viewBox="0 0 36 32" xmlns="http://www.w3.org/2000/svg">
            <polygon points="18,0 36,32 0,32"/>
        </svg>
        <svg class="deco deco-circle-r2" viewBox="0 0 32 32" xmlns="http://www.w3.org/2000/svg">
            <circle cx="16" cy="16" r="16"/>
        </svg>
        <svg class="deco deco-star-r2" viewBox="0 0 40 40" xmlns="http://www.w3.org/2000/svg">
            <path d="M20 0 L25 15 L40 20 L25 25 L20 40 L15 25 L0 20 L15 15 Z"/>
        </svg>
        <svg class="deco deco-tri-r2" viewBox="0 0 36 32" xmlns="http://www.w3.org/2000/svg">
            <polygon points="18,0 36,32 0,32"/>
        </svg>
        <svg class="deco deco-tri-r3" viewBox="0 0 36 32" xmlns="http://www.w3.org/2000/svg">
            <polygon points="18,0 36,32 0,32"/>
        </svg>

    </div>

    <!-- ─── SAYFA İÇERİĞİ ─── -->
    <div class="page-wrapper">
        <div class="container mt-4">
