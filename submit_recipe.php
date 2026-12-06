<?php
// submit_recipe.php
// Lets a logged-in user share a new recipe,with an optional photo.

require 'config/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Only logged-in users can share recipes
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

//Categories for the dropdown list
$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);

$errors = [];
$title = '';
$category_id = 0;
$ingredients = '';
$instructions = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $category_id = (int) ($_POST['category_id'] ?? 0);
    $ingredients = trim($_POST['ingredients'] ?? '');
    $instructions = trim($_POST['instructions'] ?? '');

    if ($title === '' || $ingredients === '' || $instructions === '') {
        $errors[] = 'Please fill in all fields.';
    }
    if (mb_strlen($title) > 150) {
        $errors[] = 'The title must be 150 characters or fewer.';
    }

    // Check that the chosen category really exists
    $stmt = $pdo->prepare('SELECT id FROM categories WHERE id = ?');
    $stmt->execute([$category_id]);
    if (!$stmt->fetch()) {
        $errors[] = 'Please choose a category.';
    }

    // Photo upload (optional)
    $image_name = null;

    if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'The photo could not be uploaded.';
        } elseif ($_FILES['image']['size'] > 2 * 1024 * 1024) {
            $errors[] = 'The photo must be smaller than 2 MB.';
        } else {
            // Check the REAL file type, not the name the visitor gave it
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($_FILES['image']['tmp_name']);
            $allowed = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp',
            ];

            if (!isset($allowed[$mime])) {
                $errors[] = 'Only JPG, PNG or WEBP photos are allowed.';
            } else {
                // Random file name, so nobody can overwrite or guess other files
                $image_name = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
            }
        }
    }

    // Save the photo
    if (empty($errors) && $image_name !== null) {
        $target = __DIR__ . '/uploads/' . $image_name;
        if (!move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
            $errors[] = 'The photo could not be saved.';
        }
    }

    // Save the recipe
    if (empty($errors)) {
        $stmt = $pdo->prepare(
            'INSERT INTO recipes (user_id, category_id, title, ingredients, instructions, image)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$_SESSION['user_id'], $category_id, $title, $ingredients, $instructions, $image_name]);

        header('Location: recipe_detail.php?id=' . $pdo->lastInsertId());
        exit;
    }
}

$page_title = 'Share a Recipe';
require 'includes/header.php';
?>

<section class="form-card form-card-wide">
    <h1>Share a recipe</h1>

    <?php if (!empty($errors)): ?>
        <ul class="form-errors">
            <?php foreach ($errors as $error): ?>
                <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form method="post" action="submit_recipe.php" enctype="multipart/form-data">
        <label for="title">Title</label>
        <input type="text" id="title" name="title" maxlength="150"
               value="<?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>" required>

        <label for="category_id">Category</label>
        <select id="category_id" name="category_id" required>
            <option value="">Choose a category</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= (int) $cat['id'] ?>"
                    <?= (int) $cat['id'] === $category_id ? 'selected' : '' ?>>
                    <?= htmlspecialchars($cat['name'], ENT_QUOTES, 'UTF-8') ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label for="ingredients">Ingredients (one per line)</label>
        <textarea id="ingredients" name="ingredients" rows="6" required><?= htmlspecialchars($ingredients, ENT_QUOTES, 'UTF-8') ?></textarea>

        <label for="instructions">Preparation</label>
        <textarea id="instructions" name="instructions" rows="8" required><?= htmlspecialchars($instructions, ENT_QUOTES, 'UTF-8') ?></textarea>

        <label for="image">Photo (optional, JPG, PNG or WEBP, max 2 MB)</label>
        <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp">

        <button type="submit">Share recipe</button>
    </form>
</section>

<?php require 'includes/footer.php'; ?>