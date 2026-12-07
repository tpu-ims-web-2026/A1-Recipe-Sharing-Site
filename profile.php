<?php
// profile.php
// Showes the logged-in member's own recipes, with links to edit links to edit or delete them.

require 'config/config.php';
require 'includes/helpers.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Only logged-in users have a profile
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = (int) $_SESSION['user_id'];

// Load the member's details from the database
$stmt = $pdo->prepare(
    'SELECT username, created_at 
    FROM users 
    WHERE id = ?'
);
$stmt->execute([$user_id]);
$member = $stmt->fetch(PDO::FETCH_ASSOC);

// The account no longer exists: log out
if (!$member) {
    header('Location: logout.php');
    exit;
}

// Load only this member's recipes (newest first)
$stmt = $pdo->prepare(
    'SELECT r.id, r.title, r.image, c.name AS category_name, u.username AS author
     FROM recipes r
     JOIN categories c ON c.id = r.category_id
     JOIN users u ON u.id = r.user_id
     WHERE r.user_id = :uid
     ORDER BY r.created_at DESC, r.id DESC'
);

$stmt->execute(['uid' => $user_id]);
$recipes = $stmt->fetchAll(PDO::FETCH_ASSOC);

$member_since = (new DateTime($member['created_at']))->format('F j, Y');

$page_title = 'My Profile';
require 'includes/header.php';
?>

<div class="container">
    <section class="profile-header">
        <h1 class="page-title"><?= htmlspecialchars($member['username'], ENT_QUOTES, 'UTF-8') ?></h1>
       
        <div class="profile-stats">
            <div class="profile-stat-box">
                <span class="profile-stat-value"><?= count($recipes) ?></span>
                <span class="profile-stat-label">Recipes shared</span>
            </div>

            <div class="profile-stat-box">
                <span class="profile-stat-value"><?= htmlspecialchars($member_since, ENT_QUOTES, 'UTF-8') ?></span>
                <span class="profile-stat-label">Member since</span>
            </div>
        </div>
    </section>

    <h2 class="section-title">My recipes</h2>

    <?php if (empty($recipes)): ?>
        <p class="no-results">
            You have not shared any recipes yet.
            <a href="submit_recipe.php">Share your first recipe</a>!
        </p>
    <?php else: ?>
        <div class="recipe-grid">
            <?php foreach ($recipes as $recipe): ?>
                <div class="profile-item">
                    <?php require 'includes/recipe_card.php'; ?>
                    <div class="profile-actions">
                        <a href="edit_recipe.php?id=<?= (int) $recipe['id'] ?>">Edit</a>
                        <a href="delete_recipe.php?id=<?= (int) $recipe['id'] ?>">Delete</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require 'includes/footer.php'; ?>