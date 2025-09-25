<?php
// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Plugin Name: Preparing Pets - Core
 * Plugin URI: https://preparingpets.com
 * Description: Core plugin required by all other Preparing Pets plugins. Features integrated identity management for unified user tracking, comprehensive database migration SDK, and advanced logging SDK for WordPress development.
 * Version: 1.2.6
 * Author: Preparing Pets
 * Author URI: https://preparingpets.com
 * Text Domain: preparing-pets-core
 * Domain Path: /languages
 */

function preparing_pets_core_admin_menu() {
    // Add this plugin's settings as a subpage with high priority to appear at top
    add_submenu_page(
        'preparing-pets',
        'Core Settings',
        'Core',
        'manage_options',
        'preparing-pets-core',
        'preparing_pets_core_settings_page',
        -100 // Negative position ensures it appears at the very top of the submenu
    );

    // Add nested submenus for each feature
    add_submenu_page(
        'preparing-pets-core',
        'Core Feature Settings',
        'Core Feature',
        'manage_options',
        'preparing-pets-core-feature',
        'preparing_pets_core_feature_settings_page'
    );

    add_submenu_page(
        'preparing-pets-core',
        'CSS Injection Settings',
        'CSS Injection',
        'manage_options',
        'preparing-pets-core-css-injection',
        'preparing_pets_core_css_injection_settings_page'
    );

    add_submenu_page(
        'preparing-pets-core',
        'Colors Settings',
        'Colors',
        'manage_options',
        'preparing-pets-core-colors',
        'preparing_pets_core_colors_settings_page'
    );

    add_submenu_page(
        'preparing-pets-core',
        'Identity Management',
        'Identity',
        'manage_options',
        'preparing-pets-core-identity',
        'preparing_pets_core_identity_settings_page'
    );

}
add_action('admin_menu', 'preparing_pets_core_admin_menu');

// Main Core settings page with tab navigation
function preparing_pets_core_settings_page() {
    $current_tab = isset($_GET['tab']) ? sanitize_text_field($_GET['tab']) : 'core-feature';
    ?>
    <div class="wrap">
        <h1>Preparing Pets Core Settings</h1>

        <h2 class="nav-tab-wrapper">
            <a href="?page=preparing-pets-core&tab=core-feature" class="nav-tab <?php echo ($current_tab === 'core-feature') ? 'nav-tab-active' : ''; ?>">Core Feature</a>
            <a href="?page=preparing-pets-core&tab=css-injection" class="nav-tab <?php echo ($current_tab === 'css-injection') ? 'nav-tab-active' : ''; ?>">CSS Injection</a>
            <a href="?page=preparing-pets-core&tab=colors" class="nav-tab <?php echo ($current_tab === 'colors') ? 'nav-tab-active' : ''; ?>">Colors</a>
            <a href="?page=preparing-pets-core&tab=identity" class="nav-tab <?php echo ($current_tab === 'identity') ? 'nav-tab-active' : ''; ?>">Identity</a>
            <a href="?page=preparing-pets-core&tab=database" class="nav-tab <?php echo ($current_tab === 'database') ? 'nav-tab-active' : ''; ?>">Database</a>
        </h2>

        <?php
        switch ($current_tab) {
            case 'core-feature':
                ?>
                <form method="post" action="options.php">
                    <?php
                    settings_fields('preparing_pets_core_settings');
                    do_settings_sections('preparing_pets_core_settings');
                    submit_button();
                    ?>
                </form>
                <?php
                break;
            case 'css-injection':
                ?>
                <form method="post" action="options.php">
                    <?php
                    settings_fields('preparing_pets_core_css_injection_settings');
                    do_settings_sections('preparing_pets_core_css_injection_settings');
                    submit_button();
                    ?>
                </form>
                <?php
                break;
            case 'colors':
                \Preparing_Pets\Core\Colors\Colors::render_admin_page();
                break;
            case 'identity':
                \Preparing_Pets\Core\Identity\Identity::render_admin_page();
                break;
            case 'database':
                \Preparing_Pets\Core\DB\DB::render_admin_page();
                break;
        }
        ?>
    </div>
    <?php
}

// Core Feature settings page
function preparing_pets_core_feature_settings_page() {
    ?>
    <div class="wrap">
        <h1>Preparing Pets Core Feature Settings</h1>
        <form method="post" action="options.php">
            <?php
            settings_fields('preparing_pets_core_settings');
            do_settings_sections('preparing_pets_core_settings');
            submit_button();
            ?>
        </form>
    </div>
    <?php
}

