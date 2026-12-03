<?php
// submit_recipe.php
// "Share a Recipe": shows the form and saves a new recipe.

require __DIR__ . '/config/config.php';
require __DIR__ . '/includes/helpers.php';
require __DIR__ . '/includes/image_upload.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Only logged-in members can share recipes. This is checked on the server.
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$errors = [];
$old = [
    'title'        => '',
    'category_id'  => '',
    'ingredients'  => '',
    'instructions' => '',
];

// Categories for the drop-down list (no user input here)
$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Read the text fields. $old is also used to refill the form if there is an error.
    $old['title']        = post_text('title');
    $old['category_id']  = post_text('category_id');
    $old['ingredients']  = post_text('ingredients');
    $old['instructions'] = post_text('instructions');

    // 1) CSRF token
    if (!csrf_is_valid($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Your session has expired. Please try again.';
    }

    // 2) Title
    $title_length = mb_strlen($old['title']);
    if ($title_length < 3 || $title_length > 150) {
        $errors[] = 'The title must be between 3 and 150 characters.';
    }

    // 3) Category: must be a number AND exist in the database
    $category_id = filter_var($old['category_id'], FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1],
    ]);
    $category_exists = false;
    if ($category_id !== false) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE id = :id');
        $stmt->execute([':id' => $category_id]);
        $category_exists = (int) $stmt->fetchColumn() > 0;
    }
    if (!$category_exists) {
        $errors[] = 'Please choose a category.';
    }

    // 4) Ingredients and instructions
    if ($old['ingredients'] === '' || mb_strlen($old['ingredients']) > 3000) {
        $errors[] = 'Please enter the ingredients (maximum 3000 characters).';
    }
    $instructions_length = mb_strlen($old['instructions']);
    if ($instructions_length < 10 || $instructions_length > 8000) {
        $errors[] = 'The preparation steps must be between 10 and 8000 characters.';
    }

    // 5) Photo (optional). Only checked and saved when everything above is fine.
    //    (Browsers never remember a chosen file, so after an error the user picks it again.)
    $image_name = null;
    if (!$errors) {
        $upload = save_uploaded_image($_FILES['image'] ?? []);
        if ($upload['error'] !== null) {
            $errors[] = $upload['error'];
        } else {
            $image_name = $upload['name'];
        }
    }

    // 6) Save the recipe. The owner is ALWAYS the logged-in user from the session,
    //    never a value sent by the form.
    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO recipes (user_id, category_id, title, ingredients, instructions, image)
                 VALUES (:user_id, :category_id, :title, :ingredients, :instructions, :image)'
            );
            $stmt->execute([
                ':user_id'      => (int) $_SESSION['user_id'],
                ':category_id'  => $category_id,
                ':title'        => $old['title'],
                ':ingredients'  => $old['ingredients'],
                ':instructions' => $old['instructions'],
                ':image'        => $image_name,
            ]);
            $new_id = (int) $pdo->lastInsertId();

            unset($_SESSION['csrf_token']);                       // a new token for the next form
            $_SESSION['flash_success'] = 'Your recipe was published!';

            // Redirect so that refreshing the page does not save the recipe twice
            header('Location: recipe_detail.php?id=' . $new_id);
            exit;
        } catch (PDOException $e) {
            error_log($e->getMessage());                          // details go to the server log only
            if ($image_name !== null) {
                @unlink(__DIR__ . '/uploads/' . $image_name);     // do not keep a photo without a recipe
            }
            $errors[] = 'Sorry, the recipe could not be saved. Please try again.';
        }
    }
}

$page_title = 'Share a Recipe';
require __DIR__ . '/includes/header.php';
?>

<div class="container">
    <h1 class="page-title">Share a Recipe</h1>

    <?php if ($errors): ?>
        <div class="alert alert-error" role="alert">
            <p>Error: please fix the following.</p>
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <!-- Filled by JavaScript (step 5.2) -->
    <div id="form-errors" class="alert alert-error" role="alert" tabindex="-1" hidden></div>

    <form class="recipe-form" id="recipe-form" action="submit_recipe.php" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">

        <div class="form-group">
            <label for="title">Recipe title</label>
            <input type="text" id="title" name="title" required minlength="3" maxlength="150"
                   value="<?= htmlspecialchars($old['title'], ENT_QUOTES, 'UTF-8') ?>">
            <span class="char-counter" data-counter-for="title"></span>
        </div>

        <div class="form-group">
            <label for="category_id">Category</label>
            <select id="category_id" name="category_id" required>
                <option value="">Choose a category</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int) $cat['id'] ?>"
                        <?= (string) $cat['id'] === $old['category_id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat['name'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="image">Photo (optional)</label>
            <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp">
            <p class="form-hint">JPG, PNG or WebP, maximum 1 MB.</p>
            <p class="form-hint">Please upload only photos you own or have permission to use.</p>
            <p class="field-error" id="image-error"></p>
            <img id="image-preview" class="image-preview" alt="Preview of the selected photo" hidden>
        </div>

        <div class="form-group">
            <label for="ingredients">Ingredients</label>
            <textarea id="ingredients" name="ingredients" rows="7" required maxlength="3000"
                      placeholder="One ingredient per line, for example:&#10;2 eggs&#10;1 cup of milk&#10;1 cup of flour"><?= htmlspecialchars($old['ingredients'], ENT_QUOTES, 'UTF-8') ?></textarea>
            <span class="char-counter" data-counter-for="ingredients"></span>
        </div>

        <div class="form-group">
            <label for="instructions">Preparation</label>
            <textarea id="instructions" name="instructions" rows="9" required minlength="10" maxlength="8000"
                      placeholder="Explain how to prepare the recipe in your own words."><?= htmlspecialchars($old['instructions'], ENT_QUOTES, 'UTF-8') ?></textarea>
            <span class="char-counter" data-counter-for="instructions"></span>
        </div>

        <button type="submit" class="btn">Submit Recipe</button>
    </form>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
