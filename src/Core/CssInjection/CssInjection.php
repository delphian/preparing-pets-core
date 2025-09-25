<?php

namespace Preparing_Pets\Core\CssInjection;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * CSS Injection Feature
 * 
 * Provides functionality to inject custom CSS into both frontend and admin areas
 * of WordPress. Includes settings for enabling/disabling CSS injection and
 * optional CSS minification.
 * 
 * This class manages:
 * - WordPress admin settings for CSS injection
 * - Frontend CSS injection via wp_head hook
 * - Admin CSS injection via admin_head hook
 * - CSS validation and sanitization
 * - Optional CSS minification
 * 
 * @package Preparing_Pets_Core
 * @since 1.0.0
 * @author Preparing Pets
 */

class CssInjection {
    
    private $frontend_option = 'preparing_pets_core_frontend_css';
    private $admin_option = 'preparing_pets_core_admin_css';
    private $frontend_enabled_option = 'preparing_pets_core_frontend_css_enabled';
    private $admin_enabled_option = 'preparing_pets_core_admin_css_enabled';
    private $frontend_minify_option = 'preparing_pets_core_frontend_css_minify';
    private $admin_minify_option = 'preparing_pets_core_admin_css_minify';
    
    public function __construct() {
        add_action('admin_init', array($this, 'register_settings'));
        add_action('wp_head', array($this, 'inject_frontend_css'), 999);
        add_action('admin_head', array($this, 'inject_admin_css'), 999);
    }
    
    /**
     * Register settings
     */
    public function register_settings() {
        // Frontend CSS setting
        register_setting(
            'preparing_pets_core_css_injection_settings',
            $this->frontend_option,
            array(
                'type' => 'string',
                'default' => '',
                'sanitize_callback' => array($this, 'sanitize_css')
            )
        );
        
        // Admin CSS setting
        register_setting(
            'preparing_pets_core_css_injection_settings',
            $this->admin_option,
            array(
                'type' => 'string',
                'default' => '',
                'sanitize_callback' => array($this, 'sanitize_css')
            )
        );
        
        // Frontend CSS enabled setting
        register_setting(
            'preparing_pets_core_css_injection_settings',
            $this->frontend_enabled_option,
            array(
                'type' => 'boolean',
                'default' => false,
                'sanitize_callback' => array($this, 'sanitize_checkbox')
            )
        );
        
        // Admin CSS enabled setting
        register_setting(
            'preparing_pets_core_css_injection_settings',
            $this->admin_enabled_option,
            array(
                'type' => 'boolean',
                'default' => false,
                'sanitize_callback' => array($this, 'sanitize_checkbox')
            )
        );
        
        // Frontend CSS minify setting
        register_setting(
            'preparing_pets_core_css_injection_settings',
            $this->frontend_minify_option,
            array(
                'type' => 'boolean',
                'default' => false,
                'sanitize_callback' => array($this, 'sanitize_checkbox')
            )
        );
        
        // Admin CSS minify setting
        register_setting(
            'preparing_pets_core_css_injection_settings',
            $this->admin_minify_option,
            array(
                'type' => 'boolean',
                'default' => false,
                'sanitize_callback' => array($this, 'sanitize_checkbox')
            )
        );
        
        // Frontend CSS section
        add_settings_section(
            'frontend_css_section',
            'Frontend CSS Injection',
            array($this, 'frontend_css_section_callback'),
            'preparing_pets_core_css_injection_settings'
        );
        
        // Admin CSS section
        add_settings_section(
            'admin_css_section',
            'Admin CSS Injection',
            array($this, 'admin_css_section_callback'),
            'preparing_pets_core_css_injection_settings'
        );
        
        // Frontend CSS enabled field
        add_settings_field(
            'frontend_css_enabled',
            'Enable Frontend CSS',
            array($this, 'frontend_css_enabled_callback'),
            'preparing_pets_core_css_injection_settings',
            'frontend_css_section'
        );
        
        // Frontend CSS textarea field
        add_settings_field(
            'frontend_css',
            'Frontend CSS',
            array($this, 'frontend_css_callback'),
            'preparing_pets_core_css_injection_settings',
            'frontend_css_section'
        );
        
        // Frontend CSS minify field
        add_settings_field(
            'frontend_css_minify',
            'Minify Frontend CSS',
            array($this, 'frontend_css_minify_callback'),
            'preparing_pets_core_css_injection_settings',
            'frontend_css_section'
        );
        
        // Admin CSS enabled field
        add_settings_field(
            'admin_css_enabled',
            'Enable Admin CSS',
            array($this, 'admin_css_enabled_callback'),
            'preparing_pets_core_css_injection_settings',
            'admin_css_section'
        );
        
        // Admin CSS textarea field
        add_settings_field(
            'admin_css',
            'Admin CSS',
            array($this, 'admin_css_callback'),
            'preparing_pets_core_css_injection_settings',
            'admin_css_section'
        );
        
        // Admin CSS minify field
        add_settings_field(
            'admin_css_minify',
            'Minify Admin CSS',
            array($this, 'admin_css_minify_callback'),
            'preparing_pets_core_css_injection_settings',
            'admin_css_section'
        );
    }
    
    /**
     * Sanitize checkbox value
     */
    public function sanitize_checkbox($value) {
        return !empty($value);
    }
    
