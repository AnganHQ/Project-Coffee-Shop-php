<?php
session_start();

if (!isset($_SESSION["user"]) || ($_SESSION["role"] ?? "") !== "admin") {
    header("Location: Login.php");
    exit();
}

require_once "ShopSupport.php";
$csrf_token = shop_csrf_token();
require_once "DatabaseConnect.php";

$statuses = ["pending", "confirmed", "preparing", "ready", "completed", "cancelled"];
$message = $_SESSION["order_message"] ?? "";
unset($_SESSION["order_message"]);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!shop_verify_csrf()) {
        http_response_code(403);
        exit("Invalid request token. Refresh the orders page and try again.");
    }

    $order_id = filter_input(INPUT_POST, "order_id", FILTER_VALIDATE_INT);
    $status = $_POST["order_status"] ?? "";
    $payment_status = $_POST["payment_status"] ?? "";

    if (!$order_id || $order_id < 1 || !in_array($status, $statuses, true) || !in_array($payment_status, ["unpaid", "paid"], true)) {
        $_SESSION["order_message"] = "Choose a valid order and order/payment status.";
    } else {
        $stmt = mysqli_stmt_init($conn);
        $sql = "UPDATE orders SET order_status = ?, payment_status = ? WHERE order_id = ?";
        if (!mysqli_stmt_prepare($stmt, $sql)) {
            die("Could not prepare the order update: " . mysqli_error($conn));
        }
        mysqli_stmt_bind_param($stmt, "ssi", $status, $payment_status, $order_id);

        if (!mysqli_stmt_execute($stmt)) {
            die("Could not update the order: " . mysqli_stmt_error($stmt));
        }
        mysqli_stmt_close($stmt);

        $_SESSION["order_message"] = "Order #" . $order_id . " updated.";
    }

    header("Location: Orders.php");
    exit();
}

$sql = "SELECT o.order_id, o.customer_name, o.phone, o.fulfillment_type, o.delivery_address,
               o.payment_status, o.order_status, o.total_amount, o.created_at,
               i.coffee_name, i.unit_price, i.quantity, i.line_total
        FROM orders o
        LEFT JOIN order_items i ON i.order_id = o.order_id
        ORDER BY o.created_at DESC, o.order_id DESC, i.order_item_id";
