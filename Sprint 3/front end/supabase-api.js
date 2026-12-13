// Pengganti api/admin.php, upload_gambar.php, dan session PHP.
// Fungsi api(aksi, data) memakai nama aksi yang sama seperti sebelumnya,
// jadi kode halaman toko dan admin hampir tidak berubah.
// Keamanan ada di database (lihat supabase.sql), bukan di file ini.

// Membersihkan isian config.js: spasi, garis miring di akhir, dan "/rest/v1" yang sering ikut tersalin.
const URL_BERSIH = String(SUPABASE_URL).trim().replace(/\/rest\/v1.*$/i, "").replace(/\/+$/, "");
const KEY_BERSIH = String(SUPABASE_ANON_KEY).trim();

const sb = window.supabase.createClient(URL_BERSIH, KEY_BERSIH);

function cekKonfigurasi() {
    if (SUPABASE_URL.includes("ISI-") || SUPABASE_ANON_KEY.includes("ISI-")) {
        throw new Error("config.js belum diisi dengan URL dan key Supabase.");
    }
    if (!/^https:\/\/[^\/\s]+$/.test(URL_BERSIH)) {
        throw new Error("SUPABASE_URL di config.js salah. Harus berbentuk https://xxxx.supabase.co (tanpa garis miring atau tambahan di belakangnya).");
    }
    if (KEY_BERSIH.length < 20 || /\s/.test(KEY_BERSIH)) {
        throw new Error("SUPABASE_ANON_KEY di config.js salah. Salin ulang Publishable/anon key dari Supabase.");
    }
}

function gagal(error, cadangan) {
    const m = (error && error.message) || "";
    if (/failed to fetch|networkerror/i.test(m)) {
        throw new Error("Tidak dapat terhubung ke server. Periksa koneksi internet.");
    }
    throw new Error(m || cadangan || "Terjadi kesalahan.");
}

function fmtTanggal(s) {
    const d = new Date(s);
    if (isNaN(d)) return s;
    const p = n => String(n).padStart(2, "0");
    return d.getFullYear() + "-" + p(d.getMonth() + 1) + "-" + p(d.getDate()) + " " +
           p(d.getHours()) + ":" + p(d.getMinutes()) + ":" + p(d.getSeconds());
}

// nama kolom database -> nama singkat yang dipakai tampilan
function keTampilan(r) {
    return {
        id: r.id, name: r.name, g: r.gender, cat: r.category,
        price: r.price, stock: r.stock, desc: r.description, img: r.image,
        c: r.case_color, d: r.dial_color, s: r.strap_color
    };
}

async function adalahAdmin() {
    const { data: sesi } = await sb.auth.getSession();
    if (!sesi.session) return false;
    const { data, error } = await sb.rpc("is_admin");
    return !error && data === true;
}

async function wajibAdmin() {
    if (!(await adalahAdmin())) throw new Error("Silakan login terlebih dahulu.");
}

