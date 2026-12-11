<?php
// add_comment.php
// Saves a new comment, then sends the user back to the recipe page.

require __DIR__ . '/config/config.php';
require __DIR__ . '/includes/helpers.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Only logged-in members can comment
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Only accept the form (POST), not someone who just opens this address
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: recipes.php');
    exit;
}

// The recipe id comes from the hidden field of the form
$recipe_id = filter_input(INPUT_POST, 'recipe_id', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);

// Does this recipe really exist?
$recipe = false;
if ($recipe_id) {
    $stmt = $pdo->prepare('SELECT id FROM recipes WHERE id = ?');
    $stmt->execute([$recipe_id]);
    $recipe = $stmt->fetch();
}
if (!$recipe) {
    header('Location: recipes.php');
    exit;
}

// Where to go after saving (the comments part of the recipe page)
$back = 'recipe_detail.php?id=' . $recipe_id . '#comments';

$comment = post_text('comment');
$error = null;

if (!csrf_is_valid($_POST['csrf_token'] ?? null)) {
    $error = 'Your session has expired. Please try again.';
} elseif ($comment === '') {
    $error = 'Please write a comment.';
} elseif (mb_strlen($comment) > 1000) {
    $error = 'The comment must be 1000 characters or fewer.';
}

// Save the comment
if ($error === null) {
    try {
        $stmt = $pdo->prepare('INSERT INTO comments (user_id, recipe_id, comment) VALUES (?, ?, ?)');
        $stmt->execute([(int) $_SESSION['user_id'], $recipe_id, $comment]);
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $error = 'Sorry, your comment could not be saved. Please try again.';
    }
}

// Leave the error for includes/comments.php to show
if ($error !== null) {
    $_SESSION['comment_error'] = $error;
}

header('Location: ' . $back);
exit;