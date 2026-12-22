<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Tùy chỉnh WooCommerce (Giá bằng 0, Tích điểm, Tracking, Điều hướng)
 */

// 7. Thay thế văn bản khi giá bằng 0
add_filter( 'woocommerce_get_price_html', 'antigravity_custom_zero_price_html', 10, 2 );
function antigravity_custom_zero_price_html( $price, $product ) {
    if ( is_admin() ) return $price;
    $custom_text = get_option( 'antigravity_custom_price_text', 'Liên hệ' );
    if ( '' === $product->get_price() || 0 == $product->get_price() ) {
        if ( ! empty( $custom_text ) ) {
            return '<span class="custom-price-contact">' . esc_html( $custom_text ) . '</span>';
        }
    }
    return $price;
}

// 8. Hệ thống Tích điểm
add_action('woocommerce_order_status_completed', 'antigravity_award_points_on_order_complete');
function antigravity_award_points_on_order_complete($order_id) {
    if (!get_option('antigravity_enable_points', 1)) return;
    $order = wc_get_order($order_id);
    $user_id = $order->get_user_id();
    if ($user_id) {
        $total = $order->get_total();
        $rate = intval(get_option('antigravity_point_rate', 10000));
        if ($rate <= 0) $rate = 10000;
        $points = floor($total / $rate);
        if ($points > 0) {
            $current_points = intval(get_user_meta($user_id, 'antigravity_reward_points', true));
            update_user_meta($user_id, 'antigravity_reward_points', $current_points + $points);
            if (function_exists('antigravity_create_notification')) {
                antigravity_create_notification($user_id, '✨ Bạn vừa nhận được ' . $points . ' điểm!', 'Cảm ơn bạn đã mua hàng. Đơn hàng #' . $order_id . ' đã mang về cho bạn ' . $points . ' điểm tích lũy.', 'promotion', wc_get_endpoint_url('orders', '', wc_get_page_permalink('myaccount')));
            }
        }
    }
}

// 9. Cập nhật Dashboard Profile & Spending Report
add_action('woocommerce_account_dashboard', 'antigravity_render_dashboard_stats', 10);
function antigravity_render_dashboard_stats() {
    $user_id = get_current_user_id();
    $points = intval(get_user_meta($user_id, 'antigravity_reward_points', true));
    $orders = wc_get_orders(array('customer' => $user_id, 'status' => 'completed', 'limit' => -1));
    $total_spent = 0;
    $order_count = count($orders);
    $month_spent = 0;
    $current_month = date('m');
    $current_year = date('Y');
    foreach ($orders as $order) {
        $total_spent += $order->get_total();
        if ($order->get_date_created()->date('m') == $current_month && $order->get_date_created()->date('Y') == $current_year) {
            $month_spent += $order->get_total();
        }
    }
    ?>
    <div class="spending-report-section">
        <h4 class="spending-report-title">📊 Thống kê & Tích điểm</h4>
        <div class="db-stats-grid">
            <div class="db-stat-card">
                <span class="db-stat-label">Điểm tích lũy</span>
                <span class="db-stat-val points"><?php echo number_format($points); ?> 🌟</span>
            </div>
            <div class="db-stat-card">
                <span class="db-stat-label">Tổng chi tiêu</span>
                <span class="db-stat-val"><?php echo wc_price($total_spent); ?></span>
            </div>
            <div class="db-stat-card">
                <span class="db-stat-label">Trong tháng <?php echo $current_month; ?></span>
                <span class="db-stat-val"><?php echo wc_price($month_spent); ?></span>
            </div>
            <div class="db-stat-card">
                <span class="db-stat-label">Đơn hàng đã mua</span>
                <span class="db-stat-val"><?php echo $order_count; ?> đơn</span>
            </div>
        </div>
    </div>
    <?php
}

