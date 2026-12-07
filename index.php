<?php
require_once __DIR__ . '/includes/bootstrap.php';

$c = $_GET;
$c['sort'] = $c['sort'] ?? 'newest';
$results = search_listings($c, int_input($_GET['page'] ?? null, 1) ?? 1);

// Query string without the page number, for pagination links
$query = $_GET;
unset($query['page']);
$baseQuery = http_build_query($query);

$sel = fn (string $key, string $value) => ($c[$key] ?? '') === $value ? 'selected' : '';
$cover = fn (string $type) => ['FLAT' => '🏢', 'SEAT' => '🛏️', 'ROOM' => '🚪'][$type];

$title = 'Find a place';
require __DIR__ . '/includes/header.php';
?>
<header class="bg-gradient-to-br from-emerald-700 to-emerald-500 text-white">
  <div class="max-w-6xl mx-auto px-4 py-10">
    <h1 class="text-3xl font-bold">Find a room, flat or seat near DIU</h1>
    <p class="mt-2 text-emerald-50">Listings from local owners, with honest reviews from students.</p>
    <form method="get" class="mt-6 flex gap-2">
      <input type="text" name="keyword" value="<?= h($c['keyword'] ?? '') ?>" placeholder="Search by title, road or area…"
             class="flex-1 rounded-lg px-4 py-3 text-slate-900">
      <button class="rounded-lg bg-slate-900 px-6 font-semibold hover:bg-slate-800">Search</button>
    </form>
  </div>
</header>

<main class="max-w-6xl mx-auto px-4 py-8 grid grid-cols-1 lg:grid-cols-4 gap-6">
  <aside class="lg:col-span-1">
    <form method="get" class="bg-white rounded-xl border border-slate-200 p-5 space-y-4 sticky top-4">
      <input type="hidden" name="keyword" value="<?= h($c['keyword'] ?? '') ?>">
      <h2 class="font-semibold">Filters</h2>
      <label class="label">Type
        <select name="type" class="field">
          <option value="">Any type</option>
          <?php foreach (LISTING_TYPES as $value => $label): ?>
            <option value="<?= $value ?>" <?= $sel('type', $value) ?>><?= h($label) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="label">Area
        <select name="area" class="field">
          <option value="">Any area</option>
          <?php foreach (AREAS as $area): ?>
            <option <?= $sel('area', $area) ?>><?= h($area) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <div class="grid grid-cols-2 gap-2">
        <label class="label">Min ৳ <input type="number" name="min_rent" min="0" step="500" class="field" value="<?= h($c['min_rent'] ?? '') ?>"></label>
        <label class="label">Max ৳ <input type="number" name="max_rent" min="0" step="500" class="field" value="<?= h($c['max_rent'] ?? '') ?>"></label>
      </div>
      <label class="label">Within (km of campus)
        <input type="number" name="max_distance" min="0" step="0.5" class="field" value="<?= h($c['max_distance'] ?? '') ?>">
      </label>
      <label class="label">Suitable for
        <select name="gender" class="field">
          <option value="">Anyone</option>
          <option value="MALE" <?= $sel('gender', 'MALE') ?>>Male students</option>
          <option value="FEMALE" <?= $sel('gender', 'FEMALE') ?>>Female students</option>
        </select>
      </label>
      <div class="space-y-2 text-sm">
        <?php foreach (['furnished' => 'Furnished', 'wifi' => 'Wi-Fi', 'meal' => 'Meals included'] as $key => $label): ?>
          <label class="flex items-center gap-2"><input type="checkbox" name="<?= $key ?>" value="1" <?= !empty($c[$key]) ? 'checked' : '' ?>> <?= $label ?></label>
        <?php endforeach; ?>
      </div>
      <label class="label">Sort by
        <select name="sort" class="field">
          <?php foreach (['newest' => 'Newest', 'rent_asc' => 'Rent: low to high', 'rent_desc' => 'Rent: high to low',
                          'distance' => 'Closest to campus', 'rating' => 'Best rated'] as $value => $label): ?>
            <option value="<?= $value ?>" <?= $sel('sort', $value) ?>><?= $label ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <div class="flex gap-2">
        <button class="btn btn-primary flex-1">Apply</button>
        <a href="index.php" class="btn btn-outline">Reset</a>
      </div>
    </form>
  </aside>

  <section class="lg:col-span-3">
    <p class="text-sm text-slate-500 mb-4"><?= $results['total'] ?> places found</p>
    <?php if (!$results['items']): ?>
      <div class="bg-white rounded-xl border border-slate-200 p-10 text-center text-slate-500">
        No places match these filters. Try widening your budget or area.
      </div>
    <?php endif; ?>
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5">
      <?php foreach ($results['items'] as $l): ?>
        <a href="listing.php?id=<?= (int) $l['id'] ?>" class="bg-white rounded-xl border border-slate-200 overflow-hidden hover:shadow-lg transition">
          <div class="cover cover-<?= h($l['listing_type']) ?>">
            <?php if ($l['image_url']): ?><img src="<?= h($l['image_url']) ?>" alt=""><?php else: ?><?= $cover($l['listing_type']) ?><?php endif; ?>
          </div>
          <div class="p-4">
            <div class="flex items-center justify-between text-xs text-slate-500">
              <span><?= h(LISTING_TYPES[$l['listing_type']]) ?></span>
              <?php if ($l['review_count'] > 0): ?><span><?= stars((float) $l['average_rating']) ?> (<?= (int) $l['review_count'] ?>)</span><?php endif; ?>
            </div>
            <h3 class="mt-1 font-semibold leading-snug"><?= h($l['title']) ?></h3>
            <p class="text-sm text-slate-500 mt-1">📍 <?= h($l['area']) ?> · <?= h($l['distance_km']) ?> km from DIU</p>
            <div class="mt-3 flex flex-wrap gap-1">
              <?php if ($l['gender_preference'] !== 'ANY'): ?><span class="chip"><?= h(GENDER_PREFS[$l['gender_preference']]) ?></span><?php endif; ?>
              <?php if ($l['wifi']): ?><span class="chip">Wi-Fi</span><?php endif; ?>
              <?php if ($l['meal_included']): ?><span class="chip">Meals</span><?php endif; ?>
              <?php if ($l['furnished']): ?><span class="chip">Furnished</span><?php endif; ?>
            </div>
            <div class="mt-4 flex items-end justify-between">
              <p><span class="text-xl font-bold"><?= taka((int) $l['monthly_rent']) ?></span> <span class="text-sm text-slate-500">/month</span></p>
              <span class="text-xs text-emerald-700 font-semibold"><?= (int) $l['available_seats'] ?> available</span>
            </div>
          </div>
        </a>
      <?php endforeach; ?>
    </div>

    <?php if ($results['pages'] > 1): ?>
      <nav class="mt-8 flex justify-center gap-1">
        <?php for ($p = 1; $p <= $results['pages']; $p++): ?>
          <a href="?<?= h($baseQuery ? "$baseQuery&" : '') ?>page=<?= $p ?>" class="btn <?= $p === $results['page'] ? 'btn-primary' : 'btn-outline' ?>"><?= $p ?></a>
        <?php endfor; ?>
      </nav>
    <?php endif; ?>
  </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
