<?php
// recipes.php
<<<<<<< HEAD
// Lists all recipes. Optional filter: recipes.php?category=3

require __DIR__ . '/config/config.php';

// 1) Read the category filter from the URL and make sure it is a positive integer.
//    If it is missing or invalid, $category_id becomes null (= show all recipes).
=======
// Lists recipes. Optional filters in the URL:
//   recipes.php?category=3   -> only one category
//   recipes.php?q=potato     -> ingredient search
// Both filters can be combined.

require __DIR__ . '/config/config.php';

// 1) Category filter: must be a positive integer, otherwise it is ignored
>>>>>>> e27f330 (Add ingredient search with prepared statements)
$category_id = filter_input(INPUT_GET, 'category', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);
if (!$category_id) {
    $category_id = null;
}

<<<<<<< HEAD
// 2) All categories, for the filter buttons (no user input here)
$categories = $pdo->query('SELECT id, name FROM categories ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);

// 3) If a category is selected, load its name for the page title (prepared statement)
=======
// 2) Search word: must be plain text (not an array), trimmed, max 100 characters
$search = $_GET['q'] ?? '';
if (!is_string($search)) {
    $search = '';
}
$search = mb_substr(trim($search), 0, 100);

// 3) All categories, for the filter buttons (no user input here)
$categories = $pdo->query('SELECT id, name FROM categories ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);

// 4) Name of the selected category (prepared statement)
>>>>>>> e27f330 (Add ingredient search with prepared statements)
$category = null;
if ($category_id !== null) {
    $stmt = $pdo->prepare('SELECT id, name FROM categories WHERE id = :id');
    $stmt->execute([':id' => $category_id]);
    $category = $stmt->fetch(PDO::FETCH_ASSOC);
}

<<<<<<< HEAD
// 4) Load the recipes (with category name and author name)
=======
// 5) Build the recipe query. Only fixed SQL text is added here;
//    user values are sent separately through $params.
>>>>>>> e27f330 (Add ingredient search with prepared statements)
$sql = 'SELECT r.id, r.title, r.image, c.name AS category_name, u.username AS author
        FROM recipes r
        JOIN categories c ON c.id = r.category_id
        JOIN users u ON u.id = r.user_id';
<<<<<<< HEAD
$params = [];

if ($category_id !== null) {
    $sql .= ' WHERE r.category_id = :category_id';
    $params[':category_id'] = $category_id;
}

=======
$where = [];
$params = [];

if ($category_id !== null) {
    $where[] = 'r.category_id = :category_id';
    $params[':category_id'] = $category_id;
}

if ($search !== '') {
    // Escape \ % _ so the visitor's text is searched literally, then add % on both sides
    $where[] = 'r.ingredients LIKE :search';
    $params[':search'] = '%' . addcslashes($search, '\\%_') . '%';
}

if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

>>>>>>> e27f330 (Add ingredient search with prepared statements)
$sql .= ' ORDER BY r.created_at DESC, r.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$recipes = $stmt->fetchAll(PDO::FETCH_ASSOC);

<<<<<<< HEAD
$page_title = $category ? $category['name'] : 'Recipes';
=======
// 6) Page title and heading
if ($search !== '') {
    $page_title = 'Search results';
    $heading = 'Results for “' . $search . '”';
} elseif ($category) {
    $page_title = $category['name'];
    $heading = $category['name'];
} else {
    $page_title = 'Recipes';
    $heading = 'Recipes';
}

>>>>>>> e27f330 (Add ingredient search with prepared statements)
require __DIR__ . '/includes/header.php';
?>

<div class="container">
<<<<<<< HEAD
    <h1 class="page-title"><?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?></h1>
=======
    <h1 class="page-title"><?= htmlspecialchars($heading, ENT_QUOTES, 'UTF-8') ?></h1>

    <form class="hero-search page-search" action="recipes.php" method="GET" role="search">
        <label for="page-search" class="visually-hidden">Search recipes by ingredient</label>
        <input type="search" id="page-search" name="q"
               placeholder="Search by ingredient, e.g. potato"
               maxlength="100"
               value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
        <button type="submit">Search</button>
    </form>
>>>>>>> e27f330 (Add ingredient search with prepared statements)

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
<<<<<<< HEAD
        <p>No recipes found.</p>
    <?php else: ?>
        <p class="result-count"><?= count($recipes) ?> recipe(s)</p>
=======
        <p class="no-results">
            <?php if ($search !== ''): ?>
                No recipes found with the ingredient “<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>”.
                Try another ingredient or <a href="recipes.php">see all recipes</a>.
            <?php else: ?>
                No recipes found.
            <?php endif; ?>
        </p>
    <?php else: ?>
        <p class="result-count">
            <?= count($recipes) ?> recipe(s)
            <?php if ($search !== ''): ?>
                · <a href="recipes.php">Clear search</a>
            <?php endif; ?>
        </p>
>>>>>>> e27f330 (Add ingredient search with prepared statements)
        <div class="recipe-grid">
            <?php foreach ($recipes as $recipe): ?>
                <?php require __DIR__ . '/includes/recipe_card.php'; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<<<<<<< HEAD
<?php require __DIR__ . '/includes/footer.php'; ?>
=======
<?php require __DIR__ . '/includes/footer.php'; ?>

>>>>>>> e27f330 (Add ingredient search with prepared statements)
