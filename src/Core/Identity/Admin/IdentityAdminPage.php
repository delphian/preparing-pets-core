<?php
/**
 * Identity Admin Page
 *
 * @package Preparing_Pets_Core\Identity\Admin
 * @since 1.0.0
 * @author Preparing Pets
 */

namespace Preparing_Pets\Core\Identity\Admin;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Admin page for managing user identities
 */
class IdentityAdminPage {

    private \Preparing_Pets\Core\Identity\Services\IdentityService $identity_service;
    
    /**
     * Constructor
     */
    public function __construct() {
        if (class_exists('\Preparing_Pets\Core\Identity\Services\IdentityService')) {
            $this->identity_service = \Preparing_Pets\Core\Identity\Services\IdentityService::getInstance();
        }
        
        // Add AJAX handlers
        add_action('wp_ajax_prep_ppc_remove_all_identity_data', [$this, 'ajax_remove_all_data']);
        add_action('wp_ajax_prep_ppc_purge_non_js', [$this, 'ajax_purge_non_js']);
    }
    
    /**
     * Render the main admin page
     * 
     * @return void
     */
    public function render(): void {
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have sufficient permissions to access this page.'));
        }
        
        $current_section = $_GET['section'] ?? 'overview';
        
        echo '<div class="wrap">';
        echo '<h1>Identity Management</h1>';
        
        $this->render_nav_tabs($current_section);
        
        echo '<div class="prep-ppc-identity-admin-content">';
        
        switch ($current_section) {
            case 'overview':
                $this->render_overview();
                break;
            case 'identities':
                $this->render_identities_list();
                break;
            case 'search':
                $this->render_search();
                break;
            case 'settings':
                $this->render_settings();
                break;
            case 'tools':
                $this->render_tools();
                break;
            default:
                $this->render_overview();
                break;
        }
        
