<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Hệ thống thông báo khách hàng (My Account endpoint + phân trang).
 */

define( 'CC_NOTI_PER_PAGE', 15 );
define( 'CC_NOTI_ENDPOINT', 'notifications' );
define( 'CC_NOTI_REWRITE_OPTION', 'cc_notifications_rewrite_version' );

add_action( 'init', 'cc_notifications_register_endpoint', 5 );
add_action( 'init', 'cc_notifications_maybe_install_table', 20 );
add_action( 'init', 'cc_notifications_maybe_flush_rewrite', 99 );

add_filter( 'woocommerce_get_query_vars', 'cc_notifications_add_query_var' );
add_filter( 'woocommerce_account_menu_items', 'antigravity_add_notification_tab' );
add_action( 'woocommerce_account_' . CC_NOTI_ENDPOINT . '_endpoint', 'antigravity_notification_content' );

add_action( 'transition_post_status', 'antigravity_auto_notify_on_post_publish', 10, 3 );

add_action( 'wp_ajax_mark_notification_read', 'antigravity_ajax_mark_read' );
add_action( 'wp_ajax_mark_all_notifications_read', 'antigravity_ajax_mark_all_read' );
add_action( 'wp_ajax_delete_user_notification', 'antigravity_ajax_delete_notification' );

add_shortcode( 'notification_bell', 'antigravity_render_notification_bell' );

/**
 * Đăng ký endpoint trên trang Tài khoản (bắt buộc với WooCommerce hiện đại).
 */
function cc_notifications_register_endpoint() {
    add_rewrite_endpoint( CC_NOTI_ENDPOINT, EP_ROOT | EP_PAGES );
}

function cc_notifications_add_query_var( $vars ) {
    $vars[ CC_NOTI_ENDPOINT ] = CC_NOTI_ENDPOINT;
    return $vars;
}

/**
 * Flush rewrite khi cập nhật plugin hoặc lần đầu thiếu query var.
 */
function cc_notifications_maybe_flush_rewrite() {
    $saved = get_option( CC_NOTI_REWRITE_OPTION, '' );
    if ( $saved === CC_VERSION ) {
        return;
    }
    flush_rewrite_rules( false );
    update_option( CC_NOTI_REWRITE_OPTION, CC_VERSION );
}

function cc_notifications_get_table_name() {
    global $wpdb;
    return $wpdb->prefix . 'user_notifications';
}

function cc_notifications_maybe_install_table() {
    global $wpdb;
    $table_name = cc_notifications_get_table_name();

    if ( $wpdb->get_var( "SHOW TABLES LIKE '{$table_name}'" ) === $table_name ) {
        return;
    }

    $charset_collate = $wpdb->get_charset_collate();
    $sql             = "CREATE TABLE $table_name (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        user_id bigint(20) NOT NULL,
        title text NOT NULL,
        message text NOT NULL,
        link text DEFAULT '',
        type varchar(50) DEFAULT 'post_update',
        is_read tinyint(1) DEFAULT 0 NOT NULL,
        created_at datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
        PRIMARY KEY  (id),
        KEY user_id (user_id),
        KEY is_read (is_read)
    ) $charset_collate;";

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta( $sql );
}

function antigravity_create_notification( $user_id, $title, $message, $type = 'post_update', $link = '' ) {
    global $wpdb;
    cc_notifications_maybe_install_table();
    return $wpdb->insert(
        cc_notifications_get_table_name(),
        array(
            'user_id'    => $user_id,
            'title'      => $title,
            'message'    => $message,
            'type'       => $type,
            'link'       => $link,
            'created_at' => current_time( 'mysql' ),
        )
    );
}

function antigravity_notify_all_users( $title, $message, $type = 'post_update', $link = '' ) {
    $users = get_users( array( 'fields' => array( 'ID' ) ) );
    foreach ( $users as $user ) {
        antigravity_create_notification( $user->ID, $title, $message, $type, $link );
    }
}

function antigravity_auto_notify_on_post_publish( $new_status, $old_status, $post ) {
    if ( $new_status !== 'publish' || $old_status === 'publish' ) {
        return;
    }
    if ( ! $post || $post->post_type !== 'post' ) {
        return;
    }

    $title   = '📢 ' . $post->post_title;
    $message = wp_trim_words( $post->post_content, 30, '...' );
    $link    = get_permalink( $post->ID );

    antigravity_notify_all_users( $title, $message, 'post_update', $link );
}

