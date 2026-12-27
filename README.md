# Apartman ve Site Aidat Yonetim Sistemi

PHP 8 + MySQL (PDO) ile gelistirilmis, daire sakinlerinin borc-alacak durumunu, aidat hareketlerini, gider ve makbuzlarini ile duyurulari yonetebildigi web uygulamasidir.

## Ozellikler

- Site : http://localhost/E-Ticaret%20ve%20Finans/public/index.php
- Admin ve Kullanici olmak uzere iki rol
- Oturum tabanli login/logout ve `password_hash()` ile sifre saklama
- Daire, kullanici, aidat hareketi, gider ve duyuru CRUD islemleri
- Kullaniciya gore borc-alacak bakiye hesaplama
- Gider filtreleme ve JPG/PNG/PDF makbuz yukleme
- Arama/filtreleme, duyuru panosu ve responsive arayuz
- PDO prepared statements, `htmlspecialchars()`, form dogrulama ve CSRF koruması

## Veritabani Tasarimi

`database/schema.sql` dosyasi `aidat_yonetim` veritabanini ve 5 iliskili tabloyu olusturur:

1. `users`
2. `apartments`
3. `dues_transactions`
4. `expenses`
5. `announcements`

Iliskiler: kullanicilarin daireleri, aidat hareketlerinin daireleri ve kayit olusturan kullanicilar, giderlerin kayit olusturan kullanicilar ve duyurularin kayit olusturan kullanicilarla yabanci anahtar iliskileri vardir.

## Kurulum

1. XAMPP'i kurun ve Apache ile MySQL/MariaDB servislerini baslatin.
2. Proje klasorunu XAMPP icindeki `htdocs` altina kopyalayin.
3. phpMyAdmin adresine (`http://localhost/phpmyadmin`) gidin.
4. `database/schema.sql` dosyasini phpMyAdmin'de iceri aktarın veya SQL sekmesine yapistirin.
5. Varsayilan MySQL baglanti ayarlari `root` kullanicisi ve bos sifredir.
6. Farkli ayar kullaniliyorsa ortam degiskenleri veya `src/config/database.php` icindeki ayarlar guncellenir:

```text
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=aidat_yonetim
DB_USER=root
DB_PASSWORD=
```

7. Uygulamayi tarayicidan acin:

```text
http://localhost/E-Ticaret%20ve%20Finans/public/login.php
```

## Demo Hesaplar

```text
Yonetici:
E-posta: admin@aidat.local
Sifre: admin123

Daire Sakini:
E-posta: ahmet@aidat.local
Sifre: sakin123
```

## Guvenlik Notlari

- Tum SQL sorgularinda PDO prepared statements kullanilir.
- Tum dinamik HTML ciktilari `htmlspecialchars()` ile encode edilir.
- Yonetici sayfalari `require_admin()` ile korunur.
- POST islemlerinde CSRF token kontrolu yapilir.
- Makbuz dosyalari uzanti ve MIME turune gore dogrulanir ve 5 MB ile sinirlanir.
- Yeni kullanici sifreleri `password_hash()` ile, giriste `password_verify()` ile kontrol edilir.

## GitHub Teslimi

```bash
git init
git add .
git commit -m "Aidat yonetim sistemi"
git branch -M main
git remote add origin https://github.com/KULLANICI_ADI/REPO_ADI.git
git push -u origin main
```

GitHub reposuna README, tum kaynak kodlar, `database/schema.sql` ve ekran goruntuleri eklenmelidir.
