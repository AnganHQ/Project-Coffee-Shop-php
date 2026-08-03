<?php
session_start();
if (!isset($_SESSION["user"]) || $_SESSION["role"] !== "admin") {
    header("Location: Login.php");
    die();
}
require_once "DatabaseConnect.php";
$fullname = $_SESSION["fullname"] ?? "admin";
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin</title>
    <link rel="stylesheet" href="Styles/Adminindex.css">
</head>

<body>
    <div class="first-part">
        <div class="log-home">
            <button><a href="Logout.php">Log out</a></button>
            <button><a href="Home.html">Home</a></button>
        </div>
        <h1>Welcome <?php echo htmlspecialchars($fullname); ?></h1>
    </div>
    <div class="add-product">
        <p>Add products</p>
        <button><a href="Addproduct.php">+</a></button>
    </div>
    <div class="show-coffee">
        <p><a href="Viewcoffees.php">See more</a></p>
    </div>
    <div class="coffee-preview">

        <?php
        $sql = "SELECT * FROM coffees ORDER BY coffee_id DESC LIMIT 4";
        $result = mysqli_query($conn, $sql);

        if (mysqli_num_rows($result) > 0) {

            while ($row = mysqli_fetch_assoc($result)) {
                ?>

                <div class="coffee-card">
                    <img src="uploads/<?php echo $row['image']; ?>" width="100">
                    <h3><?php echo $row['coffee_name']; ?></h3>
                    <p>৳ <?php echo $row['coffee_price']; ?></p>
                </div>

                <?php
            }

        } else {
            echo "<p>No coffees available</p>";
        }
        ?>

    </div>
</body>

</html>