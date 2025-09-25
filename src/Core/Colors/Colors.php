<?php

namespace Preparing_Pets\Core\Colors;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Colors Feature
 * 
 * Provides theme color management functionality with CSS variables injection
 * and real-time preview capabilities. Allows administrators to customize
 * theme colors through a visual interface.
 * 
 * This class manages:
 * - WordPress admin settings for theme colors
 * - CSS variables injection via wp_head hook
 * - Color picker interface with real-time preview
 * - Predefined color schemes and custom color management
 * 
 * @package Preparing_Pets_Core
 * @since 1.0.6
 * @author Preparing Pets
 */

class Colors {
    
    private $option_name = 'preparing_pets_core_colors_settings';
    private $enabled_option = 'preparing_pets_core_colors_enabled';
    
    /**
     * Default color scheme - Comprehensive 5-area system
     * 
     * @var array
     */
    private $default_colors = array(
        // Website Colors
        'website-background-primary' => '#ffffff',
        'website-background-secondary' => '#f8f9fa',
        'website-border-primary' => '#dee2e6',
        'website-border-secondary' => '#e9ecef',
        'website-text-primary' => '#212529',
        'website-text-secondary' => '#6c757d',
        'website-header-primary' => '#212529',
        'website-header-secondary' => '#495057',
        
        // Section Colors
        'section-background-primary' => '#f8f9fa',
        'section-background-secondary' => '#e9ecef',
        'section-border-primary' => '#dee2e6',
        'section-border-secondary' => '#ced4da',
        'section-text-primary' => '#212529',
        'section-text-secondary' => '#6c757d',
        'section-header-primary' => '#212529',
        'section-header-secondary' => '#495057',
        
        // Card Colors
        'card-background-primary' => '#ffffff',
        'card-background-secondary' => '#f8f9fa',
        'card-border-primary' => '#dee2e6',
        'card-border-secondary' => '#e9ecef',
        'card-text-primary' => '#212529',
        'card-text-secondary' => '#6c757d',
        'card-header-primary' => '#212529',
        'card-header-secondary' => '#495057',
        
        // Button Colors
        'button-background-primary' => '#007bff',
        'button-background-secondary' => '#6c757d',
        'button-border-primary' => '#007bff',
        'button-border-secondary' => '#6c757d',
        'button-text-primary' => '#ffffff',
        'button-text-secondary' => '#ffffff',
        'button-header-primary' => '#ffffff',
        'button-header-secondary' => '#ffffff',
        
        // Status Colors
        'status-background-primary' => '#28a745',
        'status-background-secondary' => '#dc3545',
        'status-border-primary' => '#28a745',
        'status-border-secondary' => '#dc3545',
        'status-text-primary' => '#ffffff',
        'status-text-secondary' => '#ffffff',
        'status-header-primary' => '#ffffff',
        'status-header-secondary' => '#ffffff'
    );
    
    public function __construct() {
        add_action('admin_init', array($this, 'register_settings'));
        add_action('admin_init', array($this, 'handle_import'));
        add_action('wp_head', array($this, 'inject_css_variables'), 1);
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_styles'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
    }
    
    /**
     * Check if colors feature is enabled
     * 
     * @return bool True if enabled, false otherwise
     * @static
     */
    public static function is_enabled() {
        return get_option('preparing_pets_core_colors_enabled', false);
    }
    
    /**
     * Register settings
     */
    public function register_settings() {
        // Colors enabled setting
        register_setting(
            'preparing_pets_core_colors_settings',
            $this->enabled_option,
            array(
                'type' => 'boolean',
                'default' => false,
                'sanitize_callback' => array($this, 'sanitize_checkbox')
            )
        );
        
        // Colors settings
        register_setting(
            'preparing_pets_core_colors_settings',
            $this->option_name,
            array(
                'type' => 'array',
                'default' => $this->default_colors,
                'sanitize_callback' => array($this, 'sanitize_colors')
            )
        );
        
        // Colors section
        add_settings_section(
            'colors_section',
            'Theme Color Management',
            array($this, 'colors_section_callback'),
            'preparing_pets_core_colors_settings'
        );
        
        // No individual fields - handle everything in section callback
    }
    
    /**
     * Render admin page
     * 
     * @static
     */
    public static function render_admin_page() {
        ?>
        <div class="wrap">
            <h1>Theme Colors Settings</h1>

            <?php
            // Display import/export messages
            settings_errors('preparing_pets_colors_import');
            ?>

            <form method="post" action="options.php">
                <?php
                settings_fields('preparing_pets_core_colors_settings');
                do_settings_sections('preparing_pets_core_colors_settings');
                submit_button();
                ?>
            </form>
            
            <?php
            // Render import/export section
            self::render_import_export_section();

            // Render references section inside wrap
            self::render_references_section();
            ?>
        </div>
        <?php
    }
    
