<?php
session_start();

// Tüm session verilerini temizle
$_SESSION = array();

// Session cookie'sini de sil
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Session'ı sonlandır
session_destroy();

// Başarı mesajı ile ana sayfaya yönlendir
session_start();
$_SESSION['success_message'] = 'Başarıyla çıkış yaptınız.';
header("Location: ../index.php");
exit;
?>