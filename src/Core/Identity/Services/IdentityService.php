<?php
/**
 * Core Identity Service
 * 
 * @package Preparing_Pets_Core\Identity\Services
 * @since 1.0.0
 * @author Preparing Pets
 */

namespace Preparing_Pets\Core\Identity\Services;

use Preparing_Pets\Core\Identity\Services\Repositories\IdentitiesRepository;
use Preparing_Pets\Core\Identity\Services\Repositories\TraitsRepository;
use Preparing_Pets\Core\Identity\Services\Repositories\EventsRepository;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Main service class for identity management
 */
final class IdentityService {
    
    private static ?IdentityService $instance = null;
    private IdentitiesRepository $identities_repo;
    private TraitsRepository $traits_repo;
    private EventsRepository $events_repo;
    
    /**
     * Constructor
     */
    private function __construct() {
        $this->identities_repo = new IdentitiesRepository();
        $this->traits_repo = new TraitsRepository();
        $this->events_repo = new EventsRepository();
        
        \add_action('init', [$this, 'ensure_anon_id']);
        \add_action('wp_login', [$this, 'on_user_login'], 10, 2);
        \add_action('prep_ppc_identity_cleanup', [$this, 'cleanup_old_data']);
        \add_action('prep_ppc_identity_purge_non_js', [$this, 'purge_non_js_identities']);
        
        // Connect user setting to REST API tracking filter
        \add_filter('prep_ppc_identity_enable_rest', [$this, 'should_enable_rest_tracking']);
    }
    
