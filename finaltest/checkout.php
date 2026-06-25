<?php
session_start();

// ---- Database Connection ----
$host = "localhost"; $db = "luxe_shop"; $user = "root"; $pass = "";
try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// ---- Redirect if cart is empty ----
if (empty($_SESSION['cart'])) {
    header("Location: cart.php");
    exit;
}

// ---- Build cart items from session ----
$cart_items = [];
$total_price = 0;

foreach ($_SESSION['cart'] as $id => $qty) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($product) {
        $product['qty'] = $qty;
        $product['subtotal'] = $product['price'] * $qty;
        $total_price += $product['subtotal'];
        $cart_items[] = $product;
    }
}

$shipping = 15.00;
$grand_total = $total_price + $shipping;

// ---- Pre-fill form if user is logged in ----
$prefill = ['username' => '', 'email' => '', 'phone' => '', 'address' => ''];
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT username, email, phone, address FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $u = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($u) $prefill = $u;
}

// ---- Handle Order Submission ----
$order_success = false;
$order_error = "";

if (isset($_POST['place_order'])) {
    $fullname  = trim($_POST['fullname']);
    $email     = trim($_POST['email']);
    $phone     = trim($_POST['phone']);
    $address   = trim($_POST['address']);
    $payment   = $_POST['payment_method'];

    if (!$fullname || !$email || !$address) {
        $order_error = "Please fill in all required fields.";
    } else {
        try {
            $pdo->beginTransaction();

            // 1. Insert order record
            $stmt = $pdo->prepare("
                INSERT INTO orders (user_id, fullname, email, phone, address, payment_method, total_price, status, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
            ");
            $user_id = $_SESSION['user_id'] ?? null;
            $stmt->execute([$user_id, $fullname, $email, $phone, $address, $payment, $grand_total]);
            $order_id = $pdo->lastInsertId();

            // 2. Insert order items & reduce stock
            foreach ($cart_items as $item) {
                $stmt = $pdo->prepare("
                    INSERT INTO order_items (order_id, product_id, quantity, price)
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([$order_id, $item['id'], $item['qty'], $item['price']]);

                $stmt = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
                $stmt->execute([$item['qty'], $item['id']]);
            }

            $pdo->commit();

            // 3. Clear cart
            unset($_SESSION['cart']);
            $order_success = true;

        } catch (Exception $e) {
            $pdo->rollBack();
            $order_error = "Order failed. Please try again. (" . $e->getMessage() . ")";
        }
    }
}

include('include/head.php');
?>

<style>
    /* ===== BASE ===== */
    body { background: #0a0a0a; color: #e0e0e0; font-family: 'Poppins', sans-serif; }

    .checkout-wrap {
        padding: 130px 6% 80px;
        max-width: 1200px;
        margin: 0 auto;
    }

    .checkout-title {
        font-family: 'Playfair Display', serif;
        font-size: 2.5rem;
        color: #fff;
        margin-bottom: 8px;
    }

    .checkout-subtitle {
        color: #888;
        font-size: 0.85rem;
        letter-spacing: 2px;
        text-transform: uppercase;
        margin-bottom: 50px;
    }

    /* ===== LAYOUT ===== */
    .checkout-grid {
        display: grid;
        grid-template-columns: 1fr 420px;
        gap: 40px;
        align-items: start;
    }

    @media (max-width: 900px) {
        .checkout-grid { grid-template-columns: 1fr; }
    }

    /* ===== SECTION CARDS ===== */
    .section-card {
        background: #111;
        border: 1px solid #222;
        border-radius: 4px;
        padding: 30px;
        margin-bottom: 24px;
    }

    .section-card h3 {
        font-family: 'Playfair Display', serif;
        font-size: 1.1rem;
        color: #c5a059;
        margin: 0 0 20px;
        padding-bottom: 12px;
        border-bottom: 1px solid #222;
        text-transform: uppercase;
        letter-spacing: 2px;
    }

    /* ===== FORM ===== */
    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px;
    }

    @media (max-width: 600px) {
        .form-row { grid-template-columns: 1fr; }
    }

    .form-group { margin-bottom: 18px; }

    .form-group label {
        display: block;
        font-size: 0.75rem;
        color: #888;
        text-transform: uppercase;
        letter-spacing: 1px;
        margin-bottom: 6px;
    }

    .form-group input,
    .form-group textarea {
        width: 100%;
        background: #0a0a0a;
        border: 1px solid #333;
        color: #fff;
        padding: 12px 14px;
        font-family: 'Poppins', sans-serif;
        font-size: 0.9rem;
        border-radius: 2px;
        box-sizing: border-box;
        transition: border-color 0.2s;
        outline: none;
    }

    .form-group input:focus,
    .form-group textarea:focus {
        border-color: #c5a059;
    }

    .form-group textarea { resize: vertical; }

    /* ===== PAYMENT OPTIONS ===== */
    .payment-options { display: flex; flex-direction: column; gap: 12px; }

    .payment-option {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 14px 18px;
        border: 1px solid #333;
        border-radius: 2px;
        cursor: pointer;
        transition: border-color 0.2s, background 0.2s;
    }

    .payment-option:has(input:checked) {
        border-color: #c5a059;
        background: rgba(197, 160, 89, 0.05);
    }

    .payment-option input[type="radio"] {
        accent-color: #c5a059;
        width: 16px;
        height: 16px;
        flex-shrink: 0;
    }

    .payment-option .pay-label { font-size: 0.9rem; color: #ddd; }
    .payment-option .pay-icon { font-size: 1.3rem; margin-left: auto; }

    /* ===== ORDER SUMMARY ===== */
    .summary-item {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 14px 0;
        border-bottom: 1px solid #1a1a1a;
    }

    .summary-item img {
        width: 60px;
        height: 75px;
        object-fit: cover;
        border: 1px solid #2a2a2a;
        flex-shrink: 0;
    }

    .summary-item .item-name { font-size: 0.85rem; color: #ddd; flex: 1; }
    .summary-item .item-qty  { font-size: 0.75rem; color: #666; margin-top: 3px; }
    .summary-item .item-sub  { font-size: 0.9rem; color: #c5a059; font-weight: 600; white-space: nowrap; }

    .summary-totals { margin-top: 20px; }

    .summary-row {
        display: flex;
        justify-content: space-between;
        font-size: 0.85rem;
        color: #888;
        margin-bottom: 10px;
    }

    .summary-row.grand {
        color: #fff;
        font-size: 1.1rem;
        font-weight: 700;
        border-top: 1px solid #333;
        padding-top: 16px;
        margin-top: 8px;
    }

    .summary-row.grand span:last-child { color: #c5a059; }

    /* ===== PLACE ORDER BUTTON ===== */
    .btn-place-order {
        width: 100%;
        background: #c5a059;
        color: #000;
        border: none;
        padding: 16px;
        font-family: 'Poppins', sans-serif;
        font-size: 0.9rem;
        font-weight: 700;
        letter-spacing: 2px;
        text-transform: uppercase;
        cursor: pointer;
        transition: background 0.25s, transform 0.15s;
        margin-top: 24px;
        border-radius: 2px;
    }

    .btn-place-order:hover {
        background: #d4b070;
        transform: translateY(-1px);
    }

    .btn-place-order:active { transform: translateY(0); }

    .secure-note {
        text-align: center;
        font-size: 0.72rem;
        color: #555;
        margin-top: 12px;
        letter-spacing: 1px;
    }

    /* ===== ERROR / SUCCESS ===== */
    .alert {
        padding: 14px 18px;
        border-radius: 3px;
        margin-bottom: 24px;
        font-size: 0.88rem;
    }

    .alert-error   { background: #1f0a0a; border: 1px solid #6b2121; color: #f08080; }
    .alert-success { background: #0a1f0d; border: 1px solid #216b2e; color: #80d48c; }

    /* ===== SUCCESS SCREEN ===== */
    .success-screen {
        text-align: center;
        padding: 80px 20px;
    }

    .success-icon {
        font-size: 4rem;
        margin-bottom: 24px;
    }

    .success-screen h2 {
        font-family: 'Playfair Display', serif;
        font-size: 2rem;
        color: #c5a059;
        margin-bottom: 12px;
    }

    .success-screen p {
        color: #888;
        margin-bottom: 6px;
        font-size: 0.9rem;
    }

    .btn-back {
        display: inline-block;
        margin-top: 32px;
        padding: 14px 36px;
        background: #c5a059;
        color: #000;
        text-decoration: none;
        font-weight: 700;
        font-size: 0.85rem;
        letter-spacing: 2px;
        text-transform: uppercase;
        border-radius: 2px;
        transition: background 0.2s;
    }

    .btn-back:hover { background: #d4b070; }
</style>

<body>
<?php include('include/navbar.php'); ?>

<div class="checkout-wrap">

    <?php if ($order_success): ?>
    <!-- ===== SUCCESS STATE ===== -->
    <div class="success-screen">
        <div class="success-icon">✦</div>
        <h2>Order Confirmed</h2>
        <p>Thank you for your purchase. Your order is being prepared.</p>
        <p style="color: #555; font-size: 0.8rem; margin-top: 20px;">A confirmation will be sent to your email.</p>
        <a href="index.php" class="btn-back">Continue Shopping</a>
    </div>

    <?php else: ?>
    <!-- ===== CHECKOUT FORM ===== -->
    <p class="checkout-subtitle">Secure Checkout</p>
    <h1 class="checkout-title">Complete Your Order</h1>

    <?php if ($order_error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($order_error) ?></div>
    <?php endif; ?>

    <form method="POST" action="checkout.php">
    <div class="checkout-grid">

        <!-- ===== LEFT: FORM ===== -->
        <div>
            <!-- Delivery Info -->
            <div class="section-card">
                <h3>Delivery Information</h3>
                <div class="form-row">
                    <div class="form-group">
                        <label>Full Name <span style="color:#c5a059">*</span></label>
                        <input type="text" name="fullname"
                               value="<?= htmlspecialchars($prefill['username']) ?>"
                               placeholder="Your full name" required>
                    </div>
                    <div class="form-group">
                        <label>Phone Number</label>
                        <input type="text" name="phone"
                               value="<?= htmlspecialchars($prefill['phone'] ?? '') ?>"
                               placeholder="08x-xxx-xxxx">
                    </div>
                </div>
                <div class="form-group">
                    <label>Email Address <span style="color:#c5a059">*</span></label>
                    <input type="email" name="email"
                           value="<?= htmlspecialchars($prefill['email'] ?? '') ?>"
                           placeholder="example@mail.com" required>
                </div>
                <div class="form-group">
                    <label>Shipping Address <span style="color:#c5a059">*</span></label>
                    <textarea name="address" rows="3"
                              placeholder="Full delivery address" required><?= htmlspecialchars($prefill['address'] ?? '') ?></textarea>
                </div>
            </div>

            <!-- Payment Method -->
            <div class="section-card">
                <h3>Payment Method</h3>
                <div class="payment-options">
                    <label class="payment-option">
                        <input type="radio" name="payment_method" value="credit_card" checked>
                        <span class="pay-label">Credit / Debit Card</span>
                        <span class="pay-icon">💳</span>
                    </label>
                    <label class="payment-option">
                        <input type="radio" name="payment_method" value="bank_transfer">
                        <span class="pay-label">Bank Transfer</span>
                        <span class="pay-icon">🏦</span>
                    </label>
                    <label class="payment-option">
                        <input type="radio" name="payment_method" value="cash_on_delivery">
                        <span class="pay-label">Cash on Delivery</span>
                        <span class="pay-icon">📦</span>
                    </label>
                </div>
            </div>
        </div>

        <!-- ===== RIGHT: ORDER SUMMARY ===== -->
        <div>
            <div class="section-card">
                <h3>Order Summary</h3>

                <?php foreach ($cart_items as $item): ?>
                <div class="summary-item">
                    <img src="<?= htmlspecialchars($item['image_url']) ?>"
                         alt="<?= htmlspecialchars($item['name']) ?>">
                    <div style="flex: 1; min-width: 0;">
                        <div class="item-name"><?= htmlspecialchars($item['name']) ?></div>
                        <div class="item-qty">Qty: <?= $item['qty'] ?></div>
                    </div>
                    <div class="item-sub">$<?= number_format($item['subtotal'], 2) ?></div>
                </div>
                <?php endforeach; ?>

                <div class="summary-totals">
                    <div class="summary-row">
                        <span>Subtotal</span>
                        <span>$<?= number_format($total_price, 2) ?></span>
                    </div>
                    <div class="summary-row">
                        <span>Shipping</span>
                        <span>$<?= number_format($shipping, 2) ?></span>
                    </div>
                    <div class="summary-row grand">
                        <span>Total</span>
                        <span>$<?= number_format($grand_total, 2) ?></span>
                    </div>
                </div>

                <button type="submit" name="place_order" class="btn-place-order">
                    Place Order
                </button>
                <p class="secure-note">🔒 &nbsp; Secured with 256-bit SSL encryption</p>
            </div>

            <p style="text-align: center; margin-top: 10px;">
                <a href="cart.php" style="color: #555; font-size: 0.8rem; text-decoration: none;">
                    ← Back to cart
                </a>
            </p>
        </div>

    </div>
    </form>
    <?php endif; ?>

</div>

<?php include('include/footer.php'); ?>
<script src="assets/main.js"></script>
</body>
</html>
