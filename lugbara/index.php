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
];
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Lugbara Learn</title>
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
.acct.av{width:40px;height:40px;overflow:hidden;padding:0;background:var(--clay);color:#fff;font-family:"Baloo 2";font-size:18px}
@media(max-width:720px){.logo span{display:none}.tabs{order:3;width:100%;justify-content:space-between;margin:0}.tabs a{flex:1;justify-content:center;padding:8px 4px}.pills{margin-left:auto}}
</style>
<header class="top">
<a class="logo" href="#courses"><svg viewBox="0 0 40 40" aria-hidden="true"><circle cx="20" cy="20" r="19" fill="#ffb400"/><path d="M3 27c6-7 10-9 15-5 4-6 9-8 19 3v3a19 19 0 0 1-34 0z" fill="#d2471f"/><path d="M12 33c3-3 6-4 8-2" stroke="#fff" stroke-width="2" fill="none" stroke-linecap="round"/></svg><span>Lugbara Learn</span></a>
<nav class="tabs"><a href="#courses" data-v="courses">Courses</a><a href="#learn" data-v="learn">Learn</a><a href="#games" data-v="games">Games</a><a href="#words" data-v="words">Words</a></nav>
<div class="pills"><span class="pill" title="Day streak"><svg><use href="#i-fire"/></svg><b id="pStreak">0</b></span><span class="pill" title="Total XP"><svg><use href="#i-bolt"/></svg><b id="pXp">0</b></span><span class="pill" title="Hearts"><svg><use href="#i-heart"/></svg><b id="pHeart">5</b></span><button class="acct" id="acct">Sign in</button></div>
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
<div class="in"><div class="cap"><h1>Learn Lugbara, one hill at a time</h1><p>Three levels of short lessons, games and a certificate at the top. Start free with Lugbara Starter, then enrol in Medium or Hard with MTN MoMo or Airtel Money.</p><div class="row"><a class="btn" href="#learn" id="heroStart">Start free</a><button class="btn ghost" id="heroPlace">Find my level</button></div></div></div>
</div>
<div class="band"><div class="in">
<div class="sh2"><h2>Courses</h2><span class="note" style="margin:0">Already speak some Lugbara? Take the 2-minute placement test and skip ahead.</span></div>
<div class="ccards" id="ccards"></div>
</div></div>
<div class="band" style="padding-top:0"><div class="in">
<div class="sh2"><h2>How it works</h2></div>
<ol class="steps">
<li style="--c:#e6a100"><b>Sign in with Google</b><span>One tap with your Google account, the same one you use for Eltech Academy. You can try two lessons first as a guest.</span></li>
<li style="--c:#e6a100"><b>Finish Starter for free</b><span>Greetings, numbers, family, food, colours and days, with games to practise.</span></li>
<li style="--c:#d2471f"><b>Enrol with mobile money</b><span>Pay for one course or the all-access pass. Approve the prompt on your phone with your PIN.</span></li>
<li style="--c:#0b6b62"><b>Earn your certificate</b><span>Pass the final test at 80% and get a certificate with an ID anyone can verify.</span></li>
</ol>
</div></div>
<div class="band certband"><div><h2 style="font-size:clamp(28px,3.4vw,36px)">A certificate employers can check</h2><p class="note" style="font-size:16px">Every certificate carries your name, level, date and a unique ID. Share it on WhatsApp or LinkedIn; anyone can confirm it on the verify page.</p><button class="btn dark" id="certPreview" style="margin-top:12px">Preview a certificate</button></div><div id="certSample"></div></div>
<div class="band foot"><div class="in">Lugbara Learn demo build. Words follow the Ayivu standard taught in schools and still need checking by native speakers. Payments, emails and certificates here are simulated.</div></div>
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
.cswitch{display:flex;gap:8px;flex-wrap:wrap;margin:20px 0 4px}
.cs{border:2px solid var(--line);background:var(--bg);border-radius:14px;padding:8px 14px;font-weight:800;min-height:44px;display:flex;gap:8px;align-items:center}
.cs.on{border-color:var(--c);box-shadow:inset 0 0 0 1px var(--c);background:color-mix(in srgb,var(--c) 10%,var(--bg))}
.cs svg{width:16px;height:16px;color:var(--mut)}
.cs i{width:10px;height:10px;border-radius:50%;background:var(--c)}
.gate{border:2px dashed var(--c);border-radius:18px;padding:14px 18px;margin-top:16px;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}
.unit{margin-top:24px;border-radius:20px;padding:16px 20px;color:#fff;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}
.unit h2{font-size:26px}.unit p{margin:2px 0 0;opacity:.92;font-weight:600}
.unit .btn{background:rgba(255,255,255,.2);color:#fff;box-shadow:0 4px 0 rgba(0,0,0,.18);border:2px solid rgba(255,255,255,.4);min-height:44px;padding:8px 16px}
.trail{display:flex;flex-direction:column;align-items:center;gap:18px;padding:26px 0 8px}
.node{position:relative;width:76px;height:70px;border-radius:50%;border:0;background:var(--c);box-shadow:0 7px 0 color-mix(in srgb,var(--c),#000 30%);color:#fff;display:grid;place-items:center}
.node svg{width:32px;height:32px}
.node.lock{--c:var(--lock);color:var(--mut)}
.node.cur{animation:bob 2.2s ease-in-out infinite}
.node.big{width:96px;height:88px}
@keyframes bob{50%{transform:translateY(-6px)}}
.node .lbl{position:absolute;top:calc(100% + 12px);white-space:nowrap;font-size:13px;font-weight:800;color:var(--mut)}
.bubble{position:absolute;bottom:calc(100% + 12px);background:var(--bg);border:2px solid var(--line);color:var(--c);border-radius:12px;padding:4px 12px;font-weight:800;white-space:nowrap}
.trail .gap{height:14px}
.soon{border:2px solid var(--line);border-radius:18px;padding:16px 18px;margin-top:14px;display:grid;gap:4px}
.soon b{font-family:"Baloo 2";font-size:20px}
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
</style>
<div class="ov" id="ov" role="dialog" aria-modal="true" aria-label="Lesson">
<div class="ovh"><button class="x" id="close" aria-label="Close">&times;</button><div class="bar"><i id="prog" style="width:0"></i></div><span class="pill"><svg><use href="#i-heart"/></svg><b id="oHeart">5</b></span></div>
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
.toast{position:fixed;left:50%;bottom:24px;transform:translateX(-50%) translateY(140px);background:var(--ink);color:var(--bg);padding:12px 20px;border-radius:14px;font-weight:800;z-index:40;transition:transform .25s;max-width:calc(100% - 32px)}
.toast.on{transform:translateX(-50%) translateY(0)}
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
easy:{id:'easy',t:'Lugbara Starter',lvl:'Easy',c:'#d98f00',price:0,hours:'6 to 8 hours',sub:'From your first greeting to counting, family and the market.',learn:['Greet people morning and night','Count from zero to ten','Name your family members','Shop for staples at the market','Describe colours and name the days'],units:[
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
const LV=['easy','medium','hard'],PASS=80000;
const SV=<?= json_encode($server, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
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
const DEF=()=>({user:null,enrolled:['easy'],waitlist:false,done:{easy:['easy:0-0','easy:0-1'],medium:[],hard:[]},xp:65,today:20,day:todayKey,streak:3,hearts:5,memBest:0,rushBest:0,active:'easy',certs:[],receipts:[]});
let S=DEF();
try{const s=JSON.parse(localStorage.getItem('lugbara-demo-v2')||'null');if(s)S=Object.assign(DEF(),s,{done:Object.assign(DEF().done,s.done||{})})}catch(e){}
if(S.day!==todayKey){S.today=0;S.day=todayKey}
S.user=SV.user; /* the Google account signed in on the server, or null */
const save=()=>{try{localStorage.setItem('lugbara-demo-v2',JSON.stringify(S))}catch(e){}};
const toast=m=>{const t=$('#toast');t.textContent=m;t.classList.add('on');clearTimeout(t._h);t._h=setTimeout(()=>t.classList.remove('on'),2600)};
const isDone=id=>S.done[id.split(':')[0]].includes(id);
const enrolled=cid=>S.enrolled.includes(cid);
const progress=cid=>{const L=lessons(cid);return{n:L.length,dn:L.filter(l=>isDone(l.id)).length}};
const curId=cid=>(lessons(cid).find(l=>!isDone(l.id))||{}).id;
const canPlay=l=>l.cid==='easy'||enrolled(l.cid)||(l.ui===0&&l.li===0);
const certFor=cid=>S.certs.find(c=>c.cid===cid);
const ico=(n,s)=>`<svg style="width:${s||18}px;height:${s||18}px"><use href="#${n}"/></svg>`;

/* ---------- rendering ---------- */
function renderTop(){
  $('#pStreak').textContent=S.streak;$('#pXp').textContent=S.xp;$('#pHeart').textContent=S.hearts;
  const a=$('#acct');if(S.user){if(S.user.picture){a.innerHTML=`<img src="${esc(S.user.picture)}" alt="" referrerpolicy="no-referrer" style="width:100%;height:100%;border-radius:50%;object-fit:cover;display:block">`}else a.textContent=S.user.name.trim().charAt(0).toUpperCase()||'?';a.className='acct av';a.setAttribute('aria-label','My account')}else{a.textContent='Sign in';a.className='acct';a.removeAttribute('aria-label')}
}
const hill=c=>`<svg viewBox="0 0 150 128" preserveAspectRatio="xMaxYMax meet" aria-hidden="true"><circle cx="110" cy="40" r="18" fill="rgba(255,255,255,.35)"/><path d="M0 128 L70 50 Q85 36 100 52 L150 110 V128z" fill="rgba(0,0,0,.16)"/><path d="M20 128 q40-40 80-30 t50-10 V128z" fill="rgba(0,0,0,.22)"/></svg>`;
function cardBtn(c){
  if(c.soon)return S.waitlist?`<button class="btn ghost" data-open="${c.id}">On the waitlist</button>`:`<button class="btn ghost" data-open="${c.id}">View course</button>`;
  if(enrolled(c.id))return `<button class="btn" data-go-learn="${c.id}">${progress(c.id).dn?'Continue':'Start'}</button>`;
  return `<button class="btn" data-enrol="${c.id}">Enrol</button>`;
}
function priceTxt(c){return c.price?`<span class="price">${ugx(c.price)}</span>`:'<span class="price">Free</span>'}
function renderCatalog(){
  $('#ccards').innerHTML=LV.map(id=>{const c=C[id],p=progress(id),n=lessons(id).length;return `<article class="cc" style="--c:${c.c}"><div class="hd">${hill()}<span class="lv">${c.lvl}</span><h3>${esc(c.t)}</h3></div><div class="bd"><p style="margin:0">${esc(c.sub)}</p><div class="meta"><span>${c.units.length} units</span><span>${n} lessons</span><span>${c.hours}</span><span>Certificate</span></div><ul>${c.learn.slice(0,3).map(x=>`<li>${esc(x)}</li>`).join('')}</ul>${enrolled(id)?`<div class="prog"><i style="width:${p.dn/p.n*100}%"></i></div><span class="note" style="margin:0">${p.dn} of ${p.n} lessons done</span>`:''}<div class="ft">${c.soon?'<span class="price">Opens month 10</span>':enrolled(id)&&id!=='easy'?'<span class="price">Enrolled</span>':priceTxt(c)}<span style="display:flex;gap:8px;flex-wrap:wrap"><button class="btn ghost" data-open="${id}">Details</button>${cardBtn(c)}</span></div></div></article>`}).join('');
  $('#certSample').innerHTML=certHTML({name:S.user?S.user.name:'Achaa Grace',cid:'easy',id:'LL-2026-SAMPL',date:Date.now()},true);
}
function renderCourse(cid){
  const c=C[cid],L=lessons(cid),p=progress(cid),en=enrolled(cid);
  const buy=c.soon?`<div class="price">Opens in month 10</div><p class="note">Join the waitlist and we will email you when the first unit is ready. Included in the all-access pass.</p><button class="btn wide" data-wait style="margin-top:12px">${S.waitlist?'You are on the waitlist':'Join the waitlist'}</button>`
   :en?`<div class="price">${cid==='easy'?'Free':'Enrolled'}</div><div class="prog" style="margin:10px 0 6px;--c:${c.c}"><i style="width:${p.dn/p.n*100}%"></i></div><p class="note">${p.dn} of ${p.n} lessons done</p><button class="btn wide" data-go-learn="${cid}" style="margin-top:12px">${p.dn?'Continue learning':'Start course'}</button>`
   :`${priceTxt(c)} <span class="note">one-time, lifetime access</span><button class="btn wide" data-enrol="${cid}" style="margin-top:14px">Enrol now</button><p class="note">Or get every course with the all-access pass for ${ugx(PASS)} a year. Pay with MTN MoMo or Airtel Money.</p>`;
  $('#v-course').innerHTML=`<div class="chero band" style="--c:${c.c}"><div class="in"><div><a class="back" href="#courses">&larr; All courses</a><div style="margin-top:14px"><span class="badge" style="--c:rgba(0,0,0,.22)">${c.lvl}</span></div><h1>${esc(c.t)}</h1><p>${esc(c.sub)}</p><div class="meta"><span>${c.units.length} units</span><span>${L.length} lessons</span><span>${c.hours}</span><span>Certificate of completion</span><span>Games included</span></div></div><div class="buy">${buy}<ul><li>${ico('i-check')}Native-speaker audio on every word</li><li>${ico('i-check')}Skip units you already know</li><li>${ico('i-check')}Final test and verifiable certificate</li></ul></div></div></div>
  <div class="band"><div class="in twocol"><div><h2 style="font-size:30px;margin-bottom:12px">Curriculum</h2>${c.units.map((u,ui)=>`<details class="unitd" ${ui===0?'open':''}><summary><span>Unit ${ui+1}: ${esc(u.t)}</span><span class="note" style="margin:0">${u.L.length} lessons</span></summary><ol>${u.L.map((l,li)=>{const id=cid+':'+ui+'-'+li;const prev=!c.soon&&ui===0&&li===0&&!en;return `<li><span>${esc(l[0])}</span>${isDone(id)?`<span style="color:var(--ok);display:flex">${ico('i-check')}</span>`:prev?`<button class="pv" data-lesson="${id}">Free preview</button>`:''}</li>`}).join('')}</ol></details>`).join('')}</div><div><h2 style="font-size:30px;margin-bottom:12px">What you will learn</h2><ul class="learnlist">${c.learn.map(x=>`<li>${ico('i-check')}<span>${esc(x)}</span></li>`).join('')}</ul><h3 style="font-size:22px;margin:22px 0 10px">Your certificate</h3>${certHTML({name:S.user?S.user.name:'Your name',cid,id:'LL-2026-SAMPL',date:Date.now()},true)}</div></div></div>`;
}
const OFF=[0,56,84,56,0,-56,-84,-56];
function renderLearn(){
  const cid=S.active,c=C[cid],cur=curId(cid),en=enrolled(cid),p=progress(cid);
  $('#cswitch').innerHTML=LV.map(id=>`<button class="cs ${id===cid?'on':''}" style="--c:${C[id].c}" data-course="${id}"><i></i>${esc(C[id].t)}${!enrolled(id)?ico('i-lock',16):''}</button>`).join('');
  $('#gateBox').innerHTML=c.soon?`<div class="gate" style="--c:${c.c}"><div><b>Fluent Lugbara opens in month 10.</b><div class="note" style="margin:0">Units are being written and recorded by native speakers.</div></div><button class="btn" data-wait>${S.waitlist?'On the waitlist':'Join the waitlist'}</button></div>`
   :!en?`<div class="gate" style="--c:${c.c}"><div><b>Lesson 1 is a free preview.</b><div class="note" style="margin:0">Enrol to unlock all ${p.n} lessons, the final test and the certificate.</div></div><button class="btn" data-enrol="${cid}">Enrol, ${ugx(c.price)}</button></div>`:'';
  let n=0;
  $('#path').innerHTML=c.units.map((u,ui)=>{
    const ul=u.L.map((l,li)=>cid+':'+ui+'-'+li),allDone=ul.every(isDone);
    return `<div class="unit" style="background:${c.c}"><div><h2>Unit ${ui+1}: ${esc(u.t)}</h2><p>${esc(u.d)}</p></div>${!c.soon&&en&&!allDone?`<button class="btn" data-skip="${ui}">Skip this unit</button>`:''}</div><div class="trail">`+u.L.map((l,li)=>{
      const id=cid+':'+ui+'-'+li,dn=isDone(id),isCur=id===cur&&!c.soon,les={cid,ui,li},lock=c.soon||(!dn&&!isCur)||(!canPlay(les)),x=OFF[n++%8];
      return `<div style="transform:translateX(${x}px)"><button class="node ${lock?'lock':''} ${isCur&&!lock?'cur':''}" style="--c:${c.c}" data-lesson="${id}" aria-label="${esc(l[0])}${lock?' (locked)':''}">${isCur&&!lock?'<span class="bubble">Start</span>':''}<svg><use href="#${dn?'i-check':lock?'i-lock':'i-star'}"/></svg><span class="lbl">${esc(l[0])}</span></button></div><div class="gap"></div>`}).join('')+'</div>'}).join('')
    +(c.soon?'':`<div class="trail"><button class="node big ${p.dn===p.n?'':'lock'}" style="--c:${c.c}" data-final="${cid}" aria-label="Final test">${ico(certFor(cid)?'i-star':'i-cup',38)}<span class="lbl">${certFor(cid)?'View certificate':'Final test and certificate'}</span></button><div class="gap"></div><div class="gap"></div></div>`);
  const g=Math.min(S.today/30,1);$('#ringArc').setAttribute('stroke-dasharray',(g*163.4).toFixed(1)+' 999');$('#goalTxt').textContent=S.today+' / 30 XP today';
  const w=V[(d.getDate()*7+d.getMonth())%V.length];$('#wodL').textContent=show(w.l);$('#wodE').textContent=w.e+(w.n?'. '+w.n:'');
  $('#guestBox').innerHTML=S.user?`<h3>Hi ${esc(S.user.name.split(' ')[0])}</h3><p class="note" style="margin:0">Signed in as ${esc(S.user.email)}.</p><a class="link" href="#me">My courses and certificates</a>`:`<h3>Learning as a guest</h3><p class="note" style="margin:0">Sign in with Google to save your progress and earn certificates.</p><button class="btn wide" data-auth style="margin-top:12px">Sign in with Google</button>`;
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
  <div class="me"><div class="box"><h3>My courses</h3>${LV.map(id=>{const c=C[id],p=progress(id),en=enrolled(id);return `<div class="mc" style="--c:${c.c}"><span class="dot"></span><b>${esc(c.t)} <span class="note">${c.lvl}</span></b>${c.soon?`<span class="note" style="margin:0">${S.waitlist?'Waitlist':'Month 10'}</span>`:en?`<button class="link" data-go-learn="${id}">${p.dn?'Continue':'Start'}</button>`:`<button class="link" data-enrol="${id}">Enrol</button>`}<span></span>${en&&!c.soon?`<div class="prog"><i style="width:${p.dn/p.n*100}%"></i></div><span class="note" style="margin:0">${p.dn}/${p.n}</span>`:''}</div>`}).join('')}</div>
  <div class="box"><h3>Certificates</h3>${S.certs.length?S.certs.map(c=>`<div class="rc"><span><b>${esc(C[c.cid].t)}</b><br><span class="note">${esc(c.id)} · ${fmtDate(c.date)}</span></span><button class="link" data-cert="${esc(c.id)}">View</button></div>`).join(''):`<p class="note">Finish a course and pass its final test at 80% to earn your first certificate.</p><button class="link" data-demo-finish>Demo shortcut: mark Starter lessons complete</button>`}
  <h3 style="margin-top:18px">Verify a certificate</h3><form class="vform" id="fVerify"><input id="vid" placeholder="LL-2026-XXXXX" aria-label="Certificate ID"><button class="btn ghost">Check</button></form><div id="vres" class="note"></div></div>
  <div class="box"><h3>Payments</h3>${S.receipts.length?S.receipts.map(r=>`<div class="rc"><span><b>${esc(r.item)}</b><br><span class="note">${esc(r.net)} · ${esc(r.phone)} · ${fmtDate(r.date)} · Ref ${esc(r.ref)}</span></span><b>${ugx(r.amount)}</b></div>`).join(''):'<p class="note">No payments yet. Starter is free.</p>'}</div>
  <div class="box"><h3>Demo controls</h3><p class="note">Everything on this page is saved in this browser only.</p><button class="link" data-reset>Reset the whole demo</button></div></div>`;
}
function route(){
  const h=(location.hash||'#courses').slice(1);
  let v=['courses','learn','games','words','me'].includes(h)?h:h.startsWith('course-')&&C[h.slice(7)]?'course':'courses';
  if(v==='course')renderCourse(h.slice(7));
  document.querySelectorAll('.view').forEach(e=>e.classList.toggle('on',e.id==='v-'+v));
  document.querySelectorAll('.tabs a').forEach(a=>a.classList.toggle('on',a.dataset.v===v||(v==='course'&&a.dataset.v==='courses')));
  if(v==='me')renderMe();
  window.scrollTo(0,0);
}
function renderAll(){renderTop();renderCatalog();renderLearn();renderWords();renderGames();const h=location.hash.slice(1);if(h.startsWith('course-')&&C[h.slice(7)])renderCourse(h.slice(7));if(h==='me')renderMe()}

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
const sheet=$('#sheet'),shb=$('#shb');let payT=0,payA=0,co=null;
function openSheet(html,wide){shb.innerHTML=html;$('#sbox').classList.toggle('widebox',!!wide);sheet.classList.add('on');const f=shb.querySelector('input:not([type=radio]),.btn');f&&f.focus()}
function closeSheet(){sheet.classList.remove('on');clearInterval(payT);clearTimeout(payA)}
/* Sign in with Google, shared with Eltech Academy. "intent" is what to do once signed in
   (the page reloads after sign-in, so it is kept in sessionStorage): enrol:<course>, cert:<course> or wait. */
let gReady=false;
async function onGoogle(r){
  const st=$('#gstatus');if(st){st.className='note';st.textContent='Signing you in…'}
  const f=new FormData();f.append('credential',r.credential);
  try{const res=await (await post('../academy/api/auth.php',f)).json();
    if(res.ok)return location.reload();
    if(st){st.className='err';st.textContent=res.message||'Sign-in failed. Please try again.'}}
  catch(e){if(st){st.className='err';st.textContent='Sign-in failed. Please try again.'}}
}
function auth(intent,why){
  try{intent?sessionStorage.setItem('ll-after',intent):sessionStorage.removeItem('ll-after')}catch(e){}
  openSheet(`<h2>Sign in to Lugbara Learn</h2><p class="note">${esc(why||'Save your progress, enrol in courses and earn certificates.')}</p><div id="gbtn" style="margin:20px 0 8px;min-height:44px"></div><p id="gstatus" class="note" role="status" aria-live="polite"></p><p class="note">Use your Google account. It is the same sign-in as Eltech Academy, and we only use your name, email and photo. Your name appears on your certificates.</p>`);
  const box=$('#gbtn');
  if(!SV.clientId){box.innerHTML='<p class="err">Google sign-in is not set up yet.</p>';return}
  const render=()=>{
    if(!window.google||!google.accounts||!google.accounts.id)return false;
    if(!gReady){google.accounts.id.initialize({client_id:SV.clientId,callback:onGoogle});gReady=true}
    google.accounts.id.renderButton(box,{type:'standard',size:'large',theme:'filled_blue',text:'continue_with',shape:'pill',logo_alignment:'left'});
    return true;
  };
  if(!render()){box.innerHTML='<p class="note">Loading Google sign-in…</p>';let n=0;const t=setInterval(()=>{if(render()||++n>40){clearInterval(t);if(n>40)box.innerHTML='<p class="err">Google sign-in did not load. Check your connection and try again.</p>'}},250)}
}
function runIntent(){
  let i=null;try{i=sessionStorage.getItem('ll-after');sessionStorage.removeItem('ll-after')}catch(e){}
  if(!i||!S.user)return;
  const [what,cid]=i.split(':');
  if(what==='enrol'&&C[cid])checkout(cid);
  else if(what==='cert'&&C[cid]&&!certFor(cid))issueCert(cid);
  else if(what==='wait'){S.waitlist=true;save();renderAll();toast('You are on the Fluent Lugbara waitlist')}
}
function checkout(cid){
  if(!S.user)return auth('enrol:'+cid,'Sign in to enrol. It takes a few seconds.');
  const c=C[cid];co={cid,plan:'one'};
  openSheet(`<h2>Enrol in ${esc(c.t)}</h2><form id="fPay" novalidate>
  <div class="rad" role="radiogroup" aria-label="Plan"><label><input type="radio" name="plan" value="one" checked><span><b>${esc(c.t)}</b><br><span class="note" style="margin:0">One course, lifetime access</span></span><b>${ugx(c.price)}</b></label><label><input type="radio" name="plan" value="pass"><span><b>All-access pass</b><br><span class="note" style="margin:0">Every course for a year, Hard included when it opens</span></span><b>${ugx(PASS)}</b></label></div>
  <div class="field" style="margin-bottom:4px">Pay with</div>
  <div class="rad" role="radiogroup" aria-label="Network"><label><input type="radio" name="net" value="MTN MoMo"><span>MTN Mobile Money</span><span class="net mtn">MoMo</span></label><label><input type="radio" name="net" value="Airtel Money"><span>Airtel Money</span><span class="net air">Airtel</span></label></div>
  <label class="field">Mobile money number<div class="ph"><span>+256</span><input id="phone" inputmode="tel" autocomplete="tel-national" placeholder="772 123 456"></div><small id="phint">We will send a payment prompt to this phone.</small></label>
  <div class="err" id="err"></div><button class="btn wide" id="payBtn">Pay ${ugx(c.price)}</button></form><p class="note">Demo checkout: no money moves. In the live product a payment partner sends the prompt and confirms it.</p>`);
}
function payWait(amount,net,phone){
  let t=60;co.amount=amount;co.net=net;co.phone=phone.replace(/\D/g,'');
  openSheet(`<div class="wait"><svg class="phone" viewBox="0 0 120 200" aria-hidden="true"><rect x="10" y="4" width="100" height="192" rx="18" fill="var(--ink)"/><rect x="18" y="20" width="84" height="150" rx="6" fill="var(--bg)"/><rect x="26" y="60" width="68" height="62" rx="8" fill="${net==='MTN MoMo'?'#ffcb05':'#e40000'}" class="spin"/><text x="60" y="88" text-anchor="middle" font-size="11" font-weight="800" fill="${net==='MTN MoMo'?'#1a1a1a':'#fff'}">Enter PIN</text><text x="60" y="106" text-anchor="middle" font-size="13" font-weight="800" fill="${net==='MTN MoMo'?'#1a1a1a':'#fff'}">* * * *</text></svg><h2 style="margin:0">Check your phone</h2><p>Approve <b>${ugx(amount)}</b> to <b>LUGBARA LEARN</b> on <b>+256 ${esc(phone)}</b> with your ${esc(net)} PIN.</p><p class="note">Waiting for approval… <b id="cd">60</b>s</p><div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;margin-top:12px"><button class="btn" data-act="approve">I approved it</button><button class="btn ghost" data-act="cancel-pay">Cancel</button></div><p class="note">Demo: approves on its own after 5 seconds.</p></div>`);
  payT=setInterval(()=>{t--;const e=$('#cd');if(e)e.textContent=t;if(t<=0){clearInterval(payT);clearTimeout(payA);openSheet(`<h2>Payment timed out</h2><p>The prompt expired before it was approved. Nothing was charged.</p><button class="btn wide" data-act="retry-pay">Try again</button>`)}},1000);
  payA=setTimeout(()=>approve(amount,net,co.phone),5000);
}
function approve(amount,net,phone){
  clearInterval(payT);clearTimeout(payA);
  const c=C[co.cid],pass=co.plan==='pass',item=pass?'All-access pass (1 year)':c.t;
  const ref='MP'+Date.now().toString().slice(-8);
  if(pass){S.enrolled=[...new Set([...S.enrolled,'easy','medium','hard'])];S.waitlist=true}else if(!enrolled(co.cid))S.enrolled.push(co.cid);
  S.receipts.unshift({item,amount,net,phone:'+256 '+phone.replace(/\d(?=\d{3})/g,'•'),date:Date.now(),ref});save();renderAll();
  openSheet(`<div class="done" style="padding:0"><svg viewBox="0 0 120 90" style="width:120px" aria-hidden="true"><circle cx="60" cy="45" r="40" fill="var(--ok)"/><path d="m40 46 13 13 27-28" stroke="#fff" stroke-width="9" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg><h2 style="margin:8px 0 0">You are enrolled</h2></div><div class="rcpt"><div><span>Item</span><b>${esc(item)}</b></div><div><span>Amount</span><b>${ugx(amount)}</b></div><div><span>Paid with</span><b>${esc(net)}</b></div><div><span>Reference</span><b>${ref}</b></div><div><span>Date</span><b>${fmtDate(Date.now())}</b></div></div><p class="note">A receipt was sent to ${esc(S.user.email)}.</p><button class="btn wide" data-act="start-course">Start ${esc(c.soon?C.medium.t:c.t)}</button>`);
}
shb.addEventListener('input',e=>{
  if(e.target.id==='phone'){const v=e.target.value.replace(/\D/g,'').replace(/^0/,'').slice(0,9);e.target.value=v.replace(/(\d{3})(?=\d)/g,'$1 ');const p=v.slice(0,2),h=$('#phint');
    const net=['76','77','78','39'].includes(p)?'MTN MoMo':['70','74','75'].includes(p)?'Airtel Money':'';
    if(net){h.textContent='Looks like an '+(net==='MTN MoMo'?'MTN':'Airtel')+' number.';const r=shb.querySelector(`input[name=net][value="${net}"]`);if(r&&!shb.querySelector('input[name=net]:checked'))r.checked=true}else h.textContent='We will send a payment prompt to this phone.'}
  if(e.target.name==='plan'){co.plan=e.target.value;$('#payBtn').textContent='Pay '+ugx(co.plan==='pass'?PASS:C[co.cid].price)}
});
shb.addEventListener('submit',e=>{
  e.preventDefault();const f=e.target,err=$('#err');
  if(f.id==='fPay'){const net=(shb.querySelector('input[name=net]:checked')||{}).value,phone=$('#phone').value.replace(/\D/g,'');
    if(!net){err.textContent='Choose MTN Mobile Money or Airtel Money.';return}
    if(!/^7\d{8}$/.test(phone)){err.textContent='Enter a 9-digit Ugandan mobile number, e.g. 772 123 456.';return}
    payWait(co.plan==='pass'?PASS:C[co.cid].price,net,$('#phone').value)}
  else if(f.id==='fVerify'){}
});
sheet.addEventListener('click',e=>{
  if(e.target===sheet)return closeSheet();
  const a=e.target.closest('[data-act]');const cp=e.target.closest('[data-copy]');
  if(cp){navigator.clipboard?.writeText(cp.dataset.copy).then(()=>toast('Certificate ID copied'),()=>toast('Copy blocked here: '+cp.dataset.copy));return}
  if(!a)return;const act=a.dataset.act;
  if(act==='close')closeSheet();
  if(act==='approve')approve(co.amount,co.net,co.phone);
  if(act==='cancel-pay'||act==='retry-pay'){clearInterval(payT);clearTimeout(payA);checkout(co.cid)}
  if(act==='start-course'){closeSheet();goLearn(C[co.cid].soon?'medium':co.cid)}
});
document.addEventListener('keydown',e=>{if(e.key==='Escape'&&sheet.classList.contains('on'))closeSheet()});

/* ---------- lesson player ---------- */
let P=null;
const ov=$('#ov'),ob=$('#ob'),of=$('#of'),obtn=$('#obtn'),omsg=$('#omsg');
const guy=`<svg class="who" viewBox="0 0 76 84" aria-hidden="true"><ellipse cx="38" cy="80" rx="26" ry="4" fill="var(--line)"/><path d="M14 80q0-30 24-30t24 30z" fill="#0b6b62"/><circle cx="38" cy="30" r="18" fill="#7a4a24"/><path d="M20 26q2-16 18-16t18 16q-8-6-18-6t-18 6z" fill="#201a10"/><circle cx="32" cy="31" r="2.4" fill="#201a10"/><circle cx="44" cy="31" r="2.4" fill="#201a10"/><path d="M32 39q6 5 12 0" stroke="#201a10" stroke-width="2.4" fill="none" stroke-linecap="round"/><path d="M26 60l12 8 12-8" stroke="#ffb400" stroke-width="4" fill="none"/></svg>`;
function opts(w,n){const same=shuf(V.filter(x=>x.cat===w.cat&&x.id!==w.id&&x.e!==w.e));const rest=shuf(V.filter(x=>x.cat!==w.cat&&x.e!==w.e));return shuf([w,...same.concat(rest).slice(0,n-1)])}
function build(words,teach){
  const ws=shuf(words),q=[];
  ws.slice(0,4).forEach(w=>q.push({ty:'pick',w}));
  ws.slice(4,6).concat(ws.length<6?ws.slice(0,1):[]).forEach(w=>q.push({ty:'pickL',w}));
  shuf(words).slice(0,2).forEach(w=>q.push({ty:'type',w}));
  const body=shuf(q);
  if(words.length>=3)body.splice(Math.min(3,body.length),0,{ty:'match',ws:shuf(words).slice(0,5)});
  return teach?[{ty:'learn',ws:words.slice(0,8)},...body]:body;
}
function buildTest(words,n,ordered){const ws=(ordered?words:shuf(words)).slice(0,n),T=['pick','pickL','pick','type'];return ws.map((w,i)=>({ty:T[i%4],w}))}
function openPlayer(o){
  if(S.hearts<=0&&o.mode==='lesson'){S.hearts=5;save();renderTop();toast('Hearts refilled for the demo')}
  P=Object.assign({i:0,ok:0,miss:0,total:0,start:Date.now()},o);
  ov.classList.add('on');document.body.style.overflow='hidden';$('#oHeart').textContent=S.hearts;step();
}
function startLesson(id){
  const l=lessons(id.split(':')[0]).find(x=>x.id===id);if(!l)return;
  openPlayer({mode:'lesson',title:l.t,id:l.id,q:build(wordsFor(l.k),l.k.length>1&&!l.k.includes('|'))});
}
function close(){ov.classList.remove('on');document.body.style.overflow='';clearInterval(G.tick);P=null;renderAll()}
function setFoot(state,html,label,dis){of.className='ovf'+(state?' '+state:'');omsg.innerHTML=html||'';obtn.textContent=label;obtn.disabled=!!dis}
function step(){
  const q=P.q[P.i];$('#prog').style.width=(P.i/P.q.length*100)+'%';P.sel=null;P.phase='ask';
  if(q.ty==='learn'){ob.innerHTML=`<h2 class="kick">New words in ${esc(P.title)}</h2><div class="lcards">${q.ws.map(w=>`<div class="lc"><b>${esc(w.l.replace(/\//g,' / '))}</b>${esc(w.e)}${w.n?`<small>${esc(w.n)}</small>`:''}</div>`).join('')}</div>`;setFoot('','<span class="note">Read them through, then test yourself.</span>','Start',false);P.phase='learn';return}
  if(q.ty==='pick'||q.ty==='pickL'){
    const L=q.ty==='pick';q.o=q.o||opts(q.w,4);
    ob.innerHTML=`<h2 class="kick">${P.mode==='test'?esc(P.title)+': ':''}${L?'What does this mean?':'How do you say this in Lugbara?'}</h2><div class="say">${guy}<div class="sp" style="${L?'':'color:var(--ink)'}">${esc(L?show(q.w.l):q.w.e)}</div></div><div class="opts">${q.o.map((o,i)=>`<button class="opt" data-i="${i}"><kbd>${i+1}</kbd>${esc(L?o.e:show(o.l))}</button>`).join('')}</div>`;
    setFoot('','','Check',true);return}
  if(q.ty==='type'){
    ob.innerHTML=`<h2 class="kick">${P.mode==='test'?esc(P.title)+': ':''}Write this in Lugbara</h2><div class="say">${guy}<div class="sp" style="color:var(--ink)">${esc(q.w.e)}</div></div><textarea class="ans" id="ans" placeholder="Type in Lugbara" autocomplete="off" autocapitalize="off" spellcheck="false" aria-label="Your answer"></textarea><div class="keys"><button class="btn ghost" data-k="'" aria-label="Insert glottal mark">'</button></div><p class="note">Glottal letters such as 'b and 'd use an apostrophe. Capitals do not matter.</p>`;
    setFoot('','','Check',true);const a=$('#ans');a.addEventListener('input',()=>obtn.disabled=!a.value.trim());a.focus();return}
  if(q.ty==='match'){
    q.left=shuf(q.ws);q.right=shuf(q.ws);q.got=[];P.pickL=null;
    ob.innerHTML=`<h2 class="kick">Tap the matching pairs</h2><div class="mcols"><div>${q.left.map(w=>`<button class="opt" data-ml="${w.id}">${esc(show(w.l))}</button>`).join('')}</div><div>${q.right.map(w=>`<button class="opt" data-mr="${w.id}">${esc(w.e)}</button>`).join('')}</div></div>`;
    setFoot('','<span class="note">Pick a Lugbara word, then its meaning.</span>','Check',true);
  }
}
function judge(ok,q){
  P.phase='fb';P.total++;
  const right=q.ty==='pick'?q.w.e:q.w.l.replace(/\//g,' / ');
  if(ok){P.ok++;setFoot('ok',`<h3>${['Nice!','Correct!','Awa’difo, well done!','Great job!'][P.total%4]}</h3>${q.w.n?`<p>${esc(q.w.n)}</p>`:''}`,'Continue')}
  else{P.miss++;
    if(P.mode==='lesson'){S.hearts=Math.max(0,S.hearts-1);$('#oHeart').textContent=S.hearts;P.q.push(q)}
    setFoot('bad',`<h3>Not quite</h3><p>Correct answer: ${esc(right)}</p>`,'Got it')}
}
function check(){
  const q=P.q[P.i];
  if(q.ty==='pick'||q.ty==='pickL'){const ok=q.o[P.sel].id===q.w.id||q.o[P.sel].e===q.w.e;
    ob.querySelectorAll('.opt').forEach((b,i)=>{b.disabled=true;if(q.o[i].id===q.w.id)b.classList.add('good');else if(i===P.sel)b.classList.add('wrong')});judge(ok,q)}
  else if(q.ty==='type'){const v=norm($('#ans').value);$('#ans').disabled=true;judge(q.w.l.split('/').some(a=>norm(a)===v),q)}
}
function next(){
  if(P.phase==='learn'){P.i++;return step()}
  if(P.mode==='lesson'&&S.hearts<=0)return outOfHearts();
  P.i++;if(P.i>=P.q.length)return finish();step();
}
function outOfHearts(){
  ob.innerHTML=`<div class="done"><svg viewBox="0 0 200 140" aria-hidden="true"><path d="M100 128s-60-38-60-80a32 32 0 0 1 60-16 32 32 0 0 1 60 16c0 42-60 80-60 80z" fill="var(--lock)"/></svg><h2>Out of hearts</h2><p>Practise an old lesson to earn hearts back, or wait four hours. In this demo you can refill now.</p></div>`;
  setFoot('','','Refill and keep going',false);P.phase='refill';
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
  P.endAct=(!S.user&&P.mode==='lesson'&&S.done.easy.length>=3)?()=>auth(null,'Nice work! Sign in with Google so you do not lose your progress.'):null;
  ob.innerHTML=`<div class="done">${scene(tick)}<h2>${P.miss===0?'Perfect!':P.mode==='game'?'Round over!':'Lesson complete!'}</h2><p>${esc(P.title)}</p><div class="stats"><div class="stat"><b style="color:#d98f00">+${gain}</b><span>XP earned</span></div><div class="stat"><b style="color:var(--ok)">${acc}%</b><span>Accuracy</span></div><div class="stat"><b style="color:#0b6b62">${Math.floor(secs/60)}:${String(secs%60).padStart(2,'0')}</b><span>Time</span></div></div></div>`;
  setFoot('','','Continue',false);
}
obtn.addEventListener('click',e=>{
  if(!P)return;
  if(P.phase==='rush'){P.phase='x';return P.stop()}
  if(P.phase==='end'){const a=P.endAct;close();return a&&a()}
  if(P.phase==='refill'){S.hearts=5;save();$('#oHeart').textContent=5;P.phase='fb';P.i++;if(P.i>=P.q.length)return finish();return step()}
  if(P.phase==='fb'||P.phase==='learn')return next();
  check();
});
ob.addEventListener('click',e=>{
  const go=e.target.closest('[data-go]');if(go&&P&&P.goes){const f=P.goes[go.dataset.go];close();f&&f();return}
  const k=e.target.closest('[data-k]');if(k){const a=$('#ans');const s=a.selectionStart;a.value=a.value.slice(0,s)+k.dataset.k+a.value.slice(a.selectionEnd);a.focus();a.selectionStart=a.selectionEnd=s+1;obtn.disabled=!a.value.trim();return}
  if(!P||P.phase!=='ask')return;const q=P.q[P.i];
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
    const msg=['Start at the beginning of Lugbara Starter. You will move fast through what you know.','You know the basics. Skip the first two Starter units and pick up at Family.','You are ready for Everyday Lugbara. We have marked the Starter lessons as done.'][lvl];
    return{html:`<div class="done">${scene(`<text x="130" y="88" text-anchor="middle" font-family="Baloo 2" font-weight="800" font-size="30" fill="#d2471f">${ok}/${n}</text>`)}<h2>Your level: ${['Easy','Easy +','Medium'][lvl]}</h2><p>${msg}</p><div class="lvls">${bars}</div><div class="acts">${lvl===2&&!enrolled('medium')?'<button class="btn" data-go="medium">Enrol in Everyday Lugbara</button>':''}<button class="btn ${lvl===2&&!enrolled('medium')?'ghost':''}" data-go="go">${lvl===2?'Go to my trail':'Start learning'}</button></div></div>`,label:'Close',
      goes:{go:()=>applyPlace(lvl,true),medium:()=>{applyPlace(lvl,false);checkout('medium')}}}}});
}
function applyPlace(lvl,nav){
  const L=lessons('easy');
  if(lvl===1)L.filter(l=>l.ui<2).forEach(l=>{if(!isDone(l.id))S.done.easy.push(l.id)});
  if(lvl===2)L.forEach(l=>{if(!isDone(l.id))S.done.easy.push(l.id)});
  S.active=lvl===2&&enrolled('medium')?'medium':'easy';save();renderAll();if(nav)location.hash='#learn';
}
function skipUnit(cid,ui){
  const u=C[cid].units[ui],words=wordsFor(u.L.map(l=>l[1]).filter(Boolean).join('|'));
  openPlayer({mode:'test',title:'Skip '+u.t,q:buildTest(words,6),onDone:(ok,n)=>{
    const pass=ok>=5;
    if(pass){u.L.forEach((l,li)=>{const id=cid+':'+ui+'-'+li;if(!isDone(id))S.done[cid].push(id)});S.xp+=5;S.today+=5;save()}
    return{html:`<div class="done">${scene(pass?tick:'')}<h2>${pass?'Unit skipped!':'Not this time'}</h2><p>${ok} of ${n} correct. ${pass?`Unit ${ui+1}: ${esc(u.t)} is marked as done.`:'You need 5 of 6 to skip. Take the lessons and try again any time.'}</p></div>`,label:'Back to the trail'}}});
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
function openPlayerGame(title){P=Object.assign({i:0,ok:0,miss:0,total:0,start:Date.now(),mode:'game',title,q:[],gain:0});ov.classList.add('on');document.body.style.overflow='hidden';$('#oHeart').textContent=S.hearts;$('#prog').style.width='0'}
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
  const t=e.target.closest('[data-open],[data-enrol],[data-go-learn],[data-course],[data-lesson],[data-skip],[data-final],[data-auth],[data-wait],[data-cert],[data-signout],[data-reset],[data-demo-finish]');
  if(!t||ov.contains(t)||sheet.contains(t))return;
  const ds=t.dataset;
  if('open' in ds)location.hash='#course-'+ds.open;
  else if('enrol' in ds)checkout(ds.enrol);
  else if('goLearn' in ds)goLearn(ds.goLearn);
  else if('course' in ds){S.active=ds.course;save();renderLearn()}
  else if('lesson' in ds){const cid=ds.lesson.split(':')[0],l=lessons(cid).find(x=>x.id===ds.lesson);
    if(C[cid].soon)return toast('This course opens in month 10');
    if(!canPlay(l))return checkout(cid);
    if(!isDone(l.id)&&l.id!==curId(cid)&&!(l.ui===0&&l.li===0))return toast('Finish the earlier lessons first, or skip the unit with a quick test');
    startLesson(l.id)}
  else if('skip' in ds)skipUnit(S.active,+ds.skip);
  else if('final' in ds){const c=certFor(ds.final);if(c)return showCert(c.id);const p=progress(ds.final);if(p.dn<p.n)return toast(`Finish all ${p.n} lessons to unlock the final test (${p.dn} done)`);finalTest(ds.final)}
  else if('auth' in ds)auth();
  else if('wait' in ds){if(!S.user)return auth('wait','Sign in to join the waitlist.');S.waitlist=true;save();renderAll();toast('You are on the waitlist. We will email '+S.user.email)}
  else if('cert' in ds)showCert(ds.cert);
  else if('signout' in ds){const f=new FormData();post('../academy/api/logout.php',f).catch(()=>{}).finally(()=>{location.hash='#courses';location.reload()})}
  else if('reset' in ds){S=DEF();save();renderAll();location.hash='#courses';toast('Demo reset')}
  else if('demoFinish' in ds){lessons('easy').forEach(l=>{if(!isDone(l.id))S.done.easy.push(l.id)});save();renderAll();goLearn('easy');toast('Starter lessons marked done. Take the final test at the end of the trail.')}
});
document.addEventListener('submit',e=>{if(e.target.id==='fVerify'){e.preventDefault();const v=$('#vid').value.trim().toUpperCase(),c=S.certs.find(x=>x.id===v);$('#vres').innerHTML=c?`<b style="color:var(--ok)">Valid.</b> ${esc(c.name)}, ${esc(C[c.cid].t)} (${C[c.cid].lvl}), issued ${fmtDate(c.date)}.`:v?`<b style="color:var(--bad)">Not found.</b> Check the ID and try again.`:''}});
$('#acct').addEventListener('click',()=>{S.user?location.hash='#me':auth()});
$('#heroPlace').addEventListener('click',placement);
$('#heroStart').addEventListener('click',e=>{e.preventDefault();goLearn('easy')});
$('#certPreview').addEventListener('click',()=>openSheet(`<h2>Sample certificate</h2><div style="margin:16px 0">${certHTML({name:S.user?S.user.name:'Achaa Grace',cid:'medium',id:'LL-2026-SAMPL',date:Date.now()},true)}</div><p class="note">Yours carries your own name and a unique ID that anyone can check on the verify page.</p>`,true));
$('#chips').addEventListener('click',e=>{const c=e.target.closest('[data-c]');if(c){cat=c.dataset.c;renderWords()}});
$('#q').addEventListener('input',renderWords);
$('#practiseSet').addEventListener('click',()=>{const l=$('#practiseSet')._list;openPlayer({mode:'lesson',title:cat==='All'?'Word bank practice':cat+' practice',id:null,q:build(shuf(l).slice(0,8),false)})});
$('#goMem').addEventListener('click',memory);$('#goRush').addEventListener('click',rush);
window.addEventListener('hashchange',route);
renderAll();route();runIntent();
}
</script>
</body></html>
