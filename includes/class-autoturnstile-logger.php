<?php
/**
 * AutoTurnstile Logger Class
 *
 * Handles logging functionality for the plugin
 *
 * @package AutoTurnstile
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class AutoTurnstile_Logger {

    const LOGS_OPTION      = 'autoturnstile_logs';
    const STATS_OPTION     = 'autoturnstile_stats';
    const MAX_LOG_ENTRIES  = 100;

    /**
     * Log a message
     *
     * @param string $message The log message
     * @param string $type    success, error, info, skipped
     * @param array  $context Additional context data
     */
    public static function log( $message, $type = 'info', $context = array() ) {
        $logs = get_option( self::LOGS_OPTION, array() );

        $entry = array(
            'timestamp' => current_time( 'mysql' ),
            'message'   => sanitize_text_field( $message ),
            'type'      => sanitize_text_field( $type ),
            'context'   => $context,
        );

        array_unshift( $logs, $entry );

        if ( count( $logs ) > self::MAX_LOG_ENTRIES ) {
            $logs = array_slice( $logs, 0, self::MAX_LOG_ENTRIES );
        }

        update_option( self::LOGS_OPTION, $logs );

        if ( defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
            $debug_message = sprintf( '[AutoTurnstile] [%s] %s', strtoupper( $type ), $message );
            if ( ! empty( $context ) ) {
                $debug_message .= ' | Context: ' . wp_json_encode( $context );
            }
            error_log( $debug_message ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
        }

        self::update_stats( $type );
    }

    /**
     * @param string $type
     */
    private static function update_stats( $type ) {
        $stats = self::get_stats();

        if ( isset( $stats[ $type ] ) ) {
            $stats[ $type ]++;
        }

        $stats['last_activity'] = current_time( 'mysql' );
        update_option( self::STATS_OPTION, $stats );
    }

    /**
     * @return array
     */
    public static function get_stats() {
        $defaults = array(
            'success'       => 0,
            'skipped'       => 0,
            'error'         => 0,
            'info'          => 0,
            'last_activity' => '',
        );

        return wp_parse_args( get_option( self::STATS_OPTION, array() ), $defaults );
    }

    /**
     * @param int $limit
     * @return array
     */
    public static function get_recent_logs( $limit = 20 ) {
        return array_slice( get_option( self::LOGS_OPTION, array() ), 0, $limit );
    }

    public static function clear_logs() {
        delete_option( self::LOGS_OPTION );
        self::log( 'Logs cleared', 'info' );
    }

    public static function reset_stats() {
        delete_option( self::STATS_OPTION );
        self::log( 'Statistics reset', 'info' );
    }
}