// 10. Theo dõi đơn hàng trực quan (Timeline)
add_action('woocommerce_view_order', 'antigravity_render_order_timeline', 5);
function antigravity_render_order_timeline($order_id) {
    $order = wc_get_order($order_id);
    $status = $order->get_status();
    $steps = array('pending' => array('label' => 'Chờ thanh toán', 'icon' => '💳'), 'processing' => array('label' => 'Đang xử lý', 'icon' => '⚙️'), 'on-hold' => array('label' => 'Tạm giữ', 'icon' => '⏳'), 'completed' => array('label' => 'Hoàn tất', 'icon' => '✅'));
    $current_step_index = 0;
    $status_keys = array_keys($steps);
    foreach($status_keys as $index => $key) {
        if ($status === $key) {
            $current_step_index = $index;
            break;
        }
    }
    if ($status === 'completed') $current_step_index = 3;
    if ($status === 'cancelled' || $status === 'failed' || $status === 'refunded') {
        echo '<div class="order-tracking-timeline" style="border-color: #ef4444; background: #fef2f2;"><p style="margin:0; color:#b91c1c; font-weight:700; text-align:center;">🚫 Đơn hàng này đã bị ' . ($status === 'refunded' ? 'hoàn tiền' : 'hủy') . '.</p></div>';
        return;
    }
    ?>
    <div class="order-tracking-timeline">
        <h4 style="margin: 0 0 10px; font-size: 16px;">📍 Trạng thái đơn hàng</h4>
        <div class="timeline-steps">
            <?php foreach($steps as $key => $data): 
                $index = array_search($key, $status_keys);
                $class = '';
                if ($index < $current_step_index) $class = 'completed';
                elseif ($index == $current_step_index) $class = 'active';
            ?>
                <div class="step <?php echo $class; ?>">
                    <div class="step-icon"><?php echo $data['icon']; ?></div>
                    <div class="step-label"><?php echo $data['label']; ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php
}

// Điều hướng sau khi đăng xuất
add_action('wp_logout', 'antigravity_redirect_after_logout');
function antigravity_redirect_after_logout() {
    wp_safe_redirect(home_url('/dang-nhap/'));
    exit;
}

// Chặn khách truy cập trang tài khoản nếu chưa đăng nhập
add_action('template_redirect', 'antigravity_redirect_logged_out_user');
function antigravity_redirect_logged_out_user() {
    if (is_account_page() && !is_user_logged_in()) {
        if (!is_page('dang-nhap') && !is_page('dang-ky')) {
            wp_safe_redirect(home_url('/dang-nhap/'));
            exit;
        }
    }
}

/**
 * 11. HỆ THỐNG ĐỔI ĐIỂM TÍCH LŨY TẠI CHECKOUT
 */

// Hiển thị khung đổi điểm tại Checkout
add_action('woocommerce_checkout_before_order_review', 'antigravity_render_redeem_points_field', 5);
function antigravity_render_redeem_points_field() {
    antigravity_render_redeem_points_content();
    ?>
    <script>
    jQuery(document).ready(function($) {
        $(document.body).on('click', '#cc-apply-points', function() {
            var btn = $(this);
            btn.addClass('loading').text('Đang áp dụng...').prop('disabled', true);
            $.ajax({
                url: wc_checkout_params.ajax_url,
                type: 'POST',
                data: {
                    action: 'antigravity_apply_points',
                    security: '<?php echo wp_create_nonce("redeem-points"); ?>'
                },
                success: function(res) {
                    if (res.success) {
                        $(document.body).trigger('update_checkout');
                    } else {
                        btn.removeClass('loading').text('Dùng điểm ngay').prop('disabled', false);
                    }
                },
                error: function() {
                    btn.removeClass('loading').text('Dùng điểm ngay').prop('disabled', false);
                }
            });
        });
        $(document.body).on('click', '#cc-remove-points', function() {
            var btn = $(this);
            btn.addClass('loading').text('Đang hủy...').prop('disabled', true);
            $.ajax({
                url: wc_checkout_params.ajax_url,
                type: 'POST',
                data: {
                    action: 'antigravity_remove_points',
                    security: '<?php echo wp_create_nonce("redeem-points"); ?>'
                },
                success: function(res) {
                    if (res.success) {
                        $(document.body).trigger('update_checkout');
                    } else {
                        btn.removeClass('loading').text('Hủy dùng điểm').prop('disabled', false);
                    }
                },
                error: function() {
                    btn.removeClass('loading').text('Hủy dùng điểm').prop('disabled', false);
                }
            });
        });
    });
    </script>
    <?php
}

