<?php
/**
 * REST API Controller for Identity
 * 
 * @package Preparing_Pets_Core\Identity\Rest
 * @since 1.0.0
 * @author Preparing Pets
 */

namespace Preparing_Pets\Core\Identity\Rest;

use Preparing_Pets\Core\Identity\Services\IdentityService;
use WP_REST_Controller;
use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * REST API controller for identity operations
 */
final class Controller extends WP_REST_Controller {
    
    protected $namespace = 'preparing-pets/core/identity';
    protected $version = 'v1';
    private $identity_service;
    
    /**
     * Constructor
     */
    public function __construct() {
        $this->identity_service = IdentityService::getInstance();
        $this->namespace = $this->namespace . '/' . $this->version;
    }
    
    /**
     * Register REST API routes
     * 
     * @return void
     */
    public function register_routes(): void {
        // POST /traits - Set traits for identity
        register_rest_route($this->namespace, '/traits', [
            [
                'methods' => \WP_REST_Server::CREATABLE,
                'callback' => [$this, 'set_traits'],
                'permission_callback' => [$this, 'check_anonymous_permission'],
                'args' => $this->get_traits_args()
            ]
        ]);
        
        // POST /events - Track event for identity
        register_rest_route($this->namespace, '/events', [
            [
                'methods' => \WP_REST_Server::CREATABLE,
                'callback' => [$this, 'track_event'],
                'permission_callback' => [$this, 'check_anonymous_permission'],
                'args' => $this->get_event_args()
            ]
        ]);
        
        // POST /link - Link identity to user
        register_rest_route($this->namespace, '/link', [
            [
                'methods' => \WP_REST_Server::CREATABLE,
                'callback' => [$this, 'link_to_user'],
                'permission_callback' => [$this, 'check_user_permission'],
                'args' => $this->get_link_args()
            ]
        ]);
        
        // POST /capabilities - Set technical capabilities for identity
        register_rest_route($this->namespace, '/capabilities', [
            [
                'methods' => \WP_REST_Server::CREATABLE,
                'callback' => [$this, 'set_capabilities'],
                'permission_callback' => [$this, 'check_anonymous_permission'],
                'args' => $this->get_capabilities_args()
            ]
        ]);
        
        // GET /profile/{anon_id} - Get profile for identity (admin only)
        register_rest_route($this->namespace, '/profile/(?P<anon_id>[a-f0-9-]{36})', [
            [
                'methods' => \WP_REST_Server::READABLE,
                'callback' => [$this, 'get_profile'],
                'permission_callback' => [$this, 'check_admin_permission'],
                'args' => [
                    'anon_id' => [
                        'required' => true,
                        'type' => 'string',
                        'format' => 'uuid',
                        'validate_callback' => [$this, 'validate_uuid']
                    ]
                ]
            ]
        ]);
        
        // DELETE /identity/{anon_id} - Delete individual identity (admin only)
        register_rest_route($this->namespace, '/identity/(?P<anon_id>[a-f0-9-]{36})', [
            [
                'methods' => \WP_REST_Server::DELETABLE,
                'callback' => [$this, 'delete_identity'],
                'permission_callback' => [$this, 'check_admin_permission'],
                'args' => [
                    'anon_id' => [
                        'required' => true,
                        'type' => 'string',
                        'format' => 'uuid',
                        'validate_callback' => [$this, 'validate_uuid']
                    ]
                ]
            ]
        ]);
    }
    
    /**
     * Set traits for identity
     * 
     * @param WP_REST_Request $request The request object
     * @return WP_REST_Response|WP_Error Response object or error
     */
    public function set_traits(WP_REST_Request $request) {
        if (!$this->is_feature_enabled()) {
            return new WP_Error('feature_disabled', 'Identity feature is disabled', ['status' => 503]);
        }
        
        $anon_id = $request->get_param('anon_id');
        $traits = $request->get_param('traits');
        
        if (!$anon_id) {
            $anon_id = $this->identity_service->get_or_create_anon_id();
        }
        
        try {
            $this->identity_service->record_traits($anon_id, $traits);
            
            return new WP_REST_Response([
                'success' => true,
                'anon_id' => $anon_id,
                'message' => 'Traits recorded successfully'
            ], 200);
            
        } catch (\Exception $e) {
            return new WP_Error('traits_error', $e->getMessage(), ['status' => 400]);
        }
    }
    
