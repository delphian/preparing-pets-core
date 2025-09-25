/**
 * Core Identity Frontend Manager
 * 
 * Handles anonymous visitor tracking and identity management on the frontend.
 * Integrates with the PreparingPets SDK and uses configuration passed from PHP.
 * 
 * @example
 * // Access the initialized class
 * const identityManager = PreparingPets.Core.Identity.Manager;
 * identityManager.track('page_view', { page: '/home' }).then(() => {
 *     console.log('Event tracked successfully');
 * });
 * 
 * @example
 * // Set visitor traits
 * PreparingPets.Core.Identity.Manager.traits({
 *     preferred_language: 'en',
 *     user_type: 'pet_owner'
 * });
 */

(function() {
    'use strict';
    
    // Ensure namespace exists (core plugin provides PreparingPets)
    window.PreparingPets = window.PreparingPets || {};
    window.PreparingPets.Core = window.PreparingPets.Core || {};
    window.PreparingPets.Core.Identity = window.PreparingPets.Core.Identity || {};
    
    class Manager {
        constructor() {
            this.config = window.PreparingPetsConfig?.Core?.Identity?.Manager || {};
            this.anonId = null;
            this.initialized = false;
            this.init();
        }
        
        init() {
            if (this.initialized) return;
            
            // Bind methods
            this.track = this.track.bind(this);
            this.traits = this.traits.bind(this);
            this.getAnonId = this.getAnonId.bind(this);
            this.onLogin = this.onLogin.bind(this);
            
            // Setup event listeners
            this.setupEventListeners();
            
            // Initialize feature if enabled
            if (this.isEnabled()) {
                this.initializeFeature();
            }
            
            this.initialized = true;
        }
        
        setupEventListeners() {
            // Listen for WordPress login events
            document.addEventListener('wp-login', this.handleUserLogin.bind(this));
            
            // Custom event listeners for identity system
            document.addEventListener('PreparingPets.Core.Identity:Reset', this.onIdentityReset.bind(this));
        }
        
        initializeFeature() {
            // Initialize identity tracking
            this.anonId = this.getAnonId();
            
            // Sync storage to ensure consistency
            if (this.anonId) {
                this._syncStorage();
            }
            
            // Auto-detect and record technical capabilities
            if (this.anonId) {
                this.detectCapabilities().catch(error => {
                    if (this.config.debug) {
                        console.warn('PreparingPets Core Identity: Auto-capabilities detection failed:', error);
                    }
                });
            }
            
            if (this.config.debug) {
                console.log(`PreparingPets Core Identity: Initialized with ID: ${this.anonId}`);
            }
            
            // Dispatch initialization event
            this._dispatchEvent('Initialized', { anonId: this.anonId });
        }
        
        isEnabled() {
            return this.config.enabled || false;
        }
        
        getConfiguration() {
            return this.config;
        }
        
        getEnabledOptions() {
            return this.config.enabledOptions || [];
        }
        
        /**
         * Get or create anonymous ID
         * 
         * @returns {string} The anonymous ID
         */
        getAnonId() {
            if (!this.isEnabled()) {
                return null;
            }
            
            // Return cached ID if available
            if (this.anonId && this._isValidUUID(this.anonId)) {
                return this.anonId;
            }
            
            // Try cookie first
            let anonId = this._getCookie(this.config.cookieName || 'prep_ppc_anon_id');
            
            // Fallback to localStorage
            if (!anonId || !this._isValidUUID(anonId)) {
                anonId = this._getFromStorage(this.config.storageKey || 'prep_ppc:anon_id');
            }
            
            // Generate new ID if none found or invalid
            if (!anonId || !this._isValidUUID(anonId)) {
                anonId = this._generateUUID();
                this._setAnonId(anonId);
            } else {
                // Refresh existing ID storage
                this._setAnonId(anonId);
            }
            
            this.anonId = anonId;
            return anonId;
        }
        
        /**
         * Track an event
         * 
         * @param {string} eventName - Name of the event
         * @param {Object} properties - Event properties
         * @returns {Promise<Object>} API response
         */
        async track(eventName, properties = {}) {
            if (!this.isEnabled()) {
                return Promise.resolve(null);
            }
            
            if (!eventName || typeof eventName !== 'string') {
                throw new Error('Event name must be a non-empty string');
            }
            
            const anonId = this.getAnonId();
            if (!anonId) {
                if (this.config.debug) {
                    console.warn('PreparingPets Core Identity: Cannot track event - no anonymous ID available');
                }
                return Promise.resolve(null);
            }
            
            try {
                const response = await this._apiRequest('events', {
                    anon_id: anonId,
                    event: eventName,
                    properties: properties
                });
                
                this._dispatchEvent('EventTracked', { eventName, properties, anonId });
                return response;
                
            } catch (error) {
                if (this.config.debug) {
                    console.error('PreparingPets Core Identity: Event tracking failed:', error);
                }
                throw error;
            }
        }
        
        /**
         * Set traits for the identity
         * 
         * @param {Object} traits - Key-value pairs of traits
         * @returns {Promise<Object>} API response
         */
        async traits(traits) {
            if (!this.isEnabled()) {
                return Promise.resolve(null);
            }
            
            if (!traits || typeof traits !== 'object' || Object.keys(traits).length === 0) {
                throw new Error('Traits must be a non-empty object');
            }
            
            const anonId = this.getAnonId();
            if (!anonId) {
                if (this.config.debug) {
                    console.warn('PreparingPets Core Identity: Cannot set traits - no anonymous ID available');
                }
                return Promise.resolve(null);
            }
            
            try {
                const response = await this._apiRequest('traits', {
                    anon_id: anonId,
                    traits: traits
                });
                
                this._dispatchEvent('TraitsRecorded', { traits, anonId });
                return response;
                
            } catch (error) {
                if (this.config.debug) {
                    console.error('PreparingPets Core Identity: Traits recording failed:', error);
                }
                throw error;
            }
        }
        
        /**
         * Set technical capabilities for the identity
         * 
         * @param {Object} capabilities - Technical capabilities data
         * @returns {Promise<Object>} API response
         */
        async capabilities(capabilities) {
            if (!this.isEnabled()) {
                return Promise.resolve(null);
            }
            
            if (!capabilities || typeof capabilities !== 'object' || Object.keys(capabilities).length === 0) {
                throw new Error('Capabilities must be a non-empty object');
            }
            
            const anonId = this.getAnonId();
            if (!anonId) {
                if (this.config.debug) {
                    console.warn('PreparingPets Core Identity: Cannot set capabilities - no anonymous ID available');
                }
                return Promise.resolve(null);
            }
            
            try {
                const response = await this._apiRequest('capabilities', {
                    anon_id: anonId,
                    capabilities: capabilities
                });
                
                this._dispatchEvent('CapabilitiesRecorded', { capabilities, anonId });
                return response;
                
            } catch (error) {
                if (this.config.debug) {
                    console.error('PreparingPets Core Identity: Capabilities recording failed:', error);
                }
                throw error;
            }
        }
        
        /**
         * Auto-detect and set technical capabilities
         * 
         * @returns {Promise<Object>} API response
         */
        async detectCapabilities() {
            if (!this.isEnabled()) {
                return Promise.resolve(null);
            }
            
            const capabilities = this._detectTechnicalCapabilities();

            if (Object.keys(capabilities).length === 0) {
                if (this.config.debug) {
                    console.warn('PreparingPets Core Identity: No technical capabilities detected');
                }
                return Promise.resolve(null);
            }
            
            return await this.capabilities(capabilities);
        }
        
        /**
         * Handle user login (link identity to user)
         * 
         * @param {number} userId - WordPress user ID
         * @returns {Promise<Object>} API response
         */
        async onLogin(userId) {
            if (!this.isEnabled()) {
                return Promise.resolve(null);
            }
            
            if (!userId || typeof userId !== 'number' || userId <= 0) {
                throw new Error('User ID must be a positive number');
            }
            
            const anonId = this.getAnonId();
            if (!anonId) {
                if (this.config.debug) {
                    console.warn('PreparingPets Core Identity: Cannot link identity - no anonymous ID available');
                }
                return Promise.resolve(null);
            }
            
            try {
                const response = await this._apiRequest('link', {
                    anon_id: anonId,
                    user_id: userId
                });
                
                this._dispatchEvent('IdentityLinked', { userId, anonId });
                return response;
                
            } catch (error) {
                if (this.config.debug) {
                    console.error('PreparingPets Core Identity: Identity linking failed:', error);
                }
                throw error;
            }
        }
        
        /**
         * Reset the identity (generate new ID)
         * 
         * @returns {string} The new anonymous ID
         */
        reset() {
            if (!this.isEnabled()) {
                return null;
            }
            
            const newId = this._generateUUID();
            this._setAnonId(newId);
            this.anonId = newId;
            
            this._dispatchEvent('IdentityReset', { anonId: newId });
            
            if (this.config.debug) {
                console.log('PreparingPets Core Identity: Identity reset with new ID:', newId);
            }
            
            return newId;
        }
        
        /**
         * Get current anonymous ID without creating new one
         * 
         * @returns {string|null} Current ID or null
         */
        getCurrentId() {
            return this.anonId || 
                   this._getCookie(this.config.cookieName || 'prep_ppc_anon_id') || 
                   this._getFromStorage(this.config.storageKey || 'prep_ppc:anon_id');
        }
        
        // Event handlers
        handleUserLogin(event) {
            const userId = event.detail?.userId;
            if (userId) {
                this.onLogin(userId).catch(error => {
                    if (this.config.debug) {
                        console.error('PreparingPets Core Identity: Auto-login linking failed:', error);
                    }
                });
            }
        }
        
        onIdentityReset(event) {
            this.reset();
        }
        
        // Private methods
        
        /**
         * Set anonymous ID in both cookie and localStorage
         * 
         * @private
         * @param {string} anonId - The anonymous ID to set
         */
        _setAnonId(anonId) {
            if (!this._isValidUUID(anonId)) {
                throw new Error(`Invalid UUID format: ${anonId}`);
            }
            
            this._setCookie(this.config.cookieName || 'prep_ppc_anon_id', anonId);
            this._setInStorage(this.config.storageKey || 'prep_ppc:anon_id', anonId);
        }
        
        /**
         * Sync storage (ensure cookie and localStorage are consistent)
         * 
         * @private
         */
        _syncStorage() {
            if (!this.anonId) return;
            
            const cookieName = this.config.cookieName || 'prep_ppc_anon_id';
            const storageKey = this.config.storageKey || 'prep_ppc:anon_id';
            
            const cookieId = this._getCookie(cookieName);
            const storageId = this._getFromStorage(storageKey);
            
            if (cookieId !== this.anonId) {
                this._setCookie(cookieName, this.anonId);
            }
            
            if (storageId !== this.anonId) {
                this._setInStorage(storageKey, this.anonId);
            }
        }
        
        /**
         * Generate UUIDv4
         * 
         * @private
         * @returns {string} A lowercase UUIDv4 string
         */
        _generateUUID() {
            if (typeof crypto !== 'undefined' && crypto.randomUUID) {
                return crypto.randomUUID().toLowerCase();
            }
            
            // Fallback for older browsers
            return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function(c) {
                const r = Math.random() * 16 | 0;
                const v = c == 'x' ? r : (r & 0x3 | 0x8);
                return v.toString(16);
            }).toLowerCase();
        }
        
        /**
         * Validate UUID format
         * 
         * @private
         * @param {string} uuid - The UUID to validate
         * @returns {boolean} True if valid UUIDv4 format
         */
        _isValidUUID(uuid) {
            if (typeof uuid !== 'string') return false;
            const pattern = /^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i;
            return pattern.test(uuid);
        }
        
        /**
         * Get cookie value
         * 
         * @private
         * @param {string} name - Cookie name
         * @returns {string|null} Cookie value or null
         */
        _getCookie(name) {
            if (typeof document === 'undefined') return null;
            
            const value = `; ${document.cookie}`;
            const parts = value.split(`; ${name}=`);
            if (parts.length === 2) {
                const cookieValue = parts.pop().split(';').shift();
                return cookieValue || null;
            }
            return null;
        }
        
        /**
         * Set cookie with options
         * 
         * @private
         * @param {string} name - Cookie name
         * @param {string} value - Cookie value
         */
        _setCookie(name, value) {
            if (typeof document === 'undefined') return;
            
            const ttlDays = this.config.cookieTtlDays || 400;
            const expires = new Date(Date.now() + ttlDays * 24 * 60 * 60 * 1000);
            
            let cookieString = `${name}=${value}; expires=${expires.toUTCString()}; path=/`;
            
            if (window.location.protocol === 'https:') {
                cookieString += '; secure';
            }
            
            cookieString += `; samesite=${this.config.cookieSameSite || 'Lax'}`;
            
            document.cookie = cookieString;
        }
        
        /**
         * Get value from localStorage
         * 
         * @private
         * @param {string} key - Storage key
         * @returns {string|null} Stored value or null
         */
        _getFromStorage(key) {
            if (typeof localStorage === 'undefined') return null;
            
            try {
                return localStorage.getItem(key);
            } catch (e) {
                if (this.config.debug) {
                    console.warn('PreparingPets Core Identity: Failed to read from localStorage:', e);
                }
                return null;
            }
        }
        
        /**
         * Set value in localStorage
         * 
         * @private
         * @param {string} key - Storage key
         * @param {string} value - Value to store
         */
        _setInStorage(key, value) {
            if (typeof localStorage === 'undefined') return;
            
            try {
                localStorage.setItem(key, value);
            } catch (e) {
                if (this.config.debug) {
                    console.warn('PreparingPets Core Identity: Failed to write to localStorage:', e);
                }
            }
        }
        
        /**
         * Make API request
         * 
         * @private
         * @param {string} endpoint - API endpoint
         * @param {Object} data - Request data
         * @param {string} method - HTTP method
         * @returns {Promise<Object>} API response
         */
        async _apiRequest(endpoint, data = {}, method = 'POST') {
            const restBase = this.config.restUrl || '/wp-json/preparing-pets/core/identity/v1/';
            const nonce = this.config.nonce || '';
            
            const url = restBase + endpoint;
            
            const options = {
                method: method,
                headers: {
                    'Content-Type': 'application/json',
                },
                credentials: 'same-origin'
            };
            
            if (nonce) {
                options.headers['X-WP-Nonce'] = nonce;
            }
            
            if (method !== 'GET' && Object.keys(data).length > 0) {
                options.body = JSON.stringify(data);
            }
            
            const response = await fetch(url, options);
            
            if (!response.ok) {
                const errorData = await response.json().catch(() => ({}));
                throw new Error(errorData.message || `HTTP ${response.status}`);
            }
            
            return await response.json();
        }
        
        /**
         * Dispatch custom events
         * 
         * @private
         * @param {string} action - Event action name
         * @param {Object} detail - Event detail data
         */
        _dispatchEvent(action, detail = {}) {
            document.dispatchEvent(new CustomEvent(`PreparingPets.Core.Identity:${action}`, {
                detail: { 
                    ...detail,
                    timestamp: Date.now()
                }
            }));
        }
        
        /**
         * Detect technical capabilities of the current browser/device
         * 
         * @private
         * @returns {Object} Technical capabilities object
         */
        _detectTechnicalCapabilities() {
            const capabilities = {};

            try {
                // Screen color depth
                if (typeof screen !== 'undefined' && screen.colorDepth) {
                    capabilities.color_depth = screen.colorDepth;
                }

                if (typeof screen !== 'undefined') {
                    if (typeof screen.width === 'number') {
                        capabilities.screen_width = screen.width;
                    }
                    if (typeof screen.height === 'number') {
                        capabilities.screen_height = screen.height;
                    }
                }

                if (typeof window !== 'undefined') {
                    if (typeof window.innerWidth === 'number') {
                        capabilities.viewport_width = window.innerWidth;
                    }
                    if (typeof window.innerHeight === 'number') {
                        capabilities.viewport_height = window.innerHeight;
                    }

                    if (window.matchMedia) {
                        capabilities.pointer_primary = window.matchMedia('(pointer: coarse)').matches ? 'coarse'
                            : window.matchMedia('(pointer: fine)').matches ? 'fine' : 'none';
                        capabilities.pointer_alternate = window.matchMedia('(any-pointer: coarse)').matches && capabilities.pointer_primary !== 'coarse'
                            ? 'coarse'
                            : (window.matchMedia('(any-pointer: fine)').matches && capabilities.pointer_primary !== 'fine' ? 'fine' : 'none');
                        capabilities.hover_support = window.matchMedia('(hover: hover)').matches ? 'hover'
                            : (window.matchMedia('(any-hover: hover)').matches ? 'any-hover' : 'none');

                        if (window.matchMedia('(prefers-color-scheme: dark)').matches) {
                            capabilities.prefers_color_scheme = 'dark';
                        } else if (window.matchMedia('(prefers-color-scheme: light)').matches) {
                            capabilities.prefers_color_scheme = 'light';
                        } else {
                            capabilities.prefers_color_scheme = 'no-preference';
                        }

                        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                            capabilities.prefers_reduced_motion = true;
                        }

                        if (window.matchMedia('(prefers-contrast: more)').matches) {
                            capabilities.prefers_contrast = 'more';
                        } else if (window.matchMedia('(prefers-contrast: less)').matches) {
                            capabilities.prefers_contrast = 'less';
                        } else if (window.matchMedia('(prefers-contrast: custom)').matches) {
                            capabilities.prefers_contrast = 'custom';
                        } else if (window.matchMedia('(prefers-contrast: no-preference)').matches) {
                            capabilities.prefers_contrast = 'no-preference';
                        }

                        if (window.matchMedia('(prefers-reduced-transparency: reduce)').matches) {
                            capabilities.prefers_reduced_transparency = true;
                        }
                    }
                }

                // Touch support
                if (typeof window !== 'undefined') {
                    capabilities.has_touch = 'ontouchstart' in window ||
                                           navigator.maxTouchPoints > 0 ||
                                           navigator.msMaxTouchPoints > 0;
                }

                if (typeof navigator !== 'undefined' && typeof navigator.maxTouchPoints === 'number') {
                    capabilities.max_touch_points = navigator.maxTouchPoints;
                }

                // WebGL support
                if (typeof window !== 'undefined') {
                    const canvas = document.createElement('canvas');
                    const gl = canvas.getContext('webgl') || canvas.getContext('experimental-webgl');
                    capabilities.has_webgl = !!gl;
                }

                // localStorage support
                if (typeof localStorage !== 'undefined') {
                    try {
                        localStorage.setItem('test', 'test');
                        localStorage.removeItem('test');
                        capabilities.has_localstorage = true;
                    } catch (e) {
                        capabilities.has_localstorage = false;
                    }
                }

                // Network connection type
                if (typeof navigator !== 'undefined' && navigator.connection) {
                    const connection = navigator.connection;
                    capabilities.connection_type = connection.effectiveType ||
                                             connection.type ||
                                             'unknown';
                    if (typeof connection.downlink === 'number') {
                        capabilities.connection_downlink = Math.round(connection.downlink * 100) / 100;
                    }
                    if (typeof connection.rtt === 'number') {
                        capabilities.connection_rtt = Math.round(connection.rtt);
                    }
                    if (typeof connection.saveData === 'boolean') {
                        capabilities.connection_save_data = connection.saveData;
                    }
                }

                // Device pixel density
                if (typeof window !== 'undefined' && window.devicePixelRatio) {
                    capabilities.pixel_density = Math.round(window.devicePixelRatio * 100) / 100; // Round to 2 decimal places
                }

                if (typeof Intl !== 'undefined' && Intl.DateTimeFormat) {
                    const tz = Intl.DateTimeFormat().resolvedOptions().timeZone;
                    if (tz) {
                        capabilities.timezone = tz;
                    }
                }

                const offsetMinutes = -new Date().getTimezoneOffset();
                capabilities.timezone_offset = offsetMinutes;

                if (typeof navigator !== 'undefined') {
                    if (navigator.language) {
                        capabilities.language = navigator.language;
                    }
                    if (navigator.languages && navigator.languages.length) {
                        capabilities.languages = navigator.languages.join(',');
                    }
                    if (typeof navigator.hardwareConcurrency === 'number') {
                        capabilities.hardware_concurrency = navigator.hardwareConcurrency;
                    }
                    if (typeof navigator.deviceMemory === 'number') {
                        capabilities.device_memory = Math.round(navigator.deviceMemory);
                    }
                    if (typeof navigator.userAgentData !== 'undefined') {
                        const uaData = navigator.userAgentData;
                        if (uaData.brands) {
                            capabilities.ua_brands = JSON.stringify(uaData.brands);
                        }
                        if (uaData.platform) {
                            capabilities.ua_platform = uaData.platform;
                        }
                    }
                    if (typeof navigator.onLine === 'boolean') {
                        capabilities.is_online = navigator.onLine;
                    }
                    if (typeof navigator.webdriver === 'boolean') {
                        capabilities.is_automation = navigator.webdriver;
                    }
                    capabilities.bluetooth_available = !!navigator.bluetooth;
                    capabilities.usb_available = !!navigator.usb;
                    capabilities.xr_available = !!(navigator.xr && typeof navigator.xr.isSessionSupported === 'function');
                }

                let displayMode = 'browser';
                if (typeof window !== 'undefined') {
                    if (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) {
                        displayMode = 'standalone';
                    } else if (window.matchMedia && window.matchMedia('(display-mode: fullscreen)').matches) {
                        displayMode = 'fullscreen';
                    }
                }
                if (typeof navigator !== 'undefined' && typeof navigator.standalone === 'boolean' && navigator.standalone) {
                    displayMode = 'standalone';
                }
                capabilities.display_mode = displayMode;

                if (typeof Notification !== 'undefined' && typeof Notification.permission === 'string') {
                    capabilities.notification_permission = Notification.permission;
                }

            } catch (error) {
                if (this.config.debug) {
                    console.warn('PreparingPets Core Identity: Error detecting capabilities:', error);
                }
            }
            
            return capabilities;
        }
        
        /**
         * Check if current page is an admin or system page
         * 
         * @private
         * @returns {boolean} True if admin/system page
         */
        _isAdminPage() {
            if (typeof window === 'undefined') return true;
            
            // Check for admin pages
            if (window.location.pathname.indexOf('/wp-admin/') !== -1) {
                return true;
            }
            
            // Check for system files
            const systemFiles = ['wp-cron.php', 'xmlrpc.php', 'robots.txt', 'sitemap'];
            
            for (const file of systemFiles) {
                if (window.location.pathname.indexOf(file) !== -1) {
                    return true;
                }
            }
            
            // Check for REST API endpoints (unless specifically allowed)
            if (window.location.pathname.indexOf('/wp-json/') !== -1) {
                return true;
            }
            
            return false;
        }
    }
    
    // Initialize when DOM is ready
    document.addEventListener('DOMContentLoaded', function() {
        // Only initialize on frontend pages
        if (typeof PreparingPets.Core.Identity.Manager === 'undefined') {
            const manager = new Manager();
            
            // Only initialize if not on admin page
            if (!manager._isAdminPage()) {
                PreparingPets.Core.Identity.Manager = manager;
                
                // Dispatch initialization event
                document.dispatchEvent(new CustomEvent('PreparingPets.Core.Identity:Initialized', {
                    detail: { className: 'Manager' }
                }));
                
                if (window.PreparingPetsConfig?.debug) {
                    console.log('PreparingPets Core Identity: Manager initialized');
                }
            }
        }
    });
})();
