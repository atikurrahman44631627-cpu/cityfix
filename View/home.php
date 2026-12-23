<?php $title = 'CityFix — Report local issues'; ?>
<section class="hero">
  <div class="hero-inner">
    <div class="hero-copy">
      <p class="hero-kicker">The neighborhood issue desk <span>·</span> Dhaka</p>
      <h2>Make your city<br><strong>work better.</strong></h2>
      <p class="hero-description">A broken streetlight or a blocked drain shouldn’t disappear into the noise. Report local issues, follow the response, and keep your community in the loop.</p>
      <div class="hero-actions">
        <?php if (current_user()): ?>
          <a class="btn" href="<?= e(app_url('dashboard')) ?>">Open your dashboard</a>
        <?php else: ?>
          <a class="btn" href="<?= e(app_url('signup')) ?>">Report an issue</a>
          <a class="hero-login-link" href="<?= e(app_url('login')) ?>">Already have an account? <strong>Sign in</strong></a>
        <?php endif; ?>
      </div>
    </div>
    <aside class="hero-guide" aria-label="How CityFix works">
      <div class="hero-guide-heading">
        <span>From report to response</span>
        <span class="hero-guide-index">01 — 03</span>
      </div>
      <ol class="hero-steps">
        <li><span class="hero-step-number">01</span><div><strong>Report it</strong><p>Describe the issue and where it is.</p></div></li>
        <li><span class="hero-step-number">02</span><div><strong>It gets reviewed</strong><p>Follow updates from the city team.</p></div></li>
        <li><span class="hero-step-number">03</span><div><strong>See what changed</strong><p>Check the report’s latest status.</p></div></li>
      </ol>
      <div class="hero-guide-footer"><img src="<?= e(asset_url('images/cityfix-mark.svg')) ?>" alt=""><span>Local problems.<br><strong>Visible progress.</strong></span></div>
    </aside>
  </div>
</section>

<section class="section-box">
  <div class="section-heading">
    <div><p class="eyebrow">On the neighborhood board</p><h2 class="section-title">Recent reports</h2></div>
    <p>Updates on reviewed issues, shared by people in your community.</p>
  </div>
  <?php if (!empty($databaseMessage)): ?>
    <div class="panel flash-error"><?= e($databaseMessage) ?></div>
  <?php endif; ?>
  <?php if (!$issues): ?>
    <div class="empty-state">
      <div class="empty-state-copy">
        <p class="eyebrow">Neighborhood report board</p>
        <h3>The board is quiet for now.</h3>
        <p>Once a report is reviewed, the community can follow its progress here.</p>
      </div>
      <?php if (!current_user()): ?>
        <a href="<?= e(app_url('signup')) ?>">Report an issue <span aria-hidden="true">→</span></a>
      <?php elseif (current_user()['role'] === 'citizen'): ?>
        <a href="<?= e(app_url('dashboard', ['tab' => 'report'])) ?>">Report an issue <span aria-hidden="true">→</span></a>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div class="slider-wrapper">
      <button class="slider-btn" type="button" onclick="scrollHomeReports(-330)" aria-label="Previous reports">←</button>
      <div id="incident-track" class="incident-track">
        <?php foreach ($issues as $issue): ?>
          <article class="incident-card">
            <img src="<?= e(show_image($issue['image'])) ?>" alt="<?= !empty($issue['image']) ? e('Photo submitted for report: ' . $issue['title']) : '' ?>">
            <div class="card-body">
              <div class="issue-status badge badge-<?= e($issue['status']) ?>"><?= e($issue['status']) ?></div>
              <h4><?= e($issue['title']) ?></h4>
              <p><strong>Location:</strong> <?= e($issue['location']) ?></p>
              <p><?= e($issue['description']) ?></p>
              <p class="vote-count"><span><?= (int) $issue['upvotes'] ?> upvotes</span><span><?= (int) $issue['downvotes'] ?> downvotes</span></p>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
      <button class="slider-btn" type="button" onclick="scrollHomeReports(330)" aria-label="Next reports">→</button>
    </div>
  <?php endif; ?>
</section>

<section class="info-panel">
  <div><p class="eyebrow">Built for follow-through</p><h2>A report should never be a dead end.</h2></div>
  <p>CityFix keeps every issue on a clear path: submitted, reviewed, and then marked resolved or rejected. Citizens can see what’s happening; city teams can focus on what needs attention.</p>
</section>
