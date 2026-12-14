<?php
/**
 * Lugbara Learn. Sign-in is shared with Eltech Academy: same Google button,
 * same accounts and the same session cookie (see academy/api/auth.php).
 */
require dirname(__DIR__) . '/academy/lib/bootstrap.php';

$user = current_user();
$clientId = config()['google_client_id'] ?? '';
$server = [
    'user' => $user ? ['name' => $user['name'], 'email' => $user['email'], 'picture' => $user['picture']] : null,
    'clientId' => $clientId,
    // Payments use the same Marz Pay account and tables as the AI courses (academy/api/pay-start.php)
    'payReady' => marzpay_configured(),
    'access' => ['levels' => [], 'pass_until' => null],
    'payments' => [],
];
try {
    $prices = course_prices();
    $server['prices'] = ['easy' => $prices['lugbara-easy'], 'medium' => $prices['lugbara-medium'], 'pass' => $prices['lugbara-pass']];
    if ($user) {
        $server['access'] = lugbara_access((int) $user['id']);
        $stmt = db()->prepare(
            "SELECT course, amount, phone, reference, provider_txn, updated_at FROM academy_payments
             WHERE user_id = ? AND status = 'completed' AND course LIKE 'lugbara-%' ORDER BY updated_at DESC"
        );
        $stmt->execute([$user['id']]);
        $titles = lugbara_products();
        foreach ($stmt->fetchAll() as $row) {
            $server['payments'][] = [
                'item' => $titles[$row['course']]['title'] ?? $row['course'],
                'amount' => (int) $row['amount'],
                'phone' => substr($row['phone'], 0, -6) . '•••' . substr($row['phone'], -3),
                'ref' => $row['provider_txn'] ?: substr($row['reference'], 0, 8),
                'date' => strtotime($row['updated_at']) * 1000,
            ];
        }
    }
} catch (Throwable $e) {
    error_log('Lugbara: could not load access or prices: ' . $e->getMessage());
}
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Lugbara Learn</title>
<link rel="manifest" href="manifest.json">
<meta name="theme-color" content="#ffb400">
<link rel="icon" type="image/png" href="icons/favicon.png">
<link rel="apple-touch-icon" href="icons/apple-touch-icon.png">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="Lugbara">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="csrf-token" content="<?= h(csrf_token()) ?>">
<?php if ($clientId): ?><script src="https://accounts.google.com/gsi/client" async></script><?php endif; ?>
<link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@600;800&family=Nunito:wght@400;600;800&display=swap" rel="stylesheet">
<style>
/* VOICE everyday learning: warm, playful, tidy like a shipped app
   IDEA a footpath climbing the hills of West Nile; each course is a higher hill, each lesson a stop
   PICTURE sunlit Arua hills on the catalogue, the lesson trail on Learn, a certificate at the summit
   COLOUR white ground, sun-gold (Easy), clay (Medium), deep teal (Hard); night = same hills at dusk
   TYPE Baloo 2 display + Nunito text
   LAYOUT laptop: catalogue cards in three columns, trail + stats rail; phone: one column, tabs full width */
