# Database Migration SDK Documentation

## Executive Summary: Dual-System Architecture

The SDK employs a sophisticated dual-tracking system that combines WordPress options for version state with a dedicated history table for migration execution records. The SDK maintains a unique version option (`{plugin_slug}_db_schema_version`) for each registered plugin to enable rapid compatibility checks and bootstrap operations, while the centralized migration history table (`wp_prep_ppc_migration_history`) tracks individual migration executions across all plugins.

This architecture solves critical challenges: the version option enables initial bootstrap before the history table exists, provides cached performance for frequent version checks, maintains backward compatibility with WordPress patterns, and serves as a recovery fallback. Meanwhile, the history table delivers granular execution tracking, prevents duplicate migration runs, supports non-sequential hotfixes, and maintains a complete audit trail. Together, they create a robust system where the version option answers "what schema version are we at?" for quick feature gates, while the history table answers "which specific migrations have executed?" for precise control.

The system intentionally maintains both mechanisms because they serve complementary purposes - the overhead of updating a single option after migrations is negligible compared to the benefits of instant version checks, proper bootstrap capability, and enterprise-grade migration tracking. This design follows WordPress best practices while extending them with professional database change management capabilities.

## Overview

The Preparing Pets Core Database Migration SDK provides a robust, version-controlled database schema management system for WordPress plugins. This system manages database upgrades through a **manual-only** migration approach, ensuring complete administrative control over when and how database changes are applied.

**Key Features:**
- Manual migration execution via admin interface
- Multi-plugin migration management
- Migration history tracking with individual execution records
- Idempotent migrations (safe to re-run)
- Multisite support
- WordPress hook-based plugin registration
- Automatic migration file discovery

## Architecture Overview

### Core Components

1. **Migration Interface** - Contract for all database migrations
2. **BaseMigration** - Abstract base class with common utilities
3. **PluginMigrationManager** - Manages migrations across multiple plugins
4. **SchemaManager** - Executes migrations for individual plugins
5. **Migration History Table** - Tracks completed migrations by class name and execution details

### Migration Control Philosophy

**IMPORTANT**: All migrations are **manual-only** and must be executed via the Core Plugin's Database admin tab. This provides:
- Complete administrative control
- Safe execution during maintenance windows
- Clear visibility into pending and completed migrations
- No surprise database changes during normal site operation

## Migration Organization Approaches

The SDK supports two migration organization patterns:

### RECOMMENDED: Feature-Based Organization
**Best for**: Multi-feature plugins, larger plugins, team development

```
plugin-name/
└── src/
    ├── Core/
    │   └── DB/
    │       └── Migrations/      # Core system migrations
    ├── Feature1/
    │   └── Migrations/          # Feature-specific migrations
    └── Feature2/
        └── Migrations/          # Feature-specific migrations
```

**Benefits**:
- ✅ **Superior modularity** - features are self-contained units
- ✅ **Better team collaboration** - clear ownership boundaries
- ✅ **Easier refactoring** - move/remove entire features easily
- ✅ **Improved discoverability** - migrations next to feature code
- ✅ **Scales better** as plugin grows in complexity

### ALTERNATIVE: Centralized Organization
**Best for**: Simple plugins, single-purpose plugins, < 5 tables

```
plugin-name/
└── src/
    └── Migrations/              # All migrations in one place
```

**Benefits**:
- ✅ **Simpler structure** for small plugins
- ✅ **Clear migration sequence** - easy to follow execution order
- ✅ **Familiar pattern** to WordPress developers

**IMPORTANT**: Feature-based organization is the **recommended best practice** as it provides better modularity, maintainability, and scalability. Use centralized only for simple, single-purpose plugins.

## Basic Implementation

### 1. Register Your Plugin

Register your plugin with the migration system using WordPress hooks:

