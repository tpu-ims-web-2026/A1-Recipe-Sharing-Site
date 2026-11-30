<?php

//Checks the username/email and password, and starts a session if they are correct. 

require 'config/config.php';
if (session_status() === PHP_SESSION_NONE){
    session_start();
}

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$errors = [];
$identifier = '';
$registered = isset($_GET['registered']);


if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim($_POST['identifier'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if ($identifier === '' || $password === '') {
        $errors[] = 'Please fill in all fields.';
    }
    
    if (empty($errors)) {
        $stmt = $pdo->prepare('SELECT id,username,password,role FROM users WHERE username = ? OR email = ? LIMIT 1');
        $stmt->execute([$identifier,$identifier]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
        if ($user && password_verify($password,$user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
    
            header('Location: index.php');
            exit;
        } else {
            $errors[] = 'Invalid username/email or password.';
        }
    
    }

}

$page_title = 'Login';
require 'includes/header.php';
?>

<section class="form-card">
    <h1>Login</h1>

    <?php if ($registered): ?>
        <p class="form-success">Registration successful! You can log in now.</p>
    <?php endif; ?>
    
    <?php if(!empty($errors)): ?>
        <ul class="form-errors">
            <?php foreach ($errors as $error): ?>
                <li><?= htmlspecialchars($error,ENT_QUOTES, 'UTF-8') ?></li>
            <?php endforeach; ?>
        </ul>        
    <?php endif; ?>

    <form method="post" action="login.php">
        <label for="identifier">Username or email</label>
        <input type="text" id ="identifier" name="identifier"
               value="<?= htmlspecialchars($identifier, ENT_QUOTES, 'UTF-8') ?>" required>
        
        <label for="password">Password</label>
        <input type="password" id="password" name="password" required>

        <button type="submit">Login</button>
    </form>

    <p>Don't have an account? <a href="register.php">Register</a></p>
</section>    

<?php require 'includes/footer.php'; ?>


