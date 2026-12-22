<?php
/**
 * Tự cập nhật plugin từ GitHub Releases.
 *
 * Cách dùng:
 *  1. Tăng "Version" trong custom-checkout.php và CC_VERSION (ví dụ 1.4.1).
 *  2. Đẩy code lên GitHub, tạo Release với tag "v1.4.1".
 *  3. Các website đang cài plugin sẽ thấy "Có phiên bản mới" trong Plugins → bấm Cập nhật.
 *
 * Repo riêng tư (private): nhập GitHub token (quyền đọc nội dung repo) ở
 * Cài đặt → Custom Checkout cập nhật, hoặc khai báo trong wp-config.php:
 *     define( 'CC_GITHUB_TOKEN', 'github_pat_...' );
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class CC_Updater {

    const REPO          = 'truongthianhhau/custom-checkout';
    const CACHE_KEY     = 'cc_github_release';
    const CACHE_TTL     = 6 * HOUR_IN_SECONDS;
    const TOKEN_OPTION  = 'cc_github_token';
    const REPO_OPTION   = 'cc_github_repo';

    private $plugin_file;
    private $basename;
    private $slug;

    public function __construct( $plugin_file ) {
        $this->plugin_file = $plugin_file;
        $this->basename    = plugin_basename( $plugin_file );
        $this->slug        = dirname( $this->basename );

        add_filter( 'pre_set_site_transient_update_plugins', array( $this, 'inject_update' ) );
        add_filter( 'plugins_api', array( $this, 'plugin_info' ), 20, 3 );
        add_filter( 'upgrader_source_selection', array( $this, 'fix_source_dir' ), 10, 4 );
        add_filter( 'http_request_args', array( $this, 'auth_download' ), 10, 2 );
        add_action( 'upgrader_process_complete', array( $this, 'clear_cache' ), 10, 0 );

        add_filter( 'plugin_action_links_' . $this->basename, array( $this, 'action_links' ) );
        add_action( 'admin_post_cc_check_update', array( $this, 'handle_manual_check' ) );
        add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
    }

    /* ------------------------------------------------------------------
     * GitHub
     * ------------------------------------------------------------------ */

    private function repo() {
        $repo = trim( (string) get_option( self::REPO_OPTION, '' ) );
        return preg_match( '#^[\w.-]+/[\w.-]+$#', $repo ) ? $repo : self::REPO;
    }

    private function token() {
        if ( defined( 'CC_GITHUB_TOKEN' ) && CC_GITHUB_TOKEN ) {
            return CC_GITHUB_TOKEN;
        }
        return trim( (string) get_option( self::TOKEN_OPTION, '' ) );
    }

    private function api_headers() {
        $headers = array(
            'Accept'     => 'application/vnd.github+json',
            'User-Agent' => 'custom-checkout-updater',
        );
        $token = $this->token();
        if ( $token ) {
            $headers['Authorization'] = 'Bearer ' . $token;
        }
        return $headers;
    }

    /**
     * Latest published release, cached. Returns array or null.
     */
    private function get_release( $force = false ) {
        if ( ! $force ) {
            $cached = get_site_transient( self::CACHE_KEY );
            if ( is_array( $cached ) ) {
                return empty( $cached['tag'] ) ? null : $cached;
            }
        }

        $res = wp_remote_get(
            'https://api.github.com/repos/' . $this->repo() . '/releases/latest',
            array( 'timeout' => 10, 'headers' => $this->api_headers() )
        );

        $data = array();
        if ( ! is_wp_error( $res ) && 200 === wp_remote_retrieve_response_code( $res ) ) {
            $json = json_decode( wp_remote_retrieve_body( $res ), true );
            if ( is_array( $json ) && ! empty( $json['tag_name'] ) && empty( $json['draft'] ) ) {
                $data = array(
                    'tag'       => $json['tag_name'],
                    'version'   => ltrim( $json['tag_name'], 'vV' ),
                    'package'   => $json['zipball_url'],
                    'url'       => $json['html_url'],
                    'body'      => isset( $json['body'] ) ? (string) $json['body'] : '',
                    'published' => isset( $json['published_at'] ) ? $json['published_at'] : '',
                );
                // Prefer an uploaded .zip asset if the release has one.
                if ( ! empty( $json['assets'] ) ) {
                    foreach ( $json['assets'] as $asset ) {
                        if ( isset( $asset['name'], $asset['url'] ) && '.zip' === strtolower( substr( $asset['name'], -4 ) ) ) {
                            $data['package'] = $asset['url'];
                            $data['asset']   = true;
                            break;
                        }
                    }
                }
            }
        } else {
            $code = is_wp_error( $res ) ? $res->get_error_message() : wp_remote_retrieve_response_code( $res );
            update_option( 'cc_updater_last_error', (string) $code, false );
        }

        if ( $data ) {
            delete_option( 'cc_updater_last_error' );
        }

        // Cache failures shortly so the API is not hammered.
        set_site_transient( self::CACHE_KEY, $data, $data ? self::CACHE_TTL : 30 * MINUTE_IN_SECONDS );
        return $data ? $data : null;
    }

    /* ------------------------------------------------------------------
     * WordPress update hooks
     * ------------------------------------------------------------------ */

    public function inject_update( $transient ) {
        if ( ! is_object( $transient ) ) {
            $transient = new stdClass();
        }

        $release = $this->get_release();
        if ( ! $release ) {
            return $transient;
        }

        $item = (object) array(
            'id'            => 'github.com/' . $this->repo(),
            'slug'          => $this->slug,
            'plugin'        => $this->basename,
            'new_version'   => $release['version'],
            'url'           => 'https://github.com/' . $this->repo(),
            'package'       => $release['package'],
            'icons'         => array(),
            'banners'       => array(),
            'tested'        => get_bloginfo( 'version' ),
            'requires_php'  => '7.4',
        );

        if ( version_compare( $release['version'], CC_VERSION, '>' ) ) {
            $transient->response[ $this->basename ] = $item;
            unset( $transient->no_update[ $this->basename ] );
        } else {
            // Listed as "no update" so WordPress shows the auto-update toggle.
            $item->new_version = CC_VERSION;
            $transient->no_update[ $this->basename ] = $item;
            unset( $transient->response[ $this->basename ] );
        }

        return $transient;
    }

    public function plugin_info( $result, $action, $args ) {
        if ( 'plugin_information' !== $action || empty( $args->slug ) || $args->slug !== $this->slug ) {
            return $result;
        }

        $release = $this->get_release();
        $data    = get_plugin_data( $this->plugin_file, false, false );

        return (object) array(
            'name'          => $data['Name'],
            'slug'          => $this->slug,
            'version'       => $release ? $release['version'] : CC_VERSION,
            'author'        => $data['Author'],
            'homepage'      => 'https://github.com/' . $this->repo(),
            'download_link' => $release ? $release['package'] : '',
            'last_updated'  => $release ? $release['published'] : '',
            'sections'      => array(
                'description' => $data['Description'],
                'changelog'   => $release && $release['body'] !== ''
                    ? wpautop( esc_html( $release['body'] ) )
                    : 'Xem các bản phát hành trên GitHub.',
            ),
        );
    }

    /**
     * GitHub zips extract to "owner-repo-sha/". Rename to the folder this
     * plugin is installed in (custom-checkout, custom-checkout-main, ...).
     */
    public function fix_source_dir( $source, $remote_source, $upgrader, $hook_extra = array() ) {
        global $wp_filesystem;

        if ( empty( $hook_extra['plugin'] ) || $hook_extra['plugin'] !== $this->basename ) {
            return $source;
        }

        $desired = trailingslashit( $remote_source ) . $this->slug . '/';
        if ( trailingslashit( $source ) === $desired ) {
            return $source;
        }

        if ( $wp_filesystem && $wp_filesystem->move( untrailingslashit( $source ), untrailingslashit( $desired ), true ) ) {
            return $desired;
        }

        return new WP_Error( 'cc_rename_failed', 'Không đổi được tên thư mục plugin khi cập nhật.' );
    }

    /**
     * Add auth to package downloads from a private repo.
     */
    public function auth_download( $args, $url ) {
        $token = $this->token();
        if ( ! $token || ! is_string( $url ) ) {
            return $args;
        }
        $prefix = 'https://api.github.com/repos/' . $this->repo() . '/';
        if ( 0 !== strpos( $url, $prefix ) ) {
            return $args;
        }
        if ( ! isset( $args['headers'] ) || ! is_array( $args['headers'] ) ) {
            $args['headers'] = array();
        }
        $args['headers']['Authorization'] = 'Bearer ' . $token;
        $args['headers']['User-Agent']    = 'custom-checkout-updater';
        if ( false !== strpos( $url, '/releases/assets/' ) ) {
            $args['headers']['Accept'] = 'application/octet-stream';
        }
        return $args;
    }

    public function clear_cache() {
        delete_site_transient( self::CACHE_KEY );
    }

    /* ------------------------------------------------------------------
     * Admin UI
     * ------------------------------------------------------------------ */

    public function action_links( $links ) {
        if ( current_user_can( 'update_plugins' ) ) {
            $url = wp_nonce_url( admin_url( 'admin-post.php?action=cc_check_update' ), 'cc_check_update' );
            $links[] = '<a href="' . esc_url( $url ) . '">Kiểm tra cập nhật</a>';
            $links[] = '<a href="' . esc_url( admin_url( 'options-general.php?page=cc-updater' ) ) . '">Cài đặt cập nhật</a>';
        }
        return $links;
    }

    public function handle_manual_check() {
        if ( ! current_user_can( 'update_plugins' ) ) {
            wp_die( 'Không có quyền.' );
        }
        check_admin_referer( 'cc_check_update' );

        $this->clear_cache();
        delete_site_transient( 'update_plugins' );
        $this->get_release( true );
        wp_update_plugins();

        wp_safe_redirect( admin_url( 'plugins.php?cc_checked=1' ) );
        exit;
    }

    public function register_settings() {
        register_setting( 'cc_updater_group', self::TOKEN_OPTION, array(
            'type'              => 'string',
            'sanitize_callback' => array( $this, 'sanitize_token' ),
        ) );
        register_setting( 'cc_updater_group', self::REPO_OPTION, array(
            'type'              => 'string',
            'sanitize_callback' => 'sanitize_text_field',
        ) );

        if ( isset( $_GET['cc_checked'] ) && current_user_can( 'update_plugins' ) ) {
            add_action( 'admin_notices', array( $this, 'checked_notice' ) );
        }
    }

    public function sanitize_token( $value ) {
        $value = trim( (string) $value );
        // Empty field = keep the saved token (the field never shows it back).
        if ( '' === $value ) {
            return (string) get_option( self::TOKEN_OPTION, '' );
        }
        if ( '-' === $value ) {
            return '';
        }
        $this->clear_cache();
        return preg_replace( '/[^A-Za-z0-9_]/', '', $value );
    }

    public function checked_notice() {
        $release = get_site_transient( self::CACHE_KEY );
        $error   = get_option( 'cc_updater_last_error', '' );
        if ( is_array( $release ) && ! empty( $release['version'] ) ) {
            $newer = version_compare( $release['version'], CC_VERSION, '>' );
            $msg   = $newer
                ? sprintf( 'Custom Checkout: có phiên bản mới %s (đang dùng %s). Bấm "Cập nhật ngay" bên dưới.', $release['version'], CC_VERSION )
                : sprintf( 'Custom Checkout: đang dùng bản mới nhất (%s).', CC_VERSION );
            echo '<div class="notice notice-' . ( $newer ? 'warning' : 'success' ) . ' is-dismissible"><p>' . esc_html( $msg ) . '</p></div>';
        } else {
            $msg = 'Custom Checkout: không đọc được bản phát hành trên GitHub';
            $msg .= $error ? ' (lỗi ' . $error . ').' : '.';
            $msg .= ' Nếu repo để riêng tư, hãy nhập GitHub token ở Cài đặt → Custom Checkout cập nhật.';
            echo '<div class="notice notice-error is-dismissible"><p>' . esc_html( $msg ) . '</p></div>';
        }
    }

    public function add_settings_page() {
        add_options_page(
            'Custom Checkout cập nhật',
            'Custom Checkout cập nhật',
            'manage_options',
            'cc-updater',
            array( $this, 'render_settings_page' )
        );
    }

    public function render_settings_page() {
        $has_token = (bool) $this->token();
        $from_cfg  = defined( 'CC_GITHUB_TOKEN' ) && CC_GITHUB_TOKEN;
        $check_url = wp_nonce_url( admin_url( 'admin-post.php?action=cc_check_update' ), 'cc_check_update' );
        $release   = get_site_transient( self::CACHE_KEY );
        ?>
        <div class="wrap">
            <h1>Custom Checkout – Cập nhật từ GitHub</h1>
            <p>Phiên bản đang dùng: <strong><?php echo esc_html( CC_VERSION ); ?></strong>
            <?php if ( is_array( $release ) && ! empty( $release['version'] ) ) : ?>
                · Bản mới nhất trên GitHub: <strong><?php echo esc_html( $release['version'] ); ?></strong>
            <?php endif; ?>
            </p>
            <p><a class="button button-secondary" href="<?php echo esc_url( $check_url ); ?>">Kiểm tra cập nhật ngay</a></p>

            <form method="post" action="options.php">
                <?php settings_fields( 'cc_updater_group' ); ?>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="cc_github_repo">Repo GitHub</label></th>
                        <td>
                            <input type="text" class="regular-text" id="cc_github_repo" name="<?php echo esc_attr( self::REPO_OPTION ); ?>"
                                   value="<?php echo esc_attr( get_option( self::REPO_OPTION, '' ) ); ?>"
                                   placeholder="<?php echo esc_attr( self::REPO ); ?>">
                            <p class="description">Để trống để dùng mặc định <code><?php echo esc_html( self::REPO ); ?></code>.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cc_github_token">GitHub token</label></th>
                        <td>
                            <?php if ( $from_cfg ) : ?>
                                <p>Đang dùng token khai báo trong <code>wp-config.php</code>.</p>
                            <?php else : ?>
                                <input type="password" class="regular-text" id="cc_github_token" autocomplete="new-password"
                                       name="<?php echo esc_attr( self::TOKEN_OPTION ); ?>" value=""
                                       placeholder="<?php echo $has_token ? esc_attr( 'Đã lưu – để trống nếu không đổi' ) : 'github_pat_...'; ?>">
                                <p class="description">
                                    Chỉ cần khi repo để <strong>riêng tư</strong>. Tạo Fine-grained token chỉ cho repo này với quyền
                                    <em>Contents: Read-only</em>. Nhập <code>-</code> để xoá token đã lưu.
                                </p>
                            <?php endif; ?>
                        </td>
                    </tr>
                </table>
                <?php submit_button( 'Lưu' ); ?>
            </form>
        </div>
        <?php
    }
}