#### RECOMMENDED: Feature-Based Registration
```php
// For feature-based migrations (recommended approach)
add_action('preparing_pets_register_migrations', function($manager) {
    $plugin_data = get_plugin_data(__FILE__);
    $version = $plugin_data['Version'] ?? '0.0.0';

    $manager->registerPlugin(
        'preparing_pets_my_plugin',                                      // Plugin slug
        $version,                                                        // Current plugin version
        plugin_dir_path(__FILE__) . 'src/Analytics/Migrations/',        // Feature-specific directory
        'Preparing_Pets\\MyPlugin\\Analytics\\Migrations',              // Feature-specific namespace
        __FILE__
    );
});
```

#### ALTERNATIVE: Centralized Registration
```php
// For centralized migrations (simple plugins only)
add_action('preparing_pets_register_migrations', function($manager) {
    $plugin_data = get_plugin_data(__FILE__);
    $version = $plugin_data['Version'] ?? '0.0.0';

    $manager->registerPlugin(
        'preparing_pets_simple_plugin',                        // Plugin slug
        $version,                                              // Current plugin version
        plugin_dir_path(__FILE__) . 'src/Migrations/',        // Centralized directory
        'Preparing_Pets\\SimplePlugin\\Migrations',           // Centralized namespace
        __FILE__
    );
});
```

**IMPORTANT - Plugin Slug Format:**
Use the plugin's full directory name with underscores instead of dashes:
- Convert dashes to underscores from the plugin directory name
- Use the complete plugin folder name for consistency and clarity

**Examples:**
- Core plugin: `preparing_pets_core` (directory: `preparing-pets-core`)
- PWA plugin: `preparing_pets_pwa` (directory: `preparing-pets-pwa`)  
- Daily Drills: `preparing_pets_daily_drills` (directory: `preparing-pets-daily-drills`)
- My Plugin List: `preparing_pets_my_plugin_list` (directory: `preparing-pets-my-plugin-list`)

This format ensures consistent option naming across all Preparing Pets plugins.

**IMPORTANT - Version Management:**
- **Registration Version** (above): ALWAYS use `get_plugin_data(__FILE__)` - reads current plugin version dynamically
- **Migration Target Version** (in migration classes): ALWAYS hardcode - specifies what DB version the migration achieves
- **Two different purposes**: Registration tracks "what version is my plugin", migrations specify "what version will DB be after this migration"

### 2. Implement Initial Table Creation (Activation Hook)

For initial plugin installations, implement a WordPress activation hook that creates your complete database schema:

```php
// In your main plugin file
register_activation_hook(__FILE__, 'my_plugin_activate');

function my_plugin_activate($network_wide) {
    // Ensure your plugin's DB classes are loaded
    if (!class_exists('MyPlugin\DB\MyPluginDBManager')) {
        // Load your plugin's initialization code
        my_plugin_init();
    }
    
    // Create initial tables if they don't exist (for fresh installs)
    MyPlugin\DB\MyPluginDBManager::createInitialTablesIfNeeded($network_wide);
}
```

**Important**: The activation hook should:
- ✅ **Check for your plugin's tables** - Only create tables if they don't exist
- ✅ **Create complete schema** - Include all tables with full column definitions
- ✅ **Handle multisite** - Pass `$network_wide` parameter correctly
- ✅ **Set initial version** - Tell the Core SDK your current schema version after table creation

### 3. Implement Your Plugin's DB Manager

Create your own DB manager class to handle initial table creation:

