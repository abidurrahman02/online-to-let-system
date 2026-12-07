<?php
require_once __DIR__ . '/includes/bootstrap.php';

$id = int_input($_GET['id'] ?? null, 1);
$listing = $id ? listing_find($id) : null;
if (!$listing) {
    http_response_code(404);
    exit('Listing not found.');
}
$me = current_user();

if (is_post()) {
    check_csrf();
    if (!$me) {
        flash('error', 'Please sign in to request a place.');
        redirect('login.php');
    }
    try {
        request_rental($id, $me, $_POST['message'] ?? '');
        flash('success', 'Request sent. The owner will get back to you.');
        redirect('my_requests.php');
    } catch (RuleError $e) {
        flash('error', $e->getMessage());
        redirect("listing.php?id=$id");
    }
}

$isOwner = $me && (int) $me['id'] === (int) $listing['owner_id'];
$canRequest = $me && $me['role'] === 'tenant' && $listing['is_active'];
$reviews = listing_reviews($id);
$cover = ['FLAT' => '🏢', 'SEAT' => '🛏️', 'ROOM' => '🚪'][$listing['listing_type']];

$title = $listing['title'];
require __DIR__ . '/includes/header.php';
?>
<main class="max-w-6xl mx-auto px-4 py-8">
  <a href="index.php" class="text-sm text-slate-500 hover:text-slate-800">← Back to search</a>
  <?php if (!$listing['is_active']): ?>
    <div class="mt-4 rounded-lg bg-amber-50 text-amber-800 px-4 py-3 text-sm">This place is not available right now.</div>
  <?php endif; ?>

  <div class="mt-4 grid grid-cols-1 lg:grid-cols-3 gap-6">
    <section class="lg:col-span-2 space-y-6">
      <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="cover cover-<?= h($listing['listing_type']) ?>" style="height: 260px">
          <?php if ($listing['image_url']): ?><img src="<?= h($listing['image_url']) ?>" alt=""><?php else: ?><?= $cover ?><?php endif; ?>
        </div>
        <div class="p-6">
          <p class="text-sm text-slate-500"><?= h(LISTING_TYPES[$listing['listing_type']]) ?></p>
          <h1 class="text-2xl font-bold mt-1"><?= h($listing['title']) ?></h1>
          <p class="text-slate-500 mt-1">📍 <?= h($listing['address']) ?>, <?= h($listing['area']) ?> ·
            <?= h($listing['distance_km']) ?> km from DIU</p>
          <?php if ($listing['review_count'] > 0): ?>
            <p class="mt-2 text-sm"><?= stars((float) $listing['average_rating']) ?>
              <?= number_format((float) $listing['average_rating'], 1) ?> (<?= (int) $listing['review_count'] ?> reviews)</p>
          <?php endif; ?>
          <p class="mt-5 whitespace-pre-line leading-relaxed"><?= h($listing['description']) ?></p>

          <h2 class="font-semibold mt-6 mb-2">Facilities</h2>
          <ul class="grid grid-cols-2 gap-2 text-sm">
            <li><?= $listing['furnished'] ? '✅ Furnished' : '— Not furnished' ?></li>
            <li><?= $listing['wifi'] ? '✅ Wi-Fi included' : '— No Wi-Fi' ?></li>
            <li><?= $listing['meal_included'] ? '✅ Meals included' : '— No meals' ?></li>
            <li><?= $listing['attached_bath'] ? '✅ Attached bathroom' : '— Shared bathroom' ?></li>
            <li>👥 <?= h(GENDER_PREFS[$listing['gender_preference']]) ?></li>
            <li>📅 Available from <?= date('d M Y', strtotime($listing['available_from'])) ?></li>
          </ul>
        </div>
      </div>

      <div class="bg-white rounded-xl border border-slate-200 p-6">
        <h2 class="font-semibold text-lg">Reviews from tenants</h2>
        <?php if (!$reviews): ?><p class="text-sm text-slate-500 mt-2">No reviews yet.</p><?php endif; ?>
        <?php foreach ($reviews as $r): ?>
          <div class="border-t border-slate-100 mt-4 pt-4">
            <div class="flex items-center justify-between">
              <strong><?= h($r['reviewer_name']) ?></strong>
              <span class="text-xs text-slate-500"><?= date('d M Y', strtotime($r['created_at'])) ?></span>
            </div>
            <?= stars((float) $r['rating']) ?>
            <p class="text-sm mt-1"><?= h($r['comment']) ?></p>
          </div>
        <?php endforeach; ?>
      </div>
    </section>

    <aside>
      <div class="bg-white rounded-xl border border-slate-200 p-6 sticky top-4">
        <p><span class="text-3xl font-bold"><?= taka((int) $listing['monthly_rent']) ?></span> <span class="text-slate-500">/month</span></p>
        <p class="text-sm text-emerald-700 font-semibold mt-1"><?= (int) $listing['available_seats'] ?> available</p>

        <div class="mt-5 border-t border-slate-100 pt-4">
          <p class="text-xs text-slate-500">Listed by</p>
          <p class="font-semibold"><?= h($listing['owner_name']) ?></p>
          <p class="text-sm text-slate-500"><?= $me ? h($listing['owner_phone']) : 'Sign in to see the phone number' ?></p>
        </div>

        <?php if ($canRequest): ?>
          <form method="post" class="mt-5 space-y-3">
            <?= csrf_field() ?>
            <label class="label">Message to the owner
              <textarea name="message" rows="3" maxlength="500" class="field" placeholder="Introduce yourself and when you'd like to move in"></textarea>
            </label>
            <button class="btn btn-primary w-full">Request to rent</button>
          </form>
        <?php elseif (!$me): ?>
          <a href="login.php" class="btn btn-primary w-full mt-5">Sign in to request</a>
        <?php endif; ?>

        <?php if ($isOwner): ?>
          <div class="mt-5 flex gap-2">
            <a href="listing_form.php?id=<?= $id ?>" class="btn btn-outline flex-1">Edit</a>
            <form method="post" action="owner.php" class="flex-1">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="toggle">
              <input type="hidden" name="listing_id" value="<?= $id ?>">
              <button class="btn btn-outline w-full"><?= $listing['is_active'] ? 'Hide' : 'Publish' ?></button>
            </form>
          </div>
        <?php endif; ?>
      </div>
    </aside>
  </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
