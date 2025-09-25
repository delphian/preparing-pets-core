<?php
/**
 * Core Database Manager
 * 
 * @package Preparing_Pets\Core\DB
 * @since 1.0.0
 * @author Preparing Pets
 */

namespace Preparing_Pets\Core\DB;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Database manager for the core plugin
 */
final class CoreDBManager {
    
    private static ?CoreDBManager $instance = null;
    private ?SchemaManager $schema_manager = null;
    
    /**
     * Constructor
     */
    private function __construct() {
        // Initialize when all plugins are loaded, after the main init
        add_action('plugins_loaded', [$this, 'init_schema_manager'], 10);
        
        // Note: Database updates are now handled via manual migrations in the Database admin tab
        // No automatic notices needed - users control migrations manually
        
        // Initialize bootstrap hooks
        Bootstrap::init();
    }
    
    /**
     * Get singleton instance
     * 
     * @return CoreDBManager
     */
    public static function getInstance(): CoreDBManager {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Initialize the schema manager
     * 
     * @return void
     */
    public function init_schema_manager(): void {
        if ($this->schema_manager !== null) {
            return;
        }
        
        // Ensure all required classes are loaded
        if (!interface_exists('\Preparing_Pets\Core\DB\Migration')) {
            error_log('[Preparing Pets Core DB] Migration interface not loaded - schema manager initialization skipped');
            return;
        }
        
        // NOTE: Plugin registration is now handled in the main plugin file
        // This eliminates duplicate registration and follows the documented pattern
        
        // Initialize the migration system
        Bootstrap::init();
        
        // Get the schema manager
        $this->schema_manager = Bootstrap::getPluginSchemaManager('preparing_pets_core');
        
        if ($this->schema_manager) {
            Bootstrap::registerManager('preparing_pets_core', $this->schema_manager);
            
            // Check if this is an initial install (no migration history table exists)
            global $wpdb;
            $history_table = $wpdb->prefix . 'prep_ppc_migration_history';
            $history_exists = $wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $history_table));
            
            if (!$history_exists) {
                // Initial install: Tables will be created by activation hook
                error_log('[Preparing Pets Core DB] Initial install detected (no migration history) - tables will be created by activation hook');
            } else {
                // Existing install: Leave migrations pending for manual execution
                $pending_versions = $this->schema_manager->getPendingMigrationVersions();
                if (!empty($pending_versions)) {
                    error_log('[Preparing Pets Core DB] Pending migrations detected: ' . implode(', ', $pending_versions));
                }
            }
        }
    }
    
    /**
     * Create initial tables if needed (called from plugin activation hook)
     * 
     * @param bool $network_wide Whether activation is network-wide
     * @return void
     */
    public static function createInitialTablesIfNeeded(bool $network_wide = false): void {
        if (is_multisite() && $network_wide) {
            // Handle network activation
            $sites = get_sites(['number' => 0]);
            foreach ($sites as $site) {
                switch_to_blog((int)$site->blog_id);
                self::createInitialTablesForCurrentSite();
                restore_current_blog();
            }
        } else {
            // Handle single site activation
            self::createInitialTablesForCurrentSite();
        }
    }
    
    /**
     * Create initial tables for the current site
     * 
     * @return void
     */
    private static function createInitialTablesForCurrentSite(): void {
        global $wpdb;
        
        // Check if this is an initial install (no migration history table exists)
        $history_table = $wpdb->prefix . 'prep_ppc_migration_history';
        $history_exists = $wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $history_table));
        
        if (!$history_exists) {
            error_log('[Preparing Pets Core DB] Plugin activation: No migration history table found - creating initial tables');
            self::createInitialTables($wpdb);
        } else {
            error_log('[Preparing Pets Core DB] Plugin activation: Migration history table exists - skipping initial creation');
        }
    }
    
    /**
     * Create initial tables with complete schema (for fresh installs)
     * 
     * @param \wpdb $wpdb WordPress database object
     * @return void
     */
    private static function createInitialTables(\wpdb $wpdb): void {
        error_log('[Preparing Pets Core DB] Creating initial tables with complete schema');
        
        $charset_collate = $wpdb->get_charset_collate();
        
        // Create migration history table first
        $history_table = $wpdb->prefix . 'prep_ppc_migration_history';
        $history_sql = "CREATE TABLE `{$history_table}` (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            plugin_slug VARCHAR(100) NOT NULL,
            migration_class VARCHAR(255) NOT NULL,
            migration_file VARCHAR(255) NOT NULL,
            target_version VARCHAR(20) NOT NULL,
            completed_at DATETIME NOT NULL,
            execution_time_ms INT UNSIGNED NULL,
            PRIMARY KEY (id),
            KEY idx_plugin_slug (plugin_slug),
            KEY idx_target_version (target_version),
            KEY idx_completed_at (completed_at)
        ) {$charset_collate};";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($history_sql);
        
        // Create identities table with complete schema (including user_agent and ip_address)
        $identities_table = $wpdb->prefix . 'prep_ppc_anon_identities';
        $identities_sql = "CREATE TABLE `{$identities_table}` (
            anon_id CHAR(36) NOT NULL,
            user_id BIGINT UNSIGNED NULL,
            created_at DATETIME NOT NULL,
            last_seen_at DATETIME NOT NULL,
            
            -- Legacy hashed fields (for backward compatibility)
            ua_hash CHAR(64) NULL,
            ip_hash CHAR(64) NULL,
            
            -- Plain text network data
            user_agent TEXT NULL COMMENT 'Full user agent string',
            ip_address VARCHAR(45) NULL COMMENT 'IP address (IPv4 or IPv6)',
            
            -- Browser & Device Intelligence
            browser_name VARCHAR(50) NULL COMMENT 'Browser name (Chrome, Firefox, Safari, etc)',
            browser_version VARCHAR(20) NULL COMMENT 'Browser version number',
            os_name VARCHAR(50) NULL COMMENT 'Operating system name',
            os_version VARCHAR(20) NULL COMMENT 'Operating system version',
            device_type ENUM('desktop', 'mobile', 'tablet', 'unknown') DEFAULT 'unknown' COMMENT 'Device category',
            screen_width SMALLINT UNSIGNED NULL COMMENT 'Screen width in pixels',
            screen_height SMALLINT UNSIGNED NULL COMMENT 'Screen height in pixels',
            viewport_width SMALLINT UNSIGNED NULL COMMENT 'Browser viewport width',
            viewport_height SMALLINT UNSIGNED NULL COMMENT 'Browser viewport height',
            
            -- Location Intelligence
            country_code CHAR(2) NULL COMMENT 'ISO country code',
            region VARCHAR(100) NULL COMMENT 'State/region name',
            city VARCHAR(100) NULL COMMENT 'City name',
            timezone VARCHAR(50) NULL COMMENT 'Timezone identifier',
            timezone_offset SMALLINT NULL COMMENT 'Timezone offset in minutes from UTC',

            -- Language & Referrer
            language VARCHAR(10) NULL COMMENT 'Browser language code',
            languages TEXT NULL COMMENT 'Comma-separated language preferences',
            referrer_domain VARCHAR(255) NULL COMMENT 'Referring domain',
            landing_page VARCHAR(500) NULL COMMENT 'Landing page URL',
            last_page VARCHAR(500) NULL COMMENT 'Most recent page visited',
            
            -- UTM Campaign Tracking
            utm_source VARCHAR(100) NULL COMMENT 'UTM campaign source',
            utm_medium VARCHAR(50) NULL COMMENT 'UTM campaign medium',
            utm_campaign VARCHAR(100) NULL COMMENT 'UTM campaign name',
            utm_term VARCHAR(100) NULL COMMENT 'UTM campaign term',
            utm_content VARCHAR(100) NULL COMMENT 'UTM campaign content',
            
            -- Technical Capabilities
            color_depth TINYINT UNSIGNED NULL COMMENT 'Screen color depth',
            has_touch BOOLEAN DEFAULT NULL COMMENT 'Device supports touch input',
            has_webgl BOOLEAN DEFAULT NULL COMMENT 'Browser supports WebGL',
            has_localstorage BOOLEAN DEFAULT NULL COMMENT 'Browser supports localStorage',
            connection_type VARCHAR(20) NULL COMMENT 'Network connection type',
            connection_downlink DECIMAL(5,2) NULL COMMENT 'Effective downlink Mbps',
            connection_rtt SMALLINT UNSIGNED NULL COMMENT 'Effective round trip time in ms',
            connection_save_data BOOLEAN DEFAULT NULL COMMENT 'Data saver preference',
            pixel_density DECIMAL(4,2) NULL COMMENT 'Device pixel density',

            -- Extended Technical Details
            hardware_concurrency TINYINT UNSIGNED NULL COMMENT 'Logical CPU cores',
            device_memory TINYINT UNSIGNED NULL COMMENT 'Approximate device memory in GB',
            max_touch_points TINYINT UNSIGNED NULL COMMENT 'Maximum simultaneous touch points',
            pointer_primary VARCHAR(20) NULL COMMENT 'Primary pointer type',
            pointer_alternate VARCHAR(20) NULL COMMENT 'Alternate pointer type',
            hover_support VARCHAR(20) NULL COMMENT 'Hover capability description',

            ua_brands TEXT NULL COMMENT 'User agent brand list (JSON)',
            ua_platform VARCHAR(100) NULL COMMENT 'User agent platform',

            prefers_color_scheme VARCHAR(20) NULL COMMENT 'Color scheme preference',
            prefers_reduced_motion BOOLEAN DEFAULT NULL COMMENT 'Prefers reduced motion',
            prefers_contrast VARCHAR(20) NULL COMMENT 'Contrast preference',
            prefers_reduced_transparency BOOLEAN DEFAULT NULL COMMENT 'Prefers reduced transparency',
            display_mode VARCHAR(20) NULL COMMENT 'Display mode (browser/standalone)',
            notification_permission VARCHAR(20) NULL COMMENT 'Notification permission state',
            is_online BOOLEAN DEFAULT NULL COMMENT 'Navigator online state',
            is_automation BOOLEAN DEFAULT NULL COMMENT 'Automation (webdriver) flag',
            bluetooth_available BOOLEAN DEFAULT NULL COMMENT 'Bluetooth API availability',
            usb_available BOOLEAN DEFAULT NULL COMMENT 'USB API availability',
            xr_available BOOLEAN DEFAULT NULL COMMENT 'WebXR availability',

            PRIMARY KEY (anon_id),
            KEY idx_user_id (user_id),
            KEY idx_created_at (created_at),
            KEY idx_last_seen (last_seen_at),
            KEY idx_device_type (device_type),
            KEY idx_browser_name (browser_name),
            KEY idx_os_name (os_name),
            KEY idx_country_code (country_code),
            KEY idx_utm_source (utm_source),
            KEY idx_utm_medium (utm_medium),
            KEY idx_utm_campaign (utm_campaign),
            KEY idx_referrer_domain (referrer_domain),
            KEY idx_landing_page (landing_page(191)),
            KEY idx_last_page (last_page(191)),
            KEY idx_connection_type (connection_type)
        ) {$charset_collate};";
        
        dbDelta($identities_sql);
        
        // Create traits table
        $traits_table = $wpdb->prefix . 'prep_ppc_anon_traits';
        $traits_sql = "CREATE TABLE `{$traits_table}` (
            anon_id CHAR(36) NOT NULL,
            trait_key VARCHAR(128) NOT NULL,
            trait_value LONGTEXT NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY (anon_id, trait_key),
            KEY idx_anon_id (anon_id),
            KEY idx_trait_key (trait_key),
            KEY idx_updated (updated_at)
        ) {$charset_collate};";
        
        dbDelta($traits_sql);
        
        // Create events table
        $events_table = $wpdb->prefix . 'prep_ppc_anon_events';
        $events_sql = "CREATE TABLE `{$events_table}` (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            anon_id CHAR(36) NOT NULL,
            user_id BIGINT UNSIGNED NULL,
            event VARCHAR(128) NOT NULL,
            properties LONGTEXT NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY idx_anon_id (anon_id),
            KEY idx_user_id (user_id),
            KEY idx_event (event),
            KEY idx_created (created_at),
            KEY idx_anon_event (anon_id, event),
            KEY idx_anon_created (anon_id, created_at)
        ) {$charset_collate};";
        
        dbDelta($events_sql);
        
        // Set initial schema version in the Core SDK (even for unregistered plugin)
        $migration_manager = \Preparing_Pets\Core\DB\PluginMigrationManager::getInstance();
        $plugin_data = get_plugin_data(WP_PLUGIN_DIR . '/preparing-pets-core/preparing-pets-core.php');
        $plugin_version = $plugin_data['Version'] ?? '0.0.0';
        
        // Try to get registered SchemaManager first, fallback to unregistered
        $schema_manager = $migration_manager->getSchemaManager('preparing_pets_core');
        if (!$schema_manager) {
            $schema_manager = $migration_manager->getSchemaManagerForUnregisteredPlugin('preparing_pets_core', $plugin_version);
        }
        
        if ($schema_manager) {
            $schema_manager->setVersion($plugin_version);
            error_log('[Preparing Pets Core DB] Initial schema version set to: ' . $plugin_version);
        } else {
            error_log('[Preparing Pets Core DB] ERROR: Could not create SchemaManager - cannot set initial version');
        }
        
        error_log('[Preparing Pets Core DB] Initial tables created successfully with complete schema');
    }
    
    /**
     * Load all migrations
     * 
     * @return array Array of Migration instances
     */
    private function load_migrations(): array {
        $migrations = [];
        
        // No legacy migrations to load - initial schema handled by activation hook
        // Future migrations will be loaded from the registered migration directory
        
        // Debug: Total migrations count message removed
        return $migrations;
    }
    
    /**
     * Check if identity migration should run even if feature is disabled
     * 
     * This allows tables to be created on activation, then enabled later
     * 
     * @return bool True if migration should run
     */
    private function should_run_identity_migration(): bool {
        // Run migration if we're in the activation process or if tables don't exist
        global $wpdb;
        
        $identities_table = $wpdb->prefix . 'prep_ppc_anon_identities';
        $table_exists = $wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $identities_table));
        
        return empty($table_exists);
    }
    
    /**
     * Get schema manager
     * 
     * @return SchemaManager|null Schema manager instance
     */
    public function getSchemaManager(): ?SchemaManager {
        return $this->schema_manager;
    }
    
    /**
     * Get migration status
     * 
     * @return array Migration status information
     */
    public function getStatus(): array {
        if (!$this->schema_manager) {
            return ['error' => 'Schema manager not initialized'];
        }
        
        return [
            'current_version' => $this->schema_manager->getCurrentVersion(),
            'latest_version' => $this->schema_manager->getLatestVersion(),
            'up_to_date' => $this->schema_manager->isUpToDate(),
            'pending_migrations' => $this->schema_manager->getPendingMigrationVersions()
        ];
    }
    
    /**
     * Force run migrations (for admin use)
     * 
     * @return array Result of migration attempt
     */
    public function forceMigrate(): array {
        if (!$this->schema_manager) {
            return ['success' => false, 'error' => 'Schema manager not initialized'];
        }
        
        try {
            global $wpdb;
            $this->schema_manager->maybeMigrate($wpdb);
            
            return [
                'success' => true,
                'message' => 'Migrations completed successfully',
                'status' => $this->getStatus()
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'status' => $this->getStatus()
            ];
        }
    }
    
    
    /**
     * Get current plugin version from the main plugin file
     * 
     * @return string Plugin version number
     */
    private function getPluginVersion(): string {
        // Get the main plugin file path
        $plugin_file = plugin_dir_path(dirname(__FILE__, 3)) . 'preparing-pets-core.php';
        
        if (!file_exists($plugin_file)) {
            error_log('[Preparing Pets Core DB] Plugin file not found: ' . $plugin_file);
            return '1.0.0'; // Fallback version
        }
        
        // Read the plugin header to extract version
        $plugin_data = get_file_data($plugin_file, [
            'Version' => 'Version'
        ]);
        
        $version = $plugin_data['Version'] ?? '1.0.0';
        
        // error_log('[Preparing Pets Core DB] Plugin version detected: ' . $version);
        
        return $version;
    }
}
