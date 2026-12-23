<?php $title = 'Create an account — CityFix'; ?>
<section class="auth-wrapper">
  <div class="auth-card auth-card-wide">
    <h2>Create a citizen account</h2>
    <p class="muted">Share your details so you can submit reports and follow their progress.</p>
    <form method="post" action="<?= e(app_url()) ?>" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="signup">
      <div class="form-group">
        <label for="name">Full name</label>
        <input id="name" name="name" maxlength="100" autocomplete="name" required>
      </div>
      <div class="form-group">
        <label for="email">Email address</label>
        <input id="email" name="email" type="email" maxlength="100" autocomplete="email" required>
      </div>
      <div class="form-group">
        <label for="dob">Date of birth</label>
        <input id="dob" name="dob" type="date">
      </div>
      <div class="form-group">
        <label for="mobile">Mobile number</label>
        <input id="mobile" name="mobile" inputmode="numeric" pattern="[0-9]{11}" placeholder="017XXXXXXXX">
      </div>
      <div class="form-group">
        <label for="nid">National ID (optional)</label>
        <input id="nid" name="nid" maxlength="20">
      </div>
      <div class="form-group">
        <label for="password">Password (6 to 72 bytes)</label>
        <input id="password" name="password" type="password" minlength="6" maxlength="72" autocomplete="new-password" required>
      </div>
      <div class="form-group">
        <label for="profile_image">Profile photo (JPG/PNG, up to 4 MB)</label>
        <input id="profile_image" name="profile_image" type="file" accept="image/jpeg,image/png">
      </div>
      <button class="btn full-width" type="submit">Create account</button>
    </form>
    <p class="muted auth-note">Authority or administrator access is set up by an existing CityFix administrator.</p>
    <p class="auth-note">Already registered? <a href="<?= e(app_url('login')) ?>">Log in</a>.</p>
  </div>
</section>
