<?php require __DIR__.'/lib.php'; header('Cache-Control: no-store'); ?>
<!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>fragnest</title>
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Crect width='100' height='100' fill='black'/%3E%3Cpath d='M22 90V45Q22 20 50 8Q78 20 78 45V90Z' fill='none' stroke='white' stroke-width='5'/%3E%3C/svg%3E">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Pirata+One&family=Cormorant+Garamond:ital,wght@0,500;0,700;1,500&display=swap" rel="stylesheet">
<script>document.documentElement.classList.add("js")</script>
<style>
:root{
  --bg:#000; --fg:#f2f2f2; --mute:#8f8f8f; --line:#3b3b3b;
  --display:"Pirata One","UnifrakturCook","Old English Text MT",Georgia,serif;
  --body:"Cormorant Garamond",Georgia,"Times New Roman",serif;
  color-scheme:dark;
}
*{box-sizing:border-box}
html{background:var(--bg);scroll-behavior:smooth;scroll-padding-top:5rem}
@media(prefers-reduced-motion:reduce){html{scroll-behavior:auto}}
body{margin:0;color:var(--fg);background:var(--bg);font:500 1.2rem/1.6 var(--body);padding-bottom:6rem}
a{color:var(--fg);text-underline-offset:.25em}
:focus-visible{outline:2px solid var(--fg);outline-offset:3px}
h2{font:400 2.4rem/1.1 var(--display);margin:0 0 1.2rem;letter-spacing:.01em}
.wrap{max-width:52rem;margin:0 auto;padding:0 1.25rem}
section{padding:3.5rem 0;border-top:1px solid var(--line)}
p{margin:.4rem 0}
.mute{color:var(--mute)}

/* menü */
header{position:sticky;top:0;z-index:20;background:var(--bg);border-bottom:1px solid var(--line)}
nav{max-width:52rem;margin:0 auto;padding:.7rem 1.25rem;display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap}
.logo{font:400 1.8rem var(--display);text-decoration:none}
nav ul{display:flex;gap:1.4rem;list-style:none;margin:0;padding:0;flex-wrap:wrap}
nav ul a{text-decoration:none;border-bottom:1px solid transparent}
nav ul a:hover{border-color:var(--fg)}

/* kemer (sayfanın akılda kalan tek öğesi) */
.hero{padding:3rem 0 4rem;display:flex;justify-content:center}
.arch{position:relative;width:min(100%,26rem);aspect-ratio:4/5.4;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;padding:4rem 2rem 2rem}
.arch svg{position:absolute;inset:0;width:100%;height:100%}
.arch svg path{fill:none;stroke:var(--fg);vector-effect:non-scaling-stroke}
.arch h1{position:relative;font:400 clamp(3.6rem,15vw,5.6rem)/.95 var(--display);margin:0}
.arch .tag{position:relative;color:var(--mute);font-style:italic;margin:1rem 0 1.6rem}
.arch .live{position:relative;font-size:1.1rem;border-top:1px solid var(--line);padding-top:1rem;min-width:70%}

/* durum işaretleri: renk yerine şekil */
.mk{display:inline-block;width:.8rem;height:.8rem;border-radius:50%;border:2px solid var(--fg);vertical-align:baseline;margin-right:.55rem}
.up{background:var(--fg)}
.down{background:transparent;position:relative}
.down::after{content:"";position:absolute;left:-2px;right:-2px;top:50%;border-top:2px solid var(--fg);transform:rotate(-45deg)}
.unk{background:repeating-linear-gradient(45deg,var(--fg) 0 2px,transparent 2px 4px)}

/* sunucu listesi */
.rows{border-top:1px solid var(--fg)}
.row{display:grid;grid-template-columns:1fr auto;gap:.2rem 1rem;padding:1rem 0;border-bottom:1px solid var(--line)}
.row .n{font:400 1.7rem/1.2 var(--display)}
.row .st{text-align:right;align-self:center}
.row .a{grid-column:1/3;display:flex;gap:.8rem;align-items:center;flex-wrap:wrap}
code{font:1rem ui-monospace,Consolas,monospace;border:1px solid var(--line);padding:.05rem .5rem}
button{font:500 1rem var(--body);color:var(--fg);background:transparent;border:1px solid var(--fg);padding:.1rem .9rem;cursor:pointer}
button:hover{background:var(--fg);color:var(--bg)}

