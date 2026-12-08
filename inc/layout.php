<?php
declare(strict_types=1);

/** @param string $theme 'photo' (full-bleed, light text) or 'paper' (cream page, dark text) */
function public_pages(): array
{
    $pages = [];
    foreach (['tentang' => 'about.php', 'menu' => 'menu.php', 'booking' => 'booking.php', 'store' => 'store.php',
              'press' => 'press.php', 'blog' => 'journal.php', 'events' => 'events.php'] as $key => $href) {
        if ($key === 'menu' || setting("show_$key") === '1') $pages[$key] = $href;
    }
    return $pages;
}

function social_links(): array
{
    $ig = ltrim(setting('instagram'), '@');
    $wa = preg_replace('/\D/', '', setting('whatsapp'));
    return array_filter([
        'Instagram' => $ig ? 'https://instagram.com/' . rawurlencode($ig) : '',
        'WhatsApp' => $wa ? 'https://wa.me/' . $wa : '',
    ]);
}

function logo_mark(): string
{
    $logo = setting('logo');
    if ($logo) return '<img src="' . e(photo_url($logo)) . '" alt="' . e(setting('site_name')) . '">';
    return '<span class="mark mark-submark" role="img" aria-label="' . e(setting('site_name')) . '"></span>';
}

/** @param string $theme 'photo' (full-bleed, light text) or 'paper' (content page) */
function page_start(string $title, string $active = '', string $theme = 'paper', string $description = ''): void
{
    $site = setting('site_name');
    $maps = safe_link(setting('maps_url'));
    $loader = setting('loader') === '1' && $active !== 'menu'; // a QR scan lands straight on the menu
    $pages = public_pages();
    ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="color-scheme" content="light dark">
<title><?= e($title ? "$title — $site" : "$site — " . setting('tagline')) ?></title>
<meta name="description" content="<?= e($description ?: setting('description')) ?>">
<link rel="icon" href="<?= asset('assets/img/favicon.png') ?>">
<link rel="stylesheet" href="<?= asset('assets/css/site.css') ?>">
<style><?= accent_style() ?></style>
<?php if ($loader): ?>
<link rel="preload" as="image" href="<?= e(setting('loader_image') ? photo_url(setting('loader_image')) : url('assets/img/loader/hand-walk.png')) ?>">
<script>
// Intro: first visit<?= setting('loader_refresh') === '1' ? ' and every refresh' : '' ?>; add ?loader to the address to replay it.
(function () {
    var seen; try { seen = sessionStorage.getItem('sanomaIntro'); } catch (e) {}
    var nav = performance.getEntriesByType('navigation')[0];
    var again = <?= setting('loader_refresh') === '1' ? 'true' : 'false' ?> && nav && nav.type === 'reload';
    if (/[?&]loader\b/.test(location.search) || ((!seen || again) && !matchMedia('(prefers-reduced-motion: reduce)').matches)) {
        var c = document.documentElement.classList;
        c.add('loading', 'intro');
        setTimeout(function () { c.remove('loading'); }, 8000);
    }
})();
</script>
<?php endif ?>
</head>
<body class="theme-<?= e($theme) ?>">
<?php if ($loader) loader() ?>
<a class="skip" href="#main">Skip to content</a>

<header class="side">
    <a class="logo" href="<?= url() ?>"><?php if ($theme === 'photo'): // home uses the wordmark ?><span class="mark mark-wordmark" role="img" aria-label="<?= e($site) ?>"></span><?php else: ?><?= logo_mark() ?><?php endif ?></a>

    <nav class="nav" aria-label="Main">
        <?php foreach ($pages as $key => $href): ?>
            <a href="<?= url($href) ?>"<?= $active === $key ? ' aria-current="page"' : '' ?>><?= e(setting("nav_$key")) ?></a>
        <?php endforeach ?>
        <?php foreach (social_links() as $label => $href): ?><a href="<?= e($href) ?>" target="_blank" rel="noopener"><?= $label ?></a><?php endforeach ?>
    </nav>

    <div class="info">
        <p><?= e(setting('tagline')) ?></p>
        <p><?= nl2br(e(setting('hours'))) ?></p>
        <p><?php if ($maps): ?><a href="<?= e($maps) ?>" target="_blank" rel="noopener"><?= nl2br(e(setting('address'))) ?></a><?php else: ?><?= nl2br(e(setting('address'))) ?><?php endif ?></p>
        <?php if ($theme === 'photo' && setting('cta_label') !== ''): ?><p><a class="button" href="<?= url(setting('show_booking') === '1' ? 'booking.php' : 'menu.php') ?>"><?= e(setting('cta_label')) ?></a></p><?php endif ?>
        <?php if ($theme === 'photo' && social_links()): ?><p class="social"><?php foreach (social_links() as $label => $href): ?><a href="<?= e($href) ?>" target="_blank" rel="noopener"><?= $label ?></a><?php endforeach ?></p><?php endif ?>
    </div>
</header>

<?php
    // Phones: four direct tabs, the rest under "More".
    $main = array_intersect_key($pages, array_flip(['menu', 'booking', 'store']));
    $more = array_diff_key($pages, $main);
?>
<nav class="tabbar" aria-label="Navigation">
    <a href="<?= url() ?>"<?= $theme === 'photo' ? ' aria-current="page"' : '' ?>><?= e(setting('nav_home')) ?></a>
    <?php foreach ($main as $key => $href): ?>
        <a href="<?= url($href) ?>"<?= $active === $key ? ' aria-current="page"' : '' ?>><?= e(setting("nav_$key")) ?></a>
    <?php endforeach ?>
    <?php if ($more): ?>
    <details class="more">
        <summary<?= isset($more[$active]) ? ' aria-current="true"' : '' ?>>More</summary>
        <div><?php foreach ($more as $key => $href): ?>
            <a href="<?= url($href) ?>"<?= $active === $key ? ' aria-current="page"' : '' ?>><?= e(setting("nav_$key")) ?></a>
        <?php endforeach ?></div>
    </details>
    <?php endif ?>
</nav>

<main id="main">
<?php
}

