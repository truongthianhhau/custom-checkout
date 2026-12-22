<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Xử lý đăng ký & đăng nhập bằng Số điện thoại
 */

// Đăng ký
add_action('wp_ajax_nopriv_phone_register_action', 'antigravity_phone_register_handler');
add_action('wp_ajax_phone_register_action', 'antigravity_phone_register_handler');

function antigravity_phone_register_handler() {
    if (!get_option('antigravity_enable_phone_auth', 1)) {
        wp_send_json_error(['message' => 'Tính năng đăng ký bằng số điện thoại đang tạm khóa.']);
    }

    $phone = isset($_POST['phone']) ? sanitize_text_field($_POST['phone']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $privacy = isset($_POST['privacy']) ? $_POST['privacy'] : '';

    if (empty($phone) || empty($password)) {
        wp_send_json_error(['message' => 'Vui lòng nhập đầy đủ thông tin.']);
    }

    if (empty($privacy) || $privacy === 'false') {
        wp_send_json_error(['message' => 'Bạn phải đồng ý với chính sách bảo mật.']);
    }

    if (!preg_match('/^(0|84)(3|5|7|8|9)([0-9]{8})$/', $phone)) {
        wp_send_json_error(['message' => 'Số điện thoại không hợp lệ.']);
    }

    if (username_exists($phone)) {
        wp_send_json_error(['message' => 'Số điện thoại này đã được đăng ký.']);
    }

    $domain = str_replace(['http://', 'https://', 'www.'], '', home_url());
    $email = $phone . '@' . $domain;

    $user_id = wp_create_user($phone, $password, $email);

    if (is_wp_error($user_id)) {
        wp_send_json_error(['message' => $user_id->get_error_message()]);
    }

    update_user_meta($user_id, 'billing_phone', $phone);
    wp_set_current_user($user_id);
    wp_set_auth_cookie($user_id);

    wp_send_json_success([
        'message' => 'Đăng ký thành công!',
        'redirect' => home_url('/tai-khoan/')
    ]);
}

add_shortcode('phone_registration_form', 'antigravity_render_phone_registration_form');
function antigravity_render_phone_registration_form() {
    if (!get_option('antigravity_enable_phone_auth', 1)) return 'Tính năng này đang tắt.';
    if (is_user_logged_in()) {
        return '<div class="auth-container"><p style="text-align:center">Bạn đã đăng nhập rồi. <a href="' . wp_logout_url(home_url()) . '">Đăng xuất?</a></p></div>';
    }

    ob_start();
    ?>
    <div class="auth-container">
        <h3 class="auth-title">Tạo tài khoản</h3>
        <p class="auth-subtitle">Đăng ký nhanh chóng bằng số điện thoại của bạn.</p>
        
        <form id="phone-registration-form">
            <div class="auth-group">
                <label for="reg_phone">Số điện thoại</label>
                <input type="tel" id="reg_phone" name="phone" placeholder="Ví dụ: 0912345678" required autocomplete="tel">
            </div>
            <div class="auth-group">
                <label for="reg_password">Mật khẩu</label>
                <input type="password" id="reg_password" name="password" placeholder="Tối thiểu 6 ký tự" required autocomplete="new-password">
            </div>
            
            <div class="auth-group" style="display: flex; align-items: center; gap: 10px; margin-top: 10px;">
                <input type="checkbox" id="reg_privacy" name="privacy" required style="width: auto; cursor: pointer;">
                <label for="reg_privacy" style="font-weight: 400; font-size: 13px; cursor: pointer; line-height: 1.4; margin-bottom:0px">
                    Tôi đã đọc và đồng ý với <a href="<?php echo get_privacy_policy_url(); ?>" target="_blank" style="color: var(--auth-primary); text-decoration: underline;">chính sách bảo mật</a> của website.
                </label>
            </div>
            
            <div id="reg-message" class="auth-message"></div>
            
            <button type="submit" class="auth-btn">
                <span class="btn-text">Đăng ký ngay</span>
                <span class="btn-loader" style="display:none;">
                    <div class="loader-dots"><span></span><span></span><span></span></div>
                </span>
            </button>
        </form>

        <div class="auth-footer">
            Bạn đã có tài khoản? <a href="<?php echo home_url('/dang-nhap/'); ?>">Đăng nhập ngay</a>
        </div>
    </div>

    <script>
    jQuery(document).ready(function($) {
        $('#phone-registration-form').on('submit', function(e) {
            e.preventDefault();
            
            const $form = $(this);
            const $msg = $('#reg-message');
            const $btn = $form.find('.auth-btn');
            
            $msg.removeClass('success error').hide().text('');
            $btn.prop('disabled', true).find('.btn-text').hide();
            $btn.find('.btn-loader').show();

            $.ajax({
                url: '<?php echo admin_url('admin-ajax.php'); ?>',
                type: 'POST',
                data: {
                    action: 'phone_register_action',
                    phone: $('#reg_phone').val(),
                    password: $('#reg_password').val(),
                    privacy: $('#reg_privacy').is(':checked')
                },
                success: function(response) {
                    if (response.success) {
                        $msg.addClass('success').text(response.data.message).fadeIn();
                        setTimeout(() => {
                            window.location.href = response.data.redirect;
                        }, 1500);
                    } else {
                        $msg.addClass('error').text(response.data.message).fadeIn();
                        $btn.prop('disabled', false).find('.btn-text').show();
                        $btn.find('.btn-loader').hide();
                    }
                },
                error: function() {
                    $msg.addClass('error').text('Có lỗi xảy ra, vui lòng thử lại.').fadeIn();
                    $btn.prop('disabled', false).find('.btn-text').show();
                    $btn.find('.btn-loader').hide();
                }
            });
        });
    });
    </script>
    <?php
    return ob_get_clean();
}

// Đăng nhập
add_action('wp_ajax_nopriv_phone_login_action', 'antigravity_phone_login_handler');
add_action('wp_ajax_phone_login_action', 'antigravity_phone_login_handler');

function antigravity_phone_login_handler() {
    if (!get_option('antigravity_enable_phone_auth', 1)) {
        wp_send_json_error(['message' => 'Tính năng đăng nhập bằng số điện thoại đang tạm khóa.']);
    }
    $phone = isset($_POST['phone']) ? sanitize_text_field($_POST['phone']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';

    if (empty($phone) || empty($password)) {
        wp_send_json_error(['message' => 'Vui lòng nhập số điện thoại và mật khẩu.']);
    }

    $remember = isset($_POST['remember']) && $_POST['remember'] === 'true' ? true : false;
    
    $creds = array(
        'user_login'    => $phone,
        'user_password' => $password,
        'remember'      => $remember
    );

    $user = wp_signon($creds, false);

    if (is_wp_error($user)) {
        wp_send_json_error(['message' => 'Số điện thoại hoặc mật khẩu không chính xác.']);
    }

    wp_send_json_success([
        'message' => 'Đăng nhập thành công!',
        'redirect' => home_url('/tai-khoan/')
    ]);
}

add_shortcode('phone_login_form', 'antigravity_render_phone_login_form');
function antigravity_render_phone_login_form() {
    if (!get_option('antigravity_enable_phone_auth', 1)) return 'Tính năng này đang tắt.';
    if (is_user_logged_in()) {
        return '<div class="auth-container"><p style="text-align:center">Bạn đã đăng nhập. <a href="' . home_url('/tai-khoan/') . '">Vào tài khoản</a></p></div>';
    }

    ob_start();
    ?>
    <div class="auth-container">
        <h3 class="auth-title">Chào mừng trở lại</h3>
        <p class="auth-subtitle">Đăng nhập để tiếp tục trải nghiệm.</p>

        <form id="phone-login-form">
            <div class="auth-group">
                <label for="login_phone">Số điện thoại</label>
                <input type="tel" id="login_phone" name="phone" placeholder="Nhập số điện thoại" required autocomplete="username">
            </div>
            <div class="auth-group">
                <label for="login_password">Mật khẩu</label>
                <input type="password" id="login_password" name="password" placeholder="Nhập mật khẩu" required autocomplete="current-password">
            </div>
            
            <div class="auth-group" style="display: flex; align-items: center; gap: 8px; margin-top: -10px; margin-bottom: 25px;">
                <input type="checkbox" id="login_remember" name="remember" style="width: auto; cursor: pointer;">
                <label for="login_remember" style="font-weight: 400; font-size: 14px; margin-bottom: 0; cursor: pointer;">Ghi nhớ mật khẩu</label>
            </div>
            
            <div id="login-message" class="auth-message"></div>
            
            <button type="submit" class="auth-btn">
                <span class="btn-text">Đăng nhập</span>
                <span class="btn-loader" style="display:none;">
                    <div class="loader-dots"><span></span><span></span><span></span></div>
                </span>
            </button>
        </form>

        <div class="auth-footer">
            Chưa có tài khoản? <a href="<?php echo home_url('/dang-ky/'); ?>">Đăng ký miễn phí</a>
        </div>
    </div>

    <script>
    jQuery(document).ready(function($) {
        $('#phone-login-form').on('submit', function(e) {
            e.preventDefault();
            
            const $form = $(this);
            const $msg = $('#login-message');
            const $btn = $form.find('.auth-btn');
            
            $msg.removeClass('success error').hide().text('');
            $btn.prop('disabled', true).find('.btn-text').hide();
            $btn.find('.btn-loader').show();

            $.ajax({
                url: '<?php echo admin_url('admin-ajax.php'); ?>',
                type: 'POST',
                data: {
                    action: 'phone_login_action',
                    phone: $('#login_phone').val(),
                    password: $('#login_password').val(),
                    remember: $('#login_remember').is(':checked')
                },
                success: function(response) {
                    if (response.success) {
                        $msg.addClass('success').text(response.data.message).fadeIn();
                        setTimeout(() => {
                            window.location.href = response.data.redirect;
                        }, 1000);
                    } else {
                        $msg.addClass('error').text(response.data.message).fadeIn();
                        $btn.prop('disabled', false).find('.btn-text').show();
                        $btn.find('.btn-loader').hide();
                    }
                },
                error: function() {
                    $msg.addClass('error').text('Có lỗi xảy ra.').fadeIn();
                    $btn.prop('disabled', false).find('.btn-text').show();
                    $btn.find('.btn-loader').hide();
                }
            });
        });
    });
    </script>
    <?php
    return ob_get_clean();
}
