<?php
session_start();
require_once "../config.php";

header("Content-Type: application/json; charset=utf-8");

function hasil($data, $status = 200) {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function wajibLogin() {
    if (empty($_SESSION["admin_id"])) {
        hasil(["error" => "Silakan login terlebih dahulu."], 401);
    }
}

$aksi = $_GET["a"] ?? "";
$input = json_decode(file_get_contents("php://input"), true);

if (!is_array($input)) {
    $input = [];
}

try {

    // DATA PRODUK UNTUK HALAMAN TOKO
    if ($aksi === "shop_data") {
        $produk = $pdo->query(
            "SELECT id, name, gender AS g, category AS cat,
             price, stock, description AS `desc`, image AS img,
             case_color AS c, dial_color AS d, strap_color AS s
             FROM products ORDER BY id DESC"
        )->fetchAll();

        hasil(["products" => $produk]);
    }

    // PROSES LOGIN ADMIN
    if ($aksi === "login") {
        $username = trim($input["username"] ?? "");
        $password = $input["password"] ?? "";

        $stmt = $pdo->prepare(
            "SELECT * FROM admins WHERE username = ?"
        );
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        if (!$admin || !password_verify($password, $admin["password"])) {
            hasil(["error" => "Username atau password salah."], 401);
        }

        session_regenerate_id(true);
        $_SESSION["admin_id"] = $admin["id"];

        hasil(["success" => true]);
    }

    // CEK STATUS LOGIN
    if ($aksi === "me") {
        hasil(["admin" => !empty($_SESSION["admin_id"])]);
    }

    // LOGOUT
    if ($aksi === "logout") {
        $_SESSION = [];
        session_destroy();
        hasil(["success" => true]);
    }

    // PEMESANAN DARI HALAMAN TOKO
    if ($aksi === "checkout") {
        $nama = trim($input["name"] ?? "");
        $telepon = trim($input["phone"] ?? "");
        $alamat = trim($input["address"] ?? "");
        $keranjang = $input["items"] ?? [];

        if (!$nama || !$telepon || !$alamat || !is_array($keranjang) || !$keranjang) {
            hasil(["error" => "Lengkapi data pemesanan."], 422);
        }

        $pdo->beginTransaction();

        $items = [];
        $total = 0;

        foreach ($keranjang as $item) {
            $id = (int)($item["id"] ?? 0);
            $jumlah = (int)($item["qty"] ?? 0);

            if ($id <= 0 || $jumlah <= 0) {
                throw new Exception("Data keranjang tidak valid.");
            }

            $stmt = $pdo->prepare(
                "SELECT * FROM products WHERE id = ? FOR UPDATE"
            );
            $stmt->execute([$id]);
            $produk = $stmt->fetch();

            if (!$produk || $produk["stock"] < $jumlah) {
                throw new Exception("Stok produk tidak mencukupi.");
            }

            $subtotal = (float)$produk["price"] * $jumlah;
            $total += $subtotal;

            $items[] = [
                "id" => $id,
                "name" => $produk["name"],
                "qty" => $jumlah,
                "price" => (float)$produk["price"]
            ];

            $update = $pdo->prepare(
                "UPDATE products SET stock = stock - ? WHERE id = ?"
            );
            $update->execute([$jumlah, $id]);
        }

        $kode = "NX" . date("ymdHis") . random_int(100, 999);

        $stmt = $pdo->prepare(
            "INSERT INTO orders
            (id, name, phone, address, items, total, status)
            VALUES (?, ?, ?, ?, ?, ?, 'Baru')"
        );

        $stmt->execute([
            $kode,
            $nama,
            $telepon,
            $alamat,
            json_encode($items, JSON_UNESCAPED_UNICODE),
            $total
        ]);

        $pdo->commit();

        hasil([
            "success" => true,
            "order_id" => $kode
        ]);
    }

    // MULAI BAGIAN KHUSUS ADMIN
    wajibLogin();

    // AMBIL PRODUK DAN PESANAN
    if ($aksi === "data") {
        $produk = $pdo->query(
            "SELECT id, name, gender AS g, category AS cat,
            price, stock, description AS `desc`, image AS img,
            case_color AS c, dial_color AS d, strap_color AS s
            FROM products ORDER BY id DESC"
        )->fetchAll();

        $pesanan = $pdo->query(
            "SELECT * FROM orders ORDER BY date DESC"
        )->fetchAll();

        foreach ($pesanan as &$p) {
            $p["items"] = json_decode($p["items"], true) ?: [];
        }

        hasil([
            "products" => $produk,
            "orders" => $pesanan
        ]);
    }

    // TAMBAH ATAU UBAH PRODUK
    if ($aksi === "save_product") {
        $id = (int)($input["id"] ?? 0);
        $nama = trim($input["name"] ?? "");
        $harga = (float)($input["price"] ?? 0);
        $stok = (int)($input["stock"] ?? 0);

        if (!$nama || $harga <= 0 || $stok < 0) {
            hasil(["error" => "Periksa nama, harga, dan stok produk."], 422);
        }

        $data = [
            $nama,
            $input["g"] ?? "Unisex",
            $input["cat"] ?? "Klasik",
            $harga,
            $stok,
            $input["desc"] ?? "",
            $input["img"] ?? "",
            $input["c"] ?? "#c9a063",
            $input["d"] ?? "#f4ecd8",
            $input["s"] ?? "#6b4423"
        ];

        if ($id > 0) {
            $data[] = $id;

            $stmt = $pdo->prepare(
                "UPDATE products SET
                name=?, gender=?, category=?, price=?, stock=?,
                description=?, image=?, case_color=?, dial_color=?,
                strap_color=? WHERE id=?"
            );
            $stmt->execute($data);
        } else {
            $stmt = $pdo->prepare(
                "INSERT INTO products
                (name, gender, category, price, stock,
                description, image, case_color, dial_color, strap_color)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute($data);
        }

        hasil(["success" => true]);
    }

    // HAPUS PRODUK
    if ($aksi === "delete_product") {
        $id = (int)($input["id"] ?? 0);

        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([$id]);

        hasil(["success" => true]);
    }

    // UBAH STATUS PESANAN
    if ($aksi === "set_status") {
        $id = $input["id"] ?? "";
        $status = $input["status"] ?? "";

        $daftar = ["Baru", "Diproses", "Dikirim", "Selesai", "Dibatalkan"];

        if (!in_array($status, $daftar, true)) {
            hasil(["error" => "Status tidak valid."], 422);
        }

        $stmt = $pdo->prepare(
            "UPDATE orders SET status = ? WHERE id = ?"
        );
        $stmt->execute([$status, $id]);

        hasil(["success" => true]);
    }

    hasil(["error" => "Perintah tidak ditemukan."], 404);

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    hasil(["error" => $e->getMessage()], 500);
}