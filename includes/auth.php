<?php
/**
 * ============================================================
 * RBAC Auth Helper — includes/auth.php
 * Etkinlik Yönetim Sistemi
 * ============================================================
 *
 * KULLANIM:
 *   require_once '../includes/auth.php';
 *
 *   requireLogin();                    // Giriş zorunlu
 *   requireRole('admin');              // Tek rol
 *   requireRole(['admin','manager']);  // Birden fazla rol
 *   requirePermission('event.create'); // Yetki kontrolü
 *   canDo('event.edit')                // Bool, UI için
 *   isOwner($etkinlik['manager_id'])   // Kaynak sahibi mi?
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ────────────────────────────────────────────────────────────
// ROL HİYERARŞİSİ (düşük sayı = daha yetkili)
// ────────────────────────────────────────────────────────────
const ROLE_HIERARCHY = [
    'admin'   => 1,
    'manager' => 2,
    'staff'   => 3,
    'user'    => 4,
];

// ────────────────────────────────────────────────────────────
// HER ROLÜN YETKİLERİ (DB'siz hızlı kontrol için cache)
// ────────────────────────────────────────────────────────────
const ROLE_PERMISSIONS = [
    'admin' => [
        'event.view', 'event.create', 'event.edit', 'event.delete', 'event.manage_own',
        'user.view', 'user.manage',
        'ticket.view', 'ticket.manage',
        'sponsor.view', 'sponsor.manage',
        'report.view', 'admin.panel',
    ],
    'manager' => [
        'event.view', 'event.create', 'event.edit', 'event.manage_own',
        'ticket.view',
        'sponsor.view',
        'report.view',
    ],
    'staff' => [
        'event.view',
        'ticket.view',
        'sponsor.view',
    ],
    'user' => [
        'event.view',
        'ticket.view',
    ],
];

// ════════════════════════════════════════════════════════════
// 1. GİRİŞ ZORUNLU — giriş yoksa login'e yönlendir
// ════════════════════════════════════════════════════════════
function requireLogin(string $redirect = '../pages/login.php'): void
{
    if (empty($_SESSION['user_id']) && $_SESSION['user_id'] !== 0) {
        $_SESSION['error_message'] = 'Bu sayfayı görüntülemek için giriş yapmalısınız.';
        header('Location: ' . $redirect);
        exit;
    }
}

// ════════════════════════════════════════════════════════════
// 2. ROL ZORUNLU — tek veya çoklu rol
//    Kullanım: requireRole('admin')
//              requireRole(['admin', 'manager'])
// ════════════════════════════════════════════════════════════
function requireRole($roles, string $redirect = '../pages/login.php'): void
{
    requireLogin($redirect);

    $currentRole = $_SESSION['user_role'] ?? 'user';

    if (is_string($roles)) {
        $roles = [$roles];
    }

    if (!in_array($currentRole, $roles, true)) {
        $_SESSION['error_message'] = 'Bu işlem için yetkiniz bulunmamaktadır.';
        // Yetkisiz kullanıcıyı uygun sayfaya gönder
        $fallback = ($currentRole === 'user') ? '../index.php' : '../pages/dashboard.php';
        header('Location: ' . $fallback);
        exit;
    }
}

// ════════════════════════════════════════════════════════════
// 3. YETKİ ZORUNLU — belirli bir izin gerekli
//    Kullanım: requirePermission('event.create')
// ════════════════════════════════════════════════════════════
function requirePermission(string $permission, string $redirect = '../index.php'): void
{
    requireLogin();

    if (!canDo($permission)) {
        $_SESSION['error_message'] = "Bu işlem için '$permission' yetkisi gereklidir.";
        header('Location: ' . $redirect);
        exit;
    }
}

// ════════════════════════════════════════════════════════════
// 4. YETKİ KONTROL (bool) — UI'da göster/gizle için
//    Kullanım: if (canDo('event.delete')) { ... }
// ════════════════════════════════════════════════════════════
function canDo(string $permission): bool
{
    $role = $_SESSION['user_role'] ?? 'user';
    $perms = ROLE_PERMISSIONS[$role] ?? [];
    return in_array($permission, $perms, true);
}

// ════════════════════════════════════════════════════════════
// 5. ROL KARŞILAŞTIRMA — en az belirtilen düzeyde mi?
//    Kullanım: hasMinRole('manager')  → manager veya admin döner true
// ════════════════════════════════════════════════════════════
function hasMinRole(string $minRole): bool
{
    $currentRole = $_SESSION['user_role'] ?? 'user';
    $current = ROLE_HIERARCHY[$currentRole] ?? 99;
    $required = ROLE_HIERARCHY[$minRole] ?? 99;
    return $current <= $required;
}

// ════════════════════════════════════════════════════════════
// 6. KAYNAK SAHİBİ Mİ? — manager kendi etkinliğini mi görüyor?
//    Kullanım: isOwner($etkinlik['manager_id'])
// ════════════════════════════════════════════════════════════
function isOwner(?int $ownerId): bool
{
    if ($ownerId === null) return false;
    return (int)($_SESSION['user_id'] ?? -1) === $ownerId;
}

// ════════════════════════════════════════════════════════════
// 7. ADMIN VEYA SAHİP — admin her şeyi görür, manager sadece kendisini
// ════════════════════════════════════════════════════════════
function isAdminOrOwner(?int $ownerId): bool
{
    $role = $_SESSION['user_role'] ?? 'user';
    return $role === 'admin' || isOwner($ownerId);
}

// ════════════════════════════════════════════════════════════
// 8. MEVCUT KULLANICI BİLGİLERİ
// ════════════════════════════════════════════════════════════
function currentUser(): array
{
    return [
        'id'    => $_SESSION['user_id']    ?? null,
        'name'  => $_SESSION['user_name']  ?? 'Misafir',
        'email' => $_SESSION['user_email'] ?? '',
        'role'  => $_SESSION['user_role']  ?? 'user',
    ];
}

function currentRole(): string
{
    return $_SESSION['user_role'] ?? 'user';
}

function isLoggedIn(): bool
{
    return isset($_SESSION['user_id']);
}

function isAdmin(): bool
{
    return currentRole() === 'admin';
}

function isManager(): bool
{
    return in_array(currentRole(), ['admin', 'manager'], true);
}
