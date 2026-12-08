# Sanōma — Coffee & Matcha Bar

PHP + SQLite, tanpa framework dan tanpa build step. Butuh PHP 8.1+ dengan ekstensi pdo_sqlite dan gd.

## Menjalankan

XAMPP: `sudo /opt/lampp/lampp startapache`, lalu buka http://localhost/sanoma/
Tanpa Apache: `/opt/lampp/bin/php -S localhost:8000 router.php`, lalu buka http://localhost:8000/

Dashboard: `/admin/`. Kunjungan pertama diminta membuat akun admin (hanya bisa dari localhost).

## Halaman

Beranda, Menu, Blogs (`blogs.php`, `blog.php`), dan Tentang. Blog ditulis lewat `/admin/blog.php`.
Halaman link untuk bio media sosial ada di `links.php`, diatur lewat `/admin/links.php`.

## Izin folder

Apache XAMPP berjalan sebagai user `daemon`, jadi `data/` dan `uploads/` harus bisa ditulis:

    chmod 777 data uploads
    chmod 666 data/sanoma.sqlite   # jika file sudah ada

Itu cukup untuk komputer lokal. Di server produksi, ubah pemilik folder ke user web server
(`chown`) dan gunakan 750/640.

## Backup

Salin `data/sanoma.sqlite` dan folder `uploads/`.

## Font

Website memakai Roboto Mono. Font aksen "Rindu Hujan" di paket aset adalah versi DEMO
(hanya untuk pemakaian pribadi), jadi tidak disertakan. Beli lisensinya dulu bila ingin dipakai.
