<?php
// Include header
require_once 'includes/header.php';

//delete product if requested
if (isset($_GET['delete'])) {
    $product_id = (int) $_GET['delete'];
    
    //first, check if there are any product variants to delete
    $sql = "DELETE FROM product_variants WHERE product_id = $product_id";
    mysqli_query($conn, $sql);
    
    //then delete the product
    $sql = "DELETE FROM products WHERE product_id = $product_id";
    if (mysqli_query($conn, $sql)) {
        $successMessage = "Product deleted successfully.";
    } else {
        $errorMessage = "Error deleting product: " . mysqli_error($conn);
    }
}

//get filter parameters
$category_filter = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$subcategory_filter = isset($_GET['subcategory']) ? (int)$_GET['subcategory'] : 0;
$discount_filter = isset($_GET['discount']) ? $_GET['discount'] : '';
$sort_by = isset($_GET['sort']) ? $_GET['sort'] : 'product_id_desc';

//build filter query
$filter_conditions = [];
$filter_params = [];

if ($category_filter > 0) {
    $filter_conditions[] = "p.category_id = $category_filter";
}

if ($subcategory_filter > 0) {
    $filter_conditions[] = "p.subcategory_id = $subcategory_filter";
}

if ($discount_filter == 'yes') {
    $filter_conditions[] = "(p.discount_type IS NOT NULL AND p.discount_value > 0 AND (p.discount_end IS NULL OR p.discount_end >= CURDATE()) AND (p.discount_start IS NULL OR p.discount_start <= CURDATE()))";
}

$filter_sql = !empty($filter_conditions) ? " WHERE " . implode(" AND ", $filter_conditions) : "";

//set sorting
switch ($sort_by) {
    case 'name_asc':
        $order_by = "p.name ASC";
        break;
    case 'name_desc':
        $order_by = "p.name DESC";
        break;
    case 'price_asc':
        $order_by = "p.price ASC";
        break;
    case 'price_desc':
        $order_by = "p.price DESC";
        break;
    case 'product_id_asc':
        $order_by = "p.product_id ASC";
        break;
    case 'product_id_desc':
    default:
        $order_by = "p.product_id DESC";
        break;
}

//get all products with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;// The offset tells the database where to start returning rows.

//For example:

//Page 1 → offset = (1 - 1) × 10 = 0 → start at the 0th product

//Page 2 → offset = (2 - 1) × 10 = 10 → start at the 10th product

//Page 3 → offset = (3 - 1) × 10 = 20 → start at the 20th product


//get total products count
$totalProductsQuery = "SELECT COUNT(*) as total FROM products p $filter_sql";
$totalResult = mysqli_query($conn, $totalProductsQuery);
$totalProducts = mysqli_fetch_assoc($totalResult)['total'];
$totalPages = ceil($totalProducts / $limit); // ceil to round up to the nearest whole number of pages.

//get products with category and subcategory names
$productsQuery = "SELECT p.*, c.category_name, s.subcategory_name,
                  (SELECT COUNT(*) FROM product_variants WHERE product_id = p.product_id) as variant_count
                  FROM products p
                  LEFT JOIN categories c ON p.category_id = c.category_id
                  LEFT JOIN subcategories s ON p.subcategory_id = s.subcategory_id
                  $filter_sql
                  ORDER BY $order_by
                  LIMIT $limit OFFSET $offset";

$result = mysqli_query($conn, $productsQuery);
$products = [];

if (mysqli_num_rows($result) > 0) {
    while ($row = mysqli_fetch_assoc($result)) {
        //calculate discount price if applicable
        if (!empty($row['discount_type']) && $row['discount_value'] > 0) {
            $now = new DateTime();
            $start_date = !empty($row['discount_start']) ? new DateTime($row['discount_start']) : null;
            $end_date = !empty($row['discount_end']) ? new DateTime($row['discount_end']) : null;
            
            $discount_active = true;
            if ($start_date && $now < $start_date) {
                $discount_active = false;
            }
            if ($end_date && $now > $end_date) {
                $discount_active = false;
            }
            
            if ($discount_active) {
                if ($row['discount_type'] == 'percentage') {
                    $discount_amount = $row['price'] * ($row['discount_value'] / 100);
                    $row['discounted_price'] = $row['price'] - $discount_amount;
                } else { //fixed
                    $row['discounted_price'] = $row['price'] - $row['discount_value'];
                    if ($row['discounted_price'] < 0) {
                        $row['discounted_price'] = 0; //to avoid negative prices.
                    }
                }
            }
        }
        
        $products[] = $row;
    }
}

