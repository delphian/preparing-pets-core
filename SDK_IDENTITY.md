# Identity Management SDK Documentation

## Overview

The Preparing Pets Core Identity Management SDK provides a comprehensive anonymous visitor tracking and identity management system for WordPress plugins. This system enables plugins to track anonymous visitors, link identities to user accounts, record visitor traits, and track user events while maintaining privacy and control.

**Key Features:**
- Anonymous visitor ID generation and management
- User account linking with identity persistence
- Trait recording and retrieval
- Event tracking with properties
- Cookie-based identity persistence
- REST API integration
- Privacy-focused design with configurable retention
- Multi-site support
- Feature enable/disable controls

## Architecture Overview

### Core Components

1. **AnonIdentity SDK Facade** - Main API interface for other plugins
2. **IdentityService** - Core service managing all identity operations
3. **Cookie Management** - Secure UUID storage and retrieval
4. **Repository Layer** - Database operations for identities, traits, and events
5. **REST API** - JavaScript SDK integration endpoints
6. **Admin Interface** - Management and analytics interface

### Identity Management Philosophy

**IMPORTANT**: The identity system is designed with **privacy-first principles**:
- Anonymous by default - no PII collected automatically
- Explicit user consent for tracking
- Configurable data retention policies
- Secure cookie handling with privacy controls
- Feature can be completely disabled

### Automatic User Association

**CRITICAL BEHAVIOR**: The identity system **automatically associates** anonymous UUIDs with user accounts in these scenarios:

1. **User Login** (`wp_login` hook): When a user logs in, the system automatically:
   - **If visitor has existing anonymous ID**: Links their current anonymous ID (from cookie) to their user account
   - **If no anonymous ID exists**: Creates a new anonymous ID and immediately links it to the user

2. **Page Load for Logged-in Users**: On every page load, if a user is logged in, the system automatically:
   - Ensures they have an identity record
   - Creates and links a new anonymous ID if they don't have one yet

3. **Seamless Transition**: This enables smooth visitor-to-user conversion:
   ```
   Anonymous visitor → Gets UUID abc-123 → Browses & tracks events → 
   Registers/Logs in → abc-123 automatically linked to User ID 456 → 
   All previous anonymous activity preserved under their user account
   ```

**No Manual Intervention Required**: Plugin developers don't need to explicitly call `link_to_user()` for normal login flows - it happens automatically. Manual linking is only needed for special cases like retroactive associations or custom business logic.

## Basic Implementation

### 1. Check Feature Availability

Always verify the identity feature is enabled before using:

```php
// Check if identity SDK is available
if (!class_exists('\Preparing_Pets\Core\Identity\AnonIdentity')) {
    // Identity SDK not available
    return;
}

// Check if identity feature is enabled
if (!\Preparing_Pets\Core\Identity\AnonIdentity::is_feature_enabled()) {
    // Feature is disabled in settings
    return;
}
```

### 2. Get or Create Anonymous ID

The most basic operation - get an anonymous ID for the current visitor:

```php
use Preparing_Pets\Core\Identity\AnonIdentity;

// Get or create anonymous ID for current visitor
$anon_id = AnonIdentity::get_or_create_anon_id();

if (!empty($anon_id)) {
    // Use the identity ID for tracking
    error_log("Current visitor ID: {$anon_id}");
}
```

### 3. Track Events

Record visitor behavior with events:

```php
use Preparing_Pets\Core\Identity\AnonIdentity;

$anon_id = AnonIdentity::get_or_create_anon_id();

// Simple event tracking
AnonIdentity::track_event($anon_id, 'page_view');

// Event with detailed properties
AnonIdentity::track_event($anon_id, 'article_read', [
    'article_id' => 123,
    'article_title' => 'Dog Training Tips',
    'category' => 'training',
    'read_duration' => 45,
    'completion_rate' => 0.8,
    'referrer' => 'search'
]);

// E-commerce events
AnonIdentity::track_event($anon_id, 'product_view', [
    'product_id' => 'collar-001',
    'product_name' => 'Premium Dog Collar',
    'price' => 29.99,
    'currency' => 'USD'
]);
```

### 4. Record Visitor Traits

Store persistent characteristics about visitors:

```php
use Preparing_Pets\Core\Identity\AnonIdentity;

$anon_id = AnonIdentity::get_or_create_anon_id();

// Record visitor traits
AnonIdentity::record_traits($anon_id, [
    'preferred_language' => 'en',
    'location_country' => 'US',
    'user_type' => 'pet_owner',
    'interests' => ['dogs', 'training', 'health'],
    'experience_level' => 'beginner',
    'pet_count' => 2
]);

// Update specific traits (merges with existing)
AnonIdentity::record_traits($anon_id, [
    'newsletter_subscriber' => true,
    'last_purchase_category' => 'toys'
]);
```

### 5. Link to User Accounts

Connect anonymous visitors to registered users:

```php
use Preparing_Pets\Core\Identity\AnonIdentity;

// When user registers or logs in
add_action('wp_login', function($user_login, $user) {
    if (!AnonIdentity::is_feature_enabled()) {
        return;
    }
    
    try {
        // Link current visitor's identity to user account
        AnonIdentity::link_to_user($user->ID);
        
        // Record the registration event
        $anon_id = AnonIdentity::get_or_create_anon_id();
        AnonIdentity::track_event($anon_id, 'user_registered', [
            'user_id' => $user->ID,
            'registration_method' => 'manual'
        ]);
        
    } catch (Exception $e) {
        error_log('Failed to link identity: ' . $e->getMessage());
    }
}, 10, 2);

// Link specific anonymous ID to user
$specific_anon_id = '550e8400-e29b-41d4-a716-446655440000';
AnonIdentity::link_to_user(123, $specific_anon_id);
```

## Advanced Usage Examples

### E-commerce Integration

```php
use Preparing_Pets\Core\Identity\AnonIdentity;

class MyStoreTracking {
    
    public function track_product_view($product_id, $product_data) {
        if (!AnonIdentity::is_feature_enabled()) {
            return;
        }
        
        $anon_id = AnonIdentity::get_or_create_anon_id();
        
        AnonIdentity::track_event($anon_id, 'product_viewed', [
            'product_id' => $product_id,
            'product_name' => $product_data['name'],
            'category' => $product_data['category'],
            'price' => $product_data['price'],
            'in_stock' => $product_data['stock'] > 0
        ]);
        
        // Update visitor traits based on product interest
        AnonIdentity::record_traits($anon_id, [
            'interested_categories' => array_merge(
                $this->get_existing_interests($anon_id),
                [$product_data['category']]
            ),
            'price_range_viewed' => $this->calculate_price_range($product_data['price'])
        ]);
    }
    
    public function track_purchase($order_id, $order_data) {
        if (!AnonIdentity::is_feature_enabled()) {
            return;
        }
        
        $anon_id = AnonIdentity::get_or_create_anon_id();
        
        AnonIdentity::track_event($anon_id, 'purchase_completed', [
            'order_id' => $order_id,
            'total' => $order_data['total'],
            'items_count' => count($order_data['items']),
            'payment_method' => $order_data['payment_method']
        ]);
        
        // Update customer traits
        AnonIdentity::record_traits($anon_id, [
            'customer_type' => 'purchaser',
            'total_lifetime_value' => $this->calculate_ltv($anon_id),
            'last_purchase_date' => current_time('mysql')
        ]);
    }
}
```

### Content Engagement Tracking

```php
use Preparing_Pets\Core\Identity\AnonIdentity;

class ContentTracking {
    
    public function track_article_engagement($post_id) {
        if (!AnonIdentity::is_feature_enabled()) {
            return;
        }
        
        $anon_id = AnonIdentity::get_or_create_anon_id();
        $post = get_post($post_id);
        
        AnonIdentity::track_event($anon_id, 'article_viewed', [
            'post_id' => $post_id,
            'post_title' => $post->post_title,
            'post_category' => get_the_category($post_id)[0]->name ?? 'uncategorized',
            'word_count' => str_word_count(strip_tags($post->post_content)),
            'author_id' => $post->post_author
        ]);
        
        // Track reading progress via JavaScript
        $this->enqueue_reading_tracker($anon_id, $post_id);
    }
    
    public function track_newsletter_signup($email, $preferences) {
        if (!AnonIdentity::is_feature_enabled()) {
            return;
        }
        
        $anon_id = AnonIdentity::get_or_create_anon_id();
        
        AnonIdentity::track_event($anon_id, 'newsletter_signup', [
            'preferences' => $preferences,
            'source' => 'website'
        ]);
        
        AnonIdentity::record_traits($anon_id, [
            'newsletter_subscriber' => true,
            'email_preferences' => $preferences,
            'contact_consent' => true
        ]);
    }
}
```

