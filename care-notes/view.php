<?php
/**
 * Care notes for Mum - private page to read what the nurse has filled in.
 * Only admin emails (Eltech Academy server config) can open it.
 */
require dirname(__DIR__) . '/academy/lib/bootstrap.php';
require __DIR__ . '/db.php';

header('Cache-Control: no-store');
$user = current_user();
$admin = is_admin($user);

if ($admin && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_with_csrf();
    if (($_POST['action'] ?? '') === 'delete') {
        care_db()->prepare('DELETE FROM care_notes WHERE id = ?')->execute([(string) ($_POST['id'] ?? '')]);
        flash('That copy was deleted.');
    }
    redirect('view.php');
}

$rows = [];
if ($admin) {
    $rows = care_db()->query('SELECT id, nurse, started, view_json, sent_at, created_at, updated_at FROM care_notes ORDER BY updated_at DESC')->fetchAll();
}
$message = $admin ? flash() : null;

function when(?string $dt): string
{
    if (!$dt) {
        return '';
    }
    $t = strtotime($dt);
    $mins = (int) floor((time() - $t) / 60);
    if ($mins < 1) {
        return 'just now';
    }
    if ($mins < 60) {
        return $mins . ' min ago';
    }
    if ($mins < 60 * 24 && date('Y-m-d', $t) === date('Y-m-d')) {
        return 'today at ' . date('g:ia', $t);
    }
    return date('j M Y, g:ia', $t);
}

