<?php
session_start();
require_once "ShopSupport.php";
shop_require_buyer();

require_once "DatabaseConnect.php";

$fullname = trim($_SESSION["fullname"] ?? "Coffee lover");
$cart = shop_cart();
$cart_item_count = array_sum($cart);
$csrf_token = shop_csrf_token();
$search = trim($_GET["search"] ?? "");
$category = trim($_GET["category"] ?? "");

$categories_result = mysqli_query(
    $conn,
    "SELECT DISTINCT category FROM coffees WHERE category <> '' ORDER BY category"
);
if (!$categories_result) {
    die("Could not load menu categories: " . mysqli_error($conn));
}

$categories = [];
while ($category_row = mysqli_fetch_assoc($categories_result)) {
    $categories[] = $category_row["category"];
}

$sql = "SELECT coffee_id, coffee_name, coffee_price, coffee_description, category, image
        FROM coffees";
$conditions = [];
$params = [];
$types = "";

if ($search !== "") {
    $conditions[] = "(coffee_name LIKE ? OR coffee_description LIKE ? OR category LIKE ?)";
    $search_term = "%" . $search . "%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= "sss";
}

if ($category !== "" && in_array($category, $categories, true)) {
    $conditions[] = "category = ?";
    $params[] = $category;
    $types .= "s";
}

if ($conditions) {
    $sql .= " WHERE " . implode(" AND ", $conditions);
}

$sql .= " ORDER BY coffee_id DESC";
$stmt = mysqli_stmt_init($conn);
if (!mysqli_stmt_prepare($stmt, $sql)) {
    die("Could not prepare the menu query: " . mysqli_error($conn));
}

if ($params) {
    $bind_arguments = [$stmt, $types];
    foreach ($params as &$param) {
        $bind_arguments[] = &$param;
    }

    if (!call_user_func_array("mysqli_stmt_bind_param", $bind_arguments)) {
        die("Could not apply menu filters: " . mysqli_stmt_error($stmt));
    }
}

if (!mysqli_stmt_execute($stmt)) {
    die("Could not load the menu: " . mysqli_stmt_error($stmt));
}

$coffees = mysqli_stmt_get_result($stmt);
if (!$coffees) {
    die("Could not read the menu: " . mysqli_stmt_error($stmt));
}

function buyer_escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, "UTF-8");
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f7f3ed">
    <title>Your cafe | Light Shot Cafe</title>
    <link rel="stylesheet" href="Styles/Buyerindex.css?v=<?php echo filemtime(__DIR__ . '/Styles/Buyerindex.css'); ?>">
