<?php
declare(strict_types=1);

require __DIR__ . '/../db/database.php';
require __DIR__ . '/../views/header.php';

if (session_status() === PHP_SESSION_NONE) session_start();

$error = '';
$message = '';
$action = $_POST['action'] ?? '';


if ($action === 'logout') {
    unset($_SESSION['customer_user']);
    // Refresh page to show login screen
    header("Location: register_product.php");
    exit;
}

if ($action === 'login_customer') {
    $email = trim($_POST['email'] ?? '');
    
    if ($email === '') {
        $error = "Please enter an email address.";
    } else {
        $stmt = $db->prepare("SELECT * FROM customers WHERE email = :email");
        $stmt->execute(['email' => $email]);
        $customer = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($customer) {
            $_SESSION['customer_user'] = $customer; // Login success!
        } else {
            $error = "Customer email not found.";
        }
    }
}

if ($action === 'register_product') {
    $productCode = $_POST['productCode'] ?? '';
    $customerID = $_SESSION['customer_user']['customerID'] ?? 0;

    if ($productCode && $customerID) {
        $check = $db->prepare("SELECT * FROM registrations WHERE customerID = :cid AND productCode = :pc");
        $check->execute(['cid' => $customerID, 'pc' => $productCode]);
        
        if ($check->fetch()) {
            $error = "You have already registered this product.";
        } else {
            $date = date('Y-m-d H:i:s');
            $stmt = $db->prepare("INSERT INTO registrations (customerID, productCode, registrationDate) VALUES (:cid, :pc, :date)");
            $stmt->execute([
                'cid' => $customerID, 
                'pc' => $productCode, 
                'date' => $date
            ]);
            $message = "Product ({$productCode}) was registered successfully.";
        }
    } else {
        $error = "Invalid registration data.";
    }
}

$products = [];
if (isset($_SESSION['customer_user'])) {
    $products = $db->query("SELECT productCode, name FROM products ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
}
?>

<div class="container mt-4" style="max-width: 600px;">

    <?php if (!isset($_SESSION['customer_user'])): ?>
        
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0">Customer Login</h4>
            </div>
            <div class="card-body">
                <p>You must login before you can register a product.</p>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <form method="post" action="register_product.php">
                    <input type="hidden" name="action" value="login_customer">
                    
                    <div class="mb-3">
                        <label class="form-label">Email:</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>

                    <button type="submit" class="btn btn-primary">Login</button>
                </form>
            </div>
        </div>

    <?php else: ?>

        <h2 class="mb-3">Register Product</h2>

        <?php if ($message): ?>
            <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="card shadow-sm">
            <div class="card-body">
                <p class="mb-3">
                    <strong>Customer:</strong> 
                    <?= htmlspecialchars($_SESSION['customer_user']['firstName'] . ' ' . $_SESSION['customer_user']['lastName']) ?>
                </p>

                <form method="post" action="register_product.php">
                    <input type="hidden" name="action" value="register_product">

                    <div class="mb-3">
                        <label class="form-label">Product</label>
                        <select name="productCode" class="form-select">
                            <?php foreach ($products as $p): ?>
                                <option value="<?= htmlspecialchars($p['productCode']) ?>">
                                    <?= htmlspecialchars($p['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary">Register Product</button>
                    
                    <button type="submit" name="action" value="logout" class="btn btn-link text-danger" formnovalidate>
                        Log out
                    </button>
                </form>
            </div>
        </div>

    <?php endif; ?>

</div>

<?php require __DIR__ . '/../views/footer.php'; ?>