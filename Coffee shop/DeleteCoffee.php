<?php
session_start();

if (!isset($_SESSION["user"]) || ($_SESSION["role"] ?? "") !== "admin") {
    header("Location: Login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: Viewcoffees.php");
    exit();
}

if (
    empty($_SESSION["csrf_token"])
    || !isset($_POST["csrf_token"])
    || !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
) {
    http_response_code(403);
    exit("Invalid request token. Refresh the product list and try again.");
}

$id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    exit("A valid product ID is required.");
}

require_once "DatabaseConnect.php";

$select_stmt = mysqli_stmt_init($conn);
$select_sql = "SELECT image FROM coffees WHERE coffee_id = ?";
if (!mysqli_stmt_prepare($select_stmt, $select_sql)) {
    die("Could not prepare product lookup: " . mysqli_error($conn));
}
mysqli_stmt_bind_param($select_stmt, "i", $id);
if (!mysqli_stmt_execute($select_stmt)) {
    die("Could not find the product: " . mysqli_stmt_error($select_stmt));
}

$result = mysqli_stmt_get_result($select_stmt);
$product = mysqli_fetch_assoc($result);
mysqli_stmt_close($select_stmt);

if (!$product) {
    $_SESSION["product_message"] = "That product was already removed or could not be found.";
    header("Location: Viewcoffees.php");
    exit();
}

$delete_stmt = mysqli_stmt_init($conn);
$delete_sql = "DELETE FROM coffees WHERE coffee_id = ?";
if (!mysqli_stmt_prepare($delete_stmt, $delete_sql)) {
    die("Could not prepare product deletion: " . mysqli_error($conn));
}
mysqli_stmt_bind_param($delete_stmt, "i", $id);
if (!mysqli_stmt_execute($delete_stmt)) {
    die("Could not delete the product: " . mysqli_stmt_error($delete_stmt));
}
mysqli_stmt_close($delete_stmt);

$image_name = basename($product["image"]);
$image_path = __DIR__ . DIRECTORY_SEPARATOR . "uploads" . DIRECTORY_SEPARATOR . $image_name;
if (is_file($image_path) && !unlink($image_path)) {
    $_SESSION["product_message"] = "Product deleted, but its image could not be removed.";
} else {
    $_SESSION["product_message"] = "Product deleted from the menu.";
}

header("Location: Viewcoffees.php");
exit();
?>