```php
<?php
// src/DB/MyPluginDBManager.php
namespace MyPlugin\DB;

class MyPluginDBManager {
    
    public static function createInitialTablesIfNeeded(bool $network_wide = false): void {
        if (is_multisite() && $network_wide) {
            // Handle multisite network activation
            $sites = get_sites(['number' => 0]);
            foreach ($sites as $site) {
                switch_to_blog((int)$site->blog_id);
                self::createInitialTablesForCurrentSite();
                restore_current_blog();
            }
        } else {
            // Handle single site or per-site activation
            self::createInitialTablesForCurrentSite();
        }
    }
    
    private static function createInitialTablesForCurrentSite(): void {
        global $wpdb;
        
        // Check if your plugin's main table already exists
        $main_table = $wpdb->prefix . 'my_plugin_users';
        $table_exists = $wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $main_table));
        
        if (!$table_exists) {
            error_log('[My Plugin DB] Plugin activation: Main table not found - creating initial tables');
            self::createInitialTables($wpdb);
        } else {
            error_log('[My Plugin DB] Plugin activation: Tables already exist - skipping initial creation');
        }
    }
    
    private static function createInitialTables(\wpdb $wpdb): void {
        error_log('[My Plugin DB] Creating initial tables with complete schema');
        $charset_collate = $wpdb->get_charset_collate();
        
        // Create all your plugin's tables with complete schema
        $users_sql = "CREATE TABLE `{$wpdb->prefix}my_plugin_users` (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id BIGINT UNSIGNED NOT NULL,
            email VARCHAR(255) NOT NULL,
            status VARCHAR(32) NOT NULL DEFAULT 'active',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_user_id (user_id),
            KEY idx_email (email),
            KEY idx_status (status)
        ) {$charset_collate};";
        
        $settings_sql = "CREATE TABLE `{$wpdb->prefix}my_plugin_settings` (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            setting_key VARCHAR(100) NOT NULL,
            setting_value LONGTEXT NULL,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY idx_setting_key (setting_key)
        ) {$charset_collate};";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($users_sql);
        dbDelta($settings_sql);
        
        // Set initial schema version in the Core SDK (works even during activation)
        $migration_manager = \Preparing_Pets\Core\DB\PluginMigrationManager::getInstance();
        $plugin_data = get_plugin_data(plugin_dir_path(__FILE__) . '../../my-plugin.php');
        $plugin_version = $plugin_data['Version'] ?? '0.0.0';
        
        // Try to get registered SchemaManager first, fallback to unregistered
        $schema_manager = $migration_manager->getSchemaManager('prep_mpl');
        if (!$schema_manager) {
            $schema_manager = $migration_manager->getSchemaManagerForUnregisteredPlugin('prep_mpl', $plugin_version);
        }
        
        if ($schema_manager) {
            $schema_manager->setVersion($plugin_version);
            error_log('[My Plugin DB] Initial schema version set to: ' . $plugin_version);
        }
        
        error_log('[My Plugin DB] Initial tables created successfully with complete schema');
    }
}
```

### 4. Create Migration Directory Structure

```
my-plugin/
├── my-plugin.php              # Main plugin file with registration and activation hook
└── src/                       # PSR-4 source directory
    ├── DB/                    # Database classes
    │   └── MyPluginDBManager.php
    └── Migrations/            # Migration directory (for updates after initial install)
        ├── V110_AddEmailColumn.php
        ├── V120_AddIndexes.php
        └── V130_AlterColumns.php
```

### 5. Migration Templates

**Reference Templates**: See complete migration examples in the Core plugin:

#### Feature-Based Template (Recommended)
- **File**: `src/Core/DB/Migrations/FeatureBasedTemplate.php.example`
- **Demonstrates**: Feature-specific organization with proper namespacing
- **Best for**: Multi-feature plugins, team development, scalable architecture

#### Centralized Template (Simple Plugins)
- **File**: `src/Core/DB/Migrations/CentralizedTemplate.php.example`
- **Demonstrates**: Centralized migration organization
- **Best for**: Simple plugins with few tables

These templates show complete implementation patterns including:
- Proper PSR-4 namespacing
- Migration structure and validation
- Database table creation with best practices
- Error handling and logging
- Documentation standards

### 6. Implement Migrations

Create migration files extending `BaseMigration`:

