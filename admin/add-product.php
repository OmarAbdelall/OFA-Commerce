<?php
// Include header
require_once 'includes/header.php';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Sanitize input data
    $name = sanitize($_POST['name']);
    $description = sanitize($_POST['description']);
    $price = (float) $_POST['price'];
    $stock = (int) $_POST['stock'];
    $category_id = (int) $_POST['category_id'];
    $subcategory_id = isset($_POST['subcategory_id']) ? (int) $_POST['subcategory_id'] : null;
    
    // Discount information
    $discount_type = !empty($_POST['discount_type']) ? sanitize($_POST['discount_type']) : null;
    $discount_value = !empty($_POST['discount_value']) ? (float) $_POST['discount_value'] : null;
    $discount_start = !empty($_POST['discount_start']) ? $_POST['discount_start'] : null;
    $discount_end = !empty($_POST['discount_end']) ? $_POST['discount_end'] : null;
    
    // Validate required fields
    if (empty($name) || $price <= 0) {
        $errorMessage = "Product name and price are required.";
    } else {
        // Handle image upload
        $image_path = null;
        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $image_path = uploadImage($_FILES['image']);
            if (!$image_path) {
                $errorMessage = "Error uploading image. Please try again.";
            }
        }
        
        // Insert product into database
        $sql = "INSERT INTO products (name, description, price, stock, image, category_id, subcategory_id, 
                discount_type, discount_value, discount_start, discount_end) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = mysqli_prepare($conn, $sql);
        
        // 11 parameters need 11 type specifiers
        // s = string, d = double, i = integer
        mysqli_stmt_bind_param(
            $stmt, 
            "ssdisiisdss", 
            $name,                // s - string
            $description,         // s - string
            $price,               // d - double
            $stock,               // i - integer
            $image_path,          // s - string
            $category_id,         // i - integer
            $subcategory_id,      // i - integer
            $discount_type,       // s - string
            $discount_value,      // d - double
            $discount_start,      // s - string
            $discount_end         // s - string
        );
        
        if (mysqli_stmt_execute($stmt)) {
            $product_id = mysqli_insert_id($conn);
            
            // Process product variants if any
            if (isset($_POST['variant_size']) && is_array($_POST['variant_size'])) {
                $sizes = $_POST['variant_size'];
                $colors = $_POST['variant_color'];
                $variant_prices = $_POST['variant_price'];
                $variant_stocks = $_POST['variant_stock'];
                
                for ($i = 0; $i < count($sizes); $i++) {
                    if (!empty($sizes[$i]) || !empty($colors[$i])) {
                        $size = sanitize($sizes[$i]);
                        $color = sanitize($colors[$i]);
                        $variant_price = !empty($variant_prices[$i]) ? (float) $variant_prices[$i] : $price;
                        $variant_stock = !empty($variant_stocks[$i]) ? (int) $variant_stocks[$i] : 0;
                        
                        $variant_sql = "INSERT INTO product_variants (product_id, size, color, price, stock) 
                                       VALUES (?, ?, ?, ?, ?)";
                        $variant_stmt = mysqli_prepare($conn, $variant_sql);
                        mysqli_stmt_bind_param($variant_stmt, "issdi", $product_id, $size, $color, $variant_price, $variant_stock);
                        mysqli_stmt_execute($variant_stmt);
                    }
                }
            }
            
            $successMessage = "Product added successfully.";
            
            // Reset form after successful submission
            $name = $description = '';
            $price = $stock = 0;
            $category_id = $subcategory_id = null;
            $discount_type = $discount_value = $discount_start = $discount_end = null;
        } else {
            $errorMessage = "Error adding product: " . mysqli_error($conn);
        }
    }
}

// Get all categories
$categories = getCategories();
?>