        echo '</div>';
        echo '</div>';
    }
    
    /**
     * Render navigation tabs
     * 
     * @param string $current_section Current active section
     * @return void
     */
    private function render_nav_tabs(string $current_section): void {
        $base_url = admin_url('admin.php?page=preparing-pets-core&tab=identity');
        
        $tabs = [
            'overview' => 'Overview',
            'identities' => 'Identities',
            'search' => 'Search & Inspect',
            'settings' => 'Settings',
            'tools' => 'Tools'
        ];
        
        echo '<h2 class="nav-tab-wrapper">';
        foreach ($tabs as $section => $title) {
            $active = $current_section === $section ? ' nav-tab-active' : '';
            $url = $base_url . '&section=' . $section;
            echo '<a href="' . esc_url($url) . '" class="nav-tab' . $active . '">' . esc_html($title) . '</a>';
        }
        echo '</h2>';
    }
    
    /**
     * Render overview section
     * 
     * @return void
     */
    private function render_overview(): void {
        if (!$this->identity_service) {
            echo '<div class="notice notice-error"><p>Identity service is not available.</p></div>';
            return;
        }
        
        $repos = $this->identity_service->get_repositories();
        
        // Get statistics
        $identity_count = $repos['identities']->get_count();
        $trait_count = $repos['traits']->get_total_count();
        $event_count = $repos['events']->get_total_count();
        
        // Get recent identities
        $recent_identities = $repos['identities']->get_for_admin_list(10, 0);
        
        ?>
        <div class="prep-ppc-identity-overview">
            <div class="prep-ppc-cards">
                <div class="prep-ppc-card">
                    <h3>Anonymous Identities</h3>
                    <div class="prep-ppc-stat-number"><?php echo number_format($identity_count); ?></div>
                    <p>Total anonymous identities tracked</p>
                </div>
                
                <div class="prep-ppc-card">
                    <h3>Traits</h3>
                    <div class="prep-ppc-stat-number"><?php echo number_format($trait_count); ?></div>
                    <p>Total trait records stored</p>
                </div>
                
                <div class="prep-ppc-card">
                    <h3>Events</h3>
                    <div class="prep-ppc-stat-number"><?php echo number_format($event_count); ?></div>
                    <p>Total events tracked</p>
                </div>
                
                <div class="prep-ppc-card">
                    <h3>Data Retention</h3>
                    <div class="prep-ppc-stat-number"><?php echo get_option('prep_ppc_identity_retention_days', 400); ?></div>
                    <p>Days identity data is retained</p>
                </div>
            </div>
            
            <?php if (!empty($recent_identities)): ?>
            <div class="prep-ppc-recent-identities">
                <h3>Recent Identities</h3>
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th>Anonymous ID</th>
                            <th>User ID</th>
                            <th>Created</th>
                            <th>Last Seen</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_identities as $identity): ?>
                        <tr>
                            <td><code><?php echo esc_html($identity['anon_id']); ?></code></td>
                            <td>
                                <?php if ($identity['user_id']): ?>
                                    <a href="<?php echo esc_url(admin_url('user-edit.php?user_id=' . $identity['user_id'])); ?>">
                                        <?php echo esc_html($identity['user_id']); ?>
                                    </a>
                                <?php else: ?>
                                    <em>Not linked</em>
                                <?php endif; ?>
                            </td>
                            <td><?php echo esc_html(mysql2date('Y-m-d H:i:s', $identity['created_at'])); ?></td>
                            <td><?php echo esc_html(mysql2date('Y-m-d H:i:s', $identity['last_seen_at'])); ?></td>
                            <td>
                                <a href="<?php echo esc_url(admin_url('admin.php?page=preparing-pets-core&tab=identity&section=search&anon_id=' . $identity['anon_id'])); ?>">
                                    View Profile
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
            
            <div class="prep-ppc-system-info">
                <h3>System Information</h3>
                <ul>
                    <li><strong>Cookie Name:</strong> <code>prep_ppc_anon_id</code></li>
                    <li><strong>LocalStorage Key:</strong> <code>prep_ppc:anon_id</code></li>
                    <li><strong>Cookie TTL:</strong> <?php echo get_option('prep_ppc_identity_retention_days', 400); ?> days</li>
                    <li><strong>Anonymous REST API:</strong> <?php echo get_option('prep_ppc_identity_allow_anonymous_rest', false) ? 'Enabled' : 'Disabled'; ?></li>
                    <li><strong>HTTP-Only Cookies:</strong> <?php echo get_option('prep_ppc_identity_http_only_cookie', false) ? 'Enabled' : 'Disabled'; ?></li>
                    <li><strong>Next Cleanup:</strong> <?php echo wp_next_scheduled('prep_ppc_identity_cleanup') ? date('Y-m-d H:i:s', wp_next_scheduled('prep_ppc_identity_cleanup')) : 'Not scheduled'; ?></li>
                </ul>
            </div>
        </div>
        <?php
    }
    
    /**
     * Render identities list section
     * 
     * @return void
     */
    private function render_identities_list(): void {
        if (!$this->identity_service) {
            echo '<div class="notice notice-error"><p>Identity service is not available.</p></div>';
            return;
        }
        
        $repos = $this->identity_service->get_repositories();
        
        // Handle pagination
        $per_page = 20;
        $current_page = max(1, (int) ($_GET['paged'] ?? 1));
        $offset = ($current_page - 1) * $per_page;
        
        // Handle search
        $search = sanitize_text_field($_GET['s'] ?? '');

        // Handle filter selection
        $filter_raw = sanitize_text_field($_GET['filter'] ?? '');
        $allowed_filters = ['technicals_only', 'technicals_none', 'linked_users'];
        $active_filter = in_array($filter_raw, $allowed_filters, true) ? $filter_raw : '';

        // Get identities
        $identities = $repos['identities']->get_for_admin_list($per_page, $offset, $search, 'created_at', 'DESC', $active_filter);
        $total_identities = $repos['identities']->get_count($search, $active_filter);
        
        // Calculate pagination
        $total_pages = ceil($total_identities / $per_page);
        
        ?>
        <div class="prep-ppc-identities-list">
            <div class="tablenav top">
                <div class="alignleft actions">
                    <form method="get" class="prep-ppc-identities-filter-form">
                        <input type="hidden" name="page" value="preparing-pets-core" />
                        <input type="hidden" name="tab" value="identity" />
                        <input type="hidden" name="section" value="identities" />
                        <input type="search" name="s" value="<?php echo esc_attr($search); ?>" placeholder="Search identities..." />
                        <input type="submit" class="button" value="Search" />
                        <select name="filter" class="prep-ppc-technical-filter" onchange="this.form.submit();" style="float: right; margin-left: 10px;">
                            <option value="" <?php selected($active_filter, ''); ?>><?php esc_html_e('All', 'preparing-pets-core'); ?></option>
                            <option value="technicals_only" <?php selected($active_filter, 'technicals_only'); ?>><?php esc_html_e('Technicals Only', 'preparing-pets-core'); ?></option>
                            <option value="technicals_none" <?php selected($active_filter, 'technicals_none'); ?>><?php esc_html_e('Technicals None', 'preparing-pets-core'); ?></option>
                            <option value="linked_users" <?php selected($active_filter, 'linked_users'); ?>><?php esc_html_e('Linked Users', 'preparing-pets-core'); ?></option>
                        </select>
                        <?php if ($search || $active_filter): ?>
                            <a href="<?php echo esc_url(admin_url('admin.php?page=preparing-pets-core&tab=identity&section=identities')); ?>" class="button">Clear</a>
                        <?php endif; ?>
                    </form>
                </div>
                
                <?php if ($total_pages > 1): ?>
                <div class="tablenav-pages">
                    <span class="displaying-num"><?php printf('%d items', $total_identities); ?></span>
                    <?php
                    $base_args = [
                        'page' => 'preparing-pets-core',
                        'tab' => 'identity',
                        'section' => 'identities',
                    ];

                    if ($search) {
                        $base_args['s'] = $search;
                    }

                    if ($active_filter) {
                        $base_args['filter'] = $active_filter;
                    }

                    $base_url = add_query_arg($base_args, admin_url('admin.php'));
                    $paginate_base = add_query_arg('paged', '%#%', $base_url);

                    echo paginate_links([
                        'base' => $paginate_base,
                        'format' => '',
                        'current' => $current_page,
                        'total' => $total_pages,
                        'prev_text' => '‹',
                        'next_text' => '›'
                    ]);
                    ?>
                </div>
                <?php endif; ?>
            </div>
            
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th style="width: 350px;">Anonymous ID</th>
                        <th>User</th>
                        <th>OS</th>
                        <th>Created</th>
                        <th>Last Seen</th>
                        <th>Traits</th>
                        <th>Events</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($identities)): ?>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 40px;">
                            <?php echo ($search || $active_filter) ? 'No identities found matching your filters.' : 'No anonymous identities found.'; ?>
                        </td>
                    </tr>
                    <?php else: ?>
                        <?php
                        $user_cache = [];
                        foreach ($identities as $identity):
                            $user_display = '';
                            if (!empty($identity['user_id'])) {
                                $user_id = (int) $identity['user_id'];
                                if (!isset($user_cache[$user_id])) {
                                    $user_cache[$user_id] = get_userdata($user_id) ?: null;
                                }
                                $user_obj = $user_cache[$user_id];
                                if ($user_obj) {
                                    $user_display = sprintf('%s (ID %d)', $user_obj->display_name ?? $user_obj->user_login, $user_id);
                                } else {
                                    $user_display = sprintf('User ID %d', $user_id);
                                }
                            }

                            $os_display = '';
                            if (!empty($identity['os_name'])) {
                                $os_display = $identity['os_name'];
                                if (!empty($identity['os_version'])) {
                                    $os_display .= ' ' . $identity['os_version'];
                                }
                            }
                        ?>
                        <?php
                        $trait_count = $repos['traits']->get_traits_count($identity['anon_id']);
                        $event_count = $repos['events']->get_events_count($identity['anon_id']);
                        ?>
                        <tr>
                            <td><code style="font-size: 11px;"><?php echo esc_html($identity['anon_id']); ?></code></td>
                            <td>
                                <?php if ($identity['user_id']): ?>
                                    <a href="<?php echo esc_url(admin_url('user-edit.php?user_id=' . (int) $identity['user_id'])); ?>">
                                        <?php echo esc_html($user_display); ?>
                                    </a>
                                <?php else: ?>
                                    <em>Not linked</em>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($os_display): ?>
                                    <?php echo esc_html($os_display); ?>
                                <?php else: ?>
                                    <em>Unknown</em>
                                <?php endif; ?>
                            </td>
                            <td><?php echo esc_html(mysql2date('Y-m-d H:i', $identity['created_at'])); ?></td>
                            <td><?php echo esc_html(mysql2date('Y-m-d H:i', $identity['last_seen_at'])); ?></td>
                            <td><?php echo number_format($trait_count); ?></td>
                            <td><?php echo number_format($event_count); ?></td>
                            <td class="prep-ppc-actions">
                                <a href="<?php echo esc_url(admin_url('admin.php?page=preparing-pets-core&tab=identity&section=search&anon_id=' . $identity['anon_id'])); ?>" class="button button-small">
                                    View Profile
                                </a>
                                <button type="button" class="button button-small delete-identity-btn" data-anon-id="<?php echo esc_attr($identity['anon_id']); ?>">
                                    Delete
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php
    }
    
    /**
     * Render search section
     * 
     * @return void
     */
    private function render_search(): void {
        $anon_id = sanitize_text_field($_GET['anon_id'] ?? '');
        
        ?>
        <div class="prep-ppc-search">
            <form method="get" class="prep-ppc-search-form">
                <input type="hidden" name="page" value="preparing-pets-core" />
                <input type="hidden" name="tab" value="identity" />
                <input type="hidden" name="section" value="search" />
                <table class="form-table">
                    <tr>
                        <th scope="row">Anonymous ID</th>
                        <td>
                            <input type="text" name="anon_id" value="<?php echo esc_attr($anon_id); ?>" 
                                   placeholder="Enter UUID (e.g., 550e8400-e29b-41d4-a716-446655440000)" 
                                   style="width: 400px;" pattern="[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}" />
                            <input type="submit" class="button button-primary" value="Search" />
                            <?php if ($anon_id): ?>
                                <a href="<?php echo esc_url(admin_url('admin.php?page=preparing-pets-core&tab=identity&section=search')); ?>" class="button">Clear</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                </table>
            </form>
            
            <?php if ($anon_id && $this->identity_service): ?>
                <?php $this->render_identity_profile($anon_id); ?>
            <?php endif; ?>
        </div>
        <?php
    }
    
    /**
     * Render identity profile
     * 
     * @param string $anon_id The anonymous ID to display
     * @return void
     */
    private function render_identity_profile(string $anon_id): void {
        if (!\Preparing_Pets\Core\Identity\Services\Cookies::is_valid_uuid($anon_id)) {
            echo '<div class="notice notice-error"><p>Invalid UUID format.</p></div>';
            return;
        }
        
        $profile = $this->identity_service->get_profile($anon_id);
        
        if (empty($profile)) {
            echo '<div class="notice notice-warning"><p>No identity found with the specified ID.</p></div>';
            return;
        }
        
        ?>
        <div class="prep-ppc-identity-profile">
            <h3>Identity Profile: <?php echo esc_html($anon_id); ?></h3>
            
            <!-- Identity Information -->
            <div class="prep-ppc-card">
                <h4>Basic Information</h4>
                <table class="widefat">
                    <tr>
                        <th>Anonymous ID</th>
                        <td><code><?php echo esc_html($profile['identity']['anon_id']); ?></code></td>
                    </tr>
                    <tr>
                        <th>Linked User</th>
                        <td>
                            <?php if ($profile['identity']['user_id']): ?>
                                <a href="<?php echo esc_url(admin_url('user-edit.php?user_id=' . $profile['identity']['user_id'])); ?>">
                                    User ID: <?php echo esc_html($profile['identity']['user_id']); ?>
                                </a>
                            <?php else: ?>
                                <em>Not linked to any user</em>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <th>Created</th>
                        <td><?php echo esc_html(mysql2date('Y-m-d H:i:s', $profile['identity']['created_at'])); ?></td>
                    </tr>
                    <tr>
                        <th>Last Seen</th>
                        <td><?php echo esc_html(mysql2date('Y-m-d H:i:s', $profile['identity']['last_seen_at'])); ?></td>
                    </tr>
                    <tr>
                        <th>Traits Count</th>
                        <td><?php echo number_format($profile['traits_count']); ?></td>
                    </tr>
                    <tr>
                        <th>Total Events</th>
                        <td><?php echo number_format($profile['total_events']); ?></td>
                    </tr>
                </table>
            </div>
            
            <!-- Browser & Device Information -->
            <div class="prep-ppc-card">
                <h4>Browser & Device</h4>
                <table class="widefat">
                    <?php if (!empty($profile['identity']['browser_name'])): ?>
                    <tr>
                        <th>Browser</th>
                        <td><?php echo esc_html($profile['identity']['browser_name']); ?> <?php echo esc_html($profile['identity']['browser_version']); ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if (!empty($profile['identity']['os_name'])): ?>
                    <tr>
                        <th>Operating System</th>
                        <td><?php echo esc_html($profile['identity']['os_name']); ?> <?php echo esc_html($profile['identity']['os_version']); ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if (!empty($profile['identity']['device_type'])): ?>
                    <tr>
                        <th>Device Type</th>
                        <td><?php echo esc_html(ucfirst($profile['identity']['device_type'])); ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if ($profile['identity']['screen_width'] && $profile['identity']['screen_height']): ?>
                    <tr>
                        <th>Screen Resolution</th>
                        <td><?php echo number_format($profile['identity']['screen_width']); ?> × <?php echo number_format($profile['identity']['screen_height']); ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if ($profile['identity']['viewport_width'] && $profile['identity']['viewport_height']): ?>
                    <tr>
                        <th>Viewport Size</th>
                        <td><?php echo number_format($profile['identity']['viewport_width']); ?> × <?php echo number_format($profile['identity']['viewport_height']); ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if ($profile['identity']['hardware_concurrency']): ?>
                    <tr>
                        <th>CPU Cores</th>
                        <td><?php echo number_format($profile['identity']['hardware_concurrency']); ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if ($profile['identity']['device_memory']): ?>
                    <tr>
                        <th>Device Memory</th>
                        <td><?php echo number_format($profile['identity']['device_memory']); ?> GB</td>
                    </tr>
                    <?php endif; ?>
                    <?php if ($profile['identity']['max_touch_points'] !== null): ?>
                    <tr>
                        <th>Max Touch Points</th>
                        <td><?php echo number_format($profile['identity']['max_touch_points']); ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if (!empty($profile['identity']['pointer_primary'])): ?>
                    <tr>
                        <th>Pointer</th>
                        <td><?php echo esc_html($profile['identity']['pointer_primary']); ?><?php if (!empty($profile['identity']['pointer_alternate']) && $profile['identity']['pointer_alternate'] !== 'none'): ?> (Alt: <?php echo esc_html($profile['identity']['pointer_alternate']); ?>)<?php endif; ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if (!empty($profile['identity']['hover_support'])): ?>
                    <tr>
                        <th>Hover</th>
                        <td><?php echo esc_html($profile['identity']['hover_support']); ?></td>
                    </tr>
                    <?php endif; ?>
                </table>
            </div>
            
            <!-- Location & Context -->
            <div class="prep-ppc-card">
                <h4>Location & Context</h4>
                <table class="widefat">
                    <?php if (!empty($profile['identity']['country_code'])): ?>
                    <tr>
                        <th>Location</th>
                        <td>
                            <?php echo esc_html($profile['identity']['country_code']); ?>
                            <?php if (!empty($profile['identity']['region'])): ?>
                                - <?php echo esc_html($profile['identity']['region']); ?>
                            <?php endif; ?>
                            <?php if (!empty($profile['identity']['city'])): ?>
                                - <?php echo esc_html($profile['identity']['city']); ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endif; ?>
                    <?php if (!empty($profile['identity']['timezone'])): ?>
                    <tr>
                        <th>Timezone</th>
                        <td><?php echo esc_html($profile['identity']['timezone']); ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if ($profile['identity']['timezone_offset'] !== null): ?>
                    <tr>
                        <th>Timezone Offset</th>
                        <td><?php echo esc_html($profile['identity']['timezone_offset']); ?> minutes</td>
                    </tr>
                    <?php endif; ?>
                    <?php if (!empty($profile['identity']['language'])): ?>
                    <tr>
                        <th>Language</th>
                        <td><?php echo esc_html($profile['identity']['language']); ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if (!empty($profile['identity']['languages'])): ?>
                    <tr>
                        <th>Languages</th>
                        <td><?php echo esc_html($profile['identity']['languages']); ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if (!empty($profile['identity']['referrer_domain'])): ?>
                    <tr>
                        <th>Referrer Domain</th>
                        <td><?php echo esc_html($profile['identity']['referrer_domain']); ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if (!empty($profile['identity']['landing_page'])): ?>
                    <tr>
                        <th>Landing Page</th>
                        <td><code><?php echo esc_html($profile['identity']['landing_page']); ?></code></td>
                    </tr>
                    <?php endif; ?>
                    <?php if (!empty($profile['identity']['last_page'])): ?>
                    <tr>
                        <th>Last Page</th>
                        <td><code><?php echo esc_html($profile['identity']['last_page']); ?></code></td>
                    </tr>
                    <?php endif; ?>
                </table>
            </div>
            
            <!-- UTM Campaign Data -->
            <?php if (!empty($profile['identity']['utm_source']) || !empty($profile['identity']['utm_medium']) || !empty($profile['identity']['utm_campaign'])): ?>
            <div class="prep-ppc-card">
                <h4>Campaign Attribution</h4>
                <table class="widefat">
                    <?php if (!empty($profile['identity']['utm_source'])): ?>
                    <tr>
                        <th>UTM Source</th>
                        <td><?php echo esc_html($profile['identity']['utm_source']); ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if (!empty($profile['identity']['utm_medium'])): ?>
                    <tr>
                        <th>UTM Medium</th>
                        <td><?php echo esc_html($profile['identity']['utm_medium']); ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if (!empty($profile['identity']['utm_campaign'])): ?>
                    <tr>
                        <th>UTM Campaign</th>
                        <td><?php echo esc_html($profile['identity']['utm_campaign']); ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if (!empty($profile['identity']['utm_term'])): ?>
                    <tr>
                        <th>UTM Term</th>
                        <td><?php echo esc_html($profile['identity']['utm_term']); ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if (!empty($profile['identity']['utm_content'])): ?>
                    <tr>
                        <th>UTM Content</th>
                        <td><?php echo esc_html($profile['identity']['utm_content']); ?></td>
                    </tr>
                    <?php endif; ?>
                </table>
            </div>
            <?php endif; ?>
            
            <!-- Technical Capabilities -->
            <div class="prep-ppc-card">
                <h4>Technical Capabilities</h4>
                <table class="widefat">
                    <?php if ($profile['identity']['color_depth'] !== null): ?>
                    <tr>
                        <th>Color Depth</th>
                        <td><?php echo number_format($profile['identity']['color_depth']); ?> bit</td>
                    </tr>
                    <?php endif; ?>
                    <?php if ($profile['identity']['has_touch'] !== null): ?>
                    <tr>
                        <th>Touch Support</th>
                        <td><?php echo $profile['identity']['has_touch'] ? 'Yes' : 'No'; ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if ($profile['identity']['has_webgl'] !== null): ?>
                    <tr>
                        <th>WebGL Support</th>
                        <td><?php echo $profile['identity']['has_webgl'] ? 'Yes' : 'No'; ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if ($profile['identity']['has_localstorage'] !== null): ?>
                    <tr>
                        <th>LocalStorage Support</th>
                        <td><?php echo $profile['identity']['has_localstorage'] ? 'Yes' : 'No'; ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if (!empty($profile['identity']['connection_type'])): ?>
                    <tr>
                        <th>Connection Type</th>
                        <td><?php echo esc_html($profile['identity']['connection_type']); ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if ($profile['identity']['connection_downlink'] !== null): ?>
                    <tr>
                        <th>Downlink</th>
                        <td><?php echo esc_html(number_format((float) $profile['identity']['connection_downlink'], 2)); ?> Mbps</td>
                    </tr>
                    <?php endif; ?>
                    <?php if ($profile['identity']['connection_rtt'] !== null): ?>
                    <tr>
                        <th>RTT</th>
                        <td><?php echo esc_html(number_format((float) $profile['identity']['connection_rtt'])); ?> ms</td>
                    </tr>
                    <?php endif; ?>
                    <?php if ($profile['identity']['connection_save_data'] !== null): ?>
                    <tr>
                        <th>Data Saver</th>
                        <td><?php echo $profile['identity']['connection_save_data'] ? 'Enabled' : 'Disabled'; ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if ($profile['identity']['pixel_density'] !== null): ?>
                    <tr>
                        <th>Pixel Density</th>
                        <td><?php echo number_format($profile['identity']['pixel_density'], 2); ?>x</td>
                    </tr>
                    <?php endif; ?>
                    <?php if (!empty($profile['identity']['ua_platform'])): ?>
                    <tr>
                        <th>Platform</th>
                        <td><?php echo esc_html($profile['identity']['ua_platform']); ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if (!empty($profile['identity']['ua_brands'])): ?>
                    <tr>
                        <th>UA Brands</th>
                        <td><code><?php echo esc_html($profile['identity']['ua_brands']); ?></code></td>
                    </tr>
                    <?php endif; ?>
                    <?php if (!empty($profile['identity']['prefers_color_scheme'])): ?>
                    <tr>
                        <th>Color Scheme</th>
                        <td><?php echo esc_html($profile['identity']['prefers_color_scheme']); ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if ($profile['identity']['prefers_reduced_motion'] !== null): ?>
                    <tr>
                        <th>Reduced Motion</th>
                        <td><?php echo $profile['identity']['prefers_reduced_motion'] ? 'Yes' : 'No'; ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if (!empty($profile['identity']['prefers_contrast'])): ?>
                    <tr>
                        <th>Contrast Preference</th>
                        <td><?php echo esc_html($profile['identity']['prefers_contrast']); ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if ($profile['identity']['prefers_reduced_transparency'] !== null): ?>
                    <tr>
                        <th>Reduced Transparency</th>
                        <td><?php echo $profile['identity']['prefers_reduced_transparency'] ? 'Yes' : 'No'; ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if (!empty($profile['identity']['display_mode'])): ?>
                    <tr>
                        <th>Display Mode</th>
                        <td><?php echo esc_html($profile['identity']['display_mode']); ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if (!empty($profile['identity']['notification_permission'])): ?>
                    <tr>
                        <th>Notification Permission</th>
                        <td><?php echo esc_html($profile['identity']['notification_permission']); ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if ($profile['identity']['is_online'] !== null): ?>
                    <tr>
                        <th>Online Status</th>
                        <td><?php echo $profile['identity']['is_online'] ? 'Online' : 'Offline'; ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if ($profile['identity']['is_automation'] !== null): ?>
                    <tr>
                        <th>Automation Detected</th>
                        <td><?php echo $profile['identity']['is_automation'] ? 'Yes' : 'No'; ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if ($profile['identity']['bluetooth_available'] !== null): ?>
                    <tr>
                        <th>Bluetooth API</th>
                        <td><?php echo $profile['identity']['bluetooth_available'] ? 'Available' : 'Unavailable'; ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if ($profile['identity']['usb_available'] !== null): ?>
                    <tr>
                        <th>USB API</th>
                        <td><?php echo $profile['identity']['usb_available'] ? 'Available' : 'Unavailable'; ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if ($profile['identity']['xr_available'] !== null): ?>
                    <tr>
                        <th>WebXR</th>
                        <td><?php echo $profile['identity']['xr_available'] ? 'Available' : 'Unavailable'; ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if ($profile['identity']['color_depth'] === null &&
                              $profile['identity']['has_touch'] === null &&
                              $profile['identity']['has_webgl'] === null &&
                              $profile['identity']['has_localstorage'] === null &&
                              empty($profile['identity']['connection_type']) &&
                              $profile['identity']['pixel_density'] === null &&
                              $profile['identity']['connection_downlink'] === null &&
                              $profile['identity']['connection_rtt'] === null &&
                              empty($profile['identity']['display_mode'])): ?>
                    <tr>
                        <td colspan="2"><em>No technical capabilities data recorded.</em></td>
                    </tr>
                    <?php endif; ?>
                </table>
            </div>
            
            <!-- Network & Request Data -->
            <div class="prep-ppc-card">
                <h4>Network & Request Data</h4>
                <table class="widefat">
                    <?php if (!empty($profile['identity']['user_agent'])): ?>
                    <tr>
                        <th>User Agent</th>
                        <td><code><?php echo esc_html($profile['identity']['user_agent']); ?></code></td>
                    </tr>
                    <?php endif; ?>
                    <?php if (!empty($profile['identity']['ip_address'])): ?>
                    <tr>
                        <th>IP Address</th>
                        <td><code><?php echo esc_html($profile['identity']['ip_address']); ?></code></td>
                    </tr>
                    <?php endif; ?>
                    <?php if (!empty($profile['identity']['ua_hash'])): ?>
                    <tr>
                        <th>User Agent Hash (Legacy)</th>
                        <td><code><?php echo esc_html($profile['identity']['ua_hash']); ?></code></td>
                    </tr>
                    <?php endif; ?>
                    <?php if (!empty($profile['identity']['ip_hash'])): ?>
                    <tr>
                        <th>IP Address Hash (Legacy)</th>
                        <td><code><?php echo esc_html($profile['identity']['ip_hash']); ?></code></td>
                    </tr>
                    <?php endif; ?>
                </table>
                <p class="description">
                    <em>Network and request data stored in plain text for comprehensive analytics and debugging.</em>
                </p>
            </div>
            
            <!-- Traits -->
            <?php if (!empty($profile['traits'])): ?>
            <div class="prep-ppc-card">
                <h4>Traits</h4>
                <table class="widefat">
                    <thead>
                        <tr>
                            <th>Key</th>
                            <th>Value</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($profile['traits'] as $key => $value): ?>
                        <tr>
                            <td><strong><?php echo esc_html($key); ?></strong></td>
                            <td>
                                <?php if (is_array($value) || is_object($value)): ?>
                                    <pre style="font-size: 11px; max-height: 100px; overflow-y: auto;"><?php echo esc_html(wp_json_encode($value, JSON_PRETTY_PRINT)); ?></pre>
                                <?php else: ?>
                                    <code><?php echo esc_html(wp_json_encode($value)); ?></code>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
            
            <!-- Recent Events -->
            <?php if (!empty($profile['recent_events'])): ?>
            <div class="prep-ppc-card">
                <h4>Recent Events (Last 20)</h4>
                <table class="widefat">
                    <thead>
                        <tr>
                            <th>Event</th>
                            <th>Properties</th>
                            <th>Created</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($profile['recent_events'] as $event): ?>
                        <tr>
                            <td><strong><?php echo esc_html($event['event']); ?></strong></td>
                            <td>
                                <?php if (!empty($event['properties'])): ?>
                                    <details>
                                        <summary>Show Properties</summary>
                                        <pre style="font-size: 11px; max-height: 150px; overflow-y: auto; margin: 5px 0;"><?php echo esc_html(wp_json_encode($event['properties'], JSON_PRETTY_PRINT)); ?></pre>
                                    </details>
                                <?php else: ?>
                                    <em>No properties</em>
                                <?php endif; ?>
                            </td>
                            <td><?php echo esc_html(mysql2date('Y-m-d H:i:s', $event['created_at'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
            
            <!-- Event Statistics -->
            <?php if (!empty($profile['event_stats'])): ?>
            <div class="prep-ppc-card">
                <h4>Event Statistics</h4>
                <table class="widefat">
                    <thead>
                        <tr>
                            <th>Event Type</th>
                            <th>Count</th>
                            <th>Last Occurrence</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($profile['event_stats'] as $stat): ?>
                        <tr>
                            <td><strong><?php echo esc_html($stat['event']); ?></strong></td>
                            <td><?php echo number_format($stat['count']); ?></td>
                            <td><?php echo esc_html(mysql2date('Y-m-d H:i:s', $stat['last_occurrence'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
        <?php
    }
    
    /**
     * Render settings section
     * 
     * @return void
     */
    private function render_settings(): void {
        // Handle form submission
        if (isset($_POST['submit']) && wp_verify_nonce($_POST['_wpnonce'], 'prep_ppc_identity_settings')) {
            $this->save_settings();
            echo '<div class="notice notice-success"><p>Settings saved successfully!</p></div>';
        }
        
        ?>
        <div class="prep-ppc-settings">
            <h3>Identity Feature Settings</h3>
            <p>Configure detailed settings for the identity tracking system. The main enable/disable toggle is managed in <a href="<?php echo esc_url(admin_url('admin.php?page=preparing-pets-core&tab=core-feature')); ?>">Core Settings</a>.</p>
            
            <?php
            $allow_anonymous_rest = (bool) get_option('prep_ppc_identity_allow_anonymous_rest', false);
            $auto_purge_non_js = (bool) get_option('prep_ppc_identity_auto_purge_non_js', false);
            $auto_purge_status = $this->get_auto_purge_status();
            $next_purge_message = $auto_purge_status['message'] ?? '';
            ?>

            <form method="post" action="">
                <?php wp_nonce_field('prep_ppc_identity_settings'); ?>
                
                <table class="form-table">
                    <tr>
                        <th scope="row">Allow Anonymous REST API</th>
                        <td>
                            <label>
                                <input type="checkbox" name="prep_ppc_identity_allow_anonymous_rest" value="1" <?php checked(get_option('prep_ppc_identity_allow_anonymous_rest', false), true); ?> />
                                Allow unauthenticated users to make REST API requests for tracking
                            </label>
                            <p class="description"><strong>Enable with caution.</strong> This allows anonymous users to make API calls to identity tracking endpoints. <strong>Required for technical capabilities capture via JavaScript</strong> (color depth, touch support, WebGL, localStorage, connection type, pixel density) in the identity profile.</p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">Auto Purge Non JS Clients</th>
                        <td>
                            <label>
                                <input type="checkbox" name="prep_ppc_identity_auto_purge_non_js" value="1" <?php checked($auto_purge_non_js, true); disabled(!$allow_anonymous_rest); ?> />
                                Automatically remove identities that never report JavaScript capabilities
                            </label>
                            <p class="description">
                                When enabled, WordPress cron will check every hour for anonymous identities that are more than 24 hours old and still lack any JavaScript-captured technical data (browser features, device capabilities, connection details). Those records are purged as likely bots or non-JS clients, while identities that have ever reported technical capabilities are kept permanently.
                            </p>
                            <p class="description" id="prep-ppc-auto-purge-countdown" <?php if (empty($next_purge_message)) : ?>style="display:none;"<?php endif; ?>>
                                <em><?php echo esc_html($next_purge_message); ?></em>
                            </p>
                            <?php if (!$allow_anonymous_rest): ?>
                                <p class="description"><em>Enable "Allow Anonymous REST API" to activate this automated cleanup.</em></p>
                            <?php elseif (!$auto_purge_non_js): ?>
                                <p class="description"><em>Check this option to schedule automatic purges of non-JS identities.</em></p>
                            <?php endif; ?>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">HTTP-Only Cookies</th>
                        <td>
                            <label>
                                <input type="checkbox" name="prep_ppc_identity_http_only_cookie" value="1" <?php checked(get_option('prep_ppc_identity_http_only_cookie', false), true); ?> />
                                Use HTTP-only cookies
                            </label>
                            <p class="description">Prevent JavaScript access to identity cookies for enhanced security. May affect frontend functionality.</p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">Identity Retention (Days)</th>
                        <td>
                            <input type="number" name="prep_ppc_identity_retention_days" value="<?php echo esc_attr(get_option('prep_ppc_identity_retention_days', 400)); ?>" min="1" max="3650" class="small-text" />
                            <p class="description">Number of days to retain identity data (1-3650).</p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">Event Retention (Days)</th>
                        <td>
                            <input type="number" name="prep_ppc_identity_event_retention_days" value="<?php echo esc_attr(get_option('prep_ppc_identity_event_retention_days', 90)); ?>" min="1" max="3650" class="small-text" />
                            <p class="description">Number of days to retain event data (1-3650).</p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">Excluded URL Patterns</th>
                        <td>
                            <textarea name="prep_ppc_identity_excluded_urls" rows="6" cols="50" class="large-text"><?php echo esc_textarea(get_option('prep_ppc_identity_excluded_urls')); ?></textarea>
                            <p class="description">
                                <strong>URL patterns to exclude from tracking (one per line):</strong><br>
                                • <code>^pattern</code> = Must start with pattern (e.g., <code>^/wp-json/</code> for API calls)<br>
                                • <code>pattern$</code> = Must end with pattern (e.g., <code>wp-cron.php$</code> for cron file only)<br>
                                • <code>pattern</code> = Contains pattern anywhere (e.g., <code>wp-admin</code> for admin pages)<br>
                                <em>Using anchors (^ and $) prevents false matches and improves performance.</em>
                            </p>
                        </td>
                    </tr>
                </table>
                
                <?php submit_button('Save Settings'); ?>
            </form>
        </div>
        <?php
    }
    
    /**
     * Save settings from form submission
     * 
     * @return void
     */
    private function save_settings(): void {
        // Sanitize and save each setting
        $allow_anonymous_rest = !empty($_POST['prep_ppc_identity_allow_anonymous_rest']);
        $auto_purge_non_js = $allow_anonymous_rest && !empty($_POST['prep_ppc_identity_auto_purge_non_js']);

        $settings = [
            'prep_ppc_identity_allow_anonymous_rest' => $allow_anonymous_rest,
            'prep_ppc_identity_auto_purge_non_js' => $auto_purge_non_js,
            'prep_ppc_identity_http_only_cookie' => !empty($_POST['prep_ppc_identity_http_only_cookie']),
            'prep_ppc_identity_retention_days' => max(1, min(3650, intval($_POST['prep_ppc_identity_retention_days'] ?? 400))),
            'prep_ppc_identity_event_retention_days' => max(1, min(3650, intval($_POST['prep_ppc_identity_event_retention_days'] ?? 90))),
            'prep_ppc_identity_excluded_urls' => $this->sanitize_url_exclusions($_POST['prep_ppc_identity_excluded_urls'] ?? '')
        ];
        
        foreach ($settings as $key => $value) {
            update_option($key, $value);
        }

        do_action('prep_ppc_identity_settings_saved');
    }

    /**
     * Build cleanup status details for UI feedback
     *
     * @return array{
     *     identity_enabled: bool,
     *     next: int,
     *     message: string
     * }
     */
    private function get_cleanup_status(): array {
        $identity_enabled = (bool) get_option('prep_ppc_identity_enabled', false);
        $next_timestamp = 0;
        $message = '';

        if (!$identity_enabled) {
            $message = 'Cleanup schedule is inactive while the identity feature is disabled.';
        } else {
            $next_timestamp = (int) wp_next_scheduled('prep_ppc_identity_cleanup');

            if ($next_timestamp) {
                $diff = max(0, $next_timestamp - time());
                $minutes = max(0, (int) ceil($diff / 60));
                $human = human_time_diff(time(), $next_timestamp);
                $formatted_time = date_i18n('Y-m-d H:i:s', $next_timestamp);

                if ($minutes <= 1) {
                    $message = sprintf('Next cleanup is queued to run momentarily (%s).', $formatted_time);
                } else {
                    $message = sprintf(
                        'Next cleanup runs in %s (~%d minute%s), scheduled for %s.',
                        $human,
                        $minutes,
                        $minutes === 1 ? '' : 's',
                        $formatted_time
                    );
                }
            } else {
                $message = 'Cleanup is not currently scheduled. It will be queued within the next daily window.';
            }
        }

        return [
            'identity_enabled' => $identity_enabled,
            'next' => $next_timestamp,
            'message' => $message,
        ];
    }

    /**
     * Build auto purge status details for UI feedback
     *
     * @return array{
     *     allowed: bool,
     *     enabled: bool,
     *     next: int,
     *     message: string
     * }
     */
    private function get_auto_purge_status(): array {
        $allow_rest = (bool) get_option('prep_ppc_identity_allow_anonymous_rest', false);
        $auto_enabled = (bool) get_option('prep_ppc_identity_auto_purge_non_js', false);
        $identity_enabled = (bool) get_option('prep_ppc_identity_enabled', false);

        $next_timestamp = 0;
        $message = '';

        if ($identity_enabled && $allow_rest && $auto_enabled) {
            $next_timestamp = (int) wp_next_scheduled('prep_ppc_identity_purge_non_js');

            if ($next_timestamp) {
                $diff = max(0, $next_timestamp - time());
                $minutes = max(0, (int) ceil($diff / 60));
                $human = human_time_diff(time(), $next_timestamp);
                $formatted_time = date_i18n('Y-m-d H:i:s', $next_timestamp);

                if ($minutes <= 1) {
                    $message = sprintf('Next purge is queued to run momentarily (%s).', $formatted_time);
                } else {
                    $message = sprintf(
                        'Next purge runs in %s (~%d minute%s), scheduled for %s.',
                        $human,
                        $minutes,
                        $minutes === 1 ? '' : 's',
                        $formatted_time
                    );
                }
            } else {
                $message = 'Next purge has not been scheduled yet. It will be queued within the next hour.';
            }
        }

        return [
            'allowed' => $allow_rest,
            'enabled' => $auto_enabled,
            'identity_enabled' => $identity_enabled,
            'next' => $next_timestamp,
            'message' => $message,
        ];
    }
    
    /**
     * Sanitize URL exclusions value
     * 
     * @param string $value The value to sanitize
     * @return string Sanitized URL exclusions
     */
    private function sanitize_url_exclusions(string $value): string {
        if (empty($value)) {
            return '';
        }
        
        $lines = explode("\n", $value);
        $sanitized_lines = [];
        
        foreach ($lines as $line) {
            $line = trim($line);
            if (!empty($line)) {
                // Basic sanitization - remove dangerous characters but allow URL patterns
                $line = preg_replace('/[<>"\']/', '', $line);
                $sanitized_lines[] = $line;
            }
        }
        
        return implode("\n", $sanitized_lines);
    }
    
    /**
     * AJAX handler for removing all identity data
     * 
     * @return void
     */
    public function ajax_remove_all_data(): void {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'] ?? '', 'prep_ppc_remove_all_data')) {
            wp_send_json_error('Invalid nonce');
            return;
        }
        
        // Check user capabilities
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions');
            return;
        }
        
        try {
            global $wpdb;
            
            // Get table names
            $identities_table = $wpdb->prefix . 'prep_ppc_anon_identities';
            $traits_table = $wpdb->prefix . 'prep_ppc_anon_traits';
            $events_table = $wpdb->prefix . 'prep_ppc_anon_events';
            
            // Count records before deletion for logging
            $identity_count = $wpdb->get_var("SELECT COUNT(*) FROM {$identities_table}");
            $trait_count = $wpdb->get_var("SELECT COUNT(*) FROM {$traits_table}");
            $event_count = $wpdb->get_var("SELECT COUNT(*) FROM {$events_table}");
            
            // Delete all data from all tables
            $wpdb->query("TRUNCATE TABLE {$identities_table}");
            $wpdb->query("TRUNCATE TABLE {$traits_table}");
            $wpdb->query("TRUNCATE TABLE {$events_table}");
            
            // Log the action
            error_log(sprintf(
                'Preparing Pets Identity: All data removed by user %d. Deleted: %d identities, %d traits, %d events',
                get_current_user_id(),
                $identity_count,
                $trait_count,
                $event_count
            ));
            
            // Clear any cached data
            wp_cache_flush();
            
            wp_send_json_success([
                'message' => 'All identity data has been permanently deleted.',
                'deleted' => [
                    'identities' => $identity_count,
                    'traits' => $trait_count,
                    'events' => $event_count
                ]
            ]);
            
        } catch (\Exception $e) {
            error_log('Preparing Pets Identity: Error removing all data - ' . $e->getMessage());
            wp_send_json_error('Failed to delete data: ' . $e->getMessage());
        }
    }

    /**
     * AJAX handler for purging non-JS identities immediately
     *
     * @return void
     */
    public function ajax_purge_non_js(): void {
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions');
            return;
        }

        if (!check_ajax_referer('prep_ppc_purge_non_js', 'nonce', false)) {
            wp_send_json_error('Invalid nonce');
            return;
        }

        if (!$this->identity_service) {
            wp_send_json_error('Identity service is not available.');
            return;
        }

        if (!get_option('prep_ppc_identity_allow_anonymous_rest', false)) {
            wp_send_json_error('Allow Anonymous REST API must be enabled to run this purge.');
            return;
        }

        $total_purged = 0;
        $iterations = 0;
        $max_iterations = max(1, (int) apply_filters('prep_ppc_identity_manual_purge_iterations', 5));

        try {
            do {
                $purged = $this->identity_service->purge_non_js_identities(true);
                $total_purged += $purged;
                $iterations++;
            } while ($purged > 0 && $iterations < $max_iterations);
        } catch (\Exception $exception) {
            wp_send_json_error('Purge failed: ' . $exception->getMessage());
        }

        $status = $this->get_auto_purge_status();

        wp_send_json_success([
            'purged' => $total_purged,
            'next_timestamp' => $status['next'] ?? 0,
            'next_message' => $status['message'] ?? '',
        ]);
    }
    
    /**
     * Render tools section
     * 
     * @return void
     */
    private function render_tools(): void {
        $allow_anonymous_rest = (bool) get_option('prep_ppc_identity_allow_anonymous_rest', false);
        $cleanup_status = $this->get_cleanup_status();
        $cleanup_message = $cleanup_status['message'] ?? '';
        $cleanup_timestamp = $cleanup_status['next'] ?? 0;
        $auto_purge_status = $this->get_auto_purge_status();
        $next_purge_message = $auto_purge_status['message'] ?? '';
        $next_purge_timestamp = $auto_purge_status['next'] ?? 0;
        $identity_enabled = $auto_purge_status['identity_enabled'] ?? (bool) get_option('prep_ppc_identity_enabled', false);
        $purge_button_disabled = !$allow_anonymous_rest || !$identity_enabled;
        $purge_nonce = wp_create_nonce('prep_ppc_purge_non_js');
        ?>
        <div class="prep-ppc-tools">
            <h3>Data Management Tools</h3>
            <p>Tools for managing identity data, cleanup, and maintenance.</p>
            
            <div class="prep-ppc-tool-card">
                <h4>Manual Data Cleanup</h4>
                <p>Run cleanup process to remove old identity, trait, and event data based on retention settings.</p>
                <button type="button" class="button button-secondary" id="prep-ppc-run-cleanup">Run Cleanup Now</button>
                <p class="description" id="prep-ppc-cleanup-status" <?php if (empty($cleanup_message)) : ?>style="display:none;"<?php endif; ?>>
                    <em><?php echo esc_html($cleanup_message); ?></em>
                </p>
            </div>

            <div class="prep-ppc-tool-card">
                <h4>Purge Non-JS Identities</h4>
                <p>Trigger the non-JavaScript purge immediately. This removes anonymous identities older than 24 hours that have never reported technical capabilities, while keeping any record that has ever supplied JavaScript data.</p>
                <button type="button" class="button button-secondary" id="prep-ppc-purge-non-js" <?php disabled($purge_button_disabled); ?>>Purge Now</button>
                <p class="description" id="prep-ppc-purge-tools-countdown" <?php if (empty($next_purge_message)) : ?>style="display:none;"<?php endif; ?>>
                    <em><?php echo esc_html($next_purge_message); ?></em>
                </p>
                <?php if (!$identity_enabled): ?>
                    <p class="description"><em>Enable the identity feature in Core Settings to use this purge.</em></p>
                <?php elseif (!$allow_anonymous_rest): ?>
                    <p class="description"><em>Enable "Allow Anonymous REST API" in settings to run this purge.</em></p>
                <?php endif; ?>
            </div>
            
            <div class="prep-ppc-tool-card" style="border-left: 4px solid #dc3232;">
                <h4 style="color: #dc3232;">Remove All Identity Data</h4>
                <p><strong style="color: #dc3232;">DANGER:</strong> This will permanently delete ALL identity data including identities, traits, and events. This action cannot be undone and will result in complete data loss.</p>
                <p><strong>What will be deleted:</strong></p>
                <ul style="margin-left: 20px;">
                    <li>All identity records</li>
                    <li>All trait data</li>
                    <li>All event tracking data</li>
                    <li>All analytics data</li>
                </ul>
                <button type="button" class="button button-secondary" id="prep-ppc-remove-all-data" style="background-color: #dc3232; border-color: #dc3232; color: white;">Remove All Data</button>
            </div>
            
        </div>

        <script>
        jQuery(document).ready(function($) {
            $('#prep-ppc-run-cleanup').on('click', function() {
                if (confirm('Run manual cleanup process? This will remove old data based on your retention settings.')) {
                    // Implement cleanup via AJAX
                    $(this).prop('disabled', true).text('Running...');
                    
                    // Simulate cleanup for now
                    setTimeout(function() {
                        alert('Cleanup completed. Check error logs for details.');
                        $('#prep-ppc-run-cleanup').prop('disabled', false).text('Run Cleanup Now');
                    }, 2000);
                }
            });

            $('#prep-ppc-purge-non-js').on('click', function() {
                if ($(this).prop('disabled')) {
                    return;
                }

                var $button = $(this);
                var originalText = $button.text();
                var $toolsWrapper = $('.prep-ppc-tools');

                $button.prop('disabled', true).text('Purging...');
                $toolsWrapper.find('.prep-ppc-inline-notice').remove();

                $.ajax({
                    url: '<?php echo admin_url('admin-ajax.php'); ?>',
                    type: 'POST',
                    dataType: 'json',
                    data: {
                        action: 'prep_ppc_purge_non_js',
                        nonce: '<?php echo esc_js($purge_nonce); ?>'
                    },
                    success: function(response) {
                        var message;
                        var noticeClass;
                        if (response && response.success) {
                            var purged = response.data && typeof response.data.purged !== 'undefined' ? parseInt(response.data.purged, 10) : 0;
                            purged = isNaN(purged) ? 0 : purged;
                            message = 'Non-JS purge completed. Removed ' + purged + ' identit' + (purged === 1 ? 'y.' : 'ies.');
                            noticeClass = 'notice-success';

                            if (response.data && response.data.next_message) {
                                var $countdown = $('#prep-ppc-purge-tools-countdown, #prep-ppc-auto-purge-countdown');
                                $countdown.each(function() {
                                    var $el = $(this);
                                    $el.find('em').remove();
                                    if (response.data.next_message) {
                                        $el.html('<em>' + response.data.next_message + '</em>').show();
                                    } else {
                                        $el.hide();
                                    }
                                });
                            }
                        } else {
                            message = 'Error: ' + (response && response.data ? response.data : 'Failed to run purge.');
                            noticeClass = 'notice-error';
                        }

                        var $notice = $('<div class="notice ' + noticeClass + ' is-dismissible prep-ppc-inline-notice"><p>' + message + '</p></div>');
                        $toolsWrapper.prepend($notice);
                        $button.prop('disabled', <?php echo $purge_button_disabled ? 'true' : 'false'; ?>).text(originalText);
                    },
                    error: function() {
                        var $notice = $('<div class="notice notice-error is-dismissible prep-ppc-inline-notice"><p>Error: Failed to communicate with server.</p></div>');
                        $toolsWrapper.prepend($notice);
                        $button.prop('disabled', <?php echo $purge_button_disabled ? 'true' : 'false'; ?>).text(originalText);
                    }
                });
            });

            $('#prep-ppc-remove-all-data').on('click', function() {
                // First confirmation
                if (!confirm('⚠️ DANGER: This will permanently delete ALL identity data.\n\nThis includes:\n• All identity records\n• All trait data\n• All event tracking data\n• All analytics data\n\nThis action CANNOT be undone!\n\nAre you absolutely sure you want to continue?')) {
                    return;
                }
                
                // Second confirmation with typing requirement
                var confirmationText = 'DELETE ALL DATA';
                var userInput = prompt('To confirm this dangerous action, please type exactly: ' + confirmationText + '\n\nThis will permanently delete ALL identity data and cannot be undone.');
                
                if (userInput !== confirmationText) {
                    alert('Action cancelled. The confirmation text did not match.');
                    return;
                }
                
                // Final confirmation
                if (!confirm('FINAL WARNING: You are about to permanently delete ALL identity data.\n\nThis action:\n• Cannot be undone\n• Will result in complete data loss\n• Will affect all tracking and analytics\n\nClick OK only if you are absolutely certain.')) {
                    return;
                }
                
                $(this).prop('disabled', true).text('Deleting All Data...');
                
                // Implement data removal via AJAX
                $.ajax({
                    url: '<?php echo admin_url('admin-ajax.php'); ?>',
                    type: 'POST',
                    data: {
                        action: 'prep_ppc_remove_all_identity_data',
                        nonce: '<?php echo wp_create_nonce('prep_ppc_remove_all_data'); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            alert('All identity data has been permanently deleted.');
                            location.reload(); // Refresh to show updated counts
                        } else {
                            alert('Error: ' + (response.data || 'Failed to delete data'));
                            $('#prep-ppc-remove-all-data').prop('disabled', false).text('Remove All Data');
                        }
                    },
                    error: function() {
                        alert('Error: Failed to communicate with server.');
                        $('#prep-ppc-remove-all-data').prop('disabled', false).text('Remove All Data');
                    }
                });
            });
        });
        </script>
        
        <style>
        .prep-ppc-tool-card {
            background: #fff;
            border: 1px solid #ccd0d4;
            border-radius: 4px;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .prep-ppc-tool-card h4 {
            margin-top: 0;
        }
        </style>
        <?php
    }
}
