<?php
/**
 * AI Content Signals - Admin Settings Page
 * Handles the plugin settings interface in the WordPress admin area.
 * @package AIContentSignals
 * @since 1.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Add settings page to WordPress admin menu
 */
function ayudawp_acs_add_admin_menu() {
    add_options_page(
        __('AI Content Signals', 'ai-content-signals'),
        __('AI Content Signals', 'ai-content-signals'),
        'manage_options',
        'ai-content-signals',
        'ayudawp_acs_settings_page'
    );
}
add_action('admin_menu', 'ayudawp_acs_add_admin_menu');

/**
 * Register plugin settings
 */
function ayudawp_acs_settings_init() {
    register_setting('ayudawp_acs', 'ayudawp_acs_settings', array(
        'sanitize_callback' => 'ayudawp_acs_sanitize_settings'
    ));
}
add_action('admin_init', 'ayudawp_acs_settings_init');

/**
 * Sanitize settings callback
 */
function ayudawp_acs_sanitize_settings($input) {
    if (!is_array($input)) {
        return array();
    }
    
    // Get current settings to preserve values for fields not in the input
    $current_settings = get_option('ayudawp_acs_settings', array());
    
    $sanitized = array(
        'global_search' => isset($input['global_search']) ? sanitize_text_field($input['global_search']) : (isset($current_settings['global_search']) ? $current_settings['global_search'] : 'yes'),
        'global_ai_input' => isset($input['global_ai_input']) ? sanitize_text_field($input['global_ai_input']) : (isset($current_settings['global_ai_input']) ? $current_settings['global_ai_input'] : 'yes'),
        'global_ai_train' => isset($input['global_ai_train']) ? sanitize_text_field($input['global_ai_train']) : (isset($current_settings['global_ai_train']) ? $current_settings['global_ai_train'] : 'yes'),
        'include_legal_text' => isset($input['include_legal_text']) ? 'yes' : 'no',
        'create_physical_robots' => isset($input['create_physical_robots']) ? 'yes' : 'no',
        'bot_settings' => array(),
        'custom_bots' => array()
    );
    
    // Sanitize bot settings
    if (isset($input['bot_settings']) && is_array($input['bot_settings'])) {
        foreach ($input['bot_settings'] as $bot => $bot_data) {
            $sanitized['bot_settings'][sanitize_text_field($bot)] = array(
                'search' => isset($bot_data['search']) ? sanitize_text_field($bot_data['search']) : '',
                'ai_input' => isset($bot_data['ai_input']) ? sanitize_text_field($bot_data['ai_input']) : '',
                'ai_train' => isset($bot_data['ai_train']) ? sanitize_text_field($bot_data['ai_train']) : ''
            );
        }
    }
    
    // Sanitize custom bots
    if (isset($input['custom_bots']) && is_array($input['custom_bots'])) {
        foreach ($input['custom_bots'] as $bot) {
            if (!empty($bot['name'])) {
                $sanitized['custom_bots'][] = array(
                    'name' => sanitize_text_field($bot['name']),
                    'search' => isset($bot['search']) ? sanitize_text_field($bot['search']) : '',
                    'ai_input' => isset($bot['ai_input']) ? sanitize_text_field($bot['ai_input']) : '',
                    'ai_train' => isset($bot['ai_train']) ? sanitize_text_field($bot['ai_train']) : ''
                );
            }
        }
    }
    
    return $sanitized;
}

/**
 * Enqueue admin styles and scripts
 */
