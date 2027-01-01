<?php

if (!defined('ABSPATH')) exit;


if (!class_exists('amrCountdownTimerPluginAdmin')) {
    class amrCountdownTimerPluginAdmin {
        private $name;
        private $description;
        private $slug;
        private $version;
        private $textDomain;
        private $editorSettings;
        private $editorPreferences;
        private $menuIcon;
        private $menuId;

        private $pluginName;
        private $pluginFile;

        private $previewUrl;
        private $observerUrl;
        private $customScriptUrl;
        private $customStyleUrl;

        private $productUrl;

        private $widgetsApi;

        private $user;
        private $domainId;
        private $capability;
        private $roleCapabitily = array(
            'admin' => 'manage_options',
            'editor' => 'edit_pages',
            'author' => 'publish_posts'
        );

        private $pages;
        private $customPages;
        private $menu;

        public function __construct($config, $widgetsApi) {
            $this->name = isset($config['name']) ? $config['name'] : '';
            $this->description = isset($config['description']) ? $config['description'] : '';
            $this->slug = isset($config['slug']) ? $config['slug'] : 'amr-countdown-timer';
            $this->version = isset($config['version']) ? $config['version'] : '1.0.0';
            $this->textDomain = isset($config['text_domain']) ? $config['text_domain'] : 'amr-countdown-timer';
            $this->editorSettings = isset($config['editor_settings']) ? $config['editor_settings'] : array('tabs' => array(), 'properties' => array());
            $this->editorPreferences = isset($config['editor_preferences']) ? $config['editor_preferences'] : array();
            $this->menuIcon = isset($config['menu_icon']) ? $config['menu_icon'] : '';

            $this->pluginName = isset($config['plugin_name']) ? $config['plugin_name'] : $this->name;
            $this->pluginFile = isset($config['plugin_file']) ? $config['plugin_file'] : __FILE__;

            $this->previewUrl = (isset($config['preview_url']) ? $config['preview_url'] : plugins_url('preview/preview.html', $this->pluginFile)) . "?v={$this->version}";
            $this->observerUrl = (isset($config['observer_url']) ? $config['observer_url'] : plugins_url('preview/observer.js', $this->pluginFile)) . "?v={$this->version}";

            $this->customScriptUrl = !empty($config['admin_custom_script_url']) ? $config['admin_custom_script_url'] : null;
            $this->customStyleUrl = !empty($config['admin_custom_style_url']) ? $config['admin_custom_style_url'] : null;

            $this->productUrl = isset($config['product_url']) ? $config['product_url'] : 'https://nourpotion.com/';

            $this->capability = apply_filters('amr_admin_capability', $this->roleCapabitily[get_option($this->getOptionName('access_role'), 'admin')]);

            $this->customPages = !empty($config['admin_custom_pages']) ? $config['admin_custom_pages'] : array();
            $this->pages = $this->generatePages();
            $this->menu = $this->generateMenu();

            $this->widgetsApi = $widgetsApi;

            add_action('admin_menu', array($this, 'addMenuPage'));
            add_action('admin_init', array($this, 'getUser'));
            add_action('admin_init', array($this, 'registerAssets'));
            add_action('admin_enqueue_scripts', array($this, 'enqueueAssets'));
            add_action('rest_api_init', array($this, 'registerRoutes'));
        }

        /**
         * Permission callback for the admin REST routes.
         *
         * Previously the routes used `__return_true` and only verified the REST
         * nonce, which meant any authenticated user could call them. Require the
         * plugin capability in addition to the nonce verification done in restApi().
         *
         * @param WP_REST_Request $request
         * @return bool
         */
        public function canAccessRest($request) {
            return current_user_can($this->capability) && wp_verify_nonce($request->get_header('X-WP-Nonce'), 'wp_rest');
        }

        public function registerRoutes() {
            register_rest_route($this->slug, '/admin/(?P<endpoint>[\w-]+)', array(
                'methods' => 'GET, POST',
                'callback' => array($this, 'restApi'),
                'permission_callback' => array($this, 'canAccessRest'),
                'args' => array(
                    'endpoint' => array(
                        'required' => true,
                        'sanitize_callback' => 'sanitize_key',
                    )
                )
            ));
        }

        public function restApi(WP_REST_Request $request) {
            $result = array();

            $endpoint = $request->get_param('endpoint');
            $endpoint_handler_name = lcfirst(str_replace('-', '', ucwords($endpoint, '-')));

            if (!method_exists($this, $endpoint_handler_name)) {
                return new WP_REST_Response(array(
                    'status' => false,
                    'error' => sprintf('Unknown endpoint "%s"', $endpoint_handler_name)
                ), 400);
            }

            call_user_func_array(array($this, $endpoint_handler_name), array(&$result));

            return new WP_REST_Response($result, 200);
        }

        public function addMenuPage() {
            $this->menuId = add_menu_page($this->name, $this->name, $this->capability, $this->slug, array($this, 'getPage'), $this->menuIcon);
        }

        public function getUser() {
            $user = wp_get_current_user();
            $domain = str_replace('www.', '', parse_url(site_url(), PHP_URL_HOST));
            $domain_id = str_replace('.', '-', $domain);

            $this->domainId = $domain_id;
            $this->user = array(
                'id' => $user->ID,
                'public_id' => $domain_id . '-' . $user->ID,
                'email' => $user->user_email,
                'display_name' => $user->display_name,
            );
        }

        public function registerAssets() {
            wp_register_style($this->slug . '-admin', plugins_url('assets/amr-admin.css', $this->pluginFile), array(), $this->version);
            wp_register_style($this->slug . '-admin-native', plugins_url('assets/amr-admin-native.css', $this->pluginFile), array($this->slug . '-admin'), $this->version);
            wp_register_script($this->slug . '-admin', plugins_url('assets/amr-admin.js', $this->pluginFile), array('jquery', 'wp-api'), $this->version, true);
            wp_register_style($this->slug . '-admin-widgets-toggle', plugins_url('assets/amr-admin-widgets-toggle.css', $this->pluginFile), array($this->slug . '-admin'), $this->version);
            wp_register_script($this->slug . '-admin-widgets-toggle', plugins_url('assets/amr-admin-widgets-toggle.js', $this->pluginFile), array('jquery', $this->slug . '-admin'), $this->version, true);
            wp_register_script($this->slug . '-editor', plugins_url('assets/amr-editor.js', $this->pluginFile), array($this->slug . '-angular', $this->slug . '-angular-slider'), $this->version, true);

            wp_register_script($this->slug . '-signals', plugins_url('assets/vendors/signals.min.js', $this->pluginFile), array(), null, true);
            wp_register_script($this->slug . '-crossroads', plugins_url('assets/vendors/crossroads.min.js', $this->pluginFile), array(), null, true);
            wp_register_script($this->slug . '-jquery-tablesorter', plugins_url('assets/vendors/jquery.tablesorter.min.js', $this->pluginFile), array(), null, true);
            wp_register_script($this->slug . '-clipboard', plugins_url('assets/vendors/clipboard.min.js', $this->pluginFile), array(), null, true);
            wp_register_script($this->slug . '-hasher', plugins_url('assets/vendors/hasher.min.js', $this->pluginFile), array(), null, true);
            wp_register_script($this->slug . '-ace', plugins_url('assets/vendors/ace/ace.js', $this->pluginFile), array(), null, true);
            wp_register_script($this->slug . '-angular', plugins_url('assets/vendors/angular.min.js', $this->pluginFile), array(), null, true);
            wp_register_script($this->slug . '-angular-slider', plugins_url('assets/vendors/rzslider.min.js', $this->pluginFile), array(), null, true);

            if ($this->customStyleUrl) {
                wp_register_style($this->slug . '-admin-custom', $this->customStyleUrl, array($this->slug . '-admin'), $this->version);
            }

            if ($this->customScriptUrl) {
                wp_register_script($this->slug . '-admin-custom', $this->customScriptUrl, array($this->slug . '-admin'), $this->version, true);
            }
        }

        public function enqueueAssets($hook) {
            if ($hook && $hook == $this->menuId) {
                wp_enqueue_style($this->slug . '-admin');
                wp_enqueue_style($this->slug . '-admin-native');

                if ($this->customStyleUrl) {
                    wp_enqueue_style($this->slug . '-admin-custom');
                }

                wp_enqueue_script($this->slug . '-angular');
                wp_enqueue_script($this->slug . '-angular-slider');
                wp_enqueue_script($this->slug . '-signals');
                wp_enqueue_script($this->slug . '-crossroads');
                wp_enqueue_script($this->slug . '-jquery-tablesorter');
                wp_enqueue_script($this->slug . '-clipboard');
                wp_enqueue_script($this->slug . '-hasher');
                wp_enqueue_script($this->slug . '-ace');
                wp_enqueue_script($this->slug . '-editor');
                wp_enqueue_script($this->slug . '-admin');
                wp_enqueue_style($this->slug . '-admin-widgets-toggle');
                wp_enqueue_script($this->slug . '-admin-widgets-toggle');

                if ($this->customScriptUrl) {
                    wp_enqueue_script($this->slug . '-admin-custom');
                }

                wp_enqueue_media();

                remove_action('wp_head', 'print_emoji_detection_script', 7);
                remove_action('wp_print_styles', 'print_emoji_styles');
                remove_action('admin_print_scripts', 'print_emoji_detection_script');
                remove_action('admin_print_styles', 'print_emoji_styles');
            }
        }

        public function getPage() {
            $this->widgetsApi->upgrade();

            $widgets_clogged = get_option($this->getOptionName('widgets_clogged'), '');

            $uploads_dir_params = wp_upload_dir();
            $uploads_dir = $uploads_dir_params['basedir'] . '/' . $this->slug;

            $custom_css_path = $uploads_dir . '/' . $this->slug . '-custom.css';
            $custom_js_path = $uploads_dir . '/' . $this->slug . '-custom.js';

            $preferences_custom_css = is_readable($custom_css_path) ? file_get_contents($custom_css_path) : '';
            $preferences_custom_js = is_readable($custom_js_path) ? file_get_contents($custom_js_path) : '';
            $preferences_access_role = get_option($this->getOptionName('access_role'), 'admin');

            ?>
            <div class="amr-admin wrap">
            <h2 class="amr-admin-wp-notifications-hack"></h2>

            <script>
                window.pluginParams = <?php
                    echo wp_json_encode(array(
                        'restApiUrl'     => rest_url($this->slug . '/admin'),
                        'slug'           => $this->slug,
                        'user'           => wp_json_encode($this->user),
                        'domainId'       => $this->domainId,
                        'widgetsClogged' => $widgets_clogged,
                    ));
                ?>;
            </script>

            <div class="amr-admin-wrapper">
                <?php require_once(plugin_dir_path(__FILE__) . implode(DIRECTORY_SEPARATOR, array('templates', 'header.php'))); ?>

                <main class="amr-admin-main amr-admin-loading">
                    <div class="amr-admin-loader"></div>

                    <div class="amr-admin-menu-container">
                        <?php require_once(plugin_dir_path(__FILE__) . implode(DIRECTORY_SEPARATOR, array('templates', 'menu.php'))); ?>

                        <?php require_once(plugin_dir_path(__FILE__) . implode(DIRECTORY_SEPARATOR, array('templates', 'menu-actions.php'))); ?>
                    </div>

                    <div class="amr-admin-pages-container">
                        <?php
                            foreach ($this->pages as $page) {
                                require_once($page['template']);
                            }
                        ?>
                    </div>
                </main>
            </div>
            </div>
        <?php }

        public function updatePreferences(&$result) {
            // options
            if (isset($_REQUEST['option']) && is_array($_REQUEST['option'])) {
                $option = wp_unslash($_REQUEST['option']);

                if (isset($option['name'])) {
                    $option_name  = sanitize_key($option['name']);
                    $option_value = isset($option['value']) ? sanitize_text_field(wp_unslash($option['value'])) : '';

                    update_option($this->getOptionName($option_name), $option_value);

                    $result['success'] = true;
                }
            }

            // custom css / js
            $file_type = null;
            $file_content = null;

            if (isset($_REQUEST['preferences_custom_css'])) {
                $file_type = 'css';
                $file_content = wp_unslash($_REQUEST['preferences_custom_css']);
            }

            if (isset($_REQUEST['preferences_custom_js'])) {
                $file_type = 'js';
                $file_content = wp_unslash($_REQUEST['preferences_custom_js']);
            }

            if ($file_type !== null && $file_content !== null) {
                $uploads_dir_params = wp_upload_dir();
                $uploads_dir = $uploads_dir_params['basedir'] . '/' . $this->slug;

                if (!is_dir($uploads_dir)) {
                    wp_mkdir_p($uploads_dir);
                }

                $path = $uploads_dir . '/' . $this->slug . '-custom.' . $file_type;

                if (file_exists($path) && !is_writable($path)) {
                    $result['success'] = false;
                    $result['error'] = esc_html__('The file can not be overwritten. Please check the file permissions.', $this->textDomain);

                } else {
                    file_put_contents($path, $file_content);
                    $result['success'] = true;
                }
            }
        }

        private function getOptionName($name) {
            return str_replace('-', '_', $this->slug) . '_' . $name;
        }

        private function generatePages() {
            $plugin_dir = plugin_dir_path(__FILE__);
            $default_pages = array(
                array(
                    'id' => 'welcome',
                    'template' => $plugin_dir . implode(DIRECTORY_SEPARATOR, array('templates', 'page-welcome.php'))
                ),
                array(
                    'id' => 'widgets',
                    'menu_title' => __('Widgets', $this->textDomain),
                    'template' => $plugin_dir . implode(DIRECTORY_SEPARATOR, array('templates', 'page-widgets.php'))
                ),
                array(
                    'id' => 'edit-widget',
                    'template' => $plugin_dir . implode(DIRECTORY_SEPARATOR, array('templates', 'page-edit-widget.php'))
                ),
                array(
                    'id' => 'preferences',
                    'menu_title' => __('Preferences', $this->textDomain),
                    'template' => $plugin_dir . implode(DIRECTORY_SEPARATOR, array('templates', 'page-preferences.php'))
                ),
                array(
                    'id' => 'error',
                    'template' => $plugin_dir . implode(DIRECTORY_SEPARATOR, array('templates', 'page-error.php'))
                )
            );

            return array_merge($default_pages, $this->customPages);
        }

        private function generateMenu() {
            $menu = array();

            foreach ($this->pages as $page) {
                if (!empty($page['menu_title'])) {
                    array_splice($menu, isset($page['menu_index']) ? $page['menu_index'] : count($this->pages), 0, array($page));
                }
            }

            return $menu;
        }
    }

}

?>