/* minecraft */
.mc{display:grid;grid-template-columns:repeat(auto-fit,minmax(10rem,1fr));gap:0;border:1px solid var(--fg)}
.mc div{padding:1.2rem 1rem;border-right:1px solid var(--line)}
.mc div:last-child{border-right:0}
.mc b{display:block;font:400 2.6rem/1 var(--display);margin-bottom:.3rem}
.names{margin-top:1rem}

/* radyo dock */
#dock{position:fixed;left:0;right:0;bottom:0;z-index:30;background:var(--bg);border-top:1px solid var(--fg)}
#dock .bar{max-width:52rem;margin:0 auto;padding:.6rem 1.25rem;display:flex;align-items:center;justify-content:space-between;gap:1rem}
#panel{max-width:52rem;margin:0 auto;padding:0 1.25rem .8rem}
.np{flex:1;min-width:0;display:flex;flex-direction:column;line-height:1.25}.np span{white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.vol{display:flex;align-items:center;gap:.5rem}.vol input{width:6rem;accent-color:#fff}@media(max-width:34rem){.vol{display:none}}
#panel iframe{display:block;width:100%;height:152px;border:0;background:transparent;color-scheme:light}
.pane{border:1px solid var(--fg);background:#000;overflow:hidden;animation:pane-in .6s ease both}
@keyframes pane-in{from{opacity:0;filter:blur(10px)}to{opacity:1;filter:blur(0)}}
*{border-radius:0}
.mk{border-radius:50%}
/* hareket: bulanıklıktan netleşme */
.js .reveal{opacity:0;filter:blur(12px);transform:translateY(16px);transition:opacity 1s ease,filter 1s ease,transform 1s cubic-bezier(.2,.7,.2,1)}
.js .reveal.in{opacity:1;filter:blur(0);transform:none}
.arch{animation:arch-in 1.6s cubic-bezier(.2,.7,.2,1) both}
@keyframes arch-in{from{opacity:0;filter:blur(16px);transform:scale(.96)}to{opacity:1;filter:blur(0);transform:none}}
button,nav ul a,.logo,.row,code{transition:background .3s ease,color .3s ease,border-color .3s ease}
.row:hover{background:#0e0e0e}
@media(prefers-reduced-motion:reduce){.js .reveal,.arch,.pane{animation:none;transition:none;opacity:1;filter:none;transform:none}}
#bar{height:3px;background:var(--line);margin:.8rem 0 .4rem}#barFill{display:block;height:100%;width:0;background:var(--fg)}
.links{display:flex;gap:1.6rem;flex-wrap:wrap}
footer{padding:2rem 0;color:var(--mute);border-top:1px solid var(--line);font-size:1rem}
@media(max-width:34rem){h2{font-size:2rem}.row .st{text-align:left;grid-column:1/3}}
</style>
</head>
<body>
<header>
  <nav aria-label="Ana menü">
    <a class="logo" href="#top">fragnest</a>
    <ul>
      <li><a href="#sunucular">Sunucular</a></li>
      <li><a href="#minecraft">Minecraft</a></li>
      <li><a href="#radyo">Radyo</a></li>
      <li><a href="#baglantilar">Bağlantılar</a></li>
    </ul>
  </nav>
</header>

<main id="top">
  <div class="wrap">
    <div class="hero">
      <div class="arch">
        <svg viewBox="0 0 400 540" preserveAspectRatio="none" aria-hidden="true">
          <path d="M4 536V200Q4 70 200 4Q396 70 396 200V536Z"/>
          <path d="M18 536V204Q18 84 200 24Q382 84 382 204V536Z" opacity=".45"/>
        </svg>
        <h1>fragnest</h1>
        <p class="tag">Karanlıkta toplanan küçük bir topluluk.</p>
        <p class="live" id="heroLive">Durum aranıyor…</p>
      </div>
    </div>

    <section id="sunucular">
      <h2>Sunucular</h2>
      <div class="rows" id="rows"></div>
    </section>

    <section id="minecraft">
      <h2>Minecraft</h2>
      <div class="mc">
        <div><b id="mcPlayers">–</b>oyuncu</div>
        <div><b id="mcVersion">–</b>sürüm</div>
        <div><b id="mcState">–</b>durum</div>
      </div>
      <p class="names mute" id="mcNames"></p>
    </section>

    <section id="radyo">
      <h2>Radyo</h2>
      <p id="radioText"></p>
      <p><button type="button" id="openRadio">Dinle</button></p>
      <p id="radioNow"></p>
      <div id="bar"><i id="barFill"></i></div>
      <p class="mute" id="radioNext"></p>
    </section>

    <section id="baglantilar">
      <h2>Bağlantılar</h2>
      <div class="links" id="links"></div>
    </section>

    <footer>Durum bilgisi her 30 saniyede bir yenilenir.</footer>
  </div>
</main>

<div id="dock">
  <div class="bar">
    <button type="button" id="play" aria-label="Radyoyu başlat">Dinle</button>
    <div class="np"><span id="npTitle">Radyo hazırlanıyor…</span><span class="mute" id="npSub"></span></div>
    <label class="vol">Ses <input type="range" id="vol" min="0" max="1" step="0.05" value="0.6"></label>
  </div>
  <audio id="au" preload="auto"></audio>
</div>

<script>
/* Ayarlar admin panelinden (admin.php) yönetilir */
const CONFIG = <?= json_encode(safe_config(), JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP) ?>;

const $ = id => document.getElementById(id);
const mark = s => `<span class="mk ${s === 1 ? "up" : s === 0 ? "down" : "unk"}"></span>`;
const label = s => s === 1 ? "çevrimiçi" : s === 0 ? "çevrimdışı" : "bilinmiyor";

/* sunucu satırları */
CONFIG.servers.forEach((s, i) => {
  const r = document.createElement("div");
  r.className = "row";
  r.innerHTML = `<div><span class="n"></span> <span class="mute"></span></div>
    <div class="st" id="st${i}">${mark(null)}kontrol ediliyor</div>
    <div class="a"><code></code><button type="button">Kopyala</button></div>`;
  r.querySelector(".n").textContent = s.name;
  r.querySelector(".mute").textContent = s.note;
  r.querySelector("code").textContent = s.addr;
  const b = r.querySelector("button");
  b.onclick = async () => {
    try { await navigator.clipboard.writeText(s.addr); b.textContent = "Kopyalandı"; }
    catch { b.textContent = "Kopyalanamadı"; }
    setTimeout(() => b.textContent = "Kopyala", 1500);
  };
  $("rows").appendChild(r);
});

CONFIG.links.forEach(l => {
  const a = document.createElement("a");
  a.href = l.href; a.textContent = l.label; a.rel = "noopener";
  $("links").appendChild(a);
});

/* Uptime Kuma durumları */
const kuma = {};
async function loadKuma() {
  try {
    const r = await fetch(CONFIG.statusApi, { cache: "no-store" });
    if (!r.ok) throw 0;
    const d = await r.json();
    CONFIG.servers.forEach((s, i) => {
      const b = d.heartbeatList?.[String(s.monitorId)];
      const last = b && b[b.length - 1];
      const st = last ? last.status : null;
      kuma[s.monitorId] = st;
      $("st" + i).innerHTML = mark(st) + label(st) + (st === 1 && last.ping != null ? ` · ${last.ping} ms` : "");
    });
  } catch {
    CONFIG.servers.forEach((_, i) => $("st" + i).innerHTML = mark(null) + "bilinmiyor");
  }
}

/* Minecraft: durum Kuma'dan, oyuncu ve sürüm bilgisi herkese açık sorgu servislerinden */
async function mcQuery() {
  const a = CONFIG.minecraft.addr;
  try {
    const j = await (await fetch("/mc.php", { cache: "no-store" })).json();
    if (j.online && Date.now() / 1000 - j.time < 180) return { p: j.players.online, max: j.players.max, ver: j.version, names: j.players.list || [] };
  } catch {}
  try {
    const j = await (await fetch(`https://api.mcsrvstat.us/3/${a}`, { cache: "no-store" })).json();
    if (j.online) return { p: j.players?.online ?? 0, max: j.players?.max ?? null, ver: j.version || null, names: (j.players?.list || []).map(x => x.name) };
  } catch {}
  try {
    const j = await (await fetch(`https://api.mcstatus.io/v2/status/java/${a}`, { cache: "no-store" })).json();
    if (j.online) return { p: j.players?.online ?? 0, max: j.players?.max ?? null, ver: j.version?.name_clean || null, names: (j.players?.list || []).map(x => x.name_clean) };
  } catch {}
  return null;
}
async function loadMc() {
  const q = await mcQuery();
  const k = kuma[CONFIG.minecraft.monitorId];
  const on = k === 1 ? true : k === 0 ? false : (q ? true : null);
  $("mcPlayers").textContent = q ? (q.max ? `${q.p} / ${q.max}` : q.p) : "?";
  $("mcVersion").textContent = q?.ver || "?";
  $("mcState").textContent = on === true ? "açık" : on === false ? "kapalı" : "?";
  $("mcNames").textContent = q ? (q.names.length ? "Şu an oyunda: " + q.names.join(", ") : (q.p === 0 ? "Şu an kimse yok." : ""))
    : (on ? "Sunucu açık ama oyuncu bilgisi dışarıdan sorgulanamadı." : "");
  $("heroLive").innerHTML = mark(on === true ? 1 : on === false ? 0 : null) +
    (on === true ? (q ? `Minecraft açık · ${q.p} oyuncu` : "Minecraft açık") : on === false ? "Minecraft kapalı" : "Durum alınamadı");
}

async function refresh() { await loadKuma(); await loadMc(); }
refresh(); setInterval(refresh, 30000);

const io = "IntersectionObserver" in window ? new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting) { e.target.classList.add("in"); io.unobserve(e.target); } }), { threshold: .12 }) : null;
document.querySelectorAll("section").forEach(el => { el.classList.add("reveal"); io ? io.observe(el) : el.classList.add("in"); });
$("radioText").textContent = CONFIG.radio.text;