function ayudawp_acs_admin_assets($hook) {
    if ($hook !== 'settings_page_ai-content-signals') {
        return;
    }
    
    // Enqueue CSS
    wp_enqueue_style(
        'ayudawp-acs-admin',
        AYUDAWP_ACS_PLUGIN_URL . 'assets/admin.css',
        array(),
        AYUDAWP_ACS_VERSION
    );
    
    // Enqueue JavaScript
    wp_enqueue_script(
        'ayudawp-acs-admin',
        AYUDAWP_ACS_PLUGIN_URL . 'assets/admin.js',
        array('jquery'),
        AYUDAWP_ACS_VERSION,
        true
    );
    
    // Pass translations to JavaScript
    wp_localize_script(
        'ayudawp-acs-admin',
        'ayudawpAcsL10n',
        array(
            'botUserAgentPlaceholder' => __('Bot User-Agent (e.g., NewAIBot)', 'ai-content-signals'),
            'searchGlobal' => __('Search: Global', 'ai-content-signals'),
            'searchYes' => __('Search: Yes', 'ai-content-signals'),
            'searchNo' => __('Search: No', 'ai-content-signals'),
            'aiInputGlobal' => __('AI Input: Global', 'ai-content-signals'),
            'aiInputYes' => __('AI Input: Yes', 'ai-content-signals'),
            'aiInputNo' => __('AI Input: No', 'ai-content-signals'),
            'aiTrainGlobal' => __('AI Train: Global', 'ai-content-signals'),
            'aiTrainYes' => __('AI Train: Yes', 'ai-content-signals'),
            'aiTrainNo' => __('AI Train: No', 'ai-content-signals'),
            'remove' => __('Remove', 'ai-content-signals')
        )
    );
}
add_action('admin_enqueue_scripts', 'ayudawp_acs_admin_assets');

/**
 * Get predefined list of common AI bots
 */
function ayudawp_acs_get_predefined_bots() {
    return array(
        'GPTBot' => 'OpenAI GPTBot',
        'ChatGPT-User' => 'ChatGPT User Agent',
        'ClaudeBot' => 'Anthropic ClaudeBot',
        'Claude-Web' => 'Claude Web Crawler',
        'anthropic-ai' => 'Anthropic AI',
        'PerplexityBot' => 'Perplexity Bot',
        'Google-Extended' => 'Google Extended (Bard/Gemini)',
        'GoogleOther' => 'Google Other Bots',
        'CCBot' => 'Common Crawl Bot',
        'cohere-ai' => 'Cohere AI',
        'Bytespider' => 'ByteDance (TikTok)',
        'Applebot-Extended' => 'Apple Extended',
        'FacebookBot' => 'Meta/Facebook Bot',
        'Diffbot' => 'Diffbot',
        'ImagesiftBot' => 'ImagesiftBot',
        'Omgilibot' => 'Omgili Bot',
        'YouBot' => 'You.com Bot'
    );
}

/**
 * Check if file system is accessible
 */
function ayudawp_acs_check_filesystem() {
    global $wp_filesystem;
    
    if (empty($wp_filesystem)) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
        WP_Filesystem();
    }
    
    return !empty($wp_filesystem);
}

/**
 * Display admin notices about robots.txt status
 */