    /**
     * Track event for identity
     * 
     * @param WP_REST_Request $request The request object
     * @return WP_REST_Response|WP_Error Response object or error
     */
    public function track_event(WP_REST_Request $request) {
        if (!$this->is_feature_enabled()) {
            return new WP_Error('feature_disabled', 'Identity feature is disabled', ['status' => 503]);
        }
        
        $anon_id = $request->get_param('anon_id');
        $event = $request->get_param('event');
        $properties = $request->get_param('properties') ?: [];
        
        if (!$anon_id) {
            $anon_id = $this->identity_service->get_or_create_anon_id();
        }
        
        try {
            $this->identity_service->track_event($anon_id, $event, $properties);
            
            return new WP_REST_Response([
                'success' => true,
                'anon_id' => $anon_id,
                'event' => $event,
                'message' => 'Event tracked successfully'
            ], 200);
            
        } catch (\Exception $e) {
            return new WP_Error('event_error', $e->getMessage(), ['status' => 400]);
        }
    }
    
    /**
     * Set technical capabilities for identity
     * 
     * @param WP_REST_Request $request The request object
     * @return WP_REST_Response|WP_Error Response object or error
     */
    public function set_capabilities(WP_REST_Request $request) {
        if (!$this->is_feature_enabled()) {
            return new WP_Error('feature_disabled', 'Identity feature is disabled', ['status' => 503]);
        }
        
        $anon_id = $request->get_param('anon_id');
        $capabilities = $request->get_param('capabilities');
        
        if (!$anon_id) {
            $anon_id = $this->identity_service->get_or_create_anon_id();
        }
        
        try {
            $this->identity_service->capture_technical_capabilities($anon_id, $capabilities);
            
            return new WP_REST_Response([
                'success' => true,
                'anon_id' => $anon_id,
                'message' => 'Technical capabilities recorded successfully'
            ], 200);
            
        } catch (\Exception $e) {
            return new WP_Error('capabilities_error', $e->getMessage(), ['status' => 400]);
        }
    }
    
    /**
     * Link identity to user
     * 
     * @param WP_REST_Request $request The request object
     * @return WP_REST_Response|WP_Error Response object or error
     */
    public function link_to_user(WP_REST_Request $request) {
        if (!$this->is_feature_enabled()) {
            return new WP_Error('feature_disabled', 'Identity feature is disabled', ['status' => 503]);
        }
        
        $anon_id = $request->get_param('anon_id');
        $user_id = $request->get_param('user_id');
        
        // If no anon_id provided, use current visitor's ID
        if (!$anon_id) {
            $anon_id = $this->identity_service->get_or_create_anon_id();
        }
        
        // If no user_id provided, use current user
        if (!$user_id) {
            $user_id = get_current_user_id();
        }
        
        if (!$user_id) {
            return new WP_Error('no_user', 'No user ID provided and no user logged in', ['status' => 401]);
        }
        
        try {
            $this->identity_service->link_to_user($user_id, $anon_id);
            
            return new WP_REST_Response([
                'success' => true,
                'anon_id' => $anon_id,
                'user_id' => $user_id,
                'message' => 'Identity linked successfully'
            ], 200);
            
        } catch (\Exception $e) {
            return new WP_Error('link_error', $e->getMessage(), ['status' => 400]);
        }
    }
    
    /**
     * Get profile for identity (admin only)
     * 
     * @param WP_REST_Request $request The request object
     * @return WP_REST_Response|WP_Error Response object or error
     */
    public function get_profile(WP_REST_Request $request) {
        if (!$this->is_feature_enabled()) {
            return new WP_Error('feature_disabled', 'Identity feature is disabled', ['status' => 503]);
        }
        
        $anon_id = $request->get_param('anon_id');
        
        try {
            $profile = $this->identity_service->get_profile($anon_id);
            
            if (empty($profile)) {
                return new WP_Error('not_found', 'Identity not found', ['status' => 404]);
            }
            
            return new WP_REST_Response($profile, 200);
            
        } catch (\Exception $e) {
            return new WP_Error('profile_error', $e->getMessage(), ['status' => 400]);
        }
    }
    
    /**
     * Delete individual identity
     * 
     * @param WP_REST_Request $request The request object
     * @return WP_REST_Response|WP_Error Response object
     */
    public function delete_identity(WP_REST_Request $request) {
        if (!$this->is_feature_enabled()) {
            return new WP_Error('feature_disabled', 'Identity feature is disabled', ['status' => 503]);
        }
        
        $anon_id = $request->get_param('anon_id');
        
        try {
            // Check if identity exists
            $repos = $this->identity_service->get_repositories();
            $identity = $repos['identities']->get_by_anon_id($anon_id);
            
            if (!$identity) {
                return new WP_Error('not_found', 'Identity not found', ['status' => 404]);
            }
            
            // Delete the identity (this should cascade delete related data)
            $success = $repos['identities']->delete($anon_id);
            
            if (!$success) {
                return new WP_Error('delete_failed', 'Failed to delete identity', ['status' => 500]);
            }
            
            return new WP_REST_Response([
                'success' => true,
                'message' => 'Identity deleted successfully',
                'anon_id' => $anon_id
            ], 200);
            
        } catch (\Exception $e) {
            return new WP_Error('delete_error', $e->getMessage(), ['status' => 400]);
        }
    }
    
