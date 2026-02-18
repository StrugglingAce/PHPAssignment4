<?php
declare(strict_types=1);

require __DIR__ . '/../config/app.php';

if (session_status() === PHP_SESSION_NONE) session_start();

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT user_id, email, password_hash, role, first_name, last_name FROM users WHERE email = :email");
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        $error = "Invalid email or password.";
    } else {
        // Good login: regenerate session id (prevents fixation)
        session_regenerate_id(true);

        $_SESSION['user'] = [
            'user_id' => (int)$user['user_id'],
            'email'   => $user['email'],
            'role'    => $user['role'],
            'name'    => trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')),
        ];

        // Redirect based on role
        if ($user['role'] === 'admin') {
            header('Location: /admin/dashboard.php');
        } else {
            header('Location: /account/index.php');
        }
        exit;
    }
}
?>
<!doctype html>
<html>
<head><meta charset="utf-8"><title>Login</title></head>
<body>
<h2>Login</h2>

<?php if ($error): ?>
  <p style="color:red;"><?= htmlspecialchars($error) ?></p>
<?php endif; ?>

<form method="post">
  <label>Email <input name="email" value="<?= htmlspecialchars($email) ?>" required></label><br>
  <label>Password <input type="password" name="password" required></label><br><br>
  <button type="submit">Login</button>
</form>

<p>No account? <a href="signup.php">Sign up</a></p>
</body>
</html>
