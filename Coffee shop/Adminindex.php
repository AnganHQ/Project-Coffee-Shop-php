<?php
session_start();

if (!isset($_SESSION["user"]) || ($_SESSION["role"] ?? "") !== "admin") {
    header("Location: Login.php");
    exit();
}

require_once "DatabaseConnect.php";

$fullname = $_SESSION["fullname"] ?? "Admin";

$coffee_count_result = mysqli_query($conn, "SELECT COUNT(*) AS total FROM coffees");
if (!$coffee_count_result) {
    die("Could not load coffee statistics: " . mysqli_error($conn));
}
$coffee_count = (int) mysqli_fetch_assoc($coffee_count_result)["total"];

$user_count_result = mysqli_query($conn, "SELECT COUNT(*) AS total FROM userlist");
if (!$user_count_result) {
    die("Could not load user statistics: " . mysqli_error($conn));
}
$user_count = (int) mysqli_fetch_assoc($user_count_result)["total"];

$pending_order_result = mysqli_query($conn, "SELECT COUNT(*) AS total FROM orders WHERE order_status = 'pending'");
if (!$pending_order_result) {
    die("Could not load pending orders: " . mysqli_error($conn));
}
$pending_order_count = (int) mysqli_fetch_assoc($pending_order_result)["total"];

$coffee_result = mysqli_query(
    $conn,
    "SELECT coffee_id, coffee_name, coffee_price, category, image
     FROM coffees
     ORDER BY coffee_id DESC
     LIMIT 4"
);
if (!$coffee_result) {
    die("Could not load recent coffees: " . mysqli_error($conn));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Light Shot Cafe</title>
    <link rel="stylesheet" href="Styles/Adminindex.css?v=<?php echo filemtime(__DIR__ . '/Styles/Adminindex.css'); ?>">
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
                <a class="side-link is-active" href="Adminindex.php"><span class="side-icon" aria-hidden="true">⌂</span>Dashboard</a>
                <a class="side-link" href="Viewcoffees.php"><span class="side-icon" aria-hidden="true">▤</span>Menu &amp; products</a>
                <a class="side-link" href="Addproduct.php"><span class="side-icon" aria-hidden="true">＋</span>Add a product</a>
                <a class="side-link" href="Orders.php"><span class="side-icon" aria-hidden="true">▧</span>Orders</a>
            </nav>
            <div class="sidebar-bottom">
                <a class="side-link" href="Home.html"><span class="side-icon" aria-hidden="true">↗</span>Visit storefront</a>
                <div class="sidebar-divider"></div>
                <div class="admin-profile">
                    <span class="profile-avatar"><?php echo htmlspecialchars(strtoupper(substr($fullname, 0, 1)), ENT_QUOTES, "UTF-8"); ?></span>
                    <span class="profile-copy"><strong><?php echo htmlspecialchars($fullname, ENT_QUOTES, "UTF-8"); ?></strong><small>Administrator</small></span>
                    <a class="logout-link" href="Logout.php" aria-label="Log out" title="Log out">↗</a>
                </div>
            </div>
        </aside>

        <main class="main-content">
            <header class="page-topbar">
                <span>Workspace <span class="crumb-divider">/</span> <strong>Dashboard</strong></span>
                <span class="store-status"><span class="status-dot"></span>Store is active</span>
            </header>

            <div class="dashboard-content">
                <section class="welcome">
                    <div>
                        <p class="eyebrow"><?php echo strtoupper(date("l, F j")); ?></p>
                        <h1>A good day to make<br class="desktop-break"> something memorable.</h1>
                        <p class="welcome-copy">Here’s what’s happening at your coffee house.</p>
                    </div>
                    <a class="button button-primary" href="Addproduct.php"><span aria-hidden="true">＋</span> Add a product</a>
                </section>

                <section class="stats" aria-label="Store overview">
                    <article class="stat-card">
                        <div class="stat-card-top"><span class="stat-label">MENU ITEMS</span><span class="stat-icon" aria-hidden="true">▤</span></div>
                        <p class="stat-value"><?php echo number_format($coffee_count); ?></p>
                        <p class="stat-note">Products in your menu</p>
                    </article>
                    <article class="stat-card">
                        <div class="stat-card-top"><span class="stat-label">ACCOUNTS</span><span class="stat-icon icon-sage" aria-hidden="true">◎</span></div>
                        <p class="stat-value"><?php echo number_format($user_count); ?></p>
                        <p class="stat-note">Registered customers &amp; admins</p>
                    </article>
                    <a class="stat-card stat-card-link" href="Viewcoffees.php">
                        <div class="stat-card-top"><span class="stat-label">QUICK ACTION</span><span class="stat-icon icon-rose" aria-hidden="true">↗</span></div>
                        <p class="stat-action-title">Manage your menu</p>
                        <p class="stat-note">Edit details or remove a product</p>
                    </a>
                    <a class="stat-card stat-card-link" href="Orders.php">
                        <div class="stat-card-top"><span class="stat-label">ORDERS TO REVIEW</span><span class="stat-icon icon-rose" aria-hidden="true">▧</span></div>
                        <p class="stat-value"><?php echo number_format($pending_order_count); ?></p>
                        <p class="stat-note">Awaiting confirmation</p>
                    </a>
                </section>

                <section class="products-section">
                    <div class="section-heading">
                        <div>
                            <p class="eyebrow">YOUR CATALOG</p>
                            <h2>Recently added</h2>
                        </div>
                        <a class="text-link" href="Viewcoffees.php">View all products <span aria-hidden="true">→</span></a>
                    </div>

                    <?php if (mysqli_num_rows($coffee_result) > 0) { ?>
                        <div class="coffee-grid">
                            <?php while ($coffee = mysqli_fetch_assoc($coffee_result)) { ?>
                                <article class="coffee-card">
                                    <a class="coffee-image-link" href="EditCoffee.php?id=<?php echo (int) $coffee["coffee_id"]; ?>" aria-label="Edit <?php echo htmlspecialchars($coffee["coffee_name"], ENT_QUOTES, "UTF-8"); ?>">
                                        <img
                                            src="uploads/<?php echo rawurlencode($coffee["image"]); ?>"
                                            alt="<?php echo htmlspecialchars($coffee["coffee_name"], ENT_QUOTES, "UTF-8"); ?>"
                                            loading="lazy"
                                        >
                                    </a>
                                    <div class="coffee-details">
                                        <p class="coffee-category"><?php echo htmlspecialchars($coffee["category"], ENT_QUOTES, "UTF-8"); ?></p>
                                        <h3><?php echo htmlspecialchars($coffee["coffee_name"], ENT_QUOTES, "UTF-8"); ?></h3>
                                        <div class="coffee-card-footer">
                                            <p class="coffee-price">৳ <?php echo number_format((float) $coffee["coffee_price"], 2); ?></p>
                                            <a class="edit-link" href="EditCoffee.php?id=<?php echo (int) $coffee["coffee_id"]; ?>">Edit product <span aria-hidden="true">→</span></a>
                                        </div>
                                    </div>
                                </article>
                            <?php } ?>
                        </div>
                    <?php } else { ?>
                        <div class="empty-state">
                            <span class="empty-icon" aria-hidden="true">＋</span>
                            <h3>Your menu starts here.</h3>
                            <p>Add your first coffee and it’ll appear here, ready for you to manage.</p>
                            <a class="button button-primary" href="Addproduct.php">Add your first product <span aria-hidden="true">→</span></a>
                        </div>
                    <?php } ?>
                </section>
            </div>
        </main>
    </div>
</body>
</html>