//get all categories for filter
$categories = getCategories();

//get all subcategories if category is selected
$subcategories = [];
if ($category_filter > 0) {
    $subcategories = getSubcategoriesByCategory($category_filter);
}
?>

<!-- toast Notification CSS -->
<style>
.toast-container {
    position: fixed;
    top: 20px;
    right: 20px;
    z-index: 9999;
}

.toast {
    min-width: 300px;
    padding: 15px 20px;
    border-radius: 5px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    margin-bottom: 10px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    opacity: 0;
    transform: translateX(100%);
    transition: opacity 0.3s ease-out, transform 0.3s ease-out;
}

.toast-success {
    background-color: #4CAF50;
    color: white;
}

.toast-error {
    background-color: #f44336;
    color: white;
}

.toast-close {
    color: white;
    font-weight: bold;
    cursor: pointer;
    font-size: 20px;
    margin-left: 10px;
}
</style>

<!-- Products List -->
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Products</h3>
        <a href="add-product.php" class="btn btn-primary">Add New Product</a>
    </div>
    
    <!-- Filter Options --> 
    <div class="card-body">
        <form action="" method="get" class="mb-20">
            <div class="row">
                <div class="col-3">
                    <div class="form-group">
                        <label for="category">Filter by Category</label>   <!--as you see, this.form.submit() is used to submit the form when the user changes the category filter.  -->
                        <select name="category" id="category" class="form-control" onchange="this.form.submit()">
                            <option value="0">All Categories</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['category_id']; ?>" <?php echo ($category_filter == $category['category_id']) ? 'selected' : ''; ?>>
                                    <?php echo $category['category_name']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="col-3">
                    <div class="form-group">
                        <label for="subcategory">Filter by Subcategory</label>
                        <select name="subcategory" id="subcategory" class="form-control" <?php echo (empty($subcategories)) ? 'disabled' : ''; ?> onchange="this.form.submit()">
                            <option value="0">All Subcategories</option>
                            <?php foreach ($subcategories as $subcategory): ?>
                                <option value="<?php echo $subcategory['subcategory_id']; ?>" <?php echo ($subcategory_filter == $subcategory['subcategory_id']) ? 'selected' : ''; ?>>
                                    <?php echo $subcategory['subcategory_name']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="col-3">
                    <div class="form-group">
                        <label for="discount">Discounted Items</label>
                        <select name="discount" id="discount" class="form-control" onchange="this.form.submit()">
                            <option value="">All Items</option>
                            <option value="yes" <?php echo ($discount_filter == 'yes') ? 'selected' : ''; ?>>Only Discounted</option>
                        </select>
                    </div>
                </div>
                <div class="col-3">
                    <div class="form-group">
                        <label for="sort">Sort By</label>
                        <select name="sort" id="sort" class="form-control" onchange="this.form.submit()">
                            <option value="product_id_desc" <?php echo ($sort_by == 'product_id_desc') ? 'selected' : ''; ?>>Newest First</option>
                            <option value="product_id_asc" <?php echo ($sort_by == 'product_id_asc') ? 'selected' : ''; ?>>Oldest First</option>
                            <option value="name_asc" <?php echo ($sort_by == 'name_asc') ? 'selected' : ''; ?>>Name (A-Z)</option>
                            <option value="name_desc" <?php echo ($sort_by == 'name_desc') ? 'selected' : ''; ?>>Name (Z-A)</option>
                            <option value="price_asc" <?php echo ($sort_by == 'price_asc') ? 'selected' : ''; ?>>Price (Low to High)</option>
                            <option value="price_desc" <?php echo ($sort_by == 'price_desc') ? 'selected' : ''; ?>>Price (High to Low)</option>
                        </select>
                    </div>
                </div>
            </div>
            <!-- Pass existing page parameter if it exists -->
            <?php if (isset($_GET['page'])): ?>
                <input type="hidden" name="page" value="<?php echo $_GET['page']; ?>">
            <?php endif; ?>
            
            <!-- Submit and Reset buttons -->
            <div class="mt-10">
                <!--<button type="submit" class="btn btn-primary">Apply Filters</button> -->
                <a href="products.php" class="btn btn-danger">Reset Filters</a>
            </div>
        </form>
        
        
        
        <p>Showing <?php echo count($products); ?> of <?php echo $totalProducts; ?> products</p>
        
        <?php if (count($products) > 0): ?>
            <table class="table">
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Subcategory</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Variants</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $product): ?>
                        <tr>
                            <td>
                                <?php if (!empty($product['image'])): ?>
                                    <a href="#" class="image-popup" data-image="../<?php echo $product['image']; ?>" data-title="<?php echo $product['name']; ?>">
                                        <img src="../<?php echo $product['image']; ?>" alt="<?php echo $product['name']; ?>" width="100" style="max-height: 100px; cursor: pointer;">
                                    </a>
                                <?php else: ?>
                                    <a href="#" class="image-popup" data-image="../assets/images/no-image.jpg" data-title="No Image">
                                        <img src="../assets/images/no-image.jpg" alt="No Image" width="100" style="max-height: 100px; cursor: pointer;">
                                    </a>
                                <?php endif; ?>
                            </td>
                            <td><?php echo $product['name']; ?></td>
                            <td><?php echo $product['category_name']; ?></td>
                            <td><?php echo $product['subcategory_name']; ?></td>
                            <td>
                                <?php if (isset($product['discounted_price'])): ?>
                                    <span class="text-danger" style="text-decoration: line-through;"><?php echo formatPrice($product['price']); ?></span><br>
                                    <span class="text-success"><?php echo formatPrice($product['discounted_price']); ?></span>
                                    <small>
                                        <?php 
                                        if ($product['discount_type'] == 'percentage') {
                                            echo "(-{$product['discount_value']}%)";
                                        } else {
                                            echo "(-" . formatPrice($product['discount_value']) . ")";
                                        }
                                        ?>
                                    </small>
                                <?php else: ?>
                                    <?php echo formatPrice($product['price']); ?>
                                <?php endif; ?>
                            </td>
                            <td><?php echo $product['stock']; ?></td>
                            <td>
                                <?php if ($product['variant_count'] > 0): ?>
                                    <a href="#" class="variant-popup" data-product-id="<?php echo $product['product_id']; ?>">
                                        <span class="badge" style="background-color: var(--accent-color); color: white; cursor: pointer;"><?php echo $product['variant_count']; ?> variants</span>
                                    </a>
                                <?php else: ?>
                                    <span class="badge" style="background-color: #ddd;">None</span>
                                <?php endif; ?>
                            </td>
                            <td class="actions">
                                <a href="edit-product.php?id=<?php echo $product['product_id']; ?>" class="btn btn-primary">Edit</a>
                                <a href="products.php?delete=<?php echo $product['product_id']; ?>" class="btn btn-danger delete-confirm">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="text-center mt-20">
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="products.php?page=<?php echo ($page - 1); ?><?php echo (!empty($_GET['category'])) ? '&category=' . $_GET['category'] : ''; ?><?php echo (!empty($_GET['subcategory'])) ? '&subcategory=' . $_GET['subcategory'] : ''; ?><?php echo (!empty($_GET['discount'])) ? '&discount=' . $_GET['discount'] : ''; ?><?php echo (!empty($_GET['sort'])) ? '&sort=' . $_GET['sort'] : ''; ?>" class="btn btn-primary">&laquo; Previous</a>
                        <?php endif; ?>
                        
                        <?php 
                        //show limited page numbers with ellipsis
                        $start_page = max(1, $page - 2);
                        $end_page = min($totalPages, $page + 2);
                        
                        if ($start_page > 1) {
                            echo '<a href="products.php?page=1' . 
                                 (!empty($_GET['category']) ? '&category=' . $_GET['category'] : '') . 
                                 (!empty($_GET['subcategory']) ? '&subcategory=' . $_GET['subcategory'] : '') . 
                                 (!empty($_GET['discount']) ? '&discount=' . $_GET['discount'] : '') . 
                                 (!empty($_GET['sort']) ? '&sort=' . $_GET['sort'] : '') . 
                                 '" class="btn btn-primary">1</a>';
                            
                            if ($start_page > 2) {
                                echo '<span class="pagination-ellipsis">...</span>';
                            }
                        }
                        
                        for ($i = $start_page; $i <= $end_page; $i++): 
                        ?>
                            <?php if ($i == $page): ?>
                                <span class="btn btn-primary active"><?php echo $i; ?></span>
                            <?php else: ?>
                                <a href="products.php?page=<?php echo $i; ?><?php echo (!empty($_GET['category'])) ? '&category=' . $_GET['category'] : ''; ?><?php echo (!empty($_GET['subcategory'])) ? '&subcategory=' . $_GET['subcategory'] : ''; ?><?php echo (!empty($_GET['discount'])) ? '&discount=' . $_GET['discount'] : ''; ?><?php echo (!empty($_GET['sort'])) ? '&sort=' . $_GET['sort'] : ''; ?>" class="btn btn-primary"><?php echo $i; ?></a>
                            <?php endif; ?>
                        <?php endfor; 
                        
                        if ($end_page < $totalPages) {
                            if ($end_page < $totalPages - 1) {
                                echo '<span class="pagination-ellipsis">...</span>';
                            }
                            
                            echo '<a href="products.php?page=' . $totalPages . 
                                 (!empty($_GET['category']) ? '&category=' . $_GET['category'] : '') . 
                                 (!empty($_GET['subcategory']) ? '&subcategory=' . $_GET['subcategory'] : '') . 
                                 (!empty($_GET['discount']) ? '&discount=' . $_GET['discount'] : '') . 
                                 (!empty($_GET['sort']) ? '&sort=' . $_GET['sort'] : '') . 
                                 '" class="btn btn-primary">' . $totalPages . '</a>';
                        }
                        ?>
                        
                        <?php if ($page < $totalPages): ?>
                            <a href="products.php?page=<?php echo ($page + 1); ?><?php echo (!empty($_GET['category'])) ? '&category=' . $_GET['category'] : ''; ?><?php echo (!empty($_GET['subcategory'])) ? '&subcategory=' . $_GET['subcategory'] : ''; ?><?php echo (!empty($_GET['discount'])) ? '&discount=' . $_GET['discount'] : ''; ?><?php echo (!empty($_GET['sort'])) ? '&sort=' . $_GET['sort'] : ''; ?>" class="btn btn-primary">Next &raquo;</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <p class="text-center">No products found. <a href="add-product.php">Add a new product</a>.</p>
        <?php endif; ?>
    </div>
