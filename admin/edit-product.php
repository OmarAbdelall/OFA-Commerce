<?php
//include header
require_once 'includes/header.php';

//check if ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    //store redirect in session instead of using header()
    $_SESSION['redirect_to'] = "products.php";
    echo "<script>window.location.href='products.php';</script>";
    exit();
}

$product_id = (int) $_GET['id'];

//get product details
$product = getProductById($product_id);
if (!$product) {
    //store redirect in session instead of using header()
    $_SESSION['redirect_to'] = "products.php";
    echo "<script>window.location.href='products.php';</script>";
    exit();
}

//get product variants
$variants = getProductVariantsByProductId($product_id);

//handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    //sanitize input data
    $name = sanitize($_POST['name']);
    $description = sanitize($_POST['description']);
    $price = (float) $_POST['price'];
    $stock = (int) $_POST['stock'];
    $category_id = (int) $_POST['category_id'];
    $subcategory_id = isset($_POST['subcategory_id']) ? (int) $_POST['subcategory_id'] : null;
    
    //discount information
    $discount_type = isset($_POST['discount_type']) ? $_POST['discount_type'] : $product['discount_type'];
    $discount_value = isset($_POST['discount_value']) ? (float) $_POST['discount_value'] : $product['discount_value'];
    $discount_start = isset($_POST['discount_start']) && !empty($_POST['discount_start']) ? $_POST['discount_start'] : $product['discount_start'];
    $discount_end = isset($_POST['discount_end']) && !empty($_POST['discount_end']) ? $_POST['discount_end'] : $product['discount_end'];
    
    //fix case sensitivity issues by ensuring the discount type matches the ENUM exactly
    if ($discount_type === 'percentage') {
        $discount_type = 'percentage'; //adjust this exact string to match your ENUM
    } else if ($discount_type === 'fixed') {
        $discount_type = 'fixed'; //adjust this exact string to match your ENUM
    }
    
    //if discount type is 'no_discount', set to null
    if ($discount_type === 'no_discount') {
        $discount_type = null;
        $discount_value = null;
        $discount_start = null;
        $discount_end = null;
    }
    
    //validate required fields
    if (empty($name) || $price <= 0) {
        $errorMessage = "Product name and price are required.";
    } else {
        //handle image upload
        $image_path = $product['image'];
        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $new_image_path = uploadImage($_FILES['image']);
            if ($new_image_path) {
                $image_path = $new_image_path;
            } else {
                $errorMessage = "Error uploading image. Please try again.";
            }
        }
        
        //escape all variables to prevent SQL injection
        $name_safe = mysqli_real_escape_string($conn, $name);
        $description_safe = mysqli_real_escape_string($conn, $description);
        $image_path_safe = mysqli_real_escape_string($conn, $image_path);
        
        //update product in database using direct SQL
        if ($discount_type === null) {
            //SQL for NULL discount values
            $sql = "UPDATE products SET 
                    name = '$name_safe', 
                    description = '$description_safe', 
                    price = $price, 
                    stock = $stock, 
                    image = '$image_path_safe', 
                    category_id = $category_id, 
                    subcategory_id = " . ($subcategory_id === null ? "NULL" : $subcategory_id) . ", 
                    discount_type = NULL, 
                    discount_value = NULL, 
                    discount_start = NULL, 
                    discount_end = NULL 
                    WHERE product_id = $product_id";
        } else {
            //escape discount values
            $discount_type_safe = mysqli_real_escape_string($conn, $discount_type);
            $discount_start_safe = $discount_start ? "'" . mysqli_real_escape_string($conn, $discount_start) . "'" : "NULL";
            $discount_end_safe = $discount_end ? "'" . mysqli_real_escape_string($conn, $discount_end) . "'" : "NULL";
            
            // SQL for specified discount values
            $sql = "UPDATE products SET 
                    name = '$name_safe', 
                    description = '$description_safe', 
                    price = $price, 
                    stock = $stock, 
                    image = '$image_path_safe', 
                    category_id = $category_id, 
                    subcategory_id = " . ($subcategory_id === null ? "NULL" : $subcategory_id) . ", 
                    discount_type = '$discount_type_safe', 
                    discount_value = $discount_value, 
                    discount_start = $discount_start_safe, 
                    discount_end = $discount_end_safe 
                    WHERE product_id = $product_id";
        }
        
        // Execute SQL query
        $result = mysqli_query($conn, $sql);
        
        if ($result) {
            // Process product variants
            if (isset($_POST['variant_id']) && is_array($_POST['variant_id'])) {
                $variant_ids = $_POST['variant_id'];
                $sizes = $_POST['variant_size'];
                $colors = $_POST['variant_color'];
                $variant_prices = $_POST['variant_price'];
                $variant_stocks = $_POST['variant_stock'];
                
                for ($i = 0; $i < count($variant_ids); $i++) {
                    if (!empty($variant_ids[$i])) {
                        // Update existing variant
                        $variant_id = (int) $variant_ids[$i];
                        $size = sanitize($sizes[$i]);
                        $color = sanitize($colors[$i]);
                        $variant_price = !empty($variant_prices[$i]) ? (float) $variant_prices[$i] : $price;
                        $variant_stock = !empty($variant_stocks[$i]) ? (int) $variant_stocks[$i] : 0;
                        
                        // Escape values
                        $size_safe = mysqli_real_escape_string($conn, $size);
                        $color_safe = mysqli_real_escape_string($conn, $color);
                        
                        // Direct SQL for variant update
                        $variant_sql = "UPDATE product_variants SET 
                                       size = '$size_safe', 
                                       color = '$color_safe', 
                                       price = $variant_price, 
                                       stock = $variant_stock 
                                       WHERE variant_id = $variant_id";
                        mysqli_query($conn, $variant_sql);
                    }
                }
            }
            
            // Add new variants
            if (isset($_POST['new_variant_size']) && is_array($_POST['new_variant_size'])) {
                $new_sizes = $_POST['new_variant_size'];
                $new_colors = $_POST['new_variant_color'];
                $new_prices = $_POST['new_variant_price'];
                $new_stocks = $_POST['new_variant_stock'];
                
                for ($i = 0; $i < count($new_sizes); $i++) {
                    if (!empty($new_sizes[$i]) || !empty($new_colors[$i])) {
                        $size = sanitize($new_sizes[$i]);
                        $color = sanitize($new_colors[$i]);
                        $variant_price = !empty($new_prices[$i]) ? (float) $new_prices[$i] : $price;
                        $variant_stock = !empty($new_stocks[$i]) ? (int) $new_stocks[$i] : 0;
                        
                        // Escape values
                        $size_safe = mysqli_real_escape_string($conn, $size);
                        $color_safe = mysqli_real_escape_string($conn, $color);
                        
                        // Direct SQL for variant insert
                        $variant_sql = "INSERT INTO product_variants (product_id, size, color, price, stock) 
                                       VALUES ($product_id, '$size_safe', '$color_safe', $variant_price, $variant_stock)";
                        mysqli_query($conn, $variant_sql);
                    }
                }
            }
            
            // Delete variants if requested
            if (isset($_POST['delete_variant']) && is_array($_POST['delete_variant'])) {
                foreach ($_POST['delete_variant'] as $variant_id) {
                    $variant_id = (int) $variant_id; // Sanitize to integer
                    $delete_sql = "DELETE FROM product_variants WHERE variant_id = $variant_id";
                    mysqli_query($conn, $delete_sql);
                }
            }
            
            // Store success message in session
            $_SESSION['success_message'] = "Product \"$name\" updated successfully.";
            
            // Use JavaScript redirection instead of PHP header()
            echo "<script>window.location.href='products.php';</script>";
            exit();
        } else {
            $errorMessage = "Error updating product: " . mysqli_error($conn);
        }
    }
}