function antigravity_add_notification_tab( $items ) {
    $new_items = array();
    foreach ( $items as $key => $value ) {
        $new_items[ $key ] = $value;
        if ( $key === 'dashboard' ) {
            $new_items[ CC_NOTI_ENDPOINT ] = __( 'Thông báo', 'custom-checkout' );
        }
    }
    return $new_items;
}

/**
 * @return int
 */
function cc_notifications_get_current_page() {
    $raw = get_query_var( CC_NOTI_ENDPOINT, 1 );
    if ( $raw === '' || $raw === false ) {
        return 1;
    }
    return max( 1, absint( $raw ) );
}

/**
 * @param int $page
 * @return string
 */
function cc_notifications_page_url( $page = 1 ) {
    $account = wc_get_page_permalink( 'myaccount' );
    if ( $page <= 1 ) {
        return wc_get_endpoint_url( CC_NOTI_ENDPOINT, '', $account );
    }
    return wc_get_endpoint_url( CC_NOTI_ENDPOINT, $page, $account );
}

function antigravity_notification_content() {
    if ( ! is_user_logged_in() ) {
        echo '<p>' . esc_html__( 'Vui lòng đăng nhập để xem thông báo.', 'custom-checkout' ) . '</p>';
        return;
    }

    $user_id = get_current_user_id();
    global $wpdb;
    $table_name = cc_notifications_get_table_name();
    $paged      = cc_notifications_get_current_page();
    $per_page   = CC_NOTI_PER_PAGE;
    $offset     = ( $paged - 1 ) * $per_page;

    $total = (int) $wpdb->get_var(
        $wpdb->prepare(
            "SELECT COUNT(*) FROM $table_name WHERE user_id = %d",
            $user_id
        )
    );

    $notifications = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT * FROM $table_name WHERE user_id = %d ORDER BY created_at DESC LIMIT %d OFFSET %d",
            $user_id,
            $per_page,
            $offset
        )
    );

    $total_pages = $total > 0 ? (int) ceil( $total / $per_page ) : 1;
    $noti_nonce  = wp_create_nonce( 'noti_nonce' );
    ?>
    <div class="cc-notifications-wrap">
        <div class="noti-header">
            <h2 class="noti-title"><?php esc_html_e( 'Thông báo', 'custom-checkout' ); ?></h2>
            <?php if ( $notifications ) : ?>
                <button type="button" id="mark-all-read" class="button noti-mark-all" data-nonce="<?php echo esc_attr( $noti_nonce ); ?>">
                    <?php esc_html_e( 'Đánh dấu tất cả đã đọc', 'custom-checkout' ); ?>
                </button>
            <?php endif; ?>
        </div>

        <?php if ( $total > 0 ) : ?>
            <p class="noti-summary">
                <?php
                printf(
                    /* translators: 1: from, 2: to, 3: total */
                    esc_html__( 'Hiển thị %1$d–%2$d trong %3$d thông báo', 'custom-checkout' ),
                    min( $offset + 1, $total ),
                    min( $offset + $per_page, $total ),
                    $total
                );
                ?>
            </p>
        <?php endif; ?>

        <div class="noti-list noti-list-scroll">
            <?php if ( $notifications ) : ?>
                <?php foreach ( $notifications as $noti ) : ?>
                    <?php cc_notifications_render_item( $noti, $noti_nonce ); ?>
                <?php endforeach; ?>
            <?php else : ?>
                <div class="noti-empty-state">
                    <div class="noti-empty-icon">📭</div>
                    <h3><?php esc_html_e( 'Chưa có thông báo nào', 'custom-checkout' ); ?></h3>
                    <p><?php esc_html_e( 'Mọi thông báo về ưu đãi và cập nhật sẽ xuất hiện tại đây.', 'custom-checkout' ); ?></p>
                </div>
            <?php endif; ?>
        </div>

        <?php cc_notifications_render_pagination( $paged, $total_pages ); ?>
    </div>

    <script>
    jQuery(document).ready(function($) {
        $('.noti-item').on('click', function(e) {
            if ($(e.target).closest('.noti-delete, .noti-item-link, .noti-item-copy').length) return;
            var $this = $(this);
            if (!$this.hasClass('unread')) return;
            $.post('<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>', {
                action: 'mark_notification_read',
                id: $this.data('id'),
                nonce: $this.data('nonce')
            }, function(response) {
                if (response.success) {
                    $this.removeClass('unread');
                    updateBellCount(response.data.unread_count);
                }
            });
        });

        $('.noti-item-copy').on('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            var $btn = $(this);
            var code = $btn.data('code');
            if (!code) return;
            var $temp = $('<input>');
            $('body').append($temp);
            $temp.val(code).select();
            document.execCommand('copy');
            $temp.remove();
            var originalText = $btn.text();
            $btn.text('<?php echo esc_js( __( 'Đã chép!', 'custom-checkout' ) ); ?>');
            setTimeout(function() { $btn.text(originalText); }, 2000);
        });

        $('.noti-delete').on('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            if (!confirm('<?php echo esc_js( __( 'Xóa thông báo này?', 'custom-checkout' ) ); ?>')) return;
            var $btn = $(this);
            var $item = $btn.closest('.noti-item');
            $.post('<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>', {
                action: 'delete_user_notification',
                id: $btn.data('id'),
                nonce: $btn.data('nonce')
            }, function(response) {
                if (response.success) {
                    $item.fadeOut(200, function() { $(this).remove(); });
                    updateBellCount(response.data.unread_count);
                }
            });
        });

        $('#mark-all-read').on('click', function() {
            var $btn = $(this);
            $.post('<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>', {
                action: 'mark_all_notifications_read',
                nonce: $btn.data('nonce')
            }, function(response) {
                if (response.success) {
                    $('.noti-item.unread').removeClass('unread');
                    updateBellCount(0);
                }
            });
        });

        function updateBellCount(count) {
            var $count = $('.noti-count');
            if (count > 0) {
                $count.text(count > 99 ? '99+' : count).show();
            } else {
                $count.hide();
            }
        }
    });
    </script>
    <?php
}

