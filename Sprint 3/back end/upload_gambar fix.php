<?php
// Endpoint upload gambar produk NEXUS TIME.
// Simpan file asli agar animasi GIF tidak hilang.
header("Content-Type: application/json; charset=utf-8");
session_start();
if (empty($_SESSION["admin_id"])) {
    http_response_code(401);
    echo json_encode(["error" => "Silakan login sebagai admin terlebih dahulu."]);
    exit;
}

function gagal($pesan, $kode = 400) {
    http_response_code($kode);
    echo json_encode(["error" => $pesan], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST" || empty($_FILES["gambar"])) {
    gagal("File gambar tidak ditemukan.");
}

$file = $_FILES["gambar"];
if ($file["error"] !== UPLOAD_ERR_OK) {
    gagal("Upload gambar gagal. Coba pilih file lagi.");
}
if ($file["size"] > 5 * 1024 * 1024) {
    gagal("Ukuran gambar maksimal 5 MB.");
}

$tipe = (new finfo(FILEINFO_MIME_TYPE))->file($file["tmp_name"]);
$ekstensiDiizinkan = [
    "image/jpeg" => "jpg",
    "image/png"  => "png",
    "image/webp" => "webp",
    "image/gif"  => "gif"
];

if (!isset($ekstensiDiizinkan[$tipe])) {
    gagal("Format harus JPG, PNG, WEBP, atau GIF.");
}

$folder = __DIR__ . DIRECTORY_SEPARATOR . "uploads";
if (!is_dir($folder) && !mkdir($folder, 0755, true)) {
    gagal("Folder uploads tidak dapat dibuat.", 500);
}

$namaFile = "produk_" . bin2hex(random_bytes(12)) . "." . $ekstensiDiizinkan[$tipe];
$tujuan = $folder . DIRECTORY_SEPARATOR . $namaFile;

if (!move_uploaded_file($file["tmp_name"], $tujuan)) {
    gagal("Gambar tidak berhasil disimpan di server.", 500);
}

echo json_encode(["url" => "uploads/" . $namaFile], JSON_UNESCAPED_UNICODE);
