<?php

namespace Preparing_Pets\Core\SDK;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * SDK Feature
 * 
 * Dynamically loads and initializes SDK classes for use by other Preparing Pets plugins.
 * Provides a framework for shared functionality and utilities across the plugin ecosystem.
 * 
 * This feature manages:
 * - Dynamic loading of SDK class files
 * - Error handling for malformed SDK classes
 * - Initialization of SDK classes for use by other plugins
 * 
 * @package Preparing_Pets_Core
 * @since 1.0.2
 * @author Preparing Pets
 */

class SDK {
    
    private static $loaded_classes = array();
    private static $sdk_directory;
    
    public function __construct() {
        self::$sdk_directory = plugin_dir_path(__FILE__);
        $this->load_sdk_classes();
    }
    
    /**
     * Dynamically load all SDK classes
     */
    private function load_sdk_classes() {
        // Get all PHP files in the SDK directory
        $files = glob(self::$sdk_directory . '*.php');
        $total_files = count($files);
        $successful_loads = 0;
        $failed_loads = 0;
        
        foreach ($files as $file) {
            // Skip this file itself
            if (strtolower(basename($file)) === 'sdk.php') {
                continue;
            }
            
            $filename = basename($file);
            
            $result = $this->load_sdk_class($file);
            if ($result) {
                $successful_loads++;
            } else {
                $failed_loads++;
            }
        }
        
        // error_log("Preparing Pets CORE SDK Loading Summary: {$total_files} files processed, {$successful_loads} classes loaded successfully, {$failed_loads} failed loads");
    }
    
    /**
     * Load and initialize a single SDK class
     * 
     * @param string $file_path Path to the SDK class file
     * @return bool True if class loaded successfully, false otherwise
     */
    private function load_sdk_class($file_path) {
        $filename = basename($file_path, '.php');
        
        // Security validation - check file exists and is secure
        if (!file_exists($file_path)) {
            error_log("Preparing Pets CORE SDK: File not found: {$file_path}");
            return false;
        }
        
        // Basic security check - ensure file is within our SDK directory
        // Note: Removed WP_PLUGIN_DIR check due to hosting environment symlink issues
        $sdk_directory = realpath(self::$sdk_directory);
        $real_file_path = realpath($file_path);
        if ($real_file_path && $sdk_directory && strpos($real_file_path, $sdk_directory) !== 0) {
            error_log("Preparing Pets CORE SDK: File path security violation - file outside SDK directory: {$file_path}");
            return false;
        }
        
        try {
            // Include the file
            require_once $file_path;
            
            // Determine expected class name based on filename
            $class_name = self::filename_to_class_name($filename);
            
            // Check if class exists
            if (!class_exists($class_name)) {
                error_log("Preparing Pets CORE SDK: Class '{$class_name}' not found in file '{$file_path}'");
                return false;
            }
            
            // Validate class name follows naming convention
            if (!$this->validate_class_name($class_name)) {
                error_log("Preparing Pets CORE SDK: Class '{$class_name}' does not follow naming convention");
                return false;
            }
            
            // Store loaded class
            self::$loaded_classes[$class_name] = $file_path;
            return true;
            
        } catch (Exception $e) {
            error_log("Preparing Pets CORE SDK: Error loading SDK class from '{$file_path}': " . $e->getMessage());
            return false;
        }
    }
    

    
    /**
     * Validate class name follows naming convention
     */
    private function validate_class_name($class_name) {
        // Check if class name starts with expected namespace
        return strpos($class_name, 'Preparing_Pets\\Core\\SDK\\') === 0;
    }
    
    /**
     * Get list of loaded SDK classes
     */
    public static function get_loaded_classes() {
        return self::$loaded_classes;
    }
    
    /**
     * Check if an SDK class is loaded
     */
    public static function is_class_loaded($class_name) {
        return isset(self::$loaded_classes[$class_name]);
    }
    