    /**
     * Enqueue admin scripts and styles
     * 
     * @param string $hook_suffix Current admin page hook suffix
     */
    public function enqueue_admin_scripts($hook_suffix) {
        // Only load on our admin pages
        if (strpos($hook_suffix, 'preparing-pets-core') === false) {
            return;
        }
        
        // Enqueue WordPress color picker
        wp_enqueue_style('wp-color-picker');
        wp_enqueue_script('wp-color-picker');
        
        // Enqueue our custom admin script
        wp_enqueue_script(
            'preparing-pets-core-admin-colors',
            plugin_dir_url(__FILE__) . 'assets/js/preparing-pets-core-admin-colors.js',
            array('jquery', 'wp-color-picker'),
            filemtime(plugin_dir_path(__FILE__) . 'assets/js/preparing-pets-core-admin-colors.js'),
            true
        );
        
        // Enqueue admin styles
        wp_enqueue_style(
            'preparing-pets-core-admin-colors',
            plugin_dir_url(__FILE__) . 'assets/css/preparing-pets-core-admin-colors.css',
            array('wp-color-picker'),
            filemtime(plugin_dir_path(__FILE__) . 'assets/css/preparing-pets-core-admin-colors.css')
        );
    }
    
    /**
     * Sanitize checkbox value
     * 
     * @param mixed $value Input value
     * @return bool Sanitized boolean value
     */
    public function sanitize_checkbox($value) {
        return !empty($value);
    }
    
    /**
     * Sanitize colors array
     * 
     * @param array $colors Input colors array
     * @return array Sanitized colors array
     */
    public function sanitize_colors($colors) {
        if (!is_array($colors)) {
            return $this->default_colors;
        }
        
        $sanitized = array();
        foreach ($colors as $key => $color) {
            $key = sanitize_key($key);
            $color = sanitize_hex_color($color);
            if ($color) {
                $sanitized[$key] = $color;
            }
        }
        
        // Merge with defaults to ensure all required colors exist
        return array_merge($this->default_colors, $sanitized);
    }

    /**
     * Handle color settings import
     */
    public function handle_import() {
        if (!isset($_POST['action']) || $_POST['action'] !== 'import_colors') {
            return;
        }

        if (!wp_verify_nonce($_POST['import_colors_nonce'], 'preparing_pets_import_colors')) {
            wp_die('Security check failed');
        }

        if (!current_user_can('manage_options')) {
            wp_die('Insufficient permissions');
        }

        // For JSON data, we need to preserve exact formatting, so use wp_unslash instead of sanitize_textarea_field
        $import_data = wp_unslash($_POST['import_data']);

        // Use the dedicated import method
        $result = $this->importColorsFromJson($import_data);

        // Add settings error based on result
        $error_type = $result['success'] ? 'success' : 'error';
        $error_code = $result['success'] ? 'import_success' : 'import_error';

        add_settings_error(
            'preparing_pets_colors_import',
            $error_code,
            $result['message'],
            $error_type
        );
    }
    
    /**
     * Colors section callback - renders everything
     */
    public function colors_section_callback() {
        echo '<p>Customize theme colors with CSS variables. Changes will be applied site-wide when enabled.</p>';
        
        // Render the enable checkbox
        $this->colors_enabled_callback();
        
        // Render the color pickers and preview
        $this->color_pickers_callback();
    }
    
    /**
     * Colors enabled callback
     */
    public function colors_enabled_callback() {
        $enabled = get_option($this->enabled_option, false);
        ?>
        <div class="preparing-pets-enable-section">
            <label>
                <input type="checkbox" 
                       name="<?php echo esc_attr($this->enabled_option); ?>" 
                       value="1" 
                       <?php checked($enabled, true); ?> />
                Enable theme color management
            </label>
            <p class="description">
                When enabled, CSS variables will be injected into the site for theme customization.
            </p>
        </div>
        <?php
    }
    
