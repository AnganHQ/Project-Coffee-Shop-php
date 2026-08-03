<?php
session_start();

if (!isset($_SESSION["user"]) || $_SESSION["role"] !== "admin") {
    header("Location: Login.php");
    exit();
}

require_once "DatabaseConnect.php";
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Coffees</title>
<link rel="stylesheet" href="Styles/ViewCoffees.css">
</head>

<body>

<h2>All Coffees</h2>

<a href="AddProduct.php">+ Add Coffee</a>

<div class="coffee-grid">

<?php
$sql = "SELECT * FROM coffees ORDER BY coffee_id DESC";
$result = mysqli_query($conn, $sql);

while ($row = mysqli_fetch_assoc($result)) {

    $id = $row["coffee_id"];
?>
    
<div class="coffee-card"
     onclick='openModal(<?php echo json_encode($row); ?>)'>

    <img src="uploads/<?php echo $row['image']; ?>">

    <h3><?php echo $row["coffee_name"]; ?></h3>
    <p>৳ <?php echo $row["coffee_price"]; ?></p>

    <div onclick="event.stopPropagation()">
        <a href="EditCoffee.php?id=<?php echo $id; ?>">✏️</a>
        <a href="DeleteCoffee.php?id=<?php echo $id; ?>"
           onclick="return confirm('Delete this coffee?')">🗑️</a>
    </div>

</div>

<?php } ?>

</div>

<div id="modal" style="display:none;">
    <div>
        <img id="mimg">
        <h2 id="mname"></h2>
        <p id="mprice"></p>
        <p id="mcat"></p>
        <p id="mdesc"></p>
        <button onclick="closeModal()">Close</button>
    </div>
</div>

<script>
function openModal(data) {
    document.getElementById("modal").style.display = "flex";

    document.getElementById("mimg").src = "uploads/" + data.image;
    document.getElementById("mname").innerText = data.coffee_name;
    document.getElementById("mprice").innerText = "Price: ৳" + data.coffee_price;
    document.getElementById("mcat").innerText = "Category: " + data.category;
    document.getElementById("mdesc").innerText = data.coffee_description;
}

function closeModal() {
    document.getElementById("modal").style.display = "none";
}
</script>

</body>
</html>