### User Behavior Analysis

```php
use Preparing_Pets\Core\Identity\AnonIdentity;

class BehaviorAnalyzer {
    
    public function analyze_visitor_profile($anon_id) {
        if (!AnonIdentity::is_feature_enabled()) {
            return null;
        }
        
        $profile = AnonIdentity::get_profile($anon_id);
        
        if (empty($profile)) {
            return null;
        }
        
        $analysis = [
            'visitor_type' => $this->determine_visitor_type($profile),
            'engagement_level' => $this->calculate_engagement($profile['recent_events']),
            'interests' => $this->extract_interests($profile['traits']),
            'value_score' => $this->calculate_value_score($profile)
        ];
        
        return $analysis;
    }
    
    private function determine_visitor_type($profile) {
        $events = $profile['recent_events'];
        $traits = $profile['traits'];
        
        // Check if user made purchases
        $purchase_events = array_filter($events, function($event) {
            return $event['event'] === 'purchase_completed';
        });
        
        if (!empty($purchase_events)) {
            return 'customer';
        }
        
        // Check engagement level
        if (count($events) > 10) {
            return 'engaged_visitor';
        }
        
        if (isset($traits['newsletter_subscriber']) && $traits['newsletter_subscriber']) {
            return 'subscriber';
        }
        
        return 'casual_visitor';
    }
    
    public function get_personalization_data($anon_id) {
        $profile = AnonIdentity::get_profile($anon_id);
        
        return [
            'recommended_products' => $this->get_product_recommendations($profile),
            'content_preferences' => $this->get_content_preferences($profile),
            'messaging' => $this->get_personalized_messaging($profile)
        ];
    }
}
```

## JavaScript SDK Integration

The identity system provides a JavaScript SDK for frontend tracking that follows our standardized frontend patterns:

### Basic JavaScript Usage

```javascript
// Check if SDK is available - follows PreparingPets namespace pattern
if (typeof window.PreparingPets?.Core?.Identity?.Manager !== 'undefined') {
    const identityManager = window.PreparingPets.Core.Identity.Manager;
    
    // Get current visitor's anonymous ID
    const anonId = identityManager.getAnonId();
    
    // Track events from JavaScript
    identityManager.track('button_clicked', {
        button_id: 'newsletter-signup',
        page: 'homepage'
    });
    
    // Record traits
    identityManager.traits({
        preferred_theme: 'dark',
        timezone: Intl.DateTimeFormat().resolvedOptions().timeZone
    });
    
    // Check if identity tracking is enabled
    if (identityManager.isEnabled()) {
        // Safe to use identity features
    }
}
```

### Advanced JavaScript Tracking

```javascript
class AdvancedTracking {
    
    constructor() {
        this.identityManager = window.PreparingPets?.Core?.Identity?.Manager;
        this.anonId = this.identityManager?.getAnonId();
        this.initTracking();
    }
    
    initTracking() {
        if (!this.anonId) return;
        
        // Track page engagement
        this.trackPageEngagement();
        
        // Track scroll depth
        this.trackScrollDepth();
        
        // Track form interactions
        this.trackFormInteractions();
    }
    
    trackPageEngagement() {
        let startTime = Date.now();
        let engaged = false;
        
        // Track engagement events
        ['click', 'scroll', 'keydown'].forEach(event => {
            document.addEventListener(event, () => {
                if (!engaged) {
                    engaged = true;
                    this.identityManager.track('page_engaged', {
                        time_to_engagement: Date.now() - startTime,
                        page_url: window.location.href
                    });
                }
            }, { once: true });
        });
        
        // Track time on page
        window.addEventListener('beforeunload', () => {
            this.identityManager.track('page_exit', {
                time_on_page: Date.now() - startTime,
                engaged: engaged
            });
        });
    }
    
    trackScrollDepth() {
        let maxScroll = 0;
        
        window.addEventListener('scroll', () => {
            const scrollPercent = Math.round(
                (window.scrollY / (document.body.scrollHeight - window.innerHeight)) * 100
            );
            
            if (scrollPercent > maxScroll) {
                maxScroll = scrollPercent;
                
                // Track scroll milestones
                if ([25, 50, 75, 90].includes(scrollPercent)) {
                    this.identityManager.track('scroll_depth', {
                        depth_percent: scrollPercent,
                        page_url: window.location.href
                    });
                }
            }
        });
    }
}

// Initialize advanced tracking
document.addEventListener('DOMContentLoaded', () => {
    new AdvancedTracking();
});
```

