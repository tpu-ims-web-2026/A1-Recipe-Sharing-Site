<?php
// includes/comments.php
// Shows the comments of one recipe and, for logged-in members, the comment form.

//Load the comments of this recipe (oldest first)
$stmt = $pdo->prepare(
    'SELECT c.comment, c.created_at,u.username
     FROM comments c
     JOIN users u ON u.id = c.user_id
     WHERE c.recipe_id = ?
     ORDER BY c.created_at ASC, c.id ASC'
);
$stmt->execute([(int) $recipe['id']]);
$comments = $stmt->fetchAll(PDO::FETCH_ASSOC);

//An error message left by add_comment.php (it is shown onle once)
$comment_error = $_SESSION['comment_error'] ?? null;
unset($_SESSION['comment_error']);
?>

<?php if ($comment_error): ?>
    <p class="comment-error" role="alert"><?= htmlspecialchars($comment_error, ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>

<?php if (empty($comments)): ?>
    <p class="no-results">No comments yet. Be the first to comment!</p>
<?php else: ?>
    <ul class="comment-list">
        <?php foreach ($comments as $c): ?>
            <li class="comment">
                <p class="comment-meta">
                    <strong><?=htmlspecialchars($c['username'],ENT_QUOTES, 'UTF-8') ?></strong>
                    <span><?= htmlspecialchars((new DateTime($c['created_at']))->format('F j, Y'), ENT_QUOTES, 'UTF-8') ?></span>
                </p>
                <p class="comment-text"><?= nl2br(htmlspecialchars($c['comment'], ENT_QUOTES, 'UTF-8')) ?></p>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<?php if (isset($_SESSION['user_id'])): ?>
    <form class="comment-form" action="add_comment.php" method="post">            
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="recipe_id" value="<?= (int) $recipe['id'] ?>">
        
        <label for="comment">Add a comment</label>
        <textarea id="comment" name="comment" rows="4" maxlength="1000" required></textarea>

        <button type="submit">Post comment</button>
    </form>
<?php else: ?>
    <p class="no-results">
        <a href="login.php">Log in</a> or <a href="register.php">register</a> to leave a comment.
    </p>
<?php endif; ?>    