    /**
     * Color pickers callback
     */
    public function color_pickers_callback() {
        $colors = get_option($this->option_name, $this->default_colors);
        $color_areas = array(
            'website' => 'Website Colors',
            'section' => 'Section Colors', 
            'card' => 'Card Colors',
            'button' => 'Button Colors',
            'status' => 'Status Colors'
        );
        ?>
        <div class="preparing-pets-colors-header">
            <h3>Color Settings &amp; Live Preview</h3>
        </div>
        <div class="preparing-pets-colors-layout">
            <div class="color-settings-panel">
                <div id="preparing-pets-color-pickers">
                    <?php foreach ($color_areas as $area => $area_title): ?>
                <div class="color-area-section">
                    <h4 class="color-area-title collapsible-header" data-area="<?php echo esc_attr($area); ?>">
                        <span class="collapse-icon">▼</span>
                        <?php echo esc_html($area_title); ?>
                    </h4>
                    <div class="color-picker-grid collapsible-content" id="color-area-<?php echo esc_attr($area); ?>">
                        <?php 
                        $area_colors = array_filter($this->default_colors, function($key) use ($area) {
                            return strpos($key, $area . '-') === 0;
                        }, ARRAY_FILTER_USE_KEY);
                        
                        foreach ($area_colors as $key => $default_color): 
                            $label = str_replace($area . '-', '', $key);
                            $label = ucwords(str_replace('-', ' ', $label));
                        ?>
                            <div class="color-picker-item">
                                <label for="color_<?php echo esc_attr($key); ?>">
                                    <?php echo esc_html($label); ?>
                                </label>
                                <input type="text" 
                                       id="color_<?php echo esc_attr($key); ?>"
                                       name="<?php echo esc_attr($this->option_name); ?>[<?php echo esc_attr($key); ?>]"
                                       value="<?php echo esc_attr($colors[$key] ?? $default_color); ?>"
                                       class="preparing-pets-color-picker"
                                       data-default-color="<?php echo esc_attr($default_color); ?>" />
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                                <?php endforeach; ?>
                    <p class="description">
                        Choose colors for each area of your theme. These will be available as CSS variables (e.g., --preparing-pets-website-background-primary).
                    </p>
                </div>
            </div>
            
            <!-- Preview Panel -->
            <div class="color-preview-panel">
                <?php $this->render_preview_content($colors); ?>
            </div>
        </div>
        <?php
    }
    
    /**
     * Render preview content (used in both callbacks)
     */
    private function render_preview_content($colors) {
        ?>
        <div id="preparing-pets-color-preview">
            <div class="preview-container pp-website">
                <div class="preview-page pp-website-bg-primary">
                    <header class="preview-header pp-website-border-primary-bottom">
                        <h1 class="preview-title pp-website-header-primary">Sample Website</h1>
                        <nav class="preview-nav">
                            <a href="#" class="preview-link pp-website-text-secondary">Home</a>
                            <a href="#" class="preview-link pp-website-text-secondary">About</a>
                            <a href="#" class="preview-link pp-website-text-secondary">Services</a>
                            <a href="#" class="preview-link pp-website-text-secondary">Contact</a>
                        </nav>
                    </header>
                    
                    <main class="preview-main">
                        <!-- Section Area Demo -->
                        <section class="preview-section pp-section pp-section-bg-primary pp-section-border-primary">
                            <h2 class="preview-heading pp-section-header-primary">Welcome Section (Primary)</h2>
                            <p class="preview-text pp-section-text-primary">This is primary section text demonstrating the section color system.</p>
                            <p class="preview-text-secondary pp-section-text-secondary">This is secondary section text with muted styling.</p>
                        </section>
                        
                        <section class="preview-section pp-section pp-section-bg-secondary pp-section-border-secondary">
                            <h2 class="preview-heading pp-section-header-secondary">Secondary Section</h2>
                            <p class="preview-text pp-section-text-primary">This section uses secondary section colors.</p>
                            
                            <!-- Card Area Demo -->
                            <div class="preview-cards-grid">
                                <div class="preview-card pp-card pp-card-bg-primary pp-card-border-primary">
                                    <h3 class="preview-card-title pp-card-header-primary">Primary Card</h3>
                                    <p class="preview-card-text pp-card-text-primary">Primary card with primary colors.</p>
                                    <p class="preview-card-text pp-card-text-secondary">Secondary card text example.</p>
                                </div>
                                
                                <div class="preview-card pp-card pp-card-bg-secondary pp-card-border-secondary">
                                    <h3 class="preview-card-title pp-card-header-secondary">Secondary Card</h3>
                                    <p class="preview-card-text pp-card-text-primary">Secondary card with secondary colors.</p>
                                </div>
                            </div>
                            
                            <!-- Button Area Demo -->
                            <div class="preview-buttons-section">
                                <h4 class="pp-section-header-primary">Button Examples</h4>
                                <div class="preview-buttons-grid">
                                    <button class="preview-button pp-button pp-button-bg-primary pp-button-border-primary pp-button-text-primary">Primary Button</button>
                                    <button class="preview-button pp-button pp-button-bg-secondary pp-button-border-secondary pp-button-text-secondary">Secondary Button</button>
                                </div>
                            </div>
                        </section>
                        
                        <!-- Status Area Demo -->
                        <section class="preview-section pp-section pp-section-bg-primary pp-section-border-primary">
                            <h2 class="preview-heading pp-section-header-primary">Status Examples</h2>
                            <div class="preview-status-grid">
                                <div class="preview-status pp-status pp-status-bg-primary pp-status-text-primary">Primary Status</div>
                                <div class="preview-status pp-status pp-status-bg-secondary pp-status-text-secondary">Secondary Status</div>
                            </div>
                        </section>
                        
                        <!-- Typography Demo -->
                        <section class="preview-section pp-section pp-section-bg-primary pp-section-border-primary">
                            <h2 class="preview-heading pp-section-header-primary">Typography Sizes</h2>
                            <div class="preview-typography-grid">
                                <div class="typography-demo">
                                    <h3 class="pp-section-header-primary">Headers</h3>
                                    <h1 class="pp-website-header-primary pp-text-size-large">Large Website Header</h1>
                                    <h2 class="pp-section-header-primary pp-text-size-medium">Medium Section Header</h2>
                                    <h3 class="pp-card-header-primary pp-text-size-small">Small Card Header</h3>
                                </div>
                                <div class="typography-demo">
                                    <h3 class="pp-section-header-primary">Text Sizes</h3>
                                    <p class="pp-website-text-primary pp-text-size-large">Large website text</p>
                                    <p class="pp-section-text-primary pp-text-size-medium">Medium section text</p>
                                    <p class="pp-card-text-secondary pp-text-size-small">Small card text</p>
                                </div>
                            </div>
                        </section>
                    </main>
                </div>
            </div>
        </div>
        
        <style id="preparing-pets-preview-styles">
            <?php echo $this->generate_preview_css($colors); ?>
        </style>
        </div>
        <?php
    }
    
