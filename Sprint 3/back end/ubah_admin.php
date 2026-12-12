
<?php
session_start();
require_once "config.php";

// Pastikan admin sudah login
if (empty($_SESSION["admin_id"])) {
    header("Location: admin.php");
    exit;
}

$pesan = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($username === "" || $password === "") {
        $pesan = "Username dan password tidak boleh kosong.";

    } elseif (strlen($password) < 8) {
        $pesan = "Password minimal 8 karakter.";

    } else {
        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare(
                "UPDATE admins
                 SET username = ?, password = ?
                 WHERE id = ?"
            );

            $stmt->execute([
                $username,
                $hash,
                $_SESSION["admin_id"]
            ]);

            $pesan = "Akun admin berhasil diperbarui!";

        } catch (PDOException $e) {
            $pesan = "Gagal mengubah akun. Username mungkin sudah digunakan.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Ubah Akun Admin</title>

<style>
body {
    font-family: Arial, sans-serif;
    background: #f3f1ec;
    padding: 30px;
}

.container {
    max-width: 400px;
    margin: 50px auto;
    background: white;
    padding: 25px;
    border-radius: 12px;
}

input {
    width: 100%;
    padding: 12px;
    margin: 10px 0 18px;
    box-sizing: border-box;
}

button {
    background: #b8924a;
    color: white;
    border: none;
    padding: 12px;
    width: 100%;
    cursor: pointer;
}
</style>
</head>

<body>

<div class="container">

    <h2>Ubah Akun Admin</h2>

    <p><?php echo htmlspecialchars($pesan); ?></p>

    <form method="POST">

        <label>Username Baru</label>
        <input
            type="text"
            name="username"
            placeholder="Masukkan username baru"
            required
        >

        <label>Password Baru</label>
        <input
            type="password"
            name="password"
            placeholder="Minimal 8 karakter"
            minlength="8"
            required
        >

        <button type="submit">Simpan Perubahan</button>

    </form>

    <p>
        <a href="admin.php">Kembali ke Dashboard</a>
    </p>

</div>

</body>
</html>
