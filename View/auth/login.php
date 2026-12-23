<?php $title = 'Log in — CityFix'; ?>
<section class="auth-wrapper auth-wrapper-login">
  <div class="auth-layout">
    <aside class="auth-intro">
      <span class="auth-kicker">A better city starts here</span>
      <h2>Welcome back to your community.</h2>
      <p>Sign in to report local problems, follow their progress, and help make your neighbourhood a better place to live.</p>
      <div class="auth-promise">
        <span class="auth-promise-icon" aria-hidden="true">
          <svg viewBox="0 0 16 16" focusable="false"><path d="m3.5 8.5 3 3 6-7" /></svg>
        </span>
        <p><strong>One community. Real progress.</strong><br>Every report helps make local action more visible.</p>
      </div>
    </aside>

    <div class="auth-card auth-card-login">
      <div class="auth-card-heading">
        <span class="auth-kicker">Your CityFix account</span>
        <h1>Sign in</h1>
        <p class="muted">Enter your details to continue to your dashboard.</p>
      </div>

      <form method="post" action="<?= e(app_url()) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="login">

        <div class="form-group">
          <label for="email">Email address</label>
          <input id="email" name="email" type="email" autocomplete="username" inputmode="email" placeholder="you@example.com" required>
        </div>

        <div class="form-group">
          <label for="password">Password</label>
          <div class="password-field">
            <input id="password" name="password" type="password" autocomplete="current-password" placeholder="Enter your password" required>
            <button class="password-toggle" type="button" data-password-toggle="password" aria-label="Show password" aria-pressed="false">Show</button>
          </div>
        </div>

        <div class="form-group">
          <label for="role">I’m signing in as</label>
          <select id="role" name="role" required aria-describedby="role-hint">
            <option value="citizen">Citizen</option>
            <option value="authority">Authority</option>
            <option value="admin">Administrator</option>
          </select>
          <p class="field-hint" id="role-hint" aria-live="polite">Submit reports, follow updates, and support your community.</p>
        </div>

        <label class="check-row">
          <input type="checkbox" name="remember" value="1">
          <span>Keep me signed in on this device for 7 days</span>
        </label>

        <button class="btn full-width auth-submit" type="submit">Sign in to CityFix</button>
      </form>

      <p class="auth-note">New to CityFix? <a href="<?= e(app_url('signup')) ?>">Create a citizen account</a></p>
      <p class="auth-security">Your account is protected with secure sign-in.</p>
    </div>
  </div>
</section>