:root{color-scheme:light dark;--bg:light-dark(#fff,#15130e);--ink:light-dark(#201a10,#f5efe2);--mut:light-dark(#6b604c,#b3a88f);--pan:light-dark(#fff6d9,#262014);--line:light-dark(#efe2bf,#3b3322);--sun:#ffb400;--sund:#b97f00;--clay:#d2471f;--teal:#0b6b62;--ok:#1f9d55;--bad:#e5484d;--lock:light-dark(#e6e1d6,#3a372f)}
:root[data-theme=light]{color-scheme:light}:root[data-theme=dark]{color-scheme:dark}
*{box-sizing:border-box;min-width:0}
html,body{margin:0}
body{background:var(--bg);color:var(--ink);font:16px/1.55 Nunito,system-ui,sans-serif;overflow-x:clip}
h1,h2,h3{font-family:"Baloo 2",Nunito,sans-serif;line-height:1.05;letter-spacing:-.01em;margin:0}
button{font:inherit;color:inherit;cursor:pointer}
button:focus-visible,input:focus-visible,a:focus-visible,summary:focus-visible{outline:3px solid #0f8a7e;outline-offset:2px}
.btn{border:0;border-radius:14px;padding:12px 22px;min-height:48px;font-weight:800;background:var(--sun);color:#2a1c00;box-shadow:0 4px 0 var(--sund);text-decoration:none;display:inline-flex;align-items:center;justify-content:center;gap:8px}
.btn:active{transform:translateY(3px);box-shadow:0 1px 0 var(--sund)}
.btn.ghost{background:var(--pan);color:var(--ink);box-shadow:0 4px 0 var(--line)}
.btn.dark{background:var(--ink);color:var(--bg);box-shadow:0 4px 0 color-mix(in srgb,var(--ink),#000 40%)}
.btn.wide{width:100%}
.btn:disabled{background:var(--lock);color:var(--mut);box-shadow:0 4px 0 var(--line);cursor:default}
.note{font-size:14px;color:var(--mut);margin:6px 0 0}
.link{background:none;border:0;color:#0f8a7e;font-weight:800;padding:8px 0;text-decoration:underline;min-height:40px}
.badge{display:inline-block;border-radius:999px;padding:2px 12px;font-size:13px;font-weight:800;color:#fff;background:var(--c,#999);white-space:nowrap}
@media (prefers-reduced-motion:reduce){*,*::before,*::after{animation:none!important;transition:none!important}}
</style></head><body>
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
<symbol id="i-fire" viewBox="0 0 24 24"><path d="M12 2c1 4 6 6 6 12a6 6 0 0 1-12 0c0-3 2-5 3-6 0 2 1 3 2 3 0-3-1-6 1-9z" fill="#ff7a1a"/><path d="M12 13c2 2 3 3 3 5a3 3 0 0 1-6 0c0-2 2-3 3-5z" fill="#ffd23f"/></symbol>
<symbol id="i-bolt" viewBox="0 0 24 24"><path d="M13 2 4 14h7l-1 8 9-12h-7z" fill="#ffb400"/></symbol>
<symbol id="i-heart" viewBox="0 0 24 24"><path d="M12 21s-8-5-8-11a4.5 4.5 0 0 1 8-3 4.5 4.5 0 0 1 8 3c0 6-8 11-8 11z" fill="#e5484d"/></symbol>
<symbol id="i-check" viewBox="0 0 24 24"><path d="m5 12 5 5 9-10" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"/></symbol>
<symbol id="i-lock" viewBox="0 0 24 24"><rect x="5" y="11" width="14" height="10" rx="2" fill="currentColor"/><path d="M8 11V8a4 4 0 0 1 8 0v3" fill="none" stroke="currentColor" stroke-width="2.4"/></symbol>
<symbol id="i-star" viewBox="0 0 24 24"><path d="m12 2 3 7 7 .6-5.3 4.7 1.6 7.2L12 17.8 5.7 21.5l1.6-7.2L2 9.6 9 9z" fill="currentColor"/></symbol>
<symbol id="i-cup" viewBox="0 0 24 24"><path d="M7 3h10v5a5 5 0 0 1-10 0zM7 5H3v2a4 4 0 0 0 4 4M17 5h4v2a4 4 0 0 1-4 4M12 13v4M8 21h8l-1-4H9z" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round"/></symbol>
<symbol id="i-sun" viewBox="0 0 24 24"><circle cx="12" cy="12" r="5" fill="#ffb400"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M4.9 4.9 7 7M17 17l2.1 2.1M4.9 19.1 7 17M17 7l2.1-2.1" stroke="#ffb400" stroke-width="2.2" stroke-linecap="round"/></symbol>
<symbol id="i-leaf" viewBox="0 0 24 24"><path d="M4 20C4 10 10 4 20 4c0 10-6 16-16 16z" fill="#1f9d55"/><path d="M4 20 14 10" stroke="#fff" stroke-width="1.8" stroke-linecap="round"/></symbol>
<symbol id="i-get" viewBox="0 0 24 24"><path d="M12 3v11m-5-5 5 5 5-5M5 20h14" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></symbol>
<symbol id="i-play" viewBox="0 0 24 24"><path d="M8 5v14l11-7z" fill="currentColor"/></symbol>
</svg>

<style>
.top{position:sticky;top:0;z-index:5;background:var(--bg);border-bottom:2px solid var(--line);display:flex;align-items:center;gap:12px;padding:8px max(4vw,16px);flex-wrap:wrap}
.logo{display:flex;align-items:center;gap:8px;font-family:"Baloo 2";font-weight:800;font-size:24px;color:var(--clay);text-decoration:none}
.logo svg{width:34px;height:34px}
.tabs{display:flex;gap:4px;margin-right:auto}
.tabs a{padding:8px 14px;border-radius:12px;text-decoration:none;color:var(--mut);font-weight:800;min-height:44px;display:flex;align-items:center}
.tabs a.on{background:var(--pan);color:var(--ink);box-shadow:inset 0 0 0 2px var(--line)}
.pills{display:flex;gap:12px;font-weight:800;align-items:center}
.pill{display:flex;align-items:center;gap:4px;white-space:nowrap}.pill svg{width:22px;height:22px}
.acct{border:0;background:var(--ink);color:var(--bg);border-radius:999px;min-height:40px;padding:6px 16px;font-weight:800}
.getapp{border:2px solid var(--line);background:var(--pan);color:var(--ink);border-radius:999px;min-height:40px;padding:6px 14px 6px 10px;font-weight:800;display:inline-flex;align-items:center;gap:6px}
.getapp svg{width:20px;height:20px;color:var(--clay)}
.getapp[hidden],.appband[hidden],.meapp[hidden]{display:none}
@media(max-width:420px){.getapp span{display:none}.getapp{padding:6px 10px}}
.acct.av{width:40px;height:40px;overflow:hidden;padding:0;background:var(--clay);color:#fff;font-family:"Baloo 2";font-size:18px}
@media(max-width:720px){.logo span{display:none}.tabs{order:3;width:100%;justify-content:space-between;margin:0}.tabs a{flex:1;justify-content:center;padding:8px 2px;font-size:14px}.pills{margin-left:auto}}
</style>
<header class="top">
<a class="logo" href="#courses"><svg viewBox="0 0 40 40" aria-hidden="true"><circle cx="20" cy="20" r="19" fill="#ffb400"/><path d="M3 27c6-7 10-9 15-5 4-6 9-8 19 3v3a19 19 0 0 1-34 0z" fill="#d2471f"/><path d="M12 33c3-3 6-4 8-2" stroke="#fff" stroke-width="2" fill="none" stroke-linecap="round"/></svg><span>Lugbara Learn</span></a>
<nav class="tabs"><a href="#courses" data-v="courses">Courses</a><a href="#learn" data-v="learn">Learn</a><a href="#games" data-v="games">Games</a><a href="#words" data-v="words">Words</a><a href="#translate" data-v="translate">Translate</a></nav>
<div class="pills"><span class="pill" title="Day streak"><svg><use href="#i-sun"/></svg><b id="pStreak">0</b></span><span class="pill" title="Total XP"><svg><use href="#i-bolt"/></svg><b id="pXp">0</b></span><span class="pill" title="Words learned"><svg><use href="#i-leaf"/></svg><b id="pWords">0</b></span><button class="getapp" id="getApp" hidden title="Install the Lugbara Learn app"><svg><use href="#i-get"/></svg><span>Get app</span></button><button class="acct" id="acct">Sign in</button></div>
</header>

<style>
.view{display:none}.view.on{display:block}
.band{padding:clamp(24px,4vw,48px) max(4vw,16px)}
.in{max-width:1180px;margin:0 auto}
.hero{position:relative;min-height:340px;display:grid;align-items:center;overflow:hidden;background:#ffb43d}
.hero>svg{position:absolute;inset:0;width:100%;height:100%}
.hero .in{position:relative;width:100%}
.hero .cap{max-width:520px;background:rgba(255,248,226,.92);border-radius:22px;padding:24px 26px;color:#2b1704}
.hero h1{font-size:clamp(34px,5vw,52px)}
.hero p{margin:10px 0 18px;font-size:17px;font-weight:600}
.hero .row{display:flex;gap:12px;flex-wrap:wrap}
.hero .btn.ghost{background:#fff;color:#2b1704;box-shadow:0 4px 0 #e2c58a}
.ccards{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,300px),1fr));gap:20px}
.cc{border:2px solid var(--line);border-radius:22px;overflow:hidden;display:flex;flex-direction:column;background:var(--bg)}
.cc .hd{background:var(--c);color:#fff;padding:18px 20px 16px;position:relative;min-height:128px}
.cc .hd svg{position:absolute;right:0;bottom:0;width:150px;height:100%;opacity:.9}
.cc .hd .lv{font-weight:800;font-size:14px;background:rgba(0,0,0,.18);border-radius:999px;padding:2px 12px;display:inline-block}
.cc .hd h3{font-size:28px;margin-top:10px;max-width:70%}
.cc .bd{padding:16px 20px 20px;display:flex;flex-direction:column;gap:10px;flex:1}
.cc ul{margin:0;padding-left:20px;color:var(--mut)}
.meta{display:flex;gap:14px;flex-wrap:wrap;font-size:14px;font-weight:700;color:var(--mut)}
.cc .ft{margin-top:auto;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding-top:8px}
.price{font-family:"Baloo 2";font-size:26px;font-weight:800;white-space:nowrap}
.price small{font-family:Nunito;font-size:13px;color:var(--mut);font-weight:700}
.prog{height:10px;border-radius:99px;background:var(--lock);overflow:hidden}.prog i{display:block;height:100%;background:var(--c,var(--sun));border-radius:99px}
.sh2{display:flex;justify-content:space-between;align-items:end;gap:12px;flex-wrap:wrap;margin-bottom:18px}
.sh2 h2{font-size:clamp(28px,3.4vw,36px)}
.steps{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,220px),1fr));gap:16px;counter-reset:s;list-style:none;padding:0;margin:0}
.steps li{border-top:4px solid var(--c);padding-top:12px}
.steps b{font-family:"Baloo 2";font-size:21px;display:block}
.steps span{color:var(--mut)}
.certband{background:var(--pan);display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.2fr);gap:32px;align-items:center}
@media(max-width:760px){.certband{grid-template-columns:minmax(0,1fr)}}
.appband{background:var(--teal);color:#fff;display:grid;grid-template-columns:minmax(0,1.3fr) minmax(0,1fr);gap:32px;align-items:center}
.appband h2{font-size:clamp(28px,3.4vw,36px)}
.appband p{margin:10px 0 18px;font-size:17px;color:#d9f1ec}
.appband ul{margin:0 0 20px;padding:0;list-style:none;display:grid;gap:8px;font-weight:700}
.appband li{display:flex;gap:10px;align-items:center}.appband li svg{width:22px;height:22px;flex:none;color:#ffd65c}
.appband .btn{background:#ffb400}
.aphone{justify-self:center;width:210px;aspect-ratio:9/17;border-radius:34px;background:#08443e;border:8px solid #052e2a;padding:26px 16px;display:grid;grid-template-columns:repeat(3,1fr);gap:16px 12px;align-content:start;box-shadow:0 24px 40px rgba(0,0,0,.25)}
.aphone i{display:block;aspect-ratio:1;border-radius:14px;background:rgba(255,255,255,.12)}
.aphone .papp{background:none;display:grid;justify-items:center;gap:4px;font:800 11px Nunito;color:#fff;font-style:normal}
.aphone .papp img{width:100%;border-radius:14px;box-shadow:0 0 0 3px #ffd65c}
@media(max-width:760px){.appband{grid-template-columns:minmax(0,1fr)}.aphone{width:170px}}
.steps2{margin:14px 0 4px;padding-left:22px;display:grid;gap:10px}
.steps2 b{white-space:nowrap}
.foot{border-top:2px solid var(--line);color:var(--mut);font-size:14px}
</style>
<section class="view" id="v-courses">
<div class="hero band">
<svg viewBox="0 0 1200 340" preserveAspectRatio="xMidYMax slice" aria-hidden="true">
<defs><linearGradient id="sky" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#ffd65c"/><stop offset="1" stop-color="#ff9b3d"/></linearGradient></defs>
<rect width="1200" height="340" fill="url(#sky)"/>
<circle cx="930" cy="150" r="62" fill="#fff3c4"/><circle cx="930" cy="150" r="92" fill="#fff3c4" opacity=".25"/>
<path d="M640 340 L840 120 Q880 80 930 130 L1200 340z" fill="#f08a3c"/>
<path d="M840 120 Q880 80 930 130 L880 340 L840 340z" fill="#e2702a" opacity=".6"/>
<path d="M0 340 V250 Q180 190 360 230 T720 215 T1200 235 V340z" fill="#d2471f"/>
<path d="M0 340 V295 Q240 255 500 285 T1200 280 V340z" fill="#9c3214"/>
<g stroke="#5c1d0a" stroke-width="5" fill="none" stroke-linecap="round"><path d="M1090 300 v-40 M1090 266 q-18 -8 -26 6 M1090 266 q18 -10 28 2"/></g>
<ellipse cx="1090" cy="252" rx="40" ry="12" fill="#5c1d0a"/>
<path d="M560 340 q40 -50 110 -55 t120 -40 t70 -60" stroke="#ffe08a" stroke-width="6" fill="none" stroke-dasharray="2 14" stroke-linecap="round"/>
<g fill="#fff"><circle cx="670" cy="285" r="9"/><circle cx="790" cy="245" r="9"/><circle cx="860" cy="185" r="11"/></g>
</svg>
<div class="in"><div class="cap"><h1>Learn Lugbara, one hill at a time</h1><p>Three levels of short lessons, games and a certificate at the top. Start with your first greeting today.</p><div class="row"><a class="btn" href="#learn" id="heroStart">Start learning</a><button class="btn ghost" id="heroPlace">Find my level</button></div></div></div>
</div>
<div class="band"><div class="in">
<div class="sh2"><h2>Courses</h2><span class="note" style="margin:0">Already speak some Lugbara? Take the 2-minute placement test and skip ahead.</span></div>
<div class="ccards" id="ccards"></div>
</div></div>
<div class="band" style="padding-top:0"><div class="in">
<div class="sh2"><h2>How it works</h2></div>
<ol class="steps">
<li style="--c:#e6a100"><b>Sign in with Google</b><span>One tap with your Google account, the same one you use for Eltech Academy. Your lessons, XP and certificates are saved to it.</span></li>
<li style="--c:#e6a100"><b>Start with greetings</b><span>Short scenes, word puzzles and games teach you to greet people and count to ten.</span></li>
<li style="--c:#d2471f"><b>Climb at your own pace</b><span>Test out of what you already know, practise with games and keep a daily streak.</span></li>
<li style="--c:#0b6b62"><b>Earn your certificate</b><span>Pass the final test at 80% and get a certificate with an ID anyone can verify.</span></li>
</ol>
</div></div>
<div class="band certband"><div><h2 style="font-size:clamp(28px,3.4vw,36px)">A certificate employers can check</h2><p class="note" style="font-size:16px">Every certificate carries your name, level, date and a unique ID. Share it on WhatsApp or LinkedIn; anyone can confirm it on the verify page.</p><button class="btn dark" id="certPreview" style="margin-top:12px">Preview a certificate</button></div><div id="certSample"></div></div>
<div class="band appband" id="appBand" hidden><div><h2>Put Lugbara on your home screen</h2><p>Install Lugbara Learn as an app. It opens straight to your lessons, full screen, with no browser bars and no app store.</p><ul><li><svg><use href="#i-check"/></svg>One tap from your home screen</li><li><svg><use href="#i-check"/></svg>Tiny download, under 100 KB</li><li><svg><use href="#i-check"/></svg>Signs in with the same Google account</li></ul><button class="btn" data-install><svg width="20" height="20"><use href="#i-get"/></svg>Install the app</button></div><div class="aphone" aria-hidden="true"><i></i><i></i><i></i><i></i><span class="papp"><img src="icons/icon-192.png" alt="">Lugbara</span><i></i><i></i><i></i><i></i></div></div>
<div class="band foot"><div class="in">Lugbara Learn demo build. Words follow the Ayivu standard taught in schools and still need checking by native speakers. Certificates are kept on this device for now.</div></div>
</section>

<style>
.chero{background:var(--c);color:#fff}
.chero .in{display:grid;grid-template-columns:minmax(0,1.6fr) minmax(0,1fr);gap:28px;align-items:start}
@media(max-width:820px){.chero .in{grid-template-columns:minmax(0,1fr)}}
.chero h1{font-size:clamp(34px,5vw,48px);margin:8px 0}
.chero p{font-size:17px;font-weight:600;margin:0 0 12px;opacity:.95}
.chero .meta{color:#fff;opacity:.95}
.back{color:#fff;font-weight:800;text-decoration:none}
.buy{background:var(--bg);color:var(--ink);border-radius:22px;padding:20px;box-shadow:0 10px 0 rgba(0,0,0,.12)}
.buy ul{list-style:none;padding:0;margin:12px 0 0;display:grid;gap:6px;font-size:15px}
.buy li{display:flex;gap:8px;align-items:center}.buy li svg{width:18px;height:18px;color:var(--ok);flex:none}
.learnlist{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,260px),1fr));gap:8px 24px;padding:0;list-style:none}
.learnlist li{display:flex;gap:8px}.learnlist svg{width:20px;height:20px;color:var(--ok);flex:none;margin-top:3px}
details.unitd{border:2px solid var(--line);border-radius:16px;margin-bottom:10px;overflow:hidden}
details.unitd summary{cursor:pointer;padding:14px 18px;font-weight:800;display:flex;justify-content:space-between;gap:12px;list-style:none;min-height:52px}
details.unitd summary::-webkit-details-marker{display:none}
details.unitd ol{margin:0;padding:0 18px 14px 40px}
details.unitd li{padding:6px 0;border-top:1px solid var(--line);display:flex;justify-content:space-between;gap:12px;align-items:center}
.pv{border:0;background:none;color:#0f8a7e;font-weight:800;text-decoration:underline;min-height:40px}
.twocol{display:grid;grid-template-columns:minmax(0,1.6fr) minmax(0,1fr);gap:32px}
@media(max-width:820px){.twocol{grid-template-columns:minmax(0,1fr)}}
</style>
<section class="view" id="v-course"></section>

<style>
.wrap{max-width:1180px;margin:0 auto;padding:0 max(4vw,16px) 64px;display:grid;grid-template-columns:minmax(0,1fr) 320px;gap:32px}
@media(max-width:900px){.wrap{grid-template-columns:minmax(0,1fr)}.rail{order:-1}}
/* course picker: locked courses are striped, dashed and grey */
.cswitch{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin:20px 0 8px}
@media(max-width:640px){.cswitch{grid-template-columns:minmax(0,1fr)}}
.cs{border:2px solid var(--line);background:var(--bg);border-radius:16px;padding:10px 14px;text-align:left;display:grid;grid-template-columns:auto minmax(0,1fr);gap:0 10px;align-items:center;min-height:62px}
.cs i{grid-row:span 2;width:12px;height:12px;border-radius:50%;background:var(--c)}
.cs b{font-weight:800}
.cs small{font-size:13px;color:var(--mut);font-weight:700;display:flex;gap:5px;align-items:center}
.cs small svg{width:13px;height:13px}
.cs.on{border-color:var(--c);box-shadow:inset 0 0 0 1px var(--c);background:color-mix(in srgb,var(--c) 12%,var(--bg))}
.cs.locked{border-style:dashed;color:var(--mut);background:repeating-linear-gradient(135deg,var(--pan) 0 8px,var(--bg) 8px 16px)}
.cs.locked i{background:var(--lock)}
.cs.locked.on{border-color:var(--mut);box-shadow:inset 0 0 0 1px var(--mut)}
.gate{border:2px dashed var(--c);border-radius:18px;padding:14px 18px;margin-top:16px;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}
.gate b svg{width:16px;height:16px;vertical-align:-2px}
/* the footpath: each unit is a hill, each lesson a stop on a dotted path */
.uhead{display:flex;align-items:center;gap:14px;margin:30px 0 8px;flex-wrap:wrap}
.uhead .hillico{width:56px;height:40px;flex:none}
.uhead h2{font-size:24px}
.uhead p{margin:0;color:var(--mut);font-weight:600;font-size:15px}
.uhead .uc{margin-left:auto;display:flex;align-items:center;gap:10px;font-weight:800;font-size:14px;color:var(--mut);flex-wrap:wrap}
.testout{border:2px solid var(--line);background:var(--bg);border-radius:999px;padding:6px 14px;font-weight:800;font-size:14px;min-height:40px;color:var(--ink)}
.testout:hover{border-color:#0f8a7e}
.route{position:relative;list-style:none;margin:0;padding:4px 0}
.route::before{content:"";position:absolute;left:23px;top:0;bottom:0;border-left:4px dotted var(--line)}
.stop{position:relative;display:grid;grid-template-columns:50px minmax(0,1fr);gap:14px;align-items:start;padding:7px 0}
.pin{position:relative;z-index:1;width:50px;height:50px;border-radius:50%;display:grid;place-items:center;font-family:"Baloo 2";font-weight:800;font-size:20px;background:var(--bg);border:3px solid var(--line);color:var(--mut);margin-top:4px}
.pin svg{width:24px;height:24px}
.card{border:2px solid var(--line);border-radius:18px;padding:12px 16px;background:var(--bg);color:var(--ink);text-align:left;width:100%;display:grid;gap:6px}
.card .t{display:flex;justify-content:space-between;gap:10px;align-items:center;flex-wrap:wrap}
.card h3{font-size:20px}
.card .hook{margin:0;font-weight:600}
.card .go{justify-self:start;margin-top:6px}
.card .meta2{font-size:14px;color:var(--mut);font-weight:700}
.stop.done .pin{background:var(--ok);border-color:var(--ok);color:#fff}
.stop.done .card{border-color:color-mix(in srgb,var(--ok) 50%,var(--line));background:color-mix(in srgb,var(--ok) 8%,var(--bg))}
.stop.done h3{color:var(--ok)}
.stop.cur .pin{background:var(--sun);border-color:var(--sun);color:#2a1c00;box-shadow:0 0 0 7px color-mix(in srgb,var(--sun) 28%,transparent)}
.stop.cur .card{border:3px solid var(--sun);padding:16px 18px;background:var(--pan)}
.stop.cur h3{font-size:25px}
.stop.later .card{color:var(--mut)}
.stop.lock .pin{background:var(--lock);border-color:var(--lock);color:var(--mut)}
.stop.lock .card{border-style:dashed;background:transparent;color:var(--mut)}
.stop.lock h3{opacity:.75}
.tag{font-size:12px;font-weight:800;border-radius:999px;padding:3px 10px;white-space:nowrap;text-transform:uppercase;letter-spacing:.04em;display:inline-flex;gap:4px;align-items:center}
.tag svg{width:12px;height:12px}
.tag.ok{background:var(--ok);color:#fff}
.tag.free{background:var(--sun);color:#2a1c00}
.tag.lk{background:var(--lock);color:var(--mut)}
.tag.next{background:var(--ink);color:var(--bg)}
.peek{display:flex;gap:6px;flex-wrap:wrap}
.peek span{font-size:13px;font-weight:800;border-radius:8px;padding:2px 8px;background:var(--bg);color:var(--clay);border:1px solid var(--line)}
.stop.done .peek span{background:color-mix(in srgb,var(--ok) 14%,var(--bg));color:var(--ok);border-color:transparent}
.stop.pay .pin{background:var(--clay);border-color:var(--clay);color:#fff}
.paycard{border:3px solid var(--clay);border-radius:18px;padding:16px 18px;background:color-mix(in srgb,var(--clay) 7%,var(--bg));display:grid;gap:10px}
.paycard h3{font-size:23px}
.paycard .nets{display:flex;gap:8px;flex-wrap:wrap}
.rail{padding-top:20px;display:flex;flex-direction:column;gap:16px}
@media(min-width:901px){.rail{position:sticky;top:70px;align-self:start}}
.box{border:2px solid var(--line);border-radius:20px;padding:16px 18px}
.box h3{font-size:20px;margin-bottom:8px}
.goal{display:flex;align-items:center;gap:14px}
.goal .ring{width:64px;height:64px;flex:none}
.wod b{font-family:"Baloo 2";font-size:30px;color:var(--clay);display:block;line-height:1.1}
.wod span{color:var(--mut)}
@media(max-width:900px){.rail{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr))}}
</style>
<section class="view" id="v-learn"><div class="wrap">
<main><div class="cswitch" id="cswitch"></div><div id="gateBox"></div><div id="path"></div></main>
<aside class="rail">
<div class="box"><div class="goal"><svg class="ring" viewBox="0 0 64 64" aria-hidden="true"><circle cx="32" cy="32" r="26" fill="none" stroke="var(--lock)" stroke-width="9"/><circle id="ringArc" cx="32" cy="32" r="26" fill="none" stroke="#ffb400" stroke-width="9" stroke-linecap="round" stroke-dasharray="0 999" transform="rotate(-90 32 32)"/></svg><div><h3 style="margin:0">Daily goal</h3><div id="goalTxt" style="font-weight:800"></div><div class="note" style="margin:0">30 XP a day keeps the streak alive</div></div></div></div>
<div class="box wod"><h3>Word of the day</h3><b id="wodL"></b><span id="wodE"></span></div>
<div class="box" id="guestBox"></div>
</aside>
</div></section>

<style>
.gcards{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,260px),1fr));gap:20px;margin-top:20px}
.gcard{border:2px solid var(--line);border-radius:22px;overflow:hidden;display:flex;flex-direction:column}
.gcard .art{height:150px}.gcard .art svg{width:100%;height:100%;display:block}
.gcard .bd{padding:18px;display:flex;flex-direction:column;gap:8px;flex:1}
.gcard h3{font-size:24px}.gcard p{margin:0;color:var(--mut)}
.gcard .row{display:flex;justify-content:space-between;align-items:center;margin-top:auto;padding-top:8px;gap:12px;flex-wrap:wrap}
.vh h1{font-size:clamp(30px,4vw,40px)}.vh p{margin:6px 0 0;color:var(--mut)}
</style>
<section class="view" id="v-games"><div class="band"><div class="in">
<div class="vh"><h1>Games</h1><p>Short rounds built from the words you have met. Each finished game earns XP.</p></div>
<div class="gcards">
<article class="gcard"><div class="art"><svg viewBox="0 0 300 150" preserveAspectRatio="xMidYMid slice" aria-hidden="true"><rect width="300" height="150" fill="#0b6b62"/><g font-family="Baloo 2" font-weight="800" font-size="20" text-anchor="middle"><rect x="40" y="30" width="70" height="90" rx="12" fill="#ffb400" transform="rotate(-8 75 75)"/><text x="75" y="82" fill="#3a1d05" transform="rotate(-8 75 75)">funo</text><rect x="115" y="26" width="70" height="90" rx="12" fill="#fff"/><text x="150" y="78" fill="#0b6b62">?</text><rect x="190" y="30" width="70" height="90" rx="12" fill="#d2471f" transform="rotate(8 225 75)"/><text x="225" y="74" fill="#fff" font-size="15" transform="rotate(8 225 75)">ground-</text><text x="225" y="92" fill="#fff" font-size="15" transform="rotate(8 225 75)">nuts</text></g></svg></div>
<div class="bd"><h3>Pair up</h3><p>Flip cards and match each Lugbara word with its meaning in as few moves as you can.</p><div class="row"><span id="memBest" class="pill"></span><button class="btn" id="goMem">Play</button></div></div></article>
<article class="gcard"><div class="art"><svg viewBox="0 0 300 150" preserveAspectRatio="xMidYMid slice" aria-hidden="true"><rect width="300" height="150" fill="#d2471f"/><circle cx="230" cy="40" r="22" fill="#ffd65c"/><path d="M0 150v-40q75-30 150 0t150-10v50z" fill="#9c3214"/><rect x="40" y="70" width="60" height="44" rx="8" fill="#ffb400"/><rect x="120" y="58" width="60" height="56" rx="8" fill="#fff"/><text x="70" y="99" font-family="Baloo 2" font-weight="800" font-size="20" text-anchor="middle" fill="#3a1d05">60s</text><text x="150" y="94" font-family="Baloo 2" font-weight="800" font-size="22" text-anchor="middle" fill="#d2471f">towi</text></svg></div>
<div class="bd"><h3>Market rush</h3><p>The seller is in a hurry. Answer as many words as you can in 60 seconds. Wrong answers cost 3 seconds.</p><div class="row"><span id="rushBest" class="pill"></span><button class="btn" id="goRush">Play</button></div></div></article>
</div></div></div></section>

<style>
.tools{display:flex;gap:10px;flex-wrap:wrap;margin:18px 0 10px}
.tools input{flex:1 1 220px;font:inherit;font-size:16px;padding:10px 14px;border-radius:12px;border:2px solid var(--line);background:var(--bg);color:var(--ink);min-height:46px}
.chips{display:flex;gap:6px;flex-wrap:wrap}
.chip{border:2px solid var(--line);background:var(--bg);border-radius:999px;padding:6px 14px;font-weight:800;min-height:40px}
.chip.on{background:var(--ink);color:var(--bg);border-color:var(--ink)}
table{width:100%;border-collapse:collapse}
th{text-align:left;font-size:13px;color:var(--mut);padding:8px;border-bottom:2px solid var(--line)}
td{padding:10px 8px;border-bottom:1px solid var(--line);vertical-align:top}
td.lg{font-weight:800;font-size:18px;color:var(--clay)}
td.nt{color:var(--mut);font-size:14px}
.empty{padding:30px;text-align:center;color:var(--mut)}
@media(max-width:600px){.stack thead{display:none}.stack tr{display:grid;padding-block:10px;border-bottom:1px solid var(--line)}.stack td{border:0;padding:2px 0}}
</style>
<style>
.trbox{border:2px solid var(--line);border-radius:22px;overflow:hidden;margin-top:20px}
.trhead{display:grid;grid-template-columns:1fr auto 1fr;align-items:center;background:var(--pan);border-bottom:2px solid var(--line);padding:8px 12px;font-weight:800}
.trhead span:last-child{text-align:right}
.trswap{border:2px solid var(--line);background:var(--bg);border-radius:999px;width:44px;height:44px;font-size:20px;display:grid;place-items:center}
.trgrid{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr)}
.trin{padding:16px;border-right:2px solid var(--line)}
.trin textarea{width:100%;min-height:120px;border:0;background:none;color:var(--ink);font:600 20px/1.4 Nunito,sans-serif;resize:vertical;outline:none}
.trin textarea:focus-visible{outline:none}
.trbox:focus-within{border-color:#0f8a7e}
.trout{padding:16px;background:color-mix(in srgb,var(--pan) 45%,var(--bg));display:flex;flex-direction:column;gap:10px}
.trtext{font:800 24px/1.35 "Baloo 2",Nunito,sans-serif;color:var(--clay);min-height:64px;word-break:break-word}
.trtext .unk{color:var(--mut);font-family:Nunito;font-weight:700;font-size:18px;border-bottom:2px dashed var(--line)}
.trtext .ph{color:var(--mut);font:600 18px Nunito,sans-serif}
.tracts{display:flex;gap:8px;flex-wrap:wrap;margin-top:auto}
.trex{display:flex;gap:6px;flex-wrap:wrap;margin-top:10px}
.trex button{border:2px solid var(--line);background:var(--bg);border-radius:999px;padding:4px 12px;font-weight:700;font-size:14px;min-height:36px}
.trparts{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,230px),1fr));gap:12px;margin-top:12px}
.trp{border:2px solid var(--line);border-radius:16px;padding:12px 14px;display:grid;gap:2px}
.trp .l{font:800 21px "Baloo 2";color:var(--clay)}.trp .e{font-weight:700}.trp .n{font-size:13px;color:var(--mut)}
.trp .w{font-size:13px;font-weight:800;margin-top:6px;display:flex;align-items:center;gap:4px;color:var(--mut)}
.trp .w.ok{color:var(--ok)}.trp .w svg{width:14px;height:14px}
.trp.unk{border-style:dashed;background:none}.trp.unk .l{color:var(--mut);font-size:18px}
.trhow{margin-top:22px;background:var(--pan);border-radius:16px;padding:14px 16px}
@media(max-width:720px){.trin textarea{min-height:90px;font-size:18px}.trgrid{grid-template-columns:minmax(0,1fr)}.trin{border-right:0;border-bottom:2px solid var(--line)}}
</style>
<section class="view" id="v-translate"><div class="band"><div class="in">
<div class="vh"><h1>Translate</h1><p>Type in English and see it in Lugbara, using the words and phrases from your lessons.</p></div>
<div class="trbox">
<div class="trhead"><span id="trFrom">English</span><button class="trswap" id="trSwap" aria-label="Swap languages" title="Swap languages">&#8644;</button><span id="trTo">Lugbara</span></div>
<div class="trgrid">
<div class="trin"><textarea id="trIn" aria-label="Text to translate" placeholder="Type here, e.g. Good morning, how are you?" maxlength="300"></textarea><div class="trex" id="trEx" aria-label="Examples"></div></div>
<div class="trout"><div class="trtext" id="trOut" aria-live="polite"></div><div class="tracts"><button class="btn ghost" id="trCopy" disabled>Copy</button><button class="btn" id="trPractise" disabled>Practise these words</button></div></div>
</div></div>
<div id="trPartsWrap" hidden><h2 style="font-size:26px;margin-top:26px">Word by word</h2><div class="trparts" id="trParts"></div></div>
<div class="trhow"><b>How this works</b><p class="note" style="margin:4px 0 0">Translate only uses the words and phrases taught in Lugbara Learn. It keeps them in the order you typed, and in full sentences Lugbara word order can differ. Words we have not taught yet stay grey, and more arrive as new lessons open.</p></div>
</div></div></section>

<section class="view" id="v-words"><div class="band"><div class="in">
<div class="vh"><h1>Word bank</h1><p>Every word in Starter and Everyday Lugbara. Search in Lugbara or English; apostrophes are optional.</p></div>
<div class="tools"><input id="q" type="search" placeholder="Search, e.g. mother or andri" aria-label="Search words"><div class="chips" id="chips"></div></div>
<table class="stack"><thead><tr><th>Lugbara</th><th>English</th><th>Notes</th><th>Level</th></tr></thead><tbody id="wlist"></tbody></table>
<div class="tools"><button class="btn" id="practiseSet">Practise this set</button></div>
</div></div></section>

<style>
.me{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:24px;margin-top:20px}
@media(max-width:820px){.me{grid-template-columns:minmax(0,1fr)}}
.mc{display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:4px 14px;align-items:center;padding:12px 0;border-top:1px solid var(--line)}
.mc .dot{width:14px;height:14px;border-radius:50%;background:var(--c)}
.mc .prog{grid-column:2/3}
.rc{display:flex;justify-content:space-between;gap:12px;padding:10px 0;border-top:1px solid var(--line);font-size:15px;flex-wrap:wrap}
.rc b{white-space:nowrap}
.vform{display:flex;gap:8px;flex-wrap:wrap}.vform input{flex:1 1 180px;font:inherit;font-size:16px;padding:10px 14px;border-radius:12px;border:2px solid var(--line);background:var(--bg);color:var(--ink);min-height:46px;text-transform:uppercase}
</style>
<section class="view" id="v-me"><div class="band"><div class="in" id="meIn"></div></div></section>

<style>
.ov{position:fixed;inset:0;z-index:20;background:var(--bg);display:none;flex-direction:column}
.ov.on{display:flex}
.ovh{display:flex;align-items:center;gap:14px;padding:14px max(4vw,16px);max-width:900px;width:100%;margin:0 auto}
.x{border:0;background:none;width:44px;height:44px;font-size:28px;color:var(--mut);line-height:1}
.bar{flex:1;height:16px;border-radius:99px;background:var(--lock);overflow:hidden}.bar i{display:block;height:100%;background:var(--sun);border-radius:99px;transition:width .4s}
.ovb{flex:1;overflow:auto;padding:12px max(4vw,16px) 24px;max-width:760px;width:100%;margin:0 auto}
.kick{font-family:"Baloo 2";font-size:clamp(24px,3.4vw,32px);margin:10px 0 18px}
.say{display:flex;align-items:center;gap:14px;margin-bottom:22px}
.say .who{width:76px;height:84px;flex:none}
.say .sp{border:2px solid var(--line);border-radius:16px;padding:12px 18px;font-size:24px;font-weight:800;color:var(--clay)}
.opts{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,220px),1fr));gap:12px}
.opt{border:2px solid var(--line);border-bottom-width:5px;background:var(--bg);border-radius:16px;padding:14px 16px;text-align:left;font-weight:800;font-size:17px;min-height:58px;display:flex;gap:12px;align-items:center}
.opt kbd{font:700 13px Nunito;border:2px solid var(--line);border-radius:8px;padding:1px 7px;color:var(--mut)}
.opt.sel{border-color:#0f8a7e;background:color-mix(in srgb,#0f8a7e 12%,var(--bg))}
.opt.good{border-color:var(--ok);background:color-mix(in srgb,var(--ok) 15%,var(--bg))}
.opt.wrong{border-color:var(--bad);background:color-mix(in srgb,var(--bad) 12%,var(--bg))}
.opt:disabled{opacity:.5;cursor:default}
.mcols{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:12px}.mcols>div{display:grid;gap:12px;align-content:start}
.ans{width:100%;font:inherit;font-size:20px;font-weight:700;padding:14px;border-radius:16px;border:2px solid var(--line);background:var(--pan);color:var(--ink);min-height:110px;resize:vertical}
.keys{display:flex;gap:8px;margin-top:10px}
.lcards{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,200px),1fr));gap:12px}
.lc{border:2px solid var(--line);border-radius:16px;padding:14px 16px;background:var(--pan)}
.lc b{font-family:"Baloo 2";font-size:24px;color:var(--clay);display:block;line-height:1.15}
.lc small{display:block;color:var(--mut);font-size:13px;margin-top:4px}
.ovf{border-top:2px solid var(--line);padding:16px max(4vw,16px)}
.ovf .fin{max-width:900px;margin:0 auto;display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap}
.ovf.ok{background:color-mix(in srgb,var(--ok) 16%,var(--bg));border-color:transparent}
.ovf.bad{background:color-mix(in srgb,var(--bad) 14%,var(--bg));border-color:transparent}
.ovf .msg h3{font-size:24px}.ovf.ok .msg h3{color:var(--ok)}.ovf.bad .msg h3{color:var(--bad)}
.ovf .msg p{margin:2px 0 0;font-weight:600}
.ovf.ok .btn{background:var(--ok);color:#fff;box-shadow:0 4px 0 #13703b}.ovf.bad .btn{background:var(--bad);color:#fff;box-shadow:0 4px 0 #a52d31}
.done{text-align:center;padding-top:16px}
.done svg{width:min(260px,70vw);height:auto}
.done h2{font-size:clamp(30px,5vw,44px);margin-top:10px}
.done .acts{display:flex;gap:12px;justify-content:center;flex-wrap:wrap;margin-top:18px}
.stats{display:flex;justify-content:center;gap:14px;flex-wrap:wrap;margin:20px 0}
.stat{border:2px solid var(--line);border-radius:16px;padding:10px 18px;min-width:110px}
.stat b{display:block;font-family:"Baloo 2";font-size:28px}.stat span{font-size:13px;color:var(--mut);font-weight:800}
.lvls{display:grid;gap:10px;max-width:440px;margin:18px auto;text-align:left}
.lvls div{display:grid;grid-template-columns:90px minmax(0,1fr);gap:10px;align-items:center;font-weight:800}
.mem{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px}
.tile{aspect-ratio:3/4;border-radius:14px;border:0;background:#0b6b62;color:#fff;font-weight:800;font-size:clamp(13px,2.4vw,18px);padding:6px;box-shadow:0 5px 0 #06443e;overflow-wrap:anywhere}
.tile.up{background:var(--bg);color:var(--ink);box-shadow:inset 0 0 0 2px var(--line)}
.tile.lg.up{color:var(--clay)}
.tile.got{background:color-mix(in srgb,var(--ok) 18%,var(--bg));color:var(--ok);box-shadow:none}
.hud{display:flex;gap:18px;font-weight:800;margin-bottom:16px;flex-wrap:wrap}
.slot{min-height:64px;border-bottom:3px dashed var(--line);display:flex;flex-wrap:wrap;gap:8px;padding:8px 0;margin-bottom:18px;align-items:center}
.tiles{display:flex;flex-wrap:wrap;gap:10px}
.tl{border:2px solid var(--line);border-bottom-width:4px;background:var(--bg);border-radius:12px;padding:8px 14px;font-weight:800;font-size:18px;min-height:48px;color:var(--clay)}
.tl.used{visibility:hidden}
.tfq{display:flex;flex-wrap:wrap;align-items:baseline;gap:10px;font-size:28px;margin-bottom:22px;border:2px solid var(--line);border-radius:18px;padding:18px 22px;background:var(--pan)}
.tfq b{font-family:"Baloo 2";color:var(--clay)}
.tfq span{font-size:18px;color:var(--mut);font-weight:700}
.hookp{font-size:17px;font-weight:600;margin:-6px 0 16px}
.chat{display:grid;gap:8px;margin:0 0 18px;max-width:440px}
.chat div{border-radius:16px;padding:8px 14px;background:var(--pan);border:2px solid var(--line);justify-self:start}
.chat div:nth-child(2){justify-self:end;background:color-mix(in srgb,var(--ok) 10%,var(--bg))}
.chat b{color:var(--clay);font-size:19px;display:block}
.chat span{font-size:14px;color:var(--mut)}
.freerib{display:inline-block;background:var(--pan);border:2px solid var(--line);border-radius:999px;padding:4px 14px;font-weight:800;margin:6px 0 0}
</style>
<div class="ov" id="ov" role="dialog" aria-modal="true" aria-label="Lesson">
<div class="ovh"><button class="x" id="close" aria-label="Close">&times;</button><div class="bar"><i id="prog" style="width:0"></i></div></div>
<div class="ovb" id="ob"></div>
<div class="ovf" id="of"><div class="fin"><div class="msg" id="omsg"></div><button class="btn" id="obtn" disabled>Check</button></div></div>
</div>

<style>
.sheet{position:fixed;inset:0;z-index:25;background:rgba(20,14,4,.55);display:none;align-items:center;justify-content:center;padding:16px}
.sheet.on{display:flex}
.sbox{background:var(--bg);border-radius:24px;width:min(520px,100%);max-height:calc(100% - 16px);overflow:auto;padding:24px;position:relative}
.sbox.widebox{width:min(820px,100%)}
.sbox h2{font-size:30px;margin-right:40px}
.sbox .x{position:absolute;right:12px;top:12px}
.sheet.busy .x{display:none}
.asteps{display:flex;align-items:center;gap:8px;margin:2px 44px 14px 0;white-space:nowrap;padding:0;list-style:none;font-size:13px;font-weight:800;color:var(--mut)}
.asteps li{display:flex;align-items:center;gap:6px}.asteps li+li::before{content:'';width:22px;height:2px;background:var(--line);margin-right:2px}
.asteps i{font-style:normal;width:22px;height:22px;border-radius:50%;display:grid;place-items:center;background:var(--lock);color:var(--mut)}
.asteps .on{color:var(--ink)}.asteps .on i{background:#0f8a7e;color:#fff}
.nextup{display:grid;grid-template-columns:auto minmax(0,1fr);gap:12px;align-items:center;border:2px solid var(--line);background:var(--pan);border-radius:16px;padding:12px 14px;margin:14px 0 4px}
.nextup .n{width:40px;height:40px;border-radius:50%;background:var(--sun);color:#2a1c00;display:grid;place-items:center;font:800 18px 'Baloo 2'}
.nextup b{display:block;font-size:17px}.nextup span{color:var(--mut);font-size:14px}
.gwrap{display:flex;justify-content:center;margin:20px 0 6px;min-height:44px}
.busybox{text-align:center;padding:18px 0 8px}
.busybox .spin2{width:46px;height:46px;border-radius:50%;border:5px solid var(--line);border-top-color:#0f8a7e;margin:0 auto 14px;animation:rot .8s linear infinite}
@keyframes rot{to{transform:rotate(360deg)}}
.field{display:grid;gap:6px;font-weight:800;margin:14px 0}
.field small{font-weight:600;color:var(--mut)}
.field input{font:inherit;font-size:16px;font-weight:600;padding:12px 14px;border-radius:12px;border:2px solid var(--line);background:var(--bg);color:var(--ink);min-height:48px;width:100%}
.err{color:var(--bad);font-weight:800;font-size:14px;min-height:20px;margin:4px 0}
.code{letter-spacing:.5em;text-align:center;font-size:24px!important;font-weight:800!important}
.demo{background:var(--pan);border-radius:12px;padding:8px 12px;font-weight:800;display:inline-block}
.rad{display:grid;gap:10px;margin:10px 0}
.rad label{border:2px solid var(--line);border-radius:16px;padding:12px 16px;display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:12px;align-items:center;cursor:pointer;min-height:56px}
.rad input{width:20px;height:20px;accent-color:#0f8a7e;margin:0}
.rad label:has(input:checked){border-color:#0f8a7e;background:color-mix(in srgb,#0f8a7e 8%,var(--bg))}
.rad b{white-space:nowrap}
.net{font-weight:800;border-radius:8px;padding:2px 10px;font-size:14px;white-space:nowrap}
.net.mtn{background:#ffcb05;color:#1a1a1a}.net.air{background:#e40000;color:#fff}
.ph{display:grid;grid-template-columns:auto minmax(0,1fr);border:2px solid var(--line);border-radius:12px;overflow:hidden}
.ph span{padding:12px;background:var(--pan);font-weight:800;display:flex;align-items:center}
.ph input{border:0!important;border-radius:0!important}
.wait{text-align:center;padding:10px 0}
.howpay{list-style:none;counter-reset:h;padding:0;margin:16px 0 4px;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}
.howpay li{counter-increment:h;background:var(--pan);border-radius:14px;padding:10px 12px;font-size:13px;line-height:1.3}
.howpay li::before{content:counter(h);display:grid;place-items:center;width:24px;height:24px;border-radius:50%;background:#0f8a7e;color:#fff;font-weight:800;margin-bottom:6px}
.howpay b{display:block;font-size:14px}.howpay span{color:var(--mut)}
@media(max-width:480px){.howpay{grid-template-columns:minmax(0,1fr)}.howpay li{display:grid;grid-template-columns:auto 1fr;column-gap:10px}.howpay li::before{grid-row:span 2;margin:0}}
.phone{width:120px;height:200px;margin:8px auto 14px;display:block}
.spin{animation:pulse 1.2s ease-in-out infinite}@keyframes pulse{50%{opacity:.35}}
.rcpt{border:2px dashed var(--line);border-radius:16px;padding:14px 18px;display:grid;gap:6px;margin:16px 0;font-size:15px}
.rcpt div{display:flex;justify-content:space-between;gap:12px}.rcpt b{white-space:nowrap}
.cert{position:relative;border-radius:16px;background:#fffdf5;color:#2b1704;padding:clamp(18px,4vw,40px);text-align:center;border:10px solid #ffb400;outline:2px solid #d2471f;outline-offset:-18px}
.cert .ct{font-family:"Baloo 2";font-size:clamp(14px,2vw,16px);color:#d2471f;font-weight:800}
.cert .nm{font-family:"Baloo 2";font-size:clamp(28px,5vw,44px);font-weight:800;margin:6px 0;line-height:1.05}
.cert .cn{font-size:clamp(16px,2.4vw,20px);font-weight:800}
.cert .row{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-top:18px;font-size:13px;text-align:left}
.cert .row b{display:block;font-size:15px}
.cert svg{width:64px;height:64px}
.toast{position:fixed;left:50%;bottom:24px;transform:translateX(-50%) translateY(140px);background:var(--ink);color:var(--bg);padding:12px 20px;border-radius:14px;font-weight:800;z-index:40;transition:transform .25s,visibility .25s;visibility:hidden;max-width:calc(100% - 32px)}
.toast.on{transform:translateX(-50%) translateY(0);visibility:visible}
</style>
<div class="sheet" id="sheet" role="dialog" aria-modal="true"><div class="sbox" id="sbox"><button class="x" data-act="close" aria-label="Close">&times;</button><div id="shb"></div></div></div>
<div class="toast" id="toast" role="status"></div>

<script>
{
const V=[
['Mi ifu ngoni?','Good morning','Literally “How did you wake up?”','g1','Greetings'],['Ngoni?','How are you?','Short everyday greeting','g1','Greetings'],['Ma muke','I am fine','The usual reply to Ngoni?','g1','Greetings'],["Angu owi 'bo",'The sun has risen','Said at dawn','g1','Greetings'],
["Awa'difo",'Thank you','','g2','Greetings'],['Kirikiri','Please','','g2','Greetings'],['Ila muke','Sleep well','Said at night','g2','Greetings'],
['toko/ogbo','zero','Both forms are used','n1','Numbers'],['alu','one','','n1','Numbers'],['iri','two','','n1','Numbers'],['na','three','','n1','Numbers'],['su','four','','n1','Numbers'],['towi/tawu','five','','n1','Numbers'],
['azia','six','','n2','Numbers'],['aziri','seven','','n2','Numbers'],['aro','eight','','n2','Numbers'],['oromi','nine','','n2','Numbers'],['mudri/modri','ten','','n2','Numbers'],
['ati/ata','father','','f1','Family'],['andri/andre','mother','Also ayia','f1','Family'],['adri','brother','Cousins are called brothers and sisters too','f1','Family'],['amvi','sister','','f1','Family'],
['mvi','son','','f2','Family'],['zi','daughter','','f2','Family'],['agupi','husband','','f2','Family'],['oku','wife','Also means women','f2','Family'],["a'bi",'grandfather','','f2','Family'],['dede','grandmother','','f2','Family'],
['mucele','rice','','d1','Food'],['eza','meat','','d1','Food'],["e'bi",'fish','','d1','Food'],['funo/funyo','groundnuts','','d1','Food'],['gbanda/ola','cassava','','d1','Food'],['augbe','egg','','d1','Food'],['majani','tea','','d1','Food'],
['imve','white','','c1','Colours'],['ini','black','','c1','Colours'],['eka/ika','red','','c1','Colours'],['foro','grey','','c1','Colours'],
["o'du",'day','Days are counted from Monday','c2','Days'],["o'du alu",'Monday','day one','c2','Days'],["o'du iri",'Tuesday','day two','c2','Days'],["o'du na",'Wednesday','day three','c2','Days'],["o'du su",'Thursday','day four','c2','Days'],["o'du towi",'Friday','day five','c2','Days'],["o'du azia",'Saturday','day six; also sabato','c2','Days'],['sabatu','Sunday','','c2','Days'],
['mudri drini alu','eleven','ten and one','m1','Big numbers'],['mudri drini iri','twelve','ten and two','m1','Big numbers'],['kali iri','twenty','','m1','Big numbers'],['kali na','thirty','','m1','Big numbers'],['kali su','forty','','m1','Big numbers'],
['turu alu','one hundred','','m2','Big numbers'],['turu iri','two hundred','','m2','Big numbers'],['turu na','three hundred','','m2','Big numbers'],['alifu alu','one thousand','','m2','Big numbers'],['milioni alu','one million','','m2','Big numbers'],
['Feburili','February','Traditional name: Kulini','m3','Months'],['Marici','March','Traditional name: Zengulu','m3','Months'],['Aprili','April','Traditional name: Ayi, the wet season','m3','Months'],['Mayi','May','','m3','Months'],['Juni','June','Traditional name: Emveki','m3','Months'],
['Julayi','July','Traditional name: Irri','m4','Months'],['Agoslo','August','Traditional name: Iripaku','m4','Months'],['Sebitemba','September','Traditional name: Lokopere','m4','Months'],['Okitoba','October','Traditional name: Abibi','m4','Months'],['Novemba','November','Traditional name: Waa','m4','Months'],['Desemba','December','Traditional name: Anyu fi kuma','m4','Months'],
['imve silili','very pure white','','m5','Shades'],['inibiricici','very dark','','m5','Shades'],['emvesi-enisi','black and white','','m5','Shades'],['foroto','greyish','','m5','Shades'],
['Arojo ngoa?','Where is the hospital?','Literally “where is the medicine-house?”','m6','Phrases'],['Ife mani augbe mundri','Give me ten eggs','Useful at the market','m6','Phrases']
].map(([l,e,n,k,cat],id)=>({id,l,e,n,k,cat,lvl:k[0]==='m'?'Medium':'Easy'}));
const C={
easy:{id:'easy',t:'Lugbara Starter',lvl:'Easy',c:'#d98f00',price:15000,hours:'6 to 8 hours',sub:'From your first greeting to counting, family and the market.',learn:['Greet people morning and night','Count from zero to ten','Name your family members','Shop for staples at the market','Describe colours and name the days'],units:[
{t:'Greetings',d:'Say hello the West Nile way',L:[['Morning greetings','g1'],['Polite words','g2'],['Greetings review','g']]},
{t:'Numbers 0 to 10',d:'Count, pay and bargain',L:[['Zero to five','n1'],['Six to ten','n2'],['Count it up','n']]},
{t:'Family',d:'Talk about the people at home',L:[['Parents and siblings','f1'],['Children, spouses, elders','f2'],['Family review','f']]},
{t:'At the market',d:'Name the food on the table',L:[['Staples and drinks','d1'],['Market review','d']]},
{t:'Colours and days',d:'Describe things and plan your week',L:[['Colours','c1'],['Days of the week','c2'],['Colours and days review','c']]}]},
medium:{id:'medium',t:'Everyday Lugbara',lvl:'Medium',c:'#d2471f',price:25000,hours:'about 10 hours',sub:'Big numbers, the calendar, shades of meaning and sentences you need in town.',learn:['Count to a million for prices','Name every month, with traditional names','Ask the way to the hospital','Order at the market in full sentences','Describe things with finer colour words'],units:[
{t:'Big numbers',d:'Prices, ages and amounts',L:[['Eleven to forty','m1'],['Hundreds and more','m2'],['Big numbers review','m1|m2']]},
{t:'Months',d:'The calendar and the seasons',L:[['February to June','m3'],['July to December','m4'],['Months review','m3|m4']]},
{t:'Describe and ask',d:'Get around and get what you need',L:[['Shades of colour','m5'],['Ask and order','m6|g1'],['Describe and ask review','m5|m6']]}]},
hard:{id:'hard',t:'Fluent Lugbara',lvl:'Hard',c:'#0b6b62',price:35000,soon:true,hours:'about 12 hours',sub:'Tone, proverbs, riddles and storytelling for confident speakers.',learn:['Hear and use tone to change meaning','Understand and use common proverbs','Solve and tell riddles','Tell a short story about your day','Write a letter or message in Lugbara'],units:[
{t:'Tone and meaning',d:'One spelling, several words',L:[['High and low tones'],['Words that change with tone'],['Tone review']]},
{t:"Proverbs (e'yo o'beza)",d:'Wisdom from the elders',L:[['Proverbs about family'],['Proverbs about work'],['Proverbs review']]},
{t:'Riddles and idioms',d:'Play with the language',L:[['Fireside riddles'],['Everyday idioms']]},
{t:'Telling a story',d:'Past tense and linking words',L:[['What happened yesterday'],['Tell a folk tale']]},
{t:'Letters and messages',d:'Write to family and friends',L:[['A message on WhatsApp'],['A formal letter']]}]}
};
const LV=['easy','medium','hard'];let PASS=80000;
const SV=<?= json_encode($server, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
if(SV.prices){C.easy.price=SV.prices.easy;C.medium.price=SV.prices.medium;PASS=SV.prices.pass}
const csrf=()=>document.querySelector('meta[name="csrf-token"]').content;
const post=(url,data)=>fetch(url,{method:'POST',body:data,headers:{'X-CSRF-Token':csrf()},credentials:'same-origin'});
const $=s=>document.querySelector(s);
const esc=s=>String(s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const shuf=a=>{a=a.slice();for(let i=a.length-1;i>0;i--){const j=Math.floor(Math.random()*(i+1));[a[i],a[j]]=[a[j],a[i]]}return a};
const show=l=>l.split('/')[0];
const norm=s=>s.toLowerCase().replace(/[’ʼ'`?!.,-]/g,'').replace(/\s+/g,' ').trim();
const ugx=n=>'UGX '+n.toLocaleString('en-US');
const wordsFor=k=>V.filter(w=>k.split('|').some(p=>w.k.startsWith(p)));
const lessons=cid=>{const o=[];C[cid].units.forEach((u,ui)=>u.L.forEach((l,li)=>o.push({id:cid+':'+ui+'-'+li,cid,ui,li,t:l[0],k:l[1]})));return o};
const d=new Date(),todayKey=d.getFullYear()+'-'+(d.getMonth()+1)+'-'+d.getDate();
const fmtDate=t=>new Date(t).toLocaleDateString('en-GB',{day:'numeric',month:'long',year:'numeric'});
const DEF=()=>({user:null,enrolled:[],waitlist:false,done:{easy:[],medium:[],hard:[]},xp:0,today:0,day:todayKey,streak:0,memBest:0,rushBest:0,active:'easy',certs:[],receipts:[]});
let S=DEF();
try{const s=JSON.parse(localStorage.getItem('lugbara-v3')||'null');if(s)S=Object.assign(DEF(),s,{done:Object.assign(DEF().done,s.done||{})})}catch(e){}
if(S.day!==todayKey){S.today=0;S.day=todayKey}
S.user=SV.user; /* the Google account signed in on the server, or null */
const save=()=>{try{localStorage.setItem('lugbara-v3',JSON.stringify(S))}catch(e){}};
const toast=m=>{const t=$('#toast');t.textContent=m;t.classList.add('on');clearTimeout(t._h);t._h=setTimeout(()=>t.classList.remove('on'),2600)};
const isDone=id=>S.done[id.split(':')[0]].includes(id);
const enrolled=cid=>SV.access.levels.includes(cid); /* unlocked on the server after a confirmed payment */
const progress=cid=>{const L=lessons(cid);return{n:L.length,dn:L.filter(l=>isDone(l.id)).length}};
const curId=cid=>(lessons(cid).find(l=>!isDone(l.id))||{}).id;
const canPlay=l=>enrolled(l.cid)||isFree(l);
const certFor=cid=>S.certs.find(c=>c.cid===cid);
const ico=(n,s)=>`<svg style="width:${s||18}px;height:${s||18}px"><use href="#${n}"/></svg>`;

/* ---------- rendering ---------- */
function renderTop(){
  $('#pStreak').textContent=S.streak;$('#pXp').textContent=S.xp;$('#pWords').textContent=wordsLearned();
  const a=$('#acct');if(S.user){if(S.user.picture){a.innerHTML=`<img src="${esc(S.user.picture)}" alt="" referrerpolicy="no-referrer" style="width:100%;height:100%;border-radius:50%;object-fit:cover;display:block">`}else a.textContent=S.user.name.trim().charAt(0).toUpperCase()||'?';a.className='acct av';a.setAttribute('aria-label','My account')}else{a.textContent='Sign in';a.className='acct';a.removeAttribute('aria-label')}
}
const hill=c=>`<svg viewBox="0 0 150 128" preserveAspectRatio="xMaxYMax meet" aria-hidden="true"><circle cx="110" cy="40" r="18" fill="rgba(255,255,255,.35)"/><path d="M0 128 L70 50 Q85 36 100 52 L150 110 V128z" fill="rgba(0,0,0,.16)"/><path d="M20 128 q40-40 80-30 t50-10 V128z" fill="rgba(0,0,0,.22)"/></svg>`;
const FREE=5;
const freeIdx=l=>l.cid==='easy'?lessons('easy').findIndex(x=>x.ui===l.ui&&x.li===l.li):-1;
const isFree=l=>{const i=freeIdx(l);return i>-1&&i<FREE};
const freeDone=()=>lessons('easy').slice(0,FREE).filter(l=>isDone(l.id)).length;
const wordsLearned=()=>new Set(LV.flatMap(cid=>lessons(cid).filter(l=>l.k&&isDone(l.id)).flatMap(l=>wordsFor(l.k).map(w=>w.id)))).size;
/* a one-line hook for each free lesson, shown on the trail and at the start of the lesson */
const HOOK={'easy:0-0':'Four lines you will hear before breakfast in Arua. Start here.',
'easy:0-1':'Three small words that open doors: thank you, please and sleep well.',
'easy:0-2':'Put it all together and greet a neighbour from sunrise to bedtime.',
'easy:1-0':'Boda fares, phone numbers, market prices. Count from zero to five.',
'easy:1-1':'Finish counting to ten and you can check your change at the market.'};
const DIALOG={'easy:0-0':[['Ngoni?','How are you?'],['Ma muke','I am fine']]};
function cardBtn(c){
  if(c.soon)return `<button class="btn ghost" data-open="${c.id}">${S.waitlist?'On the waitlist':'View course'}</button>`;
  const dn=progress(c.id).dn;
  if(enrolled(c.id)||c.id==='easy')return `<button class="btn" data-go-learn="${c.id}">${dn?'Continue':'Start'}</button>`;
  return `<button class="btn" data-enrol="${c.id}">Unlock</button>`;
}
function priceTxt(c){return c.price?`<span class="price">${ugx(c.price)}</span>`:'<span class="price">Free</span>'}
function priceFoot(id){const c=C[id];
  if(c.soon)return '<span class="price">Opens soon</span>';
  if(enrolled(id))return '<span class="price">Unlocked</span>';
  if(id==='easy')return '<span class="price">Start here</span>';
  return `<span class="price" style="color:var(--mut)">${ico('i-lock')} Locked</span>`}
function renderCatalog(){
  $('#ccards').innerHTML=LV.map(id=>{const c=C[id],p=progress(id),n=lessons(id).length,showP=(enrolled(id)||id==='easy')&&!c.soon&&p.dn;return `<article class="cc" style="--c:${c.c}"><div class="hd">${hill()}<span class="lv">${c.lvl}</span><h3>${esc(c.t)}</h3></div><div class="bd"><p style="margin:0">${esc(c.sub)}</p><div class="meta"><span>${c.units.length} units</span><span>${n} lessons</span><span>${c.hours}</span><span>Certificate</span></div><ul>${c.learn.slice(0,3).map(x=>`<li>${esc(x)}</li>`).join('')}</ul>${showP?`<div class="prog"><i style="width:${p.dn/p.n*100}%"></i></div><span class="note" style="margin:0">${p.dn} of ${p.n} lessons done</span>`:''}<div class="ft">${priceFoot(id)}<span style="display:flex;gap:8px;flex-wrap:wrap"><button class="btn ghost" data-open="${id}">Details</button>${cardBtn(c)}</span></div></div></article>`}).join('');
  $('#certSample').innerHTML=certHTML({name:S.user?S.user.name:'Achaa Grace',cid:'easy',id:'LL-2026-SAMPL',date:Date.now()},true);
}
function renderCourse(cid){
  const c=C[cid],L=lessons(cid),p=progress(cid),en=enrolled(cid);
  const buy=c.soon?`<div class="price">Opens soon</div><p class="note">Join the waitlist and we will email you when the first unit is ready.</p><button class="btn wide" data-wait style="margin-top:12px">${S.waitlist?'You are on the waitlist':'Join the waitlist'}</button>`
   :en?`<div class="price">Unlocked</div><div class="prog" style="margin:10px 0 6px;--c:${c.c}"><i style="width:${p.dn/p.n*100}%"></i></div><p class="note">${p.dn} of ${p.n} lessons done</p><button class="btn wide" data-go-learn="${cid}" style="margin-top:12px">${p.dn?'Continue learning':'Start course'}</button>`
   :cid==='easy'?`<div class="price">${p.dn?'Keep climbing':'Start today'}</div><p class="note">Begin with greetings and numbers, then climb through family, the market, colours and days to your certificate.</p><button class="btn wide" data-go-learn="easy" style="margin-top:12px">${p.dn?'Continue learning':'Start learning'}</button>`
   :`<div class="price">${ico('i-lock')} Locked</div><p class="note">Unlock all ${L.length} lessons, the final test and the certificate.</p><button class="btn wide" data-enrol="${cid}" style="margin-top:14px">Unlock course</button>`;
  $('#v-course').innerHTML=`<div class="chero band" style="--c:${c.c}"><div class="in"><div><a class="back" href="#courses">&larr; All courses</a><div style="margin-top:14px"><span class="badge" style="--c:rgba(0,0,0,.22)">${c.lvl}</span></div><h1>${esc(c.t)}</h1><p>${esc(c.sub)}</p><div class="meta"><span>${c.units.length} units</span><span>${L.length} lessons</span><span>${c.hours}</span><span>Certificate of completion</span><span>Games included</span></div></div><div class="buy">${buy}<ul><li>${ico('i-check')}Short lessons with word puzzles and games</li><li>${ico('i-check')}Test out of units you already know</li><li>${ico('i-check')}Final test and verifiable certificate</li></ul></div></div></div>
  <div class="band"><div class="in twocol"><div><h2 style="font-size:30px;margin-bottom:12px">Curriculum</h2>${c.units.map((u,ui)=>`<details class="unitd" ${ui===0?'open':''}><summary><span>Unit ${ui+1}: ${esc(u.t)}</span><span class="note" style="margin:0">${u.L.length} lessons</span></summary><ol>${u.L.map((l,li)=>{const id=cid+':'+ui+'-'+li,free=!en&&isFree({cid,ui,li});return `<li><span>${esc(l[0])}</span>${isDone(id)?`<span class="tag ok">${ico('i-check',12)}Done</span>`:free?'':!en?`<span class="tag lk">${ico('i-lock',12)}${c.soon?'Soon':'Locked'}</span>`:''}</li>`}).join('')}</ol></details>`).join('')}</div><div><h2 style="font-size:30px;margin-bottom:12px">What you will learn</h2><ul class="learnlist">${c.learn.map(x=>`<li>${ico('i-check')}<span>${esc(x)}</span></li>`).join('')}</ul><h3 style="font-size:22px;margin:22px 0 10px">Your certificate</h3>${certHTML({name:S.user?S.user.name:'Your name',cid,id:'LL-2026-SAMPL',date:Date.now()},true)}</div></div></div>`;
}
function stopHTML(l,num,cur,c){
  const dn=isDone(l.id),play=canPlay(l)&&!c.soon,isCur=l.id===cur&&play;
  const st=dn?'done':isCur?'cur':play?'later':'lock';
  const ws=l.k?wordsFor(l.k):[],free=isFree(l)&&!enrolled('easy');
  const pin=st==='done'?ico('i-check',24):st==='lock'?ico('i-lock',20):num;
  const tag={done:`<span class="tag ok">${ico('i-check',12)}Done</span>`,cur:'<span class="tag next">Up next</span>',later:'',lock:`<span class="tag lk">${ico('i-lock',12)}${c.soon?'Opens soon':'Locked'}</span>`}[st];
  const meta=`<span class="meta2">Lesson ${num}${ws.length?` · ${ws.length} words`:''} · +10 XP${dn?' · tap to practise again':''}</span>`;
  const hook=isCur&&HOOK[l.id]?`<p class="hook">${esc(HOOK[l.id])}</p>`:'';
  const peek=ws.length&&(dn||isCur)?`<span class="peek">${ws.slice(0,5).map(w=>`<span>${esc(show(w.l))}</span>`).join('')}</span>`:'';
  return `<li class="stop ${st}"><span class="pin">${pin}</span><button class="card" data-lesson="${l.id}" aria-label="${esc(l.t)}${st==='lock'?' (locked)':st==='done'?' (done)':''}"><span class="t"><h3>${esc(l.t)}</h3>${tag}</span>${meta}${hook}${peek}${isCur?'<span class="btn go">Start lesson</span>':''}</button></li>`;
}
function paywallStop(){
  const left=lessons('easy').length-FREE;
  return `<li class="stop pay"><span class="pin">${ico('i-lock',22)}</span><div class="paycard"><span class="tag free" style="justify-self:start">The next hill</span><h3>${left} more Starter lessons ahead</h3><p class="note" style="margin:0">Family, the market, colours and days, then the final test and your certificate.</p><div><button class="btn" data-enrol="easy">Keep climbing</button></div></div></li>`;
}
function renderLearn(){
  const cid=S.active,c=C[cid],cur=curId(cid),en=enrolled(cid),p=progress(cid),L=lessons(cid);
  $('#cswitch').innerHTML=LV.map(id=>{const k=C[id],pp=progress(id),lk=!enrolled(id)&&id!=='easy';
    const sub=k.soon?`${ico('i-lock')}Opens soon`:enrolled(id)?`${pp.dn} of ${pp.n} lessons done`:id==='easy'?`${pp.dn} of ${pp.n} lessons done`:`${ico('i-lock')}Locked`;
    return `<button class="cs ${id===cid?'on':''} ${lk?'locked':''}" style="--c:${k.c}" data-course="${id}"><i></i><b>${esc(k.t)}</b><small>${sub}</small></button>`}).join('');
  $('#gateBox').innerHTML=c.soon?`<div class="gate" style="--c:${c.c}"><div><b>${ico('i-lock')} Fluent Lugbara is not open yet.</b><div class="note" style="margin:0">Units are being written and recorded by native speakers.</div></div><button class="btn" data-wait>${S.waitlist?'On the waitlist':'Join the waitlist'}</button></div>`
   :!en&&cid!=='easy'?`<div class="gate" style="--c:${c.c}"><div><b>${ico('i-lock')} ${esc(c.t)} is locked.</b><div class="note" style="margin:0">Have a look around. Unlock it to take all ${p.n} lessons, the final test and the certificate.</div></div><button class="btn" data-enrol="${cid}">Unlock course</button></div>`:'';
  let html='',num=0;
  c.units.forEach((u,ui)=>{
    const UL=L.filter(l=>l.ui===ui),dn=UL.filter(l=>isDone(l.id)).length,playable=!c.soon&&UL.every(canPlay);
    const hc=dn===UL.length?'var(--ok)':(c.soon||(!playable&&!UL.some(canPlay)))?'var(--lock)':c.c;
    html+=`<div class="uhead"><svg class="hillico" viewBox="0 0 56 40" aria-hidden="true"><circle cx="43" cy="10" r="7" fill="#ffb400"/><path d="M0 40 L21 12 Q28 4 35 13 L56 40z" fill="${hc}"/></svg><div><h2>Unit ${ui+1} · ${esc(u.t)}</h2><p>${esc(u.d)}</p></div><div class="uc"><span>${dn} of ${UL.length} done</span>${playable&&dn<UL.length?`<button class="testout" data-skip="${ui}">Know this already? Test out</button>`:''}</div></div><ol class="route">`;
    UL.forEach(l=>{num++;if(cid==='easy'&&!en&&freeIdx(l)===FREE)html+=paywallStop();html+=stopHTML(l,num,cur,c)});
    html+='</ol>';
  });
  if(!c.soon){const cert=certFor(cid),ready=p.dn===p.n&&en,st=cert?'done':ready?'cur':'lock';
    html+=`<div class="uhead"><svg class="hillico" viewBox="0 0 56 40" aria-hidden="true"><path d="M0 40 L24 8 Q28 3 32 8 L56 40z" fill="${cert?'var(--ok)':ready?'#ffb400':'var(--lock)'}"/><path d="M28 6V0l7 2.5-7 2.5" fill="#d2471f"/></svg><div><h2>The summit</h2><p>Final test and certificate</p></div></div><ol class="route"><li class="stop ${st}"><span class="pin">${ico(cert?'i-star':'i-cup',24)}</span><button class="card" data-final="${cid}"><span class="t"><h3>${cert?'Your certificate':'Final test'}</h3>${cert?'<span class="tag ok">Earned</span>':ready?'<span class="tag next">Ready</span>':`<span class="tag lk">${ico('i-lock',12)}Locked</span>`}</span><span class="meta2">${cert?'View it, copy the ID or share it on WhatsApp.':`Finish every lesson, then pass with 80% to earn your ${esc(c.t)} certificate.${en?'':' Unlock the course to take it.'}`}</span></button></li></ol>`}
  $('#path').innerHTML=html;
  const g=Math.min(S.today/30,1);$('#ringArc').setAttribute('stroke-dasharray',(g*163.4).toFixed(1)+' 999');$('#goalTxt').textContent=S.today+' / 30 XP today';
  const w=V[(d.getDate()*7+d.getMonth())%V.length];$('#wodL').textContent=show(w.l);$('#wodE').textContent=w.e+(w.n?'. '+w.n:'');
  $('#guestBox').innerHTML=S.user?`<h3>Hi ${esc(S.user.name.split(' ')[0])}</h3><p class="note" style="margin:0">Signed in as ${esc(S.user.email)}.</p><a class="link" href="#me">My courses and certificates</a>`:`<h3>Sign in to start</h3><p class="note" style="margin:0">Lessons open once you sign in with Google. It takes a few seconds and keeps your progress safe.</p><button class="btn wide" data-auth style="margin-top:12px">Sign in with Google</button>`;
}
let cat='All';
const cats=['All',...new Set(V.map(w=>w.cat))];
function renderWords(){
  $('#chips').innerHTML=cats.map(c=>`<button class="chip ${c===cat?'on':''}" data-c="${esc(c)}">${esc(c)}</button>`).join('');
  const q=norm($('#q').value);
  const list=V.filter(w=>(cat==='All'||w.cat===cat)&&(!q||norm(w.l).includes(q)||norm(w.e).includes(q)));
  $('#wlist').innerHTML=list.length?list.map(w=>`<tr><td class="lg">${esc(w.l.replace(/\//g,' / '))}</td><td>${esc(w.e)}</td><td class="nt">${esc(w.n||w.cat)}</td><td class="nt">${w.lvl}</td></tr>`).join(''):`<tr><td colspan="4" class="empty">No words match “${esc($('#q').value)}”. Try English, or leave out the apostrophe.</td></tr>`;
  $('#practiseSet').disabled=list.length<4;$('#practiseSet')._list=list;
}
function renderGames(){
  $('#memBest').innerHTML=S.memBest?`${ico('i-star')} Best: ${S.memBest} moves`:'Not played yet';
  $('#rushBest').innerHTML=S.rushBest?`${ico('i-star')} Best: ${S.rushBest} words`:'Not played yet';
}
function renderMe(){
  if(!S.user){$('#meIn').innerHTML=`<div class="vh"><h1>Your account</h1><p>Sign in with your Google account to save progress, enrol in courses and keep your certificates.</p></div><button class="btn" data-auth style="margin-top:18px">Sign in with Google</button>`;return}
  $('#meIn').innerHTML=`<div class="vh" style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:end"><div><h1>${esc(S.user.name)}</h1><p>${esc(S.user.email)} · ${S.xp} XP · ${S.streak} day streak</p></div><button class="btn ghost" data-signout>Sign out</button></div>
  <div class="me"><div class="box"><h3>My courses</h3>${LV.map(id=>{const c=C[id],p=progress(id),en=enrolled(id);return `<div class="mc" style="--c:${c.c}"><span class="dot"></span><b>${esc(c.t)} <span class="note">${c.lvl}</span></b>${c.soon?`<span class="note" style="margin:0">${S.waitlist?'Waitlist':'Opens soon'}</span>`:en||id==='easy'?`<button class="link" data-go-learn="${id}">${p.dn?'Continue':'Start'}</button>`:`<button class="link" data-enrol="${id}">Unlock</button>`}<span></span>${(en||id==='easy')&&!c.soon?`<div class="prog"><i style="width:${p.dn/p.n*100}%"></i></div><span class="note" style="margin:0">${p.dn}/${p.n}</span>`:''}</div>`}).join('')}</div>
  <div class="box"><h3>Certificates</h3>${S.certs.length?S.certs.map(c=>`<div class="rc"><span><b>${esc(C[c.cid].t)}</b><br><span class="note">${esc(c.id)} · ${fmtDate(c.date)}</span></span><button class="link" data-cert="${esc(c.id)}">View</button></div>`).join(''):`<p class="note">Finish a course and pass its final test at 80% to earn your first certificate.</p>`}
  <h3 style="margin-top:18px">Verify a certificate</h3><form class="vform" id="fVerify"><input id="vid" placeholder="LL-2026-XXXXX" aria-label="Certificate ID"><button class="btn ghost">Check</button></form><div id="vres" class="note"></div></div>
  ${SV.payments.length||SV.access.pass_until?`<div class="box"><h3>Payments</h3>${SV.access.pass_until?`<p class="note" style="margin:0 0 8px">All-access pass active until <b>${fmtDate(new Date(SV.access.pass_until).getTime())}</b></p>`:''}${SV.payments.length?SV.payments.map(r=>`<div class="rc"><span><b>${esc(r.item)}</b><br><span class="note">Mobile money · ${esc(r.phone)} · ${fmtDate(r.date)} · Ref ${esc(r.ref)}</span></span><b>${ugx(r.amount)}</b></div>`).join(''):''}</div>`:''}
  <div class="box"><h3>This device</h3><div class="meapp"${appUI()?'':' hidden'}><p class="note">Install Lugbara Learn on this phone or computer so it opens like an app.</p><button class="btn ghost" data-install style="margin:8px 0 6px"><svg width="20" height="20"><use href="#i-get"/></svg>Install the app</button></div><p class="note">For now your progress is saved in this browser only.</p><button class="link" data-reset>Reset my progress on this device</button></div></div>`;
}
function route(){
  const h=(location.hash||'#courses').slice(1);
  let v=['courses','learn','games','words','translate','me'].includes(h)?h:h.startsWith('course-')&&C[h.slice(7)]?'course':'courses';
  if(v==='course')renderCourse(h.slice(7));
  document.querySelectorAll('.view').forEach(e=>e.classList.toggle('on',e.id==='v-'+v));
  document.querySelectorAll('.tabs a').forEach(a=>a.classList.toggle('on',a.dataset.v===v||(v==='course'&&a.dataset.v==='courses')));
  if(v==='me')renderMe();
  if(v==='translate')renderTr();
  window.scrollTo(0,0);
}
function renderAll(){$('#heroStart').textContent=S.user&&LV.some(id=>progress(id).dn)?'Continue learning':'Start learning';renderTop();renderCatalog();renderLearn();renderWords();renderGames();const h=location.hash.slice(1);if(h.startsWith('course-')&&C[h.slice(7)])renderCourse(h.slice(7));if(h==='me')renderMe()}

/* ---------- certificate ---------- */
function certHTML(c,sample){
  const co=C[c.cid];
  return `<div class="cert">${sample?'<div class="note" style="color:#7a5a2a;margin:0 0 6px">Sample</div>':''}<svg viewBox="0 0 64 64" aria-hidden="true"><circle cx="32" cy="32" r="30" fill="#ffb400"/><path d="M4 42c10-12 18-15 26-8 7-10 15-13 30 4v2a30 30 0 0 1-56 0z" fill="#d2471f"/></svg><div class="ct">Lugbara Learn · Certificate of completion</div><div class="note" style="color:#7a5a2a">This certifies that</div><div class="nm">${esc(c.name)}</div><div class="note" style="color:#7a5a2a">has completed the course and passed its final test</div><div class="cn">${esc(co.t)} · ${co.lvl} level</div><div class="row"><span>Date<b>${fmtDate(c.date)}</b></span><span>Certificate ID<b>${esc(c.id)}</b></span><span>Signed<b>Content lead</b></span></div></div>`;
}
function showCert(id){
  const c=S.certs.find(x=>x.id===id);if(!c)return;
  const text=`I earned my ${C[c.cid].t} certificate on Lugbara Learn. Certificate ID: ${c.id}`;
  openSheet(`<h2>Your certificate</h2><div style="margin:16px 0">${certHTML(c)}</div><div style="display:flex;gap:10px;flex-wrap:wrap"><button class="btn" data-copy="${esc(c.id)}">Copy certificate ID</button><a class="btn ghost" href="https://wa.me/?text=${encodeURIComponent(text)}" target="_blank" rel="noopener">Share on WhatsApp</a></div><p class="note">In the full product this downloads as a PDF with a QR code that opens the verify page.</p>`,true);
}
function issueCert(cid){
  const ch='ABCDEFGHJKLMNPQRSTUVWXYZ23456789';let id='LL-'+d.getFullYear()+'-';for(let i=0;i<5;i++)id+=ch[Math.floor(Math.random()*ch.length)];
  S.certs.push({id,cid,name:S.user.name,date:Date.now()});S.xp+=20;S.today+=20;save();renderAll();showCert(id);
}

/* ---------- sheets: auth and checkout ---------- */
const sheet=$('#sheet'),shb=$('#shb');let co=null;
function openSheet(html,wide){sheet.classList.remove('busy');shb.innerHTML=html;$('#sbox').classList.toggle('widebox',!!wide);sheet.classList.add('on');const f=shb.querySelector('input:not([type=radio]),.btn');f&&f.focus()}
function closeSheet(){if(sheet.classList.contains('busy'))return;sheet.classList.remove('on');clearTimeout(pollT)}
/* Sign in with Google, shared with Eltech Academy. "intent" is what to do once signed in
   (the page reloads after sign-in, so it is kept in sessionStorage): enrol:<course>, cert:<course> or wait. */
let gReady=false,authArgs=[];
/* What the visitor was about to do, as words and (for lessons) the lesson itself. */
function intentInfo(i){
  const [what,...rest]=(i||'').split(':'),arg=rest.join(':');
  const lessonCard=id=>{const cid=id.split(':')[0],L=lessons(cid),l=L.find(x=>x.id===id);if(!l)return null;
    return{l,html:`<div class="nextup"><span class="n">${L.indexOf(l)+1}</span><div><b>${esc(l.t)}</b><span>Lesson ${L.indexOf(l)+1} · ${esc(C[cid].units[l.ui].t)}</span></div></div>`}};
  if(what==='start'&&C[arg]){const id=curId(arg)||lessons(arg)[0].id,c=lessonCard(id);return{title:'Sign in to start learning',next:'Your lesson opens',card:c&&c.html,wait:c?`Then we open <b>${esc(c.l.t)}</b>.`:''}}
  if(what==='lesson'){const c=lessonCard(arg);return{title:'Sign in to start this lesson',next:'Your lesson opens',card:c&&c.html,wait:c?`Then we open <b>${esc(c.l.t)}</b>.`:''}}
  if(what==='place')return{title:'Sign in to find your level',next:'The 2-minute test starts',wait:'Then your placement test starts.'};
  if(what==='skip')return{title:'Sign in to test out',next:'The quick check starts',wait:'Then we open the test-out check.'};
  if(what==='game')return{title:'Sign in to play',next:'The game starts',wait:'Then your game starts.'};
  if(what==='practice'||what==='trp')return{title:'Sign in to practise',next:'Practice starts',wait:'Then your practice set starts.'};
  if(what==='enrol')return{title:'Sign in to continue',next:'Unlock the course',wait:'Then we continue to the course.'};
  return{title:'Sign in to Lugbara Learn',next:'',wait:''};
}
/* Sign in with Google, shared with Eltech Academy. The page reloads after sign-in, so the
   intent (what to do next) is kept in sessionStorage and run by runIntent(). */
function auth(intent,why){
  authArgs=[intent,why];
  try{intent?sessionStorage.setItem('ll-after',intent):sessionStorage.removeItem('ll-after')}catch(e){}
  const I=intentInfo(intent);
  openSheet(`${I.next?`<ol class="asteps" aria-label="Steps"><li class="on"><i>1</i>Sign in</li><li><i>2</i>${esc(I.next)}</li></ol>`:''}<h2>${esc(I.title)}</h2><p class="note">${esc(why||'Your lessons, XP and certificates are saved to your Google account, on any phone or computer.')}</p>${I.card||''}<div class="gwrap" id="gbtn"></div><p id="gstatus" class="note" role="status" aria-live="polite" style="text-align:center"></p><p class="note">The same sign-in as Eltech Academy. We only use your name, email and photo, and your name goes on your certificates.</p>`);
  const box=$('#gbtn');
  if(!SV.clientId){box.innerHTML='<p class="err">Google sign-in is not set up yet.</p>';return}
  const render=()=>{
    if(!window.google||!google.accounts||!google.accounts.id)return false;
    if(!gReady){google.accounts.id.initialize({client_id:SV.clientId,callback:onGoogle});gReady=true}
    google.accounts.id.renderButton(box,{type:'standard',size:'large',theme:'filled_blue',text:'continue_with',shape:'pill',logo_alignment:'left',width:280});
    return true;
  };
  if(!render()){box.innerHTML='<p class="note">Loading Google sign-in…</p>';let n=0;const t=setInterval(()=>{if(render()||++n>40){clearInterval(t);if(n>40)box.innerHTML='<p class="err">Google sign-in did not load. Check your connection and try again.</p>'}},250)}
}
/* Google has answered: lock the screen until the page reloads signed in. */
async function onGoogle(r){
  const I=intentInfo(authArgs[0]);
  openSheet(`<div class="busybox" aria-live="polite"><div class="spin2" aria-hidden="true"></div><h2 style="margin:0">Signing you in…</h2><p class="note">${I.wait||'One moment.'} Please keep this page open.</p></div>`);
  sheet.classList.add('busy');
  const fail=msg=>{sheet.classList.remove('busy');auth(...authArgs);const st=$('#gstatus');if(st){st.className='err';st.textContent=msg}};
  const f=new FormData();f.append('credential',r.credential);
  try{const res=await (await post('../academy/api/auth.php',f)).json();
    if(res.ok)return location.reload();
    fail(res.message||'Sign-in failed. Please try again.')}
  catch(e){fail('Sign-in failed. Check your connection and try again.')}
}
function runIntent(){
  let i=null;try{i=sessionStorage.getItem('ll-after');sessionStorage.removeItem('ll-after')}catch(e){}
  if(!i||!S.user)return;
  const [what,...rest]=i.split(':'),arg=rest.join(':'),cid=rest[0];
  toast('Signed in as '+S.user.name.split(' ')[0]);
  if(what==='start'&&C[cid])startCourse(cid);
  else if(what==='lesson')tryLesson(arg);
  else if(what==='place')placement();
  else if(what==='skip'&&C[cid]){S.active=cid;save();location.hash='#learn';testOutIntro(cid,+rest[1])}
  else if(what==='game'){location.hash='#games';arg==='rush'?rush():memory()}
  else if(what==='trp'){location.hash='#translate';renderTr();$('#trPractise').click()}
  else if(what==='practice'){location.hash='#words';cat=arg||'All';renderWords();$('#practiseSet').click()}
  else if(what==='enrol'&&C[cid])checkout(cid);
  else if(what==='cert'&&C[cid]&&!certFor(cid))issueCert(cid);
  else if(what==='wait'){S.waitlist=true;save();renderAll();toast('You are on the Fluent Lugbara waitlist')}
}
/* Lessons, tests and games need a signed-in account. Returns true when signed in;
   otherwise opens sign-in, and the action runs by itself after signing in. */
function signedIn(intent){if(S.user)return true;auth(intent);return false}
function tryLesson(id){
  const cid=id.split(':')[0],l=lessons(cid).find(x=>x.id===id);if(!l)return;
  if(C[cid].soon)return toast('This course is not open yet');
  if(!canPlay(l))return checkout(cid,cid==='easy'?`Unlock the rest of Lugbara Starter to keep climbing.`:'');
  if(!isDone(l.id)&&l.id!==curId(cid))return toast('Finish the lesson before this one first, or test out of the unit');
  if(!signedIn('lesson:'+id))return;
  if(location.hash!=='#learn'){S.active=cid;save();location.hash='#learn'}
  startLesson(l.id);
}
/* "Start learning", "Start" and "Continue": open the trail and go straight into the next lesson. */
function startCourse(cid){
  if(!signedIn('start:'+cid))return;
  goLearn(cid);
  const id=curId(cid),l=id&&lessons(cid).find(x=>x.id===id);
  if(l&&canPlay(l)&&!C[cid].soon)startLesson(id);
}
const WA='https://wa.me/256705636699?text=';
const PROD=cid=>'lugbara-'+cid;
function payPrice(){return co.plan==='pass'?PASS:C[co.cid].price}
function payItem(){return co.plan==='pass'?'All-access pass (1 year)':C[co.cid].t}
function checkout(cid,lead){
  if(!S.user)return auth('enrol:'+cid,lead?lead+' Sign in first, it takes a few seconds.':'Sign in to unlock. It takes a few seconds.');
  const c=C[cid],passOn=!!SV.access.pass_until,oneOk=!c.soon&&!enrolled(cid);
  if(passOn||(!oneOk&&enrolled(cid)&&c.soon))return openSheet(`<h2>You already have access</h2><p>${passOn?`Your all-access pass is active until <b>${fmtDate(new Date(SV.access.pass_until).getTime())}</b>.`:`${esc(c.t)} is already unlocked on your account.`}</p><button class="btn wide" data-act="close">Keep learning</button>`);
  co={cid,plan:oneOk?'one':'pass'};
  if(!SV.payReady)return openSheet(`<h2>Unlock ${esc(c.t)}</h2><p>Mobile money checkout is paused for a moment. Message us on WhatsApp and we will unlock your course by hand.</p><a class="btn wide" href="${WA+encodeURIComponent(`Hello, I would like to unlock ${payItem()} on Lugbara Learn (${ugx(payPrice())}). My account: ${S.user.email}`)}" target="_blank" rel="noopener">Pay via WhatsApp</a>`);
  openSheet(`<h2>Unlock ${esc(c.t)}</h2>${lead?`<p class="note">${esc(lead)}</p>`:''}<form id="fPay" novalidate>
  <div class="rad" role="radiogroup" aria-label="Plan">${oneOk?`<label><input type="radio" name="plan" value="one" checked><span><b>${esc(c.t)}</b><br><span class="note" style="margin:0">One course, lifetime access</span></span><b>${ugx(c.price)}</b></label>`:''}<label><input type="radio" name="plan" value="pass"${oneOk?'':' checked'}><span><b>All-access pass</b><br><span class="note" style="margin:0">Every course for a year, Hard included when it opens</span></span><b>${ugx(PASS)}</b></label></div>
  <label class="field">Your MTN or Airtel number<div class="ph"><span>+256</span><input id="phone" inputmode="tel" autocomplete="tel-national" placeholder="772 123 456"></div><small id="phint">We send a payment prompt to this phone.</small></label>
  <div class="err" id="err" role="status"></div><button class="btn wide" id="payBtn">Pay ${ugx(payPrice())}</button></form>
  <ol class="howpay"><li><b>Enter your number</b><span>MTN MoMo or Airtel Money</span></li><li><b>Approve on your phone</b><span>Type your PIN in the prompt</span></li><li><b>Unlocked straight away</b><span>Receipt sent to your email</span></li></ol>
  <p class="note" style="text-align:center">${ico('i-lock')} Secure payment by Marz Pay, the same as Eltech Academy. We never see your PIN.</p>`);
}
let pollT=0;
function payWait(msg,id){
  openSheet(`<div class="wait"><svg class="phone" viewBox="0 0 120 200" aria-hidden="true"><rect x="10" y="4" width="100" height="192" rx="18" fill="var(--ink)"/><rect x="18" y="20" width="84" height="150" rx="6" fill="var(--bg)"/><rect x="26" y="60" width="68" height="62" rx="8" fill="#ffb400" class="spin"/><text x="60" y="88" text-anchor="middle" font-size="11" font-weight="800" fill="#2a1c00">Enter PIN</text><text x="60" y="106" text-anchor="middle" font-size="13" font-weight="800" fill="#2a1c00">* * * *</text></svg><h2 style="margin:0">Check your phone</h2><p>${esc(msg)}</p><p class="note" id="payHint">Waiting for confirmation… This usually takes under a minute.</p></div>`);
  const started=Date.now();
  const poll=()=>fetch('../academy/api/pay-status.php?id='+encodeURIComponent(id),{credentials:'same-origin'}).then(r=>r.json()).then(d=>{
    if(d.status==='completed')return paid();
    if(d.status==='failed')return openSheet(`<h2>Payment not completed</h2><p>The payment was declined or the prompt expired. Nothing was charged.</p><button class="btn wide" data-act="retry-pay">Try again</button><p class="note">Problems paying? <a href="${WA+encodeURIComponent('Hello, I need help paying for Lugbara Learn. My account: '+S.user.email)}" target="_blank" rel="noopener">Message us on WhatsApp</a>.</p>`);
    next()}).catch(next);
  const next=()=>{const w=Date.now()-started,h=$('#payHint');
    if(w>90000&&h)h.textContent='Taking longer than usual. If you approved the payment, your course unlocks by itself. You can close this window.';
    if(w<5*60000&&sheet.classList.contains('on'))pollT=setTimeout(poll,4000)};
  pollT=setTimeout(poll,6000);
}
function paid(){
  const pass=co.plan==='pass',c=C[co.cid];
  SV.access.levels=[...new Set([...SV.access.levels,...(pass?['easy','medium','hard']:[co.cid])])];
  if(pass){const u=new Date();u.setFullYear(u.getFullYear()+1);SV.access.pass_until=u.toISOString().slice(0,10)}
  SV.payments.unshift({item:payItem(),amount:payPrice(),phone:'',ref:'',date:Date.now()});
  renderAll();
  openSheet(`<div class="done" style="padding:0"><svg viewBox="0 0 120 90" style="width:120px" aria-hidden="true"><circle cx="60" cy="45" r="40" fill="var(--ok)"/><path d="m40 46 13 13 27-28" stroke="#fff" stroke-width="9" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg><h2 style="margin:8px 0 0">Unlocked!</h2></div><div class="rcpt"><div><span>Item</span><b>${esc(payItem())}</b></div><div><span>Amount</span><b>${ugx(payPrice())}</b></div><div><span>Paid with</span><b>Mobile money</b></div><div><span>Date</span><b>${fmtDate(Date.now())}</b></div></div><p class="note">A receipt was sent to ${esc(S.user.email)}.</p><button class="btn wide" data-act="start-course">Start ${esc(c.soon?C.medium.t:c.t)}</button>`);
}
shb.addEventListener('input',e=>{
  if(e.target.id==='phone'){const v=e.target.value.replace(/\D/g,'').replace(/^0/,'').slice(0,9);e.target.value=v.replace(/(\d{3})(?=\d)/g,'$1 ');const p=v.slice(0,2),h=$('#phint');
    const net=['76','77','78','39'].includes(p)?'MTN MoMo':['70','74','75'].includes(p)?'Airtel Money':'';
    h.textContent=net?'Looks like an '+(net==='MTN MoMo'?'MTN Mobile Money':'Airtel Money')+' number.':'We send a payment prompt to this phone.'}
  if(e.target.name==='plan'){co.plan=e.target.value;$('#payBtn').textContent='Pay '+ugx(payPrice())}
});
shb.addEventListener('submit',e=>{
  e.preventDefault();const f=e.target,err=$('#err');
  if(f.id==='fPay'){const phone=$('#phone').value.replace(/\D/g,''),btn=$('#payBtn');
    if(!/^7\d{8}$/.test(phone)){err.textContent='Enter a 9-digit Ugandan mobile number, e.g. 772 123 456.';return}
    const fd=new FormData();fd.append('course',co.plan==='pass'?'lugbara-pass':PROD(co.cid));fd.append('phone','0'+phone);
    btn.disabled=true;err.textContent='Sending the payment request…';
    post('../academy/api/pay-start.php',fd).then(r=>r.json()).then(d=>{
      if(d.ok)return payWait(d.message,d.payment);
      err.textContent=d.message||'We could not start the payment. Please try again.';btn.disabled=false;
      if(/already have/i.test(d.message||''))setTimeout(()=>location.reload(),1200);
    }).catch(()=>{err.textContent='No connection. Check your internet and try again.';btn.disabled=false})}
  else if(f.id==='fVerify'){}
});
sheet.addEventListener('click',e=>{
  if(e.target===sheet)return closeSheet();
  const a=e.target.closest('[data-act]');const cp=e.target.closest('[data-copy]');
  if(cp){navigator.clipboard?.writeText(cp.dataset.copy).then(()=>toast('Certificate ID copied'),()=>toast('Copy blocked here: '+cp.dataset.copy));return}
  if(!a)return;const act=a.dataset.act;
  if(act==='close')closeSheet();
  if(act==='retry-pay'){clearTimeout(pollT);checkout(co.cid)}
  if(act==='signout'){sheet.classList.remove('busy');signOut()}
  if(act==='reload')location.reload();
  if(act==='testout'){closeSheet();skipUnit(a.dataset.cid,+a.dataset.ui)}
  if(act==='unlock-easy')checkout('easy');
  if(act==='start-course'){closeSheet();goLearn(C[co.cid].soon?'medium':co.cid)}
});
document.addEventListener('keydown',e=>{if(e.key==='Escape'&&sheet.classList.contains('on'))closeSheet()});

/* ---------- lesson player ---------- */
let P=null;
const ov=$('#ov'),ob=$('#ob'),of=$('#of'),obtn=$('#obtn'),omsg=$('#omsg');
const guy=`<svg class="who" viewBox="0 0 76 84" aria-hidden="true"><ellipse cx="38" cy="80" rx="26" ry="4" fill="var(--line)"/><path d="M14 80q0-30 24-30t24 30z" fill="#0b6b62"/><circle cx="38" cy="30" r="18" fill="#7a4a24"/><path d="M20 26q2-16 18-16t18 16q-8-6-18-6t-18 6z" fill="#201a10"/><circle cx="32" cy="31" r="2.4" fill="#201a10"/><circle cx="44" cy="31" r="2.4" fill="#201a10"/><path d="M32 39q6 5 12 0" stroke="#201a10" stroke-width="2.4" fill="none" stroke-linecap="round"/><path d="M26 60l12 8 12-8" stroke="#ffb400" stroke-width="4" fill="none"/></svg>`;
function opts(w,n){const same=shuf(V.filter(x=>x.cat===w.cat&&x.id!==w.id&&x.e!==w.e));const rest=shuf(V.filter(x=>x.cat!==w.cat&&x.e!==w.e));return shuf([w,...same.concat(rest).slice(0,n-1)])}
/* A lesson climbs from easy to hard: recognise (pick the meaning), match pairs,
   true or false, pick the Lugbara word, put tiles in order, and only then type. */
function build(words,teach){
  const ws=shuf(words),at=i=>ws[i%ws.length],q=[];
  q.push({ty:'pick',w:at(0)},{ty:'pick',w:at(1)});
  if(words.length>=3)q.push({ty:'match',ws:shuf(words).slice(0,5)});
  q.push({ty:'tf',w:at(2)},{ty:'pickL',w:at(3)},{ty:'pick',w:at(4)},{ty:'pickL',w:at(5)});
  const multi=words.filter(w=>show(w.l).trim().includes(' '));
  if(multi.length)q.push({ty:'build',w:shuf(multi)[0]});
  shuf(words).slice(0,2).forEach(w=>q.push({ty:'type',w}));
  return teach?[{ty:'learn',ws:words.slice(0,8)},...q]:q;
}
function buildTest(words,n,ordered){const ws=(ordered?words:shuf(words)).slice(0,n),T=['pick','pick','pickL','pick','pickL','type'];return ws.map((w,i)=>({ty:T[Math.min(Math.floor(i*T.length/n),T.length-1)],w}))}
function openPlayer(o){
  P=Object.assign({i:0,ok:0,miss:0,total:0,start:Date.now()},o);
  ov.classList.add('on');document.body.style.overflow='hidden';step();
}
function startLesson(id){
  const l=lessons(id.split(':')[0]).find(x=>x.id===id);if(!l)return;
  openPlayer({mode:'lesson',title:l.t,id:l.id,q:build(wordsFor(l.k),l.k.length>1&&!l.k.includes('|'))});
}
function close(){ov.classList.remove('on');document.body.style.overflow='';clearInterval(G.tick);P=null;renderAll()}
function setFoot(state,html,label,dis){of.className='ovf'+(state?' '+state:'');omsg.innerHTML=html||'';obtn.textContent=label;obtn.disabled=!!dis}
function step(){
  const q=P.q[P.i];$('#prog').style.width=(P.i/P.q.length*100)+'%';P.sel=null;P.phase='ask';
  const pre=P.mode==='test'?esc(P.title)+': ':'';
  if(q.ty==='learn'){const dl=DIALOG[P.id];ob.innerHTML=`<h2 class="kick">New words in ${esc(P.title)}</h2>${HOOK[P.id]?`<p class="hookp">${esc(HOOK[P.id])}</p>`:''}${dl?`<div class="chat">${dl.map(([a,b])=>`<div><b>${esc(a)}</b><span>${esc(b)}</span></div>`).join('')}</div>`:''}<div class="lcards">${q.ws.map(w=>`<div class="lc"><b>${esc(w.l.replace(/\//g,' / '))}</b>${esc(w.e)}${w.n?`<small>${esc(w.n)}</small>`:''}</div>`).join('')}</div>`;setFoot('','<span class="note">Read them through, then test yourself.</span>','Start',false);P.phase='learn';return}
  if(q.ty==='pick'||q.ty==='pickL'){
    const L=q.ty==='pick';q.o=q.o||opts(q.w,4);
    ob.innerHTML=`<h2 class="kick">${pre}${L?'What does this mean?':'How do you say this in Lugbara?'}</h2><div class="say">${guy}<div class="sp" style="${L?'':'color:var(--ink)'}">${esc(L?show(q.w.l):q.w.e)}</div></div><div class="opts">${q.o.map((o,i)=>`<button class="opt" data-i="${i}"><kbd>${i+1}</kbd>${esc(L?o.e:show(o.l))}</button>`).join('')}</div>`;
    setFoot('','','Check',true);return}
  if(q.ty==='tf'){
    if(q.truth==null){q.truth=Math.random()<.5;const other=shuf(V.filter(x=>x.e!==q.w.e&&x.cat===q.w.cat))[0]||shuf(V.filter(x=>x.e!==q.w.e))[0];q.shown=q.truth?q.w.e:other.e}
    ob.innerHTML=`<h2 class="kick">True or false?</h2><div class="tfq"><b>${esc(show(q.w.l))}</b><span>means</span><b style="color:var(--ink)">${esc(q.shown)}</b></div><div class="opts"><button class="opt" data-i="0"><kbd>1</kbd>True</button><button class="opt" data-i="1"><kbd>2</kbd>False</button></div>`;
    setFoot('','','Check',true);return}
  if(q.ty==='build'){
    /* tiles are lower case without punctuation, so a capital or a "?" does not give the order away */
    const tok=x=>show(x.l).toLowerCase().replace(/[?!.,]/g,'').trim().split(/\s+/);
    if(!q.tiles){const ans=tok(q.w);const extra=[...new Set(shuf(V.filter(x=>x.id!==q.w.id).flatMap(tok)).filter(t=>!ans.includes(t)))].slice(0,3);q.tiles=shuf([...ans,...extra]).map((t,i)=>({t,i}))}
    q.pick=[];
    ob.innerHTML=`<h2 class="kick">${pre}Build it in Lugbara</h2><div class="say">${guy}<div class="sp" style="color:var(--ink)">${esc(q.w.e)}</div></div><div class="slot" id="slot" aria-label="Your answer"></div><div class="tiles" id="tiles">${q.tiles.map(x=>`<button class="tl" data-tl="${x.i}">${esc(x.t)}</button>`).join('')}</div>`;
    setFoot('','<span class="note">Tap the words in order. Tap a word in the line to take it back.</span>','Check',true);return}
  if(q.ty==='type'){
    ob.innerHTML=`<h2 class="kick">${pre}Write this in Lugbara</h2><div class="say">${guy}<div class="sp" style="color:var(--ink)">${esc(q.w.e)}</div></div><textarea class="ans" id="ans" placeholder="Type in Lugbara" autocomplete="off" autocapitalize="off" spellcheck="false" aria-label="Your answer"></textarea><div class="keys"><button class="btn ghost" data-k="'" aria-label="Insert glottal mark">'</button></div><p class="note">Glottal letters such as 'b and 'd use an apostrophe. Capitals do not matter.</p>`;
    setFoot('','','Check',true);const a=$('#ans');a.addEventListener('input',()=>obtn.disabled=!a.value.trim());a.focus();return}
  if(q.ty==='match'){
    q.left=shuf(q.ws);q.right=shuf(q.ws);q.got=[];P.pickL=null;
    ob.innerHTML=`<h2 class="kick">Tap the matching pairs</h2><div class="mcols"><div>${q.left.map(w=>`<button class="opt" data-ml="${w.id}">${esc(show(w.l))}</button>`).join('')}</div><div>${q.right.map(w=>`<button class="opt" data-mr="${w.id}">${esc(w.e)}</button>`).join('')}</div></div>`;
    setFoot('','<span class="note">Pick a Lugbara word, then its meaning.</span>','Check',true);
  }
}
function drawBuild(q){
  $('#slot').innerHTML=q.pick.map(i=>`<button class="tl" data-tl="${i}">${esc(q.tiles.find(x=>x.i===i).t)}</button>`).join('');
  ob.querySelectorAll('#tiles [data-tl]').forEach(b=>b.classList.toggle('used',q.pick.includes(+b.dataset.tl)));
  obtn.disabled=!q.pick.length;
}
function judge(ok,q){
  P.phase='fb';P.total++;
  const right=q.ty==='pick'?q.w.e:q.ty==='tf'?`${show(q.w.l)} means ${q.w.e}`:q.w.l.replace(/\//g,' / ');
  if(ok){P.ok++;setFoot('ok',`<h3>${['Nice!','Correct!','Awa’difo, well done!','Great job!'][P.total%4]}</h3>${q.ty==='tf'&&!q.truth?`<p>${esc(right)}</p>`:q.w.n?`<p>${esc(q.w.n)}</p>`:''}`,'Continue')}
  else{P.miss++;if(P.mode==='lesson')P.q.push(q);
    setFoot('bad',`<h3>Not quite</h3><p>Correct answer: ${esc(right)}</p>`,'Got it')}
}
function check(){
  const q=P.q[P.i];
  if(q.ty==='pick'||q.ty==='pickL'){const ok=q.o[P.sel].id===q.w.id||q.o[P.sel].e===q.w.e;
    ob.querySelectorAll('.opt').forEach((b,i)=>{b.disabled=true;if(q.o[i].id===q.w.id)b.classList.add('good');else if(i===P.sel)b.classList.add('wrong')});judge(ok,q)}
  else if(q.ty==='tf'){const ok=(P.sel===0)===q.truth;
    ob.querySelectorAll('.opt').forEach((b,i)=>{b.disabled=true;if((i===0)===q.truth)b.classList.add('good');else if(i===P.sel)b.classList.add('wrong')});judge(ok,q)}
  else if(q.ty==='build'){const v=q.pick.map(i=>q.tiles.find(x=>x.i===i).t).join(' ');ob.querySelectorAll('[data-tl]').forEach(b=>b.disabled=true);judge(norm(v)===norm(show(q.w.l)),q)}
  else if(q.ty==='type'){const v=norm($('#ans').value);$('#ans').disabled=true;judge(q.w.l.split('/').some(a=>norm(a)===v),q)}
}
function next(){
  if(P.phase==='learn'){P.i++;return step()}
  P.i++;if(P.i>=P.q.length)return finish();step();
}
function freeTrailDone(){
  openSheet(`<div class="done" style="padding:0">${scene(tick)}<h2 style="margin-top:8px">Great climbing!</h2><p>You can greet people and count to ten in Lugbara. Family, the market, colours and days come next, then your certificate.</p></div><button class="btn wide" data-act="unlock-easy">Keep climbing</button>`);
}
const scene=(mark)=>`<svg viewBox="0 0 260 150" aria-hidden="true"><defs><linearGradient id="dsky" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#ffd65c"/><stop offset="1" stop-color="#ff9b3d"/></linearGradient></defs><rect width="260" height="150" rx="24" fill="url(#dsky)"/><circle cx="130" cy="78" r="34" fill="#fff3c4"/><path d="M0 150v-40q65-34 130-6t130-8v54z" fill="#d2471f"/><path d="M0 150v-20q90-24 260 0v20z" fill="#9c3214"/>${mark}</svg>`;
const tick='<path d="m116 78 10 10 20-22" stroke="#d2471f" stroke-width="7" fill="none" stroke-linecap="round" stroke-linejoin="round"/>';
function finish(){
  $('#prog').style.width='100%';P.phase='end';
  const acc=Math.round(P.ok/Math.max(P.total,1)*100),secs=Math.round((Date.now()-P.start)/1000);
  if(P.mode==='test'){const r=P.onDone(P.ok,P.q.length);ob.innerHTML=r.html;setFoot('','',r.label||'Close',false);P.goes=r.goes||{};P.endAct=r.act;return}
  const gain=P.mode==='lesson'?10+(P.miss===0?5:0):P.gain;
  const first=P.id&&!isDone(P.id);
  if(first)S.done[P.id.split(':')[0]].push(P.id);
  if(S.today<30&&S.today+gain>=30)toast('Daily goal reached. Streak extended!');
  if(S.today===0)S.streak++;
  S.xp+=gain;S.today+=gain;save();
  const fl=!!P.id&&!enrolled('easy')&&P.id.startsWith('easy:')&&isFree(lessons('easy').find(l=>l.id===P.id)),fd=freeDone();
  P.endAct=fl&&first&&fd>=FREE?freeTrailDone:(!S.user&&P.mode==='lesson'&&S.done.easy.length>=3)?()=>auth(null,'Nice work! Sign in with Google so you do not lose your progress.'):null;
  ob.innerHTML=`<div class="done">${scene(tick)}<h2>${P.miss===0?'Perfect!':P.mode==='game'?'Round over!':'Lesson complete!'}</h2><p>${esc(P.title)}</p><div class="stats"><div class="stat"><b style="color:#d98f00">+${gain}</b><span>XP earned</span></div><div class="stat"><b style="color:var(--ok)">${acc}%</b><span>Accuracy</span></div><div class="stat"><b style="color:#0b6b62">${Math.floor(secs/60)}:${String(secs%60).padStart(2,'0')}</b><span>Time</span></div></div></div>`;
  setFoot('','','Continue',false);
}
obtn.addEventListener('click',e=>{
  if(!P)return;
  if(P.phase==='rush'){P.phase='x';return P.stop()}
  if(P.phase==='end'){const a=P.endAct;close();return a&&a()}
  if(P.phase==='fb'||P.phase==='learn')return next();
  check();
});
ob.addEventListener('click',e=>{
  const go=e.target.closest('[data-go]');if(go&&P&&P.goes){const f=P.goes[go.dataset.go];close();f&&f();return}
  const k=e.target.closest('[data-k]');if(k){const a=$('#ans');const s=a.selectionStart;a.value=a.value.slice(0,s)+k.dataset.k+a.value.slice(a.selectionEnd);a.focus();a.selectionStart=a.selectionEnd=s+1;obtn.disabled=!a.value.trim();return}
  if(!P||P.phase!=='ask')return;const q=P.q[P.i];
  const tl=e.target.closest('[data-tl]');if(tl&&q.ty==='build'){const i=+tl.dataset.tl;if(tl.parentElement.id==='slot')q.pick=q.pick.filter(x=>x!==i);else if(!q.pick.includes(i))q.pick.push(i);drawBuild(q);return}
  const o=e.target.closest('[data-i]');if(o){P.sel=+o.dataset.i;ob.querySelectorAll('[data-i]').forEach(b=>b.classList.toggle('sel',b===o));obtn.disabled=false;return}
  const l=e.target.closest('[data-ml]'),r=e.target.closest('[data-mr]');
  if(l&&!l.disabled){P.pickL=+l.dataset.ml;ob.querySelectorAll('[data-ml]').forEach(b=>b.classList.toggle('sel',b===l));return}
  if(r&&!r.disabled){
    if(P.pickL==null){toast('Pick a Lugbara word first');return}
    const L=ob.querySelector(`[data-ml="${P.pickL}"]`);
    if(V[P.pickL].e===V[+r.dataset.mr].e){[L,r].forEach(b=>{b.classList.remove('sel');b.classList.add('good');b.disabled=true});q.got.push(P.pickL);P.pickL=null;
      if(q.got.length===q.ws.length){P.phase='fb';P.total++;P.ok++;setFoot('ok','<h3>All pairs matched!</h3>','Continue')}}
    else{r.classList.add('wrong');setTimeout(()=>r.classList.remove('wrong'),500)}
  }
});
document.addEventListener('keydown',e=>{
  if(!ov.classList.contains('on')||sheet.classList.contains('on'))return;
  if(e.key==='Escape')return close();
  if(P&&P.phase==='ask'&&/^[1-4]$/.test(e.key)&&ob.querySelector('[data-i]')){ob.querySelector(`[data-i="${+e.key-1}"]`)?.click()}
  if(e.key==='Enter'&&!obtn.disabled&&document.activeElement.tagName!=='BUTTON'){e.preventDefault();obtn.click()}
});
$('#close').addEventListener('click',close);

/* ---------- tests: placement, skip unit, final ---------- */
function placement(){
  const pickFrom=(k,n)=>shuf(wordsFor(k)).slice(0,n);
  const words=[...pickFrom('g1',1),...pickFrom('n1',1),...pickFrom('f1',1),...pickFrom('d1',1),...pickFrom('c1',1),...pickFrom('m1',1),...pickFrom('m3',1),...pickFrom('m6',1)];
  openPlayer({mode:'test',title:'Placement',q:buildTest(words,8,true),onDone:(ok,n)=>{
    const lvl=ok>=7?2:ok>=4?1:0;
    const bars=['Starter, Unit 1','Starter, Unit 3','Everyday Lugbara'].map((t,i)=>`<div><span>${['Easy','Easy +','Medium'][i]}</span><div class="prog" style="--c:${i===lvl?'var(--ok)':'var(--line)'};height:28px;border-radius:10px"><i style="width:${[34,67,100][i]}%;border-radius:10px"></i></div></div>`).join('');
    const msg=['Start at the beginning of Lugbara Starter. You will move fast through what you know.','You know the basics. We marked Greetings as done, so you can pick up at Numbers.','You are ready for Everyday Lugbara. We have marked the Starter lessons as done.'][lvl];
    return{html:`<div class="done">${scene(`<text x="130" y="88" text-anchor="middle" font-family="Baloo 2" font-weight="800" font-size="30" fill="#d2471f">${ok}/${n}</text>`)}<h2>Your level: ${['Easy','Easy +','Medium'][lvl]}</h2><p>${msg}</p><div class="lvls">${bars}</div><div class="acts">${lvl===2&&!enrolled('medium')?'<button class="btn" data-go="medium">Enrol in Everyday Lugbara</button>':''}<button class="btn ${lvl===2&&!enrolled('medium')?'ghost':''}" data-go="go">${lvl===2?'Go to my trail':'Start learning'}</button></div></div>`,label:'Close',
      goes:{go:()=>applyPlace(lvl,true),medium:()=>{applyPlace(lvl,false);checkout('medium')}}}}});
}
function applyPlace(lvl,nav){
  const L=lessons('easy');
  if(lvl===1)L.filter(l=>l.ui<1).forEach(l=>{if(!isDone(l.id))S.done.easy.push(l.id)});
  if(lvl===2)L.forEach(l=>{if(!isDone(l.id))S.done.easy.push(l.id)});
  S.active=lvl===2&&enrolled('medium')?'medium':'easy';save();renderAll();if(nav)location.hash='#learn';
}
function testOutIntro(cid,ui){
  const u=C[cid].units[ui];
  openSheet(`<h2>Test out of Unit ${ui+1}?</h2><p>Already know <b>${esc(u.t)}</b>? Take a quick 6-question check. Get 5 right and all ${u.L.length} lessons in this unit are marked done, so you can jump straight to the next unit.</p><p class="note">Not sure? Just take the lessons. You can test out any time.</p><div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:16px"><button class="btn" data-act="testout" data-cid="${cid}" data-ui="${ui}">Start the 6-question check</button><button class="btn ghost" data-act="close">Not now</button></div>`);
}
function skipUnit(cid,ui){
  const u=C[cid].units[ui],words=wordsFor(u.L.map(l=>l[1]).filter(Boolean).join('|'));
  openPlayer({mode:'test',title:'Test out',q:buildTest(words,6),onDone:(ok,n)=>{
    const pass=ok>=5;
    if(pass){u.L.forEach((l,li)=>{const id=cid+':'+ui+'-'+li;if(!isDone(id))S.done[cid].push(id)});S.xp+=5;S.today+=5;save()}
    return{html:`<div class="done">${scene(pass?tick:'')}<h2>${pass?'You tested out!':'Not this time'}</h2><p>${ok} of ${n} correct. ${pass?`Unit ${ui+1}: ${esc(u.t)} is marked as done. On to the next unit.`:'You need 5 of 6 to test out. Take the lessons instead, and try again any time.'}</p></div>`,label:'Back to the trail'}}});
}
function finalTest(cid){
  const c=C[cid];
  openPlayer({mode:'test',title:'Final test',q:buildTest(V.filter(w=>lessons(cid).some(l=>l.k&&l.k.split('|').some(p=>w.k.startsWith(p)))),10),onDone:(ok,n)=>{
    const pass=ok/n>=.8;
    return{html:`<div class="done">${scene(pass?tick:'')}<h2>${pass?'You passed!':'Almost there'}</h2><p>${ok} of ${n} correct (${Math.round(ok/n*100)}%). ${pass?`Your ${esc(c.t)} certificate is ready.`:'You need 80% to pass. Review the lessons and try again.'}</p></div>`,label:pass?'Get my certificate':'Back to the trail',
      act:pass?()=>{if(S.user)issueCert(cid);else auth('cert:'+cid,'Sign in with Google so your certificate carries your name.')}:null}}});
}

/* ---------- games ---------- */
const G={tick:0};
function gamePool(){const ks=[];LV.forEach(cid=>lessons(cid).forEach(l=>{if(isDone(l.id)&&l.k)ks.push(l.k)}));const p=ks.length?wordsFor(ks.join('|')):[];return p.length>=6?p:wordsFor('g|n')}
function openGame(title){openPlayer({mode:'game',title,q:[],gain:0});$('#prog').style.width='0'}
function memory(){
  P=null;openPlayerGame('Pair up');const ws=shuf(gamePool()).filter((w,i,a)=>a.findIndex(x=>x.e===w.e)===i).slice(0,6);
  const cards=shuf(ws.flatMap(w=>[{w,t:show(w.l),lg:1},{w,t:w.e,lg:0}]));let up=[],moves=0,got=0;
  ob.innerHTML=`<h2 class="kick">Pair up</h2><div class="hud"><span>Moves: <b id="mv">0</b></span><span>Pairs: <b id="pr">0</b>/6</span></div><div class="mem">${cards.map((c,i)=>`<button class="tile ${c.lg?'lg':''}" data-t="${i}" aria-label="Card ${i+1}"></button>`).join('')}</div>`;
  setFoot('','<span class="note">Match each Lugbara word to its meaning.</span>','Give up',false);P.phase='end';
  ob.querySelector('.mem').addEventListener('click',e=>{
    const b=e.target.closest('[data-t]');if(!b||b.classList.contains('up')||up.length===2)return;
    const c=cards[+b.dataset.t];b.classList.add('up');b.textContent=c.t;up.push([b,c]);
    if(up.length===2){moves++;$('#mv').textContent=moves;const[[b1,c1],[b2,c2]]=up;
      if(c1.w.id===c2.w.id&&c1.lg!==c2.lg){b1.classList.add('got');b2.classList.add('got');up=[];got++;$('#pr').textContent=got;$('#prog').style.width=(got/6*100)+'%';
        if(got===6){P.gain=10+Math.max(0,14-moves);P.total=moves;P.ok=6;S.memBest=S.memBest?Math.min(S.memBest,moves):moves;P.title=`Pair up in ${moves} moves`;setTimeout(finish,500)}}
      else setTimeout(()=>{b1.classList.remove('up');b2.classList.remove('up');b1.textContent='';b2.textContent='';up=[]},800)}
  });
}
function openPlayerGame(title){P=Object.assign({i:0,ok:0,miss:0,total:0,start:Date.now(),mode:'game',title,q:[],gain:0});ov.classList.add('on');document.body.style.overflow='hidden';$('#prog').style.width='0'}
function rush(){
  openPlayerGame('Market rush');let t=60,score=0,w;const pool=gamePool();
  const nextQ=()=>{w=pool[Math.floor(Math.random()*pool.length)];$('#rq').textContent=show(w.l);$('#ro').innerHTML=opts(w,4).map(x=>`<button class="opt" data-id="${x.id}">${esc(x.e)}</button>`).join('')};
  ob.innerHTML=`<h2 class="kick">Market rush</h2><div class="hud"><span>Time: <b id="rt">60</b>s</span><span>Score: <b id="rs">0</b></span></div><div class="say">${guy}<div class="sp" id="rq"></div></div><div class="opts" id="ro"></div>`;
  setFoot('','<span class="note">Tap the meaning. Wrong answers cost 3 seconds.</span>','Stop',false);P.phase='rush';nextQ();
  $('#ro').addEventListener('click',e=>{const b=e.target.closest('[data-id]');if(!b||t<=0)return;
    if(V[+b.dataset.id].e===w.e){score++;P.ok++;$('#rs').textContent=score}else{t=Math.max(0,t-3);P.miss++;toast(show(w.l)+' = '+w.e)}P.total++;nextQ()});
  const end=()=>{clearInterval(G.tick);P.gain=Math.max(5,score*2);S.rushBest=Math.max(S.rushBest,score);P.title=`${score} words in 60 seconds`;finish()};
  G.tick=setInterval(()=>{t--;$('#rt').textContent=Math.max(t,0);$('#prog').style.width=((60-t)/60*100)+'%';if(t<=0)end()},1000);
  P.stop=end;
}

/* ---------- wiring ---------- */
function goLearn(cid){S.active=cid;save();renderLearn();location.hash='#learn';if(location.hash==='#learn')route()}
document.addEventListener('click',e=>{
  const t=e.target.closest('[data-open],[data-enrol],[data-go-learn],[data-course],[data-lesson],[data-skip],[data-final],[data-auth],[data-wait],[data-cert],[data-signout],[data-reset],[data-install]');
  if(!t||ov.contains(t)||sheet.contains(t))return;
  const ds=t.dataset;
  if('open' in ds)location.hash='#course-'+ds.open;
  else if('enrol' in ds)checkout(ds.enrol);
  else if('goLearn' in ds)startCourse(ds.goLearn);
  else if('course' in ds){S.active=ds.course;save();renderLearn()}
  else if('lesson' in ds)tryLesson(ds.lesson);
  else if('skip' in ds){if(signedIn('skip:'+S.active+':'+ds.skip))testOutIntro(S.active,+ds.skip)}
  else if('final' in ds){const c=certFor(ds.final);if(c)return showCert(c.id);if(C[ds.final].soon)return;if(!enrolled(ds.final))return checkout(ds.final);const p=progress(ds.final);if(p.dn<p.n)return toast(`Finish all ${p.n} lessons to unlock the final test (${p.dn} done)`);finalTest(ds.final)}
  else if('auth' in ds)auth();
  else if('wait' in ds){if(!S.user)return auth('wait','Sign in to join the waitlist.');S.waitlist=true;save();renderAll();toast('You are on the waitlist. We will email '+S.user.email)}
  else if('cert' in ds)showCert(ds.cert);
  else if('signout' in ds)signOut();
  else if('install' in ds)installApp();
  else if('reset' in ds){const u=S.user;S=DEF();S.user=u;save();renderAll();location.hash='#courses';toast('Progress reset on this device')}
});
document.addEventListener('submit',e=>{if(e.target.id==='fVerify'){e.preventDefault();const v=$('#vid').value.trim().toUpperCase(),c=S.certs.find(x=>x.id===v);$('#vres').innerHTML=c?`<b style="color:var(--ok)">Valid.</b> ${esc(c.name)}, ${esc(C[c.cid].t)} (${C[c.cid].lvl}), issued ${fmtDate(c.date)}.`:v?`<b style="color:var(--bad)">Not found.</b> Check the ID and try again.`:''}});
$('#acct').addEventListener('click',()=>{S.user?location.hash='#me':auth()});
$('#heroPlace').addEventListener('click',()=>{if(signedIn('place'))placement()});
$('#heroStart').addEventListener('click',e=>{e.preventDefault();startCourse(S.active==='easy'||enrolled(S.active)?S.active:'easy')});
$('#certPreview').addEventListener('click',()=>openSheet(`<h2>Sample certificate</h2><div style="margin:16px 0">${certHTML({name:S.user?S.user.name:'Achaa Grace',cid:'medium',id:'LL-2026-SAMPL',date:Date.now()},true)}</div><p class="note">Yours carries your own name and a unique ID that anyone can check on the verify page.</p>`,true));
$('#chips').addEventListener('click',e=>{const c=e.target.closest('[data-c]');if(c){cat=c.dataset.c;renderWords()}});
$('#q').addEventListener('input',renderWords);
$('#practiseSet').addEventListener('click',()=>{if(!signedIn('practice:'+cat))return;const l=$('#practiseSet')._list;openPlayer({mode:'lesson',title:cat==='All'?'Word bank practice':cat+' practice',id:null,q:build(shuf(l).slice(0,8),false)})});
$('#goMem').addEventListener('click',()=>{if(signedIn('game:mem'))memory()});$('#goRush').addEventListener('click',()=>{if(signedIn('game:rush'))rush()});
/* ---------- translate: only the words taught in the lessons ---------- */
const TR={dir:'en',t:0};
try{const o=JSON.parse(sessionStorage.getItem('ll-tr')||'null');if(o){TR.dir=o.dir==='lg'?'lg':'en';TR.text=o.text||''}}catch(e){}
const enKey=s=>s.toLowerCase().replace(/[’ʼ`]/g,"'").replace(/\bi'm\b/g,'i am').replace(/\bwhere's\b/g,'where is').replace(/[^a-z0-9' ]+/g,' ').replace(/'/g,'').replace(/\s+/g,' ').trim();
const NUMS={'0':'zero','1':'one','2':'two','3':'three','4':'four','5':'five','6':'six','7':'seven','8':'eight','9':'nine','10':'ten','11':'eleven','12':'twelve','20':'twenty','30':'thirty','40':'forty','100':'one hundred','200':'two hundred','300':'three hundred','1000':'one thousand','1,000':'one thousand','1000000':'one million'};
/* everyday English that means the same as a taught phrase */
const EN_ALIAS={'thanks':'thank you','thank u':'thank you','hello':'how are you','hi':'how are you','good night':'sleep well','goodnight':'sleep well','mum':'mother','mom':'mother','mama':'mother','mummy':'mother','dad':'father','daddy':'father','papa':'father','grandma':'grandmother','granny':'grandmother','grandpa':'grandfather','peanuts':'groundnuts','peanut':'groundnuts','groundnut':'groundnuts','im fine':'i am fine','fine':'i am fine','hundred':'one hundred','thousand':'one thousand','million':'one million','sunrise':'the sun has risen'};
const EN_NOTE={'hello':'Lugbara speakers greet with a question: “How are you?”','hi':'Lugbara speakers greet with a question: “How are you?”','fine':'The usual reply to Ngoni?'};
const SKIP=new Set(['a','an','the']);
let EN_IX=null,LG_IX=null;
function trIndex(){
  if(EN_IX)return;EN_IX=new Map();LG_IX=new Map();
  V.forEach(w=>{const k=enKey(w.e);if(!EN_IX.has(k))EN_IX.set(k,w);w.l.split('/').forEach(f=>{const n=norm(f);if(n&&!LG_IX.has(n))LG_IX.set(n,w)})});
  Object.entries(EN_ALIAS).forEach(([a,t])=>{if(!EN_IX.has(a)&&EN_IX.has(t))EN_IX.set(a,EN_IX.get(t))});
}
/* Greedy longest-phrase match, up to 6 words at a time. */
function translate(text,dir){
  trIndex();
  const ix=dir==='en'?EN_IX:LG_IX,out=[];
  /* punctuation splits the text into pieces; commas and full stops are kept */
  text.replace(/(\d),(\d{3})/g,'$1$2').split(/([,.;:!?]+)/).forEach((seg,si)=>{
  if(si%2){out.push({sep:seg[0]});return}
  const toks=dir==='en'?enKey(seg).split(' ').filter(Boolean).flatMap(t=>(NUMS[t]||t).split(' ')):norm(seg).split(' ').filter(Boolean);
  for(let i=0;i<toks.length;){
    let hit=null,len=0;
    for(let n=Math.min(6,toks.length-i);n>0&&!hit;n--){const ph=toks.slice(i,i+n).join(' ');
      hit=ix.get(ph)||(n===1&&dir==='en'&&(ix.get(ph.replace(/ies$/,'y'))||ix.get(ph.replace(/es$/,''))||ix.get(ph.replace(/s$/,''))))||null;
      if(hit){len=n;if(dir==='en'&&n===1&&EN_NOTE[ph])hit=Object.assign({},hit,{tip:EN_NOTE[ph]})}}
    if(hit){out.push({w:hit,src:toks.slice(i,i+len).join(' ')});i+=len}
    else{if(!(dir==='en'&&SKIP.has(toks[i])))out.push({unk:toks[i]});i++}
  }});
  return out;
}
/* Joins the pieces into one line: [{html,txt}] -> {html,txt} */
function trJoin(parts,en){
  let html='',txt='',first=true;
  parts.forEach(x=>{
    if(x.sep){if(x.sep==='?'||!txt||/[?.!,;:]$/.test(txt))return;html+=esc(x.sep);txt+=x.sep;return}
    let t=x.w?(en?show(x.w.l):x.w.e):x.unk;if(first&&x.w){t=t.charAt(0).toUpperCase()+t.slice(1)}first=false;
    const sp=txt?' ':'';
    html+=sp+(x.w?esc(t):`<span class="unk" title="Not taught yet">${esc(t)}</span>`);txt+=sp+(x.w?t:`[${t}]`);
  });
  return{html,txt};
}
const lessonOf=w=>{for(const cid of LV){const l=lessons(cid).find(x=>x.k&&x.k.split('|').includes(w.k));if(l)return l}return null};
function renderTr(){
  const en=TR.dir==='en',inp=$('#trIn');
  $('#trFrom').textContent=en?'English':'Lugbara';$('#trTo').textContent=en?'Lugbara':'English';
  inp.placeholder=en?'Type here, e.g. Good morning, how are you?':"Type Lugbara here, e.g. Ngoni? Ma muke";
  if(TR.text!==undefined&&inp.value!==TR.text)inp.value=TR.text;
  const ex=en?['Good morning, how are you?','Thank you','Give me ten eggs','Where is the hospital?','Thank you, sleep well','Mother, father, grandmother']:['Ngoni?','Ma muke',"Awa'difo",'Arojo ngoa?','andri','mucele'];
  $('#trEx').innerHTML=inp.value.trim()?'':'<span class="note" style="margin:0;align-self:center">Try:</span>'+ex.map(x=>`<button data-ex="${esc(x)}">${esc(x)}</button>`).join('');
  const text=inp.value.trim(),all=text?translate(text,TR.dir):[],parts=all.filter(x=>!x.sep),words=[...new Map(parts.filter(x=>x.w).map(x=>[x.w.id,x.w])).values()];
  const j=trJoin(all,en);
  $('#trOut').innerHTML=!text?`<span class="ph">${en?'Lugbara':'English'} appears here</span>`:j.html;
  $('#trOut').dataset.copy=j.txt.replace(/\[[^\]]*\][,.!;:]?\s*/g,'').replace(/[,;:]\s*$/,'').trim();
  $('#trCopy').disabled=!words.length;$('#trPractise').disabled=words.length<2;$('#trPractise')._list=words;
  $('#trPartsWrap').hidden=!parts.length;
  $('#trParts').innerHTML=parts.map(x=>{
    if(!x.w)return `<div class="trp unk"><span class="l">${esc(x.unk)}</span><span class="n">Not taught in Lugbara Learn yet.</span></div>`;
    const w=x.w,l=lessonOf(w),dn=l&&isDone(l.id);
    const where=!l?'':dn?`<span class="w ok">${ico('i-check',14)}You learned this in ${esc(l.t)}</span>`:`<span class="w">${C[l.cid].soon?ico('i-lock',14):''}Taught in ${esc(C[l.cid].t)}: ${esc(l.t)}</span>`;
    return `<div class="trp"><span class="l">${esc(w.l.replace(/\//g,' / '))}</span><span class="e">${esc(w.e)}</span>${x.w.tip||w.n?`<span class="n">${esc(x.w.tip||w.n)}</span>`:''}${where}</div>`}).join('');
  try{sessionStorage.setItem('ll-tr',JSON.stringify({dir:TR.dir,text:inp.value}))}catch(e){}
}
$('#trIn').addEventListener('input',()=>{TR.text=$('#trIn').value;clearTimeout(TR.t);TR.t=setTimeout(renderTr,120)});
$('#trSwap').addEventListener('click',()=>{const out=$('#trOut').dataset.copy||'';TR.dir=TR.dir==='en'?'lg':'en';TR.text=out;renderTr();$('#trIn').focus()});
$('#trEx').addEventListener('click',e=>{const b=e.target.closest('[data-ex]');if(!b)return;TR.text=b.dataset.ex;renderTr()});
$('#trCopy').addEventListener('click',()=>{const t=$('#trOut').dataset.copy;navigator.clipboard?.writeText(t).then(()=>toast('Copied'),()=>toast(t))});
$('#trPractise').addEventListener('click',()=>{if(!signedIn('trp'))return;const l=$('#trPractise')._list;openPlayer({mode:'lesson',title:'Practise your translation',id:null,q:build(shuf(l).slice(0,8),false)})});

/* ---------- sign out ---------- */
/* Signs out of the shared Eltech account. The screen is locked while it runs; a stale
   security token is refreshed and retried, and the app's offline copy of the page
   (which shows the signed-in account) is deleted so it can never reappear. */
async function signOut(){
  openSheet(`<div class="busybox" aria-live="polite"><div class="spin2" aria-hidden="true"></div><h2 style="margin:0">Signing you out…</h2><p class="note">One moment.</p></div>`);
  sheet.classList.add('busy');
  try{window.google&&google.accounts&&google.accounts.id&&google.accounts.id.disableAutoSelect()}catch(e){}
  const tryOut=()=>post('../academy/api/logout.php',new FormData());
  let ok=false;
  try{
    let r=await tryOut();
    if(r.status===403){ // the page's security token is out of date: fetch a fresh one and retry
      const html=await (await fetch(location.pathname,{cache:'no-store',credentials:'same-origin'})).text();
      const m=html.match(/name="csrf-token" content="([^"]+)"/);
      if(m){document.querySelector('meta[name="csrf-token"]').content=m[1];r=await tryOut()}
    }
    ok=r.ok;
  }catch(e){}
  try{if(window.caches){const ks=await caches.keys();await Promise.all(ks.filter(k=>k.startsWith('lugbara-app-')).map(k=>caches.delete(k)))}}catch(e){}
  if(!ok){sheet.classList.remove('busy');return openSheet(`<h2>We could not sign you out</h2><p>Check your internet connection and try again.</p><button class="btn wide" data-act="signout">Try again</button>`)}
  try{['ll-after','ll-tr'].forEach(k=>sessionStorage.removeItem(k));sessionStorage.setItem('ll-bye','1')}catch(e){}
  S.user=null;save();
  location.hash='#courses';location.reload();
}
function afterSignOut(){
  let bye=false;try{bye=sessionStorage.getItem('ll-bye')==='1';sessionStorage.removeItem('ll-bye')}catch(e){}
  if(!bye)return;
  if(S.user)openSheet(`<h2>You are still signed in</h2><p>Signing out did not finish. Please try once more.</p><button class="btn wide" data-act="signout">Sign out</button>`);
  else toast('You are signed out');
}

/* ---------- install as an app ---------- */
let installEvt=null;
const standalone=()=>matchMedia('(display-mode: standalone)').matches||navigator.standalone===true;
const isIOS=/iphone|ipad|ipod/i.test(navigator.userAgent)||(navigator.platform==='MacIntel'&&navigator.maxTouchPoints>1);
const appUI=()=>!standalone();
function showInstallUI(){
  const on=appUI();
  $('#appBand').hidden=!on;
  $('#getApp').hidden=!(on&&(installEvt||isIOS));
  document.querySelectorAll('.meapp').forEach(e=>e.hidden=!on);
}
function installApp(){
  if(installEvt){const ev=installEvt;installEvt=null;ev.prompt();ev.userChoice.then(r=>{if(r.outcome==='accepted')toast('Installing Lugbara Learn…');showInstallUI()});return}
  const icon='<img src="icons/icon-192.png" alt="" width="64" height="64" style="border-radius:16px;float:right;margin:0 0 8px 12px">';
  if(isIOS)return openSheet(`${icon}<h2>Add Lugbara to your home screen</h2><p class="note">On iPhone and iPad this is done from Safari.</p><ol class="steps2"><li>Open this page in <b>Safari</b>.</li><li>Tap the <b>Share</b> button (the square with an arrow pointing up).</li><li>Scroll down and tap <b>Add to Home Screen</b>.</li><li>Tap <b>Add</b>. Lugbara Learn now opens from its own icon.</li></ol>`);
  openSheet(`${icon}<h2>Install Lugbara Learn</h2><p class="note">Your browser did not offer the one-tap install, so add it from the menu.</p><ol class="steps2"><li><b>Android, Chrome:</b> tap the <b>⋮</b> menu, then <b>Install app</b> or <b>Add to Home screen</b>.</li><li><b>Computer, Chrome or Edge:</b> click the install icon at the right end of the address bar, or open the menu and choose <b>Install Lugbara Learn</b>.</li><li><b>Samsung Internet:</b> tap the menu, then <b>Add page to</b> and <b>Home screen</b>.</li></ol><p class="note">If you already installed it, open Lugbara from your home screen or app list.</p>`);
}
window.addEventListener('beforeinstallprompt',e=>{e.preventDefault();installEvt=e;showInstallUI()});
window.addEventListener('appinstalled',()=>{installEvt=null;toast('Lugbara Learn is installed. Find it on your home screen.');showInstallUI()});
if('serviceWorker' in navigator)window.addEventListener('load',()=>navigator.serviceWorker.register('sw.js').catch(()=>{}));
$('#getApp').addEventListener('click',installApp);

window.addEventListener('hashchange',route);
renderAll();route();runIntent();afterSignOut();showInstallUI();
}
</script>
</body></html>
