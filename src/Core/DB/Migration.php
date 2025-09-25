<?php
/**
 * Migration Interface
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
 * Interface for database migrations
 */
interface Migration {
    
    /**
     * Return the version AFTER this migration completes
     * 
     * @return string Version string (e.g., '1.1.0')
     */
    public function targetVersion(): string;
    
    /**
     * Run the migration. Must be idempotent.
     * 
     * @param \wpdb $wpdb WordPress database object
     * @param Logger $logger Logger instance
     * @param Context $ctx Migration context
     * @return void
     * @throws \Exception On hard failure
     */
    public function up(\wpdb $wpdb, Logger $logger, Context $ctx): void;
    
    /**
     * Optional quick guard to check if migration should run
     * 
     * @param \wpdb $wpdb WordPress database object
     * @param SchemaInspector $inspector Schema inspector instance
     * @return bool True if migration should run
     */
    public function canRun(\wpdb $wpdb, SchemaInspector $inspector): bool;
}