<?php
/**
 * Plugin Name: Edgelin Cache Manager
 * Plugin URI: https://edgelin.com
 * Description: Manage Edgelin cache directly from WordPress - view stats and flush cache automatically on content updates.
 * Version: 1.0.0
 * Author: Edgelin
 * Author URI: https://edgelin.com
 * License: GPL v2 or later
 */

if (!defined('ABSPATH')) exit;

class Edgelin_Cache_Manager {
    
    private $option_name = 'edgelin_settings';
    
    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'register_settings'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_styles'));
        add_action('wp_ajax_edgelin_flush_cache', array($this, 'ajax_flush_cache'));
        add_action('wp_ajax_edgelin_get_stats', array($this, 'ajax_get_stats'));
        
        // Auto-flush hooks
        if ($this->get_option('auto_flush')) {
            add_action('save_post', array($this, 'auto_flush_on_save'), 10, 2);
        }
    }
    
    public function add_admin_menu() {
        add_menu_page(
            'Edgelin Cache',
            'Edgelin Cache',
            'manage_options',
            'edgelin-cache',
            array($this, 'render_admin_page'),
            'dashicons-performance',
            80
        );
    }
    
    public function register_settings() {
        register_setting('edgelin_settings_group', $this->option_name);
    }
    
    public function enqueue_styles($hook) {
        if ($hook !== 'toplevel_page_edgelin-cache') return;
        
        wp_add_inline_style('wp-admin', '
            .edgelin-container {
                max-width: 1200px;
                margin: 20px 0;
            }
            
            .edgelin-card {
                background: #fff;
                border: 1px solid #e2e8f0;
                border-radius: 8px;
                padding: 24px;
                margin-bottom: 20px;
                box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
            }
            
            .edgelin-header {
                display: flex;
                align-items: center;
                gap: 12px;
                margin-bottom: 24px;
            }
            
            .edgelin-logo {
                width: 40px;
                height: 40px;
                background: #0369a1;
                border-radius: 6px;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            
            .edgelin-logo svg {
                width: 24px;
                height: 24px;
                stroke: white;
                fill: none;
            }
            
            .edgelin-title {
                font-size: 24px;
                font-weight: 600;
                color: #0f172a;
                margin: 0;
            }
            
            .edgelin-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
                gap: 16px;
                margin-bottom: 24px;
            }
            
            .edgelin-stat {
                background: #f8fafc;
                border: 1px solid #e2e8f0;
                border-radius: 8px;
                padding: 20px;
            }
            
            .edgelin-stat-label {
                font-size: 12px;
                font-weight: 600;
                color: #64748b;
                text-transform: uppercase;
                letter-spacing: 0.5px;
                margin-bottom: 8px;
            }
            
            .edgelin-stat-value {
                font-size: 32px;
                font-weight: 700;
                color: #0369a1;
                margin: 0;
            }
            
            .edgelin-stat-description {
                font-size: 13px;
                color: #64748b;
                margin-top: 4px;
            }
            
            .edgelin-button {
                background: #0369a1;
                color: white;
                border: none;
                padding: 12px 24px;
                border-radius: 6px;
                font-weight: 600;
                cursor: pointer;
                transition: background 0.2s;
                font-size: 14px;
            }
            
            .edgelin-button:hover {
                background: #075985;
            }
            
            .edgelin-button:disabled {
                background: #94a3b8;
                cursor: not-allowed;
            }
            
            .edgelin-button-secondary {
                background: white;
                color: #0369a1;
                border: 2px solid #0369a1;
            }
            
            .edgelin-button-secondary:hover {
                background: #f0f9ff;
            }
            
            .edgelin-form-group {
                margin-bottom: 20px;
            }
            
            .edgelin-label {
                display: block;
                font-weight: 600;
                color: #0f172a;
                margin-bottom: 8px;
                font-size: 14px;
            }
            
            .edgelin-input {
                width: 100%;
                max-width: 500px;
                padding: 10px 12px;
                border: 1px solid #cbd5e1;
                border-radius: 6px;
                font-size: 14px;
                transition: border-color 0.2s;
            }
            
            .edgelin-input:focus {
                outline: none;
                border-color: #0369a1;
                box-shadow: 0 0 0 3px rgba(3, 105, 161, 0.1);
            }
            
            .edgelin-checkbox {
                display: flex;
                align-items: center;
                gap: 8px;
            }
            
            .edgelin-checkbox input[type="checkbox"] {
                width: 18px;
                height: 18px;
                cursor: pointer;
            }
            
            .edgelin-notice {
                padding: 12px 16px;
                border-radius: 6px;
                margin-bottom: 20px;
                font-size: 14px;
            }
            
            .edgelin-notice-success {
                background: #d1fae5;
                color: #065f46;
                border-left: 4px solid #10b981;
            }
            
            .edgelin-notice-error {
                background: #fee2e2;
                color: #991b1b;
                border-left: 4px solid #ef4444;
            }
            
            .edgelin-notice-info {
                background: #dbeafe;
                color: #1e40af;
                border-left: 4px solid #3b82f6;
            }
            
            .edgelin-status-badge {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                background: #d1fae5;
                color: #065f46;
                padding: 6px 12px;
                border-radius: 6px;
                font-size: 12px;
                font-weight: 600;
                border: 1px solid #6ee7b7;
            }
            
            .edgelin-status-dot {
                width: 8px;
                height: 8px;
                background: #10b981;
                border-radius: 50%;
            }
            
            .edgelin-loading {
                display: inline-block;
                width: 16px;
                height: 16px;
                border: 2px solid #e2e8f0;
                border-top-color: #0369a1;
                border-radius: 50%;
                animation: spin 0.6s linear infinite;
            }
            
            @keyframes spin {
                to { transform: rotate(360deg); }
            }
            
            .edgelin-help-text {
                font-size: 13px;
                color: #64748b;
                margin-top: 6px;
            }
        ');
    }
    
    private function get_option($key, $default = '') {
        $options = get_option($this->option_name, array());
        return isset($options[$key]) ? $options[$key] : $default;
    }
    
    private function make_request($endpoint) {
        $api_key = $this->get_option('api_key');
        if (empty($api_key)) {
            return array('error' => 'API key not configured');
        }
        
        $domain = parse_url(home_url(), PHP_URL_HOST);
        $url = 'https://' . $domain . $endpoint;
        
        if (strpos($endpoint, '?') !== false) {
            $url .= '&key=' . $api_key;
        } else {
            $url .= '?key=' . $api_key;
        }
        
        $response = wp_remote_get($url, array('timeout' => 10));
        
        if (is_wp_error($response)) {
            return array('error' => $response->get_error_message());
        }
        
        $body = wp_remote_retrieve_body($response);
        return json_decode($body, true);
    }
    
    private function verify_api_key($api_key) {
        $domain = parse_url(home_url(), PHP_URL_HOST);
        $url = 'https://' . $domain . '/.cache/stats?key=' . $api_key;
        
        $response = wp_remote_get($url, array('timeout' => 10));
        
        if (is_wp_error($response)) {
            return array(
                'valid' => false,
                'error' => 'Connection failed: ' . $response->get_error_message()
            );
        }
        
        $status_code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        // Check if response is valid JSON and has expected fields
        if ($status_code === 200 && $data && isset($data['status'])) {
            return array('valid' => true);
        }
        
        // Provide specific error messages
        if ($status_code === 401 || $status_code === 403) {
            return array(
                'valid' => false,
                'error' => 'Authentication failed. Please check your API key.'
            );
        }
        
        if ($status_code === 404) {
            return array(
                'valid' => false,
                'error' => 'Endpoint not found. Ensure Edgelin is configured for this domain.'
            );
        }
        
        return array(
            'valid' => false,
            'error' => 'Invalid response from server (HTTP ' . $status_code . ')'
        );
    }
    
    public function ajax_flush_cache() {
        check_ajax_referer('edgelin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }
        
        $result = $this->make_request('/.cache/flush');
        
        if (isset($result['error'])) {
            wp_send_json_error($result['error']);
        }
        
        wp_send_json_success($result);
    }
    
    public function ajax_get_stats() {
        check_ajax_referer('edgelin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }
        
        $result = $this->make_request('/.cache/stats');
        
        if (isset($result['error'])) {
            wp_send_json_error($result['error']);
        }
        
        wp_send_json_success($result);
    }
    
    public function auto_flush_on_save($post_id, $post) {
        if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) {
            return;
        }
        
        if (!in_array($post->post_status, array('publish', 'future'))) {
            return;
        }
        
        if (!in_array($post->post_type, array('post', 'page'))) {
            return;
        }
        
        $this->make_request('/.cache/flush');
    }
    
    public function render_admin_page() {
        if (isset($_POST['submit']) && check_admin_referer('edgelin_settings')) {
            $new_api_key = sanitize_text_field($_POST['api_key']);
            $auto_flush = isset($_POST['auto_flush']) ? 1 : 0;
            
            // Verify API key if provided
            if (!empty($new_api_key)) {
                $verification = $this->verify_api_key($new_api_key);
                
                if ($verification['valid']) {
                    $options = array(
                        'api_key' => $new_api_key,
                        'auto_flush' => $auto_flush
                    );
                    update_option($this->option_name, $options);
                    echo '<div class="edgelin-notice edgelin-notice-success">Settings saved successfully! API key verified and working.</div>';
                } else {
                    echo '<div class="edgelin-notice edgelin-notice-error">Invalid API key: ' . esc_html($verification['error']) . '</div>';
                }
            } else {
                // Allow saving empty API key (user might want to disable it)
                $options = array(
                    'api_key' => '',
                    'auto_flush' => $auto_flush
                );
                update_option($this->option_name, $options);
                echo '<div class="edgelin-notice edgelin-notice-info">Settings saved. Note: API key is empty.</div>';
            }
        }
        
        $api_key = $this->get_option('api_key');
        $auto_flush = $this->get_option('auto_flush');
        
        ?>
        <div class="wrap edgelin-container">
            <div class="edgelin-header">
                <div class="edgelin-logo">
                    <svg viewBox="0 0 24 24">
                        <path d="M6 8L12 4L18 8V16L12 20L6 16V8Z" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M6 8L12 12L18 8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M12 12V20" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </div>
                <h1 class="edgelin-title">Edgelin Cache Manager</h1>
            </div>
            
            <?php if (!empty($api_key)): ?>
            <div class="edgelin-card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h2 style="margin: 0;">Performance Monitor</h2>
                    <div id="edgelin-status"></div>
                </div>
                
                <div class="edgelin-grid" id="edgelin-stats">
                    <div class="edgelin-stat">
                        <div class="edgelin-stat-label">Status</div>
                        <p class="edgelin-stat-value" id="stat-status">—</p>
                    </div>
                    <div class="edgelin-stat">
                        <div class="edgelin-stat-label">Cache Hit Rate</div>
                        <p class="edgelin-stat-value" id="stat-hit-rate">—</p>
                        <p class="edgelin-stat-description">Requests served from cache</p>
                    </div>
                    <div class="edgelin-stat">
                        <div class="edgelin-stat-label">Total Hits</div>
                        <p class="edgelin-stat-value" id="stat-hits">—</p>
                        <p class="edgelin-stat-description">Successful cache retrievals</p>
                    </div>
                    <div class="edgelin-stat">
                        <div class="edgelin-stat-label">Cache Misses</div>
                        <p class="edgelin-stat-value" id="stat-misses">—</p>
                        <p class="edgelin-stat-description">Requests forwarded to origin</p>
                    </div>
                    <div class="edgelin-stat">
                        <div class="edgelin-stat-label">RAM Cache</div>
                        <p class="edgelin-stat-value" id="stat-ram">—</p>
                        <p class="edgelin-stat-description">Entries in memory</p>
                    </div>
                    <div class="edgelin-stat">
                        <div class="edgelin-stat-label">Disk Cache</div>
                        <p class="edgelin-stat-value" id="stat-disk">—</p>
                        <p class="edgelin-stat-description">Entries on disk</p>
                    </div>
                </div>
                
                <div style="display: flex; gap: 12px; margin-top: 20px;">
                    <button type="button" class="edgelin-button" id="refresh-stats">
                        <span id="refresh-text">Refresh Statistics</span>
                    </button>
                    <button type="button" class="edgelin-button edgelin-button-secondary" id="flush-cache">
                        <span id="flush-text">Flush All Cache</span>
                    </button>
                </div>
                
                <div id="flush-message" style="display: none; margin-top: 16px;"></div>
            </div>
            <?php endif; ?>
            
            <div class="edgelin-card">
                <h2>Settings</h2>
                
                <form method="post">
                    <?php wp_nonce_field('edgelin_settings'); ?>
                    
                    <div class="edgelin-form-group">
                        <label class="edgelin-label" for="api_key">API Key</label>
                        <input 
                            type="text" 
                            id="api_key" 
                            name="api_key" 
                            class="edgelin-input" 
                            value="<?php echo esc_attr($api_key); ?>"
                            placeholder="Enter your Edgelin API key"
                        >
                        <p class="edgelin-help-text">
                            Your API key can be found in your Edgelin dashboard. It's used to authenticate requests to your cache endpoints.
                        </p>
                    </div>
                    
                    <div class="edgelin-form-group">
                        <label class="edgelin-checkbox">
                            <input 
                                type="checkbox" 
                                name="auto_flush" 
                                value="1"
                                <?php checked($auto_flush, 1); ?>
                            >
                            <span>Automatically flush cache when publishing or updating posts and pages</span>
                        </label>
                        <p class="edgelin-help-text">
                            When enabled, the entire cache will be cleared whenever you publish or update any post or page to ensure visitors see the latest content.
                        </p>
                    </div>
                    
                    <button type="submit" name="submit" class="edgelin-button">Save Settings</button>
                </form>
            </div>
            
            <div class="edgelin-card">
                <h3 style="margin-top: 0;">About Edgelin</h3>
                <p>
                    Edgelin is an enterprise reverse proxy with intelligent two-tier caching that reduces server load by 90%, 
                    delivers sub-10ms response times, and scales effortlessly with HTTP/2 and automatic HTTPS.
                </p>
                <p>
                    <a href="https://edgelin.com" target="_blank" style="color: #0369a1; text-decoration: none; font-weight: 600;">
                        Learn more about Edgelin →
                    </a>
                </p>
            </div>
        </div>
        
        <script>
        jQuery(document).ready(function($) {
            const nonce = '<?php echo wp_create_nonce('edgelin_nonce'); ?>';
            
            function loadStats() {
                $('#refresh-stats').prop('disabled', true);
                $('#refresh-text').html('<span class="edgelin-loading"></span> Loading...');
                
                $.post(ajaxurl, {
                    action: 'edgelin_get_stats',
                    nonce: nonce
                }).done(function(response) {
                    if (response.success) {
                        const data = response.data;
                        $('#stat-status').text(data.status === 'ok' ? 'Online' : 'Offline');
                        $('#stat-hit-rate').text(data.hit_rate || '0%');
                        $('#stat-hits').text(data.hits || 0);
                        $('#stat-misses').text(data.misses || 0);
                        $('#stat-ram').text(data.ram_entries || 0);
                        $('#stat-disk').text(data.disk_entries || 0);
                        
                        $('#edgelin-status').html(
                            '<span class="edgelin-status-badge">' +
                            '<span class="edgelin-status-dot"></span>LIVE</span>'
                        );
                    } else {
                        alert('Error: ' + response.data);
                    }
                }).fail(function() {
                    alert('Failed to load statistics. Please check your API key and try again.');
                }).always(function() {
                    $('#refresh-stats').prop('disabled', false);
                    $('#refresh-text').text('Refresh Statistics');
                });
            }
            
            function flushCache() {
                if (!confirm('Are you sure you want to flush all cache? This will clear both RAM and disk cache.')) {
                    return;
                }
                
                $('#flush-cache').prop('disabled', true);
                $('#flush-text').html('<span class="edgelin-loading"></span> Flushing...');
                $('#flush-message').hide();
                
                $.post(ajaxurl, {
                    action: 'edgelin_flush_cache',
                    nonce: nonce
                }).done(function(response) {
                    if (response.success) {
                        $('#flush-message')
                            .removeClass('edgelin-notice-error')
                            .addClass('edgelin-notice edgelin-notice-success')
                            .html('Cache flushed successfully! Cleared ' + 
                                  (response.data.cleared_ram || 0) + ' RAM entries and ' +
                                  (response.data.cleared_disk || 'all') + ' disk entries.')
                            .slideDown();
                        loadStats();
                    } else {
                        $('#flush-message')
                            .removeClass('edgelin-notice-success')
                            .addClass('edgelin-notice edgelin-notice-error')
                            .text('Error: ' + response.data)
                            .slideDown();
                    }
                }).fail(function() {
                    $('#flush-message')
                        .removeClass('edgelin-notice-success')
                        .addClass('edgelin-notice edgelin-notice-error')
                        .text('Failed to flush cache. Please check your API key and try again.')
                        .slideDown();
                }).always(function() {
                    $('#flush-cache').prop('disabled', false);
                    $('#flush-text').text('Flush All Cache');
                });
            }
            
            $('#refresh-stats').on('click', loadStats);
            $('#flush-cache').on('click', flushCache);
            
            <?php if (!empty($api_key)): ?>
            loadStats();
            <?php endif; ?>
        });
        </script>
        <?php
    }
}

new Edgelin_Cache_Manager();
