<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Tùy chỉnh trang Tài khoản (Edit Account, Avatar, Dashboard)
 */

// Bỏ bắt buộc các trường mặc định (First Name, Last Name, Email) nếu cần
add_action('wp_loaded', 'antigravity_force_optional_account_fields', 1);
function antigravity_force_optional_account_fields() {
    if (isset($_POST['save_account_details']) && isset($_POST['account_first_name'])) {
        if (empty($_POST['account_first_name'])) {
            $_POST['account_first_name'] = ' ';
        }
        if (empty($_POST['account_last_name'])) {
            $_POST['account_last_name'] = ' ';
        }
        if (empty($_POST['account_email'])) {
            $current_user = wp_get_current_user();
            if ($current_user->ID) {
                $_POST['account_email'] = $current_user->user_email;
            }
        }
    }
}

add_filter('woocommerce_save_account_details_errors', 'antigravity_remove_required_account_details', 999, 2);
function antigravity_remove_required_account_details($errors, $user) {
    if (is_wp_error($errors)) {
        $errors->remove('account_first_name_required');
        $errors->remove('account_last_name_required');
        $errors->remove('account_email_required');
        $errors->remove('account_email_invalid');
    }
    return $errors;
}

add_action('wp_footer', 'antigravity_remove_required_frontend_script');
function antigravity_remove_required_frontend_script() {
    if (!is_account_page()) return;
    ?>
    <script>
    jQuery(document).ready(function($) {
        $('#account_first_name, #account_last_name, #account_email').removeAttr('required');
    });
    </script>
    <?php
}

// Lưu các trường tùy chỉnh
add_action( 'woocommerce_save_account_details', 'antigravity_save_custom_profile_fields', 12, 1 );
function antigravity_save_custom_profile_fields( $user_id ) {
    if ( isset( $_POST['gender'] ) ) {
        update_user_meta( $user_id, 'gender', sanitize_text_field( $_POST['gender'] ) );
    }
    if ( isset( $_POST['dob'] ) ) {
        update_user_meta( $user_id, 'dob', sanitize_text_field( $_POST['dob'] ) );
    }
    if ( isset( $_POST['billing_phone'] ) ) {
        update_user_meta( $user_id, 'billing_phone', sanitize_text_field( $_POST['billing_phone'] ) );
    }
}

// Xử lý upload Avatar qua AJAX
add_action('wp_ajax_upload_user_avatar', 'antigravity_upload_user_avatar_handler');
function antigravity_upload_user_avatar_handler() {
    check_ajax_referer('avatar_upload_nonce', 'nonce');

    if (!is_user_logged_in()) {
        wp_send_json_error(['message' => 'Bạn cần đăng nhập.']);
    }

    if (!isset($_FILES['avatar'])) {
        wp_send_json_error(['message' => 'Không tìm thấy file.']);
    }

    $user_id = get_current_user_id();
    $file = $_FILES['avatar'];

    $allowed_types = ['image/jpeg', 'image/png', 'image/jpg'];
    if (!in_array($file['type'], $allowed_types)) {
        wp_send_json_error(['message' => 'Định dạng file không hợp lệ (Chỉ nhận JPG, PNG).']);
    }

    if ($file['size'] > 1024 * 1024) {
        wp_send_json_error(['message' => 'Dung lượng file quá lớn (Tối đa 1MB).']);
    }

    require_once(ABSPATH . 'wp-admin/includes/image.php');
    require_once(ABSPATH . 'wp-admin/includes/file.php');
    require_once(ABSPATH . 'wp-admin/includes/media.php');

    $attachment_id = media_handle_upload('avatar', 0);

    if (is_wp_error($attachment_id)) {
        wp_send_json_error(['message' => $attachment_id->get_error_message()]);
    }

    update_user_meta($user_id, 'user_avatar', $attachment_id);
    
    $avatar_url = wp_get_attachment_image_url($attachment_id, 'thumbnail');

    wp_send_json_success([
        'message' => 'Cập nhật ảnh đại diện thành công!',
        'url' => $avatar_url
    ]);
}

// Thay thế avatar mặc định của WP bằng Avatar tùy chỉnh
add_filter('get_avatar', 'antigravity_custom_user_avatar', 10, 5);
function antigravity_custom_user_avatar($avatar, $id_or_email, $size, $default, $alt) {
    $user_id = 0;
    if (is_numeric($id_or_email)) {
        $user_id = (int) $id_or_email;
    } elseif (is_object($id_or_email) && !empty($id_or_email->user_id)) {
        $user_id = (int) $id_or_email->user_id;
    } elseif (is_string($id_or_email) && ($user = get_user_by('email', $id_or_email))) {
        $user_id = $user->ID;
    }

    if ($user_id) {
        $avatar_id = get_user_meta($user_id, 'user_avatar', true);
        if ($avatar_id) {
            $avatar_url = wp_get_attachment_image_url($avatar_id, 'thumbnail');
            if ($avatar_url) {
                $avatar = "<img alt='{$alt}' src='{$avatar_url}' class='avatar avatar-{$size} photo' height='{$size}' width='{$size}' />";
            }
        }
    }
    return $avatar;
}