```php
<?php
// src/Migrations/V100_CreateUserTable.php
namespace MyPlugin\Migrations;

use Preparing_Pets\Core\DB\BaseMigration;

class V100_CreateUserTable extends BaseMigration {
    
    public function getDescription(): string {
        return 'Create initial user tracking table';
    }

    public function targetVersion(): string {
        return '1.0.0';  // HARDCODED - Version this migration targets (never use get_plugin_data here)
    }
    
    protected function migrate(): void {
        $table = $this->wpdb->prefix . 'my_plugin_users';
        $collate = $this->getCharsetCollate();
        
        $sql = "CREATE TABLE {$table} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id BIGINT UNSIGNED NOT NULL,
            status VARCHAR(32) NOT NULL DEFAULT 'active',
            data LONGTEXT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY idx_user_status (user_id, status),
            KEY idx_created (created_at)
        ) {$collate};";
        
        $this->dbDelta($sql);
    }
    
    public function canRun(\wpdb $wpdb, \Preparing_Pets\Core\DB\SchemaInspector $inspector): bool {
        $table = $wpdb->prefix . 'my_plugin_users';
        return !$inspector->tableExists($table);
    }
}
```

### Migration Metadata Helpers (since 1.2.6)

- `BaseMigration::getDescription()` — Override to provide a human-friendly label for admin UIs (defaults to class basename).
- `BaseMigration::getFileName()` — Exposes the migration file name for logging and Pending Migrations display.

## Advanced Migration Examples

### Adding Columns to Existing Tables

```php
<?php
// src/Migrations/V110_AddEmailColumn.php  
namespace MyPlugin\Migrations;

use Preparing_Pets\Core\DB\BaseMigration;

class V110_AddEmailColumn extends BaseMigration {
    
    public function targetVersion(): string {
        return '1.1.0';  // HARDCODED - Version this migration targets
    }
    
    protected function migrate(): void {
        $table = $this->wpdb->prefix . 'my_plugin_users';
        
        // Use dbDelta with complete table definition for safety
        $collate = $this->getCharsetCollate();
        $sql = "CREATE TABLE {$table} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id BIGINT UNSIGNED NOT NULL,
            email VARCHAR(255) NOT NULL DEFAULT '',
            status VARCHAR(32) NOT NULL DEFAULT 'active',
            data LONGTEXT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY idx_user_status (user_id, status),
            KEY idx_email (email),
            KEY idx_created (created_at)
        ) {$collate};";
        
        $this->dbDelta($sql);
    }
    
    public function canRun(\wpdb $wpdb, \Preparing_Pets\Core\DB\SchemaInspector $inspector): bool {
        $table = $wpdb->prefix . 'my_plugin_users';
        return $inspector->tableExists($table) && !$inspector->columnExists($table, 'email');
    }
}
```

### Data Migration with Batching

```php
<?php
// src/Migrations/V120_MigrateUserData.php
namespace MyPlugin\Migrations;

use Preparing_Pets\Core\DB\BaseMigration;

class V120_MigrateUserData extends BaseMigration {
    
    public function targetVersion(): string {
        return '1.2.0';  // HARDCODED - Version this migration targets
    }
    
    protected function migrate(): void {
        $table = $this->wpdb->prefix . 'my_plugin_users';
        $batch_size = 1000;
        $offset = 0;
        
        do {
            $users = $this->wpdb->get_results($this->wpdb->prepare(
                "SELECT id, data FROM {$table} WHERE processed = 0 LIMIT %d OFFSET %d",
                $batch_size,
                $offset
            ));
            
            foreach ($users as $user) {
                // Process user data
                $updated_data = $this->processUserData($user->data);
                
                $this->wpdb->update(
                    $table,
                    ['data' => $updated_data, 'processed' => 1],
                    ['id' => $user->id],
                    ['%s', '%d'],
                    ['%d']
                );
            }
            
            $offset += $batch_size;
            
        } while (count($users) === $batch_size);
        
        $this->logger->info("Processed user data migration");
    }
    
    private function processUserData($data): string {
        // Your data processing logic here
        return $data;
    }
    
    public function canRun(\wpdb $wpdb, \Preparing_Pets\Core\DB\SchemaInspector $inspector): bool {
        $table = $wpdb->prefix . 'my_plugin_users';
        return $inspector->tableExists($table) && $inspector->columnExists($table, 'processed');
    }
}
```

