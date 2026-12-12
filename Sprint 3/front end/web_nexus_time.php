<?php
// ===== Endpoint lacak pesanan (publik) =====
// Dipanggil dari halaman ini sendiri: index_nexus_time.php?a=cek_pesanan
// Pesanan hanya tampil jika nomor pesanan DAN nomor HP cocok.
if (($_GET["a"] ?? "") === "cek_pesanan" && $_SERVER["REQUEST_METHOD"] === "POST") {
    require_once __DIR__ . "/config.php";
    header("Content-Type: application/json; charset=utf-8");

    $balas = function ($data, $kode = 200) {
        http_response_code($kode);
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    };

    $input = json_decode(file_get_contents("php://input"), true) ?? [];
    $id    = trim($input["id"] ?? "");
    $telp  = trim($input["phone"] ?? "");

    // samakan format nomor: hanya angka, awalan 62 -> 0
    $norm = function ($n) {
        $n = preg_replace("/\D/", "", $n);
        return preg_replace("/^62/", "0", $n);
    };

    if ($id === "" || $telp === "") {
        $balas(["error" => "Nomor pesanan dan nomor WhatsApp wajib diisi."], 400);
    }

    try {
        $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
        $stmt->execute([$id]);
        $o = $stmt->fetch();
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $balas(["error" => "Terjadi kesalahan di server."], 500);
    }

    if (!$o || $norm($o["phone"]) !== $norm($telp)) {
        sleep(1); // memperlambat tebak-tebakan
        $balas(["error" => "Pesanan tidak ditemukan. Periksa nomor pesanan dan nomor WhatsApp."], 404);
    }

    $balas([
        "id"             => $o["id"],
        "date"           => $o["date"],
        "items"          => json_decode($o["items"], true) ?: [],
        "total"          => $o["total"],
        "payment_method" => $o["payment_method"] ?? null,
        "status"         => $o["status"]
    ]);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>NEXUS TIME - Toko Jam Online</title>

<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">

<style>
:root {
    --bg:#faf7f2;
    --ink:#1b1b1f;
    --mute:#777;
    --gold:#b8924a;
    --line:#e8e1d5;
    --card:#fff;
}

* { box-sizing:border-box; }

body {
    margin:0;
    background:var(--bg);
    color:var(--ink);
    font:15px Inter,sans-serif;
}

header {
    display:flex; align-items:center; gap:24px; padding:16px 6%;
    border-bottom:1px solid var(--line); position:sticky; top:0;
    background:rgba(250,247,242,.94); backdrop-filter:blur(14px); z-index:5;
    box-shadow:0 5px 22px rgba(30,25,16,.04);
}

.logo {
    font:700 27px "Cormorant Garamond",serif;
    letter-spacing:4px;
}

.logo span { color:var(--gold); }

header button { margin-left:auto; }

button {
    cursor:pointer;
    border:0;
    border-radius:7px;
    padding:10px 16px;
    background:var(--gold);
    color:white;
    font:inherit;
}

button:disabled {
    opacity:.4;
    cursor:not-allowed;
}

main { max-width:1250px; margin:auto; padding:25px; }
.nav-links { display:flex; gap:8px; flex-wrap:wrap; margin-left:20px; }
.nav-links button { background:transparent; color:var(--ink); border:1px solid transparent; padding:9px 13px; }
.nav-links button:hover, .nav-links button.active { background:#efe5d3; color:#795b28; border-color:#e5d4b3; }
.hero { position:relative; overflow:hidden; border-radius:22px; background:linear-gradient(115deg,#17181c 0%,#29251e 55%,#72552d 100%); color:white; text-align:left; padding:72px clamp(25px,7vw,85px); margin:25px 0 38px; box-shadow:0 20px 45px rgba(32,25,15,.15); }
.hero:after { content:'✦'; position:absolute; right:9%; top:2%; font-size:clamp(100px,20vw,230px); color:rgba(255,255,255,.07); }
.hero p { color:#ded8cd; max-width:510px; line-height:1.8; }
.hero h1 { line-height:.98; max-width:700px; }
.hero .hero-cta { margin-top:18px; background:#c6a15f; color:#17181c; font-weight:700; }
.section-head { display:flex; align-items:end; justify-content:space-between; gap:16px; margin:34px 0 16px; }
.section-head h2 { margin:0; font:700 34px 'Cormorant Garamond',serif; }
.section-head p { color:var(--mute); margin:4px 0 0; font-size:13px; }
.quick-cats { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:14px; margin:22px 0 35px; }
.quick-cat { border:1px solid var(--line); border-radius:14px; background:linear-gradient(135deg,#fff,#f1e8d9); padding:20px; text-align:left; color:var(--ink); }
.quick-cat b { display:block; font:700 25px 'Cormorant Garamond',serif; }
.quick-cat span { color:var(--mute); font-size:12px; }
.quick-cat:hover { border-color:var(--gold); background:#f4ead8; }

.hero small { color:#d7b775; letter-spacing:4px; font-size:11px; }
.hero h1 { font:600 clamp(42px,6vw,72px) "Cormorant Garamond",serif; margin:15px 0; }
.hero p { color:#ded8cd; }

.bar { display:grid; grid-template-columns:minmax(220px,2fr) repeat(3,minmax(150px,1fr)); gap:10px; margin:18px 0 24px; padding:15px; background:white; border:1px solid var(--line); border-radius:14px; box-shadow:0 8px 24px rgba(35,28,16,.04); }
.bar input:focus, .bar select:focus { outline:2px solid #d8bd87; border-color:var(--gold); }
.result-count { color:var(--mute); font-size:12px; margin:-10px 0 16px; }

input, textarea, select {
    padding:11px;
    border:1px solid var(--line);
    border-radius:7px;
    width:100%;
    font:inherit;
}

.grid {
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
    gap:20px;
}

.card { background:var(--card); border:1px solid var(--line); border-radius:15px; overflow:hidden; box-shadow:0 8px 24px rgba(35,28,16,.045); }
.card .pic { min-height:215px; display:flex; align-items:center; justify-content:center; background:radial-gradient(circle at 50% 30%,#fff 0,#f1e9dc 70%); }
.card .info { padding:19px; }
.card .price { font-size:17px; color:#80602b; }
.card .cat { letter-spacing:1px; }
.card .info button { width:100%; margin-top:5px; }

.pic {
    padding:20px;
    background:#f0e9dc;
    text-align:center;
}

.pic img {
    width:100%;
    height:180px;
    object-fit:contain;
}

.watch {
    width:150px;
    height:150px;
    margin:auto;
    border-radius:50%;
    background:var(--dial,#f4ecd8);
    border:12px solid var(--case,#c9a063);
    display:flex;
    justify-content:center;
    align-items:center;
    font:600 22px Georgia;
    color:#555;
}

.info { padding:16px; }
.info h3 { font:600 23px "Cormorant Garamond",serif; margin:5px 0; }
.info p { color:var(--mute); font-size:13px; min-height:38px; }
.cat { color:var(--gold); font-size:11px; text-transform:uppercase; }
.price { font-weight:600; margin:12px 0; }
.stok { color:var(--mute); font-size:12px; margin-bottom:10px; }

.shade {
    display:none;
    position:fixed;
    inset:0;
    background:#0008;
    z-index:10;
}

.shade.open { display:block; }

.drawer {
    position:fixed;
    z-index:11;
    top:0;
    right:-450px;
    width:min(420px,100%);
    height:100%;
    overflow:auto;
    background:var(--bg);
    padding:22px;
    transition:.3s;
}

.drawer.open { right:0; }

.cart-item {
    display:flex;
    justify-content:space-between;
    gap:10px;
    border-bottom:1px solid var(--line);
    padding:12px 0;
}

.cart-item button {
    padding:5px 10px;
}

label {
    display:block;
    margin:12px 0 5px;
    font-size:13px;
}

.total {
    font-size:20px;
    font-weight:bold;
    margin:20px 0;
}

footer {
    text-align:center;
    padding:30px;
    color:var(--mute);
}

.toast {
    position:fixed;
    bottom:20px;
    left:50%;
    transform:translateX(-50%);
    background:#222;
    color:white;
    padding:12px 20px;
    border-radius:30px;
    display:none;
    z-index:20;
}

.toast.show { display:block; }

@media(max-width:800px) { .bar { grid-template-columns:1fr 1fr; } header { flex-wrap:wrap; } .nav-links { order:3; width:100%; margin:0; } }
@media(max-width:600px) { .bar { grid-template-columns:1fr; } main { padding:15px; } .quick-cats { grid-template-columns:1fr; } .hero { padding:48px 24px; } .section-head { align-items:start; flex-direction:column; } }

/* ===== Animasi ringan webstore ===== */
button, .card, .pic img, .drawer, .cart-item {
    transition: transform .22s ease, box-shadow .22s ease, background-color .22s ease, filter .22s ease;
}
button:hover:not(:disabled) {
    transform: translateY(-2px);
    box-shadow: 0 7px 18px rgba(184,146,74,.24);
    filter: brightness(1.07);
}
button:active:not(:disabled) {
    transform: scale(.96);
    box-shadow: none;
}
header button {
    transition: transform .22s ease, box-shadow .22s ease;
}
.logo {
    transition: letter-spacing .25s ease;
}
.logo:hover { letter-spacing:5px; }
.hero small { animation: fadeNaik .65s ease both; }
.hero h1 { animation: fadeNaik .75s ease both; }
.hero p { animation: fadeNaik .9s ease both; }
.card {
    animation: kartuMasuk .5s ease both;
    transform-origin:center bottom;
}
.card:hover {
    transform: translateY(-6px);
    box-shadow: 0 14px 30px rgba(35,28,16,.10);
}
.card:hover .pic img { transform:scale(1.045); }
.pic { overflow:hidden; }
.pic img { display:block; }
.info button { min-width:125px; }
.drawer { box-shadow:-12px 0 35px rgba(0,0,0,.08); }
.toast.show { animation: toastMasuk .25s ease both; }
@keyframes fadeNaik {
    from { opacity:0; transform:translateY(12px); }
    to { opacity:1; transform:translateY(0); }
}
@keyframes kartuMasuk {
    from { opacity:0; transform:translateY(14px); }
    to { opacity:1; transform:translateY(0); }
}
@keyframes toastMasuk {
    from { opacity:0; transform:translate(-50%,10px); }
    to { opacity:1; transform:translate(-50%,0); }
}
@media (prefers-reduced-motion: reduce) {
    *, *::before, *::after {
        animation-duration:.01ms !important;
        transition-duration:.01ms !important;
    }
}


/* ===== POLISH VISUAL NEXUS TIME (tanpa mengubah fungsi) ===== */
:root{
    --bg:#f7f4ee;
    --ink:#202127;
    --mute:#77736c;
    --gold:#b58a45;
    --line:#e8e0d3;
    --card:#fffdfa;
}
html{scroll-behavior:smooth}
body{
    background:
      radial-gradient(ellipse at 8% 8%,rgba(190,157,103,.10),transparent 30%),
      var(--bg);
    color:var(--ink);
    min-height:100vh;
}
header{
    width:100%;
    padding:17px clamp(20px,5vw,76px);
    gap:clamp(14px,2vw,30px);
    background:rgba(255,253,249,.92);
    border-bottom:1px solid rgba(181,138,69,.18);
    box-shadow:0 8px 30px rgba(39,31,20,.06);
}
.logo{font-size:32px;letter-spacing:4.5px;white-space:nowrap}
.nav-links{gap:7px;margin-left:auto}
.nav-links button{
    border-radius:30px;
    padding:10px 17px;
    font-size:13px;
    font-weight:600;
}
header>button{
    border-radius:30px;
    padding:12px 21px;
    background:#25252a;
    box-shadow:0 7px 18px rgba(32,33,39,.13);
    white-space:nowrap;
}
main{
    width:100%;
    max-width:none;
    margin:0;
    padding:clamp(18px,3vw,42px) clamp(20px,5vw,76px) 65px;
}
.hero{
    min-height:410px;
    display:flex;
    flex-direction:column;
    justify-content:center;
    border-radius:28px;
    padding:clamp(42px,7vw,92px);
    margin:10px 0 34px;
    background:
      linear-gradient(100deg,rgba(19,20,24,.98) 0%,rgba(32,29,25,.94) 48%,rgba(90,66,35,.72) 100%),
      radial-gradient(circle at 85% 50%,#b58a45,transparent 40%);
    box-shadow:0 25px 60px rgba(36,29,20,.17);
}
.hero:before{
    content:"";
    position:absolute;
    width:390px;height:390px;
    right:8%;top:50%;
    transform:translateY(-50%);
    border:1px solid rgba(224,190,128,.25);
    border-radius:50%;
    box-shadow:0 0 0 24px rgba(224,190,128,.035),0 0 0 50px rgba(224,190,128,.025);
}
.hero:after{
    content:"N";
    right:15%;top:50%;
    transform:translateY(-54%);
    color:rgba(221,190,133,.14);
    font:600 clamp(150px,24vw,310px) "Cormorant Garamond",serif;
}
.hero small{position:relative;z-index:1;font-weight:600}
.hero h1{position:relative;z-index:1;max-width:760px;text-shadow:0 5px 24px #0005}
.hero p{position:relative;z-index:1;font-size:15px;max-width:560px}
.hero .hero-cta{
    position:relative;z-index:1;
    width:max-content;
    padding:14px 24px;
    border-radius:30px;
    letter-spacing:.2px;
}
.quick-cats{
    grid-template-columns:repeat(3,minmax(0,1fr));
    gap:18px;
    margin:25px 0 52px;
}
.quick-cat{
    min-height:125px;
    padding:25px 27px;
    border-radius:18px;
    position:relative;
    overflow:hidden;
    box-shadow:0 8px 25px rgba(45,35,20,.045);
}
.quick-cat:after{
    content:"✦";
    position:absolute;right:22px;top:13px;
    font-size:44px;color:rgba(181,138,69,.22);
}
.quick-cat b{font-size:29px;margin-bottom:5px}
.quick-cat span{font-size:12px;letter-spacing:.2px}
.section-head{margin:42px 0 18px}
.section-head h2{font-size:clamp(32px,3vw,42px)}
.section-head p{font-size:13px}
.bar{
    grid-template-columns:minmax(260px,2.2fr) repeat(3,minmax(160px,1fr));
    gap:12px;
    padding:14px;
    border-radius:17px;
    box-shadow:0 10px 30px rgba(35,28,16,.055);
}
.bar input,.bar select{
    min-height:48px;
    border-radius:10px;
    border-color:#e9e2d8;
    background:#fffefa;
    padding:12px 14px;
    font-size:13px;
}
.result-count{font-size:13px;margin:0 0 18px}
.grid{
    grid-template-columns:repeat(4,minmax(0,1fr));
    gap:22px;
}
.card{
    border:1px solid rgba(224,215,201,.9);
    border-radius:19px;
    background:#fffefa;
    box-shadow:0 10px 28px rgba(39,31,20,.055);
}
.card .pic{
    min-height:245px;
    height:245px;
    padding:22px;
    background:linear-gradient(145deg,#fbf8f1,#eee5d6);
    position:relative;
}
.pic img{
    height:100%;
    max-height:205px;
    object-fit:contain;
    filter:drop-shadow(0 13px 12px rgba(40,30,15,.12));
}
.watch{
    width:158px;height:158px;
    box-shadow:0 14px 25px rgba(40,30,15,.13),inset 0 0 0 3px rgba(255,255,255,.35);
}
.info{padding:20px 20px 22px}
.info h3{font-size:25px;line-height:1.12;margin:8px 0}
.info p{line-height:1.65;min-height:42px;margin:8px 0;color:#77736c}
.cat{font-weight:700;letter-spacing:1.2px}
.price{font-size:18px!important;color:#8b672e!important;margin:15px 0 8px}
.stok{font-size:12px;margin-bottom:14px}
.info button{
    width:100%;
    border-radius:10px;
    padding:13px 16px;
    font-weight:600;
    background:linear-gradient(135deg,#bd985b,#a77c38);
    box-shadow:0 7px 16px rgba(181,138,69,.18);
}
footer{
    padding:34px 20px;
    background:#222329;
    color:#d4c7b1;
    letter-spacing:.4px;
}
.drawer{
    background:#fcfaf5;
    padding:28px;
    box-shadow:-18px 0 55px rgba(0,0,0,.16);
}
.drawer h2{font:700 32px "Cormorant Garamond",serif}
.drawer input,.drawer textarea{border-radius:9px;background:#fff}
.drawer label{font-weight:600;color:#55504a}
.drawer .total{color:#86632f}
.drawer>button{border-radius:9px}
.cart-item{padding:16px 0;align-items:center}
.cart-item button{border-radius:8px}
.toast{box-shadow:0 10px 30px rgba(0,0,0,.2);font-size:13px}
button:focus-visible,input:focus-visible,select:focus-visible,textarea:focus-visible{
    outline:3px solid rgba(181,138,69,.28);
    outline-offset:2px;
}
@media(max-width:1100px){
    .grid{grid-template-columns:repeat(3,minmax(0,1fr))}
    .bar{grid-template-columns:repeat(2,minmax(0,1fr))}
}
@media(max-width:800px){
    header{padding:15px 22px}
    .nav-links{order:3;width:100%;margin:0;justify-content:center}
    .grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}
    .hero{min-height:360px}
    .hero:before{right:-20%;opacity:.7}
}
@media(max-width:560px){
    header{gap:12px}
    .logo{font-size:27px}
    header>button{padding:10px 13px;font-size:12px}
    .nav-links{justify-content:flex-start;overflow-x:auto;flex-wrap:nowrap;padding-bottom:3px}
    .nav-links button{white-space:nowrap;padding:9px 13px}
    main{padding:15px 14px 45px}
    .hero{padding:42px 25px;min-height:350px;border-radius:20px}
    .hero:before{width:260px;height:260px;right:-35%;opacity:.5}
    .hero:after{right:3%;font-size:170px}
    .hero h1{font-size:46px}
    .quick-cats{grid-template-columns:1fr;gap:12px;margin-bottom:38px}
    .quick-cat{min-height:100px;padding:19px 21px}
    .quick-cat b{font-size:25px}
    .bar{grid-template-columns:1fr;padding:12px}
    .grid{grid-template-columns:1fr 1fr;gap:11px}
    .card{border-radius:14px}
    .card .pic{height:170px;min-height:170px;padding:12px}
    .pic img{max-height:145px}
    .watch{width:112px;height:112px;border-width:9px;font-size:18px}
    .info{padding:13px}
    .info h3{font-size:20px}
    .info p{font-size:11px;min-height:34px}
    .cat{font-size:9px}
    .price{font-size:15px!important}
    .stok{font-size:10px}
    .info button{font-size:12px;padding:11px 8px}
}
@media(max-width:360px){
    .grid{grid-template-columns:1fr}
    .card .pic{height:220px}
}


/* ===== TEMA BLACK & GOLD PREMIUM: perubahan visual saja ===== */
:root{
  --bg:#111216;
  --ink:#f4efe5;
  --mute:#b8b0a2;
  --gold:#d0aa68;
  --line:rgba(211,174,111,.22);
  --card:#202126;
}
body{
  color:#f4efe5;
  background:
    radial-gradient(ellipse at 12% 18%,rgba(190,148,76,.13),transparent 32%),
    radial-gradient(ellipse at 88% 62%,rgba(190,148,76,.09),transparent 30%),
    #111216;
}
header{
  background:rgba(17,18,22,.94);
  border-bottom:1px solid rgba(208,170,104,.25);
  box-shadow:0 10px 35px rgba(0,0,0,.35);
}
.logo{color:#f5eee2}
.logo span{color:#d5ad6b}
.nav-links button{color:#e9e1d4}
.nav-links button:hover,.nav-links button.active{
  color:#171717;
  background:linear-gradient(135deg,#e0c18b,#b88a48);
  border-color:#e0c18b;
}
header>button{
  color:#171717;
  background:linear-gradient(135deg,#e1c18b,#b88a48);
}
main{
  background:
    linear-gradient(180deg,rgba(255,255,255,.012),transparent 30%);
}
.hero{
  border:1px solid rgba(220,184,119,.28);
  background:
    radial-gradient(circle at 82% 45%,rgba(194,150,78,.28),transparent 25%),
    linear-gradient(112deg,#08090c 0%,#1b1b1e 55%,#49371f 100%);
  box-shadow:0 28px 70px rgba(0,0,0,.42),inset 0 1px rgba(255,255,255,.05);
}
.hero:before{
  border-color:rgba(224,190,128,.34);
  box-shadow:0 0 0 24px rgba(224,190,128,.055),0 0 0 50px rgba(224,190,128,.035);
}
.hero:after{color:rgba(221,190,133,.18)}
.hero small{color:#e0bd7e}
.hero p{color:#d0c8bb}
.hero .hero-cta{
  color:#171717;
  background:linear-gradient(135deg,#f0d7a6,#bd914f);
  box-shadow:0 12px 28px rgba(193,148,77,.22);
}
.quick-cat{
  color:#f2eadc;
  border:1px solid rgba(211,174,111,.28);
  background:linear-gradient(135deg,#292a30,#1b1c21 70%,#302719);
  box-shadow:0 14px 30px rgba(0,0,0,.22);
}
.quick-cat span{color:#c4b9a8}
.quick-cat:after{color:rgba(211,174,111,.36)}
.quick-cat:hover{
  background:linear-gradient(135deg,#383128,#242329);
  border-color:#d0aa68;
}
.section-head h2{color:#f3eadb}
.section-head p{color:#b9b0a1}
.bar{
  background:linear-gradient(135deg,#25262c,#1b1c21);
  border:1px solid rgba(211,174,111,.24);
  box-shadow:0 14px 35px rgba(0,0,0,.24);
}
.bar input,.bar select{
  color:#f1e9dc;
  background:#14151a;
  border:1px solid rgba(211,174,111,.25);
  color-scheme:dark;
}
.bar input::placeholder{color:#938b7e}
.bar input:focus,.bar select:focus{
  outline:2px solid rgba(208,170,104,.32);
  border-color:#d0aa68;
}
.result-count{color:#b9b0a1}
.card{
  background:linear-gradient(155deg,#292a30,#1c1d22 72%);
  border:1px solid rgba(211,174,111,.24);
  box-shadow:0 15px 34px rgba(0,0,0,.3);
}
.card:hover{
  border-color:rgba(224,190,128,.65);
  box-shadow:0 20px 42px rgba(0,0,0,.42);
}
.card .pic{
  background:
    radial-gradient(circle at 50% 42%,#fffaf0 0,#e9ddc8 57%,#cdbb9b 100%);
  border-bottom:1px solid rgba(211,174,111,.22);
}
.info h3{color:#f5ecdd}
.info p{color:#bcb3a5}
.cat{color:#d8b477}
.price{color:#e2bd7c!important}
.stok{color:#aaa294}
.info button{
  color:#171717;
  background:linear-gradient(135deg,#e1c18b,#b88a48);
  box-shadow:0 8px 18px rgba(190,145,72,.2);
}
.info button:disabled{color:#777;background:#555}
footer{
  background:linear-gradient(110deg,#08090c,#202026 55%,#3b2c1b);
  color:#d5c19e;
  border-top:1px solid rgba(211,174,111,.25);
}
.drawer{
  color:#f4ecdf;
  background:linear-gradient(160deg,#24252b,#15161a);
  border-left:1px solid rgba(211,174,111,.25);
}
.drawer h2,.drawer h3{color:#f3e6cf}
.drawer input,.drawer textarea{
  color:#f4ecdf;
  background:#15161b;
  border:1px solid rgba(211,174,111,.28);
}
.drawer input::placeholder,.drawer textarea::placeholder{color:#918879}
.drawer label{color:#d0c4b0}
.drawer .total{color:#e1bd7d}
.cart-item{border-color:rgba(211,174,111,.2)}
.cart-item b{color:#f5ead8}
.cart-item button{
  color:#171717;
  background:linear-gradient(135deg,#e1c18b,#b88a48);
}
.drawer>button{
  color:#171717;
  background:linear-gradient(135deg,#e1c18b,#b88a48);
}
.toast{
  color:#171717;
  background:linear-gradient(135deg,#f0d7a6,#bd914f);
  font-weight:600;
}
input,textarea,select{accent-color:#d0aa68}
@media(max-width:560px){
  .quick-cat{background:linear-gradient(110deg,#292a30,#1b1c21)}
}


/* ===== Metode Pembayaran ===== */
.pay-list{display:grid;gap:8px;margin:8px 0 4px}
.pay-opt{display:flex;align-items:center;gap:12px;padding:12px 14px;border:1px solid var(--line);border-radius:10px;background:var(--card);cursor:pointer;font-weight:500;margin:0}
.pay-opt input{width:auto;margin:0;accent-color:var(--gold)}
.pay-opt:has(input:checked){border-color:var(--gold);box-shadow:0 0 0 2px rgba(184,146,74,.25)}
.pay-opt small{display:block;color:var(--mute);font-weight:400;font-size:12px}
.pay-info{margin:8px 0 0;padding:12px 14px;border:1px dashed var(--gold);border-radius:10px;font-size:13px;color:var(--mute);line-height:1.5}
.pay-footer{max-width:1100px;margin:0 auto 14px;padding:0 20px;text-align:center}
.pay-footer h4{margin:0 0 10px;font:700 18px "Cormorant Garamond",serif}
.pay-badges{display:flex;flex-wrap:wrap;gap:8px;justify-content:center}
.pay-badges span{padding:6px 14px;border:1px solid var(--line);border-radius:999px;background:var(--card);font-size:12px;font-weight:600;letter-spacing:.03em}

/* ===== Lacak Pesanan ===== */
.track-steps{list-style:none;margin:18px 0 6px;padding:0}
.track-steps li{position:relative;padding:0 0 22px 34px;color:var(--mute);font-size:14px}
.track-steps li::before{content:"";position:absolute;left:0;top:1px;width:20px;height:20px;border-radius:50%;border:2px solid var(--line);background:var(--card)}
.track-steps li::after{content:"";position:absolute;left:9px;top:24px;width:2px;height:calc(100% - 22px);background:var(--line)}
.track-steps li:last-child::after{display:none}
.track-steps li.done{color:var(--ink)}
.track-steps li.done::before{background:var(--gold);border-color:var(--gold)}
.track-steps li.done::after{background:var(--gold)}
.track-steps li.now{font-weight:700}
.track-steps li small{display:block;font-weight:400;color:var(--mute);font-size:12px}
.track-box{margin-top:16px;padding:14px;border:1px solid var(--line);border-radius:12px;background:var(--card);font-size:14px;line-height:1.6}
.track-cancel{color:#b3261e;font-weight:700}
</style>
</head>

<body>

<header>
    <div class="logo">NEXUS <span>TIME</span></div>
    <nav class="nav-links">
        <button class="active" onclick="pilihGender('')">Semua</button>
        <button onclick="pilihGender('Pria')">Pria</button>
        <button onclick="pilihGender('Wanita')">Wanita</button>
        <button onclick="pilihGender('Unisex')">Unisex</button>
    </nav>
    <button onclick="openLacak()">Lacak Pesanan</button>
    <button onclick="openCart()">Keranjang (<span id="jumlah">0</span>)</button>
</header>

<main>

    <section class="hero">
        <small>TIMELESS COLLECTION · NEXUS TIME</small>
        <h1>Elegance in<br>Every Second.</h1>
        <p>Temukan jam tangan pilihan untuk melengkapi gaya. Koleksi pria, wanita, dan desain unisex dalam satu tempat.</p>
        <button class="hero-cta" onclick="document.getElementById('koleksi').scrollIntoView({behavior:'smooth'})">Jelajahi Koleksi</button>
    </section>

    <div class="quick-cats">
        <button class="quick-cat" onclick="pilihGender('Pria')"><b>Men's Collection</b><span>Jam tangan pria · Lihat koleksi →</span></button>
        <button class="quick-cat" onclick="pilihGender('Wanita')"><b>Women's Collection</b><span>Jam tangan wanita · Lihat koleksi →</span></button>
        <button class="quick-cat" onclick="pilihGender('Unisex')"><b>Modern Essentials</b><span>Desain unisex · Lihat koleksi →</span></button>
    </div>

    <div class="section-head" id="koleksi"><div><h2>Koleksi Jam Tangan</h2><p>Pilih model yang paling sesuai dengan gayamu.</p></div></div>
    <div class="bar">
        <input id="cari" placeholder="Cari nama jam tangan..." oninput="tampilkanProduk()">
        <select id="gender" onchange="tampilkanProduk()"><option value="">Semua Gender</option><option>Pria</option><option>Wanita</option><option>Unisex</option></select>
        <select id="kategori" onchange="tampilkanProduk()"><option value="">Semua Kategori</option><option>Klasik</option><option>Sport</option><option>Minimalis</option><option>Smartwatch</option></select>
        <select id="urut" onchange="tampilkanProduk()"><option value="baru">Urutkan: Default</option><option value="mahal">Harga: Termahal</option><option value="murah">Harga: Termurah</option></select>
    </div>
    <div class="result-count" id="jumlahHasil"></div>
    <div class="grid" id="produk">
        Memuat produk...
    </div>

</main>

<footer>
    <div class="pay-footer">
        <h4>Metode Pembayaran</h4>
        <div class="pay-badges">
            <span>BCA</span><span>BRI</span><span>Mandiri</span><span>BNI</span>
            <span>QRIS</span><span>GoPay</span><span>OVO</span><span>DANA</span><span>COD</span>
        </div>
    </div>
    © 2026 NEXUS TIME - Waktu adalah gaya.
</footer>

<div class="shade" id="shade" onclick="tutupCart()"></div>
<aside class="drawer" id="drawer"></aside>
<div class="toast" id="toast"></div>

<script>
const API = "api/admin.php?a=";

let produk = [];
let keranjang = [];


const METODE_BAYAR = [
    {id:"transfer", nama:"Transfer Bank",  ket:"BCA / BRI / Mandiri / BNI",
     info:"Detail rekening dan nominal akan dikirim lewat WhatsApp setelah pesanan dibuat."},
    {id:"qris",     nama:"QRIS",           ket:"Scan dengan aplikasi bank atau e-wallet apa pun",
     info:"Kode QRIS akan dikirim lewat WhatsApp setelah pesanan dibuat."},
    {id:"ewallet",  nama:"E-Wallet",       ket:"GoPay / OVO / DANA",
     info:"Instruksi pembayaran e-wallet akan dikirim lewat WhatsApp."},
    {id:"cod",      nama:"Bayar di Tempat (COD)", ket:"Bayar tunai saat barang diterima",
     info:"Siapkan uang pas saat kurir tiba."}
];
let metodeBayar = "transfer";

function pilihBayar(id) {
    metodeBayar = id;
    const m = METODE_BAYAR.find(x => x.id === id);
    const el = document.getElementById("payInfo");
    if (el && m) el.textContent = m.info;
}

function htmlMetodeBayar() {
    const m = METODE_BAYAR.find(x => x.id === metodeBayar);
    return `
        <h3>Metode Pembayaran</h3>
        <div class="pay-list">
            ${METODE_BAYAR.map(x => `
                <label class="pay-opt">
                    <input type="radio" name="bayar" value="${x.id}"
                        ${x.id === metodeBayar ? "checked" : ""}
                        onchange="pilihBayar('${x.id}')">
                    <span>${x.nama}<small>${x.ket}</small></span>
                </label>`).join("")}
        </div>
        <div class="pay-info" id="payInfo">${m.info}</div>
    `;
}

const LANGKAH = [
    {s:"Baru",     t:"Pesanan diterima",  k:"Menunggu konfirmasi dan pembayaran"},
    {s:"Diproses", t:"Sedang diproses",   k:"Pesanan sedang disiapkan"},
    {s:"Dikirim",  t:"Dalam pengiriman",  k:"Pesanan sudah dikirim ke alamat tujuan"},
    {s:"Selesai",  t:"Selesai",           k:"Pesanan telah diterima"}
];

function esc(t) {
    const d = document.createElement("div");
    d.textContent = t ?? "";
    return d.innerHTML;
}

function bukaDrawer(isi) {
    document.getElementById("drawer").innerHTML = isi;
    document.getElementById("drawer").classList.add("open");
    document.getElementById("shade").classList.add("open");
}

function openLacak(id = "", telp = "", hasil = "") {
    bukaDrawer(`
        <h2>Lacak Pesanan</h2>
        <button onclick="tutupCart()">Tutup</button>
        <p style="color:var(--mute);font-size:13px">Masukkan nomor pesanan dan nomor WhatsApp yang dipakai saat memesan.</p>
        <label>Nomor Pesanan</label>
        <input id="lacakId" value="${esc(id)}" placeholder="Contoh: NT-0001">
        <label>Nomor WhatsApp</label>
        <input id="lacakTelp" value="${esc(telp)}" placeholder="Nomor WhatsApp saat memesan">
        <button style="width:100%;margin-top:15px" onclick="cekPesanan()">Cek Status</button>
        <div id="lacakHasil">${hasil}</div>
    `);
}

async function cekPesanan() {
    const id = document.getElementById("lacakId").value.trim();
    const telp = document.getElementById("lacakTelp").value.trim();
    const box = document.getElementById("lacakHasil");

    if (!id || !telp) { pesan("Isi nomor pesanan dan nomor WhatsApp."); return; }
    box.innerHTML = '<div class="track-box">Memeriksa pesanan...</div>';

    try {
        const response = await fetch(location.pathname + "?a=cek_pesanan", {
            method:"POST",
            headers:{"Content-Type":"application/json"},
            body:JSON.stringify({id:id, phone:telp})
        });
        const data = await response.json();
        if (!response.ok) throw new Error(data.error || "Pesanan tidak ditemukan.");
        box.innerHTML = htmlStatus(data);
    } catch (error) {
        box.innerHTML = '<div class="track-box track-cancel">' + esc(error.message) + '</div>';
    }
}

function htmlStatus(o) {
    const items = (o.items || []).map(x => esc(x.name) + " x " + esc(x.qty)).join("<br>");
    const ringkas = `
        <div class="track-box">
            <b>${esc(o.id)}</b><br>
            ${esc(o.date || "")}<br>
            ${items}<br>
            Total: <b>${rupiah(o.total)}</b>
            ${o.payment_method ? "<br>Pembayaran: " + esc(({transfer:"Transfer Bank",qris:"QRIS",ewallet:"E-Wallet",cod:"COD"})[o.payment_method] || o.payment_method) : ""}
        </div>`;

    if (o.status === "Dibatalkan") {
        return ringkas + '<div class="track-box track-cancel">Pesanan ini dibatalkan.</div>';
    }

    const aktif = Math.max(0, LANGKAH.findIndex(x => x.s === o.status));
    const langkah = LANGKAH.map((x, i) => `
        <li class="${i <= aktif ? "done" : ""} ${i === aktif ? "now" : ""}">
            ${x.t}<small>${x.k}</small>
        </li>`).join("");

    return ringkas + '<ul class="track-steps">' + langkah + '</ul>';
}

function rupiah(angka) {
    return "Rp " + Number(angka).toLocaleString("id-ID");
}

function pesan(teks) {
    const el = document.getElementById("toast");
    el.textContent = teks;
    el.classList.add("show");

    setTimeout(() => el.classList.remove("show"), 2500);
}

async function ambilProduk() {
    try {
        const response = await fetch(API + "shop_data");
        const data = await response.json();

        if (!response.ok) {
            throw new Error(data.error || "Gagal mengambil produk.");
        }

        produk = data.products;
        tampilkanProduk();
        hitungKeranjang();

    } catch (error) {
        document.getElementById("produk").innerHTML =
            "Gagal mengambil data produk: " + error.message;
    }
}

function gambarJam(p) {
    if (p.img) {
        return `<img src="${p.img}" alt="${p.name}">`;
    }

    return `
        <div class="watch"
            style="--case:${p.c || '#c9a063'};
                   --dial:${p.d || '#f4ecd8'}">
            ${p.name.substring(0,1)}
        </div>
    `;
}

function pilihGender(gender) {
    document.getElementById("gender").value = gender;
    document.querySelectorAll(".nav-links button").forEach(b => b.classList.toggle("active", b.textContent.trim() === (gender || "Semua")));
    tampilkanProduk();
    document.getElementById("koleksi").scrollIntoView({behavior:"smooth"});
}

function tampilkanProduk() {
    const cari = document.getElementById("cari").value.toLowerCase();
    const kategori = document.getElementById("kategori").value;
    const gender = document.getElementById("gender").value;
    const urut = document.getElementById("urut").value;

    let hasil = produk.filter(p => {
        return p.name.toLowerCase().includes(cari) &&
        (!kategori || p.cat === kategori) &&
        (!gender || p.g === gender);
    });
    if (urut === "mahal") hasil.sort((a,b) => Number(b.price)-Number(a.price));
    if (urut === "murah") hasil.sort((a,b) => Number(a.price)-Number(b.price));
    document.getElementById("jumlahHasil").textContent = `${hasil.length} produk ditemukan`;

    const tempat = document.getElementById("produk");

    if (hasil.length === 0) {
        tempat.innerHTML = "Produk tidak ditemukan.";
        return;
    }

    tempat.innerHTML = hasil.map(p => `
        <div class="card" style="animation-delay:${Math.min(hasil.indexOf(p) * 0.06, 0.6)}s">
            <div class="pic">${gambarJam(p)}</div>

            <div class="info">
                <div class="cat">${p.g} - ${p.cat}</div>
                <h3>${p.name}</h3>
                <p>${p.desc || ""}</p>

                <div class="price">${rupiah(p.price)}</div>
                <div class="stok">Stok: ${p.stock}</div>

                <button
                    onclick="tambahKeranjang(${p.id})"
                    ${p.stock <= 0 ? "disabled" : ""}>
                    + Keranjang
                </button>
            </div>
        </div>
    `).join("");
}

function tambahKeranjang(id) {
    const p = produk.find(x => Number(x.id) === Number(id));

    const ada = keranjang.find(x => x.id === Number(id));

    if (ada) {
        if (ada.qty >= Number(p.stock)) {
            pesan("Stok tidak mencukupi.");
            return;
        }

        ada.qty++;
    } else {
        keranjang.push({id:Number(id), qty:1});
    }

    hitungKeranjang();
    pesan("Produk ditambahkan ke keranjang.");
}

function hitungKeranjang() {
    const jumlah = keranjang.reduce((a,b) => a+b.qty, 0);
    document.getElementById("jumlah").textContent = jumlah;
}

function totalBelanja() {
    return keranjang.reduce((total,item) => {
        const p = produk.find(x => Number(x.id) === item.id);
        return total + (p ? Number(p.price)*item.qty : 0);
    }, 0);
}

function ubahJumlah(id, perubahan) {
    const item = keranjang.find(x => x.id === id);
    const p = produk.find(x => Number(x.id) === id);

    if (!item || !p) return;

    item.qty += perubahan;

    if (item.qty > Number(p.stock)) {
        item.qty = Number(p.stock);
    }

    if (item.qty <= 0) {
        keranjang = keranjang.filter(x => x.id !== id);
    }

    hitungKeranjang();
    openCart();
}

function openCart() {
    const drawer = document.getElementById("drawer");

    let isi = `
        <h2>Keranjang Belanja</h2>
        <button onclick="tutupCart()">Tutup</button>
    `;

    if (keranjang.length === 0) {
        isi += "<p>Keranjang masih kosong.</p>";
    } else {
        keranjang.forEach(item => {
            const p = produk.find(x => Number(x.id) === item.id);

            if (!p) return;

            isi += `
                <div class="cart-item">
                    <div>
                        <b>${p.name}</b><br>
                        ${rupiah(p.price)}<br>
                        Jumlah: ${item.qty}
                    </div>

                    <div>
                        <button onclick="ubahJumlah(${item.id},-1)">-</button>
                        <button onclick="ubahJumlah(${item.id},1)">+</button>
                    </div>
                </div>
            `;
        });

        isi += `
            <div class="total">
                Total: ${rupiah(totalBelanja())}
            </div>

            <h3>Data Pemesanan</h3>

            <label>Nama Lengkap</label>
            <input id="nama" placeholder="Masukkan nama">

            <label>Nomor WhatsApp</label>
            <input id="telepon" placeholder="Masukkan nomor WhatsApp">

            <label>Alamat Pengiriman</label>
            <textarea id="alamat" rows="3"></textarea>

            ${htmlMetodeBayar()}

            <button style="width:100%;margin-top:15px"
                onclick="checkout()">
                Pesan Sekarang
            </button>
        `;
    }

    drawer.innerHTML = isi;
    drawer.classList.add("open");
    document.getElementById("shade").classList.add("open");
}

function tutupCart() {
    document.getElementById("drawer").classList.remove("open");
    document.getElementById("shade").classList.remove("open");
}

async function checkout() {
    const nama = document.getElementById("nama").value.trim();
    const telepon = document.getElementById("telepon").value.trim();
    const alamat = document.getElementById("alamat").value.trim();

    if (!nama || !telepon || !alamat) {
        pesan("Lengkapi semua data pemesanan.");
        return;
    }

    try {
        const response = await fetch(API + "checkout", {
            method:"POST",
            headers:{"Content-Type":"application/json"},
            body:JSON.stringify({
                name:nama,
                phone:telepon,
                address:alamat,
                payment_method:metodeBayar,
                items:keranjang
            })
        });

        const data = await response.json();

        if (!response.ok) {
            throw new Error(data.error || "Pemesanan gagal.");
        }

        keranjang = [];
        hitungKeranjang();
        openLacak(data.order_id, telepon,
            '<div class="track-box">Pesanan berhasil dibuat. Simpan nomor pesanan <b>' + esc(data.order_id) +
            '</b> untuk melacak status kapan saja, lalu tekan Cek Status.</div>');

        pesan("Pesanan berhasil! Nomor: " + data.order_id + " · Pembayaran: " + METODE_BAYAR.find(x => x.id === metodeBayar).nama);

        await ambilProduk();

    } catch (error) {
        pesan(error.message);
    }
}

ambilProduk();
</script>

</body>
</html>