    /**
     * Get singleton instance
     * 
     * @return IdentityService
     */
    public static function getInstance(): IdentityService {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Get or create anonymous ID
     * 
     * @return string The anonymous ID
     */
    public function get_or_create_anon_id(): string {
        $anon_id = Cookies::get_anon_id();
        
        if (empty($anon_id) || !Cookies::is_valid_uuid($anon_id)) {
            $anon_id = $this->create_new_identity();
        } else {
            // Refresh cookie and update last seen with current page
            Cookies::refresh_anon_id($anon_id);
            $current_url = $this->get_current_page_url();
            $this->identities_repo->update_last_seen($anon_id, $current_url);
        }
        
        return $anon_id;
    }
    
    /**
     * Create a new identity
     * 
     * @return string The new identity ID
     */
    private function create_new_identity(): string {
        $anon_id = Cookies::generate_uuid();
        $user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : null;
        $ip_address = $this->get_client_ip();
        
        // Set cookie
        Cookies::set_anon_id($anon_id);
        
        // Create database record
        $this->identities_repo->create($anon_id, null, $user_agent, $ip_address);
        
        \do_action('prep_ppc_identity_created', $anon_id);
        
        return $anon_id;
    }
    
    /**
     * Link identity to user account
     * 
     * @param int $user_id The user ID to link to
     * @param string|null $anon_id Optional specific anon ID, uses current if null
     * @return void
     * @throws \InvalidArgumentException If user_id is invalid
     */
    public function link_to_user(int $user_id, ?string $anon_id = null): void {
        if ($user_id <= 0) {
            throw new \InvalidArgumentException("User ID must be positive: {$user_id}");
        }
        
        if ($anon_id === null) {
            $anon_id = $this->get_or_create_anon_id();
        }
        
        if (!Cookies::is_valid_uuid($anon_id)) {
            throw new \InvalidArgumentException("Invalid UUID format: {$anon_id}");
        }
        
        // Link identity
        $this->identities_repo->link_to_user($anon_id, $user_id);
        
        // Update events with user ID
        $this->events_repo->link_events_to_user($anon_id, $user_id);
        
        \do_action('prep_ppc_identity_linked', $anon_id, $user_id);
    }
    
    /**
     * Record traits for identity
     * 
     * @param string $anon_id The identity ID
     * @param array $traits Key-value pairs of traits to record
     * @return void
     * @throws \InvalidArgumentException If anon_id is invalid
     */
    public function record_traits(string $anon_id, array $traits): void {
        if (!Cookies::is_valid_uuid($anon_id)) {
            throw new \InvalidArgumentException("Invalid UUID format: {$anon_id}");
        }
        
        if (empty($traits)) {
            return;
        }
        
        $filtered_traits = \apply_filters('prep_ppc_identity_traits', $traits, $anon_id);
        $this->traits_repo->set_traits($anon_id, $filtered_traits);
        
        \do_action('prep_ppc_identity_traits_recorded', $anon_id, $filtered_traits);
    }
    
    /**
     * Track event for identity
     * 
     * @param string $anon_id The identity ID
     * @param string $event The event name
     * @param array $properties Optional event properties
     * @return void
     * @throws \InvalidArgumentException If parameters are invalid
     */
    public function track_event(string $anon_id, string $event, array $properties = []): void {
        if (!Cookies::is_valid_uuid($anon_id)) {
            throw new \InvalidArgumentException("Invalid UUID format: {$anon_id}");
        }
        
        $event = sanitize_text_field($event);
        if (empty($event)) {
            throw new \InvalidArgumentException("Event name cannot be empty");
        }
        
        // Get linked user ID if available
        $identity = $this->identities_repo->get_by_anon_id($anon_id);
        $user_id = $identity ? $identity['user_id'] : null;
        
        $filtered_properties = \apply_filters('prep_ppc_identity_event_properties', $properties, $event, $anon_id);
        
        $this->events_repo->track_event($anon_id, $event, $filtered_properties, $user_id);
        
        \do_action('prep_ppc_identity_event_tracked', $anon_id, $event, $filtered_properties);
    }
    
    /**
     * Get complete profile for identity
     * 
     * @param string $anon_id The identity ID
     * @return array Profile data including identity, traits, and recent events
     */
    public function get_profile(string $anon_id): array {
        if (!Cookies::is_valid_uuid($anon_id)) {
            return [];
        }
        
        $identity = $this->identities_repo->get_by_anon_id($anon_id);
        if (!$identity) {
            return [];
        }
        
        $traits = $this->traits_repo->get_traits($anon_id);
        $recent_events = $this->events_repo->get_events($anon_id, 20);
        $event_stats = $this->events_repo->get_event_stats($anon_id);
        
        return [
            'identity' => $identity,
            'traits' => $traits,
            'recent_events' => $recent_events,
            'event_stats' => $event_stats,
            'traits_count' => count($traits),
            'total_events' => $this->events_repo->get_events_count($anon_id)
        ];
    }
    
    /**
     * Ensure anonymous ID is set on init
     * 
     * @return void
     */
    public function ensure_anon_id(): void {
        if (!$this->is_feature_enabled()) {
            return;
        }
        
        // Check URL exclusions first - applies to all requests
        if ($this->is_excluded_url()) {
            return;
        }
        
        // Skip for admin pages, AJAX, REST API unless specifically enabled
        if (\is_admin() && !\wp_doing_ajax()) {
            return;
        }
        
        if (\wp_doing_ajax() && !\apply_filters('prep_ppc_identity_enable_ajax', false)) {
            return;
        }
        
        if (defined('REST_REQUEST') && REST_REQUEST) {
            if (!\apply_filters('prep_ppc_identity_enable_rest', false)) {
                return;
            }
        }
        
        // Skip wp-cron.php and other system requests
        if (\wp_doing_cron()) {
            return;
        }
        
        // Skip CLI requests
        if (defined('WP_CLI') && WP_CLI) {
            return;
        }
        
        // Skip XML-RPC requests
        if (defined('XMLRPC_REQUEST') && XMLRPC_REQUEST) {
            return;
        }
        
        // Skip trackback/pingback requests
        if (\is_trackback()) {
            return;
        }
        
        // Skip feed requests
        if (\is_feed()) {
            return;
        }
        
        // Skip robots.txt and sitemap requests
        $request_uri = $_SERVER['REQUEST_URI'] ?? '';
        if (strpos($request_uri, '/robots.txt') !== false || 
            strpos($request_uri, '/sitemap') !== false) {
            return;
        }
        
        // Check configurable URL exclusions
        if ($this->is_excluded_url()) {
            return;
        }
        
        // Check if user is logged in
        if (\is_user_logged_in()) {
            $user_id = \get_current_user_id();
            $this->ensure_user_identity($user_id);
        } else {
            // Anonymous user - create identity
            $this->get_or_create_anon_id();
        }
    }
    
    /**
     * Ensure a logged-in user has an identity record
     * 
     * @param int $user_id The user ID
     * @return string The identity ID (anonymous ID linked to user)
     */
    private function ensure_user_identity(int $user_id): string {
        // Check if user already has a linked identity
        $existing_identity = $this->identities_repo->get_single_by_user_id($user_id);
        
        if ($existing_identity) {
            // User already has an identity - update last seen with current page
            $current_url = $this->get_current_page_url();
            $this->identities_repo->update_last_seen($existing_identity['anon_id'], $current_url);
            return $existing_identity['anon_id'];
        }
        
        // User has no identity - create one and link it
        $anon_id = $this->create_new_identity();
        $this->link_to_user($user_id, $anon_id);
        
        return $anon_id;
    }
    
    /**
     * Check if URL should be excluded from tracking
     * 
     * Supports fast pattern matching:
     * - ^pattern = starts with (much faster than regex)
     * - pattern$ = ends with (much faster than regex)
     * - pattern = contains anywhere (current behavior)
     * 
     * @param string|null $url URL to check (defaults to current REQUEST_URI)
     * @return bool True if URL should be excluded
     */
    public function is_excluded_url(?string $url = null): bool {
        $excluded_patterns = \get_option('prep_ppc_identity_excluded_urls');
        if (empty($excluded_patterns)) {
            return false;
        }
        
        $patterns = array_map('trim', explode("\n", $excluded_patterns));
        $request_uri = $url ?? ($_SERVER['REQUEST_URI'] ?? '');
        
        foreach ($patterns as $pattern) {
            if (empty($pattern)) {
                continue;
            }
            
            // Check for start anchor (^)
            if (strpos($pattern, '^') === 0) {
                $pattern_without_anchor = substr($pattern, 1);
                if (strpos($request_uri, $pattern_without_anchor) === 0) {
                    return true;
                }
            }
            // Check for end anchor ($)
            elseif (substr($pattern, -1) === '$') {
                $pattern_without_anchor = substr($pattern, 0, -1);
                $pattern_length = strlen($pattern_without_anchor);
                if ($pattern_length > 0 && substr($request_uri, -$pattern_length) === $pattern_without_anchor) {
                    return true;
                }
            }
            // Default: substring matching anywhere
            else {
                if (strpos($request_uri, $pattern) !== false) {
                    return true;
                }
            }
        }
        
        return false;
    }
    
    /**
     * Check if REST API tracking should be enabled
     * 
     * @param bool $default Default value
     * @return bool Whether REST API tracking should be enabled
     */
    public function should_enable_rest_tracking(bool $default): bool {
        return (bool) \get_option('prep_ppc_identity_allow_anonymous_rest', false);
    }
    
    /**
     * Handle user login to link identity
     * 
     * @param string $user_login User login name
     * @param \WP_User $user User object
     * @return void
     */
    public function on_user_login(string $user_login, \WP_User $user): void {
        if (!$this->is_feature_enabled()) {
            return;
        }
        
        $anon_id = Cookies::get_anon_id();
        if (!empty($anon_id) && Cookies::is_valid_uuid($anon_id)) {
            try {
                // Link existing identity to user
                $this->link_to_user($user->ID, $anon_id);
            } catch (\Exception $e) {
                error_log("Failed to link identity on login: " . $e->getMessage());
            }
        } else {
            // No identity exists - create one for the logged-in user
            try {
                $this->ensure_user_identity($user->ID);
            } catch (\Exception $e) {
                error_log("Failed to create identity for logged-in user: " . $e->getMessage());
            }
        }
    }
    
    /**
     * Track user session activity
     * 
     * @param int $user_id The user ID
     * @return void
     */
    public function track_user_session(int $user_id): void {
        if (!$this->is_feature_enabled()) {
            return;
        }
        
        $identity = $this->identities_repo->get_single_by_user_id($user_id);
        if ($identity) {
            // Update last seen timestamp with current page
            $current_url = $this->get_current_page_url();
            $this->identities_repo->update_last_seen($identity['anon_id'], $current_url);
            
            // Optionally track session event
            $this->track_event($identity['anon_id'], 'user_session', [
                'user_id' => $user_id,
                'session_start' => time()
            ]);
        }
    }
    
    /**
     * Check if identity feature is enabled
     * 
     * @return bool True if enabled
     */
    private function is_feature_enabled(): bool {
        return \apply_filters('prep_ppc_identity_enabled', \get_option('prep_ppc_identity_enabled', false));
    }
    
    /**
     * Get client IP address
     * 
     * @return string|null The client IP address
     */
    private function get_client_ip(): ?string {
        $ip_keys = ['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_FORWARDED', 'HTTP_X_CLUSTER_CLIENT_IP', 'HTTP_FORWARDED_FOR', 'HTTP_FORWARDED', 'REMOTE_ADDR'];
        
        foreach ($ip_keys as $key) {
            if (array_key_exists($key, $_SERVER) === true) {
                $ip = $_SERVER[$key];
                if (strpos($ip, ',') !== false) {
                    $ip = explode(',', $ip)[0];
                }
                $ip = trim($ip);
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return $ip;
                }
            }
        }
        
        return $_SERVER['REMOTE_ADDR'] ?? null;
    }
    
