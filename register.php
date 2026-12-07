<?php
require_once __DIR__ . '/includes/bootstrap.php';

$form = $_POST + ['role' => 'tenant'];
$errors = [];
if (is_post()) {
    check_csrf();
    $errors = register_user($form);
    if (!$errors) {
        flash('success', 'Account created. Please sign in.');
        redirect('login.php');
    }
}
$v = fn (string $key) => h($form[$key] ?? '');
$err = fn (string $key) => isset($errors[$key]) ? '<p class="err">' . h($errors[$key]) . '</p>' : '';

$title = 'Create an account';
require __DIR__ . '/includes/header.php';
?>
<main class="max-w-lg mx-auto px-4 py-12">
  <div class="bg-white rounded-xl border border-slate-200 p-8">
    <h1 class="text-2xl font-bold">Create an account</h1>
    <form method="post" class="mt-6 space-y-4">
      <?= csrf_field() ?>
      <fieldset>
        <legend class="label mb-2">I want to</legend>
        <div class="grid grid-cols-2 gap-3 text-sm">
          <label class="flex items-center gap-2 border border-slate-200 rounded-lg p-3 cursor-pointer">
            <input type="radio" name="role" value="tenant" <?= $form['role'] === 'tenant' ? 'checked' : '' ?>> Find a place</label>
          <label class="flex items-center gap-2 border border-slate-200 rounded-lg p-3 cursor-pointer">
            <input type="radio" name="role" value="owner" <?= $form['role'] === 'owner' ? 'checked' : '' ?>> Rent out a place</label>
        </div>
        <?= $err('role') ?>
      </fieldset>
      <label class="label">Full name <input type="text" name="name" value="<?= $v('name') ?>" class="field"><?= $err('name') ?></label>
      <label class="label">Email <input type="email" name="email" value="<?= $v('email') ?>" class="field"><?= $err('email') ?></label>
      <label class="label">Phone <span class="font-normal text-slate-400">(shown to signed-in users)</span>
        <input type="tel" name="phone" value="<?= $v('phone') ?>" class="field" placeholder="+8801…"><?= $err('phone') ?></label>
      <div class="grid grid-cols-2 gap-3">
        <label class="label">Password <input type="password" name="password" class="field"><?= $err('password') ?></label>
        <label class="label">Confirm <input type="password" name="confirm" class="field"><?= $err('confirm') ?></label>
      </div>
      <button class="btn btn-primary w-full">Create account</button>
    </form>
    <p class="text-sm text-slate-500 mt-6 text-center">Already registered? <a href="login.php" class="text-emerald-700 font-semibold">Sign in</a></p>
  </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