/* Radyo: parça sırası günlük döngüye göre karıştırılır, konum saate göre hesaplanır.
   Herkes aynı anda aynı şarkının aynı saniyesini dinler. Ziyaretçi sadece "Dinle"ye basar. */
const R = { list: [], total: 0, on: false };
const au = $("au");
const rng = seed => () => { seed |= 0; seed = seed + 0x6D2B79F5 | 0; let t = Math.imul(seed ^ seed >>> 15, 1 | seed); t = t + Math.imul(t ^ t >>> 7, 61 | t) ^ t; return ((t ^ t >>> 14) >>> 0) / 4294967296; };
function order(cycle) {
  const a = R.list.slice(), r = rng(cycle + 7919);
  for (let i = a.length - 1; i > 0; i--) { const j = Math.floor(r() * (i + 1)); [a[i], a[j]] = [a[j], a[i]]; }
  return a;
}
function nowPlaying() {
  const sec = Date.now() / 1000, cycle = Math.floor(sec / R.total), o = order(cycle);
  let t = sec - cycle * R.total;
  for (let i = 0; i < o.length; i++) {
    if (t < o[i].duration || i === o.length - 1) return { tr: o[i], off: Math.min(t, o[i].duration), next: o[i + 1] || order(cycle + 1)[0] };
    t -= o[i].duration;
  }
}
function tune() {
  const { tr, off } = nowPlaying();
  au.src = CONFIG.radio.base + encodeURIComponent(tr.file);
  au.onloadedmetadata = () => { try { au.currentTime = off; } catch {} if (R.on) au.play().catch(() => setPlay(false)); };
  $("npTitle").textContent = tr.title;
  $("npSub").textContent = "canlı yayın";
  $("radioNow").textContent = "Şu an çalıyor: " + tr.title;
}
function setPlay(on) { R.on = on; $("play").textContent = on ? "Durdur" : "Dinle"; $("openRadio").textContent = on ? "Durdur" : "Dinle"; }
function togglePlay() {
  if (!R.list.length) return;
  if (R.on) { au.pause(); setPlay(false); }
  else { setPlay(true); tune(); }   // her başlatışta canlı konuma atlar
}
au.onended = () => { if (R.on) tune(); };
au.onerror = () => { if (R.on) setTimeout(tune, 3000); };
$("play").onclick = togglePlay; $("openRadio").onclick = togglePlay;
try { const v = localStorage.getItem("fn-vol"); if (v !== null) $("vol").value = v; } catch {}
au.volume = +$("vol").value;
$("vol").oninput = e => { au.volume = +e.target.value; try { localStorage.setItem("fn-vol", e.target.value); } catch {} };
(async () => {
  try {
    const l = await (await fetch(CONFIG.radio.playlistUrl, { cache: "no-store" })).json();
    R.list = l.filter(x => x.duration > 0);
    R.total = R.list.reduce((a, x) => a + x.duration, 0);
    if (!R.list.length) throw 0;
    $("npTitle").textContent = CONFIG.radio.title; $("npSub").textContent = "başlatmak için Dinle";
    const tick = () => { const { tr, off, next } = nowPlaying();
      $("barFill").style.width = (off / tr.duration * 100) + "%";
      $("radioNow").textContent = "Yayında: " + tr.title;
      $("radioNext").textContent = "Sıradaki: " + next.title; };
    tick(); setInterval(tick, 1000);
  } catch {
    $("npTitle").textContent = "Radyo şu an kapalı"; $("radioNow").textContent = "Henüz şarkı eklenmemiş."; $("play").disabled = true; $("openRadio").disabled = true;
  }
})();
</script>
</body>
</html>
