# Öğrenci Destek Talebi (Help Desk) Sistemi

PHP (PDO), MySQL (InnoDB) ve sade CSS ile geliştirilmiş, oturum ve rol tabanlı destek talebi yönetim uygulamasıdır.

## Özellikler
- **Talep Yönetimi (CRUD):** Yeni destek talebi oluşturma, listeleme, arama ve durum/öncelik filtreleme, durum güncelleme ve talep silme.
- **Talep Detay ve Yanıtlar:** Her talep için detay sayfası (`ticket.php`) ve `ticket_replies` tablosu üzerinden yanıt ekleme.
- **Kimlik Doğrulama ve Yetkilendirme:** `SESSION` tabanlı giriş/çıkış (`login.php`, `logout.php`, `auth.php`), `password_hash()` / `password_verify()` ile şifre güvenliği ve `admin` / `user` rol ayrımı.
- **Güvenlik Önlemleri:** SQL Injection koruması için PDO Prepared Statements, XSS koruması için `htmlspecialchars()` ve form girdi doğrulamaları.

## Veritabanı Yapısı
- `users`: `id`, `name`, `email`, `password`, `role`, `created_at`
- `tickets`: `id`, `user_id`, `customer_name`, `subject`, `priority`, `status`, `message`, `created_at`
- `ticket_replies`: `id`, `ticket_id`, `user_id`, `message`, `created_at`

## Kurulum (XAMPP)
1. Depoyu veya dosyaları `C:\xampp\htdocs\site\` klasörüne kopyalayın.
2. XAMPP üzerinden **Apache** ve **MySQL** servislerini başlatın.
3. phpMyAdmin'de veritabanını oluşturun ve `database.sql` dosyasını içe aktarın.
4. `db.php` içindeki veritabanı bağlantı bilgilerini (`dbname`, kullanıcı adı, şifre) kontrol edin.
5. Tarayıcıda `http://localhost/site/login.php` adresine gidin.

## Test Giriş Bilgileri
- **Yönetici (Admin):** `admin@helpdesk.local` / `123456`

## Ekran Görüntüleri
![Giriş Ekranı](screenshots/login.png)
![Talep Paneli](screenshots/dashboard.png)
![Talep Detay ve Yanıtlar](screenshots/ticket-detail.png)
