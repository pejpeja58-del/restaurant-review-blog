<?php

function admin_header(string $title, string $active = ''): void
{
    $user = current_user();
    $flash = take_flash();
    $pending = (int) db_value("SELECT COUNT(*) FROM reviews WHERE status = 'pending'");
    $sections = [
        'dashboard'   => ['index.php', 'Paneli'],
        'restaurants' => ['restaurants.php', 'Restorantet'],
        'categories'  => ['categories.php', 'Kategoritë'],
        'reviews'     => ['reviews.php', 'Vlerësimet'],
        'posts'       => ['posts.php', 'Blogu'],
        'link'        => ['link.php', 'Linku i hyrjes'],
    ];
    ?>
<!doctype html>
<html lang="sq">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($title) ?> | Paneli i adminit</title>
    <link rel="stylesheet" href="<?= e(url('css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('css/admin.css')) ?>">
</head>
<body>
<a class="skip-link" href="#main">Kalo te përmbajtja</a>
<header class="admin-bar">
    <div class="admin-bar-inner">
        <a class="admin-brand" href="<?= e(url('admin/index.php')) ?>">Paneli i adminit</a>
        <div class="admin-user">
            <span><?= e($user['name'] ?? '') ?></span>
            <a class="btn btn-ghost" href="<?= e(url('index.php')) ?>">Shiko portalin</a>
            <form method="post" action="<?= e(url('logout.php')) ?>" class="nav-form">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-ghost">Dil</button>
            </form>
        </div>
        <nav class="admin-nav" aria-label="Paneli">
            <?php foreach ($sections as $key => [$path, $label]): ?>
                <a href="<?= e(url('admin/' . $path)) ?>"<?= $key === $active ? ' aria-current="page"' : '' ?>>
                    <?= e($label) ?>
                    <?php if ($key === 'reviews' && $pending > 0): ?>
                        <span class="count" aria-label="<?= $pending ?> në pritje"><?= $pending ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>
    </div>
</header>
<div class="qilim" aria-hidden="true"></div>
<main id="main" class="admin-main">
    <?php if ($flash): ?>
        <p class="flash flash-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></p>
    <?php endif; ?>
    <?php
}

function admin_footer(): void
{
    echo "</main>\n</body>\n</html>\n";
}

// Butonat "Mirato" dhe "Refuzo" për një vlerësim; dërgohen me POST te admin/reviews.php.
function moderation_buttons(int $id, string $status, string $return): string
{
    $actions = [
        'approved' => ['Mirato', 'btn-primary'],
        'rejected' => ['Refuzo', 'btn-delete'],
    ];

    $html = '';
    foreach ($actions as $target => [$label, $class]) {
        if ($status === $target) {
            continue;
        }
        $html .= '<form method="post" action="' . e(url('admin/reviews.php')) . '" class="inline-form-tight">'
            . csrf_field()
            . '<input type="hidden" name="id" value="' . $id . '">'
            . '<input type="hidden" name="status" value="' . $target . '">'
            . '<input type="hidden" name="return" value="' . e($return) . '">'
            . '<button type="submit" class="btn btn-sm ' . $class . '">' . $label . '</button>'
            . '</form>';
    }

    return $html;
}
