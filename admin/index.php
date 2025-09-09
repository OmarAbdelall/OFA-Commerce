<?php
// Include header
require_once 'includes/header.php';

// Get dashboard statistics
$totalProducts = 0;
$totalOrders = 0;
$totalCustomers = 0;
$totalRevenue = 0;

// Get total products
$sql = "SELECT COUNT(*) as total FROM products";
$result = mysqli_query($conn, $sql);
if ($result) {
    $row = mysqli_fetch_assoc($result);
    $totalProducts = $row['total'];
}

// Get total orders
$sql = "SELECT COUNT(*) as total FROM orders";
$result = mysqli_query($conn, $sql);
if ($result) {
    $row = mysqli_fetch_assoc($result);
    $totalOrders = $row['total'];
}

// Get total customers
$sql = "SELECT COUNT(*) as total FROM users";
$result = mysqli_query($conn, $sql);
if ($result) {
    $row = mysqli_fetch_assoc($result);
    $totalCustomers = $row['total'];
}

// Get total revenue
$sql = "SELECT SUM(total) as revenue FROM orders";
$result = mysqli_query($conn, $sql);
if ($result) {
    $row = mysqli_fetch_assoc($result);
    $totalRevenue = $row['revenue'] ?: 0;
}

// Get recent orders
$recentOrders = [];
$sql = "SELECT o.*, u.full_name 
        FROM orders o 
        LEFT JOIN users u ON o.user_id = u.user_id 
        ORDER BY o.order_date DESC 
        LIMIT 5";
$result = mysqli_query($conn, $sql);
if (mysqli_num_rows($result) > 0) {
    while ($row = mysqli_fetch_assoc($result)) {
        $recentOrders[] = $row;
    }
}

// Get low stock products
$lowStockProducts = [];
$sql = "SELECT * FROM products WHERE stock <= 5 ORDER BY stock ASC LIMIT 5";
$result = mysqli_query($conn, $sql);
if (mysqli_num_rows($result) > 0) {
    while ($row = mysqli_fetch_assoc($result)) {
        $lowStockProducts[] = $row;
    }
}
?>

<!-- Dashboard Stats -->
<div class="row">
    <div class="col-3">
        <div class="card">
            <div class="card-body">
                <h3 class="card-title">Products</h3>
                <div class="text-center">
                    <h2><?php echo $totalProducts; ?></h2>
                    <p>Total Products</p>
                    <a href="products.php" class="btn btn-primary">View All</a>
                </div>
            </div>
        </div>
    </div>
    <div class="col-3">
        <div class="card">
            <div class="card-body">
                <h3 class="card-title">Orders</h3>
                <div class="text-center">
                    <h2><?php echo $totalOrders; ?></h2>
                    <p>Total Orders</p>
                    <a href="orders.php" class="btn btn-primary">View All</a>
                </div>
            </div>
        </div>
    </div>
    <div class="col-3">
        <div class="card">
            <div class="card-body">
                <h3 class="card-title">Customers</h3>
                <div class="text-center">
                    <h2><?php echo $totalCustomers; ?></h2>
                    <p>Total Customers</p>
                    <a href="customers.php" class="btn btn-primary">View All</a>
                </div>
            </div>
        </div>
    </div>
    <!-- <div class="col-3">
        <div class="card">
            <div class="card-body">
                <h3 class="card-title">Revenue</h3>
                <div class="text-center">
                    <h2><?php echo formatPrice($totalRevenue); ?></h2>
                    <p>Total Revenue</p>
                    <a href="reports.php" class="btn btn-primary">View Reports</a>
                </div>
            </div>
        </div>
    </div> -->
</div>

<!-- Recent Orders -->
<div class="card mt-20">
    <div class="card-header">
        <h3 class="card-title">Recent Orders</h3>
        <a href="orders.php" class="btn btn-primary">View All</a>
    </div>
    <div class="card-body">
        <?php if (count($recentOrders) > 0): ?>
            <table class="table">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Date</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentOrders as $order): ?>
                        <tr>
                            <td>#<?php echo $order['order_id']; ?></td>
                            <td><?php echo $order['full_name']; ?></td>
                            <td><?php echo formatDate($order['order_date']); ?></td>
                            <td><?php echo formatPrice($order['total']); ?></td>
                            <td>
                                <?php 
                                switch ($order['status']) {
                                    case 'Pending':
                                        echo '<span class="text-warning">Pending</span>';
                                        break;
                                    case 'Processing':
                                        echo '<span class="text-info">Processing</span>';
                                        break;
                                    case 'Shipped':
                                        echo '<span class="text-primary">Shipped</span>';
                                        break;
                                    case 'Delivered':
                                        echo '<span class="text-success">Delivered</span>';
                                        break;
                                    case 'Cancelled':
                                        echo '<span class="text-danger">Cancelled</span>';
                                        break;
                                    default:
                                        echo $order['status'];
                                }
                                ?>
                            </td>
                            <td>
                                <a href="view-order.php?id=<?php echo $order['order_id']; ?>" class="btn btn-primary">View</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="text-center">No recent orders found.</p>
        <?php endif; ?>
    </div>
</div>

<!-- Low Stock Products -->
<div class="card mt-20">
    <div class="card-header">
        <h3 class="card-title">Low Stock Products</h3>
        <a href="products.php" class="btn btn-primary">View All Products</a>
    </div>
    <div class="card-body">
        <?php if (count($lowStockProducts) > 0): ?>
            <table class="table">
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Name</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lowStockProducts as $product): ?>
                        <tr>
                            <td>
                                <?php if (!empty($product['image'])): ?>
                                    <img src="../<?php echo $product['image']; ?>" alt="<?php echo $product['name']; ?>" width="60" style="max-height: 60px;">
                                <?php else: ?>
                                    <img src="../assets/images/no-image.jpg" alt="No Image" width="60" style="max-height: 60px;">
                                <?php endif; ?>
                            </td>
                            <td><?php echo $product['name']; ?></td>
                            <td><?php echo formatPrice($product['price']); ?></td>
                            <td>
                                <span class="text-danger"><?php echo $product['stock']; ?></span>
                            </td>
                            <td>
                                <a href="edit-product.php?id=<?php echo $product['product_id']; ?>" class="btn btn-primary">Edit</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="text-center">No low stock products found.</p>
        <?php endif; ?>
    </div>
</div>

<?php
// Include footer
require_once 'includes/footer.php';
?> 