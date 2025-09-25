<?php
/**
 * Migration Context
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
 * Context object for migrations
 */
final class Context {
    
    private string $slug;
    private array $data;
    
    /**
     * Constructor
     * 
     * @param string $slug Plugin slug
     * @param array $data Additional context data
     */
    public function __construct(string $slug, array $data = []) {
        $this->slug = $slug;
        $this->data = $data;
    }
    
    /**
     * Get plugin slug
     * 
     * @return string Plugin slug
     */
    public function getSlug(): string {
        return $this->slug;
    }
    
    /**
     * Get context data
     * 
     * @param string|null $key Optional key to get specific data
     * @return mixed Context data or specific value
     */
    public function getData(?string $key = null) {
        if ($key === null) {
            return $this->data;
        }
        
        return $this->data[$key] ?? null;
    }
    
    /**
     * Set context data
     * 
     * @param string $key Data key
     * @param mixed $value Data value
     * @return void
     */
    public function setData(string $key, $value): void {
        $this->data[$key] = $value;
    }
}