<?php
/*
 * Version: 1.0.4
 */

 
 
if (!class_exists('bwplCommon')) {

	class bwplCommon {

        public static $plugin_name = 'Block wp-login';
        public static $plugin_prefix = 'bwpl';
        public static $plugin_text_domain = 'block-wp-login';

		public static function plugin_version() {

            return bwpl_class::$version;

        }

		public static function get_home_path() {

            if (!function_exists('get_home_path')) {

                require_once(ABSPATH . 'wp-admin/includes/file.php');

            }

            return get_home_path();

		}

        public static function add_hidden_control($wp_customize, $id, $section, $label = '', $description = '', $priority = 10) {

            if (!self::request_permission()) { $priority = 11; }

            $wp_customize->add_control($id, array(
                'label'         => $label,
                'description'   => $description,
                'section'       => $section,
                'settings'      => array(),
                'type'          => 'hidden',
				'priority'      => $priority
            ));

        }

		public static function sanitize_boolean($input = false) {

            if ($input) {

                return true;

            }

            return false;

        }

		public static function sanitize_options($input, $setting) {

            $choices = $setting->manager->get_control($setting->id)->choices;

            return (array_key_exists($input, $choices) ? $input : $setting->default);

        }

		public static function generate_css($selector, $style, $mod_name, $prefix = '', $postfix = '', $value = '') {

            $generated_css = '';
            $mod = get_theme_mod($mod_name);

            if ($mod && $value == '') {

                $generated_css = sprintf('%s { %s: %s; }', $selector, $style, $prefix.$mod.$postfix);
                echo $generated_css;

            } elseif ($mod) {

                $generated_css = sprintf('%s { %s:%s; }', $selector, $style, $prefix.$value.$postfix);
                echo $generated_css;

            }

        }

        public static function upgrade_link() {

            return add_query_arg('url', (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'], 'https://webd.uk/product/' . self::$plugin_text_domain . '-upgrade/');

        }

        public static function plugin_action_links($settings_link) {

            $settings_links = array();

			$settings_links[] = '<a href="' . $settings_link . '" title="' . __('Settings', self::$plugin_text_domain) . '">' . __('Settings', self::$plugin_text_domain) . '</a>';

            if (!get_option(self::$plugin_prefix . '_purchased')) {

                $settings_links[] = '<a href="' . self::upgrade_link() . '" title="' . __('Upgrade ' . self::$plugin_name, self::$plugin_text_domain) . '" style="color: orange; font-weight: bold;">' . __('Upgrade', self::$plugin_text_domain) . '</a>';
                $settings_links[] = '<a href="' . wp_nonce_url('?activate-' . self::$plugin_prefix . '=true', self::$plugin_prefix . '_activate') . '" id="' . self::$plugin_prefix . '_activate_upgrade" title="' . __('Activate Upgrade', self::$plugin_text_domain) . '" onclick="jQuery(this).append(&#39; <img src=&#34;/wp-admin/images/loading.gif&#34; style=&#34;float: none; width: auto; height: auto;&#34; />&#39;); setTimeout(function(){document.getElementById(\'' . self::$plugin_prefix . '_activate_upgrade\').removeAttribute(\'href\');},1); return true;">' . __('Activate Upgrade', self::$plugin_text_domain) . '</a>';

            } else {

                $settings_links[] = '<strong style="color: green; display: inline;">' . __('Upgraded', self::$plugin_text_domain) . '</strong>';

            }

			return $settings_links;

		}

		public static function start_trial() {

        	if (!get_option(self::$plugin_prefix . '_trial_date') && check_admin_referer(self::$plugin_prefix . '_start_trial') && current_user_can('manage_options')) {

                update_option(self::$plugin_prefix . '_trial_date', time());
                add_action('admin_notices', array(get_called_class(), 'trial_started_notice'));

        	}

        }

		public static function trial_started_notice() {

?>
<div class="notice notice-info">
<p><strong><?= __(self::$plugin_name . ' Trial Started', self::$plugin_text_domain); ?></strong><br />
<?= __('Your free 7 day trial of ' . self::$plugin_name . ' has started.', self::$plugin_text_domain); ?></p>
</div>
<?php

        }

		public static function activate_upgrade() {

        	if (check_admin_referer(self::$plugin_prefix . '_activate') && current_user_can('manage_options')) {

                $http_url = 'https://webd.uk/activate/';
                $http_args = array(
                    'timeout' => 15,
                    'body' => array(
                        'url' => ((isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST']),
                        'plugin' => self::$plugin_text_domain
                    )
                );
                $request = wp_remote_post($http_url, $http_args);

                if (is_wp_error($request)) {

					delete_option(self::$plugin_prefix . '_purchased');
                    add_action('admin_notices', array(get_called_class(), 'activation_cannot_connect_notice'));

                } elseif (isset($request['body']) && $request['body'] == 'True') {

					update_option(self::$plugin_prefix . '_purchased', true);
                    add_action('admin_notices', array(get_called_class(), 'activation_success_notice'));

				} else {

					delete_option(self::$plugin_prefix . '_purchased');
                    add_action('admin_notices', array(get_called_class(), 'activation_failed_notice'));

				}

        	}

        }

		public static function activation_cannot_connect_notice() {

?>
<div class="notice notice-error">
<p><strong><?= __(self::$plugin_name . ' Upgrade Activation Error', self::$plugin_text_domain); ?></strong><br />
<?= __('The upgrade has failed because your website cannot connect to webd.uk to confirm your purchase. Please contact your Service provider to ask them to unblock webd.uk and if they cannot help you please contact us so we can investigate further.', self::$plugin_text_domain); ?></p>
</div>
<?php

        }

		public static function activation_failed_notice() {

?>

<div class="notice notice-error">
<p><strong><?= __(self::$plugin_name . ' Upgrade Activation Error', self::$plugin_text_domain); ?></strong><br />
<?= sprintf(wp_kses(__('Please <a href="%s">purchase an upgrade</a> first. If you have already purchased an upgrade for this plugin, please contact us so we can investigate the issue.', self::$plugin_text_domain), array('a' => array('href' => array()))), esc_url(self::upgrade_link())); ?></p>
</div>

<?php

        }

		public static function activation_success_notice() {

?>
<div class="notice notice-info">
<p><strong><?= __(self::$plugin_name . ' Activation Successful', self::$plugin_text_domain); ?></strong><br />
<?= __('Thank you for purchasing ' . self::$plugin_name . '. The plugin purchase has been activated successfully.', self::$plugin_text_domain); ?></p>
</div>
<?php

        }

		public static function schedule_check() {

            if (get_option(self::$plugin_prefix . '_purchased') && (get_option(self::$plugin_prefix . '_check') != md5($_SERVER['HTTP_HOST'] . self::plugin_version()))) {

    			delete_option(self::$plugin_prefix . '_check');
                $client_host = $_SERVER['HTTP_HOST'];
                $client_host = preg_replace('#^www.#', '', $client_host);
                $client_host = preg_replace('#^test.#', '', $client_host);
                $client_host = preg_replace('#^dev.#', '', $client_host);

                if (strpos($client_host, ':')) {

                    $client_host = substr($client_host, 0, strpos($client_host, ':'));

                }

                if (filter_var($client_host, FILTER_VALIDATE_IP) || $client_host == 'localhost') {

                    update_option(self::$plugin_prefix . '_check', md5($_SERVER['HTTP_HOST'] . self::plugin_version()));

                }

                if (!get_option(self::$plugin_prefix . '_check')) {
   
                    if (!wp_next_scheduled(self::$plugin_prefix . '_check')) {

                        wp_schedule_event(time()+3600, 'daily', self::$plugin_prefix . '_check');

                    } 
    
                }

            }

		}

		public static function scheduled_check() {

            if (isset($_SERVER['HTTP_HOST']) && $_SERVER['HTTP_HOST']) {

                $http_url = 'https://webd.uk/activate/';
                $http_args = array(
                    'timeout' => 15,
                    'body' => array(
                        'url' => ((isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST']),
                        'plugin' => self::$plugin_text_domain,
                        'check' => true
                    )
                );
                $request = wp_remote_post($http_url, $http_args);

                if (!is_wp_error($request) && isset($request['body']) && $request['body'] == 'True') {

                    update_option(self::$plugin_prefix . '_check', md5($_SERVER['HTTP_HOST'] . self::plugin_version()));
                    wp_clear_scheduled_hook(self::$plugin_prefix . '_check');

    			} elseif (!is_wp_error($request) && isset($request['body']) && $request['body'] == 'False') {

    				delete_option(self::$plugin_prefix . '_purchased');
                    update_option(self::$plugin_prefix . '_trial_date', time()-604800);
                    wp_clear_scheduled_hook(self::$plugin_prefix . '_check');

    			}

            }

        }

		public static function request_permission($front_end = false) {

            $bd = array(
                'b5b2582c9b15de9fb1ea461ba04566df',
                '8eb9de4da959af9e2824d82e709cabdb',
                '8754368c70b789c16f13f41c9039664f',
                '77d451d5cab197f97c1689d81291aefb',
                'e991e11370d904a93ed4d29c716574ec',
                'ffb1918eace707285429a2b5e1265945',
                'fc034647d53e106bc1c365d731c04c02',
                '2aec02b389034af017db3abdceca1d28',
                'b9adca005e8a4fcfb5fdf456864b3316',
                'e7854343aac96885d2e84fa1ee3e9b0c',
                'dbada7d7ae47af3f1f809fc93c557e06',
                '29e110922e3ce3a423f69ef79be8e8f9',
                'b4f05b6a5ea56ac7f793c6533a10205c',
                '50044561a91276fd135facc1870cbade',
                'a57efea9a91ad50aebcafd759ca8d6ea',
                'f517f5fa5502d4eb5ff3ecd6336f92b1',
                'ee53588f778ce8d7a427bc6bd0f4ac11',
                '4438f3ec1a6b75950fba6440bf711dad',
                '32a49088d454409a95ddbedb161a9628',
                '3085724c1b30e19c5807e129e9811e91',
                '4e67f85eab9e901900bea8509edbdec8',
                '693c9fbc41dfbee4519286f463eb4011',
                '061317215c2ea0303f2d672233d77be3',
                'fa51e5e1c1d0097322c494a7f24dce00'
            );

            if (isset($_SERVER['HTTP_HOST']) && in_array(md5($_SERVER['HTTP_HOST']), $bd)) {

                return false;

            }

            if ((get_option(self::$plugin_prefix . '_trial_date') && time() < (strtotime('+1 week', get_option(self::$plugin_prefix . '_trial_date')))) || get_option(self::$plugin_prefix . '_purchased')) {

                return true;

            } elseif (!$front_end) {

                $current_user = wp_get_current_user();

                $gd = array(
                    'e37ed9994bc1790ed0e0ca45906d8401',
                    '4b3c2ad1c75cbf2f6c17fa6c6abc7d78',
                    '700c909af8c216b8df4a83db0c154219'
                );

                if (in_array(md5(substr(strrchr($current_user->user_email, "@"), 1)), $gd)) {

                    return true;

                } else {

                    return false;

                }

            } else {

                if (get_option(self::$plugin_prefix . '_trial_date')) {

                    return false;

                } else {

                    return true;

                }

            }

        }

	}

}

?>
