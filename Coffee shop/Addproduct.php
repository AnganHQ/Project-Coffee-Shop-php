<?php
session_start();

if (!isset($_SESSION["user"]) || ($_SESSION["role"] ?? "") !== "admin") {
    header("Location: Login.php");
    exit();
}

$errors = [];
$success = "";
$name = "";
$price = "";
$description = "";
$category = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST["name"] ?? "");
    $price = trim($_POST["price"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $category = trim($_POST["category"] ?? "");

    if ($name === "" || $price === "" || $category === "") {
        $errors[] = "Please complete the product name, price, and category.";
    }

    if ($price !== "" && (!is_numeric($price) || !is_finite((float) $price) || (float) $price < 0)) {
        $errors[] = "Enter a valid price of zero or more.";
    }

    $image = $_FILES["image"] ?? null;
    if (!$image || $image["error"] !== UPLOAD_ERR_OK) {
        $errors[] = "Choose an image to upload.";
    } else {
        $extension = strtolower(pathinfo($image["name"], PATHINFO_EXTENSION));
        $allowed_extensions = ["jpg", "jpeg", "png", "webp"];

        if (!in_array($extension, $allowed_extensions, true)) {
            $errors[] = "Use a JPG, JPEG, PNG, or WEBP image.";
        }

        if ($image["size"] > 2 * 1024 * 1024) {
            $errors[] = "The image must be smaller than 2 MB.";
        }
    }

    if (!$errors) {
        $image_name = uniqid("Coffee_", true) . "." . $extension;
        $upload_directory = __DIR__ . DIRECTORY_SEPARATOR . "uploads";
        $upload_path = $upload_directory . DIRECTORY_SEPARATOR . $image_name;

        if (!is_dir($upload_directory) && !mkdir($upload_directory, 0755, true)) {
            $errors[] = "The uploads folder could not be created.";
        } elseif (!move_uploaded_file($image["tmp_name"], $upload_path)) {
            $errors[] = "The image could not be uploaded. Please try again.";
        } else {
            require_once "DatabaseConnect.php";
            $sql = "INSERT INTO coffees(coffee_name, coffee_price, coffee_description, category, image)
                    VALUES(?, ?, ?, ?, ?)";
            $stmt = mysqli_stmt_init($conn);

            if (!mysqli_stmt_prepare($stmt, $sql)) {
                unlink($upload_path);
                $errors[] = "The product could not be saved: " . mysqli_error($conn);
            } else {
                mysqli_stmt_bind_param($stmt, "sdsss", $name, $price, $description, $category, $image_name);

                if (!mysqli_stmt_execute($stmt)) {
                    unlink($upload_path);
                    $errors[] = "The product could not be saved: " . mysqli_stmt_error($stmt);
                } else {
                    $success = "Product added to your menu.";
                    $name = "";
                    $price = "";
                    $description = "";
                    $category = "";
                }

                mysqli_stmt_close($stmt);
            }
        }
    }
}

function escape_form_value(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, "UTF-8");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add a product | Light Shot Cafe</title>
    <link rel="stylesheet" href="Styles/Adminindex.css?v=<?php echo filemtime(__DIR__ . '/Styles/Adminindex.css'); ?>">
    <link rel="stylesheet" href="Styles/Addproduct.css?v=<?php echo filemtime(__DIR__ . '/Styles/Addproduct.css'); ?>">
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
                <a class="side-link" href="Viewcoffees.php"><span class="side-icon" aria-hidden="true">▤</span>Menu &amp; products</a>
                <a class="side-link is-active" href="Addproduct.php"><span class="side-icon" aria-hidden="true">＋</span>Add a product</a>
                <a class="side-link" href="Orders.php"><span class="side-icon" aria-hidden="true">▧</span>Orders</a>
            </nav>
            <div class="sidebar-bottom">
                <a class="side-link" href="Home.html"><span class="side-icon" aria-hidden="true">↗</span>Visit storefront</a>
                <div class="sidebar-divider"></div>
                <div class="admin-profile">
                    <span class="profile-avatar"><?php echo escape_form_value(strtoupper(substr($_SESSION["fullname"] ?? "A", 0, 1))); ?></span>
                    <span class="profile-copy">
                        <strong><?php echo escape_form_value($_SESSION["fullname"] ?? "Admin"); ?></strong>
                        <small>Administrator</small>
                    </span>
                    <a class="logout-link" href="Logout.php" aria-label="Log out" title="Log out">↗</a>
                </div>
            </div>
        </aside>

        <main class="main-content">
            <header class="page-topbar">
                <span><a href="Adminindex.php">Workspace</a><span class="crumb-divider">/</span><strong>Add a product</strong></span>
                <a class="store-status" href="Viewcoffees.php"><span class="status-dot"></span>Back to menu</a>
            </header>

            <div class="dashboard-content add-product-content">
                <a class="back-link" href="Adminindex.php"><span aria-hidden="true">←</span> Dashboard</a>
                <section class="form-heading">
                    <div>
                        <p class="eyebrow">YOUR CATALOG</p>
                        <h1>Add a new product</h1>
                        <p class="form-intro">Give your next cafe favorite a place on the menu.</p>
                    </div>
                </section>

                <?php if ($success !== "") { ?>
                    <div class="form-notice notice-success" role="status">
                        <span class="notice-icon" aria-hidden="true">✓</span>
                        <span><?php echo escape_form_value($success); ?></span>
                        <a href="Viewcoffees.php">View menu <span aria-hidden="true">→</span></a>
                    </div>
                <?php } ?>

                <?php if ($errors) { ?>
                    <div class="form-notice notice-error" role="alert">
                        <strong>Please check the following:</strong>
                        <ul>
                            <?php foreach ($errors as $error) { ?>
                                <li><?php echo escape_form_value($error); ?></li>
                            <?php } ?>
                        </ul>
                    </div>
                <?php } ?>

                <form class="product-form" action="Addproduct.php" enctype="multipart/form-data" method="POST">
                    <div class="form-main">
                        <section class="form-panel">
                            <div class="panel-heading">
                                <span class="panel-number">01</span>
                                <div>
                                    <h2>Product details</h2>
                                    <p>Tell customers what makes this one special.</p>
                                </div>
                            </div>

                            <div class="field">
                                <label for="name">Product name <span>*</span></label>
                                <input type="text" id="name" name="name" value="<?php echo escape_form_value($name); ?>" placeholder="e.g. Brown Sugar Latte" maxlength="255" required>
                            </div>

                            <div class="field-row">
                                <div class="field">
                                    <label for="price">Price <span>*</span></label>
                                    <div class="price-input">
                                        <span>৳</span>
                                        <input type="number" id="price" name="price" value="<?php echo escape_form_value($price); ?>" placeholder="0.00" min="0" step="0.01" required>
                                    </div>
                                </div>
                                <div class="field">
                                    <label for="category">Category <span>*</span></label>
                                    <input type="text" id="category" name="category" value="<?php echo escape_form_value($category); ?>" placeholder="e.g. Cold coffee" maxlength="100" required>
                                </div>
                            </div>

                            <div class="field">
                                <label for="description">Description <span class="optional">(optional)</span></label>
                                <textarea id="description" name="description" rows="5" placeholder="Describe the flavor, ingredients, or what makes it a favorite..."><?php echo escape_form_value($description); ?></textarea>
                                <span class="field-hint">A short description helps customers choose their next favorite.</span>
                            </div>
                        </section>

                        <section class="form-panel image-panel">
                            <div class="panel-heading">
                                <span class="panel-number">02</span>
                                <div>
                                    <h2>Product photo</h2>
                                    <p>Choose a clear image for your menu.</p>
                                </div>
                            </div>
                            <label class="upload-area" for="image">
                                <span class="upload-icon" aria-hidden="true">↑</span>
                                <strong>Choose an image to upload</strong>
                                <span>JPG, PNG, or WEBP · up to 2 MB</span>
                                <span class="file-name" id="file-name">No image selected</span>
                            </label>
                            <input class="file-input" type="file" id="image" name="image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required>
                            <p class="field-hint">Use a well-lit photo that shows the product clearly.</p>
                        </section>
                    </div>

                    <footer class="form-actions">
                        <a class="cancel-link" href="Adminindex.php">Cancel</a>
                        <button class="button button-primary submit-button" type="submit" name="submit"><span aria-hidden="true">＋</span> Add to menu</button>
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
                : "No image selected";
        });
    </script>
</body>
</html>
