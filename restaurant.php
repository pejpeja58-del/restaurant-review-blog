<?php
require __DIR__ . '/includes/app.php';

$id = to_id($_GET['id'] ?? null);

$restaurant = db_one(
    'SELECT r.id, r.name, r.city, r.address, r.description, r.image, c.name AS category_name,
            s.avg_rating, COALESCE(s.review_count, 0) AS review_count
     FROM restaurants r
     JOIN categories c ON c.id = r.category_id
     ' . APPROVED_STATS_JOIN . '
     WHERE r.id = ?',
    [$id]
);
if (!$restaurant) {
    abort(404, 'Ky restorant nuk ekziston ose është fshirë.');
}

$user = current_user();
$canReview = $user !== null && $user['role'] === 'user';
$selfPath = 'restaurant.php?id=' . $id;

$myReview = $canReview
    ? db_one('SELECT id, rating, comment, status FROM reviews WHERE restaurant_id = ? AND user_id = ?', [$id, $user['id']])
    : null;

$values = ['rating' => (int) ($myReview['rating'] ?? 0), 'comment' => $myReview['comment'] ?? ''];
$errors = [];

if (is_post()) {
    verify_csrf();

    if ($user === null) {
        flash('Hyr në llogari për të lënë vlerësim.', 'error');
        redirect('login.php?next=' . rawurlencode($selfPath));
    }
    if (!$canReview) {
        abort(403, 'Administratorët i moderojnë vlerësimet, por nuk lënë vlerësime vetë.');
    }

    $rating = filter_var($_POST['rating'] ?? null, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 5],
    ]);
    $values = ['rating' => $rating === false ? 0 : $rating, 'comment' => post_text('comment')];

    if ($rating === false) {
        $errors[] = 'Zgjidh nga 1 deri në 5 yje.';
    }
    $length = mb_strlen($values['comment']);
    if ($length < 10) {
        $errors[] = 'Komenti duhet të ketë së paku 10 shenja.';
    } elseif ($length > 1000) {
        $errors[] = 'Komenti mund të ketë më së shumti 1000 shenja.';
    }

    if (!$errors) {
        if ($myReview) {
            // Çdo ndryshim e kthen vlerësimin në pritje, derisa ta miratojë sërish admini.
            db_run(
                "UPDATE reviews SET rating = ?, comment = ?, status = 'pending', updated_at = NOW()
                 WHERE id = ? AND user_id = ?",
                [$rating, $values['comment'], $myReview['id'], $user['id']]
            );
            flash('Vlerësimi u ndryshua dhe pret sërish miratimin e administratorit.');
        } else {
            db_run(
                'INSERT INTO reviews (restaurant_id, user_id, rating, comment) VALUES (?, ?, ?, ?)',
                [$id, $user['id'], $rating, $values['comment']]
            );
            flash('Faleminderit! Vlerësimi yt do të shfaqet pasi ta miratojë administratori.');
        }
        redirect($selfPath . '#vleresimi-im');
    }
}

$reviews = db_all(
    "SELECT rv.rating, rv.comment, rv.created_at, rv.updated_at, u.name AS user_name
     FROM reviews rv
     JOIN users u ON u.id = rv.user_id
     WHERE rv.restaurant_id = ? AND rv.status = 'approved'
     ORDER BY COALESCE(rv.updated_at, rv.created_at) DESC",
    [$id]
);

$distribution = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
foreach ($reviews as $review) {
    $distribution[(int) $review['rating']]++;
}

$posts = db_all(
    "SELECT id, title, content, created_at FROM posts
     WHERE restaurant_id = ? AND status = 'published'
     ORDER BY created_at DESC",
    [$id]
);

$statusNotes = [
    'pending'  => 'Vlerësimi yt pret miratimin e administratorit dhe ende nuk shfaqet publikisht.',
    'approved' => 'Vlerësimi yt është publik. Nëse e ndryshon, kthehet në pritje derisa të miratohet sërish.',
    'rejected' => 'Administratori e refuzoi këtë vlerësim. Mund ta ndryshosh dhe ta dërgosh përsëri.',
];

