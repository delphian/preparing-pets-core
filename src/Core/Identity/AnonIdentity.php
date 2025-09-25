<?php
/**
 * Identity SDK Facade
 * 
 * @package Preparing_Pets\Core\Identity
 * @since 1.0.0
 * @author Preparing Pets
 */

namespace Preparing_Pets\Core\Identity;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Main SDK facade for identity functionality
 * 
 * Provides a clean, stable API for other plugins and features to interact
 * with the identity system.
 */
final class AnonIdentity {
    
    /**
     * Get or create an anonymous ID for the current visitor
     * 
     * @return string The anonymous UUID for the current visitor
     * @since 1.0.0
     * 
     * @example
     * $anon_id = AnonIdentity::get_or_create_anon_id();
     * // Returns something like: "550e8400-e29b-41d4-a716-446655440000"
     */
    public static function get_or_create_anon_id(): string {
        if (!self::is_feature_enabled()) {
            return '';
        }
        
        try {
            $service = \Preparing_Pets\Core\Identity\Services\IdentityService::getInstance();
            return $service->get_or_create_anon_id();
        } catch (\Exception $e) {
            error_log('AnonIdentity SDK error (get_or_create_anon_id): ' . $e->getMessage());
            return '';
        }
    }
    
    /**
     * Link an identity to a user account
     * 
     * @param int $user_id The WordPress user ID to link to
     * @param string $anon_id The anonymous ID to link (uses current visitor's if empty)
     * @return void
     * @throws \InvalidArgumentException If user_id is invalid
     * @since 1.0.0
     * 
     * @example
     * // Link current visitor's anonymous ID to user 123
     * AnonIdentity::link_to_user(123);
     * 
     * // Link specific anonymous ID to user 123
     * AnonIdentity::link_to_user(123, '550e8400-e29b-41d4-a716-446655440000');
     */
    public static function link_to_user(int $user_id, string $anon_id = ''): void {
        if (!self::is_feature_enabled()) {
            return;
        }
        
        if ($user_id <= 0) {
            throw new \InvalidArgumentException("User ID must be positive: {$user_id}");
        }
        
        try {
            $service = \Preparing_Pets\Core\Identity\Services\IdentityService::getInstance();
            $anon_id = empty($anon_id) ? null : $anon_id;
            $service->link_to_user($user_id, $anon_id);
        } catch (\Exception $e) {
            error_log('AnonIdentity SDK error (link_to_user): ' . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Record traits for an identity
     * 
     * @param string $anon_id The identity ID
     * @param array $traits Associative array of traits to record
     * @return void
     * @throws \InvalidArgumentException If anon_id is invalid or traits are invalid
     * @since 1.0.0
     * 
     * @example
     * $anon_id = AnonIdentity::get_or_create_anon_id();
     * AnonIdentity::record_traits($anon_id, [
     *     'preferred_language' => 'en',
     *     'location_country' => 'US',
     *     'user_type' => 'visitor',
     *     'interests' => ['dogs', 'training', 'health']
     * ]);
     */
    public static function record_traits(string $anon_id, array $traits): void {
        if (!self::is_feature_enabled()) {
            return;
        }
        
        if (empty($anon_id)) {
            throw new \InvalidArgumentException("Anonymous ID cannot be empty");
        }
        
        if (empty($traits)) {
            return;
        }
        
        try {
            $service = \Preparing_Pets\Core\Identity\Services\IdentityService::getInstance();
            $service->record_traits($anon_id, $traits);
        } catch (\Exception $e) {
            error_log('AnonIdentity SDK error (record_traits): ' . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Track an event for an identity
     * 
     * @param string $anon_id The identity ID
     * @param string $event The event name
     * @param array $properties Optional event properties
     * @return void
     * @throws \InvalidArgumentException If parameters are invalid
     * @since 1.0.0
     * 
     * @example
     * $anon_id = AnonIdentity::get_or_create_anon_id();
     * 
     * // Simple event
     * AnonIdentity::track_event($anon_id, 'page_view');
     * 
     * // Event with properties
     * AnonIdentity::track_event($anon_id, 'article_read', [
     *     'article_id' => 123,
     *     'article_title' => 'Dog Training Tips',
     *     'read_duration' => 45,
     *     'completion_rate' => 0.8
     * ]);
     */
    public static function track_event(string $anon_id, string $event, array $properties = []): void {
        if (!self::is_feature_enabled()) {
            return;
        }
        
        if (empty($anon_id)) {
            throw new \InvalidArgumentException("Anonymous ID cannot be empty");
        }
        
        if (empty($event)) {
            throw new \InvalidArgumentException("Event name cannot be empty");
        }
        
        try {
            $service = \Preparing_Pets\Core\Identity\Services\IdentityService::getInstance();
            $service->track_event($anon_id, $event, $properties);
        } catch (\Exception $e) {
            error_log('AnonIdentity SDK error (track_event): ' . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Get complete profile for an identity
     * 
     * @param string $anon_id The identity ID
     * @return array Profile data including identity, traits, and recent events
     * @since 1.0.0
     * 
     * @example
     * $anon_id = AnonIdentity::get_or_create_anon_id();
     * $profile = AnonIdentity::get_profile($anon_id);
     * 
     * // Returns:
     * // [
     * //   'identity' => [...],      // Identity record from database
     * //   'traits' => [...],        // All traits as key-value pairs
     * //   'recent_events' => [...], // Last 20 events
     * //   'event_stats' => [...],   // Event statistics by type
     * //   'traits_count' => 5,      // Number of traits
     * //   'total_events' => 150     // Total event count
     * // ]
     */
    public static function get_profile(string $anon_id): array {
        if (!self::is_feature_enabled()) {
            return [];
        }
        
        if (empty($anon_id)) {
            return [];
        }
        
        try {
            $service = \Preparing_Pets\Core\Identity\Services\IdentityService::getInstance();
            return $service->get_profile($anon_id);
        } catch (\Exception $e) {
            error_log('AnonIdentity SDK error (get_profile): ' . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Check if the identity feature is enabled
     * 
     * @return bool True if the feature is enabled
     * @since 1.0.0
     * 
     * @example
     * if (AnonIdentity::is_feature_enabled()) {
     *     $anon_id = AnonIdentity::get_or_create_anon_id();
     *     // ... use identity features
     * }
     */
    public static function is_feature_enabled(): bool {
        // Check if the identity feature class exists (feature is loaded)
        if (!class_exists('\Preparing_Pets\Core\Identity\Services\IdentityService')) {
            return false;
        }
        
        // Check if the feature is enabled in settings
        return apply_filters('prep_ppc_identity_enabled', get_option('prep_ppc_identity_enabled', false));
    }
    
    /**
     * Get the current visitor's anonymous ID (if it exists)
     * 
     * @return string|null The anonymous ID or null if not set
     * @since 1.0.0
     * 
     * @example
     * $existing_id = AnonIdentity::get_current_anon_id();
     * if ($existing_id) {
     *     // Visitor already has an ID
     *     AnonIdentity::track_event($existing_id, 'returning_visitor');
     * } else {
     *     // New visitor
     *     $new_id = AnonIdentity::get_or_create_anon_id();
     *     AnonIdentity::track_event($new_id, 'new_visitor');
     * }
     */
    public static function get_current_anon_id(): ?string {
        if (!self::is_feature_enabled()) {
            return null;
        }
        
        try {
            return \Preparing_Pets\Core\Identity\Services\Cookies::get_anon_id();
        } catch (\Exception $e) {
            error_log('AnonIdentity SDK error (get_current_anon_id): ' . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Validate UUID format
     * 
     * @param string $uuid The UUID to validate
     * @return bool True if valid UUIDv4 format
     * @since 1.0.0
     * 
     * @example
     * $uuid = '550e8400-e29b-41d4-a716-446655440000';
     * if (AnonIdentity::is_valid_uuid($uuid)) {
     *     AnonIdentity::track_event($uuid, 'validated_id');
     * }
     */
    public static function is_valid_uuid(string $uuid): bool {
        if (!self::is_feature_enabled()) {
            return false;
        }
        
        return \Preparing_Pets\Core\Identity\Services\Cookies::is_valid_uuid($uuid);
    }
    
    /**
     * Generate a new UUIDv4
     * 
     * @return string A new lowercase UUIDv4 string
     * @since 1.0.0
     * 
     * @example
     * $new_uuid = AnonIdentity::generate_uuid();
     * // Returns something like: "550e8400-e29b-41d4-a716-446655440000"
     */
    public static function generate_uuid(): string {
        if (!self::is_feature_enabled()) {
            return '';
        }
        
        try {
            return \Preparing_Pets\Core\Identity\Services\Cookies::generate_uuid();
        } catch (\Exception $e) {
            error_log('AnonIdentity SDK error (generate_uuid): ' . $e->getMessage());
            return '';
        }
    }
}