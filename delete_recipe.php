<?php
// delete_recipe.php?id=3
// GET  -> asks "Are you sure?" (deletes nothing)
// POST -> deletes the recipe. Only the owner (or an admin) may do this.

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

// 2) Load the recipe
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);

$recipe = null;
if ($id) {
    $stmt = $pdo->prepare('SELECT id, user_id, title, image FROM recipes WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $recipe = $stmt->fetch(PDO::FETCH_ASSOC);
}

// 3) Exists? Allowed? (checked on the server for GET and POST)
$problem = null;
if (!$recipe) {
    http_response_code(404);
    $problem = 'not_found';
} elseif (!can_manage_recipe($recipe)) {
    http_response_code(403);
    $problem = 'forbidden';
}

$error = null;

// 4) The real deletion happens only on POST with a valid CSRF token
if ($problem === null && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_is_valid($_POST['csrf_token'] ?? null)) {
        $error = 'Your session has expired. Please try again.';
    } else {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare('DELETE FROM comments WHERE recipe_id = :id');
            $stmt->execute([':id' => (int) $recipe['id']]);

            $stmt = $pdo->prepare('DELETE FROM recipes WHERE id = :id');
            $stmt->execute([':id' => (int) $recipe['id']]);

            $pdo->commit();

            delete_uploaded_image($recipe['image']);   // remove the photo file too
            unset($_SESSION['csrf_token']);
            $_SESSION['flash_success'] = 'The recipe was deleted.';

            header('Location: recipes.php');
            exit;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();                      // undo everything
            }
            error_log($e->getMessage());
            $error = 'Sorry, the recipe could not be deleted. Please try again.';
        }
    }
}

if ($problem === 'not_found') {
    $page_title = 'Recipe not found';
} elseif ($problem === 'forbidden') {
    $page_title = 'Not allowed';
} else {
    $page_title = 'Delete Recipe';
}
require __DIR__ . '/includes/header.php';
?>

<div class="container">

<?php if ($problem === 'not_found'): ?>

    <h1 class="page-title">Recipe not found</h1>
    <p class="no-results">
        This recipe does not exist or was already removed.
        <a href="recipes.php">Browse all recipes</a>.
    </p>

<?php elseif ($problem === 'forbidden'): ?>

    <h1 class="page-title">Not allowed</h1>
    <p class="no-results">
        You can only delete your own recipes.
        <a href="recipe_detail.php?id=<?= (int) $recipe['id'] ?>">Back to the recipe</a>.
    </p>

<?php else: ?>

    <h1 class="page-title">Delete Recipe</h1>

    <?php if ($error): ?>
        <div class="alert alert-error" role="alert">
            <p>Error: <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        </div>
    <?php endif; ?>

    <div class="alert">
        <p>
            Are you sure you want to delete
            <strong>“<?= htmlspecialchars($recipe['title'], ENT_QUOTES, 'UTF-8') ?>”</strong>?
        </p>
        <p>This will also delete its photo and comments. This cannot be undone.</p>
    </div>

    <form action="delete_recipe.php?id=<?= (int) $recipe['id'] ?>" method="POST">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
        <div class="form-actions">
            <button type="submit" class="btn">Yes, delete</button>
            <a class="btn" href="recipe_detail.php?id=<?= (int) $recipe['id'] ?>">Cancel</a>
        </div>
    </form>

<?php endif; ?>

</div>

<?php require __DIR__ . '/includes/footer.php'; ?>