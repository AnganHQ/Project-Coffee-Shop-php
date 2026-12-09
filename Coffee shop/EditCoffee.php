<?php
session_start();

if (!isset($_SESSION["user"]) || ($_SESSION["role"] ?? "") !== "admin") {
    header("Location: Login.php");
    exit();
}

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    header("Location: Viewcoffees.php");
    exit();
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

require_once "DatabaseConnect.php";

$stmt = mysqli_stmt_init($conn);
$sql = "SELECT coffee_id, coffee_name, coffee_price, coffee_description, category, image
        FROM coffees
        WHERE coffee_id = ?";
if (!mysqli_stmt_prepare($stmt, $sql)) {
    die("Could not prepare product lookup: " . mysqli_error($conn));
}
mysqli_stmt_bind_param($stmt, "i", $id);
if (!mysqli_stmt_execute($stmt)) {
    die("Could not load product: " . mysqli_stmt_error($stmt));
}

$result = mysqli_stmt_get_result($stmt);
$coffee = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$coffee) {
    http_response_code(404);
    exit("Coffee not found.");
}

$errors = [];
$name = $coffee["coffee_name"];
$price = (string) $coffee["coffee_price"];
$description = $coffee["coffee_description"] ?? "";
$category = $coffee["category"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (
        empty($_SESSION["csrf_token"])
        || !isset($_POST["csrf_token"])
        || !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        http_response_code(403);
        exit("Invalid request token. Reload the page and try again.");
    }

    $name = trim($_POST["coffee_name"] ?? "");
    $price = trim($_POST["coffee_price"] ?? "");
    $description = trim($_POST["coffee_description"] ?? "");
    $category = trim($_POST["category"] ?? "");

    if ($name === "" || $price === "" || $category === "") {
        $errors[] = "Product name, price, and category are required.";
    }

    if ($name !== "" && strlen($name) > 255) {
        $errors[] = "Product name must be 255 characters or fewer.";
    }

    if ($category !== "" && strlen($category) > 100) {
        $errors[] = "Category must be 100 characters or fewer.";
    }

    if ($price !== "" && (!is_numeric($price) || !is_finite((float) $price) || (float) $price < 0)) {
        $errors[] = "Enter a valid price of zero or more.";
    }

    $new_image_name = $coffee["image"];
    $uploaded_image_path = "";
    $image = $_FILES["image"] ?? null;

    if ($image && $image["error"] !== UPLOAD_ERR_NO_FILE) {
        if ($image["error"] !== UPLOAD_ERR_OK) {
            $errors[] = "The new image could not be uploaded. Please try again.";
        } elseif ($image["size"] > 2 * 1024 * 1024) {
            $errors[] = "The image must be smaller than 2 MB.";
        } else {
            $extension = strtolower(pathinfo($image["name"], PATHINFO_EXTENSION));
            $allowed_types = [
                "jpg" => "image/jpeg",
                "jpeg" => "image/jpeg",
                "png" => "image/png",
                "webp" => "image/webp",
            ];
            $detected_type = (new finfo(FILEINFO_MIME_TYPE))->file($image["tmp_name"]);

            if (!isset($allowed_types[$extension]) || $detected_type !== $allowed_types[$extension]) {
                $errors[] = "Use a valid JPG, JPEG, PNG, or WEBP image.";
            } else {
                $new_image_name = uniqid("Coffee_", true) . "." . $extension;
                $uploaded_image_path = __DIR__ . DIRECTORY_SEPARATOR . "uploads" . DIRECTORY_SEPARATOR . $new_image_name;
            }
        }
    }

    if (!$errors && $uploaded_image_path !== "") {
        $upload_directory = dirname($uploaded_image_path);
        if (!is_dir($upload_directory) && !mkdir($upload_directory, 0755, true)) {
            $errors[] = "The uploads folder could not be created.";
        } elseif (!move_uploaded_file($image["tmp_name"], $uploaded_image_path)) {
            $errors[] = "The new image could not be saved. Please try again.";
        }
    }

    if (!$errors) {
        $update_stmt = mysqli_stmt_init($conn);
        $update_sql = "UPDATE coffees
                       SET coffee_name = ?, coffee_price = ?, coffee_description = ?, category = ?, image = ?
                       WHERE coffee_id = ?";

        if (!mysqli_stmt_prepare($update_stmt, $update_sql)) {
            if ($uploaded_image_path !== "" && is_file($uploaded_image_path)) {
                unlink($uploaded_image_path);
            }
            $errors[] = "Could not prepare the product update: " . mysqli_error($conn);
        } else {
            mysqli_stmt_bind_param(
                $update_stmt,
                "sdsssi",
                $name,
                $price,
                $description,
                $category,
                $new_image_name,
                $id
            );

            if (!mysqli_stmt_execute($update_stmt)) {
                if ($uploaded_image_path !== "" && is_file($uploaded_image_path)) {
                    unlink($uploaded_image_path);
                }
                $errors[] = "Could not update the product: " . mysqli_stmt_error($update_stmt);
            } else {
                mysqli_stmt_close($update_stmt);

                if ($new_image_name !== $coffee["image"]) {
                    $old_image_path = __DIR__ . DIRECTORY_SEPARATOR . "uploads" . DIRECTORY_SEPARATOR . basename($coffee["image"]);
                    if (is_file($old_image_path)) {
                        unlink($old_image_path);
                    }
                }

                $_SESSION["product_message"] = "Product updated successfully.";
                header("Location: Viewcoffees.php");
                exit();
            }

            mysqli_stmt_close($update_stmt);
        }
    }
}

