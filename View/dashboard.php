<?php
$title = ucfirst($user['role']) . ' dashboard — CityFix';
$role = $user['role'];
$tab = $_GET['tab'] ?? ($role === 'citizen' ? 'browse' : ($role === 'admin' ? 'overview' : 'issues'));
$tabs = $role === 'citizen'
    ? ['browse' => 'Community reports', 'report' => 'Report an issue', 'uploads' => 'My reports', 'announcements' => 'Announcements', 'profile' => 'My profile']
    : ($role === 'authority'
        ? ['issues' => 'Manage reports', 'announcements' => 'Announcements', 'profile' => 'My profile']
        : ['overview' => 'Overview', 'issues' => 'Manage reports', 'users' => 'Manage users', 'announcements' => 'Announcements', 'profile' => 'My profile']);
if (!isset($tabs[$tab])) {
    $tab = array_key_first($tabs);
}
?>
<div class="dashboard-wrap">
  <aside class="dashboard-nav">
    <div class="dashboard-welcome">
      <strong><?= e($user['name']) ?></strong>
      <span><?= e(ucfirst($role)) ?> account</span>
    </div>
    <?php foreach ($tabs as $key => $label): ?>
      <a class="<?= $tab === $key ? 'active' : '' ?>" href="<?= e(app_url('dashboard', ['tab' => $key])) ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
  </aside>

  <div class="dashboard-main">
    <div class="dashboard-heading">
      <div>
        <p class="eyebrow"><?= e(ucfirst($role)) ?> portal</p>
        <h1><?= e($tabs[$tab]) ?></h1>
      </div>
      <a href="<?= e(app_url()) ?>">View public page</a>
    </div>

    <?php if ($role === 'authority'): ?>
      <section class="stats-grid">
        <div class="stat-card"><span>Total reports</span><strong><?= (int) ($stats['issues']['total'] ?? 0) ?></strong></div>
        <div class="stat-card"><span>Pending review</span><strong><?= (int) ($stats['issues']['pending'] ?? 0) ?></strong></div>
        <div class="stat-card"><span>Reviewed</span><strong><?= (int) ($stats['issues']['reviewed'] ?? 0) ?></strong></div>
        <div class="stat-card"><span>Resolved</span><strong><?= (int) ($stats['issues']['resolved'] ?? 0) ?></strong></div>
        <div class="stat-card"><span>Rejected</span><strong><?= (int) ($stats['issues']['rejected'] ?? 0) ?></strong></div>
        <div class="stat-card"><span>Announcements</span><strong><?= (int) ($stats['announcements'] ?? 0) ?></strong></div>
      </section>
    <?php endif; ?>

    <?php if ($tab === 'overview'): ?>
      <section class="stats-grid">
        <div class="stat-card"><span>Registered users</span><strong><?= (int) ($stats['users']['total'] ?? 0) ?></strong></div>
        <div class="stat-card"><span>Citizens</span><strong><?= (int) ($stats['users']['citizens'] ?? 0) ?></strong></div>
        <div class="stat-card"><span>Authorities</span><strong><?= (int) ($stats['users']['authorities'] ?? 0) ?></strong></div>
        <div class="stat-card"><span>Administrators</span><strong><?= (int) ($stats['users']['admins'] ?? 0) ?></strong></div>
        <div class="stat-card"><span>Blocked accounts</span><strong><?= (int) ($stats['users']['blocked'] ?? 0) ?></strong></div>
        <div class="stat-card"><span>Total reports</span><strong><?= (int) ($stats['issues']['total'] ?? 0) ?></strong></div>
        <div class="stat-card"><span>Pending review</span><strong><?= (int) ($stats['issues']['pending'] ?? 0) ?></strong></div>
        <div class="stat-card"><span>Rejected</span><strong><?= (int) ($stats['issues']['rejected'] ?? 0) ?></strong></div>
        <div class="stat-card"><span>Resolved</span><strong><?= (int) ($stats['issues']['resolved'] ?? 0) ?></strong></div>
        <div class="stat-card"><span>Announcements</span><strong><?= (int) ($stats['announcements'] ?? 0) ?></strong></div>
      </section>
      <section class="panel">
        <h2>Welcome to CityFix</h2>
        <p>Use this dashboard to moderate reports, manage accounts, and publish public announcements.</p>
      </section>
    <?php endif; ?>

    <?php if ($tab === 'browse' && $role === 'citizen'): ?>
      <section class="panel">
        <form method="get" action="<?= e(app_url()) ?>" class="filter-bar">
          <input type="hidden" name="page" value="dashboard">
          <input type="hidden" name="tab" value="browse">
          <label class="sr-only" for="issue-search">Search reports</label>
          <input id="issue-search" name="search" value="<?= e($search) ?>" placeholder="Search reports or locations">
          <label class="sr-only" for="issue-sort">Sort reports</label>
          <select id="issue-sort" name="sort">
            <option value="latest" <?= $sort === 'latest' ? 'selected' : '' ?>>Latest first</option>
            <option value="upvotes" <?= $sort === 'upvotes' ? 'selected' : '' ?>>Most upvoted</option>
            <option value="downvotes" <?= $sort === 'downvotes' ? 'selected' : '' ?>>Most downvoted</option>
          </select>
          <button class="btn btn-sm" type="submit">Search</button>
        </form>
      </section>
      <?php if (!$issues): ?>
        <section class="panel empty-state" role="status">
          <div>
            <p class="eyebrow">Community reports</p>
            <h3>No reports match your search.</h3>
            <p>Try a broader search, or add a report about an issue in your neighborhood.</p>
          </div>
          <a href="<?= e(app_url('dashboard', ['tab' => 'report'])) ?>">Report an issue <span aria-hidden="true">→</span></a>
        </section>
      <?php else: ?>
        <section class="issue-list">
          <?php foreach ($issues as $issue): ?>
            <article class="issue-item">
              <img src="<?= e(show_image($issue['image'])) ?>" alt="<?= !empty($issue['image']) ? e('Photo submitted for report: ' . $issue['title']) : '' ?>">
              <div class="issue-item-body">
                <span class="badge badge-<?= e($issue['status']) ?>"><?= e($issue['status']) ?></span>
                <h2><?= e($issue['title']) ?></h2>
                <p class="issue-meta"><?= e($issue['location']) ?> · Reported by <?= e($issue['author_name']) ?></p>
                <p><?= e($issue['description']) ?></p>
                <div class="issue-actions">
                  <?php if ((int) $issue['user_id'] !== (int) $user['id']): ?>
                    <?php foreach (['up' => 'Upvote', 'down' => 'Downvote'] as $vote => $label): ?>
                      <form method="post" action="<?= e(app_url()) ?>" class="vote-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="vote">
                        <input type="hidden" name="issue_id" value="<?= (int) $issue['id'] ?>">
                        <input type="hidden" name="vote" value="<?= e($vote) ?>">
                        <button class="vote-btn <?= $issue['user_vote'] === $vote ? 'voted' : '' ?>" type="submit">
                          <?= e($label) ?> <span><?= (int) ($vote === 'up' ? $issue['upvotes'] : $issue['downvotes']) ?></span>
                        </button>
                      </form>
                    <?php endforeach; ?>
                  <?php else: ?>
                    <span class="muted">Your report · <?= (int) $issue['upvotes'] ?> upvotes · <?= (int) $issue['downvotes'] ?> downvotes</span>
                  <?php endif; ?>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </section>
      <?php endif; ?>
    <?php endif; ?>

    <?php if ($tab === 'report' && $role === 'citizen'): ?>
      <section class="panel form-panel">
        <h2>Tell us what needs fixing</h2>
        <p class="muted">Include a clear location and enough detail for the city team to understand the issue.</p>
        <form method="post" action="<?= e(app_url()) ?>" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="issue_create">
          <div class="form-group"><label for="title">Report title</label><input id="title" name="title" maxlength="200" required></div>
          <div class="form-group"><label for="location">Location</label><input id="location" name="location" maxlength="255" placeholder="Street, area, city" required></div>
          <div class="form-group"><label for="description">Description</label><textarea id="description" name="description" rows="5" required></textarea></div>
          <div class="form-group"><label for="image">Photo (optional, JPG/PNG, up to 4 MB)</label><input id="image" name="image" type="file" accept="image/jpeg,image/png"></div>
          <button class="btn" type="submit">Submit report</button>
        </form>
      </section>
    <?php endif; ?>

    <?php if ($tab === 'uploads' && $role === 'citizen'): ?>
      <?php if (!$issues): ?>
        <section class="panel empty-state" role="status">
          <div>
            <p class="eyebrow">Your reports</p>
            <h3>You have not submitted a report yet.</h3>
            <p>When you report a local issue, you can follow its review and progress here.</p>
          </div>
          <a href="<?= e(app_url('dashboard', ['tab' => 'report'])) ?>">Write your first report <span aria-hidden="true">→</span></a>
        </section>
      <?php else: ?>
        <section class="issue-list">
        <?php foreach ($issues as $issue): ?>
          <article class="issue-item">
            <img src="<?= e(show_image($issue['image'])) ?>" alt="<?= !empty($issue['image']) ? e('Photo submitted for report: ' . $issue['title']) : '' ?>">
            <div class="issue-item-body">
              <span class="badge badge-<?= e($issue['status']) ?>"><?= e($issue['status']) ?></span>
              <p class="issue-meta">Submitted <?= e(date('M j, Y', strtotime($issue['created_at']))) ?></p>
              <details>
                <summary>Edit report</summary>
                <form method="post" action="<?= e(app_url()) ?>" enctype="multipart/form-data" class="details-form">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="issue_update">
                  <input type="hidden" name="id" value="<?= (int) $issue['id'] ?>">
                  <div class="form-group"><label>Title</label><input name="title" maxlength="200" value="<?= e($issue['title']) ?>" required></div>
                  <div class="form-group"><label>Location</label><input name="location" value="<?= e($issue['location']) ?>" required></div>
                  <div class="form-group"><label>Description</label><textarea name="description" rows="3" required><?= e($issue['description']) ?></textarea></div>
                  <div class="form-group"><label>Replace photo (optional)</label><input name="image" type="file" accept="image/jpeg,image/png"></div>
                  <button class="btn btn-sm" type="submit">Save changes</button>
                </form>
              </details>
              <form method="post" action="<?= e(app_url()) ?>" class="delete-form">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="issue_delete">
                <input type="hidden" name="id" value="<?= (int) $issue['id'] ?>">
                <button class="btn btn-sm btn-danger" type="submit">Delete report</button>
              </form>
            </div>
          </article>
        <?php endforeach; ?>
        </section>
      <?php endif; ?>
    <?php endif; ?>

    <?php if ($tab === 'issues' && $role !== 'citizen'): ?>
      <section class="panel">
        <form method="get" action="<?= e(app_url()) ?>" class="filter-bar">
          <input type="hidden" name="page" value="dashboard"><input type="hidden" name="tab" value="issues">
          <label class="sr-only" for="status-filter">Filter by status</label>
          <select name="status" id="status-filter">
            <option value="">All statuses</option>
            <?php foreach (['pending', 'reviewed', 'resolved', 'rejected'] as $status): ?>
              <option value="<?= e($status) ?>" <?= $statusFilter === $status ? 'selected' : '' ?>><?= e(ucfirst($status)) ?></option>
            <?php endforeach; ?>
          </select>
          <label class="sr-only" for="location-filter">Filter by location</label>
          <input id="location-filter" name="location" value="<?= e($locationFilter) ?>" placeholder="Filter by location">
          <button class="btn btn-sm" type="submit">Apply filters</button>
        </form>
      </section>
      <section class="staff-report-list" aria-label="Manage reports">
        <?php if (!$issues): ?>
          <div class="panel empty-state" role="status">
            <div>
              <p class="eyebrow">Manage reports</p>
              <h3>No reports match these filters.</h3>
              <p>Try a different status or location.</p>
            </div>
          </div>
        <?php endif; ?>
        <?php foreach ($issues as $issue): ?>
          <article class="staff-report-card">
            <div class="staff-report-overview">
              <?php if (!empty($issue['image'])): ?>
                <a class="staff-report-photo" href="<?= e(show_image($issue['image'])) ?>" target="_blank" rel="noopener">
                  <img class="report-thumbnail" src="<?= e(show_image($issue['image'])) ?>" alt="Photo for <?= e($issue['title']) ?>">
                </a>
              <?php else: ?>
                <div class="staff-report-photo staff-report-no-photo">No report photo</div>
              <?php endif; ?>
              <div class="staff-report-content">
                <div class="staff-report-title">
                  <h2><?= e($issue['title']) ?></h2>
                  <span class="badge badge-<?= e($issue['status']) ?>"><?= e($issue['status']) ?></span>
                </div>
                <p class="staff-report-description"><?= e($issue['description']) ?></p>
                <dl class="staff-report-meta">
                  <div><dt>Location</dt><dd><?= e($issue['location']) ?></dd></div>
                  <div><dt>Reported by</dt><dd><?= e($issue['author_name']) ?></dd></div>
                  <div><dt>Community votes</dt><dd><?= (int) $issue['upvotes'] ?> up · <?= (int) $issue['downvotes'] ?> down</dd></div>
                </dl>
              </div>
              <aside class="staff-report-actions" aria-label="Actions for <?= e($issue['title']) ?>">
                <form method="post" action="<?= e(app_url()) ?>" class="table-action">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="issue_status">
                  <input type="hidden" name="id" value="<?= (int) $issue['id'] ?>">
                  <label for="issue-status-<?= (int) $issue['id'] ?>">Update status</label>
                  <select id="issue-status-<?= (int) $issue['id'] ?>" name="status">
                    <?php
                    $statusOptions = $role === 'admin'
                        ? ['pending', 'reviewed', 'resolved', 'rejected']
                        : ([
                            'pending' => ['pending', 'reviewed', 'rejected'],
                            'reviewed' => ['reviewed', 'resolved'],
                            'resolved' => ['resolved'],
                            'rejected' => ['rejected'],
                        ][$issue['status']] ?? [$issue['status']]);
                    foreach ($statusOptions as $status):
                    ?>
                      <option value="<?= e($status) ?>" <?= $issue['status'] === $status ? 'selected' : '' ?>><?= e(ucfirst($status)) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <button class="btn btn-sm" type="submit">Save status</button>
                </form>
                <?php if ($role === 'admin'): ?>
                  <form method="post" action="<?= e(app_url()) ?>" class="delete-form">
                    <?= csrf_field() ?><input type="hidden" name="action" value="issue_delete">
                    <input type="hidden" name="id" value="<?= (int) $issue['id'] ?>">
                    <button class="btn btn-sm btn-danger" type="submit">Delete report</button>
                  </form>
                <?php endif; ?>
              </aside>
            </div>
            <details class="staff-report-edit">
              <summary>Edit report details and photo</summary>
              <form method="post" action="<?= e(app_url()) ?>" enctype="multipart/form-data" class="staff-report-edit-form">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="issue_staff_update">
                <input type="hidden" name="id" value="<?= (int) $issue['id'] ?>">
                <div class="staff-report-edit-grid">
                  <label>Report title<input name="title" maxlength="200" value="<?= e($issue['title']) ?>" required></label>
                  <label>Location<input name="location" maxlength="255" value="<?= e($issue['location']) ?>" required></label>
                  <label class="staff-report-description-field">Description<textarea name="description" rows="5" required><?= e($issue['description']) ?></textarea></label>
                  <div class="staff-report-image-field">
                    <span class="staff-report-field-label">Current photo</span>
                    <?php if (!empty($issue['image'])): ?>
                      <img class="staff-report-edit-preview" src="<?= e(show_image($issue['image'])) ?>" alt="Current photo for <?= e($issue['title']) ?>">
                    <?php else: ?>
                      <div class="staff-report-edit-preview staff-report-no-photo">No report photo</div>
                    <?php endif; ?>
                    <label for="issue-image-<?= (int) $issue['id'] ?>">Replace photo (optional, JPG/PNG, up to 4 MB)</label>
                    <input id="issue-image-<?= (int) $issue['id'] ?>" name="image" type="file" accept="image/jpeg,image/png">
                  </div>
                </div>
                <p class="field-hint">Changes to report content return it to Pending and clear its votes so it can be reviewed again.</p>
                <button class="btn" type="submit">Save report changes</button>
              </form>
            </details>
          </article>
        <?php endforeach; ?>
      </section>
    <?php endif; ?>

    <?php if ($tab === 'users' && $role === 'admin'): ?>
      <section class="panel">
        <h2>Create an account</h2>
        <form method="post" action="<?= e(app_url()) ?>" class="admin-user-form">
          <?= csrf_field() ?><input type="hidden" name="action" value="user_save">
          <div class="form-group"><label>Name</label><input name="name" required></div>
          <div class="form-group"><label>Email</label><input name="email" type="email" required></div>
          <div class="form-group"><label>Mobile</label><input name="mobile" pattern="[0-9]{11}"></div>
          <div class="form-group"><label>National ID</label><input name="nid" maxlength="20"></div>
          <div class="form-group"><label>Date of birth</label><input name="dob" type="date"></div>
          <div class="form-group"><label>Role</label><select name="role"><option value="citizen">Citizen</option><option value="authority">Authority</option><option value="admin">Admin</option></select></div>
          <div class="form-group"><label>Initial password (12 to 72 bytes)</label><input name="password" type="password" minlength="12" maxlength="72" autocomplete="new-password" required></div>
          <button class="btn" type="submit">Create account</button>
        </form>
      </section>
      <section class="panel">
        <form method="get" action="<?= e(app_url()) ?>" class="filter-bar">
          <input type="hidden" name="page" value="dashboard"><input type="hidden" name="tab" value="users">
          <label for="user-role">Show</label>
          <select name="role" id="user-role">
            <?php foreach (['citizen', 'authority', 'admin'] as $userRole): ?>
              <option value="<?= e($userRole) ?>" <?= $userRoleFilter === $userRole ? 'selected' : '' ?>><?= e(ucfirst($userRole)) ?> accounts</option>
            <?php endforeach; ?>
          </select>
          <button class="btn btn-sm" type="submit">Show</button>
        </form>
      </section>
      <section class="panel table-wrap">
        <table>
          <thead><tr><th>Account</th><th>Details</th><th>Status</th><th>Actions</th></tr></thead>
          <tbody>
          <?php foreach ($users as $account): ?>
            <tr>
              <td><?= e($account['name']) ?><br><small><?= e($account['email']) ?></small></td>
              <td>
                <details><summary>Edit account</summary>
                  <form method="post" action="<?= e(app_url()) ?>" class="details-form">
                    <?= csrf_field() ?><input type="hidden" name="action" value="user_save"><input type="hidden" name="id" value="<?= (int) $account['id'] ?>">
                    <label>Name<input name="name" value="<?= e($account['name']) ?>" required></label>
                    <label>Email<input name="email" type="email" value="<?= e($account['email']) ?>" required></label>
                    <label>Mobile<input name="mobile" value="<?= e($account['mobile']) ?>"></label>
                    <label>National ID<input name="nid" maxlength="20" value="<?= e($account['nid']) ?>"></label>
                    <label>Date of birth<input name="dob" type="date" value="<?= e($account['dob']) ?>"></label>
                    <label>Role
                      <select name="role">
                        <?php foreach (['citizen', 'authority', 'admin'] as $accountRole): ?>
                          <option value="<?= e($accountRole) ?>" <?= $account['role'] === $accountRole ? 'selected' : '' ?>><?= e(ucfirst($accountRole)) ?></option>
                        <?php endforeach; ?>
                      </select>
                    </label>
                    <button class="btn btn-sm" type="submit">Save account</button>
                  </form>
                </details>
              </td>
              <td><span class="badge badge-<?= (int) $account['is_blocked'] ? 'rejected' : 'resolved' ?>"><?= (int) $account['is_blocked'] ? 'Blocked' : 'Active' ?></span></td>
              <td class="action-cell">
                <form method="post" action="<?= e(app_url()) ?>">
                  <?= csrf_field() ?><input type="hidden" name="action" value="user_toggle"><input type="hidden" name="id" value="<?= (int) $account['id'] ?>">
                  <input type="hidden" name="blocked" value="<?= (int) $account['is_blocked'] ? '0' : '1' ?>">
                  <button class="btn btn-sm <?= (int) $account['is_blocked'] ? 'btn-success' : 'btn-warning' ?>" type="submit"><?= (int) $account['is_blocked'] ? 'Unblock' : 'Block' ?></button>
                </form>
                <form method="post" action="<?= e(app_url()) ?>" class="delete-form">
                  <?= csrf_field() ?><input type="hidden" name="action" value="user_delete"><input type="hidden" name="id" value="<?= (int) $account['id'] ?>">
                  <button class="btn btn-sm btn-danger" type="submit">Delete</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$users): ?><tr><td colspan="4"><strong>No accounts in this group yet.</strong><br><span class="muted">Create one using the form above.</span></td></tr><?php endif; ?>
          </tbody>
        </table>
      </section>
    <?php endif; ?>

    <?php if ($tab === 'announcements'): ?>
      <?php if (in_array($role, ['admin', 'authority'], true)): ?>
        <section class="panel form-panel">
          <h2>Publish an announcement</h2>
          <form method="post" action="<?= e(app_url()) ?>">
            <?= csrf_field() ?><input type="hidden" name="action" value="announcement_create">
            <div class="form-group"><label for="announcement-title">Title</label><input id="announcement-title" name="title" maxlength="200" required></div>
            <div class="form-group"><label for="announcement-message">Message</label><textarea id="announcement-message" name="message" rows="4" required></textarea></div>
            <button class="btn" type="submit">Publish</button>
          </form>
        </section>
      <?php endif; ?>
      <?php if (!$announcements): ?>
        <section class="panel empty-state" role="status">
          <div>
            <p class="eyebrow">Public updates</p>
            <h3>No announcements yet.</h3>
            <p>Updates from the city team will appear here when they are published.</p>
          </div>
        </section>
      <?php endif; ?>
      <?php foreach ($announcements as $announcement): ?>
        <article class="panel announcement">
          <h2><?= e($announcement['title']) ?></h2>
          <p><?= nl2br(e($announcement['message'])) ?></p>
          <small>Posted by <?= e($announcement['author_name']) ?> · <?= e(date('M j, Y', strtotime($announcement['created_at']))) ?></small>
          <?php if ($role === 'admin'): ?>
            <details class="announcement-edit">
              <summary>Edit announcement</summary>
              <form method="post" action="<?= e(app_url()) ?>" class="details-form">
                <?= csrf_field() ?><input type="hidden" name="action" value="announcement_update"><input type="hidden" name="id" value="<?= (int) $announcement['id'] ?>">
                <label>Title<input name="title" maxlength="200" value="<?= e($announcement['title']) ?>" required></label>
                <label>Message<textarea name="message" rows="3" required><?= e($announcement['message']) ?></textarea></label>
                <button class="btn btn-sm" type="submit">Save announcement</button>
              </form>
            </details>
            <form method="post" action="<?= e(app_url()) ?>" class="delete-form">
              <?= csrf_field() ?><input type="hidden" name="action" value="announcement_delete"><input type="hidden" name="id" value="<?= (int) $announcement['id'] ?>">
              <button class="btn btn-sm btn-danger" type="submit">Delete announcement</button>
            </form>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    <?php endif; ?>

    <?php if ($tab === 'profile'): ?>
      <section class="panel form-panel">
        <h2>Your profile</h2>
        <p class="muted"><?= e($user['email']) ?> · <?= e(ucfirst($role)) ?></p>
        <?php if (!empty($profile['profile_image'])): ?>
          <img class="profile-avatar" src="<?= e(show_image($profile['profile_image'])) ?>" alt="Profile photo">
        <?php endif; ?>
        <form method="post" action="<?= e(app_url()) ?>" enctype="multipart/form-data">
          <?= csrf_field() ?><input type="hidden" name="action" value="profile_update">
          <div class="form-group"><label for="profile-name">Full name</label><input id="profile-name" name="name" value="<?= e($profile['name']) ?>" required></div>
          <div class="form-group"><label for="profile-mobile">Mobile number</label><input id="profile-mobile" name="mobile" value="<?= e($profile['mobile']) ?>" pattern="[0-9]{11}"></div>
          <div class="form-group"><label for="profile-dob">Date of birth</label><input id="profile-dob" name="dob" type="date" value="<?= e($profile['dob']) ?>"></div>
          <div class="form-group"><label for="profile-photo">Profile photo (JPG/PNG, up to 4 MB)</label><input id="profile-photo" name="profile_image" type="file" accept="image/jpeg,image/png"></div>
          <button class="btn" type="submit">Save profile</button>
        </form>
      </section>
      <section class="panel form-panel">
        <h2>Change password</h2>
        <form method="post" action="<?= e(app_url()) ?>">
          <?= csrf_field() ?><input type="hidden" name="action" value="password_change">
          <div class="form-group"><label for="current-password">Current password</label><input id="current-password" name="current_password" type="password" required></div>
          <div class="form-group"><label for="new-password">New password (6 to 72 bytes)</label><input id="new-password" name="new_password" type="password" minlength="6" maxlength="72" required></div>
          <div class="form-group"><label for="confirm-password">Confirm new password</label><input id="confirm-password" name="confirm_password" type="password" minlength="6" maxlength="72" required></div>
          <button class="btn btn-warning" type="submit">Change password</button>
        </form>
      </section>
    <?php endif; ?>
  </div>
</div>
