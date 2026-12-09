<?php
session_start();
require_once "ShopSupport.php";
shop_require_buyer();

require_once "DatabaseConnect.php";
$cart = shop_cart();
$message = $_SESSION["cart_message"] ?? "";
unset($_SESSION["cart_message"]);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!shop_verify_csrf()) {
        http_response_code(403);
        exit("Invalid request token. Refresh the cart and try again.");
    }

    $action = $_POST["action"] ?? "";
    $id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);

    if ($action === "clear") {
        $_SESSION["cart"] = [];
        $_SESSION["cart_message"] = "Your cart is now empty.";
    } elseif (!$id || $id < 1) {
        $_SESSION["cart_message"] = "Choose a valid product.";
    } elseif ($action === "remove") {
        unset($cart[$id]);
        $_SESSION["cart"] = $cart;
        $_SESSION["cart_message"] = "Product removed from your cart.";
    } elseif ($action === "update") {
        $quantity = filter_input(INPUT_POST, "quantity", FILTER_VALIDATE_INT);
        if (!$quantity || $quantity < 1 || $quantity > 99 || !isset($cart[$id])) {
            $_SESSION["cart_message"] = "Enter a quantity from 1 to 99 for a product in your cart.";
        } else {
            $cart[$id] = $quantity;
            $_SESSION["cart"] = $cart;
            $_SESSION["cart_message"] = "Cart updated.";
        }
    } elseif ($action === "add") {
        $quantity = filter_input(INPUT_POST, "quantity", FILTER_VALIDATE_INT);
        if ($quantity === null) {
            $quantity = 1;
        }
        $product_stmt = mysqli_stmt_init($conn);
        if (!mysqli_stmt_prepare($product_stmt, "SELECT coffee_id FROM coffees WHERE coffee_id = ?")) {
            die("Could not prepare product lookup: " . mysqli_error($conn));
        }
        mysqli_stmt_bind_param($product_stmt, "i", $id);
        if (!mysqli_stmt_execute($product_stmt)) {
            die("Could not check the product: " . mysqli_stmt_error($product_stmt));
        }
        $product_result = mysqli_stmt_get_result($product_stmt);
        $product = mysqli_fetch_assoc($product_result);
        mysqli_stmt_close($product_stmt);

        if (!$product) {
            $_SESSION["cart_message"] = "That product is no longer available.";
        } elseif ($quantity < 1 || $quantity > 99 || ($cart[$id] ?? 0) + $quantity > 99) {
            $_SESSION["cart_message"] = "A product quantity must be between 1 and 99.";
        } else {
            $cart[$id] = ($cart[$id] ?? 0) + $quantity;
            $_SESSION["cart"] = $cart;
            $_SESSION["cart_message"] = "Added to your cart.";
        }
    }

    header("Location: Cart.php");
    exit();
}

$cart = shop_cart();
$products = shop_cart_products($conn, $cart);
$missing_ids = array_diff(array_keys($cart), array_keys($products));
if ($missing_ids) {
    foreach ($missing_ids as $missing_id) {
        unset($cart[$missing_id]);
    }
    $_SESSION["cart"] = $cart;
    $_SESSION["cart_message"] = "Unavailable products were removed from your cart.";
    header("Location: Cart.php");
    exit();
}

