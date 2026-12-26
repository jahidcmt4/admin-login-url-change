<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * "Our Plugins" submenu: lists our other free plugins on WordPress.org.
 *
 * Nothing is requested from WordPress.org until the user clicks a button.
 */
class ALUC_Plugins_Page {

    const PAGE = 'admin-login-url-change-plugins';

    private $hook = '';

    public static function init() {
        $self = new self();

        add_action( 'admin_menu', array( $self, 'add_page' ), 11 );
        add_action( 'admin_enqueue_scripts', array( $self, 'enqueue' ) );
        add_action( 'admin_head', array( $self, 'suppress_admin_notices' ) );
    }

    public function add_page() {
        $title      = __( 'Our Plugins', 'admin-login-url-change' );
        $this->hook = add_submenu_page( 'admin-login-url-change', $title, $title, 'manage_options', self::PAGE, array( $this, 'render' ) );
    }

    private function is_our_page() {
        $screen = get_current_screen();

        return $screen && $this->hook && $this->hook === $screen->id;
    }

    public function enqueue() {
        if ( $this->is_our_page() ) {
            wp_enqueue_style( 'admin-login-url-change-css', ALUC_PLUGIN_URL . 'assets/css/style.css', array(), ALUC_Plugin::VERSION );
        }
    }

    public function suppress_admin_notices() {
        if ( $this->is_our_page() ) {
            remove_all_actions( 'admin_notices' );
            remove_all_actions( 'all_admin_notices' );
        }
    }

    /**
     * Our plugins, keyed by WordPress.org slug.
     */
    private function get_plugins_list() {
        return array(
            'bookelvia' => array(
                'name' => 'Bookelvia',
                'text' => __( 'Online booking for appointments, services and events, with staff schedules, time slots and event tickets.', 'admin-login-url-change' ),
                'icon' => 'bookelvia.png',
            ),
            'disabled-source-disabled-right-click-and-content-protection' => array(
                'name' => 'Disabled Source, Disabled Right Click and Content Protection',
                'text' => __( 'Discourage visitors from copying your content by disabling right click, view source and developer shortcuts.', 'admin-login-url-change' ),
                'icon' => 'disabled-source.jpg',
            ),
            'twinpost' => array(
                'name' => 'Twinpost',
                'text' => __( 'Duplicate posts, pages and custom post types in one click, in bulk, or right from the editor.', 'admin-login-url-change' ),
                'icon' => 'twinpost.png',
            ),
            'lazy-load-images-and-background-images' => array(
                'name' => 'Lazy load images and background images',
                'text' => __( 'Lazy load images, CSS background images and iframes. Lightweight, no jQuery.', 'admin-login-url-change' ),
                'icon' => 'lazy-load.png',
            ),
            'html-tag-and-class-replace' => array(
                'name' => 'HTML Tag and Class Replace',
                'text' => __( 'Replace HTML tags and CSS classes on your website without editing theme or plugin files.', 'admin-login-url-change' ),
                'icon' => 'html-tag.jpg',
            ),
            'notifex-order-alerts-upsells-for-woocommerce' => array(
                'name' => 'Notifex Order Alerts & Upsells for WooCommerce',
                'text' => __( 'Get WooCommerce order notifications in Slack, Telegram, Google Sheets and more, plus cart and checkout upsells.', 'admin-login-url-change' ),
                'icon' => 'notifex.jpg',
                'woo'  => true,
            ),
            'assisthub-checkout-failure-monitor' => array(
                'name' => 'Assisthub Checkout Failure Monitor',
                'text' => __( 'Track failed WooCommerce orders, payment and checkout errors, and get an alert when problems spike.', 'admin-login-url-change' ),
                'icon' => 'checkout-failure-monitor.png',
                'woo'  => true,
            ),
        );
    }

    /**
     * Print the status or Install button that fits the plugin's state on this site.
     *
     * @param string $slug      WordPress.org slug.
     * @param string $name      Plugin name.
     * @param string $file      Main plugin file, or an empty string if not installed.
     * @param bool   $needs_woo Whether WooCommerce is required but not active.
     */
    private function render_button( $slug, $name, $file, $needs_woo ) {
        if ( $file && is_plugin_active( $file ) ) {
            echo '<span class="aluc-plugin-active">' . esc_html__( 'Active', 'admin-login-url-change' ) . '</span>';
            return;
        }

        if ( $file ) {
            echo '<span class="aluc-plugin-note">' . esc_html__( 'Installed', 'admin-login-url-change' ) . '</span>';
            return;
        }

        if ( $needs_woo ) {
            echo '<span class="aluc-plugin-note">' . esc_html__( 'Requires WooCommerce', 'admin-login-url-change' ) . '</span>';
            return;
        }

        if ( current_user_can( 'install_plugins' ) ) {
            $url = wp_nonce_url( self_admin_url( 'update.php?action=install-plugin&plugin=' . $slug ), 'install-plugin_' . $slug );
            /* translators: %s: plugin name. */
            $label = sprintf( __( 'Install %s', 'admin-login-url-change' ), $name );
            echo '<a class="aluc-btn aluc-btn-primary" href="' . esc_url( $url ) . '" aria-label="' . esc_attr( $label ) . '">' . esc_html__( 'Install', 'admin-login-url-change' ) . '</a>';
        }
    }

    public function render() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Sorry, you are not allowed to access this page.', 'admin-login-url-change' ) );
        }

        // Map installed plugin folders to their main file.
        $installed = array();
        foreach ( array_keys( get_plugins() ) as $file ) {
            $installed[ dirname( $file ) ] = $file;
        }
        $has_woo = class_exists( 'WooCommerce' );
        ?>
        <div class="wrap" id="aluc-settings-wrap">
            <div class="aluc-page-header">
                <div>
                    <h1><?php esc_html_e( 'Our Plugins', 'admin-login-url-change' ); ?></h1>
                    <p class="aluc-plugins-intro"><?php esc_html_e( 'More free plugins from the maker of Admin Login URL Change.', 'admin-login-url-change' ); ?></p>
                </div>
            </div>

            <div class="aluc-plugins-grid">
                <?php foreach ( $this->get_plugins_list() as $slug => $plugin ) : ?>
                    <div class="aluc-card aluc-plugin-card">
                        <div class="aluc-plugin-head">
                            <img src="<?php echo esc_url( ALUC_PLUGIN_URL . 'assets/images/plugins/' . $plugin['icon'] ); ?>" width="56" height="56" alt="">
                            <h2><?php echo esc_html( $plugin['name'] ); ?></h2>
                        </div>
                        <p><?php echo esc_html( $plugin['text'] ); ?></p>
                        <div class="aluc-plugin-actions">
                            <?php $this->render_button( $slug, $plugin['name'], isset( $installed[ $slug ] ) ? $installed[ $slug ] : '', ! empty( $plugin['woo'] ) && ! $has_woo ); ?>
                            <?php /* translators: %s: plugin name. */ ?>
                            <a class="aluc-plugin-details" href="<?php echo esc_url( 'https://wordpress.org/plugins/' . $slug . '/' ); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr( sprintf( __( 'View details of %s (opens in a new tab)', 'admin-login-url-change' ), $plugin['name'] ) ); ?>"><?php esc_html_e( 'View details', 'admin-login-url-change' ); ?></a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
    }
}