/**
 * @param int $paged
 * @param int $total_pages
 */
function cc_notifications_render_pagination( $paged, $total_pages ) {
    if ( $total_pages <= 1 ) {
        return;
    }

    $pages_to_show = array();
    for ( $i = 1; $i <= $total_pages; $i++ ) {
        if ( 1 === $i || $i === $total_pages || abs( $i - $paged ) <= 2 ) {
            $pages_to_show[] = $i;
        }
    }

    echo '<nav class="noti-pagination" aria-label="' . esc_attr__( 'Phân trang thông báo', 'custom-checkout' ) . '">';

    if ( $paged > 1 ) {
        echo '<a class="noti-page-link noti-page-prev" href="' . esc_url( cc_notifications_page_url( $paged - 1 ) ) . '">← ' . esc_html__( 'Trước', 'custom-checkout' ) . '</a>';
    }

    echo '<span class="noti-page-numbers">';
    $prev = 0;
    foreach ( $pages_to_show as $i ) {
        if ( $prev && $i - $prev > 1 ) {
            echo '<span class="noti-page-dots">…</span>';
        }
        if ( (int) $i === (int) $paged ) {
            echo '<span class="noti-page-current">' . esc_html( (string) $i ) . '</span>';
        } else {
            echo '<a class="noti-page-link" href="' . esc_url( cc_notifications_page_url( $i ) ) . '">' . esc_html( (string) $i ) . '</a>';
        }
        $prev = $i;
    }
    echo '</span>';

    if ( $paged < $total_pages ) {
        echo '<a class="noti-page-link noti-page-next" href="' . esc_url( cc_notifications_page_url( $paged + 1 ) ) . '">' . esc_html__( 'Sau', 'custom-checkout' ) . ' →</a>';
    }

    echo '</nav>';
}

/**
 * @param object $noti
 * @param string $noti_nonce
 */
