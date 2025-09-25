<?php
/**
 * Schema Inspector for Database Operations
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
 * Utility class for inspecting database schema
 */
final class SchemaInspector {
    
    private \wpdb $wpdb;
    
    /**
     * Constructor
     * 
     * @param \wpdb $wpdb WordPress database object
     */
    public function __construct(\wpdb $wpdb) {
        $this->wpdb = $wpdb;
    }
    
    /**
     * Check if a table exists
     * 
     * @param string $table Table name (with prefix)
     * @return bool True if table exists
     */
    public function tableExists(string $table): bool {
        $result = $this->wpdb->get_var(
            $this->wpdb->prepare("SHOW TABLES LIKE %s", $table)
        );
        
        return !empty($result);
    }
    
    /**
     * Check if a column exists in a table
     * 
     * @param string $table Table name (with prefix)
     * @param string $column Column name
     * @return bool True if column exists
     */
    public function columnExists(string $table, string $column): bool {
        $result = $this->wpdb->get_var(
            $this->wpdb->prepare("SHOW COLUMNS FROM `{$table}` LIKE %s", $column)
        );
        
        return !empty($result);
    }
    
    /**
     * Check if an index exists on a table
     * 
     * @param string $table Table name (with prefix)
     * @param string $index Index name
     * @return bool True if index exists
     */
    public function indexExists(string $table, string $index): bool {
        $result = $this->wpdb->get_var(
            $this->wpdb->prepare("SHOW INDEX FROM `{$table}` WHERE Key_name = %s", $index)
        );
        
        return !empty($result);
    }
    
    /**
     * Get detailed schema information for a table
     * 
     * @param string $table Table name (with prefix)
     * @return array Schema information
     */
    public function schemaInfo(string $table): array {
        if (!$this->tableExists($table)) {
            return [
                'table' => $table,
                'exists' => false,
                'columns' => [],
                'indexes' => []
            ];
        }
        
        $columns = $this->wpdb->get_results("SHOW COLUMNS FROM `{$table}`", ARRAY_A) ?: [];
        $indexes = $this->wpdb->get_results("SHOW INDEX FROM `{$table}`", ARRAY_A) ?: [];
        
        return [
            'table' => $table,
            'exists' => true,
            'columns' => $columns,
            'indexes' => $indexes
        ];
    }
    
    /**
     * Get table size information
     * 
     * @param string $table Table name (with prefix)
     * @return array Size information
     */
    public function tableSize(string $table): array {
        $result = $this->wpdb->get_row(
            $this->wpdb->prepare(
                "SELECT 
                    table_rows,
                    data_length,
                    index_length,
                    (data_length + index_length) as total_length
                 FROM information_schema.tables 
                 WHERE table_schema = %s AND table_name = %s",
                DB_NAME,
                $table
            ),
            ARRAY_A
        );
        
        return $result ?: [
            'table_rows' => 0,
            'data_length' => 0,
            'index_length' => 0,
            'total_length' => 0
        ];
    }
    
    /**
     * Get list of all tables with a specific prefix
     * 
     * @param string $prefix Table prefix to search for
     * @return array List of table names
     */
    public function getTablesByPrefix(string $prefix): array {
        $tables = $this->wpdb->get_col(
            $this->wpdb->prepare("SHOW TABLES LIKE %s", $prefix . '%')
        );
        
        return $tables ?: [];
    }
    
    /**
     * Check database collation
     * 
     * @return string Database collation
     */
    public function getDatabaseCollation(): string {
        $result = $this->wpdb->get_var("SELECT @@collation_database");
        return $result ?: 'utf8mb4_unicode_ci';
    }
    
    /**
     * Get WordPress database charset and collate string
     * 
     * @return string Charset and collate string for CREATE TABLE
     */
    public function getCharsetCollate(): string {
        return $this->wpdb->get_charset_collate();
    }
}