page_header($restaurant['name'], 'restaurants');
?>
<main id="main" class="wrap narrow page">
    <p class="crumbs"><a href="index.php">← Të gjitha restorantet</a></p>

    <article>
        <?= restaurant_photo($restaurant, 'detail-photo') ?>
        <header class="detail-head">
            <p class="eyebrow"><?= e($restaurant['category_name']) ?></p>
            <h1><?= e($restaurant['name']) ?></h1>
            <p class="address"><?= e($restaurant['address']) ?>, <?= e($restaurant['city']) ?></p>
            <div class="rating-summary">
                <?php if ((int) $restaurant['review_count'] > 0): ?>
                    <span class="big"><?= format_rating($restaurant['avg_rating']) ?></span>
                    <?= stars($restaurant['avg_rating']) ?>
                    <span class="muted">nga <?= count_label((int) $restaurant['review_count'], 'vlerësim i miratuar', 'vlerësime të miratuara') ?></span>
                <?php else: ?>
                    <span class="muted">Ende pa vlerësime të miratuara.</span>
                <?php endif; ?>
            </div>
        </header>
        <div class="prose"><?= paragraphs($restaurant['description']) ?></div>
    </article>

    <section class="section" aria-labelledby="reviews-title">
        <h2 class="section-title" id="reviews-title">Vlerësimet</h2>
        <?php if (!$reviews): ?>
            <p class="empty">Ende nuk ka vlerësime të miratuara për këtë restorant.</p>
        <?php else: ?>
            <ul class="distribution" aria-label="Sa vlerësime ka për çdo numër yjesh">
                <?php foreach ($distribution as $starCount => $total): ?>
                    <li>
                        <span><?= $starCount ?> ★</span>
                        <span class="bar"><span class="w-<?= (int) round($total / count($reviews) * 20) * 5 ?>"></span></span>
                        <span class="muted"><?= $total ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
            <ol class="review-list">
                <?php foreach ($reviews as $review): ?>
                    <li class="review">
                        <div class="review-head">
                            <strong><?= e($review['user_name']) ?></strong>
                            <?= stars($review['rating'], $review['rating'] . ' nga 5 yje') ?>
                            <span class="review-date">
                                <?= e(format_date($review['created_at'])) ?><?= $review['updated_at'] ? ' · ndryshuar' : '' ?>
                            </span>
                        </div>
                        <p><?= nl2br(e($review['comment']), false) ?></p>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </section>

    <section class="section panel" id="vleresimi-im" aria-labelledby="my-review-title">
        <?php if ($canReview): ?>
            <h2 class="panel-title" id="my-review-title"><?= $myReview ? 'Vlerësimi yt' : 'Lër vlerësimin tënd' ?></h2>
            <?php if ($myReview): ?>
                <p class="my-review-status">
                    <?= status_badge($myReview['status']) ?>
                    <span><?= e($statusNotes[$myReview['status']] ?? '') ?></span>
                </p>
            <?php endif; ?>
            <?php show_errors($errors); ?>
            <form method="post" action="<?= e($selfPath) ?>#vleresimi-im">
                <?= csrf_field() ?>
                <fieldset class="star-input">
                    <legend>Sa yje i jep?</legend>
                    <div class="star-options">
                        <?php for ($i = 5; $i >= 1; $i--): ?>
                            <input type="radio" class="sr-only" id="star-<?= $i ?>" name="rating" value="<?= $i ?>"
                                   <?= $values['rating'] === $i ? 'checked' : '' ?> required>
                            <label for="star-<?= $i ?>" title="<?= $i ?> <?= $i === 1 ? 'yll' : 'yje' ?>">
                                <span aria-hidden="true">★</span><span class="sr-only"><?= $i ?> <?= $i === 1 ? 'yll' : 'yje' ?></span>
                            </label>
                        <?php endfor; ?>
                    </div>
                </fieldset>
                <label class="field">
                    <span>Komenti</span>
                    <textarea name="comment" minlength="10" maxlength="1000" rows="5" required><?= e($values['comment']) ?></textarea>
                    <small class="hint">10 deri në 1000 shenja. Vlerësimi shfaqet publikisht pasi ta miratojë administratori.</small>
                </label>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><?= $myReview ? 'Ruaj ndryshimet' : 'Dërgo vlerësimin' ?></button>
                    <?php if ($myReview): ?>
                        <a class="btn btn-delete" href="review_delete.php?id=<?= (int) $myReview['id'] ?>">Fshi vlerësimin</a>
                    <?php endif; ?>
                </div>
            </form>
        <?php elseif ($user !== null): ?>
            <h2 class="panel-title" id="my-review-title">Moderimi</h2>
            <p>Si administrator nuk lë vlerësime. Vlerësimet për këtë restorant i miraton ose i refuzon te
               <a href="admin/reviews.php">moderimi i vlerësimeve</a>.</p>
        <?php else: ?>
            <h2 class="panel-title" id="my-review-title">Lër vlerësimin tënd</h2>
            <p>Hyr ose krijo një llogari falas për të dhënë 1–5 yje dhe koment.</p>
            <div class="form-actions">
                <a class="btn btn-primary" href="login.php?next=<?= e(rawurlencode($selfPath)) ?>">Hyr</a>
                <a class="btn btn-secondary" href="register.php?next=<?= e(rawurlencode($selfPath)) ?>">Regjistrohu</a>
            </div>
        <?php endif; ?>
    </section>

    <?php if ($posts): ?>
        <section class="section" aria-labelledby="posts-title">
            <h2 class="section-title" id="posts-title">Nga blogu</h2>
            <ul class="mini-posts">
                <?php foreach ($posts as $post): ?>
                    <li>
                        <a href="post.php?id=<?= (int) $post['id'] ?>"><?= e($post['title']) ?></a>
                        <p class="post-meta"><?= e(format_date($post['created_at'])) ?></p>
                        <p><?= e(excerpt($post['content'], 140)) ?></p>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>
</main>
<?php page_footer(); ?>
