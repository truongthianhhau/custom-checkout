<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class CC_Product_Admin {

    public function __construct() {
        add_action( 'admin_footer', array( $this, 'add_category_search_script' ) );
    }

    public function add_category_search_script() {
        global $pagenow, $post_type;

        if ( ( $pagenow === 'post.php' || $pagenow === 'post-new.php' ) && $post_type === 'product' ) {
            ?>
            <script type="text/javascript">
            jQuery(document).ready(function($) {
                // Determine the product_cat meta box
                var $catMetaBox = $('#taxonomy-product_cat');
                
                if ($catMetaBox.length > 0) {
                    // Create search input
                    var $searchInput = $('<input>', {
                        type: 'text',
                        id: 'cc-quick-cat-search',
                        placeholder: 'Tìm kiếm danh mục nhanh...',
                        style: 'width: 100%; margin-bottom: 10px; margin-top:10px; padding: 5px; box-sizing: border-box;'
                    });

                    // Prepend it inside the product_cat-all tab, before the actual list
                    $('#product_cat-all').prepend($searchInput);

                    // Add keyup event for filtering
                    $searchInput.on('keyup', function() {
                        var searchTerm = $(this).val().toLowerCase();

                        // We only filter the 'All Categories' list to prevent confusion
                        $('#product_catchecklist > li').each(function() {
                            var $li = $(this);
                            // Get the text of the main label in this li
                            var text = $li.children('label').text().toLowerCase();
                            
                            // Check if this or any children match
                            var hasMatch = false;

                            if (text.indexOf(searchTerm) > -1) {
                                hasMatch = true;
                            } else {
                                // Check children li elements
                                var $children = $li.find('ul.children li');
                                $children.each(function() {
                                    if ($(this).children('label').text().toLowerCase().indexOf(searchTerm) > -1) {
                                        hasMatch = true;
                                        // We also want to show this child
                                        $(this).show();
                                    } else {
                                        $(this).hide();
                                    }
                                });
                            }

                            if (hasMatch) {
                                $li.show();
                                // If parent matches but children don't, we show all children 
                                // (or hide them based on your preference, here we just show all if parent matches)
                                if (text.indexOf(searchTerm) > -1) {
                                    $li.find('ul.children li').show();
                                }
                            } else {
                                $li.hide();
                            }
                        });
                        
                        // If search is empty, show everything correctly
                        if (searchTerm.trim() === '') {
                            $('#product_catchecklist li').show();
                        }
                    });
                }
            });
            </script>
            <?php
        }
    }
}