    /**
     * Export colors to JSON format
     *
     * @static
     * @return string JSON string containing all color settings and metadata
     */
    public static function exportColorsToJson() {
        // Create instance to access default colors and option names
        $instance = new self();

        // Get complete settings (both colors and enabled state)
        $colors = get_option($instance->option_name, $instance->default_colors);
        $enabled = get_option($instance->enabled_option, false);

        // Create complete export data with metadata
        $export_data_array = [
            'version' => '1.0',
            'exported_at' => current_time('c'), // ISO 8601 format
            'enabled' => $enabled,
            'colors' => $colors
        ];

        return json_encode($export_data_array, JSON_PRETTY_PRINT);
    }

    /**
     * Import colors from JSON string
     *
     * @param string $json_string JSON string containing color settings
     * @return array Result array with 'success' boolean and 'message' string
     */
    public function importColorsFromJson($json_string) {
        if (empty($json_string)) {
            return [
                'success' => false,
                'message' => 'Import data cannot be empty.'
            ];
        }

        // Validate JSON
        $decoded_data = json_decode($json_string, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return [
                'success' => false,
                'message' => 'Invalid JSON format: ' . json_last_error_msg()
            ];
        }

        if (!is_array($decoded_data)) {
            return [
                'success' => false,
                'message' => 'Import data must be a JSON object.'
            ];
        }

        // Handle both new format (with metadata) and legacy format (colors only)
        if (isset($decoded_data['version']) && isset($decoded_data['colors'])) {
            // New format with metadata
            $colors = $decoded_data['colors'];
            $enabled = $decoded_data['enabled'] ?? false;

            // Update both options
            $sanitized_colors = $this->sanitize_colors($colors);
            update_option($this->option_name, $sanitized_colors);
            update_option($this->enabled_option, $enabled);

            return [
                'success' => true,
                'message' => 'Color settings and feature state imported successfully!'
            ];
        } else {
            // Legacy format (colors only) - backward compatibility
            $sanitized_colors = $this->sanitize_colors($decoded_data);
            update_option($this->option_name, $sanitized_colors);

            return [
                'success' => true,
                'message' => 'Color settings imported successfully! (Feature enabled state unchanged)'
            ];
        }
    }