$item_count = array_sum($cart);
$total_cents = 0;
foreach ($products as $product) {
    $total_cents += $product["line_total_cents"];
}
$csrf_token = shop_csrf_token();
$fullname = $_SESSION["fullname"] ?? "Coffee lover";
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your cart | Light Shot Cafe</title>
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
            <a class="nav-link active" href="Cart.php" aria-current="page">Your cart (<?php echo $item_count; ?>)</a>
            <a class="nav-link" href="MyOrders.php">My orders</a>
            <span class="welcome-user">Hello, <?php echo shop_escape($fullname); ?></span>
            <a class="nav-button" href="Logout.php">Sign out <span aria-hidden="true">↗</span></a>
        </nav>
    </header>

    <main class="shopping-main">
        <a class="back-link" href="Buyerindex.php"><span aria-hidden="true">←</span> Back to menu</a>
        <section class="shopping-heading">
            <div>
                <p class="eyebrow"><span></span> YOUR ORDER</p>
                <h1>Your cart</h1>
                <p>Take a look at your picks before you check out.</p>
            </div>
        </section>

        <?php if ($message !== "") { ?>
            <div class="shopping-notice" role="status"><?php echo shop_escape($message); ?></div>
        <?php } ?>

        <?php if ($products) { ?>
            <div class="cart-layout">
                <section class="cart-items" aria-label="Items in your cart">
                    <?php foreach ($products as $id => $product) { ?>
                        <article class="cart-item">
                            <img src="uploads/<?php echo rawurlencode($product["image"]); ?>" alt="<?php echo shop_escape($product["coffee_name"]); ?>">
                            <div class="cart-product-copy">
                                <span class="category-tag-static"><?php echo shop_escape($product["category"]); ?></span>
                                <h2><?php echo shop_escape($product["coffee_name"]); ?></h2>
                                <p>৳ <?php echo number_format((float) $product["coffee_price"], 2); ?> each</p>
                            </div>
                            <form class="quantity-form" action="Cart.php" method="POST">
                                <input type="hidden" name="csrf_token" value="<?php echo shop_escape($csrf_token); ?>">
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="id" value="<?php echo (int) $id; ?>">
                                <label class="visually-hidden" for="quantity-<?php echo (int) $id; ?>">Quantity for <?php echo shop_escape($product["coffee_name"]); ?></label>
                                <input id="quantity-<?php echo (int) $id; ?>" name="quantity" type="number" min="1" max="99" value="<?php echo (int) $product["quantity"]; ?>">
                                <button type="submit">Update</button>
                            </form>
                            <div class="cart-line-total">
                                <strong>৳ <?php echo number_format($product["line_total_cents"] / 100, 2); ?></strong>
                                <form action="Cart.php" method="POST">
                                    <input type="hidden" name="csrf_token" value="<?php echo shop_escape($csrf_token); ?>">
                                    <input type="hidden" name="action" value="remove">
                                    <input type="hidden" name="id" value="<?php echo (int) $id; ?>">
                                    <button class="remove-button" type="submit">Remove</button>
                                </form>
                            </div>
                        </article>
                    <?php } ?>
                    <a class="continue-link" href="Buyerindex.php"><span aria-hidden="true">←</span> Continue shopping</a>
                </section>

                <aside class="order-summary">
                    <p class="eyebrow"><span></span> ORDER SUMMARY</p>
                    <h2>Almost yours.</h2>
                    <div class="summary-row"><span>Items (<?php echo $item_count; ?>)</span><span>৳ <?php echo number_format($total_cents / 100, 2); ?></span></div>
                    <div class="summary-row"><span>Delivery</span><span>Confirmed by cafe</span></div>
                    <p class="summary-note">The cafe will confirm any delivery charge before dispatch. No fee is added to this total.</p>
                    <div class="summary-total"><strong>Items total</strong><strong>৳ <?php echo number_format($total_cents / 100, 2); ?></strong></div>
                    <a class="button button-dark checkout-button" href="Checkout.php">Continue to checkout <span aria-hidden="true">→</span></a>
                    <p class="payment-note">Cash on delivery or pay at pickup.</p>
                    <form class="clear-cart-form" action="Cart.php" method="POST" onsubmit="return confirm('Remove all items from your cart?');">
                        <input type="hidden" name="csrf_token" value="<?php echo shop_escape($csrf_token); ?>">
                        <input type="hidden" name="action" value="clear">
                        <button class="remove-button" type="submit">Clear cart</button>
                    </form>
                </aside>
            </div>
        <?php } else { ?>
            <section class="empty-state cart-empty">
                <span class="empty-icon" aria-hidden="true">☕</span>
                <h2>Your cart is taking a little break.</h2>
                <p>Browse the menu and add something lovely to get started.</p>
                <a class="button button-dark" href="Buyerindex.php">Explore the menu <span aria-hidden="true">→</span></a>
            </section>
        <?php } ?>
    </main>

    <footer class="site-footer">
        <a class="footer-brand" href="Buyerindex.php">Light Shot Cafe</a>
        <p>Good coffee. A moment to yourself.</p>
        <div class="footer-links"><a href="About.html">Our story</a><a href="MyOrders.php">My orders</a></div>
        <small>Made with care, served with a smile.</small>
    </footer>
</body>
</html>
