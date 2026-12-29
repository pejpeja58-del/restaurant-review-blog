<?php

function page_header(string $title, string $active = ''): void
{
    $user = current_user();
    $flash = take_flash();
    $site = config('site_name', 'Sofra');
    $link = function (string $path, string $label, string $key) use ($active): string {
        $current = $key === $active ? ' aria-current="page"' : '';
        return '<a href="' . e(url($path)) . '"' . $current . '>' . e($label) . '</a>';
    };
    ?>
<!doctype html>
<html lang="sq">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> | <?= e($site) ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
</head>
<body>
<a class="skip-link" href="#main">Kalo te përmbajtja</a>
<header class="site-bar">
    <div class="wrap site-bar-inner">
        <a class="brand" href="<?= e(url('index.php')) ?>">
            <?= e($site) ?>
            <small>Restorante · Vlerësime · Blog</small>
        </a>
        <nav class="site-nav" aria-label="Navigimi kryesor">
            <?= $link('index.php', 'Restorantet', 'restaurants') ?>
            <?= $link('blog.php', 'Blogu', 'blog') ?>
            <?php if ($user && $user['role'] === 'admin'): ?>
                <?= $link('admin/index.php', 'Paneli i adminit', 'admin') ?>
            <?php elseif ($user): ?>
                <?= $link('my_reviews.php', 'Vlerësimet e mia', 'my_reviews') ?>
            <?php endif; ?>
            <?php if ($user): ?>
                <?php if ($user['role'] === 'user'): ?>
                    <a class="nav-user" href="<?= e(url('account.php')) ?>" title="Llogaria ime"<?= $active === 'account' ? ' aria-current="page"' : '' ?>><span class="sr-only">Llogaria ime: </span><?= e($user['name']) ?></a>
                <?php else: ?>
                    <span class="nav-user"><?= e($user['name']) ?></span>
                <?php endif; ?>
                <form method="post" action="<?= e(url('logout.php')) ?>" class="nav-form">
                    <?= csrf_field() ?>
                    <button type="submit" class="nav-button">Dil</button>
                </form>
            <?php else: ?>
                <?= $link('login.php', 'Hyr', 'login') ?>
                <a class="nav-cta" href="<?= e(url('register.php')) ?>"<?= $active === 'register' ? ' aria-current="page"' : '' ?>>Regjistrohu</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<div class="qilim" aria-hidden="true"></div>
<?php if ($flash): ?>
<div class="wrap">
    <p class="flash flash-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></p>
</div>
<?php endif;
}

function page_footer(): void
{
    ?>
<footer class="site-footer">
    <div class="wrap">
        <p><strong><?= e(config('site_name', 'Sofra')) ?></strong> · Projekt studentor (Project Task 07).
           Restorantet, përdoruesit dhe vlerësimet janë fiktive.</p>
        <nav class="legal-links" aria-label="Informata ligjore">
            <a href="<?= e(url('kushtet.php')) ?>">Kushtet e përdorimit</a>
            <a href="<?= e(url('privatesia.php')) ?>">Privatësia</a>
            <a href="<?= e(url('cookies.php')) ?>">Cookies</a>
        </nav>
    </div>
</footer>
</body>
</html>
<?php
}

// Ndërpret faqen me një mesazh të qartë (400, 403, 404, 413).
function abort(int $code, string $message): void
{
    $titles = [
        400 => 'Kërkesa nuk u pranua', 403 => 'Nuk ke qasje', 404 => 'Faqja nuk u gjet',
        413 => 'Skedari është shumë i madh',
    ];
    $title = $titles[$code] ?? 'Gabim';

    http_response_code($code);
    page_header($title);
    ?>
<main id="main" class="wrap narrow page">
    <div class="panel">
        <h1><?= e($title) ?></h1>
        <p><?= e($message) ?></p>
        <a class="btn btn-secondary" href="<?= e(url('index.php')) ?>">Kthehu te faqja kryesore</a>
    </div>
</main>
<?php
    page_footer();
    exit;
}

function show_errors(array $errors): void
{
    if (!$errors) {
        return;
    }

    echo '<ul class="errors" role="alert">';
    foreach ($errors as $error) {
        echo '<li>' . e($error) . '</li>';
    }
    echo '</ul>';
}

// Yjet si figurë: mbushja llogaritet nga vlera, p.sh. 4,3 nga 5.
function stars($rating, ?string $label = null): string
{
    $value = max(0, min(5, (float) $rating));
    $label ??= 'Vlerësimi ' . format_rating($value) . ' nga 5 yje';

    return '<span class="stars r-' . (int) round($value * 10) . '" role="img" aria-label="' . e($label) . '"></span>';
}

function status_badge(string $status): string
{
    $labels = [
        'pending'   => 'Në pritje',
        'approved'  => 'Miratuar',
        'rejected'  => 'Refuzuar',
        'draft'     => 'Draft',
        'published' => 'Publikuar',
    ];

    return '<span class="badge badge-' . e($status) . '">' . e($labels[$status] ?? $status) . '</span>';
}

function restaurant_photo(array $restaurant, string $class): string
{
    $src = image_url($restaurant['image'] ?? null);
    if ($src !== '') {
        return '<img class="' . e($class) . '" src="' . e($src) . '" alt="' . e($restaurant['name']) . '" loading="lazy">';
    }

    $initial = mb_strtoupper(mb_substr((string) $restaurant['name'], 0, 1));

    return '<div class="' . e($class) . ' photo-empty" aria-hidden="true"><span>' . e($initial) . '</span></div>';
}