function ayudawp_acs_admin_notices() {
    $screen = get_current_screen();
    if (!$screen || $screen->id !== 'settings_page_ai-content-signals') {
        return;
    }

    if (!ayudawp_acs_check_filesystem()) {
        return;
    }
    
    global $wp_filesystem;
    $robots_file = ABSPATH . 'robots.txt';
    $has_physical = $wp_filesystem->exists($robots_file);
    $robots_url = $has_physical ? home_url('/robots.txt') : home_url('/?robots=1');

    // Always show status notice
    if ($has_physical) {
        $is_readable = $wp_filesystem->is_readable($robots_file);
        $is_writable = $wp_filesystem->is_writable($robots_file);
        
        if ($is_readable && $is_writable) {
            echo '<div class="notice notice-success"><p>';
            echo '<strong>' . esc_html__('Physical robots.txt detected:', 'ai-content-signals') . '</strong> ';
            echo esc_html__('File is readable and writable. Content Signals will be appended to your existing robots.txt file.', 'ai-content-signals');
            echo ' ' . esc_html__('If you uninstall the plugin, the file will remain but Content Signals lines will be automatically removed.', 'ai-content-signals');
            echo ' <a href="' . esc_url($robots_url) . '" target="_blank">' . esc_html__('View robots.txt', 'ai-content-signals') . ' &nearr;</a>';
            echo '</p></div>';
        } else {
            echo '<div class="notice notice-error"><p>';
            echo '<strong>' . esc_html__('Warning - Cannot write to robots.txt!', 'ai-content-signals') . '</strong><br>';
            
            if (!$is_readable && !$is_writable) {
                echo esc_html__('Physical robots.txt exists but is NOT readable or writable. Content Signals cannot be applied to the file.', 'ai-content-signals');
                echo '<br>' . esc_html__('Please change file permissions to 644 before configuring settings.', 'ai-content-signals');
            } elseif (!$is_readable) {
                echo esc_html__('Physical robots.txt exists but is NOT readable. Content Signals cannot read the file.', 'ai-content-signals');
                echo '<br>' . esc_html__('Please change file permissions to 644 before configuring settings.', 'ai-content-signals');
            } else {
                echo esc_html__('Physical robots.txt exists but is NOT writable. Content Signals cannot be written to the file.', 'ai-content-signals');
                echo '<br>' . esc_html__('Please change file permissions to 644 before configuring settings.', 'ai-content-signals');
            }
            
            echo ' <a href="' . esc_url($robots_url) . '" target="_blank">' . esc_html__('View robots.txt', 'ai-content-signals') . ' &nearr;</a>';
            echo '</p></div>';
        }
    } else {
        $settings = get_option('ayudawp_acs_settings', array());
        $create_enabled = isset($settings['create_physical_robots']) && $settings['create_physical_robots'] === 'yes';
        
        if ($create_enabled && $wp_filesystem->is_writable(ABSPATH)) {
            echo '<div class="notice notice-warning"><p>';
            echo '<strong>' . esc_html__('Physical robots.txt will be created:', 'ai-content-signals') . '</strong> ';
            echo esc_html__('You have enabled the option to create a physical robots.txt. It will be created with basic WordPress rules when you save settings.', 'ai-content-signals');
            echo ' <a href="' . esc_url($robots_url) . '" target="_blank">' . esc_html__('View current virtual robots.txt', 'ai-content-signals') . ' &nearr;</a>';
            echo '</p></div>';
        } elseif ($create_enabled && !$wp_filesystem->is_writable(ABSPATH)) {
            echo '<div class="notice notice-error"><p>';
            echo '<strong>' . esc_html__('Cannot create robots.txt:', 'ai-content-signals') . '</strong> ';
            echo esc_html__('The root directory is not writable. Please check directory permissions or contact your hosting provider.', 'ai-content-signals');
            echo '</p></div>';
        } else {
            echo '<div class="notice notice-info"><p>';
            echo '<strong>' . esc_html__('Virtual robots.txt mode:', 'ai-content-signals') . '</strong> ';
            echo esc_html__('No physical robots.txt detected. Content Signals are being added to the WordPress virtual robots.txt. You can enable the option below to create a physical file with basic rules.', 'ai-content-signals');
            echo ' <a href="' . esc_url($robots_url) . '" target="_blank">' . esc_html__('View virtual robots.txt', 'ai-content-signals') . ' &nearr;</a>';
            echo '</p></div>';
        }
    }
}
add_action('admin_notices', 'ayudawp_acs_admin_notices');

/**
 * Render settings page
 */
