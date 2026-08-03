<?php
session_start();

if (!isset($_SESSION["user"]) || $_SESSION["role"] !== "admin") {
    header("Location: Login.php");
    exit();
}

require_once "DatabaseConnect.php";

if (!isset($_GET["id"])) {
    header("Location: ViewCoffees.php");
    exit();
}

$id = $_GET["id"];

// Fetch current coffee
$sql = "SELECT * FROM coffees WHERE coffee_id = ?";

$stmt = mysqli_stmt_init($conn);

if (!mysqli_stmt_prepare($stmt, $sql)) {
    die("SQL Error");
}

mysqli_stmt_bind_param($stmt, "i", $id);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$coffee = mysqli_fetch_assoc($result);

if (!$coffee) {
    die("Coffee not found");
}

$message = "";

// UPDATE
if (isset($_POST["update"])) {

    $coffee_name = trim($_POST["coffee_name"]);
    $coffee_price = $_POST["coffee_price"];
    $coffee_description = trim($_POST["coffee_description"]);
    $category = trim($_POST["category"]);

    $current_image = $coffee["image"];

    // Check if new image uploaded
    if (isset($_FILES["image"]) && $_FILES["image"]["error"] === 0) {

        $img_name = $_FILES["image"]["name"];
        $img_tmp = $_FILES["image"]["tmp_name"];

        $img_ext = strtolower(pathinfo($img_name, PATHINFO_EXTENSION));

        $allowed = ["jpg", "jpeg", "png", "webp"];

        if (in_array($img_ext, $allowed)) {

            $new_img_name = uniqid("coffee_", true) . "." . $img_ext;

            $upload_path = "uploads/" . $new_img_name;

            if (move_uploaded_file($img_tmp, $upload_path)) {

                // Delete old image
                $old_image_path = "uploads/" . $current_image;

                if (file_exists($old_image_path)) {
                    unlink($old_image_path);
                }

                $current_image = $new_img_name;
            }
        }
    }

    // Update query
    $update_sql = "UPDATE coffees 
                   SET coffee_name=?, 
                       coffee_price=?, 
                       coffee_description=?, 
                       category=?, 
                       image=?
                   WHERE coffee_id=?";

    $update_stmt = mysqli_stmt_init($conn);

    if (mysqli_stmt_prepare($update_stmt, $update_sql)) {

        mysqli_stmt_bind_param(
            $update_stmt,
            "sdsssi",
            $coffee_name,
            $coffee_price,
            $coffee_description,
            $category,
            $current_image,
            $id
        );

        mysqli_stmt_execute($update_stmt);

        $message = "Coffee updated successfully!";

        // Refresh coffee data
        header("Location: ViewCoffees.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Edit Coffee</title>
</head>

<body>

<h2>Edit Coffee</h2>

<?php if (!empty($message)) echo "<p>$message</p>"; ?>

<form method="POST" enctype="multipart/form-data">

    <input type="text"
           name="coffee_name"
           value="<?php echo htmlspecialchars($coffee['coffee_name']); ?>">
    <br><br>

    <input type="text"
           name="coffee_price"
           value="<?php echo htmlspecialchars($coffee['coffee_price']); ?>">
    <br><br>

    <input type="text"
           name="category"
           value="<?php echo htmlspecialchars($coffee['category']); ?>">
    <br><br>

    <textarea name="coffee_description"><?php
        echo htmlspecialchars($coffee['coffee_description']);
    ?></textarea>

    <br><br>

    <img src="uploads/<?php echo $coffee['image']; ?>" width="120">

    <br><br>

    <input type="file" name="image">

    <br><br>

    <button type="submit" name="update">
        Update Coffee
    </button>

</form>

</body>
</html>