## Profile Data Structure

The `get_profile()` method returns comprehensive visitor data:

```php
$profile = AnonIdentity::get_profile($anon_id);

// Profile structure:
[
    'identity' => [
        'id' => 1,
        'anon_id' => '550e8400-e29b-41d4-a716-446655440000',
        'user_id' => 123, // null if not linked to user
        'first_seen' => '2023-10-01 10:00:00',
        'last_seen' => '2023-10-01 15:30:00',
        'user_agent_hash' => 'abc123...', // hashed for privacy
        'ip_address_hash' => 'def456...'  // hashed for privacy
    ],
    
    'traits' => [
        'preferred_language' => 'en',
        'location_country' => 'US',
        'user_type' => 'pet_owner',
        'interests' => ['dogs', 'training'],
        'newsletter_subscriber' => true
    ],
    
    'recent_events' => [
        [
            'id' => 1,
            'event' => 'page_view',
            'properties' => ['page' => '/training-tips'],
            'created_at' => '2023-10-01 15:25:00'
        ],
        // ... more events
    ],
    
    'event_stats' => [
        'page_view' => 15,
        'article_read' => 5,
        'product_view' => 3
    ],
    
    'traits_count' => 5,
    'total_events' => 23
]
```

## Error Handling and Edge Cases

### Graceful Degradation

```php
use Preparing_Pets\Core\Identity\AnonIdentity;

class SafeIdentityTracking {
    
    public function track_safely($event, $properties = []) {
        try {
            // Always check if feature is enabled first
            if (!AnonIdentity::is_feature_enabled()) {
                return false;
            }
            
            $anon_id = AnonIdentity::get_or_create_anon_id();
            
            if (empty($anon_id)) {
                error_log('Identity tracking failed: no anonymous ID available');
                return false;
            }
            
            AnonIdentity::track_event($anon_id, $event, $properties);
            return true;
            
        } catch (InvalidArgumentException $e) {
            // Handle validation errors
            error_log("Identity validation error: " . $e->getMessage());
            return false;
            
        } catch (Exception $e) {
            // Handle other errors gracefully
            error_log("Identity tracking error: " . $e->getMessage());
            return false;
        }
    }
    
    public function get_visitor_id_safely() {
        try {
            if (!AnonIdentity::is_feature_enabled()) {
                return null;
            }
            
            // Get existing ID without creating new one
            return AnonIdentity::get_current_anon_id();
            
        } catch (Exception $e) {
            error_log("Failed to get visitor ID: " . $e->getMessage());
            return null;
        }
    }
}
```

### Validation Helpers

```php
use Preparing_Pets\Core\Identity\AnonIdentity;

// Validate UUID format
$uuid = '550e8400-e29b-41d4-a716-446655440000';
if (AnonIdentity::is_valid_uuid($uuid)) {
    // Use the UUID
    AnonIdentity::track_event($uuid, 'validated_event');
}

// Generate new UUID
$new_uuid = AnonIdentity::generate_uuid();

// Validate before using
if (!empty($new_uuid) && AnonIdentity::is_valid_uuid($new_uuid)) {
    // Safe to use
}
```

## Privacy and GDPR Compliance

### Data Retention Control

```php
// Configure retention periods via filters
add_filter('prep_ppc_identity_retention_days', function($days) {
    return 365; // Keep identities for 1 year
});

add_filter('prep_ppc_identity_event_retention_days', function($days) {
    return 90; // Keep events for 90 days
});

add_filter('prep_ppc_identity_trait_retention_days', function($days) {
    return 365; // Keep traits for 1 year
});
```