    /**
     * Display SDK documentation
     */
    public static function display_documentation() {
        echo "<!-- SDK Documentation Function Called -->\n";
        
        $sdk_directory = self::$sdk_directory;
        $files = glob($sdk_directory . '*.php');
        $sdk_classes = array();
        $naming_violations = array();
        $documentation_errors = array();
        
        error_log("Preparing Pets CORE SDK: Starting documentation scan. Directory: {$sdk_directory}, Files found: " . count($files));
        
        foreach ($files as $file) {
            $filename = basename($file);
            
            error_log("Preparing Pets CORE SDK: Processing file: {$filename}");
            
            // Skip the main SDK.php file
            if (strtolower($filename) === 'sdk.php') {
                continue;
            }
            
            $content = file_get_contents($file);
            if ($content === false) {
                error_log("Preparing Pets CORE SDK: Could not read file: {$file}");
                continue;
            }
            
            // Extract class name from filename
            $class_name = self::filename_to_class_name($filename);
            
            // Check if class follows naming convention
            if (!preg_match('/^Preparing_Pets\\\\Core\\\\SDK\\\\[A-Z][a-zA-Z]+$/', $class_name)) {
                $naming_violations[] = $filename;
                error_log("Preparing Pets CORE SDK: Class '{$class_name}' does not follow naming convention in file '{$file}'");
                continue;
            }
            
            // Check if class exists in file
            if (!preg_match('/class\s+' . preg_quote($class_name) . '\s/', $content)) {
                $documentation_errors[] = "Class '{$class_name}' not found in file '{$filename}'";
                error_log("Preparing Pets CORE SDK: Class '{$class_name}' not found in file '{$file}'");
                continue;
            }
            
            // Extract PHPDoc comment
            $doc_comment = self::extract_class_documentation($content, $class_name);
            
            if ($doc_comment === false) {
                $documentation_errors[] = "Missing or invalid PHPDoc comment for class '{$class_name}' in file '{$filename}'";
                error_log("Preparing Pets CORE SDK: Missing PHPDoc comment for class '{$class_name}' in file '{$file}'");
                continue;
            }
            
            $sdk_classes[] = array(
                'class_name' => $class_name,
                'filename' => $filename,
                'documentation' => $doc_comment
            );
            
            error_log("Preparing Pets CORE SDK: Successfully processed class '{$class_name}' from file '{$filename}'");
            echo "<!-- Successfully processed: {$class_name} -->\n";
        }
        
        // Display naming convention violations
        if (!empty($naming_violations)) {
            echo '<div class="notice notice-warning"><p><strong>Files not following naming convention:</strong> ';
            echo implode(', ', $naming_violations);
            echo '</p></div>';
        }
        
        // Display documentation errors
        if (!empty($documentation_errors)) {
            echo '<div class="notice notice-error"><p><strong>Documentation errors:</strong></p><ul>';
            foreach ($documentation_errors as $error) {
                echo '<li>' . esc_html($error) . '</li>';
            }
            echo '</ul></div>';
        }
        
        // Display SDK classes table
        echo "<!-- SDK Classes to display: " . count($sdk_classes) . " -->\n";
        if (!empty($sdk_classes)) {
            echo '<style>
                .wp-list-table code {
                    display: block;
                    background-color: #f1f1f1;
                    padding: 8px;
                    margin: 4px 0;
                    border-radius: 3px;
                    font-family: "Courier New", monospace;
                    white-space: pre-wrap;
                    word-wrap: break-word;
                }
                .wp-list-table .class-name {
                    font-weight: bold;
                    font-size: 16px;
                    color: #0073aa;
                }
                .sdk-class-table {
                    margin-bottom: 20px;
                }
            </style>';
            
            foreach ($sdk_classes as $class) {
                echo '<table class="wp-list-table widefat fixed striped sdk-class-table">';
                echo '<thead><tr>';
                echo '<th>Class Name</th>';
                echo '<th>File</th>';
                echo '<th>Tags</th>';
                echo '</tr></thead>';
                echo '<tbody>';
                
                echo '<tr>';
                echo '<td><code class="class-name">' . esc_html($class['class_name']) . '</code></td>';
                echo '<td>' . esc_html($class['filename']) . '</td>';
                echo '<td>' . wp_kses_post($class['documentation']['tags']) . '</td>';
                echo '</tr>';
                echo '<tr>';
                echo '<td colspan="3" style="padding: 10px; background-color: #f9f9f9; border-top: 1px solid #ddd;">';
                echo '<strong>Description:</strong> ' . wp_kses_post($class['documentation']['description'], array(
                    'code' => array(),
                    'pre' => array(),
                    'strong' => array(),
                    'em' => array(),
                    'br' => array()
                ));
                echo '</td>';
                echo '</tr>';
                
                echo '</tbody></table>';
            }
        } else {
            echo '<p>No SDK classes found.</p>';
        }
        
        // Log summary statistics
        $total_files = count($files);
        $total_classes = count($sdk_classes);
        $total_errors = count($documentation_errors);
        $total_warnings = count($naming_violations);
        
        error_log("Preparing Pets CORE SDK Documentation Summary: {$total_files} files processed, {$total_classes} classes found, {$total_errors} errors, {$total_warnings} warnings");
    }
    
