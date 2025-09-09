<?php
//include header
require_once 'includes/header.php';

//handle category operations
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    //add new category
    if (isset($_POST['add_category'])) {
        $category_name = sanitize($_POST['category_name']);
        
        if (empty($category_name)) {
            $errorMessage = "Category name is required.";
        } else {
            $sql = "INSERT INTO categories (category_name) VALUES (?)";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "s", $category_name);
            
            if (mysqli_stmt_execute($stmt)) {
                $successMessage = "Category added successfully.";
            } else {
                $errorMessage = "Error adding category: " . mysqli_error($conn);
            }
        }
    }
    
    //add new subcategory
    if (isset($_POST['add_subcategory'])) {
        $subcategory_name = sanitize($_POST['subcategory_name']);
        $category_id = (int) $_POST['category_id'];
        
        if (empty($subcategory_name) || empty($category_id)) {
            $errorMessage = "Subcategory name and category are required.";
        } else {
            $sql = "INSERT INTO subcategories (subcategory_name, category_id) VALUES (?, ?)";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "si", $subcategory_name, $category_id);
            
            if (mysqli_stmt_execute($stmt)) {
                $successMessage = "Subcategory added successfully.";
            } else {
                $errorMessage = "Error adding subcategory: " . mysqli_error($conn);
            }
        }
    }
    
    //update category
    if (isset($_POST['update_category'])) {
        $category_id = (int) $_POST['edit_category_id'];
        $category_name = sanitize($_POST['edit_category_name']);
        
        if (empty($category_name)) {
            $errorMessage = "Category name is required.";
        } else {
            $sql = "UPDATE categories SET category_name = ? WHERE category_id = ?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "si", $category_name, $category_id);
            
            if (mysqli_stmt_execute($stmt)) {
                $successMessage = "Category updated successfully.";
            } else {
                $errorMessage = "Error updating category: " . mysqli_error($conn);
            }
        }
    }
    
    //update subcategory
    if (isset($_POST['update_subcategory'])) {
        $subcategory_id = (int) $_POST['edit_subcategory_id'];
        $subcategory_name = sanitize($_POST['edit_subcategory_name']);
        $category_id = (int) $_POST['edit_subcategory_category_id'];
        
        if (empty($subcategory_name) || empty($category_id)) {
            $errorMessage = "Subcategory name and category are required.";
        } else {
            $sql = "UPDATE subcategories SET subcategory_name = ?, category_id = ? WHERE subcategory_id = ?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "sii", $subcategory_name, $category_id, $subcategory_id);
            
            if (mysqli_stmt_execute($stmt)) {
                $successMessage = "Subcategory updated successfully.";
            } else {
                $errorMessage = "Error updating subcategory: " . mysqli_error($conn);
            }
        }
    }
}

//delete category
if (isset($_GET['delete_category'])) {
    $category_id = (int) $_GET['delete_category'];
    
    //check if there are products using this category
    $check_sql = "SELECT COUNT(*) as count FROM products WHERE category_id = $category_id";
    $check_result = mysqli_query($conn, $check_sql);
    $check_row = mysqli_fetch_assoc($check_result);
    
    if ($check_row['count'] > 0) {
        $errorMessage = "Cannot delete category. There are products assigned to this category.";
    } else {
        //delete subcategories first
        $delete_sub_sql = "DELETE FROM subcategories WHERE category_id = $category_id";
        mysqli_query($conn, $delete_sub_sql);
        
        //delete category
        $delete_sql = "DELETE FROM categories WHERE category_id = $category_id";
        if (mysqli_query($conn, $delete_sql)) {
            $successMessage = "Category deleted successfully.";
        } else {
            $errorMessage = "Error deleting category: " . mysqli_error($conn);
        }
    }
}

