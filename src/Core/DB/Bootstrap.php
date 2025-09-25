<?php
/**
 * Database Migration Bootstrap
 * 
 * @package Preparing_Pets_Core\DB
 * @since 1.0.0
 * @author Preparing Pets
 */

namespace Preparing_Pets\Core\DB;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Bootstrap class for managing migration lifecycle hooks
 */
final class Bootstrap {
    
    private static $managers = [];
    private static ?PluginMigrationManager $migration_manager = null;
    
    /**
     * Register a schema manager
     * 
     * @param string $slug Plugin slug
     * @param SchemaManager $manager Schema manager instance
     * @return void
     */
    public static function registerManager(string $slug, SchemaManager $manager): void {
        self::$managers[$slug] = $manager;
    }
    
    /**
     * Get registered schema manager
     * 
     * @param string $slug Plugin slug
     * @return SchemaManager|null Schema manager or null if not found
     */
    public static function getManager(string $slug): ?SchemaManager {
        return self::$managers[$slug] ?? null;
    }
    
    /**
     * Initialize the migration system and fire registration hook
     * 
     * NOTE: Migrations are now MANUAL ONLY and must be invoked by the admin.
     * Automatic migration triggers have been disabled for better control and safety.
     * 
     * @return void
     */
    public static function init(): void {
        // Initialize migration manager
        self::$migration_manager = PluginMigrationManager::getInstance();
        
        // Fire hook for plugins to register their migrations
        do_action('preparing_pets_register_migrations', self::$migration_manager);
        
        // DISABLED: Automatic migration triggers
        // Migrations are now manual-only and must be run via the Database admin tab
        // 
        // add_action('admin_init', [self::class, 'maybeMigrateCurrentSite']);
        // add_action('upgrader_process_complete', [self::class, 'maybeAfterUpdate'], 10, 2);
        // add_action('wp_initialize_site', [self::class, 'maybeOnNewSite'], 10, 2);
    }
    
    /**
     * Get the migration manager instance
     * 
     * @return PluginMigrationManager
     */
    public static function getMigrationManager(): PluginMigrationManager {
        if (self::$migration_manager === null) {
            self::$migration_manager = PluginMigrationManager::getInstance();
        }
        return self::$migration_manager;
    }
    
    /**
     * Register a plugin with the migration system (legacy method for backward compatibility)
     * 
     * @param string $plugin_slug Plugin identifier
     * @param string $plugin_version Current plugin version
     * @param string $migration_directory Path to migration files
     * @param string $migration_namespace Namespace for migration classes
     * @param string $plugin_file Main plugin file path (for activation hooks)
     * @return void
     */
    public static function registerPlugin(
        string $plugin_slug,
        string $plugin_version,
        string $migration_directory,
        string $migration_namespace = '',
        string $plugin_file = ''
    ): void {
        $manager = self::getMigrationManager();
        $manager->registerPlugin($plugin_slug, $plugin_version, $migration_directory, $migration_namespace, $plugin_file);
    }
    
    /**
     * Get plugin schema manager
     * 
     * @param string $plugin_slug Plugin identifier
     * @return SchemaManager|null
     */
    public static function getPluginSchemaManager(string $plugin_slug): ?SchemaManager {
        $manager = self::getMigrationManager();
        return $manager->getSchemaManager($plugin_slug);
    }
    
    /**
     * Run migration for a specific plugin
     * 
     * @param string $plugin_slug Plugin identifier
     * @param bool $network_wide Whether to run network-wide
     * @return void
     */
    public static function runPluginMigration(string $plugin_slug, bool $network_wide = false): void {
        $manager = self::getMigrationManager();
        $manager->runPluginMigration($plugin_slug, $network_wide);
    }
    
    /**
     * Run migration across all sites (for multisite)
     * 
     * @param string $method Method to call
     * @param bool $network_wide Whether to run network-wide
     * @return void
     */
    public static function runAllSites(string $method, bool $network_wide): void {
        if (is_multisite() && $network_wide) {
            $sites = get_sites(['number' => 0]);
            foreach ($sites as $site) {
                switch_to_blog((int)$site->blog_id);
                try {
                    self::$method();
                } catch (\Exception $e) {
                    error_log("Migration failed on site {$site->blog_id}: " . $e->getMessage());
                } finally {
                    restore_current_blog();
                }
            }
        } else {
            self::$method();
        }
    }
    
    /**
     * Maybe migrate current site
     * 
     * @return void
     */
    public static function maybeMigrateCurrentSite(): void {
        global $wpdb;
        
        foreach (self::$managers as $slug => $manager) {
            try {
                $manager->maybeMigrate($wpdb);
            } catch (\Exception $e) {
                error_log("Migration failed for {$slug}: " . $e->getMessage());
            }
        }
    }
    
    /**
     * Handle post-update migration check
     * 
     * @param mixed $upgrader WP_Upgrader instance
     * @param array $hook_extra Extra data about the upgrade
     * @return void
     */
    public static function maybeAfterUpdate($upgrader, array $hook_extra): void {
        if (!empty($hook_extra['type']) && $hook_extra['type'] === 'plugin') {
            // Check if any of our registered plugins were updated
            $updated_plugins = $hook_extra['plugins'] ?? [];
            
            foreach ($updated_plugins as $plugin) {
                // Extract plugin slug from plugin path
                $plugin_slug = dirname($plugin);
                
                if (isset(self::$managers[$plugin_slug])) {
                    self::maybeMigrateCurrentSite();
                    break;
                }
            }
        }
    }
    
    /**
     * Handle new site creation in multisite
     * 
     * @param \WP_Site $site New site object
     * @return void
     */
    public static function maybeOnNewSite(\WP_Site $site): void {
        switch_to_blog((int)$site->blog_id);
        try {
            self::maybeMigrateCurrentSite();
        } catch (\Exception $e) {
            error_log("Migration failed on new site {$site->blog_id}: " . $e->getMessage());
        } finally {
            restore_current_blog();
        }
    }
    
    /**
     * Get migration status for all registered managers
     * 
     * @return array Status information
     */
    public static function getStatus(): array {
        $status = [];
        
        foreach (self::$managers as $slug => $manager) {
            $status[$slug] = [
                'current_version' => $manager->getCurrentVersion(),
                'latest_version' => $manager->getLatestVersion(),
                'up_to_date' => $manager->isUpToDate(),
                'pending_migrations' => $manager->getPendingMigrations()
            ];
        }
        
        return $status;
    }
    
    
    /**
     * Register activation hooks for a plugin
     * 
     * @param string $plugin_file Plugin file path (__FILE__)
     * @param string $slug Plugin slug
     * @return void
     */
    public static function registerActivationHook(string $plugin_file, string $slug): void {
        register_activation_hook($plugin_file, function($network_wide) use ($slug) {
            $manager = self::getManager($slug);
            if ($manager) {
                self::runAllSites('maybeMigrateCurrentSite', $network_wide);
            }
        });
    }
}