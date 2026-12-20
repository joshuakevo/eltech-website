<?php
/**
 * Care notes for Mum - saves the nurse's answers as she types.
 * Anyone with the form link can save; only admins can read them (view.php).
 */
define('ACADEMY_NO_SESSION', true);
require dirname(__DIR__) . '/academy/lib/bootstrap.php';
require __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['ok' => false], 405);
}

$raw = file_get_contents('php://input', false, null, 0, 400000);
$in = json_decode((string) $raw, true);
$id = is_array($in) ? (string) ($in['id'] ?? '') : '';
if (!preg_match('/^[a-f0-9]{16,40}$/', $id) || !is_array($in['view'] ?? null) || !is_array($in['data'] ?? null)) {
    json_out(['ok' => false, 'message' => 'Bad request'], 400);
}

$view = json_encode($in['view'], JSON_UNESCAPED_UNICODE);
$data = json_encode($in['data'], JSON_UNESCAPED_UNICODE);
if ($view === false || $data === false || strlen($view) + strlen($data) > 380000) {
    json_out(['ok' => false, 'message' => 'Too long'], 413);
}
$nurse = mb_substr(trim((string) ($in['name'] ?? '')), 0, 190);
$started = max(0, min(12, (int) ($in['started'] ?? 0)));
$sent = !empty($in['sent']);

$pdo = care_db();

// A simple guard against someone filling the table: at most 100 separate forms
$exists = $pdo->prepare('SELECT sent_at FROM care_notes WHERE id = ?');
$exists->execute([$id]);
$before = $exists->fetch();
if (!$before && (int) $pdo->query('SELECT COUNT(*) FROM care_notes')->fetchColumn() >= 100) {
    json_out(['ok' => false, 'message' => 'Full'], 429);
}

$pdo->prepare(
    'INSERT INTO care_notes (id, nurse, started, view_json, data_json, sent_at, created_at, updated_at)
     VALUES (?, ?, ?, ?, ?, ' . ($sent ? 'NOW()' : 'NULL') . ', NOW(), NOW())
     ON DUPLICATE KEY UPDATE nurse = VALUES(nurse), started = VALUES(started), view_json = VALUES(view_json),
       data_json = VALUES(data_json), updated_at = NOW()' . ($sent ? ', sent_at = NOW()' : '')
)->execute([$id, $nurse, $started, $view, $data]);

$who = $nurse !== '' ? $nurse : 'The nurse';
$link = 'https://eltech-systems.com/care-notes/view.php';

// Submitted (the Submit button, or Send on WhatsApp): email the full answers to the family
// (the notify_email address in the server config). A double tap within 20 seconds sends one email.
if ($sent) {
    $recent = $before && $before['sent_at'] && strtotime($before['sent_at']) > time() - 20;
    $mailed = $recent;
    $to = config()['notify_email'] ?? '';
    if (!$recent && $to !== '') {
        $body = care_text($in['view'], $nurse)
            . "\n\n----\n$started of 12 sections filled in. Submitted " . date('j M Y, g:ia') . ".\n"
            . "Read or print them any time: $link\n";
        $mailed = send_mail($to, 'Care notes for Mum from ' . $who, $body);
    }
    json_out(['ok' => true, 'mailed' => $mailed]);
}

// The first time she types, let the family know she has started
if (!$before) {
    notify_admin('Care notes: ' . $who . ' has started', "$who has started filling in the care notes for Mum.\n\nRead them as she goes: $link\n");
}

json_out(['ok' => true]);
