jQuery(document).ready(function($) {

    var $drawer = $('#cc-cart-drawer');
    var $overlay = $('#cc-drawer-overlay');
    var $floatingBtn = $('#cc-floating-cart');

    function openDrawer() {
        $drawer.addClass('cc-show');
        $overlay.addClass('cc-show');
        $('body').css('overflow', 'hidden'); // Prevent background scrolling
    }

    function closeDrawer() {
        $drawer.removeClass('cc-show');
        $overlay.removeClass('cc-show');
        $('body').css('overflow', '');
    }

    // Toggle Drawer Events
    $('.cc-drawer-close, #cc-drawer-overlay').on('click', function(e) {
        e.preventDefault();
        closeDrawer();
    });

    $floatingBtn.on('click', function(e) {
        e.preventDefault();
        openDrawer();
    });

    // Also connect standard theme cart buttons if they use similar classes
    $(document).on('click', '.cc-drawer-trigger, .cart-contents, .mini-cart-icon, .bricks-mini-cart-trigger', function(e) {
        if (!$(this).closest('.widget_shopping_cart').length && !$(this).closest('#cc-floating-cart').length) {
            e.preventDefault();
            openDrawer();
        }
    });

    // Handle AJAX Quantity & Remove inside Drawer
    $(document).on('click', '.cc-drawer-qty-btn', function() {
        var $btn = $(this);
        var $input = $btn.siblings('.cc-drawer-qty-val');
        var currentVal = parseInt($input.val()) || 1;
        var step = parseInt($input.attr('step')) || 1;
        var cartItemKey = $btn.closest('.cc-drawer-qty').data('key');

        if ($btn.hasClass('cc-drawer-minus')) {
            if (currentVal > step) {
                $input.val(currentVal - step);
            } else {
                return; // Can't go below 1 here, use Remove button
            }
        } else if ($btn.hasClass('cc-drawer-plus')) {
            $input.val(currentVal + step);
        }

        updateCartItemContext(cartItemKey, $input.val(), $btn.closest('.cc-drawer-item'));
    });

    $(document).on('click', '.cc-drawer-remove', function() {
        var cartItemKey = $(this).data('key');
        updateCartItemContext(cartItemKey, 0, $(this).closest('.cc-drawer-item'));
    });

    function updateCartItemContext(cartItemKey, quantity, $itemRow) {
        // Add loading overlay
        if (!$itemRow.find('.cc-drawer-loading').length) {
            $itemRow.append('<div class="cc-drawer-loading active"><div class="cc-spinner"></div></div>');
        } else {
            $itemRow.find('.cc-drawer-loading').addClass('active');
        }
        
        // Also disable checkout buttons temporarily
        $('.cc-drawer-footer a').css('pointer-events', 'none').css('opacity', '0.5');

        $.ajax({
            type: 'POST',
            url: cc_drawer_params.ajax_url,
            data: {
                action: 'cc_update_cart_quantity', // Re-using our previous cart AJAX handler
                nonce: cc_drawer_params.nonce,
                cart_item_key: cartItemKey,
                quantity: quantity
            },
            success: function(response) {
                if (response.success) {
                    // Trigger WooCommerce native fragment refresh
                    // This will automatically hit our PHP filter and replace the drawer content!
                    $(document.body).trigger('wc_fragment_refresh');
                } else {
                    $itemRow.find('.cc-drawer-loading').removeClass('active');
                    $('.cc-drawer-footer a').css('pointer-events', '').css('opacity', '1');
                    alert('Lỗi cập nhật giỏ hàng');
                }
            },
            error: function() {
                $itemRow.find('.cc-drawer-loading').removeClass('active');
                $('.cc-drawer-footer a').css('pointer-events', '').css('opacity', '1');
            }
        });
    }

    // ==========================================================
    // FLY-TO-CART ANIMATION 
    // Triggered on WooCommerce Native Add To Cart Event
    // ==========================================================
    $(document.body).on('added_to_cart', function(event, fragments, cart_hash, $button) {
        if ($button && $button.length) {
            flyToCartAnimation($button);
        } else {
            // If button is unknown (some themes don't pass it), just open drawer
            openDrawer();
        }
    });

    function flyToCartAnimation($button) {
        // Find product image relative to button
        var $productBlock = $button.closest('.product, .type-product, .brxe-post');
        var $image = $productBlock.find('img').first();

        // Fallbacks
        if (!$image.length) {
            $image = $button.parent().find('img');
        }
        if (!$image.length) {
            openDrawer();
            return;
        }

        // Get coordinates
        var imgOffset = $image.offset();
        var cartOffset = $floatingBtn.offset();
        
        if (!cartOffset || !imgOffset) {
            openDrawer();
            return;
        }

        // Create flying clone
        var $flyClone = $image.clone()
            .addClass('cc-fly-img')
            .css({
                top: imgOffset.top - $(window).scrollTop(),
                left: imgOffset.left,
                width: $image.width(),
                height: $image.height(),
            })
            .appendTo('body');

        // Target coordinates (Center of floating icon)
        var targetTop = cartOffset.top - $(window).scrollTop() + ($floatingBtn.height() / 2) - 15;
        var targetLeft = cartOffset.left + ($floatingBtn.width() / 2) - 15;

        // Animate
        setTimeout(function() {
            $flyClone.css({
                top: targetTop,
                left: targetLeft,
                width: 30,
                height: 30,
                opacity: 0.2
            });
        }, 10);

        // After animation finishes
        setTimeout(function() {
            $flyClone.remove();
            
            // Shake the floating icon
            $floatingBtn.css('transform', 'scale(1.3)');
            setTimeout(function() {
                $floatingBtn.css('transform', '');
            }, 200);

            // Give user a moment to see the badge update, then optionally open drawer
            setTimeout(function() {
                openDrawer();
            }, 300);

        }, 800); // 0.8s matches CSS transition duration
    }
});
