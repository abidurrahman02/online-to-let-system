<?php
require_once __DIR__ . '/includes/bootstrap.php';

if ($user = current_user()) {
    redirect(home_for($user));
}
if (is_post()) {
    check_csrf();
    $error = attempt_login($_POST['email'] ?? '', $_POST['password'] ?? '');
    if ($error) {
        flash('error', $error);
        redirect('login.php');
    }
    redirect(home_for(current_user()));
}

$title = 'Sign in';
require __DIR__ . '/includes/header.php';
?>
<main class="max-w-md mx-auto px-4 py-12">
  <div class="bg-white rounded-xl border border-slate-200 p-8">
    <h1 class="text-2xl font-bold">Welcome back</h1>
    <p class="text-sm text-slate-500 mt-1">Sign in to request places or manage your listings.</p>
    <form method="post" class="mt-6 space-y-4">
      <?= csrf_field() ?>
      <label class="label">Email <input type="email" name="email" class="field" required autofocus></label>
      <label class="label">Password <input type="password" name="password" class="field" required></label>
      <button class="btn btn-primary w-full">Sign in</button>
    </form>
    <p class="text-sm text-slate-500 mt-6 text-center">New here? <a href="register.php" class="text-emerald-700 font-semibold">Create an account</a></p>
  </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
