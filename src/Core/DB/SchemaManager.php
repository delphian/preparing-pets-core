<?php
/**
 * Database Schema Manager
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
 * Main schema manager for handling database migrations
 *
 * This class coordinates execution and recording of migration classes for a
 * single plugin slug. It is considered an internal implementation detail of
 * the Preparing Pets Core plugin / SDK. Third‑party plugins should interact
 * with the migration system via {@see PluginMigrationManager} instead of
 * instantiating or depending directly on this class. Public surface area may
 * change without notice.
 *
 * @internal External code should use PluginMigrationManager for registration
 *           and to obtain a read‑only view of migration status.
 */
final class SchemaManager {
    
    private string $slug;
    private string $latest;
    private array $migrations;
    private Logger $logger;
    private bool $unregistered;
    
    /**
     * Constructor
     * 
     * @param string $slug Plugin slug
     * @param string $latest Latest version
     * @param array $migrations Array of Migration instances
     * @param Logger $logger Logger instance
     * @param bool $unregistered Whether this is for an unregistered plugin (limited operations)
     */
    public function __construct(string $slug, string $latest, array $migrations, Logger $logger, bool $unregistered = false) {
        $this->slug = $slug;
        $this->latest = $latest;
        $this->migrations = $migrations;
        $this->logger = $logger;
        $this->unregistered = $unregistered;
    }
    
    /**
     * Get option key for schema version
     * 
     * @param string $slug Plugin slug
     * @return string Option key
     */
    public static function optionKey(string $slug): string {
        return "{$slug}_db_schema_version";
    }
    
    /**
     * Get migration history table name
     * 
     * @return string Table name
     */
    private function getMigrationHistoryTable(): string {
        global $wpdb;
        return $wpdb->prefix . 'prep_ppc_migration_history';
    }
    
