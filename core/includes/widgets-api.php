<?php

if (!defined('ABSPATH')) exit;


if (!class_exists('amrCountdownTimerWidgetsApi')) {
    class amrCountdownTimerWidgetsApi {
        private $slug;
        private $file;
        private $textDomain;

        public static $ERROR_DOESNT_EXIST;
        public static $ERROR_PARAM_ID_REQUIRED;
        public static $ERROR_DATA_INVALID;
        public static $ERROR_SQL;

        public function __construct($slug, $file, $text_domain) {
            $this->slug = $slug;
            $this->file = $file;
            $this->textDomain = $text_domain;

            self::$ERROR_DOESNT_EXIST = esc_html__('Widget with the specified id doesnt exist.', $text_domain);
            self::$ERROR_PARAM_ID_REQUIRED = esc_html__('Parameter "id" is required.', $text_domain);
            self::$ERROR_DATA_INVALID = esc_html__('Incoming data is invalid.', $text_domain);
            self::$ERROR_SQL = esc_html__('An MySQL error occurred while adding new widget.', $text_domain);

            add_action('rest_api_init', array($this, 'registerRoutes'));
        }

        /**
         * Permission callback for the widgets REST routes.
         *
         * Restrict to users who can at least edit posts and always verify the
         * REST nonce; previously this returned true for everyone.
         *
         * @param WP_REST_Request $request
         * @return bool
         */
        public function canAccessRest($request) {
            return is_user_logged_in()
                && current_user_can('edit_posts')
                && wp_verify_nonce($request->get_header('X-WP-Nonce'), 'wp_rest');
        }

        public function registerRoutes() {
            register_rest_route($this->slug, '/admin/widgets/(?P<endpoint>[\w-]+)/', array(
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

        public function restApi(\WP_REST_Request $request) {
            $result = array();

            $method = $request->get_method();
            $endpoint = $request->get_param('endpoint');
            $endpoint_handler_name = strtolower($method) . ucfirst($endpoint);

            if (!method_exists($this, $endpoint_handler_name)) {
                return new \WP_REST_Response(array(
                    'status' => false,
                    'error' => sprintf('Unknown endpoint "%s/%s"', $method, $endpoint)
                ), 400);
            }

            call_user_func_array(array($this, $endpoint_handler_name), array(&$result));

            return new \WP_REST_Response($result, 200);
        }

        public function upgrade() {
            /*
             * Use dbDelta() so column definitions stay in sync across versions and
             * match the site's charset/collation. The previous implementation created
             * the table with CHARSET=utf8 while declaring utf8mb4 columns, which
             * could fail on some MySQL configurations.
             */
            global $wpdb;

            require_once ABSPATH . 'wp-admin/includes/upgrade.php';

            $table_name = $this->getTableName();
            $charset_collate = $wpdb->get_charset_collate();

            $sql = "CREATE TABLE {$table_name} (
                `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
                `name` varchar(255) NOT NULL,
                `time_created` varchar(10) NOT NULL,
                `time_updated` varchar(10) NOT NULL,
                `active` int(1) NOT NULL DEFAULT 1,
                `enabled` int(1) NOT NULL DEFAULT 1,
                `options` longtext NOT NULL,
                PRIMARY KEY (`id`)
            ) {$charset_collate};";

            dbDelta($sql);
        }

        public function alterTable() {
            // Kept for backwards compatibility; upgrade() now handles schema sync via dbDelta().
            $this->upgrade();
        }

        public function tableExists() {
            global $wpdb;

            return (bool) $wpdb->get_var($wpdb->prepare(
                'SHOW TABLES LIKE %s',
                $this->getTableName()
            ));
        }

        public function createTable() {
            $this->upgrade();
        }

        public function getTableName() {
            global $wpdb;

            return $wpdb->prefix . str_replace('-', '_', $this->slug) . '_widgets';
        }

        public function getList(&$result) {
            global $wpdb;

            $table_name = $this->getTableName();
            $id = $this->input('id', null);
            $id = $id ? intval($id) : null;

            $query = "SELECT * FROM {$table_name} WHERE `active` = 1";

            if ($id) {
                $query .= $wpdb->prepare(' AND `id` = %d', $id);
            }

            $query .= " ORDER BY `id` DESC";

            $list = $wpdb->get_results($query, ARRAY_A);

            $result['status'] = is_null($list) ? false : true;

            foreach ($list as &$widget) {
                $options_raw_json = $widget['options'];
                $widget['options'] = json_decode($options_raw_json);
            }

            $result['data'] = $list;
        }

        public function getPrepare(&$result) {
            global $wpdb;

            $table_name = $this->getTableName();

            $query = "SELECT * FROM $table_name ORDER BY `id` DESC";
            $list = $wpdb->get_results($query, ARRAY_A);

            $result['status'] = true;
            $result['data'] = array(
                'test' => $list,
                'widget_id' => count($list) + 1
            );
        }

        public function postAdd(&$result) {
            global $wpdb;

            $table_name = $this->getTableName();
            $data = $this->getPayloadData();

            $options_json = null;
            $invalid_fields = array();

            if (empty($data['name']) || strlen($data['name']) > 255) {
                $invalid_fields[] = 'name';
            }

            if (empty($data['options'])) {
                $invalid_fields[] = 'options';

            } else {
                $options_json = $this->formatInputOptions($data['options']);
                $options_json = apply_filters(str_replace('-', '_', $this->slug) . '_widget_options', $options_json);

                if (!json_decode($options_json)) {
                    $invalid_fields[] = 'options';
                }
            }

            if ($invalid_fields) {
                $result['status'] = false;
                $result['error'] = self::$ERROR_DATA_INVALID;
                $result['invalid_fields'] = $invalid_fields;
            } else {
                $status = !!$wpdb->insert($table_name, array(
                    'name' => $data['name'],
                    'time_created' => time(),
                    'time_updated' => time(),
                    'active' => 1,
                    'options' => $options_json
                ));

                $result['status'] = $status;
                $result['id'] = $wpdb->insert_id;

                if (!$status) {
                    $result['error'] = self::$ERROR_SQL;

                } else if (get_option(str_replace('-', '_', $this->slug) . '_widgets_clogged') !== 'true') {
                    update_option(str_replace('-', '_', $this->slug) . '_widgets_clogged', 'true');
                }
            }
        }

        public function postRemove(&$result) {
            global $wpdb;

            $table_name = $this->getTableName();
            $data = $this->getPayloadData();

            $id = !empty($data['id']) ? intval($data['id']) : null;

            if (!$id) {
                $result['status'] = false;
                $result['error'] = self::$ERROR_PARAM_ID_REQUIRED;

                return;
            }

            $status = !!$wpdb->update(
                $table_name,
                array(
                    'active' => 0,
                    'time_updated' => time()
                ),
                array('id' => $id)
            );
            $result['status'] = $status;

            if (!$status) {
                $result['error'] = self::$ERROR_DOESNT_EXIST;
            }
        }

        public function postRestore(&$result) {
            global $wpdb;

            $table_name = $this->getTableName();
            $data = $this->getPayloadData();

            $id = !empty($data['id']) ? intval($data['id']) : null;

            if (!$id) {
                $result['status'] = false;
                $result['error'] = self::$ERROR_PARAM_ID_REQUIRED;

                return;
            }

            $status = !!$wpdb->update(
                $table_name,
                array(
                    'active' => 1,
                    'time_updated' => time()
                ),
                array('id' => $id)
            );
            $result['status'] = $status;

            if (!$status) {
                $result['error'] = self::$ERROR_DOESNT_EXIST;
            }
        }

        public function postUpdate(&$result) {
            global $wpdb;

            $table_name = $this->getTableName();
            $data = $this->getPayloadData();

            $id = !empty($data['id']) ? intval($data['id']) : null;
            $name = !empty($data['name']) ? $data['name'] : null;
            $options_json = !empty($data['options']) ? $this->formatInputOptions($data['options']) : null;
            $options_json = apply_filters(str_replace('-', '_', $this->slug) . '_widget_options', $options_json);

            if (!$id) {
                $result['status'] = false;
                $result['error'] = self::$ERROR_PARAM_ID_REQUIRED;

                return;
            }

            $invalid_fields = array();
            $fields = array('time_updated' => time());

            if ($name) {
                if (strlen($name) > 255) {
                    $invalid_fields[] = 'name';

                } else {
                    $fields['name'] = $name;
                }
            }

            if ($options_json) {
                if (!json_decode($options_json)) {
                    $invalid_fields[] = 'options';

                } else {
                    $fields['options'] = $options_json;
                }
            }

            if ($invalid_fields) {
                $result['status'] = false;
                $result['error'] = self::$ERROR_DATA_INVALID;
                $result['invalid_fields'] = $invalid_fields;

            } else {
                $status = !!$wpdb->update(
                    $table_name,
                    $fields,
                    array('id' => $id)
                );
                $result['status'] = $status;

                if (!$status) {
                    $result['error'] = self::$ERROR_DOESNT_EXIST;
                }
            }
        }

        /**
         * Toggle the enabled/disabled state of a widget (POST widgets/toggle).
         * A disabled widget is not rendered and its assets are not loaded even
         * when its shortcode is present on a page.
         *
         * @param array $result
         */
        public function postToggle(&$result) {
            global $wpdb;

            $table_name = $this->getTableName();
            $data = $this->getPayloadData();
            $id = !empty($data['id']) ? intval($data['id']) : 0;

            if (!$id) {
                $result['status'] = false;
                $result['error'] = self::$ERROR_PARAM_ID_REQUIRED;

                return;
            }

            $current = $wpdb->get_var($wpdb->prepare(
                "SELECT `enabled` FROM {$table_name} WHERE `id` = %d",
                $id
            ));

            if ($current === null) {
                $result['status'] = false;
                $result['error'] = self::$ERROR_DOESNT_EXIST;

                return;
            }

            $enabled = $current ? 0 : 1;
            $status = $wpdb->update(
                $table_name,
                array(
                    'enabled' => $enabled,
                    'time_updated' => time(),
                ),
                array('id' => $id)
            );

            $result['status'] = false !== $status;
            $result['enabled'] = $enabled;
        }

        protected function getPayloadData() {
            $json = file_get_contents('php://input');
            return json_decode($json, true);
        }

        public function formatInputOptions($options) {
            $options = rawurldecode($options);
            $options = str_replace("\'", "\u0027", $options); // JSON_HEX_APOS

            return $options;
        }

        protected function input($name, $default = null) {
            $query = array();

            if (empty($_REQUEST)) {
                $parsed_url = parse_url($_SERVER['REQUEST_URI']);

                if (isset($parsed_url['query'])) {
                    parse_str($parsed_url['query'], $query);
                }
            } else {
                $query = $_REQUEST;
            }

            $value = isset($query[$name]) ? $query[$name] : $default;

            return urldecode($value);
        }
    }
}
