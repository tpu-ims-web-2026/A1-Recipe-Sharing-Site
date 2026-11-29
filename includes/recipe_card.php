<?php
// includes/recipe_card.php
// Prints ONE recipe card.
// Expects a $recipe array with: id, title, image, category_name, author
?>
<article class="recipe-card">
    <a class="recipe-card-image" href="recipe_detail.php?id=<?= (int) $recipe['id'] ?>">
        <?php if (!empty($recipe['image'])): ?>
            <img src="uploads/<?= htmlspecialchars($recipe['image'], ENT_QUOTES, 'UTF-8') ?>"
                 alt="<?= htmlspecialchars($recipe['title'], ENT_QUOTES, 'UTF-8') ?>"
                 loading="lazy">
        <?php else: ?>
            <span class="recipe-card-placeholder">No photo yet</span>
        <?php endif; ?>
    </a>

    <div class="recipe-card-body">
        <span class="recipe-card-category">
            <?= htmlspecialchars($recipe['category_name'], ENT_QUOTES, 'UTF-8') ?>
        </span>
        <h3 class="recipe-card-title">
            <a href="recipe_detail.php?id=<?= (int) $recipe['id'] ?>">
                <?= htmlspecialchars($recipe['title'], ENT_QUOTES, 'UTF-8') ?>
            </a>
        </h3>
        <p class="recipe-card-author">
            by <?= htmlspecialchars($recipe['author'], ENT_QUOTES, 'UTF-8') ?>
        </p>
    </div>
</article>