async function api(aksi, data = {}) {
    cekKonfigurasi();

    switch (aksi) {

    case "shop_data": {
        const { data: rows, error } = await sb.from("products").select("*").order("id", { ascending: false });
        if (error) gagal(error, "Gagal mengambil produk.");
        return { products: rows.map(keTampilan) };
    }

    case "checkout": {
        const { data: kode, error } = await sb.rpc("checkout", {
            p_name: data.name, p_phone: data.phone, p_address: data.address,
            p_payment: data.payment_method || "transfer",
            p_items: (data.items || []).map(i => ({ id: i.id, qty: i.qty }))
        });
        if (error) gagal(error, "Pemesanan gagal.");
        return { success: true, order_id: kode };
    }

    case "cek_pesanan": {
        const { data: o, error } = await sb.rpc("cek_pesanan", { p_id: data.id, p_phone: data.phone });
        if (error) gagal(error, "Pesanan tidak ditemukan.");
        o.date = fmtTanggal(o.date);
        return o;
    }

    case "login": {
        // Boleh mengisi USERNAME atau EMAIL
        let email = String(data.username || "").trim();
        if (!email.includes("@")) {
            const { data: e, error: er } = await sb.rpc("login_email", { p_username: email });
            if (er || !e) throw new Error("Username atau password salah.");
            email = e;
        }
        const { error } = await sb.auth.signInWithPassword({ email, password: data.password || "" });
        if (error) throw new Error("Username atau password salah.");
        if (!(await adalahAdmin())) {
            await sb.auth.signOut();
            throw new Error("Akun ini belum terdaftar sebagai admin.");
        }
        return { success: true };
    }

    case "me":
        return { admin: await adalahAdmin() };

    case "logout":
        await sb.auth.signOut();
        return { success: true };

    case "profil_admin": {
        await wajibAdmin();
        const { data: nama } = await sb.rpc("username_saya");
        return { username: nama || "" };
    }

    case "ubah_akun": {
        await wajibAdmin();
        const { data: sesi } = await sb.auth.getSession();
        const email = sesi.session.user.email;
        const cek = await sb.auth.signInWithPassword({ email, password: data.password_lama || "" });
        if (cek.error) throw new Error("Password lama salah.");

        if (data.username_baru) {
            const { error } = await sb.rpc("ubah_username", { p_baru: data.username_baru });
            if (error) gagal(error, "Gagal mengubah username.");
        }
        if (data.password_baru) {
            const { error } = await sb.auth.updateUser({ password: data.password_baru });
            if (error) gagal(error, "Gagal memperbarui password.");
        }
        return { ok: true };
    }

    case "daftar_admin": {
        await wajibAdmin();
        const { data: sesi } = await sb.auth.getSession();
        const { data: daftar, error } = await sb.rpc("daftar_admin");
        if (error) gagal(error, "Gagal mengambil daftar admin.");
        return { admins: daftar || [], saya: sesi.session.user.id };
    }

    case "tambah_admin": {
        await wajibAdmin();
        const username = String(data.username || "").trim();
        const email = String(data.email || "").trim();
        const password = data.password || "";
        if (username.length < 3 || username.length > 50 || /[@\s]/.test(username)) {
            throw new Error("Username 3-50 karakter, tanpa spasi dan tanpa tanda @.");
        }
        if (!email.includes("@")) throw new Error("Email tidak valid.");
        if (password.length < 8) throw new Error("Password minimal 8 karakter.");

        // Klien terpisah supaya sesi admin yang sedang login tidak tertimpa akun baru
        const sb2 = window.supabase.createClient(URL_BERSIH, KEY_BERSIH, {
            auth: { persistSession: false, autoRefreshToken: false, detectSessionInUrl: false, storageKey: "nexus-tambah-admin" }
        });
        const { data: hasil, error } = await sb2.auth.signUp({ email, password });
        if (error) {
            if (/already|registered|exists/i.test(error.message)) throw new Error("Email sudah terdaftar.");
            if (/signups? (are )?(not allowed|disabled)/i.test(error.message)) {
                throw new Error("Pendaftaran dimatikan di Supabase. Aktifkan 'Allow new users to sign up' di Authentication -> Sign In / Providers.");
            }
            gagal(error, "Gagal membuat akun.");
        }
        const user = hasil && hasil.user;
        if (!user || (Array.isArray(user.identities) && user.identities.length === 0)) {
            throw new Error("Email sudah terdaftar.");
        }

        const { error: e2 } = await sb.rpc("daftarkan_admin", { p_user_id: user.id, p_username: username });
        if (e2) gagal(e2, "Gagal mendaftarkan admin.");
        return { success: true, perlu_konfirmasi: !hasil.session };
    }

    case "ada_admin": {
        const { data: ada, error } = await sb.rpc("ada_admin");
        if (error) gagal(error, "Gagal memeriksa admin.");
        return { ada: ada === true };
    }

    case "buat_admin_pertama": {
        const username = String(data.username || "").trim();
        const email = String(data.email || "").trim();
        const password = data.password || "";
        if (username.length < 3 || username.length > 50 || /[@\s]/.test(username)) {
            throw new Error("Username 3-50 karakter, tanpa spasi dan tanpa tanda @.");
        }
        if (!email.includes("@")) throw new Error("Email tidak valid.");
        if (password.length < 8) throw new Error("Password minimal 8 karakter.");

        const sb2 = window.supabase.createClient(URL_BERSIH, KEY_BERSIH, {
            auth: { persistSession: false, autoRefreshToken: false, detectSessionInUrl: false, storageKey: "nexus-admin-pertama" }
        });

        let punyaSesi = false;
        const { data: hasil, error } = await sb2.auth.signUp({ email, password });
        const sudahAda = (error && /already|registered|exists/i.test(error.message)) ||
            (hasil && hasil.user && Array.isArray(hasil.user.identities) && hasil.user.identities.length === 0);

        if (sudahAda) {
            // Email sudah dibuat sebelumnya (misalnya lewat dashboard Supabase): coba masuk dengan password yang sama
            const masuk = await sb2.auth.signInWithPassword({ email, password });
            if (masuk.error) throw new Error("Email sudah terdaftar dengan password berbeda. Isi password yang benar, atau pakai email lain.");
            punyaSesi = true;
        } else if (error) {
            if (/signups? (are )?(not allowed|disabled)/i.test(error.message)) {
                throw new Error("Pendaftaran dimatikan di Supabase. Aktifkan 'Allow new users to sign up' di Authentication -> Sign In / Providers.");
            }
            gagal(error, "Gagal membuat akun.");
        } else {
            punyaSesi = !!(hasil && hasil.session);
        }

        if (!punyaSesi) {
            throw new Error("Supabase masih meminta konfirmasi email. Matikan 'Confirm email' di Authentication -> Sign In / Providers -> Email, lalu hapus akun ini di Authentication -> Users dan coba lagi.");
        }

        const r = await sb2.rpc("daftar_admin_pertama", { p_username: username });
        if (r.error) gagal(r.error, "Gagal mendaftarkan admin.");
        if (r.data !== "ok") throw new Error(r.data);
        return { success: true };
    }

    case "cabut_admin": {
        await wajibAdmin();
        const { error } = await sb.rpc("cabut_admin", { p_user_id: data.user_id });
        if (error) gagal(error, "Gagal mencabut admin.");
        return { success: true };
    }

    case "data": {
        await wajibAdmin();
        const [p, o] = await Promise.all([
            sb.from("products").select("*").order("id", { ascending: false }),
            sb.from("orders").select("*").order("date", { ascending: false })
        ]);
        if (p.error) gagal(p.error);
        if (o.error) gagal(o.error);
        return {
            products: p.data.map(keTampilan),
            orders: o.data.map(x => ({ ...x, date: fmtTanggal(x.date), items: x.items || [] }))
        };
    }

    case "upload_image": {
        await wajibAdmin();
        const file = data.file;
        const ekstensi = { "image/jpeg": "jpg", "image/png": "png", "image/webp": "webp", "image/gif": "gif" }[file.type];
        if (!ekstensi) throw new Error("Format harus JPG, PNG, WEBP, atau GIF.");
        if (file.size > 5 * 1024 * 1024) throw new Error("Ukuran gambar maksimal 5 MB.");
        const acak = crypto.getRandomValues(new Uint8Array(12));
        const nama = "produk_" + Array.from(acak, b => b.toString(16).padStart(2, "0")).join("") + "." + ekstensi;
        const { error } = await sb.storage.from("produk").upload(nama, file, { contentType: file.type });
        if (error) gagal(error, "Gagal mengunggah gambar.");
        return { url: sb.storage.from("produk").getPublicUrl(nama).data.publicUrl };
    }

    case "save_product": {
        await wajibAdmin();
        const id = parseInt(data.id) || 0;
        const nama = String(data.name || "").trim();
        const harga = Number(data.price) || 0;
        const stok = parseInt(data.stock);
        if (!nama || harga <= 0 || isNaN(stok) || stok < 0) {
            throw new Error("Periksa nama, harga, dan stok produk.");
        }
        const baris = {
            name: nama,
            gender: data.g || "Unisex",
            category: data.cat || "Klasik",
            price: harga,
            stock: stok,
            description: data.desc || "",
            image: data.img || "",
            case_color: data.c || "#c9a063",
            dial_color: data.d || "#f4ecd8",
            strap_color: data.s || "#6b4423"
        };
        const q = id > 0
            ? sb.from("products").update(baris).eq("id", id).select()
            : sb.from("products").insert(baris).select();
        const { data: hasil, error } = await q;
        if (error) gagal(error, "Gagal menyimpan produk.");
        if (!hasil || !hasil.length) throw new Error("Produk tidak tersimpan. Pastikan Anda login sebagai admin.");
        return { success: true };
    }

    case "delete_product": {
        await wajibAdmin();
        const { data: hasil, error } = await sb.from("products").delete().eq("id", parseInt(data.id) || 0).select();
        if (error) gagal(error, "Gagal menghapus produk.");
        if (!hasil || !hasil.length) throw new Error("Produk tidak terhapus.");
        return { success: true };
    }

    case "set_status": {
        await wajibAdmin();
        if (!["Baru", "Diproses", "Dikirim", "Selesai", "Dibatalkan"].includes(data.status)) {
            throw new Error("Status tidak valid.");
        }
        const { data: hasil, error } = await sb.from("orders").update({ status: data.status }).eq("id", data.id).select();
        if (error) gagal(error, "Gagal mengubah status.");
        if (!hasil || !hasil.length) throw new Error("Status tidak berubah.");
        return { success: true };
    }

    default:
        throw new Error("Perintah tidak ditemukan.");
    }
}