    /**
     * Sanitize and validate CSS
     */
    public function sanitize_css($css) {
        // Remove any script tags for security
        $css = preg_replace('/<script[^>]*>.*?<\/script>/is', '', $css);
        
        // Remove any HTML tags except for CSS comments
        $css = preg_replace('/<[^>]*>/', '', $css);
        
        // Remove any content that doesn't match allowed patterns
        $cleaned_css = '';
        $lines = explode("\n", $css);
        
        foreach ($lines as $line) {
            if (empty(trim($line))) {
                $cleaned_css .= "\n";
                continue;
            }
            
            // Allow CSS comments, properties, at-rules, and basic syntax including !important
            if (preg_match('/^(\/\*.*\*\/|\s*[a-zA-Z\-_@{}:;,.\s#*+>~\[\]="\'()0-9%!]+)$/', $line)) {
                $cleaned_css .= $line . "\n";
            }
        }
        
        return trim($cleaned_css);
    }
    
    /**
     * Minify CSS
     */
    private function minify_css($css) {
        // Remove comments
        $css = preg_replace('!/\*[^*]*\*+([^/][^*]*\*+)*/!', '', $css);
        
        // Remove unnecessary whitespace
        $css = preg_replace('/\s+/', ' ', $css);
        
        // Remove whitespace around certain characters
        $css = preg_replace('/\s*([{}:;,])\s*/', '$1', $css);
        
        // Remove trailing semicolons
        $css = preg_replace('/;}/', '}', $css);
        
        return trim($css);
    }
    
    /**
     * Frontend CSS section callback
     */
    public function frontend_css_section_callback() {
        echo '<p>Add custom CSS to be injected into the frontend of your website.</p>';
    }
    
    /**
     * Admin CSS section callback
     */
    public function admin_css_section_callback() {
        echo '<p>Add custom CSS to be injected into the WordPress admin area.</p>';
    }
    
    /**
     * Frontend CSS enabled callback
     */
    public function frontend_css_enabled_callback() {
        $enabled = get_option($this->frontend_enabled_option, false);
        ?>
        <label>
            <input type="checkbox" 
                   name="<?php echo esc_attr($this->frontend_enabled_option); ?>" 
                   value="1" 
                   <?php checked($enabled, true); ?> />
            Enable Frontend CSS Injection
        </label>
        <?php
    }
    
    /**
     * Frontend CSS textarea callback
     */
    public function frontend_css_callback() {
        $css = get_option($this->frontend_option, '');
        ?>
        <textarea name="<?php echo esc_attr($this->frontend_option); ?>" 
                  rows="10" 
                  cols="50" 
                  class="large-text code"
                  placeholder="/* Add your frontend CSS here */"><?php echo esc_textarea($css); ?></textarea>
        <p class="description">Enter CSS code to be injected into the frontend of your website.</p>
        <?php
    }
    
    /**
     * Frontend CSS minify callback
     */
    public function frontend_css_minify_callback() {
        $minify = get_option($this->frontend_minify_option, false);
        ?>
        <label>
            <input type="checkbox" 
                   name="<?php echo esc_attr($this->frontend_minify_option); ?>" 
                   value="1" 
                   <?php checked($minify, true); ?> />
            Minify CSS before injection
        </label>
        <p class="description">Remove comments and unnecessary whitespace to reduce file size.</p>
        <?php
    }
    
    /**
     * Admin CSS enabled callback
     */
    public function admin_css_enabled_callback() {
        $enabled = get_option($this->admin_enabled_option, false);
        ?>
        <label>
            <input type="checkbox" 
                   name="<?php echo esc_attr($this->admin_enabled_option); ?>" 
                   value="1" 
                   <?php checked($enabled, true); ?> />
            Enable Admin CSS Injection
        </label>
        <?php
    }
    
    /**
     * Admin CSS textarea callback
     */
    public function admin_css_callback() {
        $css = get_option($this->admin_option, '');
        ?>
        <textarea name="<?php echo esc_attr($this->admin_option); ?>" 
                  rows="10" 
                  cols="50" 
                  class="large-text code"
                  placeholder="/* Add your admin CSS here */"><?php echo esc_textarea($css); ?></textarea>
        <p class="description">Enter CSS code to be injected into the WordPress admin area.</p>
        <?php
    }
    
    /**
     * Admin CSS minify callback
     */
    public function admin_css_minify_callback() {
        $minify = get_option($this->admin_minify_option, false);
        ?>
        <label>
            <input type="checkbox" 
                   name="<?php echo esc_attr($this->admin_minify_option); ?>" 
                   value="1" 
                   <?php checked($minify, true); ?> />
            Minify CSS before injection
        </label>
        <p class="description">Remove comments and unnecessary whitespace to reduce file size.</p>
        <?php
    }
    
    /**
     * Inject frontend CSS
     */
    public function inject_frontend_css() {
        $enabled = get_option($this->frontend_enabled_option, false);
        if (!$enabled) {
            return;
        }
        
        $css = get_option($this->frontend_option, '');
        if (empty($css)) {
            return;
        }
        
        $minify = get_option($this->frontend_minify_option, false);
        if ($minify) {
            $css = $this->minify_css($css);
        }
        
        if (!empty($css)) {
            echo '<style type="text/css" id="preparing-pets-core-frontend-css">' . "\n";
            echo $css . "\n";
            echo '</style>' . "\n";
        }
    }
    
    /**
     * Inject admin CSS
     */
    public function inject_admin_css() {
        $enabled = get_option($this->admin_enabled_option, false);
        if (!$enabled) {
            return;
        }
        
        $css = get_option($this->admin_option, '');
        if (empty($css)) {
            return;
        }
        
        $minify = get_option($this->admin_minify_option, false);
        if ($minify) {
            $css = $this->minify_css($css);
        }
        
        if (!empty($css)) {
            echo '<style type="text/css" id="preparing-pets-core-admin-css">' . "\n";
            echo $css . "\n";
            echo '</style>' . "\n";
        }
    }
}

 