// Get all categories
$categories = getCategories();

// Get subcategories for the current category
$subcategories = getSubcategoriesByCategory($product['category_id']);
?>

<!-- Edit Product Form -->
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Edit Product: <?php echo $product['name']; ?></h3>
        <a href="products.php" class="btn btn-primary">Back to Products</a>
    </div>
    <div class="card-body">
        <?php if (isset($errorMessage)): ?>
            <div class="alert alert-danger"><?php echo $errorMessage; ?></div>
        <?php endif; ?>
        
        <form method="post" action="" enctype="multipart/form-data">
            <div class="row">
                <div class="col-8">
                    <!-- Basic Information -->
                    <div class="form-group">
                        <label for="name">Product Name *</label>
                        <input type="text" id="name" name="name" value="<?php echo $product['name']; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description"><?php echo $product['description']; ?></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-6">
                            <div class="form-group">
                                <label for="price">Price ($) *</label>
                                <input type="number" id="price" name="price" step="0.01" min="0" value="<?php echo $product['price']; ?>" required>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-group">
                                <label for="stock">Stock</label>
                                <input type="number" id="stock" name="stock" min="0" value="<?php echo $product['stock']; ?>">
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
                                        <option value="<?php echo $category['category_id']; ?>" <?php echo ($product['category_id'] == $category['category_id']) ? 'selected' : ''; ?>>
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
                                    <?php foreach ($subcategories as $subcategory): ?>
                                        <option value="<?php echo $subcategory['subcategory_id']; ?>" <?php echo ($product['subcategory_id'] == $subcategory['subcategory_id']) ? 'selected' : ''; ?>>
                                            <?php echo $subcategory['subcategory_name']; ?>
                                        </option>
                                    <?php endforeach; ?>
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
                        <?php if ($product['image']): ?>
                            <img id="image_preview" src="../<?php echo $product['image']; ?>" alt="<?php echo $product['name']; ?>" style="max-width: 100%; margin-top: 10px;">
                        <?php else: ?>
                            <img id="image_preview" src="../assets/images/no-image.jpg" alt="No Image" style="max-width: 100%; margin-top: 10px;">
                        <?php endif; ?>
                    </div>
                    
                    <!-- Discount Settings -->
                    <div class="form-group">
                        <label>Discount Settings</label>
                        <div class="form-group">
                            <label for="discount_type">Discount Type</label>
                            <select id="discount_type" name="discount_type">
                                <option value="no_discount" <?php echo ($product['discount_type'] === null) ? 'selected' : ''; ?>>No Discount</option>
                                <option value="percentage" <?php echo ($product['discount_type'] === 'percentage') ? 'selected' : ''; ?>>Percentage</option>
                                <option value="fixed" <?php echo ($product['discount_type'] === 'fixed') ? 'selected' : ''; ?>>Fixed Amount</option>
                            </select>
                        </div>
                        <div class="form-group discount-fields">
                            <label for="discount_value">Discount Value</label>
                            <input type="number" id="discount_value" name="discount_value" step="0.01" min="0" value="<?php echo $product['discount_value']; ?>">
                        </div>
                        <div class="row discount-fields">
                            <div class="col-6">
                                <div class="form-group">
                                    <label for="discount_start">Start Date</label>
                                    <input type="date" id="discount_start" name="discount_start" value="<?php echo $product['discount_start'] ? date('Y-m-d', strtotime($product['discount_start'])) : ''; ?>">
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="form-group">
                                    <label for="discount_end">End Date</label>
                                    <input type="date" id="discount_end" name="discount_end" value="<?php echo $product['discount_end'] ? date('Y-m-d', strtotime($product['discount_end'])) : ''; ?>">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Existing Product Variants -->
            <h4 class="mt-20">Product Variants</h4>
            <?php if (count($variants) > 0): ?>
                <div id="existing_variants">
                    <?php foreach ($variants as $variant): ?>
                        <div class="variant-row">
                            <div class="row">
                                <div class="col-3">
                                    <div class="form-group">
                                        <label>Size</label>
                                        <input type="text" name="variant_size[]" value="<?php echo $variant['size']; ?>">
                                        <input type="hidden" name="variant_id[]" value="<?php echo $variant['variant_id']; ?>">
                                    </div>
                                </div>
                                <div class="col-3">
                                    <div class="form-group">
                                        <label>Color</label>
                                        <input type="text" name="variant_color[]" value="<?php echo $variant['color']; ?>">
                                    </div>
                                </div>
                                <div class="col-2">
                                    <div class="form-group">
                                        <label>Price</label>
                                        <input type="number" name="variant_price[]" step="0.01" min="0" value="<?php echo $variant['price']; ?>">
                                    </div>
                                </div>
                                <div class="col-2">
                                    <div class="form-group">
                                        <label>Stock</label>
                                        <input type="number" name="variant_stock[]" min="0" value="<?php echo $variant['stock']; ?>">
                                    </div>
                                </div>
                                <div class="col-2">
                                    <div class="form-group">
                                        <label>&nbsp;</label>
                                        <div>
                                            <input type="checkbox" name="delete_variant[]" value="<?php echo $variant['variant_id']; ?>" id="delete_<?php echo $variant['variant_id']; ?>">
                                            <label for="delete_<?php echo $variant['variant_id']; ?>">Delete</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p>No variants found for this product.</p>
            <?php endif; ?>
            
            <!-- Add New Variants -->
            <h4 class="mt-20">Add New Variants</h4>
            <div id="new_variants_container">
                <div class="variant-row">
                    <div class="row">
                        <div class="col-3">
                            <div class="form-group">
                                <label>Size</label>
                                <input type="text" name="new_variant_size[]" placeholder="e.g. S, M, L">
                            </div>
                        </div>
                        <div class="col-3">
                            <div class="form-group">
                                <label>Color</label>
                                <input type="text" name="new_variant_color[]" placeholder="e.g. Red, Blue">
                            </div>
                        </div>
                        <div class="col-2">
                            <div class="form-group">
                                <label>Price</label>
                                <input type="number" name="new_variant_price[]" step="0.01" min="0" placeholder="Optional">
                            </div>
                        </div>
                        <div class="col-2">
                            <div class="form-group">
                                <label>Stock</label>
                                <input type="number" name="new_variant_stock[]" min="0" placeholder="Optional">
                            </div>
                        </div>
                        <div class="col-2">
                            <button type="button" class="btn btn-danger remove-variant">Remove</button>
                        </div>
                    </div>
                </div>
            </div>
            
            <button type="button" id="add_new_variant" class="btn btn-accent">Add More Variants</button>
            
            <div class="form-group mt-20">
                <button type="submit" class="btn btn-primary">Update Product</button>
            </div>
        </form>
    </div>
