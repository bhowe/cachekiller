<?php
// Ensure we're in a WordPress environment
if ( ! defined( 'ABSPATH' ) ) {
    die( 'This script must be run within WordPress.' );
}

// Enable error reporting for debugging
if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
    error_reporting( E_ALL );
    ini_set( 'display_errors', 1 );
}

echo "=== Cache Clear Operation ===\n";

// Check if WordPress functions are available
if ( ! function_exists( 'do_action' ) ) {
    echo "ERROR: WordPress functions not available. Make sure this script is loaded within WordPress.\n";
    exit;
}

// Check if cache plugins are active
if ( ! function_exists( 'is_plugin_active' ) ) {
    require_once( ABSPATH . 'wp-admin/includes/plugin.php' );
}

$breeze_active = is_plugin_active( 'breeze/breeze.php' );
$wp_rocket_active = is_plugin_active( 'wp-rocket/wp-rocket.php' );
$elementor_active = is_plugin_active( 'elementor/elementor.php' );
$perfmatters_active = is_plugin_active( 'perfmatters/perfmatters.php' );

if ( ! $breeze_active && ! $wp_rocket_active && ! $elementor_active && ! $perfmatters_active ) {
    echo "Cache Plugin Status: No supported cache plugins active (Breeze, WP Rocket, Elementor, or Perfmatters)\n";
    exit;
}

echo "Cache Plugin Status:\n";
if ( $breeze_active ) {
    echo "- Breeze: Active\n";
}
if ( $wp_rocket_active ) {
    echo "- WP Rocket: Active\n";
}
if ( $elementor_active ) {
    echo "- Elementor: Active\n";
}
if ( $perfmatters_active ) {
    echo "- Perfmatters: Active\n";
}

// Capture any output and monitor execution
echo "Starting cache clear operation...\n";
ob_start();

$start_time = microtime( true );

// Clear Breeze cache if active
if ( $breeze_active ) {
    echo "Clearing Breeze cache...\n";
    
    // Check if the specific action has any hooked functions
    $action_name = 'breeze_clear_all_cache';
    global $wp_filter;
    
    if ( isset( $wp_filter[$action_name] ) && ! empty( $wp_filter[$action_name]->callbacks ) ) {
        $callback_count = 0;
        foreach ( $wp_filter[$action_name]->callbacks as $priority => $callbacks ) {
            $callback_count += count( $callbacks );
        }
        echo "- Found {$callback_count} function(s) hooked to '{$action_name}' action.\n";
    } else {
        echo "- WARNING: No functions are hooked to '{$action_name}' action.\n";
    }
    
    // Hook into the action to capture feedback
    add_action( 'breeze_clear_all_cache', function() {
        echo "- Breeze cache clear action triggered successfully.\n";
    }, 1 );
    
    do_action( 'breeze_clear_all_cache' );
}

// Clear WP Rocket cache if active
if ( $wp_rocket_active ) {
    echo "Clearing WP Rocket cache...\n";
    
    // WP Rocket has multiple cache clearing functions
    if ( function_exists( 'rocket_clean_domain' ) ) {
        rocket_clean_domain();
        echo "- rocket_clean_domain() executed\n";
    }
    
    if ( function_exists( 'rocket_clean_minify' ) ) {
        rocket_clean_minify();
        echo "- rocket_clean_minify() executed\n";
    }
    
    if ( function_exists( 'rocket_clean_cache_busting' ) ) {
        rocket_clean_cache_busting();
        echo "- rocket_clean_cache_busting() executed\n";
    }
    
    // Alternative method using WP Rocket's action hooks
    if ( has_action( 'rocket_purge_cache' ) ) {
        do_action( 'rocket_purge_cache' );
        echo "- rocket_purge_cache action executed\n";
    }
    
    // Clear object cache if available
    if ( function_exists( 'rocket_clean_cache_dir' ) ) {
        rocket_clean_cache_dir();
        echo "- rocket_clean_cache_dir() executed\n";
    }
}