// CSS Injection settings page
function preparing_pets_core_css_injection_settings_page() {
    ?>
    <div class="wrap">
        <h1>Preparing Pets CSS Injection Settings</h1>
        <form method="post" action="options.php">
            <?php
            settings_fields('preparing_pets_core_css_injection_settings');
            do_settings_sections('preparing_pets_core_css_injection_settings');
            submit_button();
            ?>
        </form>
    </div>
    <?php
}

// Colors settings page
function preparing_pets_core_colors_settings_page() {
    \Preparing_Pets\Core\Colors\Colors::render_admin_page();
}

// Identity settings page
function preparing_pets_core_identity_settings_page() {
    \Preparing_Pets\Core\Identity\Identity::render_admin_page();
}

// Initialize plugin with early priority
add_action('plugins_loaded', 'preparing_pets_core_init', 5);

// Register self with migration SDK (follows our own documented pattern)
add_action('preparing_pets_register_migrations', 'preparing_pets_core_register_migrations');

// Plugin activation hook for initial table creation
register_activation_hook(__FILE__, 'preparing_pets_core_activate');

function preparing_pets_core_register_migrations($manager) {
    $plugin_data = get_plugin_data(__FILE__);
    $version = $plugin_data['Version'] ?? '0.0.0';

    $manager->registerPlugin(
        'preparing_pets_core',
        $version,
        plugin_dir_path(__FILE__) . 'src/Core/DB/Migrations/',
        'Preparing_Pets\\Core\\DB\\Migrations',
        __FILE__
    );
}

function preparing_pets_core_activate($network_wide) {
    // Load PSR-4 autoloader for activation hook
    if (file_exists(__DIR__ . '/vendor/autoload.php')) {
        require_once __DIR__ . '/vendor/autoload.php';
    }

    // Create initial tables if they don't exist (for fresh installs)
    \Preparing_Pets\Core\DB\CoreDBManager::createInitialTablesIfNeeded($network_wide);
}

function preparing_pets_core_init() {
    // Load PSR-4 autoloader - all classes are auto-loaded from here
    if (file_exists(__DIR__ . '/vendor/autoload.php')) {
        require_once __DIR__ . '/vendor/autoload.php';
    }

    // Initialize database manager
    \Preparing_Pets\Core\DB\CoreDBManager::getInstance();

    // Initialize database admin tab renderer
    \Preparing_Pets\Core\DB\DB::getInstance();

    // Add admin notices for pending migrations
    add_action('admin_notices', 'preparing_pets_core_admin_notices');

    // Initialize features - all classes auto-loaded via PSR-4
    new \Preparing_Pets\Core\Core();
    new \Preparing_Pets\Core\CssInjection\CssInjection();
    new \Preparing_Pets\Core\Colors\Colors();

    // Initialize identity feature
    \Preparing_Pets\Core\Identity\Identity::getInstance();

    // Initialize SDK feature
    new \Preparing_Pets\Core\SDK\SDK();
}

/**
 * Display admin notices for pending migrations
 */
function preparing_pets_core_admin_notices() {
    // Only show to users who can manage options
    if (!current_user_can('manage_options')) {
        return;
    }

    // Only show on admin pages (not frontend)
    if (!is_admin()) {
        return;
    }

    // Check for pending migrations
    $migration_manager = \Preparing_Pets\Core\DB\PluginMigrationManager::getInstance();
    $registered_plugins = $migration_manager->getRegisteredPlugins();
    $pending_count = 0;

    foreach ($registered_plugins as $plugin_slug) {
        $schema_manager = $migration_manager->getSchemaManager($plugin_slug);
        if (!$schema_manager) {
            continue;
        }

        // Check if there are actually pending migrations, not just version differences
        $pending_migrations = $schema_manager->getPendingMigrations();
        if (!empty($pending_migrations)) {
            $pending_count++;
        }
    }

    // Show notice if there are pending migrations
    if ($pending_count > 0) {
        $database_url = admin_url('admin.php?page=preparing-pets-core&tab=database');
        ?>
        <div class="notice notice-warning is-dismissible">
            <p>
                <strong>Preparing Pets Core:</strong>
                <?php echo $pending_count; ?> pending database migration<?php echo $pending_count > 1 ? 's' : ''; ?>
                <?php echo $pending_count > 1 ? 'are' : 'is'; ?> available.
                <a href="<?php echo esc_url($database_url); ?>" class="button button-primary" style="margin-left: 10px;">
                    <span class="dashicons dashicons-database" style="vertical-align: middle; margin-right: 5px;"></span>
                    Run Migrations
                </a>
            </p>
        </div>
        <?php
    }
}
