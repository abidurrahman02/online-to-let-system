<?php
/**
 * One-click setup for XAMPP: creates the tables and loads demo data.
 * Open http://localhost/online-to-let-system/install.php once, then delete this file.
 */

require_once __DIR__ . '/database/seed.php';

try {
    $message = seed_database();
    $ok = true;
} catch (Throwable $e) {
    $message = $e->getMessage();
    $ok = false;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Install · DIU To-Let</title>
  <link rel="stylesheet" href="assets/tailwind.css">
  <link rel="stylesheet" href="assets/app.css">
</head>
<body>
<main class="max-w-lg mx-auto px-4 py-16">
  <div class="bg-white rounded-xl border border-slate-200 p-8 space-y-4">
    <h1 class="text-2xl font-bold">DIU To-Let setup</h1>
    <div class="rounded-lg px-4 py-3 text-sm <?= $ok ? 'bg-emerald-50 text-emerald-800' : 'bg-red-50 text-red-700' ?>"><?= h($message) ?></div>
    <?php if ($ok): ?>
      <p>Demo logins:</p>
      <ul class="list-disc pl-6 text-sm">
        <li>Tenant: <code>tenant@tolet.test</code> / <code>tenant123</code></li>
        <li>Owner: <code>owner@tolet.test</code> / <code>owner123</code></li>
        <li>Admin: <code>admin@tolet.test</code> / <code>admin123</code></li>
      </ul>
      <p class="text-sm text-slate-500">For security, delete <code>install.php</code> after setup.</p>
      <a class="btn btn-primary" href="index.php">Open the site</a>
    <?php else: ?>
      <p class="text-sm">Check that MySQL is running in XAMPP, that the database <code>tolet_db</code> exists,
         and that the settings in <code>config.php</code> are correct.</p>
    <?php endif; ?>
  </div>
</main>
</body>
</html>