</div>

<!-- Toast Notification Container -->
<div class="toast-container" id="toastContainer"></div>

<!-- Image Modal -->
<div id="imageModal" class="image-modal">
    <span class="image-modal-close">&times;</span>
    <img class="image-modal-content" id="modalImage">
    <div class="image-modal-title" id="modalTitle"></div>
</div>

<!-- Variant Modal -->
<div id="variantModal" class="variant-modal">
    <div class="variant-modal-content">
        <div class="variant-modal-header">
            <div class="variant-modal-title">Product Variants</div>
            <span class="variant-modal-close">&times;</span>
        </div>
        <div id="variantData">
            <div class="text-center">
                <div class="spinner-border" role="status">
                    <span class="sr-only">Loading...</span>
                </div>
            </div>
        </div>
    </div>
</div>

<script> // javascript code for the product list page.
$(document).ready(function() {
    //handle category filter change to update subcategories
    $('#category').change(function() {
        var categoryId = $(this).val();
        if (categoryId > 0) {
            //hnable subcategory dropdown and load subcategories
            $.ajax({
                url: "ajax/get_subcategories.php",
                method: "POST",
                data: { category_id: categoryId },
                success: function(data) {
                    $('#subcategory').html(data);
                    $('#subcategory').prop('disabled', false);
                }
            });
        } else {
            // disable and reset subcategory dropdown
            $('#subcategory').html('<option value="0">All Subcategories</option>');
            $('#subcategory').prop('disabled', true);
        }
    });
    
    // image popup functionality
    $('.image-popup').click(function(e) {
        e.preventDefault();
        var modal = document.getElementById("imageModal");
        var modalImg = document.getElementById("modalImage");
        var modalTitle = document.getElementById("modalTitle");
        
        modal.style.display = "block";
        modalImg.src = $(this).data('image');
        modalTitle.innerHTML = $(this).data('title');
    });
    
    //close image modal when clicking on X
    $('.image-modal-close').click(function() {
        document.getElementById("imageModal").style.display = "none";
    });
    
    // Close image modal when clicking outside the image
    $(window).click(function(e) {
        var modal = document.getElementById("imageModal");
        if (e.target == modal) {
            modal.style.display = "none";
        }
    });
    
    //variant popup functionality
    $('.variant-popup').click(function(e) {
        e.preventDefault();
        var productId = $(this).data('product-id');
        var modal = document.getElementById("variantModal");
        
        modal.style.display = "block";
        
        //load variant data via AJAX
        $.ajax({
            url: "ajax/get_variants.php",
            method: "POST",
            data: { product_id: productId },
            success: function(data) {
                $('#variantData').html(data);
            },
            error: function() {
                $('#variantData').html('<div class="alert alert-danger">Error loading variant data.</div>');
            }
        });
    });
    
    //close variant modal when clicking on X
    $('.variant-modal-close').click(function() {
        document.getElementById("variantModal").style.display = "none";
    });
    
    //close variant modal when clicking outside the content
    $(window).click(function(e) {
        var modal = document.getElementById("variantModal");
        if (e.target == modal) {
            modal.style.display = "none";
        }
    });
    
    // Toast notification function
    function showToast(message, type) {
        if (!message) return;
        
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.innerHTML = `
            <div>${message}</div>
            <span class="toast-close">&times;</span>
        `;
        
        document.getElementById('toastContainer').appendChild(toast);
        
        // Make the toast visible with animation
        setTimeout(() => {
            toast.style.opacity = '1';
            toast.style.transform = 'translateX(0)';
        }, 50);
        
        //close button functionality
        toast.querySelector('.toast-close').addEventListener('click', function() {
            removeToast(toast);
        });
        
        // Auto-remove after 4 seconds
        setTimeout(() => {
            removeToast(toast);
        }, 4000);
    }
    
    function removeToast(toast) {
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(100%)';
        
        //remove from DOM after animation completes
        setTimeout(() => {
            toast.remove();
        }, 300);
    }
    
    // Show toast if there's a message in session
    <?php if (isset($_SESSION['success_message'])): ?>
        showToast("<?php echo addslashes($_SESSION['success_message']); ?>", "success");
        <?php unset($_SESSION['success_message']); // Clear the message after use ?>
    <?php endif; ?>
    

    
    //confirm before deleting
    $('.delete-confirm').click(function(e) {
        if (!confirm('Are you sure you want to delete this product? This action cannot be undone.')) {
            e.preventDefault();
        }
    });
});
</script>

