<?php
// recipes.php
// Lists all recipes. Optional filter: recipes.php?category=3

require __DIR__ . '/config/config.php';

// 1) Read the category filter from the URL and make sure it is a positive integer.
//    If it is missing or invalid, $category_id becomes null (= show all recipes).
$category_id = filter_input(INPUT_GET, 'category', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);
if (!$category_id) {
    $category_id = null;
}

// 2) All categories, for the filter buttons (no user input here)
$categories = $pdo->query('SELECT id, name FROM categories ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);

// 3) If a category is selected, load its name for the page title (prepared statement)
$category = null;
if ($category_id !== null) {
    $stmt = $pdo->prepare('SELECT id, name FROM categories WHERE id = :id');
    $stmt->execute([':id' => $category_id]);
    $category = $stmt->fetch(PDO::FETCH_ASSOC);
}

// 4) Load the recipes (with category name and author name)
$sql = 'SELECT r.id, r.title, r.image, c.name AS category_name, u.username AS author
        FROM recipes r
        JOIN categories c ON c.id = r.category_id
        JOIN users u ON u.id = r.user_id';
$params = [];

if ($category_id !== null) {
    $sql .= ' WHERE r.category_id = :category_id';
    $params[':category_id'] = $category_id;
}

$sql .= ' ORDER BY r.created_at DESC, r.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$recipes = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = $category ? $category['name'] : 'Recipes';
require __DIR__ . '/includes/header.php';
?>

<div class="container">
    <h1 class="page-title"><?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?></h1>

    <ul class="category-list filter-list">
        <li>
            <a href="recipes.php" class="<?= $category_id === null ? 'is-active' : '' ?>">All</a>
        </li>
        <?php foreach ($categories as $cat): ?>
            <li>
                <a href="recipes.php?category=<?= (int) $cat['id'] ?>"
                   class="<?= (int) $cat['id'] === $category_id ? 'is-active' : '' ?>">
                    <?= htmlspecialchars($cat['name'], ENT_QUOTES, 'UTF-8') ?>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>

    <?php if (empty($recipes)): ?>
        <p>No recipes found.</p>
    <?php else: ?>
        <p class="result-count"><?= count($recipes) ?> recipe(s)</p>
        <div class="recipe-grid">
            <?php foreach ($recipes as $recipe): ?>
                <?php require __DIR__ . '/includes/recipe_card.php'; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>