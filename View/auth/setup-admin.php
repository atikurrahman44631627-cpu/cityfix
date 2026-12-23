<?php $title = 'Create first administrator — CityFix'; ?>
<section class="auth-wrapper">
  <div class="auth-card auth-card-wide">
    <h2>Create the first administrator</h2>
    <p class="muted">This private setup is available only before an administrator account exists.</p>
    <form method="post" action="<?= e(app_url()) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="admin_setup">
      <div class="form-group">
        <label for="setup_token">One-time setup token</label>
        <input id="setup_token" name="setup_token" type="password" autocomplete="off" required>
      </div>
      <div class="form-group">
        <label for="name">Administrator name</label>
        <input id="name" name="name" maxlength="100" autocomplete="name" required>
      </div>
      <div class="form-group">
        <label for="email">Administrator email</label>
        <input id="email" name="email" type="email" maxlength="100" autocomplete="email" required>
      </div>
      <div class="form-group">
        <label for="password">Password (12 to 72 bytes)</label>
        <input id="password" name="password" type="password" minlength="12" maxlength="72" autocomplete="new-password" required>
      </div>
      <div class="form-group">
        <label for="password_confirmation">Confirm password</label>
        <input id="password_confirmation" name="password_confirmation" type="password" minlength="12" maxlength="72" autocomplete="new-password" required>
      </div>
      <button class="btn full-width" type="submit">Create administrator</button>
    </form>
  </div>
</section>
