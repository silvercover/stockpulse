<?php

namespace SilvercoverSmsStock;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class TemplateLoader {

    /**
     * Locate a template file.
     *
     * Search order:
     * 1. yourtheme/silvercover-sms-stock/{template_name}
     * 2. yourtheme/{template_name}
     * 3. plugin/templates/{template_name}
     *
     * @param string $template_name Template file name (e.g. 'notify-form.php').
     * @param string $template_path Optional. Theme subdirectory to search in. Default 'silvercover-sms-stock/'.
     * @param string $default_path  Optional. Plugin default template path.
     * @return string Full path to the located template file.
     */
    public static function locate( string $template_name, string $template_path = '', string $default_path = '' ): string {
        if ( empty( $template_path ) ) {
            $template_path = self::get_theme_template_path();
        }

        if ( empty( $default_path ) ) {
            $default_path = self::get_plugin_template_path();
        }

        // 1. Look in theme/silvercover-sms-stock/
        $template = locate_template( array(
            trailingslashit( $template_path ) . $template_name,
            $template_name,
        ) );

        // 2. Fallback to plugin templates/
        if ( ! $template ) {
            $template = trailingslashit( $default_path ) . $template_name;
        }

        return apply_filters( 'silvercover_sms_stock_locate_template', $template, $template_name, $template_path );
    }

    /**
     * Load a template with variables.
     *
     * @param string $template_name Template file name.
     * @param array  $args          Variables to pass to the template.
     * @param string $template_path Optional. Theme subdirectory.
     * @param string $default_path  Optional. Plugin default path.
     */
    public static function load( string $template_name, array $args = array(), string $template_path = '', string $default_path = '' ): void {
        $template = self::locate( $template_name, $template_path, $default_path );

        if ( ! file_exists( $template ) ) {
            return;
        }

        // Allow filtering args before template is loaded
        $args = apply_filters( 'silvercover_sms_stock_template_args_' . sanitize_file_name( $template_name ), $args );

        // Extract variables so they are available in the template
        if ( ! empty( $args ) && is_array( $args ) ) {
            extract( $args, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract
        }

        do_action( 'silvercover_sms_stock_before_template_' . sanitize_file_name( $template_name ), $args );

        include $template;

        do_action( 'silvercover_sms_stock_after_template_' . sanitize_file_name( $template_name ), $args );
    }

    /**
     * Get the theme template subdirectory name.
     *
     * @return string Default: 'silvercover-sms-stock'
     */
    public static function get_theme_template_path(): string {
        return apply_filters( 'silvercover_sms_stock_theme_template_path', 'silvercover-sms-stock' );
    }

    /**
     * Get the plugin's default template directory.
     *
     * @return string
     */
    public static function get_plugin_template_path(): string {
        return SILVERCOVER_SMS_STOCK_PATH . 'templates/';
    }

    /**
     * Check if a template is being overridden by the theme.
     *
     * @param string $template_name Template file name.
     * @return bool
     */
    public static function is_overridden( string $template_name ): bool {
        $theme_path = trailingslashit( self::get_theme_template_path() ) . $template_name;
        $found      = locate_template( array( $theme_path, $template_name ) );

        return ! empty( $found );
    }

    /**
     * Get the path of the overridden template (if any).
     *
     * @param string $template_name Template file name.
     * @return string|null Path to overridden template, or null.
     */
    public static function get_override_path( string $template_name ): ?string {
        $theme_path = trailingslashit( self::get_theme_template_path() ) . $template_name;
        $found      = locate_template( array( $theme_path, $template_name ) );

        return ! empty( $found ) ? $found : null;
    }

    /**
     * Get list of all overridable templates and their status.
     *
     * @return array
     */
    public static function get_template_overrides(): array {
        $templates = array(
            'notify-form.php',
        );

        $overrides = array();

        foreach ( $templates as $template ) {
            $plugin_path = trailingslashit( self::get_plugin_template_path() ) . $template;
            $override    = self::get_override_path( $template );

            $overrides[] = array(
                'template'      => $template,
                'plugin_path'   => $plugin_path,
                'override_path' => $override,
                'is_overridden' => ! empty( $override ),
            );
        }

        return $overrides;
    }
}