## BaseMigration Utility Methods

The `BaseMigration` class provides helpful utility methods, but usage depends on the context:

### In migrate() method (available):
```php
// Database inspection (available after initialization)
$this->tableExists($table_name);
$this->columnExists($table_name, $column_name);
$this->indexExists($table_name, $index_name);

// WordPress utilities
$this->getCharsetCollate();  // WordPress charset/collate
$this->dbDelta($sql);        // Execute CREATE TABLE statements
$this->wpdb;                 // WordPress database object

// Logging
$this->logger->info('Migration step completed');
$this->logger->warning('Non-critical issue encountered');
$this->logger->error('Critical error occurred');

// Migration context
$this->context;
```

### In canRun() method (use parameters instead):
```php
// Database inspection (use inspector parameter)
$inspector->tableExists($table_name);
$inspector->columnExists($table_name, $column_name);
$inspector->indexExists($table_name, $index_name);

// Use wpdb parameter
$wpdb->prefix;  // Not $this->wpdb

// DON'T USE: $this->logger (not initialized yet)
// DON'T USE: $this->wpdb (not initialized yet)  
// DON'T USE: $this->tableExists() (requires $this->wpdb)
```

**CRITICAL**: In `canRun()` methods, `$this->wpdb` and other properties are not yet initialized. Always use the provided parameters.

## Migration Execution Process

### Admin Interface

Migrations are executed via **Core Plugin > Database** tab:

1. **Pending Migrations**: Shows all plugins with migrations that haven't been run
2. **Migration History**: Displays completed migrations with execution details
3. **Manual Execution**: "Run All Pending Migrations" button with confirmation dialogs
4. **Safety Features**: Double confirmation, nonce security, capability checks

### Execution Flow

1. **Plugin Registration**: Plugins register via WordPress hooks, providing directory path and namespace metadata
2. **File Discovery**: SDK scans registered directories using `glob()` to find `.php` migration files
3. **Class Loading**: Migration files are required and classes instantiated using registered namespace
4. **Sorting**: Migrations are sorted by target version (semantic versioning)
5. **Filtering**: Only migrations not in history table are considered pending
6. **Validation**: `canRun()` method determines if migration should execute
7. **Execution**: Migration runs with error handling and logging
8. **Recording**: Successful migrations are recorded in history table with execution details
9. **Version Update**: Plugin's schema version option is updated

## Multisite Support

The system handles WordPress multisite installations:

- **Network Activation**: Migrations run on all sites
- **Per-Site Tracking**: Each site maintains its own migration history
- **Site Creation**: New sites in multisite get migrations applied automatically

## Schema Version Management

The Core SDK automatically manages schema versions for all registered plugins:

### Automatic Version Tracking
- **Option Keys**: Each plugin gets a unique option key: `{plugin_slug}_db_schema_version`
- **Version Storage**: Current schema version stored in WordPress options table
- **Automatic Updates**: SDK updates version when migrations complete successfully
- **Version Comparison**: SDK compares current vs. target versions to detect pending migrations

### How It Works
```php
// SDK automatically creates option keys like:
// - 'my-plugin_db_schema_version'
// - 'another-plugin_db_schema_version'
// - 'prep_ppc_db_schema_version'

// Plugins don't need to manage versions manually
// The SDK handles everything through SchemaManager::optionKey()
```

### For Plugin Developers
- ✅ **Set Initial Version**: After creating initial tables, call `$schema_manager->setVersion($plugin_version)`
- ✅ **Works During Activation**: SDK supports unregistered plugins for basic operations
- ✅ **SDK Handles Updates**: Version tracking for migrations is automatic
- ✅ **Focus on Schema**: Create your tables with complete schema, then set initial version
- ✅ **Migration System**: Use migrations for updates, SDK handles version tracking

