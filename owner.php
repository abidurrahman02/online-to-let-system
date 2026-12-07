<?php
/** Owner dashboard: incoming requests (accept / reject / review tenant) and my listings. */
require_once __DIR__ . '/includes/bootstrap.php';

$me = require_role('owner', 'admin');

if (is_post()) {
    check_csrf();
    $action = $_POST['action'] ?? '';
    try {
        switch ($action) {
            case 'accept':
                accept_request((int) ($_POST['request_id'] ?? 0), $me);
                flash('success', "Request accepted. The tenant can now see your phone number.");
                break;
            case 'reject':
                reject_request((int) ($_POST['request_id'] ?? 0), $me);
                flash('success', 'Request rejected.');
                break;
            case 'review':
                add_review((int) ($_POST['request_id'] ?? 0), $me, (int) ($_POST['rating'] ?? 0), $_POST['comment'] ?? '');
                flash('success', 'Thanks! Your review has been posted.');
                break;
            case 'toggle':
                $visible = toggle_listing((int) ($_POST['listing_id'] ?? 0), $me);
                flash('success', $visible ? 'Listing is visible again.' : 'Listing hidden from search.');
                break;
        }
    } catch (RuleError $e) {
        flash('error', $e->getMessage());
    }
    redirect('owner.php');
}

$requests = rows("SELECT r.*, l.title, u.name AS tenant_name, u.phone AS tenant_phone
                  FROM rental_requests r JOIN listings l ON l.id = r.listing_id JOIN users u ON u.id = r.tenant_id
                  WHERE l.owner_id = ?
                  ORDER BY CASE r.status WHEN 'PENDING' THEN 0 ELSE 1 END, r.created_at DESC", [$me['id']]);
$pending = count(array_filter($requests, fn ($r) => $r['status'] === 'PENDING'));
$listings = rows('SELECT * FROM listings WHERE owner_id = ? ORDER BY created_at DESC', [$me['id']]);

$title = 'My listings';
require __DIR__ . '/includes/header.php';
?>
<main class="max-w-6xl mx-auto px-4 py-8">
  <div class="flex items-center justify-between">
    <h1 class="text-2xl font-bold">Owner dashboard</h1>
    <a href="listing_form.php" class="btn btn-primary">+ List a place</a>
  </div>

  <h2 class="text-lg font-semibold mt-8">Rental requests
    <?php if ($pending): ?><span class="ml-1 text-xs bg-amber-100 text-amber-800 rounded-full px-2 py-0.5"><?= $pending ?> waiting</span><?php endif; ?></h2>
  <?php if (!$requests): ?><p class="text-sm text-slate-500 mt-2">No requests yet.</p><?php endif; ?>
  <div class="mt-3 space-y-3">
    <?php foreach ($requests as $r): $rating = tenant_rating((int) $r['tenant_id']); ?>
      <div class="bg-white rounded-xl border border-slate-200 p-5">
        <div class="flex items-start justify-between gap-4">
          <div>
            <p><strong><?= h($r['tenant_name']) ?></strong>
              <span class="text-sm text-slate-500">· tenant rating <?= $rating === null ? 'none yet' : number_format($rating, 1) . '/5' ?>
                <?= $r['status'] !== 'PENDING' ? ' · ' . h($r['tenant_phone']) : '' ?></span></p>
            <p class="text-sm text-slate-500">for <a href="listing.php?id=<?= (int) $r['listing_id'] ?>" class="hover:text-emerald-700"><?= h($r['title']) ?></a></p>
            <?php if ($r['message']): ?><p class="text-sm mt-2 italic text-slate-600">“<?= h($r['message']) ?>”</p><?php endif; ?>
            <p class="text-xs text-slate-400 mt-2"><?= fmt_date($r['created_at']) ?></p>
          </div>
          <div class="text-right space-y-2">
            <?= status_badge($r['status']) ?>
            <?php if ($r['status'] === 'PENDING'): ?>
              <div class="flex gap-2">
                <?php foreach (['accept' => 'btn-primary', 'reject' => 'btn-danger'] as $act => $cls): ?>
                  <form method="post"><?= csrf_field() ?>
                    <input type="hidden" name="action" value="<?= $act ?>">
                    <input type="hidden" name="request_id" value="<?= (int) $r['id'] ?>">
                    <button class="btn <?= $cls ?> text-xs"><?= ucfirst($act) ?></button></form>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <?php if ($r['status'] === 'ACCEPTED'): ?>
          <div class="mt-4 border-t border-slate-100 pt-4">
            <?php if (has_reviewed((int) $r['id'], 'OWNER_REVIEWS_TENANT')): ?>
              <p class="text-sm text-emerald-700">✓ You reviewed this tenant.</p>
            <?php else: ?>
              <form method="post" class="flex flex-wrap items-end gap-3">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="review">
                <input type="hidden" name="request_id" value="<?= (int) $r['id'] ?>">
                <label class="label">Rate this tenant
                  <select name="rating" class="field">
                    <option value="5">★★★★★</option><option value="4">★★★★☆</option><option value="3">★★★☆☆</option>
                    <option value="2">★★☆☆☆</option><option value="1">★☆☆☆☆</option>
                  </select>
                </label>
                <label class="label flex-1">Comment
                  <input type="text" name="comment" maxlength="1000" class="field" placeholder="Rent on time? Kept the place clean?">
                </label>
                <button class="btn btn-primary">Post review</button>
              </form>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>

  <h2 class="text-lg font-semibold mt-10">My listings</h2>
  <?php if (!$listings): ?><p class="text-sm text-slate-500 mt-2">You haven't listed anything yet.</p><?php else: ?>
  <div class="mt-3 bg-white rounded-xl border border-slate-200 overflow-hidden">
    <table class="w-full text-sm">
      <thead class="bg-slate-50 text-slate-500 text-left">
        <tr><th class="p-3">Listing</th><th class="p-3">Rent</th><th class="p-3">Available</th><th class="p-3">Rating</th><th class="p-3">Status</th><th class="p-3"></th></tr>
      </thead>
      <tbody>
      <?php foreach ($listings as $l): ?>
        <tr class="border-t border-slate-100">
          <td class="p-3"><a href="listing.php?id=<?= (int) $l['id'] ?>" class="font-semibold hover:text-emerald-700"><?= h($l['title']) ?></a>
            <div class="text-slate-500"><?= h(LISTING_TYPES[$l['listing_type']]) ?> · <?= h($l['area']) ?></div></td>
          <td class="p-3"><?= taka((int) $l['monthly_rent']) ?></td>
          <td class="p-3"><?= (int) $l['available_seats'] ?></td>
          <td class="p-3"><?= $l['review_count'] ? number_format((float) $l['average_rating'], 1) . ' (' . (int) $l['review_count'] . ')' : '<span class="text-slate-400">—</span>' ?></td>
          <td class="p-3"><?= $l['is_active'] ? '<span class="text-emerald-700 font-semibold">Visible</span>' : '<span class="text-slate-400">Hidden</span>' ?></td>
          <td class="p-3 text-right whitespace-nowrap">
            <a href="listing_form.php?id=<?= (int) $l['id'] ?>" class="btn btn-outline text-xs">Edit</a>
            <form method="post" class="inline"><?= csrf_field() ?>
              <input type="hidden" name="action" value="toggle">
              <input type="hidden" name="listing_id" value="<?= (int) $l['id'] ?>">
              <button class="btn btn-outline text-xs"><?= $l['is_active'] ? 'Hide' : 'Publish' ?></button></form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
