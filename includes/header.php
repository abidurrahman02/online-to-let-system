<?php
/**
 * Page header and navigation. Set $title before including.
 * @var string $title
 */
$me = current_user();
$initials = $me ? strtoupper(implode('', array_map(fn ($p) => mb_substr($p, 0, 1),
    array_slice(preg_split('/\s+/', trim($me['name'])), 0, 2)))) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($title ?? 'DIU To-Let') ?> · DIU To-Let</title>
  <link rel="stylesheet" href="<?= h(url('assets/tailwind.css')) ?>">
  <link rel="stylesheet" href="<?= h(url('assets/app.css')) ?>">
</head>
<body>
<nav class="bg-white border-b border-slate-200">
  <div class="max-w-6xl mx-auto px-4 h-16 flex items-center justify-between">
    <a href="<?= h(url('index.php')) ?>" class="flex items-center gap-2 font-bold text-lg text-slate-800">
      <span class="w-9 h-9 rounded-lg bg-emerald-600 text-white grid place-items-center">🏠</span>
      DIU To-Let
    </a>
    <div class="flex items-center gap-1 text-sm">
      <a href="<?= h(url('index.php')) ?>" class="px-3 py-2 rounded-md hover:bg-slate-100">Find a place</a>
      <?php if ($me && $me['role'] === 'tenant'): ?>
        <a href="<?= h(url('my_requests.php')) ?>" class="px-3 py-2 rounded-md hover:bg-slate-100">My requests</a>
      <?php endif; ?>
      <?php if ($me && in_array($me['role'], ['owner', 'admin'], true)): ?>
        <a href="<?= h(url('owner.php')) ?>" class="px-3 py-2 rounded-md hover:bg-slate-100">My listings</a>
        <a href="<?= h(url('listing_form.php')) ?>" class="px-3 py-2 rounded-md bg-emerald-600 text-white hover:bg-emerald-700">+ List a place</a>
      <?php endif; ?>
      <?php if ($me && $me['role'] === 'admin'): ?>
        <a href="<?= h(url('admin.php')) ?>" class="px-3 py-2 rounded-md hover:bg-slate-100">Admin</a>
      <?php endif; ?>
      <?php if ($me): ?>
        <span class="ml-2 w-8 h-8 rounded-full bg-slate-800 text-white grid place-items-center text-xs font-semibold"
              title="<?= h($me['name']) ?>"><?= h($initials) ?></span>
        <a href="<?= h(url('logout.php')) ?>" class="px-3 py-2 rounded-md hover:bg-slate-100 text-slate-500">Log out</a>
      <?php else: ?>
        <a href="<?= h(url('login.php')) ?>" class="px-3 py-2 rounded-md hover:bg-slate-100">Sign in</a>
        <a href="<?= h(url('register.php')) ?>" class="px-3 py-2 rounded-md bg-slate-900 text-white hover:bg-slate-700">Sign up</a>
      <?php endif; ?>
    </div>
  </div>
</nav>
<div class="max-w-6xl mx-auto px-4">
  <?php foreach (take_flashes() as [$type, $message]): ?>
    <div class="mt-4 rounded-lg px-4 py-3 text-sm <?= $type === 'success' ? 'bg-emerald-50 text-emerald-800' : 'bg-red-50 text-red-700' ?>"><?= h($message) ?></div>
  <?php endforeach; ?>
</div>