//delete subcategory
if (isset($_GET['delete_subcategory'])) {
    $subcategory_id = (int) $_GET['delete_subcategory'];
    
    //check if there are products using this subcategory
    $check_sql = "SELECT COUNT(*) as count FROM products WHERE subcategory_id = $subcategory_id";
    $check_result = mysqli_query($conn, $check_sql);
    $check_row = mysqli_fetch_assoc($check_result);
    
    if ($check_row['count'] > 0) {
        $errorMessage = "Cannot delete subcategory. There are products assigned to this subcategory.";
    } else {
        $delete_sql = "DELETE FROM subcategories WHERE subcategory_id = $subcategory_id";
        if (mysqli_query($conn, $delete_sql)) {
            $successMessage = "Subcategory deleted successfully.";
        } else {
            $errorMessage = "Error deleting subcategory: " . mysqli_error($conn);
        }
    }
}

//get all categories
$categories = getCategories();

//get all subcategories with their parent category names
$subcategories = getAllSubcategories();

//organize subcategories by parent category
$organizedSubcategories = [];
foreach ($categories as $category) {
    $organizedSubcategories[$category['category_id']] = [
        'name' => $category['category_name'],
        'subcategories' => []
    ];
}

foreach ($subcategories as $subcategory) {
    if (isset($organizedSubcategories[$subcategory['category_id']])) {
        $organizedSubcategories[$subcategory['category_id']]['subcategories'][] = $subcategory;
    }
}
?>

<div class="categories-container">
    <!-- Categories Header -->
    <div class="card mb-4">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h3 class="card-title mb-0">Category Management</h3>
            <div>
                <button type="button" class="btn btn-light" data-toggle="modal" data-target="#addCategoryModal">
                    <i class="fas fa-plus"></i> Add Category
                </button>
                <button type="button" class="btn btn-light ml-2" data-toggle="modal" data-target="#addSubcategoryModal">
                    <i class="fas fa-plus"></i> Add Subcategory
                </button>
            </div>
        </div>
    </div>

    <?php if (isset($successMessage)): ?>
        <div class="alert alert-success"><?php echo $successMessage; ?></div>
    <?php endif; ?>
    
    <?php if (isset($errorMessage)): ?>
        <div class="alert alert-danger"><?php echo $errorMessage; ?></div>
    <?php endif; ?>

    <!-- Organized Categories and Subcategories -->
    <?php foreach ($organizedSubcategories as $categoryId => $categoryData): ?>
        <div class="card mb-4 category-section">
            <div class="card-header bg-light d-flex justify-content-between align-items-center">
                <h4 class="mb-0"><?php echo $categoryData['name']; ?></h4>
                <div class="category-actions">
                    <button type="button" class="btn btn-sm btn-primary edit-category" 
                            data-id="<?php echo $categoryId; ?>" 
                            data-name="<?php echo $categoryData['name']; ?>">
                        <i class="fas fa-edit"></i> Edit
                    </button>
                    <a href="categories.php?delete_category=<?php echo $categoryId; ?>" class="btn btn-sm btn-danger delete-confirm">
                        <i class="fas fa-trash"></i> Delete
                    </a>
                </div>
            </div>
            <div class="card-body">
                <?php if (empty($categoryData['subcategories'])): ?>
                    <p class="text-center text-muted">No subcategories found.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="thead-light">
                                <tr>
                                    <th>Subcategory Name</th>
                                    <th class="text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($categoryData['subcategories'] as $subcategory): ?>
                                    <tr>
                                        <td><?php echo $subcategory['subcategory_name']; ?></td>
                                        <td class="text-right">
                                            <button type="button" class="btn btn-sm btn-primary edit-subcategory" 
                                                    data-id="<?php echo $subcategory['subcategory_id']; ?>" 
                                                    data-name="<?php echo $subcategory['subcategory_name']; ?>"
                                                    data-category="<?php echo $subcategory['category_id']; ?>">
                                                <i class="fas fa-edit"></i> Edit
                                            </button>
                                            <a href="categories.php?delete_subcategory=<?php echo $subcategory['subcategory_id']; ?>" class="btn btn-sm btn-danger delete-confirm">
                                                <i class="fas fa-trash"></i> Delete
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<!-- Add Category Modal -->
<div class="modal" id="addCategoryModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Add New Category</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <form method="post" action="">
                    <div class="form-group">
                        <label for="category_name">Category Name</label>
                        <input type="text" class="form-control" id="category_name" name="category_name" required>
                    </div>
                    <button type="submit" name="add_category" class="btn btn-primary">Add Category</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Add Subcategory Modal -->
