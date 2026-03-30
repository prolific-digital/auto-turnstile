<?php
/**
 * AutoTurnstile Admin Class
 *
 * Handles admin page and AJAX handlers
 *
 * @package AutoTurnstile
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class AutoTurnstile_Admin {

    public function __construct() {
        add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );

        add_action( 'wp_ajax_autoturnstile_save_settings',  array( $this, 'ajax_save_settings' ) );
        add_action( 'wp_ajax_autoturnstile_get_forms',      array( $this, 'ajax_get_forms' ) );
        add_action( 'wp_ajax_autoturnstile_add_turnstile',  array( $this, 'ajax_add_turnstile' ) );
        add_action( 'wp_ajax_autoturnstile_bulk_add',       array( $this, 'ajax_bulk_add' ) );
        add_action( 'wp_ajax_autoturnstile_clear_logs',     array( $this, 'ajax_clear_logs' ) );
    }

    public function add_settings_page() {
        add_options_page(
            __( 'AutoTurnstile Settings', 'autoturnstile' ),
            __( 'AutoTurnstile', 'autoturnstile' ),
            'manage_options',
            'autoturnstile',
            array( $this, 'render_settings_page' )
        );
    }

    /**
     * @param string $hook
     */
    public function enqueue_assets( $hook ) {
        if ( 'settings_page_autoturnstile' !== $hook ) {
            return;
        }

        wp_enqueue_style(
            'autoturnstile-admin',
            AUTOTURNSTILE_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            AUTOTURNSTILE_VERSION
        );

        wp_enqueue_script(
            'autoturnstile-admin',
            AUTOTURNSTILE_PLUGIN_URL . 'assets/js/admin.js',
            array( 'jquery' ),
            AUTOTURNSTILE_VERSION,
            true
        );

        wp_localize_script( 'autoturnstile-admin', 'autoturnstileAdmin', array(
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'autoturnstile_nonce' ),
            'strings' => array(
                'confirmBulk'     => __( 'Add Turnstile to the selected forms?', 'autoturnstile' ),
                'confirmSingle'   => __( 'Add Turnstile to this form?', 'autoturnstile' ),
                'processing'      => __( 'Processing...', 'autoturnstile' ),
                'error'           => __( 'An error occurred.', 'autoturnstile' ),
                'noFormsSelected' => __( 'Please select at least one form.', 'autoturnstile' ),
                'selectAction'    => __( 'Please select an action.', 'autoturnstile' ),
                'saved'           => __( 'Settings saved.', 'autoturnstile' ),
            ),
        ) );
    }

    public function render_settings_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $forms      = AutoTurnstile_Form_Handler::get_all_forms_with_status();
        $stats      = AutoTurnstile_Logger::get_stats();
        $logs       = AutoTurnstile_Logger::get_recent_logs( 20 );
        $site_key   = get_option( 'autoturnstile_site_key', '' );
        $secret_key = get_option( 'autoturnstile_secret_key', '' );
        $appearance = get_option( 'autoturnstile_appearance', 'auto' );
        ?>
        <div class="wrap autoturnstile-wrap">
            <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

            <nav class="nav-tab-wrapper autoturnstile-tabs">
                <a href="#settings" class="nav-tab nav-tab-active" data-tab="settings"><?php esc_html_e( 'Settings', 'autoturnstile' ); ?></a>
                <a href="#forms" class="nav-tab" data-tab="forms"><?php esc_html_e( 'Forms', 'autoturnstile' ); ?></a>
                <a href="#results" class="nav-tab" data-tab="results"><?php esc_html_e( 'Results', 'autoturnstile' ); ?></a>
            </nav>

            <div class="autoturnstile-tab-content">

                <!-- Settings Tab -->
                <div id="settings-tab" class="tab-pane active">
                    <form id="autoturnstile-settings-form">
                        <table class="form-table">
                            <tr>
                                <th scope="row"><label for="autoturnstile-site-key"><?php esc_html_e( 'Site Key', 'autoturnstile' ); ?></label></th>
                                <td>
                                    <input type="text" id="autoturnstile-site-key" name="site_key" value="<?php echo esc_attr( $site_key ); ?>" class="regular-text" />
                                    <p class="description"><?php esc_html_e( 'Your Cloudflare Turnstile site key.', 'autoturnstile' ); ?></p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><label for="autoturnstile-secret-key"><?php esc_html_e( 'Secret Key', 'autoturnstile' ); ?></label></th>
                                <td>
                                    <input type="password" id="autoturnstile-secret-key" name="secret_key" value="<?php echo esc_attr( $secret_key ); ?>" class="regular-text" />
                                    <p class="description"><?php esc_html_e( 'Your Cloudflare Turnstile secret key (used for server-side verification).', 'autoturnstile' ); ?></p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><label for="autoturnstile-appearance"><?php esc_html_e( 'Appearance', 'autoturnstile' ); ?></label></th>
                                <td>
                                    <select id="autoturnstile-appearance" name="appearance">
                                        <option value="auto"  <?php selected( $appearance, 'auto' ); ?>><?php esc_html_e( 'Auto', 'autoturnstile' ); ?></option>
                                        <option value="light" <?php selected( $appearance, 'light' ); ?>><?php esc_html_e( 'Light', 'autoturnstile' ); ?></option>
                                        <option value="dark"  <?php selected( $appearance, 'dark' ); ?>><?php esc_html_e( 'Dark', 'autoturnstile' ); ?></option>
                                    </select>
                                </td>
                            </tr>
                        </table>
                        <p class="submit">
                            <button type="submit" id="save-settings" class="button button-primary"><?php esc_html_e( 'Save Settings', 'autoturnstile' ); ?></button>
                        </p>
                    </form>
                </div>

                <!-- Forms Tab -->
                <div id="forms-tab" class="tab-pane">
                    <?php if ( ! class_exists( 'GFAPI' ) ) : ?>
                        <div class="notice notice-error inline">
                            <p><?php esc_html_e( 'Gravity Forms is not active. Please activate Gravity Forms to use this plugin.', 'autoturnstile' ); ?></p>
                        </div>
                    <?php elseif ( empty( $site_key ) ) : ?>
                        <div class="notice notice-warning inline">
                            <p><?php esc_html_e( 'Please configure your Turnstile site key in the Settings tab before adding Turnstile to forms.', 'autoturnstile' ); ?></p>
                        </div>
                    <?php else : ?>
                        <div class="autoturnstile-controls">
                            <div class="bulk-actions">
                                <select id="bulk-action-selector">
                                    <option value=""><?php esc_html_e( 'Bulk Actions', 'autoturnstile' ); ?></option>
                                    <option value="add_turnstile"><?php esc_html_e( 'Add Turnstile', 'autoturnstile' ); ?></option>
                                </select>
                                <button type="button" id="do-bulk-action" class="button"><?php esc_html_e( 'Apply', 'autoturnstile' ); ?></button>
                                <button type="button" id="refresh-forms" class="button"><?php esc_html_e( 'Refresh', 'autoturnstile' ); ?></button>
                            </div>
                        </div>

                        <table class="wp-list-table widefat fixed striped autoturnstile-forms-table">
                            <thead>
                                <tr>
                                    <td class="manage-column column-cb check-column">
                                        <input type="checkbox" id="select-all-forms" />
                                    </td>
                                    <th class="manage-column column-id"><?php esc_html_e( 'ID', 'autoturnstile' ); ?></th>
                                    <th class="manage-column column-title"><?php esc_html_e( 'Form Title', 'autoturnstile' ); ?></th>
                                    <th class="manage-column column-entries"><?php esc_html_e( 'Entries', 'autoturnstile' ); ?></th>
                                    <th class="manage-column column-status"><?php esc_html_e( 'Turnstile Status', 'autoturnstile' ); ?></th>
                                    <th class="manage-column column-actions"><?php esc_html_e( 'Actions', 'autoturnstile' ); ?></th>
                                </tr>
                            </thead>
                            <tbody id="forms-list">
                                <?php $this->render_forms_rows( $forms ); ?>
                            </tbody>
                        </table>

                        <?php if ( empty( $forms ) ) : ?>
                            <p class="no-forms-message"><?php esc_html_e( 'No Gravity Forms found.', 'autoturnstile' ); ?></p>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>

                <!-- Results Tab -->
                <div id="results-tab" class="tab-pane">
                    <div class="autoturnstile-stats">
                        <div class="stat-card stat-success">
                            <span class="stat-number"><?php echo esc_html( $stats['success'] ); ?></span>
                            <span class="stat-label"><?php esc_html_e( 'Successful', 'autoturnstile' ); ?></span>
                        </div>
                        <div class="stat-card stat-skipped">
                            <span class="stat-number"><?php echo esc_html( $stats['skipped'] ); ?></span>
                            <span class="stat-label"><?php esc_html_e( 'Skipped', 'autoturnstile' ); ?></span>
                        </div>
                        <div class="stat-card stat-error">
                            <span class="stat-number"><?php echo esc_html( $stats['error'] ); ?></span>
                            <span class="stat-label"><?php esc_html_e( 'Errors', 'autoturnstile' ); ?></span>
                        </div>
                    </div>

                    <?php if ( ! empty( $stats['last_activity'] ) ) : ?>
                        <p class="last-activity">
                            <?php printf( esc_html__( 'Last activity: %s', 'autoturnstile' ), esc_html( $stats['last_activity'] ) ); ?>
                        </p>
                    <?php endif; ?>

                    <div class="autoturnstile-logs">
                        <h3>
                            <?php esc_html_e( 'Activity Log', 'autoturnstile' ); ?>
                            <button type="button" id="clear-logs" class="button button-small"><?php esc_html_e( 'Clear Logs', 'autoturnstile' ); ?></button>
                        </h3>
                        <table class="wp-list-table widefat fixed striped">
                            <thead>
                                <tr>
                                    <th class="column-timestamp"><?php esc_html_e( 'Time', 'autoturnstile' ); ?></th>
                                    <th class="column-type"><?php esc_html_e( 'Type', 'autoturnstile' ); ?></th>
                                    <th class="column-message"><?php esc_html_e( 'Message', 'autoturnstile' ); ?></th>
                                </tr>
                            </thead>
                            <tbody id="activity-log">
                                <?php $this->render_log_rows( $logs ); ?>
                            </tbody>
                        </table>

                        <?php if ( empty( $logs ) ) : ?>
                            <p class="no-logs-message"><?php esc_html_e( 'No activity logged yet.', 'autoturnstile' ); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div id="autoturnstile-progress" class="autoturnstile-progress" style="display:none;">
                <div class="progress-bar"><div class="progress-fill"></div></div>
                <p class="progress-text"></p>
            </div>
        </div>
        <?php
    }

    /**
     * @param array $forms
     */
    private function render_forms_rows( $forms ) {
        if ( empty( $forms ) ) {
            return;
        }

        foreach ( $forms as $form ) {
            $has      = $form['has_turnstile'];
            $disabled = $has ? 'disabled' : '';
            $row_class = $has ? 'has-turnstile' : 'no-turnstile';
            ?>
            <tr class="<?php echo esc_attr( $row_class ); ?>" data-form-id="<?php echo esc_attr( $form['id'] ); ?>">
                <th scope="row" class="check-column">
                    <input type="checkbox" class="form-checkbox" value="<?php echo esc_attr( $form['id'] ); ?>" <?php echo esc_attr( $disabled ); ?> />
                </th>
                <td class="column-id"><?php echo esc_html( $form['id'] ); ?></td>
                <td class="column-title">
                    <strong><?php echo esc_html( $form['title'] ); ?></strong>
                    <?php if ( ! $form['is_active'] ) : ?>
                        <span class="form-inactive">(<?php esc_html_e( 'Inactive', 'autoturnstile' ); ?>)</span>
                    <?php endif; ?>
                </td>
                <td class="column-entries"><?php echo esc_html( $form['entry_count'] ); ?></td>
                <td class="column-status">
                    <?php if ( $has ) : ?>
                        <span class="status-badge status-has-captcha"><?php esc_html_e( 'Has Turnstile', 'autoturnstile' ); ?></span>
                    <?php else : ?>
                        <span class="status-badge status-no-captcha"><?php esc_html_e( 'Missing Turnstile', 'autoturnstile' ); ?></span>
                    <?php endif; ?>
                </td>
                <td class="column-actions">
                    <?php if ( ! $has ) : ?>
                        <button type="button" class="button button-small add-turnstile-single" data-form-id="<?php echo esc_attr( $form['id'] ); ?>">
                            <?php esc_html_e( 'Add Turnstile', 'autoturnstile' ); ?>
                        </button>
                    <?php else : ?>
                        <span class="already-protected"><?php esc_html_e( 'Protected', 'autoturnstile' ); ?></span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php
        }
    }

    /**
     * @param array $logs
     */
    private function render_log_rows( $logs ) {
        if ( empty( $logs ) ) {
            return;
        }

        foreach ( $logs as $log ) {
            ?>
            <tr class="log-<?php echo esc_attr( $log['type'] ); ?>">
                <td class="column-timestamp"><?php echo esc_html( $log['timestamp'] ); ?></td>
                <td class="column-type">
                    <span class="log-type-badge log-type-<?php echo esc_attr( $log['type'] ); ?>">
                        <?php echo esc_html( ucfirst( $log['type'] ) ); ?>
                    </span>
                </td>
                <td class="column-message"><?php echo esc_html( $log['message'] ); ?></td>
            </tr>
            <?php
        }
    }

    // -------------------------------------------------------------------------
    // AJAX handlers
    // -------------------------------------------------------------------------

    public function ajax_save_settings() {
        check_ajax_referer( 'autoturnstile_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'autoturnstile' ) ) );
        }

        $site_key   = isset( $_POST['site_key'] )   ? sanitize_text_field( wp_unslash( $_POST['site_key'] ) )   : '';
        $secret_key = isset( $_POST['secret_key'] ) ? sanitize_text_field( wp_unslash( $_POST['secret_key'] ) ) : '';
        $appearance = isset( $_POST['appearance'] ) ? sanitize_text_field( wp_unslash( $_POST['appearance'] ) ) : 'auto';

        $appearance = in_array( $appearance, array( 'light', 'dark', 'auto' ), true ) ? $appearance : 'auto';

        update_option( 'autoturnstile_site_key',   $site_key );
        update_option( 'autoturnstile_secret_key', $secret_key );
        update_option( 'autoturnstile_appearance', $appearance );

        AutoTurnstile_Logger::log( 'Settings saved', 'info' );

        wp_send_json_success( array( 'message' => __( 'Settings saved.', 'autoturnstile' ) ) );
    }

    public function ajax_get_forms() {
        check_ajax_referer( 'autoturnstile_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'autoturnstile' ) ) );
        }

        $forms = AutoTurnstile_Form_Handler::get_all_forms_with_status();

        ob_start();
        $this->render_forms_rows( $forms );
        $html = ob_get_clean();

        wp_send_json_success( array( 'html' => $html ) );
    }

    public function ajax_add_turnstile() {
        check_ajax_referer( 'autoturnstile_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'autoturnstile' ) ) );
        }

        $form_id    = isset( $_POST['form_id'] )    ? absint( $_POST['form_id'] )                                         : 0;
        $appearance = isset( $_POST['appearance'] ) ? sanitize_text_field( wp_unslash( $_POST['appearance'] ) ) : 'auto';

        if ( $form_id < 1 ) {
            wp_send_json_error( array( 'message' => __( 'Invalid form ID.', 'autoturnstile' ) ) );
        }

        $result = AutoTurnstile_Form_Handler::add_turnstile_to_form( $form_id, $appearance );

        if ( $result['success'] ) {
            wp_send_json_success( $result );
        } else {
            wp_send_json_error( $result );
        }
    }

    public function ajax_bulk_add() {
        check_ajax_referer( 'autoturnstile_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'autoturnstile' ) ) );
        }

        $form_ids   = isset( $_POST['form_ids'] )   ? array_map( 'absint', (array) $_POST['form_ids'] )                  : array();
        $appearance = isset( $_POST['appearance'] ) ? sanitize_text_field( wp_unslash( $_POST['appearance'] ) ) : 'auto';

        if ( empty( $form_ids ) ) {
            wp_send_json_error( array( 'message' => __( 'No forms selected.', 'autoturnstile' ) ) );
        }

        $results = AutoTurnstile_Form_Handler::bulk_add_turnstile( $form_ids, $appearance );
        wp_send_json_success( $results );
    }

    public function ajax_clear_logs() {
        check_ajax_referer( 'autoturnstile_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'autoturnstile' ) ) );
        }

        AutoTurnstile_Logger::clear_logs();
        AutoTurnstile_Logger::reset_stats();

        wp_send_json_success( array( 'message' => __( 'Logs cleared successfully.', 'autoturnstile' ) ) );
    }
}
