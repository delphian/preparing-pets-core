<?php
/**
 * Plugin Migration Manager
 * 
 * @package Preparing_Pets_Core\DB
 * @since 1.0.10
 * @author Preparing Pets
 */

namespace Preparing_Pets\Core\DB;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Manages database migrations for multiple plugins
 */
final class PluginMigrationManager {
    
    private static array $registered_plugins = [];
    private static ?PluginMigrationManager $instance = null;
    
    /**
     * Get singleton instance
     * 
     * @return PluginMigrationManager
     */
    public static function getInstance(): PluginMigrationManager {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Register a plugin with the migration system
     * 
     * @param string $plugin_slug Plugin identifier
     * @param string $plugin_version Current plugin version
     * @param string $migration_directory Path to migration files
     * @param string $migration_namespace Namespace for migration classes
     * @param string $plugin_file Main plugin file path (for activation hooks)
     * @return void
     */
    public function registerPlugin(
        string $plugin_slug,
        string $plugin_version,
        string $migration_directory,
        string $migration_namespace = '',
        string $plugin_file = ''
    ): void {
        self::$registered_plugins[$plugin_slug] = [
            'version' => $plugin_version,
            'migration_dir' => $migration_directory,
            'namespace' => $migration_namespace,
            'plugin_file' => $plugin_file,
            'schema_manager' => null
        ];
        
        // DISABLED: Auto-setup hooks for manual migration control
        // Migrations are now manual-only and must be run via the Database admin tab
        // 
        // if ($plugin_file) {
        //     $this->setupPluginHooks($plugin_slug, $plugin_file);
        // }
    }
    
    /**
     * Get or create SchemaManager for a plugin
     * 
     * @param string $plugin_slug Plugin identifier
     * @return SchemaManager|null
     */
    public function getSchemaManager(string $plugin_slug): ?SchemaManager {
        if (!isset(self::$registered_plugins[$plugin_slug])) {
            return null;
        }
        
        $plugin_data = &self::$registered_plugins[$plugin_slug];
        
        if ($plugin_data['schema_manager'] === null) {
            $migrations = $this->loadPluginMigrations($plugin_slug);
            $logger = new Logger("[{$plugin_slug} DB]");
            
            $plugin_data['schema_manager'] = new SchemaManager(
                $plugin_slug,
                $plugin_data['version'],
                $migrations,
                $logger
            );
        }
        
        return $plugin_data['schema_manager'];
    }
    
    /**
     * Get SchemaManager for unregistered plugin (limited operations only)
     * This allows basic operations like setVersion() during activation hooks
     * 
     * @param string $plugin_slug Plugin identifier
     * @param string $plugin_version Plugin version
     * @return SchemaManager|null
     */
    public function getSchemaManagerForUnregisteredPlugin(string $plugin_slug, string $plugin_version): ?SchemaManager {
        // Create a minimal SchemaManager for unregistered plugins
        $logger = new Logger("[{$plugin_slug} DB]");
        
        return new SchemaManager(
            $plugin_slug,
            $plugin_version,
            [], // Empty migrations array - no migrations available for unregistered plugins
            $logger,
            true // Mark as unregistered to limit operations
        );
    }
    
    /**
     * Auto-discover and load migration files
     * 
     * @param string $plugin_slug Plugin identifier
     * @return array Array of Migration instances
     */
    private function loadPluginMigrations(string $plugin_slug): array {
        $plugin_data = self::$registered_plugins[$plugin_slug];
        $migrations = [];
        
        if (!is_dir($plugin_data['migration_dir'])) {
            return $migrations;
        }
        
        $files = glob($plugin_data['migration_dir'] . '*.php');
        
        foreach ($files as $file) {
            $filename = basename($file, '.php');
            $class_name = $plugin_data['namespace'] ? 
                $plugin_data['namespace'] . '\\' . $filename : 
                $filename;
            
            if (file_exists($file)) {
                require_once $file;
                
                if (class_exists($class_name)) {
                    $migration = new $class_name();
                    if ($migration instanceof Migration) {
                        $migrations[] = $migration;
                    }
                }
            }
        }
        
        // Sort by target version
        usort($migrations, function($a, $b) {
            return version_compare($a->targetVersion(), $b->targetVersion());
        });
        
        return $migrations;
    }
    
    /**
     * Setup WordPress hooks for a plugin
     * 
     * @param string $plugin_slug Plugin identifier
     * @param string $plugin_file Plugin file path
     * @return void
     */
    private function setupPluginHooks(string $plugin_slug, string $plugin_file): void {
        // Activation hook
        register_activation_hook($plugin_file, function($network_wide) use ($plugin_slug) {
            $this->runPluginMigration($plugin_slug, $network_wide);
        });
        
        // Admin init hook for safety net
        add_action('admin_init', function() use ($plugin_slug) {
            $this->maybeRunPluginMigration($plugin_slug);
        });
        
        // Post-update hook
        add_action('upgrader_process_complete', function($upgrader, $hook_extra) use ($plugin_slug) {
            if (!empty($hook_extra['type']) && $hook_extra['type'] === 'plugin') {
                $this->maybeRunPluginMigration($plugin_slug);
            }
        }, 10, 2);
    }
    
    /**
     * Run migration for a specific plugin
     * 
     * @param string $plugin_slug Plugin identifier
     * @param bool $network_wide Whether to run network-wide
     * @return void
     */
    public function runPluginMigration(string $plugin_slug, bool $network_wide = false): void {
        $schema_manager = $this->getSchemaManager($plugin_slug);
        if (!$schema_manager) {
            return;
        }
        
        if (is_multisite() && $network_wide) {
            $sites = get_sites(['number' => 0]);
            foreach ($sites as $site) {
                switch_to_blog((int)$site->blog_id);
                global $wpdb;
                $schema_manager->maybeMigrate($wpdb);
                restore_current_blog();
            }
        } else {
            global $wpdb;
            $schema_manager->maybeMigrate($wpdb);
        }
    }
    
    /**
     * Maybe run migration (safety net)
     * 
     * @param string $plugin_slug Plugin identifier
     * @return void
     */
    public function maybeRunPluginMigration(string $plugin_slug): void {
        $schema_manager = $this->getSchemaManager($plugin_slug);
        if (!$schema_manager) {
            return;
        }
        
        global $wpdb;
        $schema_manager->maybeMigrate($wpdb);
    }
    
    /**
     * Get all registered plugins
     * 
     * @return array Array of plugin slugs
     */
    public function getRegisteredPlugins(): array {
        return array_keys(self::$registered_plugins);
    }
    
    /**
     * Get registered plugin version
     * 
     * @param string $plugin_slug Plugin identifier
     * @return string|null Plugin version or null if not registered
     */
    public function getPluginVersion(string $plugin_slug): ?string {
        return self::$registered_plugins[$plugin_slug]['version'] ?? null;
    }
}
