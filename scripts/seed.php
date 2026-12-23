<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Run this setup script from the command line.');
}

require __DIR__ . '/../config/database.php';

$db = database();
$citizenId = (int) $db->query(
    "SELECT id FROM users WHERE role = 'citizen' ORDER BY id LIMIT 1"
)->fetchColumn();
if ($citizenId === 0) {
    fwrite(STDERR, "Create a Citizen account before adding sample reports.\n");
    exit(1);
}

$authorityId = (int) $db->query(
    "SELECT id FROM users WHERE role IN ('authority', 'admin') ORDER BY id LIMIT 1"
)->fetchColumn();
$issueCount = (int) $db->query('SELECT COUNT(*) FROM issues')->fetchColumn();

if ($issueCount === 0) {
    $issue = $db->prepare(
        'INSERT INTO issues (user_id, title, description, location, status) VALUES (?, ?, ?, ?, ?)'
    );
    $issue->execute([$citizenId, 'Broken road causing traffic', 'Several large potholes are slowing traffic and creating a hazard.', 'Mirpur 10, Dhaka', 'reviewed']);
    $issue->execute([$citizenId, 'Street lights are not working', 'Street lights along the road have been out for several days.', 'Dhanmondi 27, Dhaka', 'reviewed']);
    $issue->execute([$citizenId, 'Waste collection needed', 'Uncollected waste has built up beside the road.', 'Uttara Sector 7, Dhaka', 'resolved']);
}

$announcementCount = (int) $db->query('SELECT COUNT(*) FROM announcements')->fetchColumn();
if ($announcementCount === 0 && $authorityId > 0) {
    $announcement = $db->prepare(
        'INSERT INTO announcements (title, message, created_by) VALUES (?, ?, ?)'
    );
    $announcement->execute([
        'Community clean-up this week',
        'Municipal teams will inspect and clear blocked drains in Dhaka North and South.',
        $authorityId,
    ]);
}

echo "CityFix sample data is ready. No user accounts were created.\n";