</div>

<script>
$(document).ready(function() {
    // Add more new variants
    $("#add_new_variant").click(function() {
        var variantHtml = `
            <div class="variant-row">
                <div class="row">
                    <div class="col-3">
                        <div class="form-group">
                            <input type="text" name="new_variant_size[]" placeholder="Size (e.g. S, M, L)">
                        </div>
                    </div>
                    <div class="col-3">
                        <div class="form-group">
                            <input type="text" name="new_variant_color[]" placeholder="Color (e.g. Red, Blue)">
                        </div>
                    </div>
                    <div class="col-2">
                        <div class="form-group">
                            <input type="number" name="new_variant_price[]" step="0.01" min="0" placeholder="Price">
                        </div>
                    </div>
                    <div class="col-2">
                        <div class="form-group">
                            <input type="number" name="new_variant_stock[]" min="0" placeholder="Stock">
                        </div>
                    </div>
                    <div class="col-2">
                        <button type="button" class="btn btn-danger remove-variant">Remove</button>
                    </div>
                </div>
            </div>
        `;
        $("#new_variants_container").append(variantHtml);
    });
    
    // Handle remove variant button
    $(document).on("click", ".remove-variant", function() {
        $(this).closest(".variant-row").remove();
    });
    
    // Preview image before upload
    $("#product_image").change(function() {
        if (this.files && this.files[0]) {
            var reader = new FileReader();
            reader.onload = function(e) {
                $("#image_preview").attr("src", e.target.result);
            };
            reader.readAsDataURL(this.files[0]);
        }
    });
    
    // Update subcategories when category changes
    $("#category_id").change(function() {
        var category_id = $(this).val();
        if (category_id) {
            $.ajax({
                url: "ajax/get_subcategories.php",
                type: "POST",
                data: { category_id: category_id },
                dataType: "json",
                success: function(data) {
                    var options = '<option value="">Select Subcategory</option>';
                    for (var i = 0; i < data.length; i++) {
                        options += '<option value="' + data[i].subcategory_id + '">' + data[i].subcategory_name + '</option>';
                    }
                    $("#subcategory_id").html(options);
                }
            });
        } else {
            $("#subcategory_id").html('<option value="">Select Subcategory</option>');
        }
    });
    
    // Show/hide discount value and dates based on discount type
    $("#discount_type").change(function() {
        var discountType = $(this).val();
        if (discountType === "no_discount") {
            $(".discount-fields input").prop("disabled", true);
        } else {
            $(".discount-fields input").prop("disabled", false);
        }
    });
    
    // Initialize discount fields state
    var initialDiscountType = $("#discount_type").val();
    if (initialDiscountType === "no_discount") {
        $(".discount-fields input").prop("disabled", true);
    }
});
</script>

<?php
// Include footer
require_once 'includes/footer.php';
?>