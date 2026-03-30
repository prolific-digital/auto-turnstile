<?php
/**
 * AutoTurnstile Form Handler Class
 *
 * Handles Turnstile detection and addition logic for Gravity Forms
 *
 * @package AutoTurnstile
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class AutoTurnstile_Form_Handler {

    /**
     * Get all Gravity Forms with their Turnstile status
     *
     * @return array
     */
    public static function get_all_forms_with_status() {
        if ( ! class_exists( 'GFAPI' ) ) {
            return array();
        }

        $forms              = GFAPI::get_forms();
        $forms_with_status  = array();

        foreach ( $forms as $form ) {
            $forms_with_status[] = array(
                'id'              => $form['id'],
                'title'           => $form['title'],
                'entry_count'     => self::get_form_entry_count( $form['id'] ),
                'has_turnstile'   => self::form_has_turnstile( $form ),
                'is_active'       => isset( $form['is_active'] ) ? $form['is_active'] : true,
            );
        }

        return $forms_with_status;
    }

    /**
     * Check if a form already has a Turnstile field
     *
     * @param array $form
     * @return bool
     */
    public static function form_has_turnstile( $form ) {
        if ( empty( $form['fields'] ) || ! is_array( $form['fields'] ) ) {
            return false;
        }

        foreach ( $form['fields'] as $field ) {
            if ( isset( $field->type ) && 'cf_turnstile' === $field->type ) {
                return true;
            }
            if ( is_array( $field ) && isset( $field['type'] ) && 'cf_turnstile' === $field['type'] ) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param int $form_id
     * @return int
     */
    private static function get_form_entry_count( $form_id ) {
        if ( ! class_exists( 'GFAPI' ) ) {
            return 0;
        }

        return GFAPI::count_entries( $form_id, array( 'status' => 'active' ) );
    }

    /**
     * Add a Turnstile field to a form
     *
     * @param int    $form_id
     * @param string $appearance  light|dark|auto
     * @return array
     */
    public static function add_turnstile_to_form( $form_id, $appearance = 'auto' ) {
        if ( ! class_exists( 'GFAPI' ) || ! class_exists( 'GF_Fields' ) ) {
            $error = 'Gravity Forms is not available';
            AutoTurnstile_Logger::log( $error, 'error', array( 'form_id' => $form_id ) );
            return array( 'success' => false, 'message' => $error );
        }

        $site_key = get_option( 'autoturnstile_site_key', '' );
        if ( empty( $site_key ) ) {
            $error = 'Turnstile site key is not configured';
            AutoTurnstile_Logger::log( $error, 'error', array( 'form_id' => $form_id ) );
            return array( 'success' => false, 'message' => $error );
        }

        $form = GFAPI::get_form( $form_id );

        if ( ! $form ) {
            $error = sprintf( 'Form ID %d not found', $form_id );
            AutoTurnstile_Logger::log( $error, 'error', array( 'form_id' => $form_id ) );
            return array( 'success' => false, 'message' => $error );
        }

        if ( self::form_has_turnstile( $form ) ) {
            $message = sprintf( 'Form "%s" (ID: %d) already has Turnstile - skipped', $form['title'], $form_id );
            AutoTurnstile_Logger::log( $message, 'skipped', array( 'form_id' => $form_id, 'form_title' => $form['title'] ) );
            return array( 'success' => true, 'message' => $message, 'skipped' => true );
        }

        // Determine last page number
        $last_page = 1;
        if ( ! empty( $form['fields'] ) ) {
            foreach ( $form['fields'] as $field ) {
                $page_number = isset( $field->pageNumber ) ? $field->pageNumber : 1;
                if ( is_array( $field ) && isset( $field['pageNumber'] ) ) {
                    $page_number = $field['pageNumber'];
                }
                if ( $page_number > $last_page ) {
                    $last_page = $page_number;
                }
            }
        }

        // Sanitize appearance
        $appearance = in_array( $appearance, array( 'light', 'dark', 'auto' ), true ) ? $appearance : 'auto';

        $next_field_id = GFFormsModel::get_next_field_id( $form['fields'] );

        $turnstile_field = GF_Fields::create( array(
            'type'           => 'cf_turnstile',
            'id'             => $next_field_id,
            'label'          => 'Turnstile',
            'labelPlacement' => 'hidden_label',
            'appearance'     => $appearance,
            'pageNumber'     => $last_page,
        ) );

        $form['fields'][] = $turnstile_field;

        $result = GFAPI::update_form( $form );

        if ( is_wp_error( $result ) ) {
            $error = sprintf( 'Failed to update form "%s" (ID: %d): %s', $form['title'], $form_id, $result->get_error_message() );
            AutoTurnstile_Logger::log( $error, 'error', array( 'form_id' => $form_id, 'form_title' => $form['title'] ) );
            return array( 'success' => false, 'message' => $error );
        }

        $message = sprintf( 'Turnstile added to form "%s" (ID: %d)', $form['title'], $form_id );
        AutoTurnstile_Logger::log( $message, 'success', array( 'form_id' => $form_id, 'form_title' => $form['title'] ) );

        return array( 'success' => true, 'message' => $message );
    }

    /**
     * Bulk add Turnstile to multiple forms
     *
     * @param array  $form_ids
     * @param string $appearance
     * @return array
     */
    public static function bulk_add_turnstile( $form_ids, $appearance = 'auto' ) {
        $results = array(
            'success' => 0,
            'skipped' => 0,
            'errors'  => 0,
            'details' => array(),
        );

        foreach ( $form_ids as $form_id ) {
            $form_id = absint( $form_id );
            if ( $form_id < 1 ) {
                continue;
            }

            $result             = self::add_turnstile_to_form( $form_id, $appearance );
            $results['details'][] = $result;

            if ( $result['success'] ) {
                if ( ! empty( $result['skipped'] ) ) {
                    $results['skipped']++;
                } else {
                    $results['success']++;
                }
            } else {
                $results['errors']++;
            }
        }

        return $results;
    }
}
