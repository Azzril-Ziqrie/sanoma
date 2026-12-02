<?php
declare(strict_types=1);

function install_schema(PDO $pdo): void
{
    $pdo->beginTransaction();
    $pdo->exec('
        CREATE TABLE IF NOT EXISTS users (id INTEGER PRIMARY KEY, username TEXT NOT NULL UNIQUE, password TEXT NOT NULL);
        CREATE TABLE IF NOT EXISTS settings (key TEXT PRIMARY KEY, value TEXT NOT NULL);
        CREATE TABLE IF NOT EXISTS menu_items (
            id INTEGER PRIMARY KEY, name TEXT NOT NULL, category TEXT NOT NULL, description TEXT NOT NULL DEFAULT "",
            price INTEGER NOT NULL DEFAULT 0, photo TEXT, available INTEGER NOT NULL DEFAULT 1,
            featured INTEGER NOT NULL DEFAULT 0, sort INTEGER NOT NULL DEFAULT 0
        );
        CREATE TABLE IF NOT EXISTS interviews (
            id INTEGER PRIMARY KEY, slug TEXT NOT NULL UNIQUE, name TEXT NOT NULL, role TEXT NOT NULL DEFAULT "",
            title TEXT NOT NULL, intro TEXT NOT NULL DEFAULT "", quote TEXT NOT NULL DEFAULT "",
            favorite TEXT NOT NULL DEFAULT "", qa TEXT NOT NULL DEFAULT "[]", photo TEXT,
            published INTEGER NOT NULL DEFAULT 0, date TEXT NOT NULL
        );
    ');

    $set = $pdo->prepare('INSERT OR IGNORE INTO settings (key, value) VALUES (?, ?)');
    foreach ([
        'tagline'   => "Coffee & Matcha Bar",
        'hours'     => "Setiap hari\n08.00 – 22.00",
        'address'   => "Alamat toko\n(isi lewat dashboard)",
        'maps_url'  => '',
        'instagram' => '',
        'whatsapp'  => '',
        'about'     => "Sanōma adalah bar kopi dan matcha.\n\nCeritakan kisah toko kamu di sini — teks ini bisa diubah lewat dashboard, menu Pengaturan.",
        'hero'      => '',
        'about_photo' => '',
    ] as $k => $v) {
        $set->execute([$k, $v]);
    }

    if (!$pdo->query('SELECT COUNT(*) FROM menu_items')->fetchColumn()) {
        $item = $pdo->prepare('INSERT INTO menu_items (name, category, description, price, featured, sort) VALUES (?,?,?,?,?,?)');
        foreach ([
            ['Espresso', 'Coffee', 'Contoh menu — ganti lewat dashboard.', 20000, 0, 1],
            ['Es Kopi Susu Sanōma', 'Coffee', 'Espresso, susu segar, gula aren.', 28000, 1, 2],
            ['Americano', 'Coffee', 'Panas atau dingin.', 25000, 0, 3],
            ['Matcha Latte', 'Matcha', 'Matcha dan susu segar.', 35000, 1, 4],
            ['Usucha', 'Matcha', 'Matcha tipis yang diaduk dengan chasen.', 32000, 0, 5],
            ['Butter Croissant', 'Pastry', 'Contoh menu pendamping.', 27000, 0, 6],
        ] as $row) {
            $item->execute($row);
        }
    }

    if (!$pdo->query('SELECT COUNT(*) FROM interviews')->fetchColumn()) {
        $pdo->prepare('INSERT INTO interviews (slug, name, role, title, intro, quote, favorite, qa, published, date) VALUES (?,?,?,?,?,?,?,?,?,?)')
            ->execute([
                'contoh-wawancara', 'Nama Barista', 'Head Barista',
                'Contoh wawancara: di balik bar Sanōma',
                'Ini contoh tampilan wawancara. Edit atau hapus lewat dashboard.',
                'Tulis satu kutipan yang paling berkesan di sini.',
                'Matcha Latte',
                json_encode([
                    ['q' => 'Kapan pertama kali jatuh cinta dengan kopi?', 'a' => 'Jawaban barista ditulis di sini.'],
                    ['q' => 'Minuman apa yang wajib dicoba pengunjung baru?', 'a' => 'Jawaban barista ditulis di sini.'],
                ], JSON_UNESCAPED_UNICODE),
                1, date('Y-m-d'),
            ]);
    }
    $pdo->commit();
}