    /**
     * Check if a specific migration has been completed
     * 
     * @param string $migration_class Full migration class name
     * @return bool True if migration has been completed
     */
    private function isMigrationCompleted(string $migration_class): bool {
        global $wpdb;
        
        $table_name = $this->getMigrationHistoryTable();
        
        // Check if migration history table exists
        if (!$this->tableExists($table_name)) {
            return false;
        }
        
        $result = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM `{$table_name}` WHERE plugin_slug = %s AND migration_class = %s",
            $this->slug,
            $migration_class
        ));

        if ((int)$result > 0) {
            return true;
        }

        // Backward compatibility: check for old namespace pattern
        if (strpos($migration_class, '\\Migrations\\') !== false) {
            $old_class = str_replace('\\Migrations\\', '\\', $migration_class);
            $legacy_result = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM `{$table_name}` WHERE plugin_slug = %s AND migration_class = %s",
                $this->slug,
                $old_class
            ));
            return (int)$legacy_result > 0;
        }

        return false;
    }
    
    /**
     * Record a completed migration in the history table
     * 
     * @param string $migration_class Full migration class name
     * @param string $migration_file Migration file path
     * @param string $target_version Target version
     * @param int $execution_time_ms Execution time in milliseconds
     * @return bool Success
     */
    private function recordMigrationCompleted(string $migration_class, string $migration_file, string $target_version, int $execution_time_ms = null): bool {
        global $wpdb;
        
        $table_name = $this->getMigrationHistoryTable();
        $now = current_time('mysql', true);
        
        $result = $wpdb->insert(
            $table_name,
            [
                'plugin_slug' => $this->slug,
                'migration_class' => $migration_class,
                'migration_file' => $migration_file,
                'target_version' => $target_version,
                'completed_at' => $now,
                'execution_time_ms' => $execution_time_ms
            ],
            ['%s', '%s', '%s', '%s', '%s', '%d']
        );
        
        return $result !== false;
    }
    
    /**
     * Check if table exists
     * 
     * @param string $table_name
     * @return bool
     */
    private function tableExists(string $table_name): bool {
        global $wpdb;
        return (bool) $wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $table_name));
    }
    
    /**
     * Maybe run migrations if needed
     * 
     * @param \wpdb $wpdb WordPress database object
     * @return void
     */
    public function maybeMigrate(\wpdb $wpdb): void {
        if ($this->unregistered) {
            $this->logger->error("Cannot run migrations for unregistered plugin: {$this->slug}");
            return;
        }
        
        $key = self::optionKey($this->slug);
        $current = get_option($key, '0.0.0');
        
        // Check if migration history table exists - if not, we need to create it first
        if (!$this->tableExists($this->getMigrationHistoryTable())) {
            $this->maybeMigrateWithHistoryTableCreation($wpdb);
            return;
        }
        
        // Sort migrations by target version ascending
        $migrations = $this->migrations;
        usort($migrations, function($a, $b) {
            return version_compare($a->targetVersion(), $b->targetVersion());
        });
        
        $migrations_run = 0;
        $migrations_ahead_of_plugin = [];
        
        foreach ($migrations as $migration) {
            $target = $migration->targetVersion();
            $migration_class = get_class($migration);
            
            // Check if this specific migration has already been completed
            if ($this->isMigrationCompleted($migration_class)) {
                $this->logger->info("Migration {$migration_class} already completed, skipping");
                continue;
            }
            
            // Check if migration is ahead of plugin version (warning only, don't skip)
            if (version_compare($target, $this->latest, '>')) {
                $migrations_ahead_of_plugin[] = $target;
                $this->logger->warning("Migration {$target} is ahead of plugin version {$this->latest} - running anyway");
            }
            
            $this->logger->info("Processing migration {$migration_class} to version {$target}");
            
            try {
                // Pre-checks/guards
                $inspector = new SchemaInspector($wpdb);
                if (method_exists($migration, 'canRun') && !$migration->canRun($wpdb, $inspector)) {
                    $this->logger->info("Migration {$migration_class} skipped - canRun() returned false");
                    // Record as completed even though it was skipped
                    $this->recordMigrationCompleted($migration_class, 'skipped_via_canRun', $target);
                    $migrations_run++;
                    continue;
                }
                
                // Run the migration
                $start_time = microtime(true);
                $this->logger->info("Running migration {$migration_class} to {$target}");
                $context = new Context($this->slug);
                $migration->up($wpdb, $this->logger, $context);
                $execution_time = round((microtime(true) - $start_time) * 1000);
                
                // Record successful completion in history table
                $migration_file = $this->getMigrationFilePath($migration_class);
                $this->recordMigrationCompleted($migration_class, $migration_file, $target, $execution_time);
                
                $migrations_run++;
                $this->logger->info("Migration {$migration_class} completed successfully in {$execution_time}ms");
                
            } catch (\Exception $e) {
                $this->logger->error("Migration {$migration_class} failed: " . $e->getMessage());
                
                // Log the stack trace for debugging
                $this->logger->error("Stack trace: " . $e->getTraceAsString());
                
                // Stop processing further migrations on failure
                break;
            }
        }
        
        // Update the legacy version option for backward compatibility
        $highest_completed = $this->getHighestCompletedVersion();
        if ($highest_completed && version_compare($current, $highest_completed, '<')) {
            update_option($key, $highest_completed, false);
            $this->logger->info("Updated legacy version option to {$highest_completed}");
        }
        
        // Show WordPress admin warning if migrations are ahead of plugin version
        if (!empty($migrations_ahead_of_plugin) && is_admin()) {
            add_action('admin_notices', function() use ($migrations_ahead_of_plugin) {
                $versions = implode(', ', $migrations_ahead_of_plugin);
                echo '<div class="notice notice-warning is-dismissible">';
                echo '<p><strong>Preparing Pets Core:</strong> Database migrations are available for versions ' . esc_html($versions) . ' but the plugin is at an earlier version. Please update the plugin to the latest version.</p>';
                echo '</div>';
            });
        }
        
        $final_version = get_option($key, '0.0.0');
    }
    
    /**
     * Migration method that creates the history table first, then uses new system
     * 
     * @param \wpdb $wpdb WordPress database object
     * @return void
     */
    private function maybeMigrateWithHistoryTableCreation(\wpdb $wpdb): void {
        $key = self::optionKey($this->slug);
        $current = get_option($key, '0.0.0');
        
        $this->logger->info("Migration history table doesn't exist - creating it first");
        
        // Sort migrations by target version ascending
        $migrations = $this->migrations;
        usort($migrations, function($a, $b) {
            return version_compare($a->targetVersion(), $b->targetVersion());
        });
        
        $migrations_run = 0;
        
        foreach ($migrations as $migration) {
            $target = $migration->targetVersion();
            $migration_class = get_class($migration);
            
            // Special handling for V121 - always run it if history table doesn't exist
            if ($migration_class === 'Preparing_Pets\\Core\\DB\\V121_CreateMigrationHistoryTable') {
                $this->logger->info("Running V121 to create migration history table");
                
                try {
                    $start_time = microtime(true);
                    $context = new Context($this->slug);
                    $migration->up($wpdb, $this->logger, $context);
                    $execution_time = round((microtime(true) - $start_time) * 1000);
                    
                    // Record in history table (it now exists)
                    $migration_file = $this->getMigrationFilePath($migration_class);
                    $this->recordMigrationCompleted($migration_class, $migration_file, $target, $execution_time);
                    
                    $migrations_run++;
                    $this->logger->info("V121 completed successfully in {$execution_time}ms - history table created");
                    
                    // Now switch to the new system for remaining migrations
                    $this->maybeMigrate($wpdb);
                    return;
                    
                } catch (\Exception $e) {
                    $this->logger->error("V121 failed: " . $e->getMessage());
                    throw $e;
                }
            }
            
            // For other migrations, use legacy version comparison
            if (version_compare($current, $target, '>=')) {
                continue;
            }
            
            try {
                $inspector = new SchemaInspector($wpdb);
                if (method_exists($migration, 'canRun') && !$migration->canRun($wpdb, $inspector)) {
                    update_option($key, $target, false);
                    $current = $target;
                    $migrations_run++;
                    continue;
                }
                
                $context = new Context($this->slug);
                $migration->up($wpdb, $this->logger, $context);
                
                update_option($key, $target, false);
                $current = $target;
                $migrations_run++;
                
            } catch (\Exception $e) {
                $this->logger->error("Migration to {$target} failed: " . $e->getMessage());
                break;
            }
        }
        
        if (version_compare($current, $this->latest, '<')) {
            update_option($key, $this->latest, false);
        }
        
        $this->logger->info("Pre-history migration completed. Migrations run: {$migrations_run}");
    }
    
    /**
     * Legacy migration method (fallback when history table doesn't exist)
     * 
     * @param \wpdb $wpdb WordPress database object
     * @return void
     */
    private function maybeMigrateLegacy(\wpdb $wpdb): void {
        $key = self::optionKey($this->slug);
        $current = get_option($key, '0.0.0');
        
        if (version_compare($current, $this->latest, '>=')) {
            return;
        }
        
        $this->logger->info("Using legacy migration system (history table not available)");
        
        // Sort migrations by target version ascending
        $migrations = $this->migrations;
        usort($migrations, function($a, $b) {
            return version_compare($a->targetVersion(), $b->targetVersion());
        });
        
        $migrations_run = 0;
        
        foreach ($migrations as $migration) {
            $target = $migration->targetVersion();
            
            if (version_compare($current, $target, '>=')) {
                continue;
            }
            
            try {
                $inspector = new SchemaInspector($wpdb);
                if (method_exists($migration, 'canRun') && !$migration->canRun($wpdb, $inspector)) {
                    update_option($key, $target, false);
                    $current = $target;
                    $migrations_run++;
                    continue;
                }
                
                $context = new Context($this->slug);
                $migration->up($wpdb, $this->logger, $context);
                
                update_option($key, $target, false);
                $current = $target;
                $migrations_run++;
                
            } catch (\Exception $e) {
                $this->logger->error("Migration to {$target} failed: " . $e->getMessage());
                break;
            }
        }
        
        if (version_compare($current, $this->latest, '<')) {
            update_option($key, $this->latest, false);
        }
        
        $this->logger->info("Legacy migration completed. Migrations run: {$migrations_run}");
    }
    
    /**
     * Get the highest completed version from migration history
     * 
     * @return string|null Highest version or null if none
     */
    private function getHighestCompletedVersion(): ?string {
        global $wpdb;
        
        $table_name = $this->getMigrationHistoryTable();
        $result = $wpdb->get_var($wpdb->prepare(
            "SELECT MAX(target_version) FROM `{$table_name}` WHERE plugin_slug = %s",
            $this->slug
        ));
        
        return $result ?: null;
    }
    
    /**
     * Get migration file path for a given class
     * 
     * @param string $migration_class
     * @return string
     */
    private function getMigrationFilePath(string $migration_class): string {
        // Primary strategy: use reflection (robust against directory changes)
        if (class_exists($migration_class)) {
            try {
                $ref = new \ReflectionClass($migration_class);
                $file = $ref->getFileName();
                if (is_string($file) && file_exists($file)) {
                    return $file;
                }
            } catch (\ReflectionException $e) {
                // Fall through to directory scan fallback
            }
        }

        // Fallback: scan the expected migrations directory (correct path)
        $migration_dir = plugin_dir_path(dirname(__FILE__, 3)) . 'src/Core/DB/Migrations/';
        if (is_dir($migration_dir)) {
            $files = glob($migration_dir . '*.php');
            if (is_array($files)) {
                foreach ($files as $file) {
                    $filename = basename($file, '.php');
                    $expected_class = 'Preparing_Pets\\Core\\DB\\' . $filename;
                    if ($expected_class === $migration_class) {
                        return $file;
                    }
                }
            }
        }

        return 'unknown_file';
    }
    
    /**
     * Get current schema version
     * 
     * @return string Current version
     */
    public function getCurrentVersion(): string {
        $key = self::optionKey($this->slug);
        return get_option($key, '0.0.0');
    }
    
    /**
     * Get latest schema version
     * 
     * @return string Latest version
     */
    public function getLatestVersion(): string {
        return $this->latest;
    }
    
    /**
     * Check if schema is up to date
     * 
     * @return bool True if up to date
     */
    public function isUpToDate(): bool {
        if ($this->unregistered) {
            $this->logger->error("Cannot check if up to date for unregistered plugin: {$this->slug}");
            return true; // Assume up to date for unregistered plugins
        }
        
        $current = $this->getCurrentVersion();
        return version_compare($current, $this->latest, '>=');
    }
    
    /**
     * Get list of pending migrations.
     *
     * @return Migration[] Pending migration instances ordered by target version.
     */
    public function getPendingMigrations(): array {
        if ($this->unregistered) {
            $this->logger->error("Cannot get pending migrations for unregistered plugin: {$this->slug}");
            return [];
        }

        $current = $this->getCurrentVersion();
        $pending = [];

        foreach ($this->migrations as $migration) {
            if (version_compare($current, $migration->targetVersion(), '<')) {
                $pending[] = $migration;
            }
        }

        usort($pending, static function (Migration $a, Migration $b): int {
            return version_compare($a->targetVersion(), $b->targetVersion());
        });

        return $pending;
    }

    /**
     * Get target versions for pending migrations.
     *
     * @return string[] Pending migration target versions ordered ascending.
     */
    public function getPendingMigrationVersions(): array {
        return array_map(static function (Migration $migration): string {
            return $migration->targetVersion();
        }, $this->getPendingMigrations());
    }
    
    /**
     * Force set schema version (for testing/recovery)
     * 
     * @param string $version Version to set
     * @return void
     */
    public function setVersion(string $version): void {
        $key = self::optionKey($this->slug);
        update_option($key, $version, false);
        $this->logger->warning("Schema version manually set to {$version}");
    }
    
    /**
     * Reset schema version to 0.0.0 (for testing/recovery)
     * 
     * @return void
     */
    public function resetVersion(): void {
        $key = self::optionKey($this->slug);
        delete_option($key);
        $this->logger->warning("Schema version reset to 0.0.0");
    }
    
    /**
     * Hook entry points for WordPress lifecycle
     */
    
    /**
     * Handle plugin activation
     * 
     * @param bool $network_wide Whether activation is network-wide
     * @return void
     */
    public static function activate(bool $network_wide = false): void {
        Bootstrap::runAllSites('maybe_migrate', $network_wide);
    }
    
    /**
     * Handle post-plugin update
     * 
     * @param mixed $upgrader WP_Upgrader instance
     * @param array $hook_extra Extra data about the upgrade
     * @return void
     */
    public static function maybe_after_update($upgrader, array $hook_extra): void {
        Bootstrap::maybeAfterUpdate($upgrader, $hook_extra);
    }
    
    /**
     * Handle admin_init migration check
     * 
     * @return void
     */
    public static function maybe_migrate(): void {
        Bootstrap::maybeMigrateCurrentSite();
    }
    
    /**
     * Handle new site creation in multisite
     * 
     * @param \WP_Site $new_site New site object
     * @param array $args Site creation arguments
     * @return void
     */
    public static function maybe_on_new_site(\WP_Site $new_site, array $args): void {
        Bootstrap::maybeOnNewSite($new_site);
    }
}
