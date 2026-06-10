<?php
$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "db_pohon";

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}

$message = "";
$status = "";
$result_data = null;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $nama_pohon   = trim($_POST['name_local']);
    $nama_ilmiah  = trim($_POST['name_scientific']);
    $tinggi_pohon = $_POST['height_m'];
    $diameter     = $_POST['diameter_cm'];
    $nama_clean = strtoupper(str_replace(' ', '-', $nama_pohon));

    try {
        $stmt_count = $pdo->prepare("SELECT COUNT(*) FROM trees WHERE name_local = :name_local");
        $stmt_count->execute([':name_local' => $nama_pohon]);
        $pohon_sejenis = $stmt_count->fetchColumn();

        $nomor_urut = $pohon_sejenis + 1;
        $id_pohon = "POHON-" . $nama_clean . "-" . $nomor_urut;

        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $file_tmp  = $_FILES['photo']['tmp_name'];
            $file_name = $_FILES['photo']['name'];
            $file_ext  = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

            $allowed_ext = ['jpg', 'jpeg', 'png'];
            if (!in_array($file_ext, $allowed_ext)) {
                throw new Exception("JPG PNG");
            }

            $new_photo_name = $id_pohon . "." . $file_ext;
            $upload_dir     = "uploads/";
            
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }

            $photo_path = $upload_dir . $new_photo_name;

            if (move_uploaded_file($file_tmp, $photo_path)) {
                
                $sql = "INSERT INTO trees (id_pohon, name_local, name_scientific, height_m, diameter_cm, photo_path) 
                        VALUES (:id_pohon, :name_local, :name_scientific, :height_m, :diameter_cm, :photo_path)";
                
                $stmt_insert = $pdo->prepare($sql);
                $stmt_insert->execute([
                    ':id_pohon'        => $id_pohon,
                    ':name_local'      => $nama_pohon,
                    ':name_scientific' => !empty($nama_ilmiah) ? $nama_ilmiah : null,
                    ':height_m'        => $tinggi_pohon,
                    ':diameter_cm'     => $diameter,
                    ':photo_path'      => $photo_path
                ]);

                $status = "success";
                $message = "Berhasil! Data pohon baru telah disimpan ke database.";
                
                $result_data = [
                    'id_pohon'        => $id_pohon,
                    'name_local'      => $nama_pohon,
                    'name_scientific' => !empty($nama_ilmiah) ? $nama_ilmiah : '-',
                    'height_m'        => $tinggi_pohon,
                    'diameter_cm'     => $diameter,
                    'photo_path'      => $photo_path
                ];

            } else {
                throw new Exception("Gagal memindahkan file foto ke folder server.");
            }
        } else {
            throw new Exception("Wajib mengunggah foto kondisi pohon.");
        }

    } catch (Exception $e) {
        $status = "danger";
        $message = "Gagal memproses data: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Form Pengelolaan Pohon</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            
            <?php if (!empty($message)): ?>
                <div class="alert alert-<?= $status; ?> alert-dismissible fade show" role="alert">
                    <?= $message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <div class="card shadow-sm mb-4">
                <div class="card-header bg-success text-white">
                    <h5 class="card-title mb-0">Form Input Data Pohon</h5>
                </div>
                <div class="card-body">
                    <form action="" method="POST" enctype="multipart/form-data">
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Nama Lokal</label>
                                <input type="text" name="name_local" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Nama Ilmiah (Opsional)</label>
                                <input type="text" name="name_scientific" class="form-control">
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Tinggi/Panjang Pohon (Meter)</label>
                                <input type="number" step="0.01" name="height_m" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Diameter Batang (Centimeter)</label>
                                <input type="number" step="0.01" name="diameter_cm" class="form-control" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Foto Kondisi Pohon</label>
                            <input type="file" name="photo" class="form-control" accept="image/*" required>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-success">Save | Generate QR (Simulasi)</button>
                        </div>
                    </form>
                </div>
            </div>

            <?php if ($result_data !== null): ?>
                <div class="card shadow-sm border-success">
                    <div class="card-header bg-light">
                        <h5 class="card-title text-success mb-0">Data PHP:</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-bordered mb-0">
                            <tr>
                                <th width="35%">ID Pohon</th>
                                <td class="fw-bold text-primary"><?= htmlspecialchars($result_data['id_pohon']); ?></td>
                            </tr>
                            <tr>
                                <th>Nama Lokal</th>
                                <td><?= htmlspecialchars($result_data['name_local']); ?></td>
                            </tr>
                            <tr>
                                <th>Nama Ilmiah</th>
                                <td><em><?= htmlspecialchars($result_data['name_scientific']); ?></em></td>
                            </tr>
                            <tr>
                                <th>Tinggi Pohon</th>
                                <td><?= htmlspecialchars($result_data['height_m']); ?> Meter</td>
                            </tr>
                            <tr>
                                <th>Diameter Batang</th>
                                <td><?= htmlspecialchars($result_data['diameter_cm']); ?> Cm</td>
                            </tr>
                            <tr>
                                <th>Nama File Foto</th>
                                <td><?= htmlspecialchars($result_data['photo_path']); ?></td>
                            </tr>
                        </table>
                    </div>
                </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>