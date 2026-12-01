<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

spl_autoload_register( function ( $class ) {

    $namespace = 'SilvercoverSmsStock\\';

    if ( strpos( $class, $namespace ) !== 0 ) {
        return;
    }

    $relative_class = substr( $class, strlen( $namespace ) );

    // Namespace to directory mapping
    $map = array(
        'Admin\\'      => 'includes/admin/',
        'Frontend\\'   => 'includes/frontend/',
        'Interfaces\\' => 'includes/interfaces/',
        'Channels\\'   => 'includes/channels/',
        'SmsDrivers\\' => 'includes/sms-drivers/',
        'Lib\\'        => 'lib/kavenegar/',
    );

    $directory  = 'includes/';
    $class_name = $relative_class;

    foreach ( $map as $ns_prefix => $dir ) {
        if ( strpos( $relative_class, $ns_prefix ) === 0 ) {
            $class_name = substr( $relative_class, strlen( $ns_prefix ) );
            $directory  = $dir;
            break;
        }
    }

    // Convert CamelCase to kebab-case
    $file_name = strtolower( preg_replace( '/([a-z0-9])([A-Z])/', '$1-$2', $class_name ) );

    // Determine prefix: interface or class
    if ( strpos( $class_name, 'Interface' ) !== false && strpos( $directory, 'interfaces' ) !== false ) {
        $file_name = 'interface-' . str_replace( '-interface', '', $file_name );
    } else {
        $file_name = 'class-' . $file_name;
    }

    $file = SILVERCOVER_SMS_STOCK_PATH . $directory . $file_name . '.php';

    if ( file_exists( $file ) ) {
        require_once $file;
        return;
    }

    // Fallback: manual class-to-file map for edge cases
    $fallback_map = array(
        'SilvercoverSmsStock\\Frontend\\MyAccount' => 'includes/frontend/class-my-account.php',
        'SilvercoverSmsStock\\Admin\\StatsPage'    => 'includes/admin/class-stats-page.php',
    );

    $full_class = $namespace . $relative_class;
    // Reconstruct with original namespace prefix
    foreach ( $map as $ns_prefix => $dir ) {
        if ( strpos( $relative_class, $ns_prefix ) === 0 ) {
            $full_class = $namespace . $relative_class;
            break;
        }
    }

    if ( isset( $fallback_map[ $class ] ) ) {
        $fallback_file = SILVERCOVER_SMS_STOCK_PATH . $fallback_map[ $class ];
        if ( file_exists( $fallback_file ) ) {
            require_once $fallback_file;
        }
    }
});
