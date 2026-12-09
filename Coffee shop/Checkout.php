<?php
session_start();
require_once "ShopSupport.php";
shop_require_buyer();

require_once "DatabaseConnect.php";
$cart = shop_cart();
$products = shop_cart_products($conn, $cart);
$missing_ids = array_diff(array_keys($cart), array_keys($products));
if ($missing_ids) {
    foreach ($missing_ids as $missing_id) {
        unset($cart[$missing_id]);
    }
    $_SESSION["cart"] = $cart;
    $_SESSION["cart_message"] = "Some products are no longer available and were removed from your cart.";
    header("Location: Cart.php");
    exit();
}

if (!$products) {
    header("Location: Cart.php");
    exit();
}

$errors = [];
$customer_name = trim($_SESSION["fullname"] ?? "");
$phone = "";
$fulfillment = "pickup";
$delivery_address = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!shop_verify_csrf()) {
        http_response_code(403);
        exit("Invalid request token. Refresh checkout and try again.");
    }

    $customer_name = trim($_POST["customer_name"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $fulfillment = $_POST["fulfillment"] ?? "";
    $delivery_address = trim($_POST["delivery_address"] ?? "");

    if ($customer_name === "" || strlen($customer_name) > 255) {
        $errors[] = "Enter your name (up to 255 characters).";
    }

    if (!preg_match('/^[0-9+().\-\s]{7,32}$/', $phone)) {
        $errors[] = "Enter a valid phone number.";
    }

    if (!in_array($fulfillment, ["pickup", "delivery"], true)) {
        $errors[] = "Choose pickup or delivery.";
    }

    if ($fulfillment === "delivery" && ($delivery_address === "" || strlen($delivery_address) > 2000)) {
        $errors[] = "Enter a delivery address (up to 2,000 characters).";
    }

    if (!$errors) {
        $ids = array_map("intval", array_keys($cart));
        $placeholders = implode(",", array_fill(0, count($ids), "?"));
        $lock_sql = "SELECT coffee_id, coffee_name, coffee_price
                     FROM coffees
                     WHERE coffee_id IN ($placeholders)
                     FOR UPDATE";
        $locked_products = [];

        if (!mysqli_begin_transaction($conn)) {
            $errors[] = "Could not start your order. Please try again.";
        } else {
            $lock_stmt = mysqli_stmt_init($conn);
            if (!mysqli_stmt_prepare($lock_stmt, $lock_sql)) {
                mysqli_rollback($conn);
                $errors[] = "Could not verify the current menu: " . mysqli_error($conn);
            } else {
                $types = str_repeat("i", count($ids));
                $bind_arguments = [$lock_stmt, $types];
                foreach ($ids as &$product_id) {
                    $bind_arguments[] = &$product_id;
                }

                if (!call_user_func_array("mysqli_stmt_bind_param", $bind_arguments)) {
                    mysqli_rollback($conn);
                    $errors[] = "Could not verify your cart: " . mysqli_stmt_error($lock_stmt);
                } elseif (!mysqli_stmt_execute($lock_stmt)) {
                    mysqli_rollback($conn);
                    $errors[] = "Could not verify your cart: " . mysqli_stmt_error($lock_stmt);
                } else {
                    $locked_result = mysqli_stmt_get_result($lock_stmt);
                    if (!$locked_result) {
                        mysqli_rollback($conn);
                        $errors[] = "Could not read the current menu: " . mysqli_stmt_error($lock_stmt);
                    } else {
                        while ($locked_product = mysqli_fetch_assoc($locked_result)) {
                            $locked_products[(int) $locked_product["coffee_id"]] = $locked_product;
                        }

                        if (count($locked_products) !== count($cart)) {
                            mysqli_rollback($conn);
                            $errors[] = "A product in your cart is no longer available. Please review your cart.";
                        }
                    }
                }

                mysqli_stmt_close($lock_stmt);
            }

            if (!$errors) {
                $total_cents = 0;
                foreach ($locked_products as $product_id => $product) {
                    $total_cents += shop_money_cents($product["coffee_price"]) * $cart[$product_id];
                }

                $shown_total_cents = 0;
                foreach ($products as $product) {
                    $shown_total_cents += $product["line_total_cents"];
                }

                if ($total_cents !== $shown_total_cents) {
                    mysqli_rollback($conn);
                    $_SESSION["cart_message"] = "A menu price changed while you were checking out. Please review the updated cart total.";
                    header("Location: Cart.php");
                    exit();
                }

                $total_amount = number_format($total_cents / 100, 2, ".", "");
                $stored_address = $fulfillment === "delivery" ? $delivery_address : null;
                $user_id = (int) $_SESSION["user_id"];

                $order_stmt = mysqli_stmt_init($conn);
                $order_sql = "INSERT INTO orders
                              (user_id, customer_name, phone, fulfillment_type, delivery_address, total_amount)
                              VALUES (?, ?, ?, ?, ?, ?)";
                if (!mysqli_stmt_prepare($order_stmt, $order_sql)) {
                    mysqli_rollback($conn);
                    $errors[] = "Could not prepare your order: " . mysqli_error($conn);
                } else {
                    mysqli_stmt_bind_param(
                        $order_stmt,
                        "issssd",
                        $user_id,
                        $customer_name,
                        $phone,
                        $fulfillment,
                        $stored_address,
                        $total_amount
                    );

                    if (!mysqli_stmt_execute($order_stmt)) {
                        mysqli_rollback($conn);
                        $errors[] = "Could not save your order: " . mysqli_stmt_error($order_stmt);
                    } else {
                        $order_id = (int) mysqli_insert_id($conn);
                        mysqli_stmt_close($order_stmt);

                        $item_stmt = mysqli_stmt_init($conn);
                        $item_sql = "INSERT INTO order_items
                                     (order_id, coffee_id, coffee_name, unit_price, quantity, line_total)
                                     VALUES (?, ?, ?, ?, ?, ?)";
                        if (!mysqli_stmt_prepare($item_stmt, $item_sql)) {
                            mysqli_rollback($conn);
                            $errors[] = "Could not prepare your order items: " . mysqli_error($conn);
                        } else {
                            foreach ($locked_products as $product_id => $product) {
                                $quantity = $cart[$product_id];
                                $unit_price = (string) $product["coffee_price"];
                                $line_total = number_format(
                                    shop_money_cents($unit_price) * $quantity / 100,
                                    2,
                                    ".",
                                    ""
                                );
                                mysqli_stmt_bind_param(
                                    $item_stmt,
                                    "iisdid",
                                    $order_id,
                                    $product_id,
                                    $product["coffee_name"],
                                    $unit_price,
                                    $quantity,
                                    $line_total
                                );

                                if (!mysqli_stmt_execute($item_stmt)) {
                                    mysqli_rollback($conn);
                                    $errors[] = "Could not save an item in your order: " . mysqli_stmt_error($item_stmt);
                                    break;
                                }
                            }

                            mysqli_stmt_close($item_stmt);
                        }

                        if (!$errors && !mysqli_commit($conn)) {
                            mysqli_rollback($conn);
                            $errors[] = "Could not complete your order. Please try again.";
                        } elseif (!$errors) {
                            $_SESSION["cart"] = [];
                            header("Location: MyOrders.php?placed=" . $order_id);
                            exit();
                        }
                    }
                }
            }
        }
    }
}

$csrf_token = shop_csrf_token();
$total_cents = 0;
foreach ($products as $product) {
    $total_cents += $product["line_total_cents"];
}
$fullname = $_SESSION["fullname"] ?? "Coffee lover";
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout | Light Shot Cafe</title>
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
            <a class="nav-link" href="MyOrders.php">My orders</a>
            <span class="welcome-user">Hello, <?php echo shop_escape($fullname); ?></span>
            <a class="nav-button" href="Logout.php">Sign out <span aria-hidden="true">↗</span></a>
        </nav>
    </header>

    <main class="shopping-main">
        <a class="back-link" href="Cart.php"><span aria-hidden="true">←</span> Back to cart</a>
        <section class="shopping-heading">
            <div>
                <p class="eyebrow"><span></span> ALMOST YOURS</p>
                <h1>Checkout</h1>
                <p>Choose how you’d like to receive your order.</p>
            </div>
        </section>

        <?php if ($errors) { ?>
            <div class="checkout-errors" role="alert">
                <strong>Your order needs a little attention:</strong>
                <ul><?php foreach ($errors as $error) { ?><li><?php echo shop_escape($error); ?></li><?php } ?></ul>
            </div>
        <?php } ?>

        <form class="checkout-layout" method="POST" action="Checkout.php">
            <input type="hidden" name="csrf_token" value="<?php echo shop_escape($csrf_token); ?>">
            <div class="checkout-main">
                <section class="checkout-panel">
                    <div class="checkout-panel-heading"><span>01</span><div><h2>Your contact</h2><p>We’ll use these details to confirm your order.</p></div></div>
                    <div class="checkout-field">
                        <label for="customer_name">Name <span>*</span></label>
                        <input id="customer_name" name="customer_name" type="text" maxlength="255" value="<?php echo shop_escape($customer_name); ?>" autocomplete="name" required>
                    </div>
                    <div class="checkout-field">
                        <label for="phone">Phone number <span>*</span></label>
                        <input id="phone" name="phone" type="tel" maxlength="32" value="<?php echo shop_escape($phone); ?>" placeholder="e.g. 01XXXXXXXXX" autocomplete="tel" required>
                    </div>
                </section>

                <section class="checkout-panel">
                    <div class="checkout-panel-heading"><span>02</span><div><h2>How would you like it?</h2><p>Choose pickup or delivery for your order.</p></div></div>
                    <div class="fulfillment-options">
                        <label class="fulfillment-option">
                            <input type="radio" name="fulfillment" value="pickup" <?php echo $fulfillment === "pickup" ? "checked" : ""; ?>>
                            <span class="option-icon" aria-hidden="true">⌂</span>
                            <span><strong>Pick up at the cafe</strong><small>Pay cash when you collect your order.</small></span>
                        </label>
                        <label class="fulfillment-option">
                            <input type="radio" name="fulfillment" value="delivery" <?php echo $fulfillment === "delivery" ? "checked" : ""; ?>>
                            <span class="option-icon" aria-hidden="true">↗</span>
                            <span><strong>Deliver to me</strong><small>Pay cash when your order arrives.</small></span>
                        </label>
                    </div>
                    <div class="checkout-field address-field" id="address-field">
                        <label for="delivery_address">Delivery address <span>*</span></label>
                        <textarea id="delivery_address" name="delivery_address" rows="3" maxlength="2000" autocomplete="street-address" placeholder="Street, area, city"><?php echo shop_escape($delivery_address); ?></textarea>
                    </div>
                    <p class="delivery-disclaimer">No delivery fee is configured yet. The cafe will confirm any delivery charge before dispatch.</p>
                </section>

                <section class="checkout-panel payment-panel">
                    <div class="checkout-panel-heading"><span>03</span><div><h2>Payment</h2><p>Payment is collected when your order is handed to you.</p></div></div>
                    <div class="cash-payment"><span aria-hidden="true">৳</span><div><strong>Cash on delivery / pickup</strong><small>No online payment is taken at checkout.</small></div></div>
                </section>
            </div>

            <aside class="order-summary checkout-summary">
                <p class="eyebrow"><span></span> ORDER SUMMARY</p>
                <h2>Your picks</h2>
                <?php foreach ($products as $product) { ?>
                    <div class="checkout-item">
                        <span class="checkout-quantity"><?php echo (int) $product["quantity"]; ?>×</span>
                        <span><?php echo shop_escape($product["coffee_name"]); ?></span>
                        <strong>৳ <?php echo number_format($product["line_total_cents"] / 100, 2); ?></strong>
                    </div>
                <?php } ?>
                <div class="summary-row"><span>Delivery</span><span>Confirmed by cafe</span></div>
                <p class="summary-note">Any delivery charge is confirmed by the cafe before dispatch and is not included here.</p>
                <div class="summary-total"><strong>Items total</strong><strong>৳ <?php echo number_format($total_cents / 100, 2); ?></strong></div>
                <button class="button button-dark checkout-button" type="submit">Place order <span aria-hidden="true">→</span></button>
                <p class="payment-note">By placing your order, you agree to pay in cash at pickup or delivery.</p>
            </aside>
        </form>
    </main>

    <footer class="site-footer">
        <a class="footer-brand" href="Buyerindex.php">Light Shot Cafe</a>
        <p>Good coffee. A moment to yourself.</p>
        <div class="footer-links"><a href="About.html">Our story</a><a href="MyOrders.php">My orders</a></div>
        <small>Made with care, served with a smile.</small>
    </footer>
    <script>
        const fulfillmentOptions = document.querySelectorAll('input[name="fulfillment"]');
        const addressField = document.getElementById("delivery_address");

        function updateAddressRequirement() {
            const deliverySelected = document.querySelector('input[name="fulfillment"]:checked').value === "delivery";
            addressField.required = deliverySelected;
            document.getElementById("address-field").classList.toggle("is-required", deliverySelected);
        }

        fulfillmentOptions.forEach((option) => option.addEventListener("change", updateAddressRequirement));
        updateAddressRequirement();
    </script>
</body>
</html>
