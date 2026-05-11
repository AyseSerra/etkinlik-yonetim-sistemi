# Etkinlik Yönetim Sistemi

Etkinlikleri uçtan uca planlamanızı, bilet satışlarını takip etmenizi ve katılımcılarınızı kolayca yönetmenizi sağlayan bir web uygulamasıdır.

---

## Kurulum

### 1. Gerekli programlar

Aşağıdaki programların bilgisayarınızda kurulu olması gerekiyor:

- [XAMPP](https://www.apachefriends.org/tr/index.html) — PHP ve Apache için
- [SQL Server Express](https://www.microsoft.com/tr-tr/sql-server/sql-server-downloads) — veritabanı için
- [Git](https://git-scm.com/downloads) — projeyi indirmek için

---

### 2. Projeyi indirin

XAMPP'ın `htdocs` klasörünü açın (`C:\xampp\htdocs`), bu klasör içinde terminal açıp şu komutu çalıştırın:

```bash
git clone https://github.com/AyseSerra/etkinlik-yonetim-sistemi.git
```

---

### 3. Veritabanını oluşturun

SQL Server Management Studio'yu açın ve yeni bir veritabanı oluşturun:

```sql
CREATE DATABASE Etkinlik_Yonetim_Sistemi;
```

---

### 4. Veritabanı bağlantısını ayarlayın

`config/` klasörü içindeki `database.example.php` dosyasını kopyalayıp `database.php` olarak yeniden adlandırın. Sonra dosyayı bir metin editörüyle açıp şu satırı kendi sunucu adınıza göre düzenleyin:

```php
private $host = "SUNUCU_ADI";
```

Sunucu adınızı bilmiyorsanız SQL Server Management Studio'yu açın, bağlantı ekranındaki **"Sunucu adı"** alanında yazan değeri kopyalayın (genellikle `localhost\SQLEXPRESS` şeklindedir).

---

### 5. XAMPP'ı başlatın

XAMPP Control Panel'i açın ve **Apache**'yi başlatın.

---

### 6. Siteyi açın

Tarayıcınızda şu adrese gidin:

```
http://localhost/etkinlik-yonetim-sistemi
```

---

## Sorun yaşıyorsanız

- **Sayfa açılmıyorsa** — XAMPP'ta Apache'nin çalıştığından emin olun
- **Veritabanı bağlantı hatası alıyorsanız** — `database.php` içindeki sunucu adının doğru olduğunu kontrol edin
- **SQL Server bağlanamıyorsa** — SQL Server Configuration Manager'da TCP/IP protokolünün aktif olduğunu kontrol edin