// AJAX apply points
add_action('wp_ajax_antigravity_apply_points', 'antigravity_apply_points_callback');
function antigravity_apply_points_callback() {
    check_ajax_referer('redeem-points', 'security');
    $user_id = get_current_user_id();
    $points = intval(get_user_meta($user_id, 'antigravity_reward_points', true));
    if ($points > 0) {
        WC()->session->set('applied_reward_points', $points);
        wp_send_json_success();
    }
    wp_send_json_error();
}

// AJAX remove points
add_action('wp_ajax_antigravity_remove_points', 'antigravity_remove_points_callback');
function antigravity_remove_points_callback() {
    check_ajax_referer('redeem-points', 'security');
    WC()->session->set('applied_reward_points', 0);
    wp_send_json_success();
}

// Thêm Fragment để cập nhật UI điểm mà không load trang
add_filter('woocommerce_update_order_review_fragments', 'antigravity_points_fragments');
function antigravity_points_fragments($fragments) {
    ob_start();
    antigravity_render_redeem_points_content();
    $content = ob_get_clean();
    $fragments['#cc-redeem-points-wrapper'] = $content;
    return $fragments;
}

function antigravity_render_redeem_points_content() {
    if (!get_option('antigravity_enable_points', 1)) return;
    if (!is_user_logged_in()) return;

    $user_id = get_current_user_id();
    $points = intval(get_user_meta($user_id, 'antigravity_reward_points', true));
    if ($points <= 0) return;

    $redeem_value = intval(get_option('antigravity_point_redeem_value', 1000));
    $applied_points = WC()->session->get('applied_reward_points', 0);
    ?>
    <div id="cc-redeem-points-wrapper">
        <div class="redeem-points-container">
            <div class="points-info">
                <span class="points-icon">✨</span>
                <div class="points-text">
                    <div class="points-title">Bạn có <strong><?php echo number_format($points); ?></strong> điểm tích lũy</div>
                    <div class="points-subtitle">Có thể quy đổi thành <strong><?php echo wc_price($points * $redeem_value); ?></strong></div>
                </div>
            </div>
            <div class="points-action">
                <?php if ($applied_points > 0): ?>
                    <button type="button" id="cc-remove-points" class="cc-points-btn remove">Hủy dùng điểm</button>
                <?php else: ?>
                    <button type="button" id="cc-apply-points" class="cc-points-btn apply">Dùng điểm ngay</button>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php
}

// Tính toán giảm giá từ điểm
add_action('woocommerce_cart_calculate_fees', 'antigravity_apply_points_discount');
function antigravity_apply_points_discount($cart) {
    if (is_admin() && !defined('DOING_AJAX')) return;
    
    $applied_points = WC()->session->get('applied_reward_points', 0);
    if ($applied_points > 0) {
        $user_id = get_current_user_id();
        $real_points = intval(get_user_meta($user_id, 'antigravity_reward_points', true));
        
        if ($real_points < $applied_points) {
            $applied_points = $real_points;
            WC()->session->set('applied_reward_points', $applied_points);
        }
        
        if ($applied_points > 0) {
            $redeem_value = intval(get_option('antigravity_point_redeem_value', 1000));
            $discount = $applied_points * $redeem_value;
            
            $cart_total = $cart->get_subtotal() + $cart->get_shipping_total();
            if ($discount > $cart_total) $discount = $cart_total;
            
            if ($discount > 0) {
                $cart->add_fee('Giảm giá từ điểm (' . number_format($applied_points) . ' điểm)', -$discount);
            }
        }
    }
}

// Trừ điểm sau khi đặt hàng
add_action('woocommerce_checkout_order_processed', 'antigravity_deduct_points_after_order', 10, 3);
function antigravity_deduct_points_after_order($order_id, $posted_data, $order) {
    $applied_points = WC()->session->get('applied_reward_points', 0);
    if ($applied_points > 0) {
        $user_id = $order->get_user_id();
        if ($user_id) {
            $current_points = intval(get_user_meta($user_id, 'antigravity_reward_points', true));
            $new_points = max(0, $current_points - $applied_points);
            update_user_meta($user_id, 'antigravity_reward_points', $new_points);
            $order->update_meta_data('_applied_reward_points', $applied_points);
            $order->save();
            WC()->session->set('applied_reward_points', 0);
        }
    }
}
