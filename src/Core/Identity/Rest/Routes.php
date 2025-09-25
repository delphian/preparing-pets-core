<?php
/**
 * REST API Routes Registration for Identity
 * 
 * @package Preparing_Pets_Core\Identity\Rest
 * @since 1.0.0
 * @author Preparing Pets
 */

namespace Preparing_Pets\Core\Identity\Rest;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Register REST API routes for identity
 */
final class Routes {
    
    private static ?Routes $instance = null;
    private Controller $controller;
    
    /**
     * Constructor
     */
    private function __construct() {
        $this->controller = new Controller();
        \add_action('rest_api_init', [$this, 'register_routes']);
    }
    
    /**
     * Get singleton instance
     * 
     * @return Routes
     */
    public static function getInstance(): Routes {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Register all REST routes
     * 
     * @return void
     */
    public function register_routes(): void {
        // Only register routes if the feature is enabled
        if (!$this->is_feature_enabled()) {
            return;
        }
        
        $this->controller->register_routes();
    }
    
    /**
     * Check if identity feature is enabled
     * 
     * @return bool True if enabled
     */
    private function is_feature_enabled(): bool {
        return \apply_filters('prep_ppc_identity_enabled', \get_option('prep_ppc_identity_enabled', false));
    }
}