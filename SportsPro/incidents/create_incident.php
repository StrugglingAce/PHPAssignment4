<?php
declare(strict_types=1);

require __DIR__ . '/../db/database.php';
require __DIR__ . '/../views/header.php';

if (session_status() === PHP_SESSION_NONE) session_start();

$action = $_POST['action'] ?? '';
$email = $_POST['email'] ?? '';
$message = '';
$error = '';


if ($action === 'get_customer') {
    if ($email) {
        $stmt = $db->prepare("SELECT * FROM customers WHERE email = :email");
        $stmt->execute(['email' => $email]);
        $customer = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($customer) {
            $_SESSION['incident_customer'] = $customer;
            
            $pStmt = $db->prepare("
                SELECT p.productCode, p.name 
                FROM products p
                JOIN registrations r ON p.productCode = r.productCode
                WHERE r.customerID = :cid
            ");
            $pStmt->execute(['cid' => $customer['customerID']]);
            $_SESSION['incident_products'] = $pStmt->fetchAll(PDO::FETCH_ASSOC);

            $email = ''; 
        } else {
            $error = "Customer not found with that email.";
            unset($_SESSION['incident_customer']);
        }
    } else {
        $error = "Please enter an email address.";
    }
}

if ($action === 'create_incident') {
    $customer = $_SESSION['incident_customer'] ?? null;
    $productCode = $_POST['productCode'] ?? '';
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($customer && $productCode && $title && $description) {
        $dateOpened = date('Y-m-d H:i:s');
        
        $stmt = $db->prepare("
            INSERT INTO incidents (customerID, productCode, title, description, dateOpened)
            VALUES (:cid, :pc, :title, :desc, :date)
        ");
        $stmt->execute([
            'cid' => $customer['customerID'],
            'pc' => $productCode,
            'title' => $title,
            'desc' => $description,
            'date' => $dateOpened
        ]);

        $message = "This incident was added to our database.";
        unset($_SESSION['incident_customer']);
        unset($_SESSION['incident_products']);
    } else {
        $error = "All fields are required.";
    }
}

$currentCustomer = $_SESSION['incident_customer'] ?? null;
$customerProducts = $_SESSION['incident_products'] ?? [];

?>

<div class="container mt-4" style="max-width: 600px;">

    <?php if ($message): ?>
        <h2 class="mb-3">Create Incident</h2>
        <div class="alert alert-success">
            <?= htmlspecialchars($message) ?>
        </div>
        <a href="create_incident.php" class="btn btn-secondary">Back</a>
    
    <?php elseif ($currentCustomer): ?>
        
        <h2 class="mb-3">Create Incident</h2>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="card shadow-sm">
            <div class="card-body">
                <div class="mb-3">
                    <strong>Customer:</strong> 
                    <?= htmlspecialchars($currentCustomer['firstName'] . ' ' . $currentCustomer['lastName']) ?>
                </div>

                <form method="post" action="create_incident.php">
                    <input type="hidden" name="action" value="create_incident">

                    <div class="mb-3">
                        <label class="form-label">Product:</label>
                        <select name="productCode" class="form-select">
                            <?php foreach ($customerProducts as $p): ?>
                                <option value="<?= htmlspecialchars($p['productCode']) ?>">
                                    <?= htmlspecialchars($p['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Title:</label>
                        <input type="text" name="title" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Description:</label>
                        <textarea name="description" class="form-control" rows="4" required></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary">Create Incident</button>
                    <a href="create_incident.php" class="btn btn-secondary ms-2">Cancel</a>
                </form>
            </div>
        </div>

    <?php else: ?>
        
        <h2 class="mb-3">Get Customer</h2>
        <p>You must enter the customer's email address to select the customer.</p>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="post" action="create_incident.php" class="card p-3 shadow-sm">
            <input type="hidden" name="action" value="get_customer">
            
            <div class="mb-3">
                <label class="form-label">Email:</label>
                <input type="email" name="email" class="form-control" required>
            </div>

            <div>
                <button type="submit" class="btn btn-secondary">Get Customer</button>
            </div>
        </form>

    <?php endif; ?>

</div>

<?php require __DIR__ . '/../views/footer.php'; ?>