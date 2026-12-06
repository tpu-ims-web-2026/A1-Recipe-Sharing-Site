
<?php
// recipes.php
// Lists all recipes.
// Optional filters:
// recipes.php?category=3
// recipes.php?q=potato
// Both filters can be combined.

require __DIR__ . '/config/config.php';

// 1) Category filter
$category_id = filter_input(INPUT_GET, 'category', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);

if (!$category_id) {
    $category_id = null;
}

// 2) Search word
$search = $_GET['q'] ?? '';

if (!is_string($search)) {
    $search = '';
}

$search = mb_substr(trim($search), 0, 100);

// 3) Load all categories
$categories = $pdo->query(
    'SELECT id, name FROM categories ORDER BY id'
)->fetchAll(PDO::FETCH_ASSOC);

// 4) Get selected category name
$category = null;

if ($category_id !== null) {
    $stmt = $pdo->prepare(
        'SELECT id, name FROM categories WHERE id = :id'
    );

    $stmt->execute([':id' => $category_id]);
    $category = $stmt->fetch(PDO::FETCH_ASSOC);
}

// 5) Build recipe query
$sql = 'SELECT r.id, r.title, r.image,
               c.name AS category_name,
               u.username AS author
        FROM recipes r
        JOIN categories c ON c.id = r.category_id
        JOIN users u ON u.id = r.user_id';

$where = [];
$params = [];

if ($category_id !== null) {
    $where[] = 'r.category_id = :category_id';
    $params[':category_id'] = $category_id;
}

if ($search !== '') {
    $where[] = 'r.ingredients LIKE :search';
    $params[':search'] = '%' . addcslashes($search, '\\%_') . '%';
}

if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

$sql .= ' ORDER BY r.created_at DESC, r.id DESC';

// 6) Execute query
$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$recipes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 7) Page title and heading
if ($search !== '') {
    $page_title = 'Search results';
    $heading = 'Results for "' . $search . '"';
} elseif ($category) {
    $page_title = $category['name'];
    $heading = $category['name'];
} else {
    $page_title = 'Recipes';
    $heading = 'Recipes';
}

// 8) Header
require __DIR__ . '/includes/header.php';
?>

<div class="container">

    <h1 class="page-title">
        <?= htmlspecialchars($heading, ENT_QUOTES, 'UTF-8') ?>
    </h1>

    <?php if (!empty($_SESSION['flash_success'])): ?>
        <p class="alert alert-success" role="status">
            <?= htmlspecialchars($_SESSION['flash_success'], ENT_QUOTES, 'UTF-8') ?>
        </p>
        <?php unset($_SESSION['flash_success']); ?>
    <?php endif; ?>

    <!-- Ingredient search -->
    <form class="hero-search page-search"
          action="recipes.php"
          method="GET"
          role="search">

        <label for="page-search" class="visually-hidden">
            Search recipes by ingredient
        </label>

        <input
            type="search"
            id="page-search"
            name="q"
            placeholder="Search by ingredient, e.g. potato"
            maxlength="100"
            value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
        >

        <button type="submit">Search</button>
    </form>

    <!-- Category filters -->
    <ul class="category-list filter-list">

        <li>
            <a href="recipes.php"
               class="<?= $category_id === null ? 'is-active' : '' ?>">
                All
            </a>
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

    <!-- Recipe results -->
    <?php if (empty($recipes)): ?>

        <p class="no-results">

            <?php if ($search !== ''): ?>

                No recipes found with the ingredient
                "<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>".

                Try another ingredient or
                <a href="recipes.php">see all recipes</a>.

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

        <div class="recipe-grid">

            <?php foreach ($recipes as $recipe): ?>

                <?php require __DIR__ . '/includes/recipe_card.php'; ?>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