    /**
     * Check permission for anonymous operations
     * 
     * @param WP_REST_Request $request The request object
     * @return bool|WP_Error True if allowed, error otherwise
     */
    public function check_anonymous_permission(WP_REST_Request $request) {
        // Check if anonymous REST is allowed
        if (!\get_option('prep_ppc_identity_allow_anonymous_rest', false)) {
            return new WP_Error('anonymous_not_allowed', 'Anonymous REST requests not allowed', ['status' => 403]);
        }
        
        // Rate limiting for anonymous requests
        if (!$this->check_rate_limit($request)) {
            return new WP_Error('rate_limited', 'Rate limit exceeded', ['status' => 429]);
        }
        
        return true;
    }
    
    /**
     * Check permission for user operations
     * 
     * @param WP_REST_Request $request The request object
     * @return bool|WP_Error True if allowed, error otherwise
     */
    public function check_user_permission(WP_REST_Request $request) {
        // Allow logged in users to link their identity
        if (is_user_logged_in()) {
            return true;
        }
        
        // Check if anonymous REST is allowed and we have a valid nonce
        if (\get_option('prep_ppc_identity_allow_anonymous_rest', false) && \wp_verify_nonce($request->get_header('X-WP-Nonce'), 'wp_rest')) {
            return $this->check_rate_limit($request);
        }
        
        return new WP_Error('not_authenticated', 'Authentication required', ['status' => 401]);
    }
    
    /**
     * Check permission for admin operations
     * 
     * @param WP_REST_Request $request The request object
     * @return bool|WP_Error True if allowed, error otherwise
     */
    public function check_admin_permission(WP_REST_Request $request) {
        if (!\current_user_can('manage_options')) {
            return new WP_Error('insufficient_permissions', 'Insufficient permissions', ['status' => 403]);
        }
        
        return true;
    }
    
    /**
     * Check rate limit for requests
     * 
     * @param WP_REST_Request $request The request object
     * @return bool True if under limit, false if over
     */
    private function check_rate_limit(WP_REST_Request $request): bool {
        $ip = $this->get_client_ip();
        if (!$ip) {
            return true; // Can't rate limit without IP
        }
        
        $limit_key = 'prep_ppc_rate_limit_' . md5($ip);
        $current_count = get_transient($limit_key);
        $max_requests = \apply_filters('prep_ppc_identity_rate_limit', 100); // per hour
        
        if ($current_count === false) {
            set_transient($limit_key, 1, HOUR_IN_SECONDS);
            return true;
        }
        
        if ($current_count >= $max_requests) {
            return false;
        }
        
        set_transient($limit_key, $current_count + 1, HOUR_IN_SECONDS);
        return true;
    }
    
    /**
     * Get client IP address
     * 
     * @return string|null The client IP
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
     * Check if feature is enabled
     * 
     * @return bool True if enabled
     */
    private function is_feature_enabled(): bool {
        return \apply_filters('prep_ppc_identity_enabled', \get_option('prep_ppc_identity_enabled', false));
    }
    
    /**
     * Validate UUID format
     * 
     * @param string $value The value to validate
     * @return bool True if valid UUID
     */
    public function validate_uuid(string $value): bool {
        return \Preparing_Pets\Core\Identity\Services\Cookies::is_valid_uuid($value);
    }
    
    /**
     * Get traits endpoint arguments
     * 
     * @return array Argument schema
     */
    private function get_traits_args(): array {
        return [
            'anon_id' => [
                'required' => false,
                'type' => 'string',
                'format' => 'uuid',
                'validate_callback' => function($value) {
                    return empty($value) || $this->validate_uuid($value);
                }
            ],
            'traits' => [
                'required' => true,
                'type' => 'object',
                'validate_callback' => function($value) {
                    return is_array($value) && !empty($value);
                }
            ]
        ];
    }
    
    /**
     * Get event endpoint arguments
     * 
     * @return array Argument schema
     */
    private function get_event_args(): array {
        return [
            'anon_id' => [
                'required' => false,
                'type' => 'string',
                'format' => 'uuid',
                'validate_callback' => function($value) {
                    return empty($value) || $this->validate_uuid($value);
                }
            ],
            'event' => [
                'required' => true,
                'type' => 'string',
                'validate_callback' => function($value) {
                    return !empty($value) && strlen($value) <= 128;
                }
            ],
            'properties' => [
                'required' => false,
                'type' => 'object',
                'default' => []
            ]
        ];
    }
    
