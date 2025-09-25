<?php
/**
 * Identity Management Feature
 *
 * @package Preparing_Pets_Core\Identity
 * @since 1.0.0
 * @author Preparing Pets
 */

namespace Preparing_Pets\Core\Identity;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Identity Management Feature Class
 */
class Identity {

    private static ?Identity $instance = null;
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('init', [$this, 'register_settings']);
        add_action('admin_init', [$this, 'init_admin_page']);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_frontend_assets']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_assets']);
        
        // Initialize core services if feature is enabled
        if ($this->is_enabled()) {
            $this->init_services();
        }

        // Initialize admin page immediately if in admin context
        if (is_admin()) {
            $this->init_admin_page();
        }

        add_action('prep_ppc_identity_settings_saved', function (): void {
            $this->manage_auto_purge_schedule();
        });

        $this->manage_auto_purge_schedule();
    }
    
    /**
     * Get singleton instance
     * 
     * @return Identity
     */
    public static function getInstance(): Identity {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Initialize admin page class to register AJAX actions
     * 
     * @return void
     */
    public function init_admin_page(): void {
        // Load admin page class if not already loaded
        if (!class_exists('\Preparing_Pets\Core\Identity\Admin\IdentityAdminPage')) {
            require_once plugin_dir_path(__FILE__) . 'Admin/IdentityAdminPage.php';
        }

        // Instantiate admin page class to register AJAX actions
        new \Preparing_Pets\Core\Identity\Admin\IdentityAdminPage();
    }
    
    /**
     * Initialize core services
     * 
     * @return void
     */
    private function init_services(): void {
        // Load dependencies
        $this->load_dependencies();
        
        // Initialize identity service
        \Preparing_Pets\Core\Identity\Services\IdentityService::getInstance();

        // Initialize REST API
        \Preparing_Pets\Core\Identity\Rest\Routes::getInstance();
        
        // Schedule cleanup if not already scheduled
        if (!wp_next_scheduled('prep_ppc_identity_cleanup')) {
            wp_schedule_event(time(), 'daily', 'prep_ppc_identity_cleanup');
        }
    }
    
    /**
     * Load required dependencies
     * 
     * @return void
     */
    private function load_dependencies(): void {
        $base_path = plugin_dir_path(__FILE__);
        
        // Load services
        require_once $base_path . 'Services/Cookies.php';
        require_once $base_path . 'Services/Repositories/IdentitiesRepository.php';
        require_once $base_path . 'Services/Repositories/TraitsRepository.php';
        require_once $base_path . 'Services/Repositories/EventsRepository.php';
        require_once $base_path . 'Services/IdentityService.php';
        
        // Load REST API
        require_once $base_path . 'Rest/Controller.php';
        require_once $base_path . 'Rest/Routes.php';
        
        // Load admin if in admin context
        if (is_admin()) {
            require_once $base_path . 'Admin/IdentityAdminPage.php';
        }
    }

    /**
     * Ensure the auto purge cron schedule matches current settings
     *
     * @return void
     */
    private function manage_auto_purge_schedule(): void {
        $identity_enabled = (bool) get_option('prep_ppc_identity_enabled', false);
        $allow_rest = (bool) get_option('prep_ppc_identity_allow_anonymous_rest', false);
        $auto_purge_enabled = (bool) get_option('prep_ppc_identity_auto_purge_non_js', false);
        $hook = 'prep_ppc_identity_purge_non_js';

        $scheduled = wp_next_scheduled($hook);

        if ($identity_enabled && $allow_rest && $auto_purge_enabled) {
            if (!$scheduled) {
                wp_schedule_event(time() + HOUR_IN_SECONDS, 'hourly', $hook);
            }
            return;
        }

        if ($scheduled) {
            do {
                wp_unschedule_event($scheduled, $hook);
                $scheduled = wp_next_scheduled($hook);
            } while ($scheduled);
        }
    }
    
    /**
     * Register settings
     * 
     * @return void
     */
    public function register_settings(): void {
        // Feature enable/disable setting
        register_setting(
            'preparing_pets_core_settings',
            'prep_ppc_identity_enabled',
            [
                'type' => 'boolean',
                'default' => false,
                'sanitize_callback' => [$this, 'sanitize_checkbox']
            ]
        );
        
        // Register identity-specific settings group for the Identity Settings page
        register_setting(
            'prep_ppc_identity_settings',
            'prep_ppc_identity_allow_anonymous_rest',
            [
                'type' => 'boolean',
                'default' => false,
                'sanitize_callback' => [$this, 'sanitize_checkbox']
            ]
        );

        register_setting(
            'prep_ppc_identity_settings',
            'prep_ppc_identity_auto_purge_non_js',
            [
                'type' => 'boolean',
                'default' => false,
                'sanitize_callback' => [$this, 'sanitize_checkbox']
            ]
        );

        register_setting(
            'prep_ppc_identity_settings',
            'prep_ppc_identity_http_only_cookie',
            [
                'type' => 'boolean',
                'default' => false,
                'sanitize_callback' => [$this, 'sanitize_checkbox']
            ]
        );
        
        register_setting(
            'prep_ppc_identity_settings',
            'prep_ppc_identity_retention_days',
            [
                'type' => 'integer',
                'default' => 400,
                'sanitize_callback' => [$this, 'sanitize_retention_days']
            ]
        );
        
        register_setting(
            'prep_ppc_identity_settings',
            'prep_ppc_identity_event_retention_days',
            [
                'type' => 'integer',
                'default' => 90,
                'sanitize_callback' => [$this, 'sanitize_retention_days']
            ]
        );
        
        register_setting(
            'prep_ppc_identity_settings',
            'prep_ppc_identity_excluded_urls',
            [
                'type' => 'string',
                'default' => "wp-cron.php$\nwp-admin\n^/wp-json/\nxmlrpc.php$\nrobots.txt$\n^/sitemap\n/redirected-service-worker.php$\n/redirected-manifest.php$",
                'sanitize_callback' => [$this, 'sanitize_url_exclusions']
            ]
        );
        
        // Add settings section for Core Settings tab (only main enable toggle)
        add_settings_section(
            'prep_ppc_identity_section',
            'Anonymous Identity Settings',
            [$this, 'settings_section_callback'],
            'preparing_pets_core_settings'
        );
        
        // Add only the main enable field to Core Settings
        add_settings_field(
            'prep_ppc_identity_enabled',
            'Enable Anonymous Identity',
            [$this, 'enabled_field_callback'],
            'preparing_pets_core_settings',
            'prep_ppc_identity_section'
        );
    }
    
    /**
     * Enqueue frontend assets
     * 
     * @return void
     */
    public function enqueue_frontend_assets(): void {
        // Skip admin pages
        if (is_admin()) {
            return;
        }
        
        // Skip if feature disabled
        if (!$this->is_enabled()) {
            return;
        }
        
        // Enqueue the frontend JavaScript following our patterns
        wp_enqueue_script(
            'preparing-pets-core-frontend-identity',
            plugin_dir_url(__FILE__) . 'assets/js/preparing-pets-core-frontend-identity.js',
            [], // No dependencies - self-contained
            filemtime(plugin_dir_path(__FILE__) . 'assets/js/preparing-pets-core-frontend-identity.js'),
            true // Load in footer
        );
        
        // Use proper configuration pattern with PreparingPetsConfig
        wp_localize_script('preparing-pets-core-frontend-identity', 'PreparingPetsConfig', [
            'Core' => [
                'Identity' => [
                    'Manager' => [
                        'enabled' => $this->is_enabled(),
                        'restUrl' => esc_url_raw(rest_url('preparing-pets/core/identity/v1/')),
                        'nonce' => wp_create_nonce('wp_rest'),
                        'debug' => defined('WP_DEBUG') && WP_DEBUG,
                        'cookieName' => 'prep_ppc_anon_id',
                        'storageKey' => 'prep_ppc:anon_id',
                        'cookieTtlDays' => apply_filters('prep_ppc_identity_cookie_ttl_days', 400),
                        'cookieSameSite' => apply_filters('prep_ppc_identity_cookie_samesite', 'Lax'),
                        'settings' => [
                            'trackPageViews' => get_option('preparing_pets_core_identity_track_page_views', true),
                            'autoLinkUsers' => get_option('preparing_pets_core_identity_auto_link_users', true)
                        ]
                    ]
                ]
            ]
        ]);
    }
    
    /**
     * Enqueue admin assets
     * 
     * @param string $hook_suffix Current admin page hook
     * @return void
     */
    public function enqueue_admin_assets(string $hook_suffix): void {
        // Only on our admin pages
        if (!in_array($hook_suffix, ['preparing-pets_page_preparing-pets-core', 'admin_page_preparing-pets-core-identity'])) {
            return;
        }
        
        wp_enqueue_script(
            'preparing-pets-core-admin-identity',
            plugin_dir_url(__FILE__) . 'assets/js/preparing-pets-core-admin-identity.js',
            ['jquery'],
            filemtime(plugin_dir_path(__FILE__) . 'assets/js/preparing-pets-core-admin-identity.js'),
            true
        );
        
        wp_enqueue_style(
            'preparing-pets-core-admin-identity',
            plugin_dir_url(__FILE__) . 'assets/css/preparing-pets-core-admin-identity.css',
            [],
            filemtime(plugin_dir_path(__FILE__) . 'assets/css/preparing-pets-core-admin-identity.css')
        );
        
        wp_localize_script('preparing-pets-core-admin-identity', 'prepPpcIdentity', [
            'restUrl' => rest_url('preparing-pets/core/identity/v1/'),
            'nonce' => wp_create_nonce('wp_rest'),
            'strings' => [
                'confirmDelete' => 'Are you sure you want to delete this identity? This action cannot be undone.',
                'confirmBulkDelete' => 'Are you sure you want to delete the selected identities? This action cannot be undone.',
                'confirmPepperRotation' => 'Rotating the hash pepper will make existing hashes invalid. This action cannot be undone. Continue?'
            ]
        ]);
    }
    
    /**
     * Check if identity feature is enabled
     * 
     * @return bool True if enabled
     */
    public function is_enabled(): bool {
        return (bool) get_option('prep_ppc_identity_enabled', false);
    }
    
    /**
     * Render admin page for Identity tab
     * 
     * @return void
     */
    public static function render_admin_page(): void {
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have sufficient permissions to access this page.'));
        }
        
        $instance = self::getInstance();
        
        if (!$instance->is_enabled()) {
            echo '<div class="wrap">';
            echo '<h1>Anonymous Identity Management</h1>';
            echo '<div class="notice notice-warning"><p>The Anonymous Identity feature is currently disabled. Enable it in the Core Settings tab to access identity management features.</p></div>';
            echo '</div>';
            return;
        }
        
        // Load admin page class if not already loaded
        if (!class_exists('\Preparing_Pets\Core\Identity\Admin\IdentityAdminPage')) {
            require_once plugin_dir_path(__FILE__) . 'Admin/IdentityAdminPage.php';
        }

        $admin_page = new \Preparing_Pets\Core\Identity\Admin\IdentityAdminPage();
        $admin_page->render();
    }
    
    /**
     * Settings section callback
     * 
     * @return void
     */
    public function settings_section_callback(): void {
        echo '<p>Master control for the anonymous identity tracking feature. Detailed settings are available on the <a href="' . admin_url('admin.php?page=preparing-pets-core-identity') . '">Identity Management page</a>.</p>';
    }
    
    /**
     * Enabled field callback
     * 
     * @return void
     */
    public function enabled_field_callback(): void {
        $enabled = get_option('prep_ppc_identity_enabled', false);
        ?>
        <label>
            <input type="checkbox" name="prep_ppc_identity_enabled" value="1" <?php checked($enabled, true); ?> />
            Enable anonymous identity tracking
        </label>
        <p class="description">Master switch for the anonymous identity feature. When disabled, all identity functionality is inactive.</p>
        <?php
    }
    
    
    /**
     * Sanitize checkbox value
     * 
     * @param mixed $value The value to sanitize
     * @return bool Sanitized boolean value
     */
    public function sanitize_checkbox($value): bool {
        return !empty($value);
    }
    
    /**
     * Sanitize retention days value
     * 
     * @param mixed $value The value to sanitize
     * @return int Sanitized retention days
     */
    public function sanitize_retention_days($value): int {
        $days = intval($value);
        return max(1, min(3650, $days));
    }
    
    /**
     * Sanitize URL exclusions value
     * 
     * @param mixed $value The value to sanitize
     * @return string Sanitized URL exclusions
     */
    public function sanitize_url_exclusions($value): string {
        if (empty($value)) {
            return '';
        }
        
        $lines = explode("\n", $value);
        $sanitized_lines = [];
        
        foreach ($lines as $line) {
            $line = trim($line);
            if (!empty($line)) {
                // Basic sanitization - remove dangerous characters but allow URL patterns
                $line = preg_replace('/[<>"\']/', '', $line);
                $sanitized_lines[] = $line;
            }
        }
        
        return implode("\n", $sanitized_lines);
    }
}