function ayudawp_acs_settings_page() {
    if (!current_user_can('manage_options')) {
        return;
    }

    $settings = get_option('ayudawp_acs_settings', array());
    $predefined_bots = ayudawp_acs_get_predefined_bots();
    
    ?>
    <div class="wrap ayudawp-acs-settings">
        <h1><?php echo esc_html__('AI Content Signals Settings', 'ai-content-signals'); ?></h1>
        <p><?php echo esc_html__('Configure how AI crawlers can use your content by setting Content Signals in your robots.txt file.', 'ai-content-signals'); ?></p>

        <form method="post" action="options.php">
            <?php settings_fields('ayudawp_acs'); ?>

            <!-- Global Settings -->
            <h2><?php echo esc_html__('Global default settings', 'ai-content-signals'); ?></h2>
            <p class="description"><?php echo esc_html__('Default permissions for all AI bots and crawlers (User-Agent: *). You can override these settings for specific bots below.', 'ai-content-signals'); ?></p>
            
            <table class="form-table">
                <tr>
                    <th scope="row"><?php echo esc_html__('Search', 'ai-content-signals'); ?></th>
                    <td>
                        <select name="ayudawp_acs_settings[global_search]">
                            <option value="yes" <?php selected(isset($settings['global_search']) ? $settings['global_search'] : 'yes', 'yes'); ?>><?php echo esc_html__('Yes - Allow search indexing', 'ai-content-signals'); ?></option>
                            <option value="no" <?php selected(isset($settings['global_search']) ? $settings['global_search'] : 'yes', 'no'); ?>><?php echo esc_html__('No - Block search indexing', 'ai-content-signals'); ?></option>
                            <option value="" <?php selected(isset($settings['global_search']) ? $settings['global_search'] : 'yes', ''); ?>><?php echo esc_html__('Not specified', 'ai-content-signals'); ?></option>
                        </select>
                        <p class="description"><?php echo esc_html__('Building search index and providing search results with links and short excerpts.', 'ai-content-signals'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php echo esc_html__('AI Input', 'ai-content-signals'); ?></th>
                    <td>
                        <select name="ayudawp_acs_settings[global_ai_input]">
                            <option value="yes" <?php selected(isset($settings['global_ai_input']) ? $settings['global_ai_input'] : 'yes', 'yes'); ?>><?php echo esc_html__('Yes - Allow AI input', 'ai-content-signals'); ?></option>
                            <option value="no" <?php selected(isset($settings['global_ai_input']) ? $settings['global_ai_input'] : 'yes', 'no'); ?>><?php echo esc_html__('No - Block AI input', 'ai-content-signals'); ?></option>
                            <option value="" <?php selected(isset($settings['global_ai_input']) ? $settings['global_ai_input'] : 'yes', ''); ?>><?php echo esc_html__('Not specified', 'ai-content-signals'); ?></option>
                        </select>
                        <p class="description"><?php echo esc_html__('Using content for real-time AI responses (RAG, grounding, AI Overviews).', 'ai-content-signals'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php echo esc_html__('AI Train', 'ai-content-signals'); ?></th>
                    <td>
                        <select name="ayudawp_acs_settings[global_ai_train]">
                            <option value="yes" <?php selected(isset($settings['global_ai_train']) ? $settings['global_ai_train'] : 'yes', 'yes'); ?>><?php echo esc_html__('Yes - Allow AI training', 'ai-content-signals'); ?></option>
                            <option value="no" <?php selected(isset($settings['global_ai_train']) ? $settings['global_ai_train'] : 'yes', 'no'); ?>><?php echo esc_html__('No - Block AI training', 'ai-content-signals'); ?></option>
                            <option value="" <?php selected(isset($settings['global_ai_train']) ? $settings['global_ai_train'] : 'yes', ''); ?>><?php echo esc_html__('Not specified', 'ai-content-signals'); ?></option>
                        </select>
                        <p class="description"><?php echo esc_html__('Training or fine-tuning AI models with your content.', 'ai-content-signals'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php echo esc_html__('Legal text', 'ai-content-signals'); ?></th>
                    <td>
                        <label>
                            <input type="checkbox" name="ayudawp_acs_settings[include_legal_text]" value="yes" <?php checked(isset($settings['include_legal_text']) ? $settings['include_legal_text'] : 'yes', 'yes'); ?>>
                            <?php echo esc_html__('Include Content Signals Policy legal text and explanations', 'ai-content-signals'); ?>
                        </label>
                        <p class="description"><?php echo esc_html__('Adds the full policy text with EU Directive reference and signal definitions.', 'ai-content-signals'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php echo esc_html__('Create physical robots.txt', 'ai-content-signals'); ?></th>
                    <td>
                        <label>
                            <input type="checkbox" name="ayudawp_acs_settings[create_physical_robots]" value="yes" <?php checked(isset($settings['create_physical_robots']) ? $settings['create_physical_robots'] : 'no', 'yes'); ?>>
                            <?php echo esc_html__('Create physical robots.txt file if it doesn\'t exist', 'ai-content-signals'); ?>
                        </label>
                        <p class="description"><?php echo esc_html__('This will create a basic robots.txt file with WordPress default rules plus Content Signals. Only works if the root directory is writable.', 'ai-content-signals'); ?></p>
                    </td>
                </tr>                
            </table>

            <!-- Individual Bot Settings -->
            <h2><?php echo esc_html__('Individual bot settings', 'ai-content-signals'); ?></h2>
            <p class="description"><?php echo esc_html__('Configure specific permissions for each AI bot. Select "Use global" to inherit the default settings above.', 'ai-content-signals'); ?></p>

            <table class="widefat ayudawp-acs-bots-table">
                <thead>
                    <tr>
                        <th><?php echo esc_html__('Bot name', 'ai-content-signals'); ?></th>
                        <th><?php echo esc_html__('Search', 'ai-content-signals'); ?></th>
                        <th><?php echo esc_html__('AI Input', 'ai-content-signals'); ?></th>
                        <th><?php echo esc_html__('AI Train', 'ai-content-signals'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($predefined_bots as $bot_key => $bot_name): 
                        $bot_settings = isset($settings['bot_settings'][$bot_key]) ? $settings['bot_settings'][$bot_key] : array();
                    ?>
                    <tr>
                        <td><strong><?php echo esc_html($bot_name); ?></strong><br><code><?php echo esc_html($bot_key); ?></code></td>
                        <td>
                            <select name="ayudawp_acs_settings[bot_settings][<?php echo esc_attr($bot_key); ?>][search]">
                                <option value="" <?php selected(isset($bot_settings['search']) ? $bot_settings['search'] : '', ''); ?>><?php echo esc_html__('Use global', 'ai-content-signals'); ?></option>
                                <option value="yes" <?php selected(isset($bot_settings['search']) ? $bot_settings['search'] : '', 'yes'); ?>><?php echo esc_html__('Yes', 'ai-content-signals'); ?></option>
                                <option value="no" <?php selected(isset($bot_settings['search']) ? $bot_settings['search'] : '', 'no'); ?>><?php echo esc_html__('No', 'ai-content-signals'); ?></option>
                            </select>
                        </td>
                        <td>
                            <select name="ayudawp_acs_settings[bot_settings][<?php echo esc_attr($bot_key); ?>][ai_input]">
                                <option value="" <?php selected(isset($bot_settings['ai_input']) ? $bot_settings['ai_input'] : '', ''); ?>><?php echo esc_html__('Use global', 'ai-content-signals'); ?></option>
                                <option value="yes" <?php selected(isset($bot_settings['ai_input']) ? $bot_settings['ai_input'] : '', 'yes'); ?>><?php echo esc_html__('Yes', 'ai-content-signals'); ?></option>
                                <option value="no" <?php selected(isset($bot_settings['ai_input']) ? $bot_settings['ai_input'] : '', 'no'); ?>><?php echo esc_html__('No', 'ai-content-signals'); ?></option>
                            </select>
                        </td>
                        <td>
                            <select name="ayudawp_acs_settings[bot_settings][<?php echo esc_attr($bot_key); ?>][ai_train]">
                                <option value="" <?php selected(isset($bot_settings['ai_train']) ? $bot_settings['ai_train'] : '', ''); ?>><?php echo esc_html__('Use global', 'ai-content-signals'); ?></option>
                                <option value="yes" <?php selected(isset($bot_settings['ai_train']) ? $bot_settings['ai_train'] : '', 'yes'); ?>><?php echo esc_html__('Yes', 'ai-content-signals'); ?></option>
                                <option value="no" <?php selected(isset($bot_settings['ai_train']) ? $bot_settings['ai_train'] : '', 'no'); ?>><?php echo esc_html__('No', 'ai-content-signals'); ?></option>
                            </select>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <!-- Custom Bots Section -->
            <h3><?php echo esc_html__('Custom bots', 'ai-content-signals'); ?></h3>
            <p class="description"><?php echo esc_html__('Add custom User-Agent strings for bots not in the predefined list.', 'ai-content-signals'); ?></p>
            
            <div id="ayudawp-acs-custom-bots">
                <?php 
                $custom_bots = isset($settings['custom_bots']) ? $settings['custom_bots'] : array();
                if (!empty($custom_bots)):
                    foreach ($custom_bots as $index => $bot):
                ?>
                <div class="ayudawp-acs-custom-bot-row">
                    <input type="text" name="ayudawp_acs_settings[custom_bots][<?php echo esc_attr($index); ?>][name]" 
                           value="<?php echo esc_attr(isset($bot['name']) ? $bot['name'] : ''); ?>" 
                           placeholder="<?php echo esc_attr__('Bot User-Agent (e.g., NewAIBot)', 'ai-content-signals'); ?>">
                    
                    <select name="ayudawp_acs_settings[custom_bots][<?php echo esc_attr($index); ?>][search]">
                        <option value="" <?php selected(isset($bot['search']) ? $bot['search'] : '', ''); ?>><?php echo esc_html__('Search: Global', 'ai-content-signals'); ?></option>
                        <option value="yes" <?php selected(isset($bot['search']) ? $bot['search'] : '', 'yes'); ?>><?php echo esc_html__('Search: Yes', 'ai-content-signals'); ?></option>
                        <option value="no" <?php selected(isset($bot['search']) ? $bot['search'] : '', 'no'); ?>><?php echo esc_html__('Search: No', 'ai-content-signals'); ?></option>
                    </select>
                    
                    <select name="ayudawp_acs_settings[custom_bots][<?php echo esc_attr($index); ?>][ai_input]">
                        <option value="" <?php selected(isset($bot['ai_input']) ? $bot['ai_input'] : '', ''); ?>><?php echo esc_html__('AI Input: Global', 'ai-content-signals'); ?></option>
                        <option value="yes" <?php selected(isset($bot['ai_input']) ? $bot['ai_input'] : '', 'yes'); ?>><?php echo esc_html__('AI Input: Yes', 'ai-content-signals'); ?></option>
                        <option value="no" <?php selected(isset($bot['ai_input']) ? $bot['ai_input'] : '', 'no'); ?>><?php echo esc_html__('AI Input: No', 'ai-content-signals'); ?></option>
                    </select>
                    
                    <select name="ayudawp_acs_settings[custom_bots][<?php echo esc_attr($index); ?>][ai_train]">
                        <option value="" <?php selected(isset($bot['ai_train']) ? $bot['ai_train'] : '', ''); ?>><?php echo esc_html__('AI Train: Global', 'ai-content-signals'); ?></option>
                        <option value="yes" <?php selected(isset($bot['ai_train']) ? $bot['ai_train'] : '', 'yes'); ?>><?php echo esc_html__('AI Train: Yes', 'ai-content-signals'); ?></option>
                        <option value="no" <?php selected(isset($bot['ai_train']) ? $bot['ai_train'] : '', 'no'); ?>><?php echo esc_html__('AI Train: No', 'ai-content-signals'); ?></option>
                    </select>
                    
                    <button type="button" class="button ayudawp-acs-remove-bot"><?php echo esc_html__('Remove', 'ai-content-signals'); ?></button>
                </div>
                <?php 
                    endforeach;
                endif; 
                ?>
            </div>
            
            <button type="button" id="ayudawp-acs-add-bot" class="button"><?php echo esc_html__('Add custom bot', 'ai-content-signals'); ?></button>
            
            <p class="description" style="margin-top: 10px;">
                <strong><?php echo esc_html__('Important:', 'ai-content-signals'); ?></strong> 
                <?php echo esc_html__('After adding custom bots, you must save the settings for them to be added to your robots.txt file.', 'ai-content-signals'); ?>
            </p>

            <?php submit_button(); ?>
        </form>

        <!-- Content Signals Preview Section -->
        <h2><?php echo esc_html__('Content Signals Preview', 'ai-content-signals'); ?></h2>
        <p class="description"><?php echo esc_html__('Preview of the Content Signals code that will be added to your robots.txt file.', 'ai-content-signals'); ?></p>
        
        <textarea readonly rows="20" class="large-text code"><?php echo esc_textarea(ayudawp_acs_generate_preview()); ?></textarea>
        
        <!-- Promotional Box -->
        <div class="ayudawp-acs-promo-box">
            <div class="ayudawp-acs-promo-content">
                <div class="ayudawp-acs-promo-text">
                    <h3><?php echo esc_html__('Need WordPress maintenance?', 'ai-content-signals'); ?></h3>
                    <p><?php echo esc_html__('Keep your WordPress site secure, fast, and up-to-date with our professional maintenance service. We handle updates, backups, security, and performance optimization.', 'ai-content-signals'); ?></p>
                </div>
                <div class="ayudawp-acs-promo-cta">
                    <a href="https://mantenimiento.ayudawp.com/" target="_blank" class="button button-primary button-hero">
                        <?php echo esc_html__('Discover our maintenance plans', 'ai-content-signals'); ?> &rarr;
                    </a>
                </div>
            </div>
        </div>        
    </div>
    <?php
}

/**
 * Generate preview of robots.txt content
 */
function ayudawp_acs_generate_preview() {
    return ayudawp_acs_generate_content_signals();
}