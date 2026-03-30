<?php
/**
 * AutoTurnstile Field Class
 *
 * Custom Gravity Forms field for Cloudflare Turnstile
 *
 * @package AutoTurnstile
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class GF_Field_CF_Turnstile extends GF_Field {

    public $type = 'cf_turnstile';

    public function __construct( $data = array() ) {
        parent::__construct( $data );
        $this->labelPlacement = 'hidden_label';
    }

    /**
     * @return string
     */
    public function get_form_editor_field_title() {
        return esc_attr__( 'Turnstile', 'autoturnstile' );
    }

    /**
     * @return array
     */
    public function get_form_editor_button() {
        return array(
            'group' => 'advanced_fields',
            'text'  => $this->get_form_editor_field_title(),
        );
    }

    /**
     * Render the field on the front end
     *
     * @param array      $form
     * @param string     $value
     * @param null|array $entry
     * @return string
     */
    public function get_field_input( $form, $value = '', $entry = null ) {
        $site_key   = get_option( 'autoturnstile_site_key', '' );
        $appearance = get_option( 'autoturnstile_appearance', 'auto' );

        if ( empty( $site_key ) ) {
            if ( GFCommon::is_form_editor() ) {
                return '<p style="color:#c00;">' . esc_html__( 'Turnstile site key not configured.', 'autoturnstile' ) . '</p>';
            }
            return '';
        }

        $field_id = 'cf_turnstile_' . $this->id . '_' . $form['id'];

        // Hidden input to hold the token for GF validation
        $hidden_input = sprintf(
            '<input type="hidden" name="cf-turnstile-response-%d" id="%s-response" value="">',
            $this->id,
            esc_attr( $field_id )
        );

        $widget = sprintf(
            '<div class="cf-turnstile" data-sitekey="%s" data-appearance="%s" data-callback="autoturnstileCallback_%s" id="%s"></div>',
            esc_attr( $site_key ),
            esc_attr( $appearance ),
            esc_attr( $field_id ),
            esc_attr( $field_id )
        );

        // Inline callback to populate the hidden input on token issue
        $callback = sprintf(
            '<script>function autoturnstileCallback_%s(token){document.getElementById("%s-response").value=token;}</script>',
            esc_js( $field_id ),
            esc_js( $field_id )
        );

        return $hidden_input . $widget . $callback;
    }

    /**
     * Validate the Turnstile token server-side
     *
     * @param mixed $value
     * @param array $form
     */
    public function validate( $value, $form ) {
        $secret_key = get_option( 'autoturnstile_secret_key', '' );

        if ( empty( $secret_key ) ) {
            return; // No secret key configured — skip validation
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $token = isset( $_POST[ 'cf-turnstile-response-' . $this->id ] )
            ? sanitize_text_field( wp_unslash( $_POST[ 'cf-turnstile-response-' . $this->id ] ) )
            : '';

        if ( empty( $token ) ) {
            $this->failed_validation  = true;
            $this->validation_message = esc_html__( 'Please complete the security challenge.', 'autoturnstile' );
            return;
        }

        $response = wp_remote_post(
            'https://challenges.cloudflare.com/turnstile/v0/siteverify',
            array(
                'body' => array(
                    'secret'   => $secret_key,
                    'response' => $token,
                    'remoteip' => isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '',
                ),
            )
        );

        if ( is_wp_error( $response ) ) {
            $this->failed_validation  = true;
            $this->validation_message = esc_html__( 'Security challenge could not be verified. Please try again.', 'autoturnstile' );
            return;
        }

        $body = json_decode( wp_remote_retrieve_body( $response ), true );

        if ( empty( $body['success'] ) ) {
            $this->failed_validation  = true;
            $this->validation_message = esc_html__( 'Security challenge failed. Please try again.', 'autoturnstile' );
        }
    }

    /**
     * @return bool
     */
    public function is_conditional_logic_supported() {
        return false;
    }
}

// Register the field type with Gravity Forms
add_action( 'gform_loaded', function() {
    if ( class_exists( 'GF_Fields' ) ) {
        GF_Fields::register( new GF_Field_CF_Turnstile() );
    }
}, 5 );

// Enqueue Turnstile JS on pages that have a form containing a cf_turnstile field
add_filter( 'gform_enqueue_scripts', function( $form ) {
    if ( ! is_admin() ) {
        foreach ( $form['fields'] as $field ) {
            if ( 'cf_turnstile' === $field->type ) {
                wp_enqueue_script(
                    'cf-turnstile',
                    'https://challenges.cloudflare.com/turnstile/v0/api.js',
                    array(),
                    null, // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
                    true
                );
                break;
            }
        }
    }
} );
