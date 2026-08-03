<?php
session_start();
if (!isset($_SESSION["user"]) || $_SESSION["role"] !== "admin") {
    header("Location: Login.php");
    die();
}
?>

<?php
if(isset($_POST["submit"])){
    $name = $_POST["name"];
    $price = $_POST["price"];
    $description = $_POST["description"];
    $category = $_POST["category"];

    $errors = array();

    if(empty($name) || empty($price) || empty($category)){
        array_push($errors, "Fields must be filled up");
    }

    if(!is_numeric($price) || $price < 0){
        array_push($errors, "invalid price value");
    }

    if(isset($_FILES["image"]) && $_FILES["image"]["error"] === 0){
        $img_name = $_FILES["image"]["name"];
        $img_size = $_FILES["image"]["size"];
        $img_tmp = $_FILES["image"]["tmp_name"];

        $img_ext = strtolower(pathinfo($img_name, PATHINFO_EXTENSION));
        $allowed_ext = ["jpg", "jpeg", "png", "webp"];
        if(!in_array($img_ext, $allowed_ext)){
            array_push($errors, "Only JPG, JPEG, PNG, WEBP allowed");
        }
        if($img_size > 2 * 1024 * 1024){
            array_push($errors, "Image must be less than 2MB");
        }

        $new_img_name = uniqid("Coffee_", true).".".$img_ext;
        $upload_path = "uploads/" . $new_img_name;
    }
    else{
        array_push($errors,"Image is required");
    }

    if(count($errors) > 0){
        foreach($errors as $error){
            echo"<div class = 'alerting'>".$error."</div>";
        }
    }else{
        if(!is_dir("uploads")){
            mkdir("uploads", 0777, true);
        }
        if(move_uploaded_file($img_tmp, $upload_path)){
            require_once "DatabaseConnect.php";
            $sql = "INSERT INTO coffees(coffee_name, coffee_price, coffee_description, category, image) VALUES(?,?,?,?,?)";
            $stmt = mysqli_stmt_init($conn);
            $prepare = mysqli_stmt_prepare($stmt, $sql);

            if($prepare){
                mysqli_stmt_bind_param($stmt,"sdsss", $name, $price, $description, $category, $new_img_name);
                mysqli_stmt_execute($stmt);
                echo"<div class = 'alerting'>Product added successfully</div>";
            }
            else{
                echo "Something went wrong";
            }
        }
        else{
            echo "Image upload failed";
        }
    }

}
else{
    echo "Something went wrong";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Products</title>
</head>
<body>
    <button><a href="Adminindex.php">Back</a></button>
    <div class="cointainer">
        <form action="Addproduct.php" class="product-form" id="product-form" enctype="multipart/form-data" novalidate method="POST">
            <div class="pro-sec">
                <label for="name">Product name</label>
                <input type="text" id="name" name="name" required placeholder=" ">
            </div>
            <br><br>
            <div class="pro-sec">
                <label for="price">Product price</label>
                <input type="text" id="price" name="price" required placeholder=" ">
            </div>
            <br><br>
            <div class="pro-sec">
                <label for="description">Description</label>
                <textarea id="description" name="description"></textarea>
            </div>
            <br><br>
            <div class="pro-sec">
                <label for="image">Image</label>
                <input type="file" id="image" name="image">
            </div>
            <br><br>
            <div class="pro-sec">
                <label for="category">Category</label>
                <input type="text" id="category" name="category" required placeholder=" ">
            </div>
            <br><br>
            <input type="submit" name="submit" id="submit">
        </form>
    </div>
</body>
</html>