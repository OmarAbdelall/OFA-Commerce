<?php
// Include database connection
require_once '../../includes/config.php';
require_once '../../includes/functions.php';

// check if category_id is set
if(isset($_POST['category_id'])) {
    $category_id = (int) $_POST['category_id'];
    
    //get subcategories for this category
    $subcategories = getSubcategoriesByCategory($category_id);
    
    //generate HTML options
    $html = '<option value="">Select Subcategory</option>';
    
    if(count($subcategories) > 0) {
        foreach($subcategories as $subcategory) {
            $html .= '<option value="'.$subcategory['subcategory_id'].'">'.$subcategory['subcategory_name'].'</option>';
        }
    }
    
    echo $html;
} else {
    echo '<option value="">Select Subcategory</option>';
}
?> 