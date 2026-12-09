<?php
session_start();
require_once "ShopSupport.php";
shop_require_buyer();

require_once "DatabaseConnect.php";
$user_id = (int) $_SESSION["user_id"];
$sql = "SELECT o.order_id, o.customer_name, o.phone, o.fulfillment_type, o.delivery_address,
               o.payment_method, o.payment_status, o.order_status, o.total_amount,
               o.created_at, i.coffee_name, i.unit_price, i.quantity, i.line_total
        FROM orders o
        LEFT JOIN order_items i ON i.order_id = o.order_id
        WHERE o.user_id = ?
        ORDER BY o.created_at DESC, o.order_id DESC, i.order_item_id";
$stmt = mysqli_stmt_init($conn);

if (!mysqli_stmt_prepare($stmt, $sql)) {
    die("Could not prepare your order history: " . mysqli_error($conn));
}
mysqli_stmt_bind_param($stmt, "i", $user_id);
if (!mysqli_stmt_execute($stmt)) {
    die("Could not load your orders: " . mysqli_stmt_error($stmt));
}

$result = mysqli_stmt_get_result($stmt);
if (!$result) {
    die("Could not read your orders: " . mysqli_stmt_error($stmt));
}

$orders = [];
while ($row = mysqli_fetch_assoc($result)) {
    $id = (int) $row["order_id"];
    if (!isset($orders[$id])) {
        $orders[$id] = [
            "order_id" => $id,
            "customer_name" => $row["customer_name"],
            "phone" => $row["phone"],
            "fulfillment_type" => $row["fulfillment_type"],
            "delivery_address" => $row["delivery_address"],
            "payment_method" => $row["payment_method"],
            "payment_status" => $row["payment_status"],
            "order_status" => $row["order_status"],
            "total_amount" => $row["total_amount"],
            "created_at" => $row["created_at"],
            "items" => [],
        ];
    }

    if ($row["coffee_name"] !== null) {
        $orders[$id]["items"][] = [
            "coffee_name" => $row["coffee_name"],
            "unit_price" => $row["unit_price"],
            "quantity" => $row["quantity"],
            "line_total" => $row["line_total"],
        ];
    }
}

$placed_id = filter_input(INPUT_GET, "placed", FILTER_VALIDATE_INT);
$placed_order = $placed_id && isset($orders[$placed_id]) ? $orders[$placed_id] : null;
$fullname = $_SESSION["fullname"] ?? "Coffee lover";
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My orders | Light Shot Cafe</title>
    <link rel="stylesheet" href="Styles/Buyerindex.css?v=<?php echo filemtime(__DIR__ . '/Styles/Buyerindex.css'); ?>">
    <link rel="stylesheet" href="Styles/Shopping.css?v=<?php echo filemtime(__DIR__ . '/Styles/Shopping.css'); ?>">
</head>
<body>
    <header class="site-header">
        <a class="brand" href="Buyerindex.php" aria-label="Light Shot Cafe menu">
            <span class="brand-mark" aria-hidden="true">L</span>
            <span class="brand-name">Light Shot <small>CAFE</small></span>
        </a>
        <nav class="site-nav" aria-label="Main navigation">
            <a class="nav-link" href="Buyerindex.php">Menu</a>
            <a class="nav-link" href="Cart.php">Your cart</a>
            <a class="nav-link active" href="MyOrders.php" aria-current="page">My orders</a>
            <span class="welcome-user">Hello, <?php echo shop_escape($fullname); ?></span>
            <a class="nav-button" href="Logout.php">Sign out <span aria-hidden="true">↗</span></a>
        </nav>
    </header>

    <main class="shopping-main orders-main">
        <?php if ($placed_order) { ?>
            <section class="order-success" role="status">
                <span class="success-mark" aria-hidden="true">✓</span>
                <div>
                    <p class="eyebrow"><span></span> ORDER PLACED</p>
                    <h1>Thanks, <?php echo shop_escape($placed_order["customer_name"]); ?>.</h1>
                    <p>Your order <strong>#<?php echo $placed_order["order_id"]; ?></strong> is in. The cafe will confirm it with you shortly.</p>
                </div>
            </section>
        <?php } ?>

        <section class="shopping-heading">
            <div>
                <p class="eyebrow"><span></span> KEEP AN EYE ON THE GOOD STUFF</p>
                <h1>Your orders</h1>
                <p>Every cup you’ve ordered, all in one place.</p>
            </div>
            <a class="button button-dark" href="Buyerindex.php">Back to menu <span aria-hidden="true">→</span></a>
        </section>

        <?php if ($orders) { ?>
            <div class="order-history">
                <?php foreach ($orders as $order) { ?>
                    <article class="order-card">
                        <header class="order-card-header">
                            <div>
                                <span class="order-number">ORDER #<?php echo $order["order_id"]; ?></span>
                                <p><?php echo date("M j, Y · g:i a", strtotime($order["created_at"])); ?></p>
                            </div>
                            <span class="status-badge status-<?php echo shop_escape($order["order_status"]); ?>">
                                <?php echo shop_escape(ucfirst($order["order_status"])); ?>
                            </span>
                        </header>
                        <div class="order-card-body">
                            <div class="order-line-list">
                                <?php foreach ($order["items"] as $item) { ?>
                                    <div class="order-line">
                                        <span><?php echo (int) $item["quantity"]; ?> × <?php echo shop_escape($item["coffee_name"]); ?></span>
                                        <span>৳ <?php echo number_format((float) $item["line_total"], 2); ?></span>
                                    </div>
                                <?php } ?>
                            </div>
                            <div class="order-meta">
                                <span><?php echo $order["fulfillment_type"] === "delivery" ? "Delivery" : "Cafe pickup"; ?></span>
                                <?php if ($order["fulfillment_type"] === "delivery") { ?>
                                    <span><?php echo nl2br(shop_escape($order["delivery_address"] ?? "")); ?></span>
                                <?php } ?>
                                <span>Cash · <?php echo shop_escape(ucfirst($order["payment_status"])); ?></span>
                            </div>
                        </div>
                        <footer class="order-card-footer"><span>Order total</span><strong>৳ <?php echo number_format((float) $order["total_amount"], 2); ?></strong></footer>
                    </article>
                <?php } ?>
            </div>
        <?php } else { ?>
            <section class="empty-state cart-empty">
                <span class="empty-icon" aria-hidden="true">☕</span>
                <h2>No orders just yet.</h2>
                <p>Your next favorite is waiting on the menu.</p>
                <a class="button button-dark" href="Buyerindex.php">Explore the menu <span aria-hidden="true">→</span></a>
            </section>
        <?php } ?>
    </main>

    <footer class="site-footer">
        <a class="footer-brand" href="Buyerindex.php">Light Shot Cafe</a>
        <p>Good coffee. A moment to yourself.</p>
        <div class="footer-links"><a href="About.html">Our story</a><a href="Cart.php">Your cart</a></div>
        <small>Made with care, served with a smile.</small>
    </footer>
</body>
</html>