### Cookie Configuration

```php
// Configure cookie settings
add_filter('prep_ppc_identity_cookie_ttl_days', function($days) {
    return 30; // Shorter cookie lifetime
});

add_filter('prep_ppc_identity_http_only_cookie', function($http_only) {
    return true; // More secure cookies
});

add_filter('prep_ppc_identity_cookie_samesite', function($samesite) {
    return 'Strict'; // Stricter cookie policy
});
```

### Data Export and Deletion

```php
// Get all data for a visitor (for GDPR export requests)
$anon_id = 'visitor-uuid';
$complete_profile = AnonIdentity::get_profile($anon_id);

// For GDPR deletion requests, use the admin interface
// or contact site administrator to remove visitor data
```

## Performance Considerations

### Efficient Event Tracking

```php
class PerformantTracking {
    
    private $batch_events = [];
    private $batch_size = 10;
    
    public function queue_event($event, $properties = []) {
        if (!AnonIdentity::is_feature_enabled()) {
            return;
        }
        
        $anon_id = AnonIdentity::get_current_anon_id();
        if (!$anon_id) {
            return; // Don't create ID just for queuing
        }
        
        $this->batch_events[] = [
            'anon_id' => $anon_id,
            'event' => $event,
            'properties' => $properties
        ];
        
        if (count($this->batch_events) >= $this->batch_size) {
            $this->flush_events();
        }
    }
    
    public function flush_events() {
        foreach ($this->batch_events as $event_data) {
            try {
                AnonIdentity::track_event(
                    $event_data['anon_id'],
                    $event_data['event'],
                    $event_data['properties']
                );
            } catch (Exception $e) {
                error_log("Batch event tracking failed: " . $e->getMessage());
            }
        }
        
        $this->batch_events = [];
    }
    
    public function __destruct() {
        $this->flush_events();
    }
}
```

### Conditional Loading

```php
// Only load identity features when needed
add_action('init', function() {
    if (!AnonIdentity::is_feature_enabled()) {
        return;
    }
    
    // Skip tracking for admin pages
    if (is_admin() && !wp_doing_ajax()) {
        return;
    }
    
    // Skip for bots and crawlers
    if (isset($_SERVER['HTTP_USER_AGENT']) && 
        preg_match('/bot|crawler|spider/i', $_SERVER['HTTP_USER_AGENT'])) {
        return;
    }
    
    // Initialize tracking only when appropriate
    new MyPluginIdentityTracking();
});
```

## Integration with Other Plugins

### Hook Integration

```php
// Listen for identity events
add_action('prep_ppc_identity_created', function($anon_id) {
    // New visitor arrived
    my_plugin_welcome_visitor($anon_id);
});

add_action('prep_ppc_identity_linked', function($anon_id, $user_id) {
    // Anonymous visitor became registered user
    my_plugin_upgrade_visitor_to_user($anon_id, $user_id);
}, 10, 2);

add_action('prep_ppc_identity_traits_recorded', function($anon_id, $traits) {
    // New traits recorded
    my_plugin_update_personalization($anon_id, $traits);
}, 10, 2);

add_action('prep_ppc_identity_event_tracked', function($anon_id, $event, $properties) {
    // Event tracked
    if ($event === 'purchase_completed') {
        my_plugin_handle_purchase($anon_id, $properties);
    }
}, 10, 3);
```

### Filter Integration

```php
// Modify traits before storage
add_filter('prep_ppc_identity_traits', function($traits, $anon_id) {
    // Add computed traits
    $traits['engagement_score'] = calculate_engagement_score($anon_id);
    $traits['visitor_segment'] = determine_visitor_segment($traits);
    
    return $traits;
}, 10, 2);

// Modify event properties
add_filter('prep_ppc_identity_event_properties', function($properties, $event, $anon_id) {
    // Add contextual data
    $properties['page_type'] = get_current_page_type();
    $properties['user_agent_category'] = categorize_user_agent();
    
    return $properties;
}, 10, 3);
```

## Best Practices

### Implementation Guidelines

