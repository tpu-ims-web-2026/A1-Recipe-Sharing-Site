<?php
$page_title = 'Home';
require __DIR__ . '/config/config.php';
require __DIR__ . '/includes/header.php';

// Load all categories (no user input here, so query() is safe)
$categories = $pdo->query('SELECT id, name FROM categories ORDER BY id')->fetchAll();
?>

<section class="hero">
    <div class="hero-content">
        <h1>GOOD FOOD, GOOD MOOD!</h1>
        <p class="hero-subtitle">Made with love, share with Crumbly.</p>

        <form class="hero-search" action="recipes.php" method="GET" role="search">
            <label for="hero-search" class="visually-hidden">Search recipes by ingredient</label>
            <input type="search" id="hero-search" name="q"
                   placeholder="Search by ingredient, e.g. potato"
                   maxlength="100" required>
            <button type="submit">Search</button>
        </form>
    </div>
</section>

<section id="categories">
    <div class="container">
        <h2 class="section-title">Categories</h2>

        <?php if (empty($categories)): ?>
            <p>No categories yet.</p>
        <?php else: ?>
            <ul class="category-list">
                <?php foreach ($categories as $category): ?>
                    <li>
                        <a href="recipes.php?category=<?= (int) $category['id'] ?>">
                            <?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>