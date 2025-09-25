<?php

namespace Preparing_Pets\Core;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Core Feature
 * 
 * Main class for the Preparing Pets Core plugin. Handles WordPress admin settings
 * and provides core functionality required by all other Preparing Pets plugins.
 * 
 * This class manages:
 * - WordPress admin settings registration
 * - Core plugin enable/disable functionality
 * - Settings page callbacks and form handling
 * 
 * @package Preparing_Pets_Core
 * @since 1.0.0
 * @author Preparing Pets
 */

class Core {
    
    private $option_name = 'preparing_pets_core_enabled';
    
    public function __construct() {
        add_action('admin_init', array($this, 'register_settings'));
    }
    
    /**
     * Register settings
     */
    public function register_settings() {
        // Core enable/disable setting
        register_setting(
            'preparing_pets_core_settings',
            $this->option_name,
            array(
                'type' => 'boolean',
                'default' => false,
                'sanitize_callback' => array($this, 'sanitize_checkbox')
            )
        );
                
        add_settings_section(
            'core_section',
            'Core Settings',
            array($this, 'core_section_callback'),
            'preparing_pets_core_settings'
        );
        
        add_settings_field(
            'core_enabled',
            'Enable Core',
            array($this, 'core_enabled_callback'),
            'preparing_pets_core_settings',
            'core_section'
        );
        
    }
    
    /**
     * Sanitize checkbox value
     */
    public function sanitize_checkbox($value) {
        return !empty($value);
    }
    
    /**
     * Section callback
     */
    public function core_section_callback() {
        echo '<p>Configure Core settings.</p>';
    }
    
    /**
     * Enable checkbox callback
     */
    public function core_enabled_callback() {
        $enabled = get_option($this->option_name, false);
        ?>
        <label>
            <input type="checkbox" 
                   name="<?php echo esc_attr($this->option_name); ?>" 
                   value="1" 
                   <?php checked($enabled, true); ?> />
            Enable Core
        </label>
        <p class="description">
            Core plugin required by all other Preparing Pets plugins. Allows some minor tweaks to Wordpress.
        </p>
        <?php
    }            
    
}

 