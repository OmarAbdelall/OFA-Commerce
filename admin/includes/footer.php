            </div> <!-- end of container which in header-->
        </div> <!-- end of main-content -->
    </div> <!-- end of admin-wrapper -->
    
    <script>
        // ensure the html is loaded before the script.
    $(document).ready(function() {
        //enable ajax for subcategory loading """"after"""" category is selected
        $(document).on('change', '#category_id', function() {
            var category_id = $(this).val();
            if (category_id != '') {
                $.ajax({
                    url: "ajax/get_subcategories.php",
                    method: "POST",
                    data: { category_id: category_id },
                    success: function(data) {
                        $('#subcategory_id').html(data);
                    }
                });
            } else {
                $('#subcategory_id').html('<option value="">Select Subcategory</option>');
            }
        });
        
        //product image preview 
        $("#product_image").change(function() {
            readURL(this);
        });
        // read the image url.
        function readURL(input) {
            if (input.files && input.files[0]) {
                var reader = new FileReader();
                
                reader.onload = function(e) {
                    $('#image_preview').attr('src', e.target.result);
                    $('#image_preview').show();
                }
                
                reader.readAsDataURL(input.files[0]);
            }
        }
        
        //add more variants
        $("#add_variant").click(function() {
            var variantHtml = `
                <div class="variant-row">
                    <div class="row">
                        <div class="col-3">
                            <div class="form-group">
                                <input type="text" name="variant_size[]" placeholder="Size (e.g. S, M, L)">
                            </div>
                        </div>
                        <div class="col-3">
                            <div class="form-group">
                                <input type="text" name="variant_color[]" placeholder="Color (e.g. Red, Blue)">
                            </div>
                        </div>
                        <div class="col-2">
                            <div class="form-group">
                                <input type="number" name="variant_price[]" step="0.01" min="0" placeholder="Price">
                            </div>
                        </div>
                        <div class="col-2">
                            <div class="form-group">
                                <input type="number" name="variant_stock[]" min="0" placeholder="Stock">
                            </div>
                        </div>
                        <div class="col-2">
                            <button type="button" class="btn btn-danger remove-variant">Remove</button>
                        </div>
                    </div>
                </div>
            `;
            $("#variants_container").append(variantHtml);
        });
        
        //remove variant
        $(document).on('click', '.remove-variant', function() {
            $(this).closest('.variant-row').remove();
        });
        
        // Confirm delete
        //$('.delete-confirm').on('click', function(e) {
          //  if (!confirm('Are you sure you want to delete this item? This action cannot be undone.')) {
                //e.preventDefault();
            //}
        //});
    });
    </script>
</body>
</html> 