function as_text(array $view, string $nurse): string
{
    $out = ['Care notes for Mum'];
    if ($nurse !== '') {
        $out[] = 'From ' . $nurse;
    }
    foreach ($view as $sec) {
        if (empty($sec['items'])) {
            continue;
        }
        $out[] = '';
        $out[] = ($sec['n'] ?? '') . '. ' . ($sec['title'] ?? '');
        foreach ($sec['items'] as $it) {
            $out[] = ($it['q'] ?? '') . ': ' . ($it['a'] ?? '');
        }
    }
    return implode("\n", $out);
}
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="csrf" content="<?= h(csrf_token()) ?>">
<title>Mum's care notes: answers</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
:root{--blue:#1d3a6e;--green:#2f7d4a;--bg:#f4f1ec;--card:#fff;--ink:#1f2633;--muted:#5d6677;--line:#e2ddd4;--soft:#eef2f9}
@media (prefers-color-scheme:dark){:root{--bg:#11151d;--card:#1a202b;--ink:#e9ecf2;--muted:#a3acbd;--line:#2d3544;--soft:#232c3c;--green:#5cc082}}
*{box-sizing:border-box}
body{margin:0;background:var(--bg);color:var(--ink);font:17px/1.55 Figtree,system-ui,sans-serif}
header{background:var(--blue);color:#fff;padding:20px 18px}
header .in{max-width:820px;margin:0 auto;display:flex;align-items:center;gap:12px}
header svg{width:36px;height:36px;background:#fff;border-radius:50%;padding:5px;flex:none}
h1{font-size:22px;margin:0;flex:1;line-height:1.25}
header a{color:#fff;font-size:15px;font-weight:600;background:rgba(255,255,255,.14);padding:10px 14px;border-radius:999px;text-decoration:none;white-space:nowrap}
main{max-width:820px;margin:0 auto;padding:18px 14px 50px}
.card{background:var(--card);border:1px solid var(--line);border-radius:16px;padding:18px;margin-bottom:16px}
.msg{background:#e7f4ec;color:#1d5a35;border-color:#bfe1cb}
details.card{padding:0}
summary{list-style:none;cursor:pointer;padding:18px;display:flex;gap:12px;align-items:center}
summary::-webkit-details-marker{display:none}
.who{flex:1}
.who b{display:block;font-size:19px}
.who span{color:var(--muted);font-size:15px}
.pill{font-size:14px;font-weight:600;border-radius:999px;padding:5px 12px;background:var(--soft);white-space:nowrap}
.pill.sent{background:#1f8f4e;color:#fff}
.meter{height:6px;background:var(--soft);border-radius:9px;margin-top:8px;overflow:hidden;max-width:260px}
.meter i{display:block;height:100%;background:var(--green)}
.body{border-top:1px solid var(--line);padding:6px 18px 18px}
.sec h2{font-size:18px;margin:18px 0 6px;display:flex;gap:10px;align-items:center}
.sec h2 .n{width:30px;height:30px;border-radius:50%;background:var(--soft);display:grid;place-items:center;font-size:15px;flex:none}
.sec.on h2 .n{background:var(--green);color:#fff}
.sec.off h2{color:var(--muted)}
.sec.off .none{color:var(--muted);font-size:15px;margin:0 0 0 40px}
dl{margin:0 0 0 40px}
dt{font-weight:600;font-size:15px;color:var(--muted);margin-top:10px}
dd{margin:2px 0 0;white-space:pre-wrap;word-break:break-word}
.tools{display:flex;gap:10px;flex-wrap:wrap;margin-top:20px}
.tools button{min-height:44px;padding:8px 16px;border-radius:12px;border:1.5px solid var(--line);background:var(--card);color:var(--ink);font:600 16px Figtree,system-ui,sans-serif;cursor:pointer}
.tools .del{color:#b42318;border-color:#f0c9c4;margin-left:auto}
.empty{text-align:center;color:var(--muted)}
.btn{display:inline-block;background:var(--blue);color:#fff;text-decoration:none;font-weight:600;padding:12px 20px;border-radius:12px;margin-top:8px}
@media print{header a,.tools,.msg{display:none}body{background:#fff}details.card{border:0}summary .pill{border:1px solid #999}}
</style>
</head>
<body>
<header><div class="in">
  <svg viewBox="0 0 64 64" aria-hidden="true"><path d="M32 34v24" stroke="#2f7d4a" stroke-width="4" stroke-linecap="round"/><path d="M32 50c-6-8-14-9-18-8 3 6 10 10 18 8z" fill="#3b9a5c"/><path d="M18 12l7 8 7-12 7 12 7-8v14c0 8-6 14-14 14s-14-6-14-14z" fill="#e0283c"/></svg>
  <h1>Mum's care notes</h1>
  <?php if ($admin): ?><a href="view.php">Refresh</a><?php endif; ?>
</div></header>
<main>
<?php if (!$user): ?>
  <div class="card empty">
    <p>This page is private. Sign in with your Google account on Eltech Academy, then open this page again.</p>
    <a class="btn" href="../academy/">Sign in</a>
  </div>
<?php elseif (!$admin): ?>
  <div class="card empty"><p>This page is private, and your account cannot open it.</p></div>
<?php else: ?>
  <?php if ($message): ?><div class="card msg"><?= h($message) ?></div><?php endif; ?>
  <?php if (!$rows): ?>
    <div class="card empty">
      <p>Nothing has been filled in yet. As soon as the nurse starts typing, her answers appear here.</p>
      <p>The form link: <a href="./">eltech-systems.com/care-notes/</a></p>
    </div>
  <?php endif; ?>
  <?php foreach ($rows as $i => $r):
      $view = json_decode($r['view_json'], true) ?: [];
      $started = (int) $r['started']; ?>
  <details class="card" <?= $i === 0 ? 'open' : '' ?>>
    <summary>
      <div class="who">
        <b><?= h($r['nurse'] !== '' ? $r['nurse'] : 'Name not filled in yet') ?></b>
        <span><?= $started ?> of 12 sections started · last typed <?= h(when($r['updated_at'])) ?></span>
        <div class="meter"><i style="width:<?= round($started / 12 * 100) ?>%"></i></div>
      </div>
      <?php if ($r['sent_at']): ?><span class="pill sent">Sent <?= h(when($r['sent_at'])) ?></span>
      <?php else: ?><span class="pill">Not sent yet</span><?php endif; ?>
    </summary>
    <div class="body">
      <?php foreach ($view as $sec): $items = $sec['items'] ?? []; ?>
        <div class="sec <?= $items ? 'on' : 'off' ?>">
          <h2><span class="n"><?= (int) ($sec['n'] ?? 0) ?></span><?= h($sec['title'] ?? '') ?></h2>
          <?php if (!$items): ?><p class="none">Not started</p>
          <?php else: ?><dl>
            <?php foreach ($items as $it): ?><dt><?= h($it['q'] ?? '') ?></dt><dd><?= h($it['a'] ?? '') ?></dd><?php endforeach; ?>
          </dl><?php endif; ?>
        </div>
      <?php endforeach; ?>
      <div class="tools">
        <button type="button" onclick="window.print()">Print or save as PDF</button>
        <button type="button" data-copy="<?= h(as_text($view, $r['nurse'])) ?>">Copy as text</button>
        <form method="post" onsubmit="return confirm('Delete this copy of the answers? This cannot be undone.')" style="margin-left:auto">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" value="<?= h($r['id']) ?>">
          <button class="del" type="submit">Delete</button>
        </form>
      </div>
      <p style="color:var(--muted);font-size:14px;margin:14px 0 0">First opened <?= h(when($r['created_at'])) ?>.</p>
    </div>
  </details>
  <?php endforeach; ?>
<?php endif; ?>
</main>
<script>
document.querySelectorAll('[data-copy]').forEach(b=>b.addEventListener('click',async()=>{
  try{await navigator.clipboard.writeText(b.dataset.copy);b.textContent='Copied';}
  catch(e){b.textContent='Could not copy';}
  setTimeout(()=>b.textContent='Copy as text',2000);
}));
</script>
</body>
</html>