    /**
     * Render import/export section
     *
     * @static
     */
    public static function render_import_export_section() {
        // Use dedicated export method
        $export_data = self::exportColorsToJson();

        $current_timestamp = date('Y-m-d-H-i-s');
        $export_filename = "preparing-pets-colors-{$current_timestamp}.json";
        ?>
        <hr style="margin: 40px 0; border: none; border-top: 1px solid #ddd;" />

        <div id="preparing-pets-import-export-section">
            <h3>Import / Export Color Settings</h3>
            <p>Backup and restore your color configurations using JSON format.</p>

            <div class="preparing-pets-import-export-layout">
                <!-- Export Section -->
                <div class="export-section">
                    <h4>Export Current Settings</h4>
                    <p class="description">Copy your current color settings to clipboard for backup.</p>

                    <div class="export-controls">
                        <button type="button" id="export-colors-btn" class="button button-secondary">
                            📋 Copy Settings to Clipboard
                        </button>
                        <span id="export-status" class="export-status"></span>
                    </div>

                    <details class="export-preview">
                        <summary>Preview Export Data</summary>
                        <textarea readonly class="export-preview-textarea"><?php echo esc_textarea($export_data); ?></textarea>
                        <p class="description">Suggested filename: <code><?php echo esc_html($export_filename); ?></code></p>
                    </details>
                </div>

                <!-- Import Section -->
                <div class="import-section">
                    <h4>Import Settings</h4>
                    <p class="description">Paste JSON data to restore color settings. <strong>Warning:</strong> This will overwrite your current settings.</p>

                    <form method="post" action="" id="import-colors-form">
                        <?php wp_nonce_field('preparing_pets_import_colors', 'import_colors_nonce'); ?>
                        <input type="hidden" name="action" value="import_colors" />

                        <div class="import-controls">
                            <textarea
                                name="import_data"
                                id="import-colors-textarea"
                                class="import-textarea"
                                placeholder="Paste your exported JSON data here..."
                                rows="10"
                            ></textarea>

                            <div class="import-buttons">
                                <button type="submit" class="button button-primary" id="import-colors-btn">
                                    📥 Import Settings
                                </button>
                                <span id="import-status" class="import-status"></span>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Render references section (separate from preview)
     *
     * @static
     */
    public static function render_references_section() {
        ?>
        <div id="preparing-pets-css-variables-docs">
            <h4>CSS Variables Reference</h4>
            <p>Use these CSS variables in your theme or custom CSS:</p>
            
            <div class="css-variables-grid">
                <div class="css-variables-section">
                    <h5>Website Colors</h5>
                    <ul class="css-variables-list">
                        <li><code>--preparing-pets-website-background-primary</code> - Main page background</li>
                        <li><code>--preparing-pets-website-background-secondary</code> - Alt page background</li>
                        <li><code>--preparing-pets-website-border-primary</code> - Primary page borders</li>
                        <li><code>--preparing-pets-website-border-secondary</code> - Secondary page borders</li>
                        <li><code>--preparing-pets-website-text-primary</code> - Primary page text</li>
                        <li><code>--preparing-pets-website-text-secondary</code> - Secondary page text</li>
                        <li><code>--preparing-pets-website-header-primary</code> - Primary page headers</li>
                        <li><code>--preparing-pets-website-header-secondary</code> - Secondary page headers</li>
                    </ul>
                </div>
                
                <div class="css-variables-section">
                    <h5>Section Colors</h5>
                    <ul class="css-variables-list">
                        <li><code>--preparing-pets-section-background-primary</code> - Primary section background</li>
                        <li><code>--preparing-pets-section-background-secondary</code> - Secondary section background</li>
                        <li><code>--preparing-pets-section-border-primary</code> - Primary section borders</li>
                        <li><code>--preparing-pets-section-border-secondary</code> - Secondary section borders</li>
                        <li><code>--preparing-pets-section-text-primary</code> - Primary section text</li>
                        <li><code>--preparing-pets-section-text-secondary</code> - Secondary section text</li>
                        <li><code>--preparing-pets-section-header-primary</code> - Primary section headers</li>
                        <li><code>--preparing-pets-section-header-secondary</code> - Secondary section headers</li>
                    </ul>
                </div>
                
                <div class="css-variables-section">
                    <h5>Card Colors</h5>
                    <ul class="css-variables-list">
                        <li><code>--preparing-pets-card-background-primary</code> - Primary card background</li>
                        <li><code>--preparing-pets-card-background-secondary</code> - Secondary card background</li>
                        <li><code>--preparing-pets-card-border-primary</code> - Primary card borders</li>
                        <li><code>--preparing-pets-card-border-secondary</code> - Secondary card borders</li>
                        <li><code>--preparing-pets-card-text-primary</code> - Primary card text</li>
                        <li><code>--preparing-pets-card-text-secondary</code> - Secondary card text</li>
                        <li><code>--preparing-pets-card-header-primary</code> - Primary card headers</li>
                        <li><code>--preparing-pets-card-header-secondary</code> - Secondary card headers</li>
                    </ul>
                </div>
                
                <div class="css-variables-section">
                    <h5>Button Colors</h5>
                    <ul class="css-variables-list">
                        <li><code>--preparing-pets-button-background-primary</code> - Primary button background</li>
                        <li><code>--preparing-pets-button-background-secondary</code> - Secondary button background</li>
                        <li><code>--preparing-pets-button-border-primary</code> - Primary button borders</li>
                        <li><code>--preparing-pets-button-border-secondary</code> - Secondary button borders</li>
                        <li><code>--preparing-pets-button-text-primary</code> - Primary button text</li>
                        <li><code>--preparing-pets-button-text-secondary</code> - Secondary button text</li>
                        <li><code>--preparing-pets-button-header-primary</code> - Primary button headers</li>
                        <li><code>--preparing-pets-button-header-secondary</code> - Secondary button headers</li>
                    </ul>
                </div>
                
                <div class="css-variables-section">
                    <h5>Status Colors</h5>
                    <ul class="css-variables-list">
                        <li><code>--preparing-pets-status-background-primary</code> - Primary status background</li>
                        <li><code>--preparing-pets-status-background-secondary</code> - Secondary status background</li>
                        <li><code>--preparing-pets-status-border-primary</code> - Primary status borders</li>
                        <li><code>--preparing-pets-status-border-secondary</code> - Secondary status borders</li>
                        <li><code>--preparing-pets-status-text-primary</code> - Primary status text</li>
                        <li><code>--preparing-pets-status-text-secondary</code> - Secondary status text</li>
                        <li><code>--preparing-pets-status-header-primary</code> - Primary status headers</li>
                        <li><code>--preparing-pets-status-header-secondary</code> - Secondary status headers</li>
                    </ul>
                </div>
            </div>
            
            <div class="css-reusable-classes">
                <h4>Reusable CSS Classes</h4>
                <p>Use these predefined classes to quickly apply the color system:</p>
                
                <div class="css-classes-grid">
                    <div class="css-classes-section">
                        <h5>Website Classes</h5>
                        <ul class="css-classes-list">
                            <li><code>.pp-website</code> - Website container</li>
                            <li><code>.pp-website-bg-primary</code> - Primary website background</li>
                            <li><code>.pp-website-bg-secondary</code> - Secondary website background</li>
                            <li><code>.pp-website-border-primary</code> - Primary website border</li>
                            <li><code>.pp-website-text-primary</code> - Primary website text</li>
                            <li><code>.pp-website-text-secondary</code> - Secondary website text</li>
                            <li><code>.pp-website-header-primary</code> - Primary website header</li>
                        </ul>
                    </div>
                    
                    <div class="css-classes-section">
                        <h5>Section Classes</h5>
                        <ul class="css-classes-list">
                            <li><code>.pp-section</code> - Section container</li>
                            <li><code>.pp-section-bg-primary/.pp-section-bg-secondary</code> - Section backgrounds</li>
                            <li><code>.pp-section-border-primary/.pp-section-border-secondary</code> - Section borders</li>
                            <li><code>.pp-section-text-primary/.pp-section-text-secondary</code> - Section text</li>
                            <li><code>.pp-section-header-primary/.pp-section-header-secondary</code> - Section headers</li>
                        </ul>
                    </div>
                    
                    <div class="css-classes-section">
                        <h5>Card Classes</h5>
                        <ul class="css-classes-list">
                            <li><code>.pp-card</code> - Card container</li>
                            <li><code>.pp-card-bg-primary/.pp-card-bg-secondary</code> - Card backgrounds</li>
                            <li><code>.pp-card-border-primary/.pp-card-border-secondary</code> - Card borders</li>
                            <li><code>.pp-card-text-primary/.pp-card-text-secondary</code> - Card text</li>
                            <li><code>.pp-card-header-primary/.pp-card-header-secondary</code> - Card headers</li>
                        </ul>
                    </div>
                    
                    <div class="css-classes-section">
                        <h5>Button Classes</h5>
                        <ul class="css-classes-list">
                            <li><code>.pp-button</code> - Button container</li>
                            <li><code>.pp-button-bg-primary/.pp-button-bg-secondary</code> - Button backgrounds</li>
                            <li><code>.pp-button-border-primary/.pp-button-border-secondary</code> - Button borders</li>
                            <li><code>.pp-button-text-primary/.pp-button-text-secondary</code> - Button text</li>
                        </ul>
                    </div>
                    
                    <div class="css-classes-section">
                        <h5>Status Classes</h5>
                        <ul class="css-classes-list">
                            <li><code>.pp-status</code> - Status container</li>
                            <li><code>.pp-status-bg-primary/.pp-status-bg-secondary</code> - Status backgrounds</li>
                            <li><code>.pp-status-text-primary/.pp-status-text-secondary</code> - Status text</li>
                        </ul>
                    </div>
                    
                    <div class="css-classes-section">
                        <h5>Typography Size Classes</h5>
                        <ul class="css-classes-list">
                            <li><code>.pp-text-size-large</code> - Large text (24px)</li>
                            <li><code>.pp-text-size-medium</code> - Medium text (20px)</li>
                            <li><code>.pp-text-size-small</code> - Small text (16px)</li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <div class="css-usage-examples">
                <h5>Usage Examples</h5>
                <div class="code-example">
                    <strong>CSS Variables:</strong>
                    <pre><code>.my-element {
    background: var(--preparing-pets-website-background-primary);
    color: var(--preparing-pets-website-text-primary);
    border: 1px solid var(--preparing-pets-website-border-primary);
}</code></pre>
                </div>
                <div class="code-example">
                    <strong>CSS Classes:</strong>
                    <pre><code>&lt;div class="pp-section pp-section-bg-primary pp-section-border-primary"&gt;
    &lt;h2 class="pp-section-header-primary pp-text-size-medium"&gt;Section Title&lt;/h2&gt;
    &lt;p class="pp-section-text-primary"&gt;Section content&lt;/p&gt;
&lt;/div&gt;</code></pre>
                </div>
                <div class="code-example">
                    <strong>With Fallbacks:</strong>
                    <pre><code>.my-button {
    background: var(--preparing-pets-button-background-primary, #007bff);
    color: var(--preparing-pets-button-text-primary, white);
}</code></pre>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Generate preview CSS with comprehensive color system and reusable classes
     * 
     * @param array $colors Colors array
     * @return string CSS styles
     */
    private function generate_preview_css($colors) {
        // Generate CSS variables
        $css = ':root {';
        foreach ($colors as $key => $color) {
            $css .= "--preparing-pets-{$key}: {$color};";
        }
        $css .= '}';
        
        // Generate reusable CSS classes for the 5-area system
        $css .= '
        /* Website Classes */
        .pp-website { position: relative; }
        .pp-website-bg-primary { background: var(--preparing-pets-website-background-primary) !important; }
        .pp-website-bg-secondary { background: var(--preparing-pets-website-background-secondary) !important; }
        .pp-website-border-primary { border-color: var(--preparing-pets-website-border-primary) !important; }
        .pp-website-border-secondary { border-color: var(--preparing-pets-website-border-secondary) !important; }
        .pp-website-border-primary-bottom { border-bottom: 2px solid var(--preparing-pets-website-border-primary) !important; }
        .pp-website-text-primary { color: var(--preparing-pets-website-text-primary) !important; }
        .pp-website-text-secondary { color: var(--preparing-pets-website-text-secondary) !important; }
        .pp-website-header-primary { color: var(--preparing-pets-website-header-primary) !important; }
        .pp-website-header-secondary { color: var(--preparing-pets-website-header-secondary) !important; }
        
        /* Section Classes */
        .pp-section { position: relative; }
        .pp-section-bg-primary { background: var(--preparing-pets-section-background-primary) !important; }
        .pp-section-bg-secondary { background: var(--preparing-pets-section-background-secondary) !important; }
        .pp-section-border-primary { border: 1px solid var(--preparing-pets-section-border-primary) !important; }
        .pp-section-border-secondary { border: 1px solid var(--preparing-pets-section-border-secondary) !important; }
        .pp-section-text-primary { color: var(--preparing-pets-section-text-primary) !important; }
        .pp-section-text-secondary { color: var(--preparing-pets-section-text-secondary) !important; }
        .pp-section-header-primary { color: var(--preparing-pets-section-header-primary) !important; }
        .pp-section-header-secondary { color: var(--preparing-pets-section-header-secondary) !important; }
        
        /* Card Classes */
        .pp-card { position: relative; }
        .pp-card-bg-primary { background: var(--preparing-pets-card-background-primary) !important; }
        .pp-card-bg-secondary { background: var(--preparing-pets-card-background-secondary) !important; }
        .pp-card-border-primary { border: 1px solid var(--preparing-pets-card-border-primary) !important; }
        .pp-card-border-secondary { border: 1px solid var(--preparing-pets-card-border-secondary) !important; }
        .pp-card-text-primary { color: var(--preparing-pets-card-text-primary) !important; }
        .pp-card-text-secondary { color: var(--preparing-pets-card-text-secondary) !important; }
        .pp-card-header-primary { color: var(--preparing-pets-card-header-primary) !important; }
        .pp-card-header-secondary { color: var(--preparing-pets-card-header-secondary) !important; }
        
        /* Button Classes */
        .pp-button { position: relative; }
        .pp-button-bg-primary { background: var(--preparing-pets-button-background-primary) !important; }
        .pp-button-bg-secondary { background: var(--preparing-pets-button-background-secondary) !important; }
        .pp-button-border-primary { border: 1px solid var(--preparing-pets-button-border-primary) !important; }
        .pp-button-border-secondary { border: 1px solid var(--preparing-pets-button-border-secondary) !important; }
        .pp-button-text-primary { color: var(--preparing-pets-button-text-primary) !important; }
        .pp-button-text-secondary { color: var(--preparing-pets-button-text-secondary) !important; }
        .pp-button-header-primary { color: var(--preparing-pets-button-header-primary) !important; }
        .pp-button-header-secondary { color: var(--preparing-pets-button-header-secondary) !important; }
        
        /* Status Classes */
        .pp-status { position: relative; }
        .pp-status-bg-primary { background: var(--preparing-pets-status-background-primary) !important; }
        .pp-status-bg-secondary { background: var(--preparing-pets-status-background-secondary) !important; }
        .pp-status-border-primary { border: 1px solid var(--preparing-pets-status-border-primary) !important; }
        .pp-status-border-secondary { border: 1px solid var(--preparing-pets-status-border-secondary) !important; }
        .pp-status-text-primary { color: var(--preparing-pets-status-text-primary) !important; }
        .pp-status-text-secondary { color: var(--preparing-pets-status-text-secondary) !important; }
        .pp-status-header-primary { color: var(--preparing-pets-status-header-primary) !important; }
        .pp-status-header-secondary { color: var(--preparing-pets-status-header-secondary) !important; }
        
        /* Typography Size Classes */
        .pp-text-size-large { font-size: 24px !important; }
        .pp-text-size-medium { font-size: 20px !important; }
        .pp-text-size-small { font-size: 16px !important; }
        
        /* Preview-specific layout styles */
        #preparing-pets-color-preview .preview-container {
            border-radius: 8px;
            overflow: hidden;
        }
        
        #preparing-pets-color-preview .preview-page {
            padding: 20px;
            min-height: 400px;
        }
        
        #preparing-pets-color-preview .preview-header {
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        
        #preparing-pets-color-preview .preview-title {
            margin: 0 0 10px 0;
            font-size: 24px;
        }
        
        #preparing-pets-color-preview .preview-nav {
            display: flex;
            gap: 15px;
        }
        