    /**
     * Convert filename to class name
     */
    private static function filename_to_class_name($filename) {
        $name = basename($filename, '.php');
        $parts = explode('-', $name);
        $class_parts = array_map('ucfirst', $parts);
        return 'Preparing_Pets\\Core\\SDK\\' . implode('', $class_parts);
    }
    
    /**
     * Extract class documentation
     */
    private static function extract_class_documentation($content, $class_name) {
        $result = false;
        
        // Find the class definition
        if (preg_match('/class\s+' . preg_quote($class_name) . '\s/', $content)) {
            // Find the PHPDoc comment before the class - more flexible pattern
            $pattern = '/\/\*\*.*?\*\/\s*\n\s*class\s+' . preg_quote($class_name) . '/s';
            
            if (preg_match($pattern, $content, $matches)) {
                $full_comment = $matches[0];
                
                // Extract just the comment content (remove /** and */)
                $comment_content = preg_replace('/^\/\*\*|\*\/\s*\n\s*class.*$/', '', $full_comment);
                
                // Parse the comment
                $lines = explode("\n", $comment_content);
                $description = '';
                $tags = array();
                
                foreach ($lines as $line) {
                    $line = trim($line, " \t*");
                    
                    if (empty($line)) {
                        continue;
                    }
                    
                    if (strpos($line, '@') === 0) {
                        // This is a tag
                        $tags[] = $line;
                    } else {
                        // This is description
                        $description .= $line . ' ';
                    }
                }
                
                $result = array(
                    'description' => trim($description),
                    'tags' => implode('<br>', $tags)
                );
            }
        }
        
        return $result;
    }
    
