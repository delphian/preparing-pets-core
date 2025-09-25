<?php
/**
 * Base Migration Class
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
 * Base class for database migrations
 */
abstract class BaseMigration implements Migration {

    protected \wpdb $wpdb;
    protected Logger $logger;
    protected Context $context;

    /**
     * Run the migration
     *
     * @param \wpdb $wpdb WordPress database object
     * @param Logger $logger Logger instance
     * @param Context $ctx Migration context
     * @return void
     */
    public function up(\wpdb $wpdb, Logger $logger, Context $ctx): void {
        $this->wpdb = $wpdb;
        $this->logger = $logger;
        $this->context = $ctx;

        $this->migrate();
    }

    /**
     * Abstract method to implement migration logic
     *
     * @return void
     */
    abstract protected function migrate(): void;

    /**
     * Check if migration can run
     *
     * @param \wpdb $wpdb WordPress database object
     * @param SchemaInspector $inspector Schema inspector
     * @return bool
     */
    public function canRun(\wpdb $wpdb, SchemaInspector $inspector): bool {
        return true; // Override in subclasses
    }

    /**
     * Human-friendly description (defaults to class basename).
     */
    public function getDescription(): string
    {
        return basename(str_replace('\\', '/', static::class));
    }

    /**
     * Migration file name (fallback to class name if unavailable).
     */
    public function getFileName(): string
    {
        try {
            $reflection = new \ReflectionClass(static::class);
            $file = $reflection->getFileName();
            return $file ? basename($file) : static::class;
        } catch (\ReflectionException $exception) {
            return static::class;
        }
    }
    
    /**
     * Check if table exists
     * 
     * @param string $table Table name
     * @return bool
     */
    protected function tableExists(string $table): bool {
        $inspector = new SchemaInspector($this->wpdb);
        return $inspector->tableExists($table);
    }
    
    /**
     * Check if column exists
     * 
     * @param string $table Table name
     * @param string $column Column name
     * @return bool
     */
    protected function columnExists(string $table, string $column): bool {
        $inspector = new SchemaInspector($this->wpdb);
        return $inspector->columnExists($table, $column);
    }
    
    /**
     * Check if index exists
     * 
     * @param string $table Table name
     * @param string $index Index name
     * @return bool
     */
    protected function indexExists(string $table, string $index): bool {
        $inspector = new SchemaInspector($this->wpdb);
        return $inspector->indexExists($table, $index);
    }
    
    /**
     * Get table charset collate
     * 
     * @return string
     */
    protected function getCharsetCollate(): string {
        return $this->wpdb->get_charset_collate();
    }
    
    /**
     * Execute dbDelta for table creation/modification
     * 
     * @param string $sql SQL statement
     * @return void
     */
    protected function dbDelta(string $sql): void {
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }
}