    /**
     * Clean up old data (scheduled task)
     * 
     * @return void
     */
    public function cleanup_old_data(): void {
        $identity_retention_days = \apply_filters('prep_ppc_identity_retention_days', 400);
        $event_retention_days = \apply_filters('prep_ppc_identity_event_retention_days', 90);
        $trait_retention_days = \apply_filters('prep_ppc_identity_trait_retention_days', 400);
        
        $identities_cleaned = $this->identities_repo->cleanup_old_identities($identity_retention_days);
        $events_cleaned = $this->events_repo->cleanup_old_events($event_retention_days);
        $traits_cleaned = $this->traits_repo->cleanup_old_traits($trait_retention_days);
        
        \do_action('prep_ppc_identity_cleanup_completed', [
            'identities' => $identities_cleaned,
            'events' => $events_cleaned,
            'traits' => $traits_cleaned
        ]);
        
        error_log("Identity cleanup completed: {$identities_cleaned} identities, {$events_cleaned} events, {$traits_cleaned} traits");
    }

    /**
     * Purge identities that have not reported JavaScript capabilities.
     *
     * @param bool $force When true, runs even if automatic purge is disabled.
     * @return int Number of identities purged in this execution.
     */
    public function purge_non_js_identities(bool $force = false): int {
        $allow_rest = (bool) \get_option('prep_ppc_identity_allow_anonymous_rest', false);
        $auto_purge_enabled = (bool) \get_option('prep_ppc_identity_auto_purge_non_js', false);

        if (!$allow_rest) {
            return 0;
        }

        if (!$auto_purge_enabled && !$force) {
            return 0;
        }

        $cutoff_timestamp = time() - DAY_IN_SECONDS;
        $batch_size = (int) \apply_filters('prep_ppc_identity_auto_purge_batch_size', 250);

        if ($force) {
            $batch_size = (int) \apply_filters('prep_ppc_identity_manual_purge_batch_size', $batch_size);
        }

        try {
            $purged = $this->identities_repo->purge_non_js_identities($cutoff_timestamp, $batch_size);
        } catch (\InvalidArgumentException $exception) {
            \error_log('Identity auto purge skipped: ' . $exception->getMessage());
            return 0;
        }

        if ($purged > 0) {
            \do_action('prep_ppc_identity_purge_non_js_completed', [
                'purged' => $purged,
                'cutoff' => $cutoff_timestamp,
                'forced' => $force,
            ]);
        }

        return $purged;
    }
    
