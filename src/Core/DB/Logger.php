<?php
/**
 * Logger Interface and Implementation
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
 * Logger implementation for database migrations
 */
final class Logger {
    
    private string $prefix;
    
    /**
     * Constructor
     * 
     * @param string $prefix Prefix for log messages
     */
    public function __construct(string $prefix = '[DB Migration]') {
        $this->prefix = $prefix;
    }
    
    /**
     * Log an informational message
     * 
     * @param string $message The message to log
     * @return void
     */
    public function info(string $message): void {
        error_log("{$this->prefix} [INFO] {$message}");
    }
    
    /**
     * Log a warning message
     * 
     * @param string $message The message to log
     * @return void
     */
    public function warning(string $message): void {
        error_log("{$this->prefix} [WARN] {$message}");
    }
    
    /**
     * Log an error message
     * 
     * @param string $message The message to log
     * @return void
     */
    public function error(string $message): void {
        error_log("{$this->prefix} [ERROR] {$message}");
    }
}