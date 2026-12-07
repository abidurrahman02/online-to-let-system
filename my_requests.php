<?php
/** Tenant page: my rental requests, reviewing places, and what owners say about me. */
require_once __DIR__ . '/includes/bootstrap.php';

$me = require_role('tenant');

if (is_post()) {
    check_csrf();
    $requestId = (int) ($_POST['request_id'] ?? 0);
    try {
        if (($_POST['action'] ?? '') === 'cancel') {
            cancel_request($requestId, $me);
            flash('success', 'Request cancelled.');
        } else {
            add_review($requestId, $me, (int) ($_POST['rating'] ?? 0), $_POST['comment'] ?? '');
            flash('success', 'Thanks! Your review has been posted.');
        }
    } catch (RuleError $e) {
        flash('error', $e->getMessage());
    }
    redirect('my_requests.php');
}

$requests = rows("SELECT r.*, l.title, l.area, l.monthly_rent, u.name AS owner_name, u.phone AS owner_phone
                  FROM rental_requests r JOIN listings l ON l.id = r.listing_id JOIN users u ON u.id = l.owner_id
                  WHERE r.tenant_id = ? ORDER BY r.created_at DESC, r.id DESC", [$me['id']]);
$myRating = tenant_rating((int) $me['id']);
$aboutMe = reviews_about_tenant((int) $me['id']);

$title = 'My requests';
require __DIR__ . '/includes/header.php';
?>
<main class="max-w-4xl mx-auto px-4 py-8">
  <div class="flex items-end justify-between">
    <h1 class="text-2xl font-bold">My rental requests</h1>
    <?php if ($myRating !== null): ?>
      <p class="text-sm text-slate-500">Your tenant rating: <?= stars($myRating) ?> <?= number_format($myRating, 1) ?></p>
    <?php endif; ?>
  </div>

  <?php if (!$requests): ?>
    <p class="mt-6 bg-white rounded-xl border border-slate-200 p-8 text-center text-slate-500">
      You haven't requested any places yet. <a href="index.php" class="text-emerald-700 font-semibold">Start searching</a></p>
  <?php endif; ?>

  <?php foreach ($requests as $r): ?>
    <div class="mt-4 bg-white rounded-xl border border-slate-200 p-5">
      <div class="flex items-start justify-between gap-4">
        <div>
          <a href="listing.php?id=<?= (int) $r['listing_id'] ?>" class="font-semibold hover:text-emerald-700"><?= h($r['title']) ?></a>
          <p class="text-sm text-slate-500"><?= h($r['area']) ?> · <?= taka((int) $r['monthly_rent']) ?>/month ·
            Owner: <?= h($r['owner_name']) ?><?= $r['status'] === 'ACCEPTED' ? ' · ' . h($r['owner_phone']) : '' ?></p>
          <?php if ($r['message']): ?><p class="text-sm mt-2 italic text-slate-600">“<?= h($r['message']) ?>”</p><?php endif; ?>
          <p class="text-xs text-slate-400 mt-2">Sent <?= fmt_date($r['created_at']) ?></p>
        </div>
        <div class="text-right space-y-2">
          <?= status_badge($r['status']) ?>
          <?php if ($r['status'] === 'PENDING'): ?>
            <form method="post">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="cancel">
              <input type="hidden" name="request_id" value="<?= (int) $r['id'] ?>">
              <button class="btn btn-danger text-xs">Cancel</button>
            </form>
          <?php endif; ?>
        </div>
      </div>

      <?php if ($r['status'] === 'ACCEPTED'): ?>
        <div class="mt-4 border-t border-slate-100 pt-4">
          <?php if (has_reviewed((int) $r['id'], 'TENANT_REVIEWS_LISTING')): ?>
            <p class="text-sm text-emerald-700">✓ You reviewed this place.</p>
          <?php else: ?>
            <form method="post" class="flex flex-wrap items-end gap-3">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="review">
              <input type="hidden" name="request_id" value="<?= (int) $r['id'] ?>">
              <label class="label">Rate this place
                <select name="rating" class="field">
                  <option value="5">★★★★★ Excellent</option><option value="4">★★★★☆ Good</option>
                  <option value="3">★★★☆☆ Okay</option><option value="2">★★☆☆☆ Poor</option><option value="1">★☆☆☆☆ Bad</option>
                </select>
              </label>
              <label class="label flex-1">Comment
                <input type="text" name="comment" maxlength="1000" class="field" placeholder="How was the place and the owner?">
              </label>
              <button class="btn btn-primary">Post review</button>
            </form>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>

  <h2 class="text-lg font-semibold mt-10">What owners say about you</h2>
  <?php if (!$aboutMe): ?><p class="text-sm text-slate-500 mt-2">No reviews from owners yet.</p><?php endif; ?>
  <?php foreach ($aboutMe as $rv): ?>
    <div class="mt-3 bg-white rounded-xl border border-slate-200 p-4">
      <div class="flex justify-between text-sm"><strong><?= h($rv['reviewer_name']) ?></strong><?= stars((float) $rv['rating']) ?></div>
      <p class="text-sm mt-1"><?= h($rv['comment']) ?></p>
    </div>
  <?php endforeach; ?>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
