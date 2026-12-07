<?php
/** Create a listing, or edit one with ?id=… */
require_once __DIR__ . '/includes/bootstrap.php';

$me = require_role('owner', 'admin');
$id = int_input($_GET['id'] ?? null, 1);
$errors = [];

try {
    $existing = $id ? owned_listing($id, $me) : null;
} catch (RuleError $e) {
    flash('error', $e->getMessage());
    redirect('owner.php');
}

if (is_post()) {
    check_csrf();
    [$data, $errors] = validate_listing($_POST);
    if (!$errors) {
        if ($existing) {
            update_listing($id, $data, $me);
            flash('success', 'Listing updated.');
        } else {
            $id = create_listing((int) $me['id'], $data);
            flash('success', 'Your listing is live.');
        }
        redirect("listing.php?id=$id");
    }
    $form = $_POST;
} else {
    $form = $existing ?? ['listing_type' => 'ROOM', 'available_seats' => 1, 'distance_km' => 1.0,
                          'gender_preference' => 'ANY', 'available_from' => date('Y-m-d')];
}

$v = fn (string $key) => h($form[$key] ?? '');
$err = fn (string $key) => isset($errors[$key]) ? '<p class="err">' . h($errors[$key]) . '</p>' : '';
$checked = fn (string $key) => !empty($form[$key]) ? 'checked' : '';

$title = $existing ? 'Edit listing' : 'List a place';
require __DIR__ . '/includes/header.php';
?>
<main class="max-w-3xl mx-auto px-4 py-8">
  <h1 class="text-2xl font-bold"><?= $existing ? 'Edit listing' : 'List a place for rent' ?></h1>
  <form method="post" class="mt-6 bg-white rounded-xl border border-slate-200 p-6 grid grid-cols-1 sm:grid-cols-2 gap-5">
    <?= csrf_field() ?>
    <label class="label sm:col-span-2">Title
      <input type="text" name="title" value="<?= $v('title') ?>" class="field" maxlength="120" placeholder="e.g. Seat in a shared room near DIU gate">
      <?= $err('title') ?>
    </label>
    <label class="label">Type
      <select name="listing_type" class="field">
        <?php foreach (LISTING_TYPES as $value => $label): ?>
          <option value="<?= $value ?>" <?= ($form['listing_type'] ?? '') === $value ? 'selected' : '' ?>><?= h($label) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label class="label">Area
      <select name="area" class="field">
        <option value="">Choose an area</option>
        <?php foreach (AREAS as $area): ?>
          <option <?= ($form['area'] ?? '') === $area ? 'selected' : '' ?>><?= h($area) ?></option>
        <?php endforeach; ?>
      </select>
      <?= $err('area') ?>
    </label>
    <label class="label sm:col-span-2">Address
      <input type="text" name="address" value="<?= $v('address') ?>" class="field" placeholder="House, road and landmark">
      <?= $err('address') ?>
    </label>
    <label class="label">Monthly rent (৳)
      <input type="number" name="monthly_rent" value="<?= $v('monthly_rent') ?>" class="field" min="500" step="100">
      <?= $err('monthly_rent') ?>
    </label>
    <label class="label">Rooms / seats available
      <input type="number" name="available_seats" value="<?= $v('available_seats') ?>" class="field" min="1" max="20">
      <?= $err('available_seats') ?>
    </label>
    <label class="label">Distance from DIU (km)
      <input type="number" name="distance_km" value="<?= $v('distance_km') ?>" class="field" min="0" step="0.1">
      <?= $err('distance_km') ?>
    </label>
    <label class="label">Suitable for
      <select name="gender_preference" class="field">
        <?php foreach (GENDER_PREFS as $value => $label): ?>
          <option value="<?= $value ?>" <?= ($form['gender_preference'] ?? '') === $value ? 'selected' : '' ?>><?= h($label) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label class="label">Available from
      <input type="date" name="available_from" value="<?= $v('available_from') ?>" class="field">
      <?= $err('available_from') ?>
    </label>
    <label class="label">Photo URL <span class="font-normal text-slate-400">(optional)</span>
      <input type="url" name="image_url" value="<?= $v('image_url') ?>" class="field" placeholder="https://…">
      <?= $err('image_url') ?>
    </label>
    <div class="sm:col-span-2 grid grid-cols-2 sm:grid-cols-4 gap-3 text-sm">
      <label class="flex items-center gap-2"><input type="checkbox" name="furnished" value="1" <?= $checked('furnished') ?>> Furnished</label>
      <label class="flex items-center gap-2"><input type="checkbox" name="wifi" value="1" <?= $checked('wifi') ?>> Wi-Fi</label>
      <label class="flex items-center gap-2"><input type="checkbox" name="meal_included" value="1" <?= $checked('meal_included') ?>> Meals</label>
      <label class="flex items-center gap-2"><input type="checkbox" name="attached_bath" value="1" <?= $checked('attached_bath') ?>> Attached bath</label>
    </div>
    <label class="label sm:col-span-2">Description
      <textarea name="description" rows="5" class="field" maxlength="2000" placeholder="Describe the room, rules, utilities and nearby facilities"><?= $v('description') ?></textarea>
      <?= $err('description') ?>
    </label>
    <div class="sm:col-span-2 flex gap-3">
      <button class="btn btn-primary"><?= $existing ? 'Save changes' : 'Publish listing' ?></button>
      <a href="owner.php" class="btn btn-outline">Cancel</a>
    </div>
  </form>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
