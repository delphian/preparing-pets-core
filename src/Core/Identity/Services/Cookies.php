<?php
/**
 * Cookie Management Service for Identity
 * 
 * @package Preparing_Pets_Core\Identity\Services
 * @since 1.0.0
 * @author Preparing Pets
 */

namespace Preparing_Pets\Core\Identity\Services;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Handles cookie operations for identity
 */
final class Cookies {
    
    const COOKIE_NAME = 'prep_ppc_anon_id';
    const LOCALSTORAGE_KEY = 'prep_ppc:anon_id';
    const DEFAULT_TTL_DAYS = 400;
    
    /**
     * Get the anonymous ID from cookie
     * 
     * @return string|null The anonymous ID or null if not found
     */
    public static function get_anon_id(): ?string {
        return isset($_COOKIE[self::COOKIE_NAME]) ? sanitize_text_field($_COOKIE[self::COOKIE_NAME]) : null;
    }
    
    /**
     * Set the anonymous ID cookie with secure defaults
     * 
     * @param string $anon_id The UUID to set
     * @return bool True if cookie was set successfully
     */
    public static function set_anon_id(string $anon_id): bool {
        if (!self::is_valid_uuid($anon_id)) {
            throw new \InvalidArgumentException("Invalid UUID format provided: {$anon_id}");
        }
        
        $ttl_days = \apply_filters('prep_ppc_identity_cookie_ttl_days', self::DEFAULT_TTL_DAYS);
        $expiry = time() + (DAY_IN_SECONDS * $ttl_days);
        
        $secure = is_ssl();
        $http_only = \apply_filters('prep_ppc_identity_http_only_cookie', false);
        $same_site = \apply_filters('prep_ppc_identity_cookie_samesite', 'Lax');
        
        return setcookie(
            self::COOKIE_NAME,
            $anon_id,
            [
                'expires' => $expiry,
                'path' => '/',
                'domain' => '',
                'secure' => $secure,
                'httponly' => $http_only,
                'samesite' => $same_site
            ]
        );
    }
    
    /**
     * Refresh the cookie expiry (rolling TTL)
     * 
     * @param string $anon_id The UUID to refresh
     * @return bool True if cookie was refreshed successfully
     */
    public static function refresh_anon_id(string $anon_id): bool {
        return self::set_anon_id($anon_id);
    }
    
    /**
     * Generate a new UUIDv4
     * 
     * @return string A lowercase UUIDv4 string
     */
    public static function generate_uuid(): string {
        if (function_exists('wp_generate_uuid4')) {
            return strtolower(wp_generate_uuid4());
        }
        
        // Fallback UUID generation
        $data = random_bytes(16);
        $data[6] = chr(ord($data[6]) & 0x0f | 0x40); // Set version to 0100
        $data[8] = chr(ord($data[8]) & 0x3f | 0x80); // Set bits 6-7 to 10
        
        return strtolower(vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4)));
    }
    
    /**
     * Validate UUID format
     * 
     * @param string $uuid The UUID to validate
     * @return bool True if valid UUIDv4 format
     */
    public static function is_valid_uuid(string $uuid): bool {
        $pattern = '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i';
        return (bool) preg_match($pattern, $uuid);
    }
    
    /**
     * Clear the anonymous ID cookie
     * 
     * @return bool True if cookie was cleared successfully
     */
    public static function clear_anon_id(): bool {
        return setcookie(
            self::COOKIE_NAME,
            '',
            [
                'expires' => time() - 3600,
                'path' => '/',
                'domain' => '',
                'secure' => is_ssl(),
                'httponly' => false,
                'samesite' => 'Lax'
            ]
        );
    }
    
    /**
     * Get hash pepper for sensitive data
     * 
     * @return string The pepper string for hashing
     */
    public static function get_hash_pepper(): string {
        $pepper = \get_option('prep_ppc_identity_hash_pepper');
        if (empty($pepper)) {
            $pepper = wp_generate_password(32, true, true);
            \update_option('prep_ppc_identity_hash_pepper', $pepper, false);
        }
        return $pepper;
    }
    
    /**
     * Hash sensitive data with pepper and salt
     * 
     * @param string $data The data to hash
     * @return string The hashed data
     */
    public static function hash_sensitive_data(string $data): string {
        if (empty($data)) {
            return '';
        }
        
        $pepper = self::get_hash_pepper();
        $salt = wp_salt('auth');
        
        return hash('sha256', $pepper . $data . $salt);
    }
}