    /**
     * Capture technical capabilities from client-side data
     * 
     * @param string $anon_id The anonymous ID
     * @param array $capabilities Technical capabilities data
     * @return void
     */
    public function capture_technical_capabilities(string $anon_id, array $capabilities): void {
        if (!$this->is_feature_enabled()) {
            return;
        }
        
        // Validate anonymous ID
        if (!Cookies::is_valid_uuid($anon_id)) {
            throw new \InvalidArgumentException('Invalid anonymous ID format');
        }
        
        $tech_data = [];

        $int_fields = [
            'screen_width', 'screen_height', 'viewport_width', 'viewport_height',
            'color_depth', 'hardware_concurrency', 'device_memory', 'max_touch_points',
            'timezone_offset', 'connection_rtt'
        ];

        foreach ($int_fields as $field) {
            if (isset($capabilities[$field]) && $capabilities[$field] !== null && $capabilities[$field] !== '') {
                $tech_data[$field] = (int) $capabilities[$field];
            }
        }

        $float_fields = ['pixel_density', 'connection_downlink'];
        foreach ($float_fields as $field) {
            if (isset($capabilities[$field]) && $capabilities[$field] !== null && $capabilities[$field] !== '') {
                $tech_data[$field] = (float) $capabilities[$field];
            }
        }

        $bool_fields = [
            'has_touch', 'has_webgl', 'has_localstorage', 'connection_save_data',
            'prefers_reduced_motion', 'prefers_reduced_transparency', 'is_online',
            'is_automation', 'bluetooth_available', 'usb_available', 'xr_available'
        ];

        foreach ($bool_fields as $field) {
            if (isset($capabilities[$field])) {
                $tech_data[$field] = (bool) $capabilities[$field];
            }
        }

        $string_fields = [
            'connection_type', 'timezone', 'language', 'pointer_primary', 'pointer_alternate',
            'hover_support', 'ua_platform', 'prefers_color_scheme', 'prefers_contrast',
            'display_mode', 'notification_permission'
        ];

        foreach ($string_fields as $field) {
            if (!empty($capabilities[$field]) && is_string($capabilities[$field])) {
                $tech_data[$field] = sanitize_text_field($capabilities[$field]);
            }
        }

        if (!empty($capabilities['ua_brands'])) {
            $brands_value = is_string($capabilities['ua_brands']) ? $capabilities['ua_brands'] : wp_json_encode($capabilities['ua_brands']);
            $tech_data['ua_brands'] = sanitize_textarea_field($brands_value);
        }

        if (!empty($capabilities['languages'])) {
            if (is_array($capabilities['languages'])) {
                $tech_data['languages'] = sanitize_text_field(implode(',', $capabilities['languages']));
            } else {
                $tech_data['languages'] = sanitize_text_field($capabilities['languages']);
            }
        }

        if (!empty($capabilities['timezone']) && empty($tech_data['timezone'])) {
            $tech_data['timezone'] = sanitize_text_field($capabilities['timezone']);
        }

        if (!empty($capabilities['language']) && empty($tech_data['language'])) {
            $tech_data['language'] = sanitize_text_field($capabilities['language']);
        }

        if (!empty($tech_data)) {
            $this->identities_repo->update_technical_capabilities($anon_id, $tech_data);
        }
    }
    
    /**
     * Get current page URL for tracking
     * 
     * @return string The current page URL
     */
    private function get_current_page_url(): string {
        // For AJAX requests, try to get the referrer path
        if (defined('DOING_AJAX') && DOING_AJAX && !empty($_SERVER['HTTP_REFERER'])) {
            $referrer = esc_url_raw($_SERVER['HTTP_REFERER']);
            // Extract path from full URL for consistency
            $parsed = parse_url($referrer);
            return $parsed['path'] ?? '/';
        }
        
        // For regular requests, use REQUEST_URI (path from root)
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        
        // Truncate if too long (max 500 chars as per schema)
        if (strlen($uri) > 500) {
            $uri = substr($uri, 0, 497) . '...';
        }
        
        return sanitize_text_field($uri);
    }
    
    /**
     * Get repositories for admin use
     * 
     * @return array Array of repository instances
     */
    public function get_repositories(): array {
        return [
            'identities' => $this->identities_repo,
            'traits' => $this->traits_repo,
            'events' => $this->events_repo
        ];
    }
}