<!-- Add Product Form -->
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Add New Product</h3>
        <a href="products.php" class="btn btn-primary">Back to Products</a>
    </div>
    <div class="card-body">
        <?php if (isset($successMessage)): ?>
            <div class="alert alert-success"><?php echo $successMessage; ?></div>
        <?php endif; ?>
        
        <?php if (isset($errorMessage)): ?>
            <div class="alert alert-danger"><?php echo $errorMessage; ?></div>
        <?php endif; ?>
        
        <form method="post" action="" enctype="multipart/form-data">
            <div class="row">
                <div class="col-8">
                    <!-- Basic Information -->
                    <div class="form-group">
                        <label for="name">Product Name *</label>
                        <input type="text" id="name" name="name" value="<?php echo isset($name) ? $name : ''; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description"><?php echo isset($description) ? $description : ''; ?></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-6">
                            <div class="form-group">
                                <label for="price">Price ($) *</label>
                                <input type="number" id="price" name="price" step="0.01" min="0" value="<?php echo isset($price) ? $price : ''; ?>" required>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-group">
                                <label for="stock">Stock</label>
                                <input type="number" id="stock" name="stock" min="0" value="<?php echo isset($stock) ? $stock : '0'; ?>">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-6">
                            <div class="form-group">
                                <label for="category_id">Category *</label>
                                <select id="category_id" name="category_id" required>
                                    <option value="">Select Category</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?php echo $category['category_id']; ?>" <?php echo (isset($category_id) && $category_id == $category['category_id']) ? 'selected' : ''; ?>>
                                            <?php echo $category['category_name']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-group">
                                <label for="subcategory_id">Subcategory</label>
                                <select id="subcategory_id" name="subcategory_id">
                                    <option value="">Select Subcategory</option>
                                    <?php if (isset($subcategory_id) && $subcategory_id > 0): ?>
                                        <?php
                                        $subcategories = getSubcategoriesByCategory($category_id);
                                        foreach ($subcategories as $subcategory): ?>
                                            <option value="<?php echo $subcategory['subcategory_id']; ?>" <?php echo ($subcategory_id == $subcategory['subcategory_id']) ? 'selected' : ''; ?>>
                                                <?php echo $subcategory['subcategory_name']; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-4">
                    <!-- Product Image -->
                    <div class="form-group">
                        <label>Product Image</label>
                        <div class="file-upload">
                            <input type="file" id="product_image" name="image" accept="image/*">
                            <label for="product_image" class="file-upload-label">Choose Image</label>
                        </div>
                        <img id="image_preview" src="#" alt="Preview" style="display: none; max-width: 100%; margin-top: 10px;">
                    </div>
                    
                    <!-- Discount Settings -->
                    <div class="form-group">
                        <label>Discount Settings</label>
                        <div class="form-group">
                            <label for="discount_type">Discount Type</label>
                            <select id="discount_type" name="discount_type">
                                <option value="">No Discount</option>
                                <option value="percentage" <?php echo (isset($discount_type) && $discount_type == 'percentage') ? 'selected' : ''; ?>>Percentage</option>
                                <option value="fixed" <?php echo (isset($discount_type) && $discount_type == 'fixed') ? 'selected' : ''; ?>>Fixed Amount</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="discount_value">Discount Value</label>
                            <input type="number" id="discount_value" name="discount_value" step="0.01" min="0" value="<?php echo isset($discount_value) ? $discount_value : ''; ?>">
                        </div>
                        <div class="row">
                            <div class="col-6">
                                <div class="form-group">
                                    <label for="discount_start">Start Date</label>
                                    <input type="date" id="discount_start" name="discount_start" value="<?php echo isset($discount_start) ? $discount_start : ''; ?>">
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="form-group">
                                    <label for="discount_end">End Date</label>
                                    <input type="date" id="discount_end" name="discount_end" value="<?php echo isset($discount_end) ? $discount_end : ''; ?>">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Product Variants -->
            <h4 class="mt-20">Product Variants (Optional)</h4>
            <p>Add size and color variants for this product. Leave empty if not applicable.</p>
            
            <div id="variants_container">
                <div class="variant-row">
                    <div class="row">
                        <div class="col-3">
                            <div class="form-group">
                                <label>Size</label>
                                <input type="text" name="variant_size[]" placeholder="e.g. S, M, L">
                            </div>
                        </div>
                        <div class="col-3">
                            <div class="form-group">
                                <label>Color</label>
                                <input type="text" name="variant_color[]" placeholder="e.g. Red, Blue">
                            </div>
                        </div>
                        <div class="col-2">
                            <div class="form-group">
                                <label>Price</label>
                                <input type="number" name="variant_price[]" step="0.01" min="0" placeholder="Optional">
                            </div>
                        </div>
                        <div class="col-2">
                            <div class="form-group">
                                <label>Stock</label>
                                <input type="number" name="variant_stock[]" min="0" placeholder="Optional">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <button type="button" id="add_variant" class="btn btn-accent">Add More Variants</button>
            
            <div class="form-group mt-20">
                <button type="submit" class="btn btn-primary">Add Product</button>
            </div>
        </form>
    </div>
</div>

<?php
// Include footer
require_once 'includes/footer.php';
?> 