    /**
     * Get link endpoint arguments
     * 
     * @return array Argument schema
     */
    private function get_link_args(): array {
        return [
            'anon_id' => [
                'required' => false,
                'type' => 'string',
                'format' => 'uuid',
                'validate_callback' => function($value) {
                    return empty($value) || $this->validate_uuid($value);
                }
            ],
            'user_id' => [
                'required' => false,
                'type' => 'integer',
                'validate_callback' => function($value) {
                    return empty($value) || ($value > 0 && get_user_by('id', $value));
                }
            ]
        ];
    }
    
    /**
     * Get capabilities endpoint arguments
     * 
     * @return array Argument schema
     */
    private function get_capabilities_args(): array {
        return [
            'anon_id' => [
                'required' => false,
                'type' => 'string',
                'format' => 'uuid',
                'validate_callback' => function($value) {
                    return empty($value) || $this->validate_uuid($value);
                }
            ],
            'capabilities' => [
                'required' => true,
                'type' => 'object',
                'properties' => [
                    'screen_width' => [
                        'type' => 'integer',
                        'minimum' => 0
                    ],
                    'screen_height' => [
                        'type' => 'integer',
                        'minimum' => 0
                    ],
                    'viewport_width' => [
                        'type' => 'integer',
                        'minimum' => 0
                    ],
                    'viewport_height' => [
                        'type' => 'integer',
                        'minimum' => 0
                    ],
                    'timezone' => [
                        'type' => 'string'
                    ],
                    'timezone_offset' => [
                        'type' => 'integer',
                        'minimum' => -840,
                        'maximum' => 840
                    ],
                    'language' => [
                        'type' => 'string'
                    ],
                    'languages' => [
                        'type' => 'string'
                    ],
                    'color_depth' => [
                        'type' => 'integer',
                        'minimum' => 1,
                        'maximum' => 48
                    ],
                    'has_touch' => [
                        'type' => 'boolean'
                    ],
                    'has_webgl' => [
                        'type' => 'boolean'
                    ],
                    'has_localstorage' => [
                        'type' => 'boolean'
                    ],
                    'connection_type' => [
                        'type' => 'string',
                        'enum' => ['slow-2g', '2g', '3g', '4g', '5g', 'wifi', 'ethernet', 'bluetooth', 'wimax', 'other', 'unknown']
                    ],
                    'connection_downlink' => [
                        'type' => 'number',
                        'minimum' => 0
                    ],
                    'connection_rtt' => [
                        'type' => 'integer',
                        'minimum' => 0
                    ],
                    'connection_save_data' => [
                        'type' => 'boolean'
                    ],
                    'pixel_density' => [
                        'type' => 'number',
                        'minimum' => 0.5,
                        'maximum' => 10.0
                    ],
                    'hardware_concurrency' => [
                        'type' => 'integer',
                        'minimum' => 1,
                        'maximum' => 128
                    ],
                    'device_memory' => [
                        'type' => 'integer',
                        'minimum' => 1,
                        'maximum' => 512
                    ],
                    'max_touch_points' => [
                        'type' => 'integer',
                        'minimum' => 0,
                        'maximum' => 32
                    ],
                    'pointer_primary' => [
                        'type' => 'string'
                    ],
                    'pointer_alternate' => [
                        'type' => 'string'
                    ],
                    'hover_support' => [
                        'type' => 'string'
                    ],
                    'ua_brands' => [
                        'type' => 'string'
                    ],
                    'ua_platform' => [
                        'type' => 'string'
                    ],
                    'prefers_color_scheme' => [
                        'type' => 'string'
                    ],
                    'prefers_reduced_motion' => [
                        'type' => 'boolean'
                    ],
                    'prefers_contrast' => [
                        'type' => 'string'
                    ],
                    'prefers_reduced_transparency' => [
                        'type' => 'boolean'
                    ],
                    'display_mode' => [
                        'type' => 'string'
                    ],
                    'notification_permission' => [
                        'type' => 'string'
                    ],
                    'is_online' => [
                        'type' => 'boolean'
                    ],
                    'is_automation' => [
                        'type' => 'boolean'
                    ],
                    'bluetooth_available' => [
                        'type' => 'boolean'
                    ],
                    'usb_available' => [
                        'type' => 'boolean'
                    ],
                    'xr_available' => [
                        'type' => 'boolean'
                    ]
                ],
                'validate_callback' => function($value) {
                    return is_array($value) && !empty($value);
                }
            ]
        ];
    }
}
