<?php
// edit_recipe.php?id=3
// Edits an existing recipe. Only the owner of the recipe (or an admin) may do this.
// The permission check runs on the SERVER, before anything is shown or saved.

require __DIR__ . '/config/config.php';
require __DIR__ . '/includes/helpers.php';
require __DIR__ . '/includes/image_upload.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1) Only logged-in members
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// 2) The recipe id always comes from the URL (the form action keeps ?id=...)
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);

$recipe = null;
if ($id) {
    $stmt = $pdo->prepare(
        'SELECT id, user_id, category_id, title, ingredients, instructions, image
         FROM recipes
         WHERE id = :id'
    );
    $stmt->execute([':id' => $id]);
    $recipe = $stmt->fetch(PDO::FETCH_ASSOC);   // false if there is no such recipe
}

// 3) Does the recipe exist? Is this user allowed to edit it?
$problem = null;   // null = everything is fine, otherwise 'not_found' or 'forbidden'
if (!$recipe) {
    http_response_code(404);
    $problem = 'not_found';
} elseif (!can_manage_recipe($recipe)) {
    http_response_code(403);
    $problem = 'forbidden';
}

$errors = [];
$old = [];
$categories = [];

if ($problem === null) {

    // Start with the values stored in the database
    $old = [
        'title'        => $recipe['title'],
        'category_id'  => (string) $recipe['category_id'],
        'ingredients'  => $recipe['ingredients'],
        'instructions' => $recipe['instructions'],
    ];

    $categories = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        // Replace them with what the user submitted (also used to refill the form on errors)
        $old['title']        = post_text('title');
        $old['category_id']  = post_text('category_id');
        $old['ingredients']  = post_text('ingredients');
        $old['instructions'] = post_text('instructions');

        // CSRF token
        if (!csrf_is_valid($_POST['csrf_token'] ?? null)) {
            $errors[] = 'Your session has expired. Please try again.';
        }

        // Title
        $title_length = mb_strlen($old['title']);
        if ($title_length < 3 || $title_length > 150) {
            $errors[] = 'The title must be between 3 and 150 characters.';
        }

        // Category: must be a number AND exist in the database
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

        // Ingredients and instructions
        if ($old['ingredients'] === '' || mb_strlen($old['ingredients']) > 3000) {
            $errors[] = 'Please enter the ingredients (maximum 3000 characters).';
        }
        $instructions_length = mb_strlen($old['instructions']);
        if ($instructions_length < 10 || $instructions_length > 8000) {
            $errors[] = 'The preparation steps must be between 10 and 8000 characters.';
        }

        // New photo (optional). If the user does not choose one, the old photo stays.
        $new_image = null;
        if (!$errors) {
            $upload = save_uploaded_image($_FILES['image'] ?? []);
            if ($upload['error'] !== null) {
                $errors[] = $upload['error'];
            } else {
                $new_image = $upload['name'];
            }
        }

        // Save. Note: user_id is NOT updated, the owner of a recipe never changes.
        if (!$errors) {
            try {
                $stmt = $pdo->prepare(
                    'UPDATE recipes
                     SET category_id = :category_id, title = :title, ingredients = :ingredients,
                         instructions = :instructions, image = :image
                     WHERE id = :id'
                );
                $stmt->execute([
                    ':category_id'  => $category_id,
                    ':title'        => $old['title'],
                    ':ingredients'  => $old['ingredients'],
                    ':instructions' => $old['instructions'],
                    ':image'        => $new_image ?? $recipe['image'],
                    ':id'           => (int) $recipe['id'],
                ]);

                // The update worked, so the old photo is no longer needed
                if ($new_image !== null) {
                    delete_uploaded_image($recipe['image']);
                }

                unset($_SESSION['csrf_token']);
                $_SESSION['flash_success'] = 'Your recipe was updated.';

                header('Location: recipe_detail.php?id=' . (int) $recipe['id']);
                exit;
            } catch (PDOException $e) {
                error_log($e->getMessage());
                delete_uploaded_image($new_image);   // do not keep a photo that was never saved
                $errors[] = 'Sorry, the recipe could not be updated. Please try again.';
            }
        }
    }
}

if ($problem === 'not_found') {
    $page_title = 'Recipe not found';
} elseif ($problem === 'forbidden') {
    $page_title = 'Not allowed';
} else {
    $page_title = 'Edit Recipe';
}
require __DIR__ . '/includes/header.php';
?>

<div class="container">

<?php if ($problem === 'not_found'): ?>

    <h1 class="page-title">Recipe not found</h1>
    <p class="no-results">
        This recipe does not exist or was removed.
        <a href="recipes.php">Browse all recipes</a>.
    </p>

<?php elseif ($problem === 'forbidden'): ?>

    <h1 class="page-title">Not allowed</h1>
    <p class="no-results">
        You can only edit your own recipes.
        <a href="recipe_detail.php?id=<?= (int) $recipe['id'] ?>">Back to the recipe</a>.
    </p>

<?php else: ?>

    <h1 class="page-title">Edit Recipe</h1>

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

    <!-- Filled by JavaScript (js/script.js) -->
    <div id="form-errors" class="alert alert-error" role="alert" tabindex="-1" hidden></div>

    <form class="recipe-form" id="recipe-form"
          action="edit_recipe.php?id=<?= (int) $recipe['id'] ?>"
          method="POST" enctype="multipart/form-data">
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

            <?php if (!empty($recipe['image'])): ?>
                <p class="form-hint">Current photo:</p>
                <img class="image-preview" src="uploads/<?= htmlspecialchars($recipe['image'], ENT_QUOTES, 'UTF-8') ?>"
                     alt="Current photo of this recipe">
                <p class="form-hint">Choose a new photo only if you want to replace this one.</p>
            <?php endif; ?>

            <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp">
            <p class="form-hint">JPG, PNG or WebP, maximum 1 MB.</p>
            <p class="form-hint">Please upload only photos you own or have permission to use.</p>
            <p class="field-error" id="image-error"></p>
            <img id="image-preview" class="image-preview" alt="Preview of the selected photo" hidden>
        </div>

        <div class="form-group">
            <label for="ingredients">Ingredients</label>
            <textarea id="ingredients" name="ingredients" rows="7" required maxlength="3000"
                      placeholder="One ingredient per line"><?= htmlspecialchars($old['ingredients'], ENT_QUOTES, 'UTF-8') ?></textarea>
            <span class="char-counter" data-counter-for="ingredients"></span>
        </div>

        <div class="form-group">
            <label for="instructions">Preparation</label>
            <textarea id="instructions" name="instructions" rows="9" required minlength="10" maxlength="8000"><?= htmlspecialchars($old['instructions'], ENT_QUOTES, 'UTF-8') ?></textarea>
            <span class="char-counter" data-counter-for="instructions"></span>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn">Save Changes</button>
            <a class="btn" href="recipe_detail.php?id=<?= (int) $recipe['id'] ?>">Cancel</a>
        </div>
    </form>

<?php endif; ?>

</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