$result = mysqli_query($conn, $sql);
if (!$result) {
    die("Could not load orders: " . mysqli_error($conn));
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

$pending_count = 0;
foreach ($orders as $order) {
    if ($order["order_status"] === "pending") {
        $pending_count++;
    }
}
$fullname = $_SESSION["fullname"] ?? "Admin";
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders | Light Shot Cafe</title>
    <link rel="stylesheet" href="Styles/Adminindex.css?v=<?php echo filemtime(__DIR__ . '/Styles/Adminindex.css'); ?>">
    <link rel="stylesheet" href="Styles/Orders.css?v=<?php echo filemtime(__DIR__ . '/Styles/Orders.css'); ?>">
</head>
<body>
    <div class="admin-layout">
        <aside class="sidebar">
            <a class="brand" href="Adminindex.php">
                <span class="brand-mark" aria-hidden="true">L</span>
                <span class="brand-copy">LIGHT SHOT<small>COFFEE HOUSE</small></span>
            </a>
            <p class="nav-caption">WORKSPACE</p>
            <nav class="side-nav" aria-label="Admin navigation">
                <a class="side-link" href="Adminindex.php"><span class="side-icon" aria-hidden="true">⌂</span>Dashboard</a>
                <a class="side-link" href="Viewcoffees.php"><span class="side-icon" aria-hidden="true">▤</span>Menu &amp; products</a>
                <a class="side-link" href="Addproduct.php"><span class="side-icon" aria-hidden="true">＋</span>Add a product</a>
                <a class="side-link is-active" href="Orders.php"><span class="side-icon" aria-hidden="true">▧</span>Orders <span class="nav-count"><?php echo $pending_count; ?></span></a>
            </nav>
            <div class="sidebar-bottom">
                <a class="side-link" href="Home.html"><span class="side-icon" aria-hidden="true">↗</span>Visit storefront</a>
                <div class="sidebar-divider"></div>
                <div class="admin-profile">
                    <span class="profile-avatar"><?php echo shop_escape(strtoupper(substr($fullname, 0, 1))); ?></span>
                    <span class="profile-copy"><strong><?php echo shop_escape($fullname); ?></strong><small>Administrator</small></span>
                    <a class="logout-link" href="Logout.php" aria-label="Log out" title="Log out">↗</a>
                </div>
            </div>
        </aside>

        <main class="main-content">
            <header class="page-topbar">
                <span><a href="Adminindex.php">Workspace</a><span class="crumb-divider">/</span><strong>Orders</strong></span>
                <span class="store-status"><span class="status-dot"></span><?php echo count($orders); ?> total orders</span>
            </header>

            <div class="dashboard-content orders-content">
                <section class="orders-heading">
                    <div>
                        <p class="eyebrow">CUSTOMER ORDERS</p>
                        <h1>Orders</h1>
                        <p>Review incoming orders and keep customers in the loop.</p>
                    </div>
                    <span class="pending-summary"><?php echo $pending_count; ?> awaiting confirmation</span>
                </section>

                <?php if ($message !== "") { ?><div class="order-admin-notice" role="status"><?php echo shop_escape($message); ?></div><?php } ?>

                <?php if ($orders) { ?>
                    <div class="admin-order-list">
                        <?php foreach ($orders as $order) { ?>
                            <article class="admin-order-card">
                                <header class="admin-order-header">
                                    <div>
                                        <span class="admin-order-number">ORDER #<?php echo $order["order_id"]; ?></span>
                                        <h2><?php echo shop_escape($order["customer_name"]); ?></h2>
                                        <p><?php echo shop_escape($order["phone"]); ?> <span>·</span> <?php echo date("M j, Y · g:i a", strtotime($order["created_at"])); ?></p>
                                    </div>
                                    <span class="status-badge status-<?php echo shop_escape($order["order_status"]); ?>"><?php echo shop_escape(ucfirst($order["order_status"])); ?></span>
                                </header>

                                <div class="admin-order-body">
                                    <div class="admin-order-items">
                                        <?php foreach ($order["items"] as $item) { ?>
                                            <div class="admin-order-line">
                                                <span><?php echo (int) $item["quantity"]; ?> × <?php echo shop_escape($item["coffee_name"]); ?></span>
                                                <span>৳ <?php echo number_format((float) $item["line_total"], 2); ?></span>
                                            </div>
                                        <?php } ?>
                                    </div>
                                    <div class="admin-order-meta">
                                        <strong><?php echo $order["fulfillment_type"] === "delivery" ? "Delivery" : "Cafe pickup"; ?></strong>
                                        <?php if ($order["fulfillment_type"] === "delivery") { ?>
                                            <span><?php echo nl2br(shop_escape($order["delivery_address"] ?? "")); ?></span>
                                        <?php } ?>
                                        <span>Cash on <?php echo $order["fulfillment_type"] === "delivery" ? "delivery" : "pickup"; ?> · <?php echo shop_escape($order["payment_status"]); ?></span>
                                    </div>
                                </div>

                                <footer class="admin-order-footer">
                                    <div class="admin-order-total"><span>Order total</span><strong>৳ <?php echo number_format((float) $order["total_amount"], 2); ?></strong></div>
                                    <form class="order-update-form" action="Orders.php" method="POST">
                                        <input type="hidden" name="csrf_token" value="<?php echo shop_escape($csrf_token); ?>">
                                        <input type="hidden" name="order_id" value="<?php echo $order["order_id"]; ?>">
                                        <label class="visually-hidden" for="status-<?php echo $order["order_id"]; ?>">Order status</label>
                                        <select id="status-<?php echo $order["order_id"]; ?>" name="order_status">
                                            <?php foreach ($statuses as $status) { ?>
                                                <option value="<?php echo $status; ?>" <?php echo $order["order_status"] === $status ? "selected" : ""; ?>><?php echo ucfirst($status); ?></option>
                                            <?php } ?>
                                        </select>
                                        <label class="visually-hidden" for="payment-<?php echo $order["order_id"]; ?>">Payment status</label>
                                        <select id="payment-<?php echo $order["order_id"]; ?>" name="payment_status">
                                            <option value="unpaid" <?php echo $order["payment_status"] === "unpaid" ? "selected" : ""; ?>>Unpaid</option>
                                            <option value="paid" <?php echo $order["payment_status"] === "paid" ? "selected" : ""; ?>>Paid</option>
                                        </select>
                                        <button type="submit">Update</button>
                                    </form>
                                </footer>
                            </article>
                        <?php } ?>
                    </div>
                <?php } else { ?>
                    <section class="admin-orders-empty">
                        <span aria-hidden="true">▧</span>
                        <h2>No orders yet</h2>
                        <p>Customer orders will appear here after they check out.</p>
                        <a href="Viewcoffees.php">Manage your menu <span aria-hidden="true">→</span></a>
                    </section>
                <?php } ?>
            </div>
        </main>
    </div>
</body>
</html>
