<?php

if (!defined('ABSPATH')) exit;


require_once(plugin_dir_path(__FILE__) . '/includes/widgets-api.php');
require_once(plugin_dir_path(__FILE__) . '/includes/admin.php');
require_once(plugin_dir_path(__FILE__) . '/includes/widget.php');
require_once(plugin_dir_path(__FILE__) . '/includes/vc-element.php');

if (!class_exists('amrCountdownTimerPlugin')) {
    class amrCountdownTimerPlugin {
        private $name;
        private $slug;
        private $version;
        private $textDomain;
        private $editorSettings;
        private $scriptUrl;

        private $pluginFile;
        private $pluginSlug;

        private $widgetsApi;
        private $admin;
        private $widget;
        private $vcElement;

        private $isShortcodePresent = false;
        private $assetsEnqueued = false;
        private $styleEnqueuedEarly = false;

        public function __construct($config) {
            $this->name = isset($config['name']) ? $config['name'] : '';
            $this->slug = isset($config['slug']) ? $config['slug'] : 'amr-countdown-timer';
            $this->version = isset($config['version']) ? $config['version'] : '1.0.0';
            $this->textDomain = isset($config['text_domain']) ? $config['text_domain'] : 'amr-countdown-timer';
            $this->editorSettings = isset($config['editor_settings']) ? $config['editor_settings'] : array('tabs' => array(), 'properties' => array());

            $this->pluginFile = isset($config['plugin_file']) ? $config['plugin_file'] : __FILE__;
            $this->pluginSlug = isset($config['plugin_slug']) ? $config['plugin_slug'] : plugin_basename($this->pluginFile);

            $this->scriptUrl = plugins_url("assets/{$this->slug}.js", $this->pluginFile);

            $this->widgetsApi = new amrCountdownTimerWidgetsApi($this->slug, $this->pluginFile, $this->textDomain);
            $this->admin = new amrCountdownTimerPluginAdmin($config, $this->widgetsApi);
            $this->widget = new amrCountdownTimerWidget($config, $this->widgetsApi);
            $this->vcElement = new amrCountdownTimerVCElement($config, $this->widgetsApi);

            add_action('wp_enqueue_scripts', array($this, 'registerFrontAssets'));
            add_action('wp_footer', array($this, 'printAssets'));
            add_shortcode(str_replace('-', '_', $this->slug), array($this, 'addShortcode'));
            add_action('plugin_action_links_' . $this->pluginSlug, array($this, 'addPluginActionLinks'));
            add_action('widgets_init', array($this, 'registerWidget'));

            add_action('init', array($this, 'initBlock'));
            add_action('init', array($this, 'maybeUpgradeDatabase'));
            add_action('enqueue_block_editor_assets', array($this, 'enqueueBlockAssets'));
        }

        /**
         * Run the schema upgrade once per plugin version so new columns (like
         * `enabled`) exist on already-installed sites before any query uses them.
         */
        public function maybeUpgradeDatabase() {
            $option = $this->getOptionName('db_version');

            if (get_option($option) !== $this->version) {
                $this->widgetsApi->upgrade();
                update_option($option, $this->version);
            }
        }

        /**
         * Register front-end assets and enqueue them only when the countdown
         * shortcode/block/widget is actually present on the current page.
         */
        public function registerFrontAssets() {
            wp_register_script($this->slug, $this->checkUrlSertificate($this->scriptUrl), array(), $this->version, true);
            wp_register_style($this->slug, plugins_url("assets/{$this->slug}.css", $this->pluginFile), array(), $this->version);

            if ($this->shouldLoadAssets()) {
                $this->enqueueAssets(true);
            }
        }

        /**
         * Whether at least one countdown on the current page will actually render.
         *
         * Only inspects the current singular post/page content, and only returns
         * true when a shortcode is present AND (if it references a saved widget)
         * that widget is enabled. A shortcode without an `id` uses the built-in
         * defaults and is always considered enabled.
         *
         * @return bool
         */
        private function shouldLoadAssets() {
            if (!is_singular()) {
                return false;
            }

            $post = get_post();

            if (!$post instanceof WP_Post) {
                return false;
            }

            $tag = str_replace('-', '_', $this->slug);

            if (!has_shortcode($post->post_content, $tag)) {
                return false;
            }

            $ids = $this->getShortcodeWidgetIds($post->post_content, $tag);

            // Any shortcode without an id (0) uses defaults and is always enabled.
            if (empty($ids) || in_array(0, $ids, true)) {
                return true;
            }

            return $this->hasEnabledWidget($ids);
        }

        /**
         * Return the widget ids referenced by the shortcodes in the given content.
         * A missing `id` attribute is returned as 0.
         *
         * @param string $content
         * @param string $tag
         * @return int[]
         */
        private function getShortcodeWidgetIds($content, $tag) {
            $ids = array();
            $regex = get_shortcode_regex(array($tag));

            if (preg_match_all('/' . $regex . '/', $content, $matches, PREG_SET_ORDER)) {
                foreach ($matches as $match) {
                    $atts = isset($match[3]) ? shortcode_parse_atts($match[3]) : array();
                    $ids[] = (is_array($atts) && !empty($atts['id'])) ? intval($atts['id']) : 0;
                }
            }

            return $ids;
        }

        /**
         * Whether any of the given widget ids is enabled.
         *
         * @param int[] $ids
         * @return bool
         */
        private function hasEnabledWidget($ids) {
            global $wpdb;

            $ids = array_filter(array_map('intval', (array) $ids));

            if (empty($ids)) {
                return false;
            }

            $table_name = $this->widgetsApi->getTableName();
            $placeholders = implode(',', array_fill(0, count($ids), '%d'));

            $sql = $wpdb->prepare(
                "SELECT COUNT(*) FROM {$table_name} WHERE `active` = 1 AND `enabled` = 1 AND `id` IN ({$placeholders})",
                $ids
            );

            return (int) $wpdb->get_var($sql) > 0;
        }

        /**
         * Enqueue the core (and optional custom) assets once.
         *
         * @param bool $early Whether this runs before wp_head (styles printed in head).
         */
        private function enqueueAssets($early = false) {
            if ($this->assetsEnqueued) {
                return;
            }

            $this->assetsEnqueued     = true;
            $this->styleEnqueuedEarly = (bool) $early;

            wp_enqueue_script($this->slug);
            wp_enqueue_style($this->slug);

            $this->enqueueCustomAssets();
        }

        private function enqueueCustomAssets() {
            $uploads_dir_params = wp_upload_dir();
            $uploads_dir = $uploads_dir_params['basedir'] . '/' . $this->slug;
            $uploads_url = $this->checkUrlSertificate($uploads_dir_params['baseurl'] . '/' . $this->slug);
            $custom_css_path = $uploads_dir . '/' . $this->slug . '-custom.css';
            $custom_js_path = $uploads_dir . '/' . $this->slug . '-custom.js';

            if (is_readable($custom_js_path) && filesize($custom_js_path) > 0) {
                wp_enqueue_script($this->slug . '-custom', $uploads_url . '/' . $this->slug . '-custom.js', array($this->slug), $this->version);
            }

            if (is_readable($custom_css_path) && filesize($custom_css_path) > 0) {
                wp_enqueue_style($this->slug . '-custom', $uploads_url . '/' . $this->slug . '-custom.css', array($this->slug), $this->version);
            }
        }

        public function initBlock() {
            if (!function_exists('register_block_type')) {
                return;
            }

            register_block_type($this->slug . '/block', array(
                'api_version'     => 3,
                'attributes'      => array(
                    'id'    => array('type' => 'number'),
                    'exist' => array(
                        'type'    => 'boolean',
                        'default' => false,
                    ),
                ),
                'render_callback' => array($this, 'renderBlock'),
            ));
        }

        /**
         * Server-side renderer for the Gutenberg block.
         *
         * @param array $attributes Block attributes.
         * @return string
         */
        public function renderBlock($attributes) {
            if (empty($attributes['id'])) {
                return '';
            }

            return $this->addShortcode(array('id' => (int) $attributes['id']));
        }

        public function enqueueBlockAssets() {
            if (!function_exists('register_block_type')) {
                return;
            }

            wp_enqueue_script($this->slug . '-block-editor', plugins_url('assets/amr-block.js', $this->pluginFile), array('wp-blocks', 'wp-element', 'wp-components', 'wp-i18n', 'wp-editor', 'wp-server-side-render', 'jquery'), filemtime(plugin_dir_path($this->pluginFile) . 'assets/amr-block.js'), true);
            wp_enqueue_style($this->slug . '-block-editor', plugins_url('assets/amr-block.css', $this->pluginFile), array(), $this->version);

            wp_enqueue_style($this->slug, plugins_url("assets/{$this->slug}.css", $this->pluginFile), array(), $this->version);

            wp_enqueue_script($this->slug, $this->scriptUrl, array($this->slug . '-block-editor'), $this->version, true);
        }

        public function printAssets() {
            // Nothing rendered and nothing loaded early: nothing to do.
            if (!$this->isShortcodePresent && !$this->assetsEnqueued) {
                return;
            }

            // Shortcode/output appeared after wp_head (widget, template or dynamic rendering).
            if (!$this->assetsEnqueued) {
                $this->enqueueAssets(false);
            }

            // If the stylesheet could not be printed in <head>, print it now so the widget is styled.
            if (!$this->styleEnqueuedEarly) {
                $handles = array($this->slug);

                if (wp_style_is($this->slug . '-custom', 'enqueued')) {
                    $handles[] = $this->slug . '-custom';
                }

                wp_print_styles($handles);
            }
        }

        public function checkUrlSertificate($url) {
            return is_ssl() ? str_replace('http://', 'https://', $url) : $url;
        }

        public function recursiveDefaults($properties, $defaults){
            foreach($properties as $property) {
                if (isset($property['type']) && $property['type'] == 'subgroup') {
                    $defaults = $this->recursiveDefaults($property['subgroup']['properties'], $defaults);
                } else {
                    $defaultValue = null;

                    if (isset($property['defaultValue'])) {
                        $defaultValue = $property['defaultValue'];
                    }

                    if (isset($property['id'])) {
                        $defaults[$property['id']] = $defaultValue;
                    }
                }
            }

            return $defaults;
        }

        public function addShortcode($atts) {
            $atts = $atts ? $this->formatAtts($atts) : $atts;
            $widget_id = !empty($atts['id']) ? $atts['id'] : null;

            $defaults = $this->recursiveDefaults($this->editorSettings['properties'], array());

            if (!empty($widget_id)) {
                $widget_options = $this->getWidgetOptions($widget_id);

                if (!$widget_options) {
                    return '';
                }

                $atts = array_combine(
                    array_merge(array_keys($widget_options), array_keys($atts)),
                    array_merge(array_values($widget_options), array_values($atts))
                );
            }

            // Reached only when the widget is enabled (or the shortcode uses defaults).
            $this->isShortcodePresent = true;

            $options = shortcode_atts($defaults, $atts, str_replace('-', '_', $this->slug));
            $options = apply_filters($this->getOptionName('shortcode_options'), $options, $widget_id);

            $options['widgetId'] = $widget_id;

            $options_string = rawurlencode(json_encode($options));

            $version = $this->version;

            $result = '
            <div 
                class="amr-widget-' . esc_html(str_replace('amr-', '', $this->slug)) . ' amr-widget" 
                data-' . esc_html($this->slug) . '-options="' . esc_html($options_string) . '" 
                data-' . esc_html($this->slug) . '-version="' . esc_html($version) . '"
                data-amr-widget-id="' . esc_html($this->slug . '-' . $widget_id) . '">
            </div>
            ';

            return $result;
        }

        public function formatAtts($atts) {
            if (!is_array($atts)) {
                return array();
            }

            $attsKey['true'] = array_keys($atts, 'true', true);
            $attsKey['false'] = array_keys($atts, 'false', true);

            if (!empty($attsKey['true']) || !empty($attsKey['false'])) {
                foreach ($attsKey as $bool => $arKey) {
                    foreach ($arKey as $key) {
                        if ($bool == 'false') {
                            $atts[$key] = false;
                        } else {
                            $atts[$key] = true;
                        }
                    }
                }

                unset($attsKey);
            }

            /*
             * Convert dashed/snake_case keys to camelCase. The old implementation
             * declared global functions (dashesToCamelCase/capitalize) inside this
             * method which could collide with other plugins; use a closure instead.
             */
            $camelize = static function ($string) {
                return preg_replace_callback('/[_-]([a-zA-Z])/', static function ($matches) {
                    return strtoupper($matches[1]);
                }, $string);
            };

            foreach ($atts as $key => $value) {
                $camelKey = $camelize($key);
                if ($camelKey !== $key) {
                    $atts[$camelKey] = $value;
                    unset($atts[$key]);
                }
            }

            return $atts;
        }

        function registerWidget() {
            if (!empty($this->widget)) {
                if (!get_option($this->getOptionName('widget_hash'))) {
                    register_widget($this->widget);

                    add_option($this->getOptionName('widget_hash'), spl_object_hash($this->widget));
                } else {
                    global $wp_widget_factory;

                    $wp_widget_factory->widgets[get_option($this->getOptionName('widget_hash'))] = $this->widget;
                }
            }
        }

        public function addPluginActionLinks($links) {
            $links[] = '<a href="' . esc_url(admin_url('admin.php?page=' . $this->slug)) . '">' . esc_html__('Settings', $this->textDomain) . '</a>';

            return $links;
        }

        private function getWidgetOptions($id) {
            global $wpdb;

            $id = intval($id);

            if ($id <= 0) {
                return null;
            }

            $widgets_table_name = $this->widgetsApi->getTableName();

            $item = $wpdb->get_row($wpdb->prepare(
                "SELECT options FROM {$widgets_table_name} WHERE `id` = %d AND `active` = %d AND `enabled` = %d",
                $id,
                1,
                1
            ), ARRAY_A);

            if (!empty($item) && !empty($item['options'])) {
                $options = json_decode($item['options'], true);
            } else {
                $options = null;
            }

            return $options;
        }

        private function getOptionName($name) {
            return str_replace('-', '_', $this->slug) . '_' . $name;
        }
    }
}

?>
