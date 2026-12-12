<?php
require_once "config.php";

function balas($data, $kode = 200) {
    http_response_code($kode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// Proses ubah username & password.
// Dipakai dari tab "Ubah Username & Password" di kartu login, juga dari menu Akun.
// Identitas dicek dari username lama + password lama, jadi tidak perlu login dulu.
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["ubah_akun"])) {
    header("Content-Type: application/json; charset=utf-8");

    $usernameLama = trim($_POST["username_lama"] ?? "");
    $passwordLama = $_POST["password_lama"] ?? "";
    $usernameBaru = trim($_POST["username_baru"] ?? "");
    $passwordBaru = $_POST["password_baru"] ?? "";

    if ($usernameLama === "" || $passwordLama === "" || $usernameBaru === "" || $passwordBaru === "") {
        balas(["error" => "Semua kolom wajib diisi."], 400);
    }
    if (mb_strlen($usernameBaru) < 3 || mb_strlen($usernameBaru) > 50) {
        balas(["error" => "Username baru harus 3 sampai 50 karakter."], 400);
    }
    if (strlen($passwordBaru) < 8) {
        balas(["error" => "Password baru minimal 8 karakter."], 400);
    }

    try {
        $stmt = $pdo->prepare("SELECT id, password FROM admins WHERE username = ?");
        $stmt->execute([$usernameLama]);
        $admin = $stmt->fetch();

        if (!$admin || !password_verify($passwordLama, $admin["password"])) {
            sleep(1); // memperlambat tebak-tebakan password
            balas(["error" => "Username atau password lama salah."], 401);
        }

        $cek = $pdo->prepare("SELECT id FROM admins WHERE username = ? AND id != ?");
        $cek->execute([$usernameBaru, $admin["id"]]);
        if ($cek->fetch()) {
            balas(["error" => "Username baru sudah digunakan."], 409);
        }

        $update = $pdo->prepare("UPDATE admins SET username = ?, password = ? WHERE id = ?");
        $update->execute([$usernameBaru, password_hash($passwordBaru, PASSWORD_DEFAULT), $admin["id"]]);

        balas(["ok" => true, "pesan" => "Username dan password berhasil diperbarui!"]);
    } catch (PDOException $e) {
        error_log($e->getMessage());
        balas(["error" => "Gagal memperbarui akun."], 500);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>NEXUS TIME - Admin</title>

<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">

<style>
:root {
    --bg:#f3f1ec;
    --ink:#1b1b1f;
    --gold:#b8924a;
    --line:#e8e1d5;
    --card:#fff;
    --side:#17181c;
    --gold2:#d8bd87;
}

* { box-sizing:border-box; }

body {
    margin:0;
    background:var(--bg);
    color:var(--ink);
    font:14px Inter,sans-serif;
}

button {
    border:0;
    padding:9px 14px;
    border-radius:7px;
    background:var(--gold);
    color:white;
    cursor:pointer;
    font:inherit;
}

input, select, textarea {
    width:100%;
    padding:10px;
    border:1px solid var(--line);
    border-radius:7px;
    font:inherit;
    margin:5px 0 12px;
}

label { font-size:12px; color:#777; display:block; }

.login { max-width:420px; margin:65px auto; padding:34px; background:linear-gradient(145deg,#fff,#f7f1e7); border:1px solid #e8dece; border-radius:18px; text-align:center; box-shadow:0 22px 60px rgba(35,28,16,.12); }

.login h1 {
    font:700 36px "Cormorant Garamond",serif;
    margin:0;
}

.login span { color:var(--gold); }
.login p { color:#777; }
.login form, .login .isi { text-align:left; }

.tabs {
    display:flex;
    background:var(--bg);
    border-radius:9px;
    padding:3px;
    margin:18px 0;
}

.tabs button {
    flex:1;
    background:transparent;
    color:#777;
    padding:9px 6px;
    font-size:13px;
}

.tabs button.on {
    background:white;
    color:var(--ink);
    font-weight:600;
    box-shadow:0 1px 4px rgba(0,0,0,.12);
}

#pesan { min-height:20px; margin:8px 0; font-size:13px; }
.ok { color:#2f8f5b; }
.err { color:#c0392b; }

.layout {
    display:flex;
    min-height:100vh;
}

.sidebar { width:245px; background:linear-gradient(180deg,#17181c,#28231b); color:white; padding:26px 20px; box-shadow:8px 0 28px rgba(0,0,0,.07); }
.sidebar:after { content:"NEXUS TIME · CONTROL CENTER"; display:block; margin-top:35px; padding-top:18px; border-top:1px solid #ffffff20; color:#b8aa91; font-size:9px; letter-spacing:2px; }
.sidebar button { padding:12px 14px; border-radius:9px; }

.sidebar h2 {
    font:700 25px "Cormorant Garamond",serif;
    margin-bottom:30px;
}

.sidebar h2 span { color:#d4ad66; }

.sidebar button {
    display:block;
    width:100%;
    text-align:left;
    background:transparent;
    margin:7px 0;
}

.sidebar button:hover {
    background:#ffffff20;
}

.content { flex:1; padding:clamp(20px,4vw,42px); overflow:auto; background:radial-gradient(circle at 100% 0%,#eee5d5 0,transparent 28%),var(--bg); }
.content > h1 { margin-top:0; padding-bottom:14px; border-bottom:1px solid #e2d9ca; }
.content h2 { font:700 25px 'Cormorant Garamond',serif; }

.content h1 {
    font:700 34px "Cormorant Garamond",serif;
}

.cards {
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(160px,1fr));
    gap:15px;
    margin:20px 0;
}

.card { background:linear-gradient(145deg,#fff,#fbf8f2); border:1px solid var(--line); border-radius:14px; padding:22px; position:relative; overflow:hidden; box-shadow:0 8px 22px rgba(35,28,16,.04); }
.card:after { content:""; position:absolute; right:-22px; top:-28px; width:90px; height:90px; border-radius:50%; background:rgba(184,146,74,.09); }
.card b { font-size:25px; }

.card b {
    display:block;
    font-size:23px;
    color:var(--gold);
    margin-bottom:5px;
}

.table-box { background:white; border:1px solid var(--line); border-radius:14px; overflow:auto; margin-top:18px; box-shadow:0 8px 22px rgba(35,28,16,.04); }

table {
    width:100%;
    border-collapse:collapse;
    min-width:650px;
}

th,td {
    padding:12px;
    text-align:left;
    border-bottom:1px solid var(--line);
}

th { color:#777; }

.danger { background:#b83d32; }
.secondary { background:#555; }

.form-box {
    max-width:550px;
    background:white;
    padding:22px;
    border-radius:10px;
    margin-top:15px;
}

@media(max-width:700px) {
    .layout { flex-direction:column; }
    .sidebar { width:100%; }
    .sidebar button { display:inline-block; width:auto; }
    .content { padding:15px; }
}

/* ===== Animasi ringan NEXUS TIME ===== */
button, .card, .form-box, .table-box, .login {
    transition: transform .22s ease, box-shadow .22s ease, background-color .22s ease, border-color .22s ease;
}
button:hover:not(:disabled) {
    transform: translateY(-2px);
    box-shadow: 0 7px 18px rgba(184,146,74,.22);
    filter: brightness(1.06);
}
button:active:not(:disabled) {
    transform: scale(.96);
    box-shadow: none;
}
.sidebar button {
    border-left: 3px solid transparent;
    transition: background .22s ease, padding-left .22s ease, border-color .22s ease, transform .22s ease;
}
.sidebar button:hover {
    padding-left: 20px;
    border-left-color: #d4ad66;
    transform: translateX(3px);
}
.card:hover, .form-box:hover, .table-box:hover {
    box-shadow: 0 10px 28px rgba(35,28,16,.07);
}
.login {
    animation: masukHalus .55s ease both;
}
.content h1 {
    animation: munculAtas .4s ease both;
}
.card {
    animation: munculKartu .45s ease both;
}
.card:nth-child(2) { animation-delay: .06s; }
.card:nth-child(3) { animation-delay: .12s; }
.form-box, .table-box {
    animation: munculHalus .35s ease both;
}
@keyframes masukHalus {
    from { opacity:0; transform:translateY(14px) scale(.985); }
    to { opacity:1; transform:translateY(0) scale(1); }
}
@keyframes munculAtas {
    from { opacity:0; transform:translateY(-10px); }
    to { opacity:1; transform:translateY(0); }
}
@keyframes munculKartu {
    from { opacity:0; transform:translateY(12px); }
    to { opacity:1; transform:translateY(0); }
}
@keyframes munculHalus {
    from { opacity:0; transform:translateY(8px); }
    to { opacity:1; transform:translateY(0); }
}
.preview-gambar {
    display:block;
    width:100%;
    max-width:220px;
    height:160px;
    object-fit:contain;
    background:#f7f4ee;
    border:1px solid var(--line);
    border-radius:9px;
    padding:8px;
    margin:4px 0 14px;
}
 .admin-welcome { display:flex; justify-content:space-between; align-items:center; gap:20px; padding:26px 30px; margin-bottom:22px; border-radius:16px; color:#fff; background:linear-gradient(115deg,#17181c,#443824 75%,#8d6b37); box-shadow:0 14px 30px rgba(30,25,16,.13); }
.admin-welcome small,.product-heading small { letter-spacing:2px; color:#d8bd87; font-size:10px; }
.admin-welcome h1 { color:#fff; border:0; padding:0; margin:8px 0; }
.admin-welcome p { color:#e2d9c9; margin:0; }
.welcome-mark { font-size:76px; color:#d8bd87; opacity:.7; }
.product-heading { display:flex; justify-content:space-between; align-items:center; gap:15px; }
.product-heading h1 { margin:5px 0; }
.product-heading p { color:#777; margin:0 0 12px; }
.product-tools { display:grid; grid-template-columns:2fr 1fr 1fr; gap:10px; margin-top:18px; }
.product-tools input,.product-tools select { margin:0; background:#fff; }
th { background:#f5f0e7; font-size:12px; letter-spacing:.4px; }
td { font-size:13px; }
@media(max-width:700px) { .product-heading { align-items:flex-start; flex-direction:column; } .product-tools { grid-template-columns:1fr; } .admin-welcome { padding:22px; } .welcome-mark { display:none; } }

@media (prefers-reduced-motion: reduce) {
    *, *::before, *::after {
        animation-duration:.01ms !important;
        transition-duration:.01ms !important;
    }
}

</style>
</head>

<body>

<div id="app">
    Memuat halaman...
</div>

<script>
const API = "api/admin.php?a=";

let produk = [];
let pesanan = [];

function rupiah(n) {
    return "Rp " + Number(n).toLocaleString("id-ID");
}

// Mengamankan teks sebelum ditampilkan (mencegah kode berbahaya dari input pembeli)
function esc(s) {
    return String(s ?? "").replace(/[&<>"']/g, c => ({
        "&":"&amp;", "<":"&lt;", ">":"&gt;", '"':"&quot;", "'":"&#39;"
    }[c]));
}

async function api(aksi, data={}) {
    const response = await fetch(API + aksi, {
        method:"POST",
        headers:{"Content-Type":"application/json"},
        credentials:"same-origin",
        body:JSON.stringify(data)
    });

    const hasil = await response.json().catch(() => ({}));

    if (!response.ok) {
        throw new Error(hasil.error || "Terjadi kesalahan.");
    }

    return hasil;
}

// ===== FORMULIR UBAH USERNAME & PASSWORD (dipakai di kartu login dan menu Akun) =====
function formAkun(dariLogin) {
    return `
        <div class="isi">
            <label>Username lama</label>
            <input id="ak_lama" autocomplete="username">

            <label>Password lama</label>
            <input id="ak_pl" type="password" autocomplete="current-password">

            <label>Username baru</label>
            <input id="ak_baru">

            <label>Password baru (minimal 8 karakter)</label>
            <input id="ak_pb" type="password" autocomplete="new-password">

            <label>Ulangi password baru</label>
            <input id="ak_pu" type="password" autocomplete="new-password"
                onkeydown="if(event.key==='Enter')kirimUbah(${dariLogin})">

            <button style="width:100%" onclick="kirimUbah(${dariLogin})">
                Simpan Perubahan
            </button>
        </div>
    `;
}

async function kirimUbah(dariLogin) {
    const v = id => document.getElementById(id).value;
    const pesan = document.getElementById("pesan");
    pesan.className = "err";

    if (!v("ak_lama").trim() || !v("ak_pl") || !v("ak_baru").trim() || !v("ak_pb")) {
        pesan.textContent = "Semua kolom wajib diisi.";
        return;
    }
    if (v("ak_pb").length < 8) {
        pesan.textContent = "Password baru minimal 8 karakter.";
        return;
    }
    if (v("ak_pb") !== v("ak_pu")) {
        pesan.textContent = "Ulangi password baru tidak sama.";
        return;
    }

    const fd = new FormData();
    fd.append("ubah_akun", "1");
    fd.append("username_lama", v("ak_lama").trim());
    fd.append("password_lama", v("ak_pl"));
    fd.append("username_baru", v("ak_baru").trim());
    fd.append("password_baru", v("ak_pb"));

    try {
        const r = await fetch(location.pathname, {
            method:"POST",
            body:fd,
            credentials:"same-origin"
        });
        const hasil = await r.json().catch(() => ({error:"Respons server tidak valid."}));

        if (!r.ok || hasil.error) {
            throw new Error(hasil.error || "Gagal memperbarui akun.");
        }

        if (dariLogin) {
            tampilLogin("masuk", "Berhasil diubah. Silakan masuk dengan username dan password baru.");
        } else {
            ["ak_lama","ak_pl","ak_baru","ak_pb","ak_pu"].forEach(id => {
                document.getElementById(id).value = "";
            });
            pesan.className = "ok";
            pesan.textContent = hasil.pesan;
        }

    } catch (error) {
        pesan.textContent = error.message;
    }
}

// ===== KARTU LOGIN (Masuk + Ubah Username & Password dalam satu tampilan) =====
function tampilLogin(mode="masuk", info="") {
    const masuk = mode === "masuk";

    document.getElementById("app").innerHTML = `
        <div class="login">
            <h1>NEXUS <span>TIME</span></h1>
            <p>Panel Admin</p>

            <div class="tabs">
                <button class="${masuk ? "on" : ""}" onclick="tampilLogin('masuk')">Masuk</button>
                <button class="${masuk ? "" : "on"}" onclick="tampilLogin('ubah')">Ubah Username &amp; Password</button>
            </div>

            ${masuk ? `
                <div class="isi">
                    <input id="username" placeholder="Username" autocomplete="username"
                        onkeydown="if(event.key==='Enter')login()">
                    <input id="password" type="password" placeholder="Password"
                        autocomplete="current-password"
                        onkeydown="if(event.key==='Enter')login()">

                    <button style="width:100%" onclick="login()">
                        Masuk
                    </button>
                </div>
            ` : formAkun(true)}

            <p id="pesan" class="${info ? "ok" : "err"}">${esc(info)}</p>

            <p><a href="index.php">Kembali ke toko</a></p>
        </div>
    `;
}

async function login() {
    try {
        await api("login", {
            username:document.getElementById("username").value,
            password:document.getElementById("password").value
        });

        await dashboard();

    } catch (error) {
        const pesan = document.getElementById("pesan");
        pesan.className = "err";
        pesan.textContent = error.message;
    }
}

async function logout() {
    await api("logout");
    tampilLogin();
}

async function ambilData() {
    const data = await api("data");
    produk = data.products;
    pesanan = data.orders;
}

async function dashboard() {
    try {
        await ambilData();
        tampilDashboard();
    } catch (error) {
        alert(error.message);
        tampilLogin();
    }
}

function kerangka(judul, isi) {
    document.getElementById("app").innerHTML = `
        <div class="layout">
            <aside class="sidebar">
                <h2>NEXUS <span>TIME</span></h2>

                <button onclick="dashboard()">Dashboard</button>
                <button onclick="halamanProduk()">Produk</button>
                <button onclick="halamanPesanan()">Pesanan</button>
                <button onclick="halamanAkun()">Akun</button>
                <button onclick="logout()">Keluar</button>
            </aside>

            <main class="content">
                ${isi}
            </main>
        </div>
    `;
}

function halamanAkun() {
    kerangka("Akun", `
        <h1>Pengaturan Akun</h1>

        <div class="form-box">
            <p>Ubah username dan password admin. Isi username dan password lama untuk memastikan ini benar-benar Anda.</p>
            ${formAkun(false)}
            <p id="pesan" class="err"></p>
        </div>
    `);
}

function tampilDashboard() {
    const pendapatan = pesanan
        .filter(p => p.status !== "Dibatalkan")
        .reduce((a,p) => a + Number(p.total), 0);

    kerangka("Dashboard", `
        <div class="admin-welcome"><div><small>WELCOME BACK · NEXUS TIME</small><h1>Dashboard Admin</h1><p>Kelola koleksi, pantau pesanan, dan lihat ringkasan tokomu.</p></div><span class="welcome-mark">✦</span></div>

        <div class="cards">
            <div class="card">
                <b>${rupiah(pendapatan)}</b>
                Total Pendapatan
            </div>

            <div class="card">
                <b>${pesanan.length}</b>
                Total Pesanan
            </div>

            <div class="card">
                <b>${produk.length}</b>
                Jumlah Produk
            </div>
        </div>

        <h2>Pesanan Terbaru</h2>

        <div class="table-box">
            <table>
                <tr>
                    <th>Nomor Pesanan</th>
                    <th>Nama Pembeli</th>
                    <th>Total</th>
                    <th>Status</th>
                </tr>

                ${pesanan.slice(0,5).map(p => `
                    <tr>
                        <td>${esc(p.id)}</td>
                        <td>${esc(p.name)}</td>
                        <td>${rupiah(p.total)}</td>
                        <td>${esc(p.status)}</td>
                    </tr>
                `).join("")}
            </table>
        </div>
    `);
}

function halamanProduk() {
    kerangka("Produk", `
        <div class="product-heading"><div><small>INVENTORY MANAGEMENT</small><h1>Kelola Produk</h1><p>Atur koleksi jam tangan pria, wanita, dan unisex.</p></div><button onclick="formProduk()">＋ Tambah Produk</button></div>
        <div class="product-tools"><input id="filterAdmin" placeholder="Cari nama produk..." oninput="filterTabelAdmin()"><select id="genderAdmin" onchange="filterTabelAdmin()"><option value="">Semua gender</option><option>Pria</option><option>Wanita</option><option>Unisex</option></select><select id="sortAdmin" onchange="filterTabelAdmin()"><option value="default">Urutan default</option><option value="mahal">Harga termahal</option><option value="murah">Harga termurah</option></select></div>

        <div class="table-box">
            <table>
                <tr>
                    <th>Nama</th>
                    <th>Gender</th>
                    <th>Kategori</th>
                    <th>Harga</th>
                    <th>Stok</th>
                    <th>Aksi</th>
                </tr>

                ${produk.map(p => `
                    <tr class="baris-produk" data-nama="${esc(p.name).toLowerCase()}" data-gender="${esc(p.g)}" data-harga="${Number(p.price)}">
                        <td>${esc(p.name)}</td>
                        <td>${esc(p.g)}</td>
                        <td>${esc(p.cat)}</td>
                        <td>${rupiah(p.price)}</td>
                        <td>${esc(p.stock)}</td>
                        <td>
                            <button onclick="formProduk(${Number(p.id)})">
                                Ubah
                            </button>

                            <button class="danger"
                                onclick="hapusProduk(${Number(p.id)})">
                                Hapus
                            </button>
                        </td>
                    </tr>
                `).join("")}
            </table>
        </div>
    `);
}

function filterTabelAdmin() {
    const q = (document.getElementById("filterAdmin")?.value || "").toLowerCase();
    const g = document.getElementById("genderAdmin")?.value || "";
    const sort = document.getElementById("sortAdmin")?.value || "default";
    const tbody = document.querySelector(".table-box table");
    if (!tbody) return;
    const rows = [...tbody.querySelectorAll("tr.baris-produk")];
    rows.sort((a,b) => sort === "mahal" ? Number(b.dataset.harga)-Number(a.dataset.harga) : sort === "murah" ? Number(a.dataset.harga)-Number(b.dataset.harga) : 0);
    rows.forEach(row => {
        row.style.display = row.dataset.nama.includes(q) && (!g || row.dataset.gender === g) ? "" : "none";
        tbody.appendChild(row);
    });
}

function formProduk(id=null) {
    const p = produk.find(x => Number(x.id) === Number(id)) || {
        name:"",
        g:"Unisex",
        cat:"Klasik",
        price:"",
        stock:0,
        desc:"",
        img:"",
        c:"#c9a063",
        d:"#f4ecd8",
        s:"#6b4423"
    };

    kerangka("Form Produk", `
        <h1>${id ? "Ubah Produk" : "Tambah Produk"}</h1>

        <div class="form-box">
            <label>Nama Produk</label>
            <input id="nama" value="${esc(p.name)}">

            <label>Gender</label>
            <select id="gender">
                ${["Pria","Wanita","Unisex"].map(x =>
                    `<option ${x===p.g?"selected":""}>${x}</option>`
                ).join("")}
            </select>

            <label>Kategori</label>
            <select id="kategori">
                ${["Klasik","Sport","Minimalis","Smartwatch"].map(x =>
                    `<option ${x===p.cat?"selected":""}>${x}</option>`
                ).join("")}
            </select>

            <label>Harga</label>
            <input id="harga" type="number" value="${esc(p.price)}">

            <label>Stok</label>
            <input id="stok" type="number" value="${esc(p.stock)}">

            <label>Deskripsi</label>
            <textarea id="deskripsi">${esc(p.desc)}</textarea>

            <label>Link Foto Produk (opsional)</label>
            <input id="foto" value="${esc(p.img)}"
                placeholder="https://alamat-gambar.jpg">

            <label>Atau upload gambar dari komputer (JPG, PNG, WEBP, GIF)</label>
            <input id="fileFoto" type="file"
                accept="image/jpeg,image/png,image/webp,image/gif"
                onchange="previewFoto(event)">
            <img id="previewFoto" class="preview-gambar"
                src="${esc(p.img || '')}" alt="Pratinjau gambar"
                style="${p.img ? '' : 'display:none'}">

            <button onclick="simpanProduk(${Number(id) || 0})">
                Simpan Produk
            </button>

            <button class="secondary" onclick="halamanProduk()">
                Kembali
            </button>
        </div>
    `);
}

function previewFoto(event) {
    const file = event.target.files[0];
    const preview = document.getElementById("previewFoto");
    if (!file) return;

    const tipeDiizinkan = ["image/jpeg", "image/png", "image/webp", "image/gif"];
    if (!tipeDiizinkan.includes(file.type)) {
        alert("Format gambar harus JPG, PNG, WEBP, atau GIF.");
        event.target.value = "";
        return;
    }
    if (file.size > 5 * 1024 * 1024) {
        alert("Ukuran gambar maksimal 5 MB.");
        event.target.value = "";
        return;
    }

    preview.src = URL.createObjectURL(file);
    preview.style.display = "block";
}

async function simpanProduk(id) {
    const p = produk.find(x => Number(x.id) === Number(id));
    let linkGambar = document.getElementById("foto").value.trim();
    const fileGambar = document.getElementById("fileFoto").files[0];

    try {
        // Upload file terpisah agar gambar GIF tetap bergerak dan database hanya menyimpan nama/path.
        if (fileGambar) {
            const form = new FormData();
            form.append("gambar", fileGambar);

            const uploadResponse = await fetch("upload_gambar.php", {
                method: "POST",
                body: form,
                credentials: "same-origin"
            });
            const uploadResult = await uploadResponse.json().catch(() => ({}));
            if (!uploadResponse.ok || !uploadResult.url) {
                throw new Error(uploadResult.error || "Gagal mengunggah gambar.");
            }
            linkGambar = uploadResult.url;
        }

        const data = {
            id:id,
            name:document.getElementById("nama").value,
            g:document.getElementById("gender").value,
            cat:document.getElementById("kategori").value,
            price:document.getElementById("harga").value,
            stock:document.getElementById("stok").value,
            desc:document.getElementById("deskripsi").value,
            img:linkGambar,
            c:p ? p.c : "#c9a063",
            d:p ? p.d : "#f4ecd8",
            s:p ? p.s : "#6b4423"
        };

        await api("save_product", data);
        alert("Produk berhasil disimpan.");
        await dashboard();
        halamanProduk();

    } catch (error) {
        alert(error.message);
    }
}

async function hapusProduk(id) {
    if (!confirm("Yakin ingin menghapus produk ini?")) return;

    try {
        await api("delete_product", {id:id});
        alert("Produk berhasil dihapus.");
        await dashboard();
        halamanProduk();

    } catch (error) {
        alert(error.message);
    }
}

function halamanPesanan() {
    kerangka("Pesanan", `
        <h1>Data Pesanan</h1>

        <div class="table-box">
            <table>
                <tr>
                    <th>Nomor</th>
                    <th>Tanggal</th>
                    <th>Pembeli</th>
                    <th>Nomor HP</th>
                    <th>Alamat</th>
                    <th>Produk</th>
                    <th>Total</th>
                    <th>Pembayaran</th>
                    <th>Status</th>
                </tr>

                ${pesanan.map(p => `
                    <tr>
                        <td>${esc(p.id)}</td>
                        <td>${esc(p.date)}</td>
                        <td>${esc(p.name)}</td>
                        <td>${esc(p.phone)}</td>
                        <td>${esc(p.address ?? p.addr)}</td>
                        <td>
                            ${p.items.map(x =>
                                `${esc(x.name)} x ${esc(x.qty)}`
                            ).join("<br>")}
                        </td>
                        <td>${rupiah(p.total)}</td>
                        <td>${esc(({transfer:"Transfer Bank",qris:"QRIS",ewallet:"E-Wallet",cod:"COD"})[p.payment_method] || "-")}</td>
                        <td>
                            <select onchange="ubahStatus('${esc(p.id)}',this.value)">
                                ${["Baru","Diproses","Dikirim","Selesai","Dibatalkan"].map(s =>
                                    `<option ${s===p.status?"selected":""}>${s}</option>`
                                ).join("")}
                            </select>
                        </td>
                    </tr>
                `).join("")}
            </table>
        </div>
    `);
}

async function ubahStatus(id,status) {
    try {
        await api("set_status", {id:id,status:status});
        alert("Status pesanan berhasil diubah.");
        await dashboard();
        halamanPesanan();

    } catch (error) {
        alert(error.message);
    }
}

// Cek apakah admin sudah login
async function mulai() {
    try {
        const data = await api("me");

        if (data.admin) {
            await dashboard();
        } else {
            tampilLogin();
        }

    } catch (error) {
        tampilLogin();
    }
}

mulai();
</script>

</body>
</html>