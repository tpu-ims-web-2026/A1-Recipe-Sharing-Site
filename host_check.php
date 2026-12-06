
<?php
// Temporary hosting test page. Delete after testing.
require __DIR__ . '/includes/image_upload.php';

$result = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $upload = save_uploaded_image($_FILES['image'] ?? []);

    if ($upload['error'] !== null) {
        $result = 'REJECTED: ' . $upload['error'];
    } elseif ($upload['name'] === null) {
        $result = 'No file chosen.';
    } else {
        $path = __DIR__ . '/uploads/' . $upload['name'];
        $saved = is_file($path) && is_readable($path) && filesize($path) > 0;
        delete_uploaded_image($upload['name']);
        $deleted = !is_file($path);
        $result = ($saved ? 'SAVE OK' : 'SAVE FAILED') . ' / ' . ($deleted ? 'DELETE OK' : 'DELETE FAILED');
    }
}

$checks = [
    'PHP version'         => PHP_VERSION,
    'pdo_mysql'           => extension_loaded('pdo_mysql') ? 'yes' : 'NO',
    'mbstring'            => extension_loaded('mbstring') ? 'yes' : 'NO',
    'fileinfo'            => extension_loaded('fileinfo') ? 'yes' : 'NO',
    'Argon2id available'  => in_array('argon2id', password_algos(), true) ? 'yes' : 'no',
    'upload_max_filesize' => ini_get('upload_max_filesize'),
    'post_max_size'       => ini_get('post_max_size'),
    'uploads/ writable'   => is_writable(__DIR__ . '/uploads') ? 'yes' : 'NO',
    'HTTPS'               => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'yes' : 'no',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Host check</title>
</head>
<body>
<h1>Host check (temporary page)</h1>
<table border="1" cellpadding="6">
    <?php foreach ($checks as $name => $value): ?>
        <tr>
            <td><?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8') ?></td>
        </tr>
    <?php endforeach; ?>
</table>

<h2>Photo upload test</h2>
<?php if ($result !== null): ?>
    <p><strong><?= htmlspecialchars($result, ENT_QUOTES, 'UTF-8') ?></strong></p>
<?php endif; ?>
<form method="POST" enctype="multipart/form-data">
    <input type="file" name="image" accept="image/jpeg,image/png,image/webp">
    <button type="submit">Test upload</button>
</form>
</body>
</html>
