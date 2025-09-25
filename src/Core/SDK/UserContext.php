<?php

namespace Preparing_Pets\Core\SDK;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * User Context SDK Class
 *
 * Provides user context management for Preparing Pets plugins.
 * Allows temporary user context switching for internal plugin use
 * without affecting the global WordPress current user.
 *
 * One intended use case is for parent blocks to loop through users,
 * passing a unique different user context to each child block.
 *
 * Usage Example:
 * <pre><code>
 * // Push a user to the context stack
 * use Preparing_Pets\Core\SDK\UserContext;
 * UserContext::push($user_id);
 *
 * // Get the current user from the stack
 * $current_user = UserContext::get_current();
 *
 * // Pop the user off the stack
 * UserContext::pop();
 * </code></pre>
 *
 * @package Preparing_Pets_Core
 * @since 1.0.2
 * @author Preparing Pets
 */

class UserContext {
    
    /**
     * Static stack to store user objects
     * @var array
     */
    private static $user_stack = array();
    
    
    /**
     * Push a WordPress user to the context stack
     * 
     * @param WP_User|int $user WordPress user object or user ID
     * @return bool True if successfully pushed, false otherwise
     * @static
     */
    public static function push($user) {
        $result = false;
        
        // Validate input
        if (!empty($user)) {
            // If user ID provided, get user object
            if (is_numeric($user)) {
                $user = get_user_by('ID', $user);
            }
            
            // Validate it's a proper WordPress user object
            if (is_object($user) && isset($user->ID) && isset($user->user_login)) {
                // Push to stack
                array_push(self::$user_stack, $user);
                $result = true;
            }
        }
        
        return $result;
    }
    
    /**
     * Pop a user off the context stack
     * 
     * @return WP_User|false User object if successful, false if stack is empty
     * @static
     */
    public static function pop() {
        $result = false;
        
        if (!empty(self::$user_stack)) {
            $result = array_pop(self::$user_stack);
        }
        
        return $result;
    }
    
    /**
     * Get the current user from the top of the stack
     * 
     * @return WP_User|false Current user object if stack has items, false if empty
     * @static
     */
    public static function get_current() {
        $result = false;
        
        if (!empty(self::$user_stack)) {
            $result = end(self::$user_stack);
        }
        
        return $result;
    }
    
    /**
     * Get the current stack size
     * 
     * @return int Number of users in the stack
     * @static
     */
    public static function get_stack_size() {
        return count(self::$user_stack);
    }
    
    /**
     * Clear the entire user stack
     * 
     * @return bool Always returns true
     * @static
     */
    public static function clear() {
        self::$user_stack = array();
        return true;
    }
}

// Initialize with current WordPress user (only if in WordPress context)
if (function_exists('wp_get_current_user')) {
    $current_user = wp_get_current_user();
    if ($current_user && $current_user->ID) {
        UserContext::push($current_user);
    }
}