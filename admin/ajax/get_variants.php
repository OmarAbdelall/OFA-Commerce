<?php
// No need to include the full header.php
session_start();

// Try different paths to find the right one - use relative paths to go up to the main directory
if (file_exists('../../includes/config.php')) {
    require_once '../../includes/config.php';
    require_once '../../includes/functions.php';
} elseif (file_exists('../includes/config.php')) {
    require_once '../includes/config.php';
    require_once '../includes/functions.php';
} else {
    // Last resort - try the absolute path 
    require_once $_SERVER['DOCUMENT_ROOT'] . '/OFA/includes/config.php';
    require_once $_SERVER['DOCUMENT_ROOT'] . '/OFA/includes/functions.php';
}

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    echo '<div class="alert alert-danger">You must be logged in as an admin</div>';
    exit;
}

// Check if product ID is provided
if (!isset($_POST['product_id']) || empty($_POST['product_id'])) {
    echo '<div class="alert alert-danger">Invalid product ID</div>';
    exit;
}

$product_id = (int) $_POST['product_id'];

// Get product details
$product = getProductById($product_id);
if (!$product) {
    echo '<div class="alert alert-danger">Product not found</div>';
    exit;
}

// Get product variants
$variants = getProductVariantsByProductId($product_id);

if (empty($variants)) {
    echo '<div class="alert alert-info">No variants found for this product</div>';
    exit;
}
?>

<h4><?php echo htmlspecialchars($product['name']); ?> - Variants</h4>

<table class="variant-table">
    <thead>
        <tr>
            <th>Size</th>
            <th>Color</th>
            <th>Price</th>
            <th>Stock</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($variants as $variant): ?>
            <tr>
                <td><?php echo !empty($variant['size']) ? htmlspecialchars($variant['size']) : '-'; ?></td>
                <td><?php echo !empty($variant['color']) ? htmlspecialchars($variant['color']) : '-'; ?></td>
                <td>
                    <?php if (!empty($variant['price'])): ?>
                        <?php echo formatPrice($variant['price']); ?>
                    <?php else: ?>
                        <em>Same as product</em>
                    <?php endif; ?>
                </td>
                <td><?php echo $variant['stock']; ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<div class="text-center mt-20">
    <a href="edit-product.php?id=<?php echo $product_id; ?>" class="btn btn-primary">Edit All Variants</a>
</div>