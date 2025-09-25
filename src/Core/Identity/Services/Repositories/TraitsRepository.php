<?php
/**
 * Repository for Identity Traits
 * 
 * @package Preparing_Pets_Core\Identity\Services\Repositories
 * @since 1.0.0
 * @author Preparing Pets
 */

namespace Preparing_Pets\Core\Identity\Services\Repositories;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Handles database operations for identity traits
 */
final class TraitsRepository {
    
    private \wpdb $wpdb;
    private string $table_name;
    
    /**
     * Constructor
     */
    public function __construct() {
        global $wpdb;
        $this->wpdb = $wpdb;
        $this->table_name = $wpdb->prefix . 'prep_ppc_anon_traits';
    }
    
    /**
     * Set traits for an identity
     * 
     * @param string $anon_id The identity ID
     * @param array $traits Key-value pairs of traits
     * @return bool True if traits were set successfully
     * @throws \InvalidArgumentException If anon_id is invalid or traits are invalid
     */
    public function set_traits(string $anon_id, array $traits): bool {
        if (!$this->is_valid_uuid($anon_id)) {
            throw new \InvalidArgumentException("Invalid UUID format: {$anon_id}");
        }
        
        if (empty($traits)) {
            return true;
        }
        
        $now = current_time('mysql', true);
        $success_count = 0;
        
        foreach ($traits as $key => $value) {
            $key = sanitize_text_field($key);
            
            if (empty($key) || strlen($key) > 128) {
                throw new \InvalidArgumentException("Invalid trait key: {$key}");
            }
            
            $json_value = wp_json_encode($value);
            if ($json_value === false) {
                throw new \InvalidArgumentException("Cannot JSON encode trait value for key: {$key}");
            }
            
            $result = $this->wpdb->replace(
                $this->table_name,
                [
                    'anon_id' => $anon_id,
                    'trait_key' => $key,
                    'trait_value' => $json_value,
                    'updated_at' => $now
                ],
                [
                    '%s', // anon_id
                    '%s', // trait_key
                    '%s', // trait_value
                    '%s'  // updated_at
                ]
            );
            
            if ($result !== false) {
                $success_count++;
            }
        }
        
        return $success_count === count($traits);
    }
    