function cc_notifications_render_item( $noti, $noti_nonce ) {
    $icon       = '🔔';
    $type_class = 'type-system';
    if ( $noti->type === 'promotion' ) {
        $icon       = '🎁';
        $type_class = 'type-promo';
    } elseif ( $noti->type === 'post_update' ) {
        $icon       = '📢';
        $type_class = 'type-news';
    }
    ?>
    <div class="noti-item <?php echo $noti->is_read ? 'is-read' : 'unread'; ?> <?php echo esc_attr( $type_class ); ?>"
         data-id="<?php echo esc_attr( (string) $noti->id ); ?>"
         data-nonce="<?php echo esc_attr( $noti_nonce ); ?>">

        <div class="noti-icon"><?php echo esc_html( $icon ); ?></div>

        <div class="noti-body">
            <div class="noti-item-head">
                <h4 class="noti-item-title"><?php echo esc_html( $noti->title ); ?></h4>
                <?php if ( ! $noti->is_read ) : ?>
                    <span class="unread-dot" title="<?php esc_attr_e( 'Chưa đọc', 'custom-checkout' ); ?>"></span>
                <?php endif; ?>
            </div>
            <p class="noti-item-msg"><?php echo esc_html( $noti->message ); ?></p>

            <div class="noti-footer">
                <span class="noti-item-time">
                    <?php
                    echo esc_html(
                        human_time_diff( strtotime( $noti->created_at ), current_time( 'timestamp' ) ) . ' ' . __( 'trước', 'custom-checkout' )
                    );
                    ?>
                </span>

                <?php
                if ( $noti->type === 'promotion' ) :
                    $promo_code = '';
                    if ( preg_match( '/:\s*([a-zA-Z0-9_-]+)$/u', $noti->title, $matches ) ) {
                        $promo_code = trim( $matches[1] );
                    } else {
                        $promo_code = $noti->title;
                    }
                    ?>
                    <button type="button" class="noti-item-copy noti-item-link" data-code="<?php echo esc_attr( $promo_code ); ?>">
                        <?php esc_html_e( 'Sao chép mã', 'custom-checkout' ); ?>
                    </button>
                <?php elseif ( $noti->link ) : ?>
                    <a href="<?php echo esc_url( $noti->link ); ?>" class="noti-item-link"><?php esc_html_e( 'Xem ngay →', 'custom-checkout' ); ?></a>
                <?php endif; ?>
            </div>
        </div>

        <button type="button" class="noti-delete" data-id="<?php echo esc_attr( (string) $noti->id ); ?>" data-nonce="<?php echo esc_attr( $noti_nonce ); ?>" title="<?php esc_attr_e( 'Xóa thông báo', 'custom-checkout' ); ?>">&times;</button>
    </div>
    <?php
}

function antigravity_ajax_mark_read() {
    check_ajax_referer( 'noti_nonce', 'nonce' );
    $id = intval( $_POST['id'] );
    global $wpdb;
    $wpdb->update(
        cc_notifications_get_table_name(),
        array( 'is_read' => 1 ),
        array( 'id' => $id, 'user_id' => get_current_user_id() )
    );

    $unread = (int) $wpdb->get_var(
        $wpdb->prepare(
            'SELECT COUNT(*) FROM ' . cc_notifications_get_table_name() . ' WHERE user_id = %d AND is_read = 0',
            get_current_user_id()
        )
    );
    wp_send_json_success( array( 'unread_count' => $unread ) );
}

function antigravity_ajax_mark_all_read() {
    check_ajax_referer( 'noti_nonce', 'nonce' );
    global $wpdb;
    $wpdb->update(
        cc_notifications_get_table_name(),
        array( 'is_read' => 1 ),
        array( 'user_id' => get_current_user_id() )
    );
    wp_send_json_success( array( 'unread_count' => 0 ) );
}

function antigravity_ajax_delete_notification() {
    check_ajax_referer( 'noti_nonce', 'nonce' );
    $id = intval( $_POST['id'] );
    global $wpdb;
    $wpdb->delete(
        cc_notifications_get_table_name(),
        array( 'id' => $id, 'user_id' => get_current_user_id() )
    );

    $unread = (int) $wpdb->get_var(
        $wpdb->prepare(
            'SELECT COUNT(*) FROM ' . cc_notifications_get_table_name() . ' WHERE user_id = %d AND is_read = 0',
            get_current_user_id()
        )
    );
    wp_send_json_success( array( 'unread_count' => $unread ) );
}

function antigravity_render_notification_bell() {
    if ( ! is_user_logged_in() ) {
        return '';
    }
    global $wpdb;
    $unread = (int) $wpdb->get_var(
        $wpdb->prepare(
            'SELECT COUNT(*) FROM ' . cc_notifications_get_table_name() . ' WHERE user_id = %d AND is_read = 0',
            get_current_user_id()
        )
    );

    ob_start();
    ?>
    <div class="noti-bell-wrapper">
        <a href="<?php echo esc_url( cc_notifications_page_url( 1 ) ); ?>" class="noti-bell-link" aria-label="<?php esc_attr_e( 'Thông báo', 'custom-checkout' ); ?>">
            <span class="noti-bell-icon" aria-hidden="true">🔔</span>
            <span class="noti-count" style="<?php echo $unread === 0 ? 'display:none;' : ''; ?>">
                <?php echo esc_html( $unread > 99 ? '99+' : (string) $unread ); ?>
            </span>
        </a>
    </div>
    <?php
    return ob_get_clean();
}

/**
 * Kích hoạt lại permalink (gọi từ register_activation_hook).
 */
function cc_notifications_activation_flush() {
    cc_notifications_register_endpoint();
    flush_rewrite_rules();
    delete_option( CC_NOTI_REWRITE_OPTION );
    cc_notifications_maybe_install_table();
}