<div class="modal" id="addSubcategoryModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Add New Subcategory</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <form method="post" action="">
                    <div class="form-group">
                        <label for="subcategory_name">Subcategory Name</label>
                        <input type="text" class="form-control" id="subcategory_name" name="subcategory_name" required>
                    </div>
                    <div class="form-group">
                        <label for="category_id">Category</label>
                        <select class="form-control" id="category_id" name="category_id" required>
                            <option value="">Select Category</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['category_id']; ?>"><?php echo $category['category_name']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" name="add_subcategory" class="btn btn-primary">Add Subcategory</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Edit Category Modal -->
<div class="modal" id="editCategoryModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Edit Category</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <form method="post" action="">
                    <input type="hidden" id="edit_category_id" name="edit_category_id">
                    <div class="form-group">
                        <label for="edit_category_name">Category Name</label>
                        <input type="text" class="form-control" id="edit_category_name" name="edit_category_name" required>
                    </div>
                    <button type="submit" name="update_category" class="btn btn-primary">Update Category</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Edit Subcategory Modal -->
<div class="modal" id="editSubcategoryModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Edit Subcategory</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <form method="post" action="">
                    <input type="hidden" id="edit_subcategory_id" name="edit_subcategory_id">
                    <div class="form-group">
                        <label for="edit_subcategory_name">Subcategory Name</label>
                        <input type="text" class="form-control" id="edit_subcategory_name" name="edit_subcategory_name" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_subcategory_category_id">Category</label>
                        <select class="form-control" id="edit_subcategory_category_id" name="edit_subcategory_category_id" required>
                            <option value="">Select Category</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['category_id']; ?>"><?php echo $category['category_name']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" name="update_subcategory" class="btn btn-primary">Update Subcategory</button>
                </form>
            </div>
        </div>
    </div>
</div>

<style>
.categories-container {
    max-width: 100%;
}

.category-section {
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    transition: all 0.3s ease;
}

.category-section:hover {
    box-shadow: 0 4px 8px rgba(0,0,0,0.15);
}

.category-section .card-header {
    border-bottom: 1px solid rgba(0,0,0,0.1);
    padding: 12px 20px;
}

.category-section .card-body {
    padding: 0;
}

.category-section table {
    margin-bottom: 0;
}

.category-section th, .category-section td {
    padding: 12px 20px;
    vertical-align: middle;
}

.category-actions {
    display: flex;
    gap: 8px;
}

.btn-sm {
    padding: 0.25rem 0.5rem;
    font-size: 0.875rem;
}

.table-hover tbody tr:hover {
    background-color: rgba(0,0,0,0.03);
}

@media (max-width: 768px) {
    .category-actions {
        flex-direction: column;
        gap: 5px;
    }
}
</style>

<script>
$(document).ready(function() {
    // Bootstrap Modal Integration
    $('.close, .modal').click(function(e) {
        if (e.target === this) {
            $(this).closest('.modal').hide();
        }
    });
    
    $('[data-toggle="modal"]').click(function() {
        var target = $(this).attr('data-target');
        $(target).show();
    });
    
    // Edit Category
    $('.edit-category').click(function() {
        var id = $(this).data('id');
        var name = $(this).data('name');
        
        $('#edit_category_id').val(id);
        $('#edit_category_name').val(name);
        $('#editCategoryModal').show();
    });
    
    // Edit Subcategory
    $('.edit-subcategory').click(function() {
        var id = $(this).data('id');
        var name = $(this).data('name');
        var category = $(this).data('category');
        
        $('#edit_subcategory_id').val(id);
        $('#edit_subcategory_name').val(name);
        $('#edit_subcategory_category_id').val(category);
        $('#editSubcategoryModal').show();
    });
});
</script>

<?php
// Include footer
require_once 'includes/footer.php';
?> 