</head>
<body>
    <header class="site-header">
        <a class="brand" href="Buyerindex.php" aria-label="Light Shot Cafe menu">
            <span class="brand-mark" aria-hidden="true">L</span>
            <span class="brand-name">Light Shot <small>CAFE</small></span>
        </a>
        <nav class="site-nav" aria-label="Main navigation">
            <a class="nav-link" href="Home.html">Home</a>
            <a class="nav-link active" href="Buyerindex.php" aria-current="page">Menu</a>
            <a class="nav-link" href="Cart.php">Cart (<?php echo $cart_item_count; ?>)</a>
            <a class="nav-link" href="MyOrders.php">My orders</a>
            <a class="nav-link" href="About.html">Our story</a>
            <span class="welcome-user">Hello, <?php echo buyer_escape($fullname); ?></span>
            <a class="nav-button" href="Logout.php">Sign out <span aria-hidden="true">↗</span></a>
        </nav>
    </header>

    <main>
        <section class="welcome-banner">
            <div class="welcome-copy">
                <p class="eyebrow"><span></span> A LITTLE SOMETHING FOR YOU</p>
                <h1>Your next favorite<br><em>is waiting.</em></h1>
                <p>Take a look around the menu and find something made for your moment.</p>
            </div>
            <div class="welcome-art" aria-hidden="true">
                <span class="art-ring art-ring-one"></span>
                <span class="art-ring art-ring-two"></span>
                <span class="art-cup">☕</span>
            </div>
        </section>

        <section class="menu-section" aria-labelledby="menu-title">
            <div class="section-heading">
                <div>
                    <p class="eyebrow"><span></span> MADE WITH CARE</p>
                    <h2 id="menu-title">The menu</h2>
                </div>
                <p class="menu-caption">Find something lovely, one cup at a time.</p>
            </div>

            <form class="menu-filters" action="Buyerindex.php" method="GET">
                <label class="search-field">
                    <span class="search-icon" aria-hidden="true">⌕</span>
                    <span class="visually-hidden">Search menu</span>
                    <input type="search" name="search" value="<?php echo buyer_escape($search); ?>" placeholder="Search coffees, flavors, categories..." autocomplete="off">
                </label>
                <label class="category-field">
                    <span class="visually-hidden">Filter by category</span>
                    <select name="category">
                        <option value="">All categories</option>
                        <?php foreach ($categories as $menu_category) { ?>
                            <option value="<?php echo buyer_escape($menu_category); ?>" <?php echo $category === $menu_category ? "selected" : ""; ?>>
                                <?php echo buyer_escape($menu_category); ?>
                            </option>
                        <?php } ?>
                    </select>
                </label>
                <button class="filter-button" type="submit">Find a favorite <span aria-hidden="true">→</span></button>
                <?php if ($search !== "" || $category !== "") { ?>
                    <a class="clear-filters" href="Buyerindex.php">Clear</a>
                <?php } ?>
            </form>

            <?php if (mysqli_num_rows($coffees) > 0) { ?>
                <div class="product-grid">
                    <?php while ($coffee = mysqli_fetch_assoc($coffees)) { ?>
                        <article class="product-card">
                            <div
                                class="product-open"
                                role="button"
                                tabindex="0"
                                data-id="<?php echo (int) $coffee["coffee_id"]; ?>"
                                data-name="<?php echo buyer_escape($coffee["coffee_name"]); ?>"
                                data-price="<?php echo buyer_escape(number_format((float) $coffee["coffee_price"], 2)); ?>"
                                data-category="<?php echo buyer_escape($coffee["category"]); ?>"
                                data-description="<?php echo buyer_escape($coffee["coffee_description"] ?? ""); ?>"
                                data-image="uploads/<?php echo rawurlencode($coffee["image"]); ?>"
                                aria-label="View details for <?php echo buyer_escape($coffee["coffee_name"]); ?>"
                            >
                                <div class="product-image">
                                    <img src="uploads/<?php echo rawurlencode($coffee["image"]); ?>" alt="" loading="lazy">
                                    <span class="category-tag"><?php echo buyer_escape($coffee["category"]); ?></span>
                                </div>
                                <div class="product-details">
                                    <div class="product-title-row">
                                        <h3><?php echo buyer_escape($coffee["coffee_name"]); ?></h3>
                                        <span class="product-price">৳ <?php echo number_format((float) $coffee["coffee_price"], 2); ?></span>
                                    </div>
                                    <?php if (trim($coffee["coffee_description"] ?? "") !== "") { ?>
                                        <p class="product-description"><?php echo buyer_escape($coffee["coffee_description"]); ?></p>
                                    <?php } else { ?>
                                        <p class="product-description">A cafe favorite, freshly made for you.</p>
                                    <?php } ?>
                                </div>
                            </div>
                            <form class="card-cart-form" action="Cart.php" method="POST">
                                <input type="hidden" name="csrf_token" value="<?php echo buyer_escape($csrf_token); ?>">
                                <input type="hidden" name="action" value="add">
                                <input type="hidden" name="id" value="<?php echo (int) $coffee["coffee_id"]; ?>">
                                <input type="hidden" name="quantity" value="1">
                                <button class="add-cart-button" type="submit"><span aria-hidden="true">＋</span> Add to cart</button>
                            </form>
                        </article>
                    <?php } ?>
                </div>
            <?php } else { ?>
                <div class="empty-state">
                    <span class="empty-icon" aria-hidden="true">☕</span>
                    <?php if ($search !== "" || $category !== "") { ?>
                        <h3>No matches this time.</h3>
                        <p>Try a different search or clear the filters to see the full menu.</p>
                        <a class="text-link" href="Buyerindex.php">Show the full menu <span aria-hidden="true">→</span></a>
                    <?php } else { ?>
                        <h3>Something good is brewing.</h3>
                        <p>There aren’t any menu items just yet. Please check back soon.</p>
                    <?php } ?>
                </div>
            <?php } ?>
        </section>
    </main>

    <dialog class="product-dialog" id="product-dialog" aria-labelledby="dialog-name">
        <div class="dialog-card">
            <button class="dialog-close" type="button" aria-label="Close product details">&times;</button>
            <img class="dialog-image" id="dialog-image" src="" alt="">
            <div class="dialog-details">
                <p class="dialog-category" id="dialog-category"></p>
                <h2 id="dialog-name"></h2>
                <p class="dialog-price" id="dialog-price"></p>
                <p class="dialog-description" id="dialog-description"></p>
                <form class="dialog-cart-form" action="Cart.php" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo buyer_escape($csrf_token); ?>">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="id" id="dialog-product-id" value="">
                    <label for="dialog-quantity">Quantity</label>
                    <input type="number" id="dialog-quantity" name="quantity" min="1" max="99" value="1">
                    <button class="button button-dark" type="submit">Add to cart <span aria-hidden="true">→</span></button>
                </form>
            </div>
        </div>
    </dialog>

    <footer class="site-footer">
        <a class="footer-brand" href="Buyerindex.php">Light Shot Cafe</a>
        <p>Good coffee. A moment to yourself.</p>
        <div class="footer-links"><a href="About.html">Our story</a><a href="Home.html">Home</a></div>
        <small>Made with care, served with a smile.</small>
    </footer>
    <script>
        const productDialog = document.getElementById("product-dialog");

        document.querySelectorAll(".product-open").forEach((product) => {
            const openProduct = () => {
                document.getElementById("dialog-image").src = product.dataset.image;
                document.getElementById("dialog-image").alt = product.dataset.name;
                document.getElementById("dialog-name").textContent = product.dataset.name;
                document.getElementById("dialog-category").textContent = product.dataset.category;
                document.getElementById("dialog-price").textContent = "৳ " + product.dataset.price;
                document.getElementById("dialog-product-id").value = product.dataset.id;
                document.getElementById("dialog-quantity").value = "1";
                document.getElementById("dialog-description").textContent =
                    product.dataset.description || "A cafe favorite, freshly made for you.";
                productDialog.showModal();
            };

            product.addEventListener("click", openProduct);
            product.addEventListener("keydown", (event) => {
                if (event.key === "Enter" || event.key === " ") {
                    event.preventDefault();
                    openProduct();
                }
            });
        });

        document.querySelector(".dialog-close").addEventListener("click", () => productDialog.close());
        productDialog.addEventListener("click", (event) => {
            if (event.target === productDialog) productDialog.close();
        });
    </script>
</body>
</html>
