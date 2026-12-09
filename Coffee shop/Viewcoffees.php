<?php
session_start();

if (!isset($_SESSION["user"]) || ($_SESSION["role"] ?? "") !== "admin") {
    header("Location: Login.php");
    exit();
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

require_once "DatabaseConnect.php";

$search = trim($_GET["search"] ?? "");
$message = $_SESSION["product_message"] ?? "";
unset($_SESSION["product_message"]);

$sql = "SELECT coffee_id, coffee_name, coffee_price, coffee_description, category, image
        FROM coffees";
$params = [];
$types = "";

if ($search !== "") {
    $sql .= " WHERE coffee_name LIKE ? OR category LIKE ? OR coffee_description LIKE ?";
    $search_term = "%" . $search . "%";
    $params = [$search_term, $search_term, $search_term];
    $types = "sss";
}

$sql .= " ORDER BY coffee_id DESC";
$stmt = mysqli_stmt_init($conn);
if (!mysqli_stmt_prepare($stmt, $sql)) {
    die("Could not prepare the product list: " . mysqli_error($conn));
}

if ($params) {
    mysqli_stmt_bind_param($stmt, $types, $params[0], $params[1], $params[2]);
}

if (!mysqli_stmt_execute($stmt)) {
    die("Could not load products: " . mysqli_stmt_error($stmt));
}

$products = mysqli_stmt_get_result($stmt);
if (!$products) {
    die("Could not read products: " . mysqli_stmt_error($stmt));
}

$product_count_result = mysqli_query($conn, "SELECT COUNT(*) AS total FROM coffees");
if (!$product_count_result) {
    die("Could not count products: " . mysqli_error($conn));
}
$product_count = (int) mysqli_fetch_assoc($product_count_result)["total"];

function coffee_escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, "UTF-8");
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu &amp; products | Light Shot Cafe</title>
    <link rel="stylesheet" href="Styles/Adminindex.css?v=<?php echo filemtime(__DIR__ . '/Styles/Adminindex.css'); ?>">
    <link rel="stylesheet" href="Styles/Viewcoffees.css?v=<?php echo filemtime(__DIR__ . '/Styles/Viewcoffees.css'); ?>">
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
                    <span class="profile-avatar"><?php echo coffee_escape(strtoupper(substr($_SESSION["fullname"] ?? "A", 0, 1))); ?></span>
                    <span class="profile-copy"><strong><?php echo coffee_escape($_SESSION["fullname"] ?? "Admin"); ?></strong><small>Administrator</small></span>
                    <a class="logout-link" href="Logout.php" aria-label="Log out" title="Log out">↗</a>
                </div>
            </div>
        </aside>

        <main class="main-content">
            <header class="page-topbar">
                <span><a href="Adminindex.php">Workspace</a><span class="crumb-divider">/</span><strong>Menu &amp; products</strong></span>
                <a class="store-status" href="Home.html"><span class="status-dot"></span>View storefront</a>
            </header>

            <div class="dashboard-content products-content">
                <section class="products-heading">
                    <div>
                        <p class="eyebrow">YOUR CATALOG</p>
                        <h1>Menu &amp; products</h1>
                        <p class="products-intro">Keep your cafe menu looking its best.</p>
                    </div>
                    <a class="button button-primary" href="Addproduct.php"><span aria-hidden="true">＋</span> Add a product</a>
                </section>

                <?php if ($message !== "") { ?>
                    <div class="list-message" role="status"><?php echo coffee_escape($message); ?></div>
                <?php } ?>

                <section class="catalog-panel" aria-label="Product catalog">
                    <div class="catalog-toolbar">
                        <div>
                            <h2>All products <span><?php echo number_format($product_count); ?></span></h2>
                            <p><?php echo $search !== "" ? "Showing matches for \"" . coffee_escape($search) . "\"" : "Your complete cafe menu"; ?></p>
                        </div>
                        <form class="catalog-search" action="Viewcoffees.php" method="GET">
                            <label class="visually-hidden" for="product-search">Search products</label>
                            <input id="product-search" name="search" type="search" value="<?php echo coffee_escape($search); ?>" placeholder="Search products...">
                            <button type="submit" aria-label="Search products">⌕</button>
                            <?php if ($search !== "") { ?><a class="clear-search" href="Viewcoffees.php">Clear</a><?php } ?>
                        </form>
                    </div>

                    <?php if (mysqli_num_rows($products) > 0) { ?>
                        <div class="coffee-grid">
                            <?php while ($product = mysqli_fetch_assoc($products)) { ?>
                                <article class="coffee-card">
                                    <button
                                        class="coffee-preview"
                                        type="button"
                                        data-name="<?php echo coffee_escape($product["coffee_name"]); ?>"
                                        data-price="<?php echo coffee_escape(number_format((float) $product["coffee_price"], 2)); ?>"
                                        data-category="<?php echo coffee_escape($product["category"]); ?>"
                                        data-description="<?php echo coffee_escape($product["coffee_description"] ?? ""); ?>"
                                        data-image="uploads/<?php echo rawurlencode($product["image"]); ?>"
                                        data-edit-url="EditCoffee.php?id=<?php echo (int) $product["coffee_id"]; ?>"
                                        aria-label="Preview <?php echo coffee_escape($product["coffee_name"]); ?>"
                                    >
                                        <img src="uploads/<?php echo rawurlencode($product["image"]); ?>" alt="<?php echo coffee_escape($product["coffee_name"]); ?>" loading="lazy">
                                        <span class="preview-hint">View details</span>
                                    </button>
                                    <div class="coffee-details">
                                        <p class="coffee-category"><?php echo coffee_escape($product["category"]); ?></p>
                                        <h3><?php echo coffee_escape($product["coffee_name"]); ?></h3>
                                        <div class="coffee-card-footer">
                                            <p class="coffee-price">৳ <?php echo number_format((float) $product["coffee_price"], 2); ?></p>
                                            <div class="product-actions">
                                                <a class="edit-link" href="EditCoffee.php?id=<?php echo (int) $product["coffee_id"]; ?>">Edit</a>
                                                <form action="DeleteCoffee.php" method="POST" onsubmit="return confirm('Delete this product from the menu? This cannot be undone.');">
                                                    <input type="hidden" name="id" value="<?php echo (int) $product["coffee_id"]; ?>">
                                                    <input type="hidden" name="csrf_token" value="<?php echo coffee_escape($_SESSION["csrf_token"]); ?>">
                                                    <button class="delete-link" type="submit">Delete</button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </article>
                            <?php } ?>
                        </div>
                    <?php } else { ?>
                        <div class="empty-state">
                            <span class="empty-icon" aria-hidden="true">＋</span>
                            <?php if ($search !== "") { ?>
                                <h3>No products found</h3>
                                <p>Try a different search, or return to your full menu.</p>
                                <a class="text-link" href="Viewcoffees.php">Show all products <span aria-hidden="true">→</span></a>
                            <?php } else { ?>
                                <h3>Your menu is ready for its first product.</h3>
                                <p>Add a coffee and it’ll appear here, ready for you to manage.</p>
                                <a class="button button-primary" href="Addproduct.php"><span aria-hidden="true">＋</span> Add your first product</a>
                            <?php } ?>
                        </div>
                    <?php } ?>
                </section>
            </div>
        </main>
    </div>

    <dialog class="product-dialog" id="product-dialog" aria-labelledby="dialog-name">
        <div class="dialog-card">
            <button class="dialog-close" type="button" aria-label="Close product details">&times;</button>
            <img class="dialog-image" id="dialog-image" src="" alt="">
            <div class="dialog-details">
                <p class="coffee-category" id="dialog-category"></p>
                <h2 id="dialog-name"></h2>
                <p class="dialog-price" id="dialog-price"></p>
                <p class="dialog-description" id="dialog-description"></p>
                <a class="button button-primary" id="dialog-edit" href="#">Edit product</a>
            </div>
        </div>
    </dialog>

    <script>
        const productDialog = document.getElementById("product-dialog");

        document.querySelectorAll(".coffee-preview").forEach((preview) => {
            preview.addEventListener("click", () => {
                document.getElementById("dialog-image").src = preview.dataset.image;
                document.getElementById("dialog-image").alt = preview.dataset.name;
                document.getElementById("dialog-name").textContent = preview.dataset.name;
                document.getElementById("dialog-category").textContent = preview.dataset.category;
                document.getElementById("dialog-price").textContent = "৳ " + preview.dataset.price;
                document.getElementById("dialog-description").textContent =
                    preview.dataset.description || "A cafe favorite, freshly made for you.";
                document.getElementById("dialog-edit").href = preview.dataset.editUrl;
                productDialog.showModal();
            });
        });

        document.querySelector(".dialog-close").addEventListener("click", () => productDialog.close());
        productDialog.addEventListener("click", (event) => {
            if (event.target === productDialog) productDialog.close();
        });
    </script>
</body>
</html>