<style>
/* Additional styles for product list page */
.pagination {
    display: flex;
    justify-content: center;
    gap: 5px;
    align-items: center;
}

.pagination-ellipsis {
    margin: 0 5px;
}

.btn.active {
    background-color: var(--accent-color);
    cursor: default;
}

.badge {
    padding: 5px 8px;
    border-radius: 3px;
    font-size: 12px;
    font-weight: normal;
}

/* Adjust filter spacing */
.mt-10 {
    margin-top: 10px;
}

/* Product image hover effect */
table img:hover {
    opacity: 0.8;
    transform: scale(1.05);
    transition: all 0.2s ease;
}

/* Variant link styling */
.variant-link {
    text-decoration: none;
}

/* Modal styles for image popup */
.image-modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    overflow: auto;
    background-color: rgba(0,0,0,0.8);
}

.image-modal-content {
    margin: 5% auto;
    display: block;
    max-width: 80%;
    max-height: 80vh;
}

.image-modal-title {
    color: white;
    text-align: center;
    padding: 10px;
    font-size: 20px;
}

.image-modal-close {
    position: absolute;
    top: 15px;
    right: 35px;
    color: #f1f1f1;
    font-size: 40px;
    font-weight: bold;
    cursor: pointer;
}

/* Variant modal styles */
.variant-modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    overflow: auto;
    background-color: rgba(0,0,0,0.7);
}

.variant-modal-content {
    background-color: #fefefe;
    margin: 5% auto;
    padding: 20px;
    border: 1px solid #888;
    width: 80%;
    max-width: 800px;
    border-radius: 5px;
}

.variant-modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 1px solid #ddd;
    padding-bottom: 10px;
    margin-bottom: 20px;
}

.variant-modal-title {
    font-size: 20px;
    font-weight: bold;
}

.variant-modal-close {
    color: #aaa;
    font-size: 28px;
    font-weight: bold;
    cursor: pointer;
}

.variant-modal-close:hover {
    color: black;
}

.variant-table {
    width: 100%;
    border-collapse: collapse;
}

.variant-table th, .variant-table td {
    padding: 10px;
    text-align: left;
    border-bottom: 1px solid #ddd;
}

.variant-table th {
    background-color: #f2f2f2;
}
</style>

<?php
// Include footer
require_once 'includes/footer.php';
?>