// Thêm các trường vào form Edit Account
add_action('woocommerce_edit_account_form', 'antigravity_add_fields_to_default_edit_account_form');
function antigravity_add_fields_to_default_edit_account_form() {
    $user = wp_get_current_user();
    $phone = get_user_meta($user->ID, 'billing_phone', true);
    $dob = get_user_meta($user->ID, 'dob', true);
    
    $avatar_id = get_user_meta($user->ID, 'user_avatar', true);
    $avatar_url = $avatar_id ? wp_get_attachment_image_url($avatar_id, 'thumbnail') : get_avatar_url($user->ID, ['size' => 100]);
    
    ?>
    <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
        <label for="billing_phone"><?php esc_html_e( 'Số điện thoại', 'woocommerce' ); ?></label>
        <input type="tel" class="woocommerce-Input woocommerce-Input--phone input-text" name="billing_phone" id="billing_phone" value="<?php echo esc_attr( $phone ); ?>" />
    </p>

    <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
        <label for="dob"><?php esc_html_e( 'Ngày sinh', 'woocommerce' ); ?></label>
        <input type="text" class="woocommerce-Input woocommerce-Input--dob input-text" name="dob" id="dob" placeholder="ngày/tháng/năm" value="<?php echo esc_attr( $dob ); ?>" />
    </p>

    <div class="edit-account-avatar-section">
        <label>Ảnh đại diện</label>
        <div class="avatar-upload-container">
            <div class="avatar-preview-small" id="default-avatar-preview">
                <img src="<?php echo esc_url($avatar_url); ?>" alt="Avatar">
            </div>
            <div class="avatar-upload-actions">
                <button type="button" class="button btn-upload-avatar-trigger" onclick="document.getElementById('default-avatar-input').click()">Đổi ảnh đại diện</button>
                <input type="file" id="default-avatar-input" style="display:none" accept="image/jpeg,image/png">
                <small class="avatar-hint-text">Dung lượng tối đa 1MB (JPG, PNG)</small>
            </div>
        </div>
    </div>

    <script>
    jQuery(document).ready(function($) {
        const $emailField = $('#account_email').closest('.form-row');
        const $phoneField = $('#billing_phone').closest('.form-row');
        const $dobField = $('#dob').closest('.form-row');
        const $avatarSection = $('.edit-account-avatar-section');

        if ($emailField.length) {
            $phoneField.insertAfter($emailField);
            $dobField.insertAfter($phoneField);
            $avatarSection.insertAfter($dobField);
        }

        $('#dob').on('input', function() {
            let val = $(this).val().replace(/\D/g, ''); 
            if (val.length > 8) val = val.substring(0, 8);
            let formatted = val;
            if (val.length > 4) { formatted = val.substring(0, 2) + '/' + val.substring(2, 4) + '/' + val.substring(4); } 
            else if (val.length > 2) { formatted = val.substring(0, 2) + '/' + val.substring(2); }
            $(this).val(formatted);
        });

        $('#default-avatar-input').on('change', function() {
            const file = this.files[0];
            if (!file) return;

            const formData = new FormData();
            formData.append('action', 'upload_user_avatar');
            formData.append('avatar', file);
            formData.append('nonce', '<?php echo wp_create_nonce('avatar_upload_nonce'); ?>');

            const $preview = $('#default-avatar-preview img');
            const $btn = $('.btn-upload-avatar-trigger');
            
            $btn.prop('disabled', true).text('Đang tải...');

            $.ajax({
                url: '<?php echo admin_url('admin-ajax.php'); ?>',
                type: 'POST', data: formData, processData: false, contentType: false,
                success: function(response) {
                    if (response.success) {
                        $preview.attr('src', response.data.url);
                        alert('Cập nhật ảnh đại diện thành công!');
                    } else {
                        alert(response.data.message);
                    }
                    $btn.prop('disabled', false).text('Đổi ảnh đại diện');
                },
                error: function() {
                    alert('Có lỗi xảy ra khi upload.');
                    $btn.prop('disabled', false).text('Đổi ảnh đại diện');
                }
            });
        });
    });
    </script>
    <?php
}

// Hiển thị thông tin hồ sơ tại Dashboard
add_action('woocommerce_account_dashboard', 'antigravity_render_dashboard_profile_info', 5);
function antigravity_render_dashboard_profile_info() {
    $user = wp_get_current_user();
    $user_id = $user->ID;
    
    $first_name = get_user_meta($user_id, 'first_name', true);
    $last_name = get_user_meta($user_id, 'last_name', true);
    $full_name = trim($last_name . ' ' . $first_name); 
    if (empty($full_name)) $full_name = $user->display_name;
    
    $email = $user->user_email;
    $phone = get_user_meta($user_id, 'billing_phone', true);
    $dob = get_user_meta($user_id, 'dob', true) ?: 'Chưa cập nhật';
    
    $avatar_id = get_user_meta($user_id, 'user_avatar', true);
    $avatar_url = $avatar_id ? wp_get_attachment_image_url($avatar_id, 'thumbnail') : get_avatar_url($user_id, ['size' => 80]);
    
    ?>
    <div class="dashboard-profile-card">
        <div class="db-profile-header">
            <div class="db-avatar">
                <img src="<?php echo esc_url($avatar_url); ?>" alt="Avatar">
            </div>
            <div class="db-user-meta">
                <h3><?php echo esc_html($full_name); ?></h3>
                <p>@<?php echo esc_html($user->user_login); ?></p>
            </div>
            <a href="<?php echo wc_get_endpoint_url('edit-account'); ?>" class="db-edit-link">Chỉnh sửa hồ sơ</a>
        </div>
        
        <div class="db-profile-grid">
            <div class="db-info-item">
                <span class="db-info-label">Email</span>
                <span class="db-info-val"><?php echo esc_html($email); ?></span>
            </div>
            <div class="db-info-item">
                <span class="db-info-label">Số điện thoại</span>
                <span class="db-info-val"><?php echo $phone ? esc_html($phone) : 'Chưa cập nhật'; ?></span>
            </div>
            <div class="db-info-item">
                <span class="db-info-label">Ngày sinh</span>
                <span class="db-info-val"><?php echo esc_html($dob); ?></span>
            </div>
        </div>
    </div>
    <?php
}
