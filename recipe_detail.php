<?php
// recipe_detail.php
// Shows ONE recipe: recipe_detail.php?id=3

require __DIR__ . '/config/config.php';
require __DIR__ . '/includes/helpers.php';

// 1) Read the id from the URL: it must be a positive integer
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);

// 2) Load the recipe with its category and author (prepared statement)
$recipe = null;
if ($id) {
    $stmt = $pdo->prepare(
        'SELECT r.id, r.user_id, r.category_id, r.title, r.ingredients, r.instructions,
                r.image, r.created_at, c.name AS category_name, u.username AS author
         FROM recipes r
         JOIN categories c ON c.id = r.category_id
         JOIN users u ON u.id = r.user_id
         WHERE r.id = :id'
    );
    $stmt->execute([':id' => $id]);
    $recipe = $stmt->fetch(PDO::FETCH_ASSOC);   // false if there is no such recipe
}

// 3) Prepare what the page needs. This must happen BEFORE header.php prints any HTML.
if (!$recipe) {
    http_response_code(404);
    $page_title = 'Recipe not found';
} else {
    $page_title = $recipe['title'];

    // Split the ingredients text into lines, trim them and drop empty lines
    $ingredient_lines = array_filter(
        array_map('trim', preg_split('/\R/', $recipe['ingredients'])),
        'strlen'
    );

    $created = (new DateTime($recipe['created_at']))->format('F j, Y');
}

require __DIR__ . '/includes/header.php';
?>

<div class="container">
    <?php if (!$recipe): ?>

        <h1 class="page-title">Recipe not found</h1>
        <p class="no-results">
            This recipe does not exist or was removed.
            <a href="recipes.php">Browse all recipes</a>.
        </p>

    <?php else: ?>

        <a class="back-link" href="recipes.php">&larr; Back to recipes</a>

                <?php if (!empty($_SESSION['flash_success'])): ?>
            <p class="alert alert-success" role="status">
                <?= htmlspecialchars($_SESSION['flash_success'], ENT_QUOTES, 'UTF-8') ?>
            </p>
            <?php unset($_SESSION['flash_success']); ?>
        <?php endif; ?>

        <article class="recipe-detail">
            <div class="recipe-detail-photo">
                <?php if (!empty($recipe['image'])): ?>
                    <img src="uploads/<?= htmlspecialchars($recipe['image'], ENT_QUOTES, 'UTF-8') ?>"
                         alt="<?= htmlspecialchars($recipe['title'], ENT_QUOTES, 'UTF-8') ?>">
                <?php else: ?>
                    <span class="recipe-card-placeholder">No photo yet</span>
                <?php endif; ?>
            </div>

            <h1 class="recipe-title"><?= htmlspecialchars($recipe['title'], ENT_QUOTES, 'UTF-8') ?></h1>

            <p class="recipe-meta">
                <span>
                    Category:
                    <a href="recipes.php?category=<?= (int) $recipe['category_id'] ?>">
                        <?= htmlspecialchars($recipe['category_name'], ENT_QUOTES, 'UTF-8') ?>
                    </a>
                </span>
                <span>By <?= htmlspecialchars($recipe['author'], ENT_QUOTES, 'UTF-8') ?></span>
                <span><?= htmlspecialchars($created, ENT_QUOTES, 'UTF-8') ?></span>
            </p>

                        <?php if (can_manage_recipe($recipe)): ?>
                              <p class="recipe-actions">
                    <a class="btn" href="edit_recipe.php?id=<?= (int) $recipe['id'] ?>">Edit recipe</a>
                    <a class="btn" href="delete_recipe.php?id=<?= (int) $recipe['id'] ?>">Delete recipe</a>
                </p>
            <?php endif; ?>

            <div class="recipe-body">
                <section class="recipe-panel recipe-ingredients">
                    <h2>Ingredients</h2>
                    <ul class="ingredient-list">
                        <?php foreach ($ingredient_lines as $line): ?>
                            <li><?= htmlspecialchars($line, ENT_QUOTES, 'UTF-8') ?></li>
                        <?php endforeach; ?>
                    </ul>
                </section>

                <section class="recipe-panel recipe-instructions">
                    <h2>Preparation</h2>
                    <p><?= nl2br(htmlspecialchars($recipe['instructions'], ENT_QUOTES, 'UTF-8')) ?></p>
                </section>
            </div>
        </article>

        <!-- Temporary placeholder: the comments list and form will be connected here -->
                <section class="recipe-comments" id="comments">
            <h2 class="section-title">Comments</h2>
            <?php
            // The comment list and form live in includes/comments.php.
            // Available there: $pdo, $recipe, the session, csrf_token(), csrf_is_valid(), post_text().
            $comments_file = __DIR__ . '/includes/comments.php';
            if (is_file($comments_file) && filesize($comments_file) > 0) {
                require $comments_file;
            } else {
                echo '<p class="no-results">Comments will appear here soon.</p>';
            }
            ?>
        </section>

    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