    /**
     * Get all traits for an identity
     * 
     * @param string $anon_id The identity ID
     * @return array Associative array of traits
     */
    public function get_traits(string $anon_id): array {
        if (!$this->is_valid_uuid($anon_id)) {
            return [];
        }
        
        $results = $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT trait_key, trait_value FROM {$this->table_name} WHERE anon_id = %s ORDER BY updated_at DESC",
                $anon_id
            ),
            ARRAY_A
        );
        
        if (empty($results)) {
            return [];
        }
        
        $traits = [];
        foreach ($results as $row) {
            $decoded = json_decode($row['trait_value'], true);
            if ($decoded !== null || $row['trait_value'] === 'null') {
                $traits[$row['trait_key']] = $decoded;
            }
        }
        
        return $traits;
    }
    
    /**
     * Get a specific trait for an identity
     * 
     * @param string $anon_id The identity ID
     * @param string $trait_key The trait key
     * @return mixed The trait value or null if not found
     */
    public function get_trait(string $anon_id, string $trait_key) {
        if (!$this->is_valid_uuid($anon_id) || empty($trait_key)) {
            return null;
        }
        
        $result = $this->wpdb->get_var(
            $this->wpdb->prepare(
                "SELECT trait_value FROM {$this->table_name} WHERE anon_id = %s AND trait_key = %s",
                $anon_id,
                sanitize_text_field($trait_key)
            )
        );
        
        if ($result === null) {
            return null;
        }
        
        $decoded = json_decode($result, true);
        return ($decoded !== null || $result === 'null') ? $decoded : null;
    }
    
    /**
     * Delete a specific trait
     * 
     * @param string $anon_id The anonymous ID
     * @param string $trait_key The trait key to delete
     * @return bool True if trait was deleted successfully
     */
    public function delete_trait(string $anon_id, string $trait_key): bool {
        if (!$this->is_valid_uuid($anon_id) || empty($trait_key)) {
            return false;
        }
        
        $result = $this->wpdb->delete(
            $this->table_name,
            [
                'anon_id' => $anon_id,
                'trait_key' => sanitize_text_field($trait_key)
            ],
            ['%s', '%s']
        );
        
        return $result !== false;
    }
    
    /**
     * Delete all traits for an identity
     * 
     * @param string $anon_id The identity ID
     * @return bool True if traits were deleted successfully
     */
    public function delete_all_traits(string $anon_id): bool {
        if (!$this->is_valid_uuid($anon_id)) {
            return false;
        }
        
        $result = $this->wpdb->delete(
            $this->table_name,
            ['anon_id' => $anon_id],
            ['%s']
        );
        
        return $result !== false;
    }
    
    /**
     * Get traits count for an identity
     * 
     * @param string $anon_id The identity ID
     * @return int Number of traits
     */
    public function get_traits_count(string $anon_id): int {
        if (!$this->is_valid_uuid($anon_id)) {
            return 0;
        }
        
        return (int) $this->wpdb->get_var(
            $this->wpdb->prepare(
                "SELECT COUNT(*) FROM {$this->table_name} WHERE anon_id = %s",
                $anon_id
            )
        );
    }
    
    /**
     * Get traits by key pattern
     * 
     * @param string $anon_id The anonymous ID
     * @param string $key_pattern Pattern to match trait keys (SQL LIKE pattern)
     * @return array Matching traits
     */
    public function get_traits_by_pattern(string $anon_id, string $key_pattern): array {
        if (!$this->is_valid_uuid($anon_id) || empty($key_pattern)) {
            return [];
        }
        
        $results = $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT trait_key, trait_value FROM {$this->table_name} WHERE anon_id = %s AND trait_key LIKE %s ORDER BY updated_at DESC",
                $anon_id,
                $key_pattern
            ),
            ARRAY_A
        );
        
        if (empty($results)) {
            return [];
        }
        
        $traits = [];
        foreach ($results as $row) {
            $decoded = json_decode($row['trait_value'], true);
            if ($decoded !== null || $row['trait_value'] === 'null') {
                $traits[$row['trait_key']] = $decoded;
            }
        }
        
        return $traits;
    }
    
    /**
     * Delete traits by key pattern
     * 
     * @param string $anon_id The anonymous ID
     * @param string $key_pattern Pattern to match trait keys (SQL LIKE pattern)
     * @return int Number of traits deleted
     */
    public function delete_traits_by_pattern(string $anon_id, string $key_pattern): int {
        if (!$this->is_valid_uuid($anon_id) || empty($key_pattern)) {
            return 0;
        }
        
        $result = $this->wpdb->query(
            $this->wpdb->prepare(
                "DELETE FROM {$this->table_name} WHERE anon_id = %s AND trait_key LIKE %s",
                $anon_id,
                $key_pattern
            )
        );
        
        return (int) $result;
    }
    
    /**
     * Get total traits count across all identities
     * 
     * @return int Total number of trait records
     */
    public function get_total_count(): int {
        return (int) $this->wpdb->get_var("SELECT COUNT(*) FROM {$this->table_name}");
    }
    
    /**
     * Clean up old traits based on retention policy
     * 
     * @param int $days Number of days to retain
     * @return int Number of trait records cleaned up
     */
    public function cleanup_old_traits(int $days = 400): int {
        if ($days <= 0) {
            throw new \InvalidArgumentException("Days must be positive: {$days}");
        }
        
        $cutoff_date = date('Y-m-d H:i:s', time() - ($days * DAY_IN_SECONDS));
        
        $deleted = $this->wpdb->query(
            $this->wpdb->prepare(
                "DELETE FROM {$this->table_name} WHERE updated_at < %s",
                $cutoff_date
            )
        );
        
        return (int) $deleted;
    }
    
    /**
     * Get traits for admin interface (with metadata)
     * 
     * @param string $anon_id The anonymous ID
     * @return array Array of trait records with metadata
     */
    public function get_traits_for_admin(string $anon_id): array {
        if (!$this->is_valid_uuid($anon_id)) {
            return [];
        }
        
        return $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT trait_key, trait_value, updated_at FROM {$this->table_name} WHERE anon_id = %s ORDER BY updated_at DESC",
                $anon_id
            ),
            ARRAY_A
        ) ?: [];
    }
    
    /**
     * Validate UUID format
     * 
     * @param string $uuid The UUID to validate
     * @return bool True if valid UUIDv4 format
     */
    private function is_valid_uuid(string $uuid): bool {
        return \Preparing_Pets\Core\Identity\Services\Cookies::is_valid_uuid($uuid);
    }
}