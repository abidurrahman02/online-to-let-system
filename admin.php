<?php
/** Admin panel: statistics, hide listings, enable or disable users. */
require_once __DIR__ . '/includes/bootstrap.php';

$me = require_role('admin');

if (is_post()) {
    check_csrf();
    if (($_POST['action'] ?? '') === 'toggle_user') {
        $user = row('SELECT * FROM users WHERE id = ?', [(int) ($_POST['user_id'] ?? 0)]);
        if (!$user || (int) $user['id'] === (int) $me['id']) {
            flash('error', 'You cannot disable your own account.');
        } else {
            q('UPDATE users SET is_active = ? WHERE id = ?', [$user['is_active'] ? 0 : 1, $user['id']]);
            flash('success', $user['name'] . ($user['is_active'] ? ' disabled.' : ' enabled.'));
        }
    } else {
        try {
            $visible = toggle_listing((int) ($_POST['listing_id'] ?? 0), $me);
            flash('success', $visible ? 'Listing restored.' : 'Listing hidden.');
        } catch (RuleError $e) {
            flash('error', $e->getMessage());
        }
    }
    redirect('admin.php');
}

$users = rows('SELECT * FROM users ORDER BY role, name');
$listings = rows('SELECT l.*, u.name AS owner_name FROM listings l JOIN users u ON u.id = l.owner_id ORDER BY l.created_at DESC');
$stats = [
    'Users' => count($users),
    'Active listings' => (int) value('SELECT COUNT(*) FROM listings WHERE is_active = 1'),
    'Pending requests' => (int) value("SELECT COUNT(*) FROM rental_requests WHERE status = 'PENDING'"),
    'Rentals made' => (int) value("SELECT COUNT(*) FROM rental_requests WHERE status = 'ACCEPTED'"),
    'Reviews' => (int) value('SELECT COUNT(*) FROM reviews'),
];

$title = 'Admin';
require __DIR__ . '/includes/header.php';
?>
<main class="max-w-6xl mx-auto px-4 py-8">
  <h1 class="text-2xl font-bold">Administration</h1>
  <div class="mt-6 grid grid-cols-2 md:grid-cols-5 gap-4">
    <?php foreach ($stats as $label => $number): ?>
      <div class="bg-white rounded-xl border border-slate-200 p-4"><p class="text-2xl font-bold"><?= $number ?></p><p class="text-sm text-slate-500"><?= $label ?></p></div>
    <?php endforeach; ?>
  </div>

  <h2 class="text-lg font-semibold mt-10">Listings</h2>
  <div class="mt-3 bg-white rounded-xl border border-slate-200 overflow-hidden">
    <table class="w-full text-sm">
      <thead class="bg-slate-50 text-slate-500 text-left"><tr><th class="p-3">Title</th><th class="p-3">Owner</th><th class="p-3">Area</th><th class="p-3">Rent</th><th class="p-3">Status</th><th class="p-3"></th></tr></thead>
      <tbody>
      <?php foreach ($listings as $l): ?>
        <tr class="border-t border-slate-100">
          <td class="p-3"><a href="listing.php?id=<?= (int) $l['id'] ?>" class="hover:text-emerald-700"><?= h($l['title']) ?></a></td>
          <td class="p-3"><?= h($l['owner_name']) ?></td><td class="p-3"><?= h($l['area']) ?></td>
          <td class="p-3"><?= taka((int) $l['monthly_rent']) ?></td><td class="p-3"><?= $l['is_active'] ? 'Visible' : 'Hidden' ?></td>
          <td class="p-3 text-right"><form method="post"><?= csrf_field() ?>
            <input type="hidden" name="action" value="toggle_listing"><input type="hidden" name="listing_id" value="<?= (int) $l['id'] ?>">
            <button class="btn btn-outline text-xs"><?= $l['is_active'] ? 'Hide' : 'Restore' ?></button></form></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <h2 class="text-lg font-semibold mt-10">Users</h2>
  <div class="mt-3 bg-white rounded-xl border border-slate-200 overflow-hidden">
    <table class="w-full text-sm">
      <thead class="bg-slate-50 text-slate-500 text-left"><tr><th class="p-3">Name</th><th class="p-3">Email</th><th class="p-3">Role</th><th class="p-3">Joined</th><th class="p-3">Status</th><th class="p-3"></th></tr></thead>
      <tbody>
      <?php foreach ($users as $u): ?>
        <tr class="border-t border-slate-100">
          <td class="p-3"><?= h($u['name']) ?></td><td class="p-3"><?= h($u['email']) ?></td><td class="p-3"><?= h($u['role']) ?></td>
          <td class="p-3"><?= date('d M Y', strtotime($u['created_at'])) ?></td><td class="p-3"><?= $u['is_active'] ? 'Active' : 'Disabled' ?></td>
          <td class="p-3 text-right"><?php if ((int) $u['id'] !== (int) $me['id']): ?>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle_user"><input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
              <button class="btn btn-outline text-xs"><?= $u['is_active'] ? 'Disable' : 'Enable' ?></button></form>
          <?php endif; ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