1. **Always Check Feature Status**: Verify the feature is enabled before using
2. **Handle Errors Gracefully**: Wrap identity calls in try-catch blocks
3. **Respect Privacy**: Only collect data you need and have consent for
4. **Optimize Performance**: Don't create IDs unnecessarily
5. **Validate Input**: Always validate UUIDs and sanitize data
6. **Use Meaningful Events**: Choose descriptive event names and properties

### Data Design Principles

1. **Semantic Events**: Use clear, business-meaningful event names
2. **Consistent Properties**: Standardize property names across events
3. **Relevant Traits**: Store traits that drive personalization or analytics
4. **Balanced Detail**: Capture enough detail for insights without over-tracking

### Security Considerations

1. **No PII in Traits**: Avoid storing personally identifiable information
2. **Sanitize Everything**: Clean all data before storage
3. **Validate UUIDs**: Always check UUID format
4. **Monitor Usage**: Track SDK usage for debugging and optimization

## Troubleshooting

### Common Issues

**Feature Not Working**
- Check if identity feature is enabled in Core Settings
- Verify the `prep_ppc_identity_enabled` option is true
- Confirm identity classes are loaded

**No Anonymous ID Generated**
- Check for cookie blocking or privacy extensions
- Verify secure cookie settings match your site configuration
- Check PHP error logs for UUID generation issues

**Events Not Recording**
- Validate anonymous ID format with `is_valid_uuid()`
- Check database permissions and table existence
- Review error logs for database connection issues

**JavaScript SDK Not Available**
- Confirm identity feature is enabled
- Check if scripts are properly enqueued
- Verify no JavaScript conflicts or console errors

### Debug Information

```php
// Debug identity system status
function debug_identity_system() {
    $debug = [
        'feature_enabled' => AnonIdentity::is_feature_enabled(),
        'current_anon_id' => AnonIdentity::get_current_anon_id(),
        'sdk_available' => class_exists('\Preparing_Pets\Core\Identity\AnonIdentity'),
        'service_loaded' => class_exists('\Preparing_Pets_Core\Identity\Services\IdentityService')
    ];
    
    error_log('Identity System Debug: ' . json_encode($debug));
    return $debug;
}
```

### Performance Monitoring

```php
// Monitor identity system performance
add_action('prep_ppc_identity_event_tracked', function($anon_id, $event, $properties) {
    // Log high-frequency events
    if (in_array($event, ['page_view', 'click', 'scroll'])) {
        increment_counter("identity_event_{$event}");
    }
}, 10, 3);
```

## Admin Interface Integration

### Identity Profile URLs

To create links to the identity profile page for a specific anonymous ID, use this URL pattern:

```php
// Basic URL pattern for identity profile pages
$profile_url = admin_url('admin.php?page=preparing-pets-core&tab=identity&section=search&anon_id=' . $anon_id);

// Example: Generate profile link in plugin admin pages
$anon_id = '550e8400-e29b-41d4-a716-446655440000';
$profile_link = sprintf(
    '<a href="%s">View Identity Profile</a>',
    esc_url(admin_url('admin.php?page=preparing-pets-core&tab=identity&section=search&anon_id=' . $anon_id))
);

// Example: Add profile links to custom admin tables
echo '<td class="actions">';
echo '<a href="' . esc_url(admin_url('admin.php?page=preparing-pets-core&tab=identity&section=search&anon_id=' . $visitor_id)) . '" class="button button-small">';
echo 'View Profile';
echo '</a>';
echo '</td>';
```

**URL Structure Breakdown:**
- **Base**: `admin.php?page=preparing-pets-core` (Core plugin admin page)
- **Tab**: `&tab=identity` (Identity management tab)
- **Section**: `&section=search` (Search & inspect section)
- **Target**: `&anon_id={UUID}` (The specific anonymous ID to view)

This URL pattern provides direct access to the comprehensive identity profile interface, including all traits, events, statistics, and technical data for the specified visitor.

## Migration and Upgrades

The identity system handles schema upgrades automatically through the core migration system. No manual database changes are required during plugin updates.

### Version Compatibility

The SDK maintains backward compatibility within major versions. Check the plugin version requirements when using advanced features.

---

**Remember**: The Identity SDK provides powerful visitor tracking capabilities while maintaining privacy and performance. Always implement with user consent and appropriate data handling practices in mind.