/** Intro screen: the fingers "walk" while the letters S-A-N-O-M-A go one lap, then the logo moves to the corner. */
function loader(): void
{
    // [file, left, top, width, height] on the 640x606 logo canvas
    $letters = [['p6', 0, 293, 50, 115], ['p3', 74, 28, 74, 119], ['p2', 462, 8, 108, 95],
                ['p5', 566, 226, 74, 95], ['p1', 372, 433, 145, 138], ['p4', 119, 488, 73, 118]];
    $pct = fn(float $v, int $of) => round($v / $of * 100, 3) . '%';
    ?>
<div id="loader" aria-hidden="true" title="Tap to skip">
    <div class="stage">
    <?php if (setting('loader_image')): ?>
        <img src="<?= e(photo_url(setting('loader_image'))) ?>" alt="">
    <?php else: ?>
        <span class="hand" style="left:<?= $pct(117, 640) ?>;top:<?= $pct(-24, 606) ?>;width:<?= $pct(398, 640) ?>;height:<?= $pct(480, 606) ?>"></span>
        <?php foreach ($letters as [$file, $x, $y, $w, $h]): ?>
        <span class="letter" data-x="<?= $x + $w / 2 ?>" data-y="<?= $y + $h / 2 ?>" data-w="<?= $w ?>" data-h="<?= $h ?>"
              style="left:<?= $pct($x, 640) ?>;top:<?= $pct($y, 606) ?>;width:<?= $pct($w, 640) ?>;height:<?= $pct($h, 606) ?>;--m:url('<?= url("assets/img/loader/$file.png") ?>')"></span>
        <?php endforeach ?>
    <?php endif ?>
    </div>
</div>
<script src="<?= asset('assets/js/loader.js') ?>"></script>
    <?php
}

function page_end(): void
{
    ?>
</main>
<script src="<?= asset('assets/js/site.js') ?>"></script>
</body>
</html>
<?php
}

function not_found(): never
{
    http_response_code(404);
    page_start('Not found');
    echo '<div class="content"><h1>Page not found.</h1><p><a class="u" href="' . url() . '">Back to home</a></p></div>';
    page_end();
    exit;
}