    /**
     * Display SDK settings page
     */
    public static function display_settings_page() {
        ?>
        <div class="wrap">
            <h1>Preparing Pets SDK Settings</h1>
            
            <h2>SDK Class Documentation</h2>
            <p><strong>Naming Convention:</strong> All SDK classes must follow the pattern <code>Preparing_Pets\Core\SDK\{FeatureName}</code> where FeatureName uses PascalCase (e.g., <code>Preparing_Pets\Core\SDK\UserContext</code>).</p>
            
            <?php
            // Display SDK documentation
            self::display_documentation();
            ?>
            
            <h2>Additional SDK Classes</h2>
            <p>Some SDK classes are organized in subdirectories and loaded separately:</p>
            
            <table class="wp-list-table widefat fixed striped sdk-class-table">
                <thead>
                    <tr>
                        <th>Class Name</th>
                        <th>File Path</th>
                        <th>Description</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><code class="class-name">Preparing_Pets\Core\Identity\AnonIdentity</code></td>
                        <td>src/SDK/Core/Identity.php</td>
                        <td>Identity tracking SDK for managing visitor identities, traits, and events</td>
                        <td>
                            <?php
                            $identity_enabled = get_option('prep_ppc_identity_enabled', false);
                            echo $identity_enabled ? 
                                '<span style="color: green;">✓ Active</span>' : 
                                '<span style="color: orange;">⚠ Disabled</span>';
                            ?>
                        </td>
                    </tr>
                </tbody>
            </table>
            
            <h3>Identity SDK Methods</h3>
            <?php if (get_option('prep_ppc_identity_enabled', false)): ?>
                <div style="background: #f6f7f7; border: 1px solid #ddd; border-radius: 4px; padding: 15px; margin: 15px 0;">
                    <h4>PHP SDK (Backend)</h4>
                    <pre><code>use Preparing_Pets\Core\Identity\AnonIdentity;

// Get or create anonymous ID for current visitor
$anon_id = AnonIdentity::get_or_create_anon_id();

// Record traits for an identity
AnonIdentity::record_traits($anon_id, [
    'preferred_language' => 'en',
    'location_country' => 'US',
    'interests' => ['dogs', 'training']
]);

// Track an event
AnonIdentity::track_event($anon_id, 'page_view', [
    'page_title' => 'Dog Training Tips',
    'category' => 'education'
]);

// Link identity to user account
AnonIdentity::link_to_user($user_id, $anon_id);

// Get complete profile
$profile = AnonIdentity::get_profile($anon_id);</code></pre>
                    
                    <h4>JavaScript SDK (Frontend)</h4>
                    <pre><code>// Access the global identity SDK
const identity = window.PreparingPets.core.identity;

// Get current anonymous ID
const anonId = identity.getAnonId();

// Set traits
await identity.setTraits({
    preferred_language: 'en',
    location_country: 'US'
});

// Track events
await identity.track('button_click', {
    button_id: 'subscribe',
    page: 'homepage'
});

// Handle user login
await identity.onLogin(userId);</code></pre>
                </div>
                
                <p><strong>REST API Endpoints:</strong></p>
                <ul>
                    <li><code>POST /wp-json/preparing-pets/core/identity/v1/traits</code> - Set traits</li>
                    <li><code>POST /wp-json/preparing-pets/core/identity/v1/events</code> - Track events</li>
                    <li><code>POST /wp-json/preparing-pets/core/identity/v1/link</code> - Link to user</li>
                    <li><code>GET /wp-json/preparing-pets/core/identity/v1/profile/{anon_id}</code> - Get profile (admin only)</li>
                </ul>
                
                <p><strong>Cookie & Storage:</strong></p>
                <ul>
                    <li><strong>Cookie Name:</strong> <code>prep_ppc_anon_id</code></li>
                    <li><strong>LocalStorage Key:</strong> <code>prep_ppc:anon_id</code></li>
                    <li><strong>Format:</strong> UUIDv4 (lowercase)</li>
                    <li><strong>TTL:</strong> <?php echo get_option('prep_ppc_identity_retention_days', 400); ?> days</li>
                </ul>
                
            <?php else: ?>
                <div class="notice notice-warning">
                    <p>Identity SDK is currently disabled. Enable it in the <a href="<?php echo admin_url('admin.php?page=preparing-pets-core&tab=core-feature'); ?>">Core Settings</a> to access SDK methods.</p>
                </div>
            <?php endif; ?>
            
            <h2>SDK Settings</h2>
            <form method="post" action="options.php">
                <?php
                settings_fields('preparing_pets_core_sdk_settings');
                do_settings_sections('preparing_pets_core_sdk_settings');
                ?>
            </form>
        </div>
        <?php
    }
}

// Initialize the SDK

