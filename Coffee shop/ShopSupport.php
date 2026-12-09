<?php
function shop_escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, "UTF-8");
}

function shop_require_buyer(): void
{
    if (!isset($_SESSION["user"]) || ($_SESSION["role"] ?? "") !== "buyer") {
        header("Location: Login.php");
        exit();
    }

    if (empty($_SESSION["user_id"])) {
        http_response_code(403);
        exit("Your session is missing its account information. Please sign in again.");
    }
}

function shop_csrf_token(): string
{
    if (empty($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }

    return $_SESSION["csrf_token"];
}

function shop_verify_csrf(): bool
{
    return isset($_SESSION["csrf_token"], $_POST["csrf_token"])
        && hash_equals($_SESSION["csrf_token"], (string) $_POST["csrf_token"]);
}

function shop_cart(): array
{
    $cart = $_SESSION["cart"] ?? [];
    if (!is_array($cart)) {
        $_SESSION["cart"] = [];
        return [];
    }

    $clean_cart = [];
    foreach ($cart as $id => $quantity) {
        $product_id = filter_var($id, FILTER_VALIDATE_INT);
        $product_quantity = filter_var($quantity, FILTER_VALIDATE_INT);
        if ($product_id && $product_id > 0 && $product_quantity && $product_quantity >= 1 && $product_quantity <= 99) {
            $clean_cart[$product_id] = $product_quantity;
        }
    }

    $_SESSION["cart"] = $clean_cart;
    return $clean_cart;
}

function shop_cart_products(mysqli $conn, array $cart): array
{
    if (!$cart) {
        return [];
    }

    $ids = array_map("intval", array_keys($cart));
    $placeholders = implode(",", array_fill(0, count($ids), "?"));
    $sql = "SELECT coffee_id, coffee_name, coffee_price, category, image
            FROM coffees
            WHERE coffee_id IN ($placeholders)";
    $stmt = mysqli_stmt_init($conn);

    if (!mysqli_stmt_prepare($stmt, $sql)) {
        die("Could not prepare the cart query: " . mysqli_error($conn));
    }

    $types = str_repeat("i", count($ids));
    $bind_arguments = [$stmt, $types];
    foreach ($ids as &$id) {
        $bind_arguments[] = &$id;
    }

    if (!call_user_func_array("mysqli_stmt_bind_param", $bind_arguments)) {
        die("Could not apply the cart products: " . mysqli_stmt_error($stmt));
    }

    if (!mysqli_stmt_execute($stmt)) {
        die("Could not load cart products: " . mysqli_stmt_error($stmt));
    }

    $result = mysqli_stmt_get_result($stmt);
    if (!$result) {
        die("Could not read cart products: " . mysqli_stmt_error($stmt));
    }

    $products = [];
    while ($product = mysqli_fetch_assoc($result)) {
        $id = (int) $product["coffee_id"];
        $product["quantity"] = $cart[$id];
        $product["line_total_cents"] = shop_money_cents($product["coffee_price"]) * $product["quantity"];
        $products[$id] = $product;
    }

    return $products;
}

function shop_money_cents(string $amount): int
{
    $parts = explode(".", $amount, 2);
    $whole = (int) $parts[0];
    $fraction = isset($parts[1]) ? str_pad(substr($parts[1], 0, 2), 2, "0") : "00";

    return $whole * 100 + (int) $fraction;
}
