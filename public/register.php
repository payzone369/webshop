<?php
  // Page meta
  $title = 'Register — ByteBazaar';
  $page  = 'register';
  $extra_css = ['./assets/css/auth.css'];
  require __DIR__.'/includes/init.php';
  include __DIR__ . '/partials/header.php';
?>

<main id="main" class="section">
  <div class="container auth-wrap">
    <section class="auth-card">
      <header class="auth-header">
        <h1>Create account</h1>
        <p class="muted">Join ByteBazaar for faster checkout and order tracking.</p>
        
      </header>

      <form id="register-form" class="auth-form" action="actions/auth_register.php" method="post" novalidate>
        <?= csrf_input() ?>
        <div class="grid-2">
          <div class="field"><label for="first_name">First name</label><input id="first_name" name="first_name" type="text" autocomplete="given-name" required /></div>
          <div class="field"><label for="last_name">Last name</label><input id="last_name" name="last_name" type="text" autocomplete="family-name" required /></div>
        </div>
        <div class="grid-2">
          <div class="field"><label for="username">Username</label><input id="username" name="username" type="text" autocomplete="username" minlength="3" maxlength="24" required /></div>
          <div class="field"><label for="email">Email</label><input id="email" name="email" type="email" inputmode="email" autocomplete="email" required /></div>
        </div>
        <div class="grid-2">
          <div class="field">
            <label for="password_reg">Password</label>
            <div class="pw-field">
              <input id="password_reg" name="password" type="password" autocomplete="new-password" required minlength="8" />
              <button type="button" class="pw-toggle" data-toggle-password="password_reg">Show</button>
            </div>
          </div>
          <div class="field">
            <label for="password_confirm">Confirm password</label>
            <div class="pw-field">
              <input id="password_confirm" name="password_confirm" type="password" autocomplete="new-password" required minlength="8" />
              <button type="button" class="pw-toggle" data-toggle-password="password_confirm">Show</button>
            </div>
          </div>
        </div>
        <div class="field row">
          <label class="check"><input id="agree" type="checkbox" name="agree" required /><span>I agree to the <a href="#">Terms</a> & <a href="#">Privacy</a></span></label>
        </div>
        <div class="field row"><label class="check"><input type="checkbox" name="newsletter" /><span>Send me deals & news</span></label></div>
        <button class="btn btn-lg w-full" type="submit">Create account</button>
      </form>

      <footer class="auth-footer"><p class="muted">Already have an account? <a href="login.php">Sign in</a>.</p></footer>
    </section>
  </div>
</main>

<?php
  $extra_js = ['./assets/js/auth.js'];
  include __DIR__ . '/partials/footer.php';
?>