### Unregistered Plugin Support

The SDK supports limited operations for unregistered plugins (e.g., during activation hooks):

**✅ Allowed Operations:**
- `setVersion()` - Set schema version
- `getCurrentVersion()` - Get current schema version
- `getLatestVersion()` - Get latest version
- `resetVersion()` - Reset schema version

**❌ Protected Operations (require registered plugin):**
- `maybeMigrate()` - Run migrations
- `getPendingMigrations()` - Get pending migrations
- `isUpToDate()` - Check if up to date

## Migration History Tracking

The system maintains detailed migration history in `wp_prep_ppc_migration_history`:

- **plugin_slug**: Identifies which plugin the migration belongs to
- **migration_class**: Full class name for precise tracking
- **migration_file**: File path for reference
- **target_version**: Version the migration targets
- **executed_at**: Timestamp of execution
- **execution_time_ms**: Performance tracking

## Best Practices

### Migration Design

1. **Idempotent**: Migrations must be safe to re-run
2. **Atomic**: Each migration should be a complete, independent unit
3. **Backward Compatible**: Don't break existing functionality
4. **Defensive**: Always check preconditions with `canRun()`

### Naming Conventions

- **File Names**: `V{version}_{description}.php` (e.g., `V100_CreateUserTable.php`)
- **Class Names**: Match file names exactly
- **Versions**: Use semantic versioning (1.0.0, 1.1.0, 1.2.0)

### Performance Considerations

- **Batch Large Operations**: Process large datasets in chunks
- **Index Strategy**: Add indexes for query performance
- **Charset Handling**: Always use `$this->getCharsetCollate()`
- **dbDelta Usage**: Prefer `dbDelta()` over manual ALTER statements

### Error Handling

```php
public function canRun(\wpdb $wpdb, SchemaInspector $inspector): bool {
    // Always validate preconditions
    $required_table = $wpdb->prefix . 'required_table_name';
    if (!$inspector->tableExists($required_table)) {
        // Note: Can't use $this->logger in canRun() - not initialized yet
        return false;
    }
    
    return true;
}
```

## Troubleshooting

### Common Issues

**Migration Not Detected**
- Verify file is in correct directory
- Check class name matches file name
- Ensure proper namespace usage
- Confirm plugin registration is correct

**Migration Fails to Execute**
- Check `canRun()` method logic
- Verify SQL syntax and table names
- Review error logs for wpdb errors
- Ensure proper WordPress capabilities

**Multisite Issues**
- Confirm network activation handling
- Check site-specific vs network-wide data
- Verify `switch_to_blog()` usage

### Debug Information

Enable WordPress debug logging and check for migration-specific log entries:

```php
// In wp-config.php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);

// Migration logs will appear as:
// [my-plugin DB] Migrating to 1.1.0...
// [my-plugin DB] Migration to 1.1.0 complete.
```

## Migration Safety

### Pre-Migration Checklist

- [ ] Database backup completed
- [ ] Staging environment tested
- [ ] Migration is idempotent
- [ ] `canRun()` method properly validates
- [ ] Error handling implemented
- [ ] Logging statements added

### Emergency Procedures

If a migration fails:

1. **Database Restore**: Restore from backup if needed
2. **Manual Cleanup**: Remove incomplete migration from history table
3. **Fix and Retry**: Correct migration code and re-run
4. **Version Reset**: Reset plugin schema version if necessary

## Future Enhancements

The SDK is designed for extensibility:

- **WP-CLI Integration**: Command-line migration tools
- **Rollback Support**: Ability to reverse migrations
- **Migration Testing**: Framework for testing migrations
- **Performance Monitoring**: Detailed execution metrics

---

**Remember**: This SDK provides complete control over your plugin's database evolution. Always test migrations thoroughly and maintain database backups before running them in production.
