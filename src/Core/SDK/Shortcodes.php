<?php

namespace Preparing_Pets\Core\SDK;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Shortcodes SDK Class
 *
 * Provides shortcode functionality for Preparing Pets plugins.
 * Creates reusable shortcodes that can be used across the plugin ecosystem
 * and will expand to include more shortcodes in the future.
 *
 * This class manages:
 * - Shortcode registration and initialization
 * - Version display functionality
 * - Extensible framework for additional shortcodes
 *
 * Usage Example:
 * <pre><code>
 * // Display the current plugin version
 * [preparing_pets_core_version]
 * 
 * // This will output: Preparing Pets Core v1.0.5
 * </code></pre>
 *
 * @package Preparing_Pets_Core
 * @since 1.0.4
 * @author Preparing Pets
 */

class Shortcodes {
    
    /**
     * Plugin file path for version detection
     * @var string
     */
    private $plugin_file;
    
    /**
     * Constructor - initialize shortcodes
     */
    public function __construct() {
        // Get the main plugin file path
        $this->plugin_file = plugin_dir_path(dirname(dirname(__FILE__))) . 'preparing-pets-core.php';
        
        // Register shortcodes with early priority to ensure they're available
        add_action('init', array($this, 'register_shortcodes'), 5);
    }
    
    /**
     * Register all shortcodes
     */
    public function register_shortcodes() {
        add_shortcode('preparing_pets_core_version', array($this, 'version_shortcode'));
    }
    
    /**
     * Version display shortcode
     * 
     * @param array $atts Shortcode attributes
     * @param string $content Shortcode content
     * @return string HTML output
     */
    public function version_shortcode($atts = array(), $content = null) {
        $result = '';
        
        // Get plugin data
        if (function_exists('get_plugin_data')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
            $plugin_data = get_plugin_data($this->plugin_file);
            
            if (!empty($plugin_data['Version'])) {
                $result = 'Preparing Pets Core v' . esc_html($plugin_data['Version']);
            } else {
                error_log("Preparing Pets CORE SDK: Version not found in plugin data");
            }
        } else {
            error_log("Preparing Pets CORE SDK: get_plugin_data function not available");
        }
        
        return $result;
    }

}
