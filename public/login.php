<?php
  // Page meta
  $title = 'Login — ByteBazaar';
  $page  = 'login';
  $extra_css = ['./assets/css/auth.css'];
  require __DIR__.'/includes/init.php';
  include __DIR__ . '/partials/header.php';
?>

<main id="main" class="section">
  <div class="container auth-wrap">
    <section class="auth-card">
      <header class="auth-header">
        <h1>Welcome back</h1>
        <p class="muted">Sign in to continue shopping.</p>
        
      </header>

      <form id="login-form" class="auth-form" action="actions/auth_login.php" method="post" novalidate>
        <?= csrf_input() ?>
        <div class="field">
          <label for="identifier">Email or Username</label>
          <input id="identifier" name="identifier" type="text" autocomplete="username" required placeholder="you@example.com" />
        </div>
        <div class="field">
          <div class="label-row">
            <label for="password">Password</label>
            <a class="link-understated" href="#">Forgot?</a>
          </div>
          <div class="pw-field">
            <input id="password" name="password" type="password" autocomplete="current-password" required minlength="8" />
            <button type="button" class="pw-toggle" data-toggle-password="password">Show</button>
          </div>
        </div>
        <div class="field row">
          <label class="check"><input type="checkbox" name="remember" value="1" /><span>Remember me</span></label>
        </div>
        <button class="btn btn-lg w-full" type="submit">Sign in</button>
      </form>

      <footer class="auth-footer">
        <p class="muted">No account? <a href="register.php">Create one</a>.</p>
      </footer>
    </section>
  </div>
</main>

<?php
  $extra_js = ['./assets/js/auth.js'];
  include __DIR__ . '/partials/footer.php';
?>
