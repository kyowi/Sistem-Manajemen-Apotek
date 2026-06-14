<?php
require_once '../auth/middleware.php';
checkRole(['buyer']);
require_once '../config/database.php';

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama = $conn->real_escape_string($_POST['nama']);
    $no_hp = $conn->real_escape_string($_POST['no_hp']);
    $alamat = $conn->real_escape_string($_POST['alamat']);
    
    $conn->begin_transaction();
    try {
        $conn->query("UPDATE users SET nama = '$nama' WHERE id = $user_id");
        $conn->query("UPDATE pembeli SET no_hp = '$no_hp', alamat = '$alamat' WHERE user_id = $user_id");
        
        if (!empty($_POST['password'])) {
            $pwd = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $conn->query("UPDATE users SET password = '$pwd' WHERE id = $user_id");
        }
        
        $conn->commit();
        $_SESSION['nama'] = $nama;
        echo "<script>alert('Profil berhasil diperbarui!'); window.location='profile.php';</script>";
    } catch (Exception $e) {
        $conn->rollback();
        echo "<script>alert('Terjadi kesalahan!');</script>";
    }
}

$user = $conn->query("SELECT u.nama, u.username, p.no_hp, p.alamat FROM users u JOIN pembeli p ON u.id = p.user_id WHERE u.id = $user_id")->fetch_assoc();

include '../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white fw-bold">
                <i class="fas fa-user-circle text-primary-green"></i> Profil Saya
            </div>
            <div class="card-body p-4">
                <form action="" method="POST">
                    <div class="mb-3">
                        <label>Username (Tidak bisa diubah)</label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['username']); ?>" readonly disabled>
                    </div>
                    <div class="mb-3">
                        <label>Nama Lengkap</label>
                        <input type="text" name="nama" class="form-control" value="<?php echo htmlspecialchars($user['nama']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label>Nomor HP</label>
                        <input type="text" name="no_hp" class="form-control" value="<?php echo htmlspecialchars($user['no_hp']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label>Alamat Pengiriman</label>
                        <textarea name="alamat" class="form-control" rows="3" required><?php echo htmlspecialchars($user['alamat']); ?></textarea>
                    </div>
                    <div class="mb-4 border-top pt-3 mt-4">
                        <label>Password Baru (Kosongkan jika tidak ingin mengubah)</label>
                        <input type="password" name="password" class="form-control">
                    </div>
                    <button type="submit" class="btn btn-primary-green w-100 py-2">Simpan Perubahan</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