        #preparing-pets-color-preview .preview-link {
            text-decoration: none;
            padding: 5px 10px;
            border-radius: 4px;
            transition: background-color 0.2s;
        }
        
        #preparing-pets-color-preview .preview-link:hover {
            background: var(--preparing-pets-section-background-primary);
        }
        
        #preparing-pets-color-preview .preview-section {
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 8px;
        }
        
        #preparing-pets-color-preview .preview-heading {
            margin: 0 0 15px 0;
            font-size: 20px;
        }
        
        #preparing-pets-color-preview .preview-text {
            margin: 0 0 10px 0;
        }
        
        #preparing-pets-color-preview .preview-text-secondary {
            margin: 0 0 15px 0;
        }
        
        #preparing-pets-color-preview .preview-card {
            padding: 15px;
            border-radius: 6px;
            margin: 15px 0;
        }
        
        #preparing-pets-color-preview .preview-card-title {
            margin: 0 0 10px 0;
            font-size: 16px;
        }
        
        #preparing-pets-color-preview .preview-card-text {
            margin: 0 0 15px 0;
        }
        
        #preparing-pets-color-preview .preview-button {
            padding: 8px 16px;
            border: none;
            border-radius: 4px;
            margin-right: 10px;
            cursor: pointer;
            font-size: 14px;
        }
        
        #preparing-pets-color-preview .preview-cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 15px;
            margin: 15px 0;
        }
        
        #preparing-pets-color-preview .preview-buttons-section {
            margin-top: 20px;
        }
        
        #preparing-pets-color-preview .preview-buttons-grid {
            display: flex;
            gap: 10px;
            margin-top: 10px;
        }
        
        #preparing-pets-color-preview .preview-status-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 10px;
            margin-top: 15px;
        }
        
        #preparing-pets-color-preview .preview-status {
            padding: 10px 15px;
            border-radius: 4px;
            text-align: center;
            font-weight: 500;
        }
        
        #preparing-pets-color-preview .preview-typography-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 15px;
        }
        
        #preparing-pets-color-preview .typography-demo {
            padding: 15px;
            border-radius: 6px;
        }
        ';
        
        return $css;
    }
    
    /**
     * Inject CSS variables into frontend
     */
    public function inject_css_variables() {
        if (!self::is_enabled()) {
            return;
        }
        
        $colors = get_option($this->option_name, $this->default_colors);
        
        echo '<style type="text/css" id="preparing-pets-theme-colors">' . "\n";
        echo ':root {' . "\n";
        foreach ($colors as $key => $color) {
            echo "  --preparing-pets-{$key}: {$color};\n";
        }
        echo '}' . "\n";
        echo '</style>' . "\n";
    }

    /**
     * Enqueue frontend styles for reusable classes
     */
    public function enqueue_frontend_styles() {
        if (!self::is_enabled()) {
            return;
        }
        
        wp_enqueue_style(
            'preparing-pets-core-frontend-colors',
            plugin_dir_url(__FILE__) . 'assets/css/preparing-pets-core-frontend-colors.css',
            array(),
            filemtime(plugin_dir_path(__FILE__) . 'assets/css/preparing-pets-core-frontend-colors.css')
        );
    }
}