function edit_coffee_escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, "UTF-8");
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit product | Light Shot Cafe</title>
    <link rel="stylesheet" href="Styles/Adminindex.css?v=<?php echo filemtime(__DIR__ . '/Styles/Adminindex.css'); ?>">
    <link rel="stylesheet" href="Styles/Addproduct.css?v=<?php echo filemtime(__DIR__ . '/Styles/Addproduct.css'); ?>">
    <link rel="stylesheet" href="Styles/EditCoffee.css?v=<?php echo filemtime(__DIR__ . '/Styles/EditCoffee.css'); ?>">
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
                <a class="side-link is-active" href="Viewcoffees.php"><span class="side-icon" aria-hidden="true">▤</span>Menu &amp; products</a>
                <a class="side-link" href="Addproduct.php"><span class="side-icon" aria-hidden="true">＋</span>Add a product</a>
                <a class="side-link" href="Orders.php"><span class="side-icon" aria-hidden="true">▧</span>Orders</a>
            </nav>
            <div class="sidebar-bottom">
                <a class="side-link" href="Home.html"><span class="side-icon" aria-hidden="true">↗</span>Visit storefront</a>
                <div class="sidebar-divider"></div>
                <div class="admin-profile">
                    <span class="profile-avatar"><?php echo edit_coffee_escape(strtoupper(substr($_SESSION["fullname"] ?? "A", 0, 1))); ?></span>
                    <span class="profile-copy"><strong><?php echo edit_coffee_escape($_SESSION["fullname"] ?? "Admin"); ?></strong><small>Administrator</small></span>
                    <a class="logout-link" href="Logout.php" aria-label="Log out" title="Log out">↗</a>
                </div>
            </div>
        </aside>

        <main class="main-content">
            <header class="page-topbar">
                <span><a href="Adminindex.php">Workspace</a><span class="crumb-divider">/</span><a href="Viewcoffees.php">Menu &amp; products</a><span class="crumb-divider">/</span><strong>Edit product</strong></span>
                <a class="store-status" href="Viewcoffees.php"><span class="status-dot"></span>Back to products</a>
            </header>

            <div class="dashboard-content add-product-content">
                <a class="back-link" href="Viewcoffees.php"><span aria-hidden="true">←</span> All products</a>
                <section class="form-heading">
                    <div>
                        <p class="eyebrow">YOUR CATALOG</p>
                        <h1>Edit product</h1>
                        <p class="form-intro">Update the details customers see on your menu.</p>
                    </div>
                </section>

                <?php if ($errors) { ?>
                    <div class="form-notice notice-error" role="alert">
                        <strong>Please check the following:</strong>
                        <ul>
                            <?php foreach ($errors as $error) { ?>
                                <li><?php echo edit_coffee_escape($error); ?></li>
                            <?php } ?>
                        </ul>
                    </div>
                <?php } ?>

                <form class="product-form" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo edit_coffee_escape($_SESSION["csrf_token"]); ?>">
                    <div class="form-main">
                        <section class="form-panel">
                            <div class="panel-heading">
                                <span class="panel-number">01</span>
                                <div><h2>Product details</h2><p>Make sure your menu information is up to date.</p></div>
                            </div>

                            <div class="field">
                                <label for="coffee_name">Product name <span>*</span></label>
                                <input type="text" id="coffee_name" name="coffee_name" value="<?php echo edit_coffee_escape($name); ?>" maxlength="255" required>
                            </div>

                            <div class="field-row">
                                <div class="field">
                                    <label for="coffee_price">Price <span>*</span></label>
                                    <div class="price-input">
                                        <span>৳</span>
                                        <input type="number" id="coffee_price" name="coffee_price" value="<?php echo edit_coffee_escape($price); ?>" min="0" step="0.01" required>
                                    </div>
                                </div>
                                <div class="field">
                                    <label for="category">Category <span>*</span></label>
                                    <input type="text" id="category" name="category" value="<?php echo edit_coffee_escape($category); ?>" maxlength="100" required>
                                </div>
                            </div>

                            <div class="field">
                                <label for="coffee_description">Description <span class="optional">(optional)</span></label>
                                <textarea id="coffee_description" name="coffee_description" rows="5" placeholder="Describe the flavor, ingredients, or what makes it a favorite..."><?php echo edit_coffee_escape($description); ?></textarea>
                                <span class="field-hint">A short description helps customers choose their next favorite.</span>
                            </div>
                        </section>

                        <section class="form-panel image-panel">
                            <div class="panel-heading">
                                <span class="panel-number">02</span>
                                <div><h2>Product photo</h2><p>Keep the current photo or choose a replacement.</p></div>
                            </div>
                            <div class="current-image">
                                <img src="uploads/<?php echo rawurlencode($coffee["image"]); ?>" alt="Current photo of <?php echo edit_coffee_escape($coffee["coffee_name"]); ?>">
                                <span>Current product photo</span>
                            </div>
                            <label class="upload-area" for="image">
                                <span class="upload-icon" aria-hidden="true">↑</span>
                                <strong>Choose a replacement image</strong>
                                <span>JPG, PNG, or WEBP · up to 2 MB</span>
                                <span class="file-name" id="file-name">No new image selected</span>
                            </label>
                            <input class="file-input" type="file" id="image" name="image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                        </section>
                    </div>

                    <footer class="form-actions">
                        <a class="cancel-link" href="Viewcoffees.php">Cancel</a>
                        <button class="button button-primary submit-button" type="submit"><span aria-hidden="true">✓</span> Save changes</button>
                    </footer>
                </form>
            </div>
        </main>
    </div>
    <script>
        const imageInput = document.getElementById("image");
        const fileName = document.getElementById("file-name");

        imageInput.addEventListener("change", () => {
            fileName.textContent = imageInput.files.length
                ? imageInput.files[0].name
                : "No new image selected";
        });
    </script>
</body>
</html>
