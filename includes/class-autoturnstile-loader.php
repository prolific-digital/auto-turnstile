<?php
/**
 * AutoTurnstile Loader Class
 *
 * Handles plugin initialization and dependency checks
 *
 * @package AutoTurnstile
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class AutoTurnstile_Loader {

    /**
     * @var AutoTurnstile_Admin
     */
    private $admin;

    public function init() {
        if ( ! $this->check_dependencies() ) {
            add_action( 'admin_notices', array( $this, 'dependency_notice' ) );
            return;
        }

        $this->admin = new AutoTurnstile_Admin();

        AutoTurnstile_Logger::log( 'Plugin initialized', 'info' );
    }

    private function check_dependencies() {
        return class_exists( 'GFAPI' );
    }

    public function dependency_notice() {
        if ( ! current_user_can( 'activate_plugins' ) ) {
            return;
        }
        ?>
        <div class="notice notice-error">
            <p>
                <strong><?php esc_html_e( 'AutoTurnstile', 'autoturnstile' ); ?>:</strong>
                <?php esc_html_e( 'This plugin requires Gravity Forms to be installed and activated.', 'autoturnstile' ); ?>
            </p>
        </div>
        <?php
    }
}
