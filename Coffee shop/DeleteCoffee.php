<?php
session_start();

if (!isset($_SESSION["user"]) || $_SESSION["role"] !== "admin") {
    header("Location: Login.php");
    exit();
}

require_once "DatabaseConnect.php";

if (isset($_GET["id"])) {

    $id = $_GET["id"];

    $sql = "SELECT image FROM coffees WHERE coffee_id = ?";

    $stmt = mysqli_stmt_init($conn);

    if (mysqli_stmt_prepare($stmt, $sql)) {

        mysqli_stmt_bind_param($stmt, "i", $id);

        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);

        $row = mysqli_fetch_assoc($result);

        if ($row) {

            $image = $row["image"];

            $delete_sql = "DELETE FROM coffees WHERE coffee_id = ?";

            $delete_stmt = mysqli_stmt_init($conn);

            if (mysqli_stmt_prepare($delete_stmt, $delete_sql)) {

                mysqli_stmt_bind_param($delete_stmt, "i", $id);

                mysqli_stmt_execute($delete_stmt);

                $image_path = "uploads/" . $image;

                if (file_exists($image_path)) {
                    unlink($image_path);
                }
            }
        }
    }
}

header("Location: ViewCoffees.php");
exit();
?>