// Clear Elementor cache if active
if ( $elementor_active ) {
    echo "Clearing Elementor cache...\n";
    
    // Check if Elementor Plugin class exists
    if ( class_exists( '\Elementor\Plugin' ) ) {
        $elementor_plugin = \Elementor\Plugin::instance();
        
        // Clear Elementor page cache
        if ( method_exists( $elementor_plugin->files_manager, 'clear_cache' ) ) {
            $elementor_plugin->files_manager->clear_cache();
            echo "- Elementor files cache cleared\n";
        }
        
        // Clear CSS cache
        if ( class_exists( '\Elementor\Core\Files\CSS\Post' ) ) {
            \Elementor\Core\Files\CSS\Post::clear_cache();
            echo "- Elementor CSS cache cleared\n";
        }
        
        // Clear regenerated CSS
        if ( method_exists( $elementor_plugin->posts_css_manager, 'clear_cache' ) ) {
            $elementor_plugin->posts_css_manager->clear_cache();
            echo "- Elementor posts CSS cache cleared\n";
        }
        
        // Clear Elementor widget cache
        if ( method_exists( $elementor_plugin->widgets_manager, 'ajax_rebuild_cache' ) ) {
            $elementor_plugin->widgets_manager->ajax_rebuild_cache();
            echo "- Elementor widgets cache rebuilt\n";
        }
    }
    
    // Alternative method using Elementor's action hooks
    if ( has_action( 'elementor/core/files/clear_cache' ) ) {
        do_action( 'elementor/core/files/clear_cache' );
        echo "- Elementor clear cache action executed\n";
    }
    
    // Clear Elementor database cache/meta
    if ( function_exists( 'delete_transient' ) ) {
        // Common Elementor transients
        $elementor_transients = [
            'elementor_remote_info_api_data_',
            'elementor_css_file_',
            'elementor_widget_image_',
            'elementor_scheme_'
        ];
        
        foreach ( $elementor_transients as $transient_prefix ) {
            // Delete transients with wildcard support
            global $wpdb;
            $wpdb->query( $wpdb->prepare( 
                "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
                '_transient_' . $transient_prefix . '%',
                '_transient_timeout_' . $transient_prefix . '%'
            ) );
        }
        echo "- Elementor transients cleared\n";
    }
}

// Clear Perfmatters cache if active
if ( $perfmatters_active ) {
    echo "Clearing Perfmatters cache...\n";
    
    // Check if Perfmatters cache functions exist
    if ( function_exists( 'perfmatters_clear_page_cache' ) ) {
        perfmatters_clear_page_cache();
        echo "- perfmatters_clear_page_cache() executed\n";
    }
    
    // Clear specific cache types if functions exist
    if ( function_exists( 'perfmatters_clear_cache' ) ) {
        perfmatters_clear_cache();
        echo "- perfmatters_clear_cache() executed\n";
    }
    
    // Alternative method using Perfmatters action hooks
    if ( has_action( 'perfmatters_clear_cache' ) ) {
        do_action( 'perfmatters_clear_cache' );
        echo "- perfmatters_clear_cache action executed\n";
    }
    
    // Clear Perfmatters transients and options cache
    if ( function_exists( 'delete_transient' ) ) {
        // Common Perfmatters transients
        $perfmatters_transients = [
            'perfmatters_cache_',
            'perfmatters_optimization_',
            'perfmatters_minify_',
            'perfmatters_preload_'
        ];
        
        foreach ( $perfmatters_transients as $transient_prefix ) {
            // Delete transients with wildcard support
            global $wpdb;
            $wpdb->query( $wpdb->prepare( 
                "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
                '_transient_' . $transient_prefix . '%',
                '_transient_timeout_' . $transient_prefix . '%'
            ) );
        }
        echo "- Perfmatters transients cleared\n";
    }
    
    // Clear Perfmatters object cache if available
    if ( function_exists( 'wp_cache_flush' ) ) {
        wp_cache_flush();
        echo "- Object cache flushed for Perfmatters\n";
    }
    
    // Try to clear any file-based cache
    if ( class_exists( 'Perfmatters\Cache' ) ) {
        // Use reflection to access private methods if needed
        try {
            $cache_instance = new ReflectionClass( 'Perfmatters\Cache' );
            if ( $cache_instance->hasMethod( 'clear_cache' ) ) {
                $method = $cache_instance->getMethod( 'clear_cache' );
                if ( $method->isStatic() ) {
                    $method->invoke( null );
                    echo "- Perfmatters Cache class method executed\n";
                }
            }
        } catch ( Exception $e ) {
            echo "- Perfmatters Cache class method not accessible\n";
        }
    }
}

$end_time = microtime( true );
$execution_time = round( ( $end_time - $start_time ) * 1000, 2 );

$captured_output = ob_get_clean();

echo "All cache clear operations completed in {$execution_time}ms\n";

if ( ! empty( $captured_output ) ) {
    echo "Captured Output:\n";
    echo trim( $captured_output ) . "\n";
} else {
    echo "No direct output captured (this is normal for background cache operations).\n";
}

// Additional feedback - check if cache directories exist and their status
if ( defined( 'WP_CONTENT_DIR' ) ) {
    $cache_dirs = [];
    
    // Add Breeze cache directories if plugin is active
    if ( $breeze_active ) {
        $cache_dirs = array_merge( $cache_dirs, [
            WP_CONTENT_DIR . '/cache/breeze/',
            WP_CONTENT_DIR . '/uploads/breeze/'
        ]);
    }
    
    // Add WP Rocket cache directories if plugin is active
    if ( $wp_rocket_active ) {
        $cache_dirs = array_merge( $cache_dirs, [
            WP_CONTENT_DIR . '/cache/wp-rocket/',
            WP_CONTENT_DIR . '/cache/busting/',
            WP_CONTENT_DIR . '/cache/critical-css/',
            WP_CONTENT_DIR . '/cache/min/'
        ]);
    }
    
    // Add Elementor cache directories if plugin is active
    if ( $elementor_active ) {
        $uploads_dir = wp_upload_dir();
        $elementor_cache_dirs = [
            WP_CONTENT_DIR . '/uploads/elementor/',
            WP_CONTENT_DIR . '/uploads/elementor/css/',
            WP_CONTENT_DIR . '/uploads/elementor/custom-icons/',
        ];
        
        // Add uploads directory based cache paths
        if ( isset( $uploads_dir['basedir'] ) ) {
            $elementor_cache_dirs[] = $uploads_dir['basedir'] . '/elementor/';
            $elementor_cache_dirs[] = $uploads_dir['basedir'] . '/elementor/css/';
        }
        
        $cache_dirs = array_merge( $cache_dirs, $elementor_cache_dirs );
    }
    
    // Add Perfmatters cache directories if plugin is active
    if ( $perfmatters_active ) {
        $uploads_dir = wp_upload_dir();
        $perfmatters_cache_dirs = [
            WP_CONTENT_DIR . '/cache/perfmatters/',
            WP_CONTENT_DIR . '/uploads/perfmatters/',
            WP_CONTENT_DIR . '/perfmatters-cache/',
        ];
        
        // Add uploads directory based cache paths
        if ( isset( $uploads_dir['basedir'] ) ) {
            $perfmatters_cache_dirs[] = $uploads_dir['basedir'] . '/perfmatters/';
        }
        
        $cache_dirs = array_merge( $cache_dirs, $perfmatters_cache_dirs );
    }
    
    // Add general cache directory
    $cache_dirs[] = WP_CONTENT_DIR . '/cache/';
    
    echo "\nCache Directory Status:\n";
    foreach ( $cache_dirs as $dir ) {
        if ( file_exists( $dir ) ) {
            $file_count = count( glob( $dir . '*' ) );
            echo "{$dir}: Exists ({$file_count} files)\n";
        } else {
            echo "{$dir}: Not found\n";
        }
    }
}

// Log the operation
if ( function_exists( 'error_log' ) ) {
    error_log( '[Cache Clear Test] Operation executed at ' . current_time( 'mysql' ) );
    echo "Operation logged to error log.\n";
}

echo "=== End of Operation ===\n";