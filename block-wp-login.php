<?php
/*
 * Plugin Name: Block wp-login
 * Version: 1.3.5
 * Plugin URI: https://webd.uk/block-wp-login/
 * Description: This plugin completely blocks access to wp-login.php and creates a new secret login URL
 * Author: webd.uk
 * Author URI: https://webd.uk
 * Text Domain: block-wp-login
 */



if (!defined('ABSPATH')) {
    exit(__('This isn\'t the page you\'re looking for. Move along, move along.', 'block-wp-login'));
}



if (!class_exists('bwpl_class')) {

	class bwpl_class {

		private $bwpl_new_slug = '';

        private $bwpl_upgrade_link;

		function __construct() {

            $this->bwpl_upgrade_link = 'https://webd.uk/product/block-wp-login-upgrade/?url=' . (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
            add_action('init', array($this, 'bwpl_activate_upgrade'));
            add_filter('plugin_action_links_' . plugin_basename(__FILE__), array($this, 'bwpl_add_plugin_settings_link'));
            add_action('admin_notices', array($this, 'bwpl_admin_notice'));
            add_action('wp_ajax_dismiss_bwpl_notice_handler', array($this, 'bwpl_ajax_notice_handler'));

	        add_action('admin_init', array($this, 'bwpl_configure_slug'));
            register_deactivation_hook(__FILE__, array($this, 'bwpl_uninstall'));

            if (get_option('bwpl_slug') != '') {

                if (get_option('bwpl_wp_version') != get_bloginfo('version')) {

                    add_action('admin_init', array($this, 'bwpl_new_wordpress_version'));

        		}

                add_filter('wp_redirect', array($this, 'bwpl_change_wp_redirect_login_url'), 10, 2);
                add_filter('logout_url', array($this, 'bwpl_change_logout_url'));
                add_filter('lostpassword_url', array($this, 'bwpl_change_logout_url'));

        	} else {

        		add_action('admin_notices', array($this, 'bwpl_setup_admin_notice'));

        	}

		}

        function bwpl_admin_notice() {

            $plugin_data = get_plugin_data(__FILE__);

            if (!get_option('bwpl_purchased') && get_user_meta(get_current_user_id(), 'bwpl-notice-dismissed', true) != $plugin_data['Version'] && current_user_can('manage_options')) {

                if (time() > (strtotime('+1 hour', filectime(__DIR__))) && get_user_meta(get_current_user_id(), 'bwpl-notice-dismissed', true) != $plugin_data['Version']) {

?>

<div class="notice notice-info is-dismissible bwpl-notice">

<p><strong><?php _e('Thank you for using Block wp-login plugin', 'block-wp-login'); ?></strong><br />
<?php _e('Would you like to choose your own private login address? Please consider upgrading this plugin (for just &pound;9.99) to help support its continued development ...', 'block-wp-login'); ?></p>

<p><a href="<?= $this->bwpl_upgrade_link; ?>" title="<?= __('Upgrade Block wp-login', 'block-wp-login'); ?>" class="button-primary"><?= __('Upgrade Block wp-login', 'block-wp-login'); ?></a></p>

</div>

<script type="text/javascript">

    jQuery(document).on('click', '.bwpl-notice .notice-dismiss', function() {

	    jQuery.ajax({

    	    url: ajaxurl,
    	    data: {

        		action: 'dismiss_bwpl_notice_handler',
        		security: '<?= wp_create_nonce('bwpl-ajax-nonce'); ?>'

    	    }

    	});

    });

</script>

<?php

                }

            }

        }

        function bwpl_ajax_notice_handler() {

            check_ajax_referer('bwpl-ajax-nonce','security');

            if (current_user_can('manage_options')) {

                $plugin_data = get_plugin_data(__FILE__);
                update_user_meta(get_current_user_id(), 'bwpl-notice-dismissed', $plugin_data['Version']);

            }

        }

        function bwpl_activate_upgrade() {

        	if (isset($_GET['activate-bwpl']) && $_GET['activate-bwpl'] == 'true' && check_admin_referer('bwpl_activate') && current_user_can('manage_options')) {

                $http_url = 'https://webd.uk/activate/';
                $http_args = array(
                    'timeout' => 15,
                    'body' => array(
                        'url' => ((isset($_SERVER['HTTPS']) ? "https" : "http") . '://' . $_SERVER['HTTP_HOST']),
                        'plugin' => 'block-wp-login'
                    )
                );
                $request = wp_remote_post($http_url, $http_args);

                if (is_wp_error($request)) {

					delete_option('bwpl_purchased');
                    add_action('admin_notices', array($this, 'bwpl_upgrade_failed_cannot_connect_notice'));

                } elseif (isset($request['body']) && $request['body'] == 'True') {

					update_option('bwpl_purchased', true);

				} else {

					delete_option('bwpl_purchased');
                    add_action('admin_notices', array($this, 'bwpl_upgrade_failed_notice'));

				}

        	}

        }

        function bwpl_upgrade_failed_notice() {

?>

<div class="notice notice-error">

<p><strong><?php _e('Block wp-login Upgrade Activation Error', 'block-wp-login'); ?></strong><br />
<?= sprintf(wp_kses(__('Please <a href="%s">purchase an upgrade</a> first. If you have already purchased an upgrade for this plugin, please contact us so we can investigate the issue.', 'block-wp-login'), array('a' => array('href' => array()))), esc_url($this->bwpl_upgrade_link)); ?>
</p>

</div>

<?php

        }

        function bwpl_upgrade_failed_cannot_connect_notice() {

?>

<div class="notice notice-error">

<p><strong><?php _e('Block wp-login Upgrade Activation Error', 'block-wp-login'); ?></strong><br />
<?php
        _e('The upgrade has failed because your website cannot connect to webd.uk to confirm your purchase. Please contact your Service provider to ask them to unblock webd.uk and if they cannot help you please contact us so we can investigate further.', 'block-wp-login');
?>
</p>

</div>

<?php

        }

		function bwpl_configure_slug() {

			if (isset($_POST['bwpl_nonce']) && wp_verify_nonce($_POST['bwpl_nonce'], 'bwpl_slug_change') && isset($_POST['bwpl_slug']) && current_user_can('manage_options')) {

				$this->bwpl_new_slug = trim(sanitize_key(wp_strip_all_tags($_POST['bwpl_slug'])));
				update_option('bwpl_ajax', trim(sanitize_key(wp_strip_all_tags($_POST['bwpl_ajax']))));
				update_option('bwpl_cron', trim(sanitize_key(wp_strip_all_tags($_POST['bwpl_cron']))));
				update_option('bwpl_xmlrpc', trim(sanitize_key(wp_strip_all_tags($_POST['bwpl_xmlrpc']))));
				update_option('bwpl_robots', trim(sanitize_key(wp_strip_all_tags($_POST['bwpl_robots']))));

				if ($this->bwpl_new_slug == '') {

					$this->bwpl_uninstall();

				} else {

					$this->bwpl_uninstall();
					$this->bwpl_install();

				}

				update_option('bwpl_slug', $this->bwpl_new_slug);
				add_filter('wp_redirect', array($this, 'bwpl_change_wp_redirect_login_url'), 10, 2);
				add_filter('logout_url', array($this, 'bwpl_change_logout_url'));
				add_filter('lostpassword_url', array($this, 'bwpl_change_logout_url'));

                $daf_options = get_option('daf_options');

                if (isset($daf_options['enable_firewall']) && $daf_options['enable_firewall']) {

                    global $daf;

                    if (method_exists($daf, 'daf_create_htaccess') && is_callable(array($daf, 'daf_create_htaccess')) && method_exists($daf, 'daf_remove_rules') && is_callable(array($daf, 'daf_remove_rules')) && method_exists($daf, 'daf_inject_rules') && is_callable(array($daf, 'daf_inject_rules'))) {

                        $daf_htaccess = $daf->daf_create_htaccess();

                        if ($daf_htaccess) {

                            if ($daf->daf_remove_rules()) {

                                $daf->daf_inject_rules($daf_htaccess);

                            }

            			}

                    }

                }

			}

			add_settings_section('bwpl', __('Block wp-login', 'block-wp-login'), array($this, 'bwpl_settings_title'), 'permalink');
			add_settings_field('bwpl_slug', __('Login address', 'block-wp-login'), array($this, 'bwpl_settings_html'), 'permalink', 'bwpl', array('label_for' => 'bwpl_slug'));
			register_setting('permalink', 'bwpl_slug', 'strval');

		}

		function bwpl_settings_title() {

			?>
			<p><?php _e('Use the options below to completely block access to wp-login.php and create a new secret login address.', 'block-wp-login'); ?></p>
			<?php

		}

		function bwpl_settings_html() {

            wp_nonce_field('bwpl_slug_change', 'bwpl_nonce');

			if (get_option('bwpl_purchased')) {

				?>
				<input id="bwpl_slug" name="bwpl_slug" type="text" class="regular-text code" value="<?php echo get_option('bwpl_slug'); ?>" onkeydown="if (this.value != '') { document.getElementById('bwpl_ajax').disabled=false; document.getElementById('bwpl_cron').disabled=false; document.getElementById('bwpl_xmlrpc').disabled=false; document.getElementById('bwpl_robots').disabled=false; } else { document.getElementById('bwpl_ajax').disabled=true; document.getElementById('bwpl_cron').disabled=true; document.getElementById('bwpl_xmlrpc').disabled=true; document.getElementById('bwpl_robots').disabled=true; }" /> <a href="https://webd.uk/block-wp-login/#wp-login" class="dashicons-before dashicons-editor-help" style="text-decoration: none;"></a>
				<?php

			} else {

				if (get_option('bwpl_slug') == '') {

					$characters = 'abcdefghijklmnopqrstuvwxyz';
					$randomString = '';
					for ($i = 0; $i < 8; $i++) {
						$randomString .= $characters[rand(0, strlen($characters) - 1)];
					}

				} else {

					$randomString = get_option('bwpl_slug');

				}

?>

				<input type="hidden" name="bwpl_slug" value="" /><input id="bwpl_slug" name="bwpl_slug" type="checkbox" value="<?php echo $randomString; ?>"<?php if (get_option('bwpl_slug') != '') { echo(' checked'); } ?> onchange="if (this.checked) { if (!confirm('<?php _e('WARNING! DO NOT LOCK YOURSELF OUT! Your new login address will be', 'block-wp-login'); ?> <?php echo get_site_url(null, ($randomString . '/')); ?>')) { this.checked = false; } } if (this.checked) { document.getElementById('bwpl_ajax').disabled=false; document.getElementById('bwpl_cron').disabled=false; document.getElementById('bwpl_xmlrpc').disabled=false; document.getElementById('bwpl_robots').disabled=false; } else { document.getElementById('bwpl_ajax').disabled=true; document.getElementById('bwpl_ajax').checked=false; document.getElementById('bwpl_cron').disabled=true; document.getElementById('bwpl_cron').checked=false; document.getElementById('bwpl_xmlrpc').disabled=true; document.getElementById('bwpl_xmlrpc').checked=false; document.getElementById('bwpl_robots').disabled=true; document.getElementById('bwpl_robots').checked=false; }" /> <a href="https://webd.uk/block-wp-login/#wp-login" class="dashicons-before dashicons-editor-help" style="text-decoration: none;"></a>

				<p><a href="<?= $this->bwpl_upgrade_link; ?>" title="<?php _e('Upgrade Block wp-login', 'block-wp-login'); ?>"><?php _e('Upgrade now for &pound;9.99 to choose your own login address', 'block-wp-login'); ?></a>.</p>

<?php

			}

				?>
                <p><strong><?php _e('Current Login URL', 'block-wp-login'); ?>:</strong> <?php
				if (get_option('bwpl_slug') == '') {
					echo get_site_url(null, 'wp-login.php');
				} else {
					echo get_site_url(null, (get_option('bwpl_slug') . '/'));
				} ?></p>
				<p><strong><?= __('Please Note', 'block-wp-login'); ?>:</strong> <?php printf(
            __('The following options are due to be removed on the next plugin update as they are now covered by our new plugin "%s".', 'block-wp-login'),
            '<a href="' . admin_url('plugin-install.php?s=deny-all-firewall&tab=search&type=term') . '" title="' . __('Deny All Firewall', 'block-wp-login') . '">' . __('Deny All Firewall', 'block-wp-login') . '</a>'
        ); ?></p>
				<p><input type="hidden" name="bwpl_ajax" value="" /><input id="bwpl_ajax" name="bwpl_ajax" type="checkbox" value="true"<?php if (get_option('bwpl_ajax') != '') { echo(' checked'); } ?><?php if (get_option('bwpl_slug') == '') { echo(' disabled'); } ?> /> <?php _e('Block admin-ajax.php (except from /wp-admin/)', 'block-wp-login'); ?> <a href="https://webd.uk/block-wp-login/#admin-ajax" class="dashicons-before dashicons-editor-help" style="text-decoration: none;"></a><br />
				<input type="hidden" name="bwpl_cron" value="" /><input id="bwpl_cron" name="bwpl_cron" type="checkbox" value="true"<?php if (get_option('bwpl_cron') != '') { echo(' checked'); } ?> onchange="if (this.checked) { if (!confirm('<?php _e('WARNING! Blocking wp-cron.php will stop posting of scheduled posts as well other Wordpress core features.', 'block-wp-login'); ?>')) { this.checked = false; } }"<?php if (get_option('bwpl_slug') == '') { echo(' disabled'); } ?> /> <?php _e('Block wp-cron.php', 'block-wp-login'); ?> <a href="https://webd.uk/block-wp-login/#wp-cron" class="dashicons-before dashicons-editor-help" style="text-decoration: none;"></a><br />
				<input type="hidden" name="bwpl_xmlrpc" value="" /><input id="bwpl_xmlrpc" name="bwpl_xmlrpc" type="checkbox" value="true"<?php if (get_option('bwpl_xmlrpc') != '') { echo(' checked'); } ?> onchange="if (this.checked) { if (!confirm('<?php _e('WARNING! Blocking xmlrpc.php will stop posting by remote clients as well other features.', 'block-wp-login'); ?>')) { this.checked = false; } }"<?php if (get_option('bwpl_slug') == '') { echo(' disabled'); } ?> /> <?php _e('Block xmlrpc.php', 'block-wp-login'); ?> <a href="https://webd.uk/block-wp-login/#xmlrpc" class="dashicons-before dashicons-editor-help" style="text-decoration: none;"></a><br />
				<input type="hidden" name="bwpl_robots" value="" /><input id="bwpl_robots" name="bwpl_robots" type="checkbox" value="true"<?php if (get_option('bwpl_robots') != '') { echo(' checked'); } ?><?php if (get_option('bwpl_slug') == '') { echo(' disabled'); } ?> /> <?php _e('Block robots.txt', 'block-wp-login'); ?> <a href="https://webd.uk/block-wp-login/#robots" class="dashicons-before dashicons-editor-help" style="text-decoration: none;"></a></p>
				<?php

		}

		function bwpl_send_emails($new_version) {

			$blogusers = get_users('role=Administrator');
			$admin_emails = array();

			foreach ($blogusers as $user) {
				if ($user->user_email != '') {
					$this->bwpl_send_email($user->user_email, $new_version);
					array_push($admin_emails, $user->user_email);
				}
			}

			if (get_bloginfo('admin_email') != "" && !in_array(get_bloginfo('admin_email'),$admin_emails)) {
				$this->bwpl_send_email(get_bloginfo('admin_email'), $new_version);
			}

		}

		function bwpl_install($new_version = false) {

			$this->bwpl_send_emails($new_version);

			if (file_exists(webdCommon::get_home_path() . 'wp-login.php')) {

				$content = file_get_contents(webdCommon::get_home_path() . 'wp-login.php');
				$content_chunks = explode('wp-login.php', $content);
				$content = implode($this->bwpl_new_slug . '-wp-login.php', $content_chunks);

				if ((!file_exists(webdCommon::get_home_path() . $this->bwpl_new_slug . '-wp-login.php') && is_writable(webdCommon::get_home_path())) || is_writable(webdCommon::get_home_path() . $this->bwpl_new_slug . '-wp-login.php')) {

					file_put_contents(webdCommon::get_home_path() . $this->bwpl_new_slug . '-wp-login.php', $content);

				}

			}

			if ((!file_exists(webdCommon::get_home_path() . '.htaccess') && is_writable(webdCommon::get_home_path())) || is_writable(webdCommon::get_home_path() . '.htaccess')) {

				$markerdata = explode("\n", implode('', file(webdCommon::get_home_path() . '.htaccess')));
				$found = false;
				$newdata = '';

				foreach ($markerdata as $line) {

					if (!$found) {

						$newdata .= "# BEGIN BlockWPLogin\n";
						$newdata .= "<IfModule mod_rewrite.c>\n";
						$newdata .= "RewriteEngine On\n";

                        $newdata .= "RewriteCond %{QUERY_STRING} \"^action=postpass$\"
RewriteRule \"^" . str_replace('.', '\.', substr(site_url('wp-login.php', 'relative'), 1)) . "$\" " . str_replace('.', '\.', site_url($this->bwpl_new_slug . '-wp-login.php', 'relative')) . " [QSA,L]
";

						$newdata .= "RewriteRule \"^" . str_replace('.', '\.', substr(site_url('wp-login.php', 'relative'), 1)) . "\" - [F]\n";

						if (get_option('bwpl_ajax') == 'true') {

							$newdata .= 'RewriteCond %{HTTP_REFERER} !^' . str_replace('.', '\.', admin_url()) . " [NC]\n";
							$newdata .= "RewriteRule \"^" . str_replace('.', '\.', substr(admin_url('admin-ajax.php', 'relative'), 1)) . "\" - [F]\n";

						}

						if (get_option('bwpl_cron') == 'true') { $newdata .= "RewriteRule \"^" . str_replace('.', '\.', substr(site_url('wp-cron.php', 'relative'), 1)) . "\" - [F]\n"; }
						if (get_option('bwpl_xmlrpc') == 'true') { $newdata .= "RewriteRule \"^" . str_replace('.', '\.', substr(site_url('xmlrpc.php', 'relative'), 1)) . "\" - [F]\n"; }
						if (get_option('bwpl_robots') == 'true') { $newdata .= "RewriteRule \"^" . str_replace('.', '\.', substr(site_url('robots.txt', 'relative'), 1)) . "\" - [F]\n"; }
						$newdata .= "RewriteRule \"^$this->bwpl_new_slug/?$\" " . str_replace('.', '\.', site_url($this->bwpl_new_slug . '-wp-login.php', 'relative')) . " [QSA,L]\n";
						$newdata .= "</IfModule>\n";
						$newdata .= "# END BlockWPLogin\n\n";
						$newdata .= "$line\n";
						$found = true;

					} else {

						$newdata .= "$line\n";

					}

				}

				$f = @fopen(webdCommon::get_home_path() . '.htaccess', 'w');
				fwrite($f, $newdata);

			}

			update_option('bwpl_wp_version', get_bloginfo('version'));

		}

		function bwpl_setup_admin_notice() {

			?>
			<div class="notice notice-success">
			<p><strong><?php _e('Block wp-login', 'block-wp-login'); ?></strong> <?php _e('activated.', 'block-wp-login'); ?> <a href="<?= admin_url('options-permalink.php'); ?>"><?php _e('Configure the plugin here', 'block-wp-login'); ?></a>.</p>
			</div>
			<?php

		}

		function bwpl_uninstall() {

			if (is_writable(webdCommon::get_home_path() . '.htaccess')) {

				$markerdata = explode("\n", implode('', file(webdCommon::get_home_path() . '.htaccess')));
				$found = false;
				$blank_line = false;
				$newdata = '';

				foreach ($markerdata as $line) {

						if ($blank_line == true && $line == '') {

							$found = true;

						}

						if ($blank_line == true && $line != '') {

							$found = false;

						}

						if ($line != '') {

							$blank_line = false;

						} else {

							$blank_line = true;

						}

						if ($line == '# BEGIN BlockWPLogin') {

							$found = true;

						}

						if (!$found) {

							$newdata .= "$line\n";

						}

						if ($line == '# END BlockWPLogin') {

							$found = false;

						}

				}

				$f = @fopen(webdCommon::get_home_path() . '.htaccess', 'w');
				fwrite($f, $newdata);

			}

			add_filter('logout_url', array($this, 'bwpl_reset_logout_url'));
			add_filter('lostpassword_url', array($this, 'bwpl_reset_logout_url'));

			if (is_writable(webdCommon::get_home_path() . get_option('bwpl_slug') . '-wp-login.php') && get_option('bwpl_slug') != '') {

				unlink(webdCommon::get_home_path() . get_option('bwpl_slug') . '-wp-login.php');

			}

			update_option('bwpl_slug', '');

		}

		function bwpl_change_wp_redirect_login_url($location, $status) {

            if (current_user_can('manage_options') && strpos($location, '/wp-login.php?redirect_to=') !== false && strpos($location, 'action=confirm_admin_email') !== false) {

    			$location = str_replace('wp-login.php', get_option('bwpl_slug') . '-wp-login.php', $location);

            }

			return $location;

		}

		function bwpl_change_logout_url($login_url) {

			$url = str_replace('wp-login', get_option('bwpl_slug') . '-wp-login', $login_url);
			return $url;

		}

		function bwpl_reset_logout_url($login_url) {

			$url = str_replace(get_option('bwpl_slug') . '-wp-login', 'wp-login', $login_url);
			return $url;

		}

		function bwpl_add_plugin_settings_link($links) {

			$settings_links[] = '<a href="' . admin_url('options-permalink.php') . '" title="' . __('Settings', 'block-wp-login') . '">' . __('Settings', 'block-wp-login') . '</a>';

            if (!get_option('bwpl_purchased')) {

                $settings_links[] = '<a href="' . $this->bwpl_upgrade_link . '" title="' . __('Upgrade Block wp-login', 'block-wp-login') . '" style="color: orange; font-weight: bold;">' . __('Upgrade', 'block-wp-login') . '</a>';
                $settings_links[] = '<a href="' . wp_nonce_url('?activate-bwpl=true', 'bwpl_activate') . '" id="bwpl_activate_upgrade" title="' . __('Activate Upgrade', 'block-wp-login') . '" onclick="jQuery(this).append(&#39; <img src=&#34;/wp-admin/images/loading.gif&#34; style=&#34;float: none; width: auto; height: auto;&#34; />&#39;); setTimeout(function(){document.getElementById(\'bwpl_activate_upgrade\').removeAttribute(\'href\');},1); return true;">' . __('Activate Upgrade', 'block-wp-login') . '</a>';

            } else {

                $settings_links[] = '<strong style="color: green; display: inline;">' . __('Upgraded', 'block-wp-login') . '</strong>';

            }

			return array_merge($settings_links, $links);

		}

		function bwpl_send_email($recipient, $new_version) {

            if ($new_version == false) {

    			$message = __('Your Wordpress login URL has been changed:', 'block-wp-login') . "\r\n\r\n";

            } else {

			    $message = __('A new version of Wordpress has been detected so we have reinstalled "Block wp-login" and here is a reminder of your login URL:', 'block-wp-login') . "\r\n\r\n";

            }

			$message .= get_site_url(null, ($this->bwpl_new_slug . '/')) . "\r\n\r\n";
			$message .= __('Make sure you save this email and / or bookmark this address so you don\'t get locked out!', 'block-wp-login') . "\r\n\r\n";
			$message .= __('Contact us if you are having trouble with Wordpress https://webd.uk', 'block-wp-login') . "\r\n\r\n";
			$message .= __('If you like our plugin please give it a good review on https://wordpress.org/support/plugin/block-wp-login/reviews/', 'block-wp-login') . "\r\n\r\n";

			if (is_multisite()) {

				$blogname = get_network()->site_name;

			} else {

				$blogname = wp_specialchars_decode(get_option('blogname'), ENT_QUOTES);

			}

            if ($new_version == false) {

		    	$title = sprintf(__('[%s] Wordpress Login Changed', 'block-wp-login'), $blogname);

            } else {

		    	$title = sprintf(__('[%s] Wordpress Login Reminder', 'block-wp-login'), $blogname);

            }

			if (!wp_mail($recipient, wp_specialchars_decode($title), $message)) {

				add_action('admin_notices', array($this, 'bwpl_admin_notice_email_html'));

			}

		}

		function bwpl_admin_notice_email_html() {

			?>
			<div class="notice notice-error">
			<p><strong><?php _e('Block wp-login', 'block-wp-login'); ?></strong> <?php _e('activated email could not be sent', 'block-wp-login'); ?>.</p>
			</div>
			<?php

		}

		function bwpl_new_wordpress_version() {

			$bwpl_old_slug = get_option('bwpl_slug');
			$this->bwpl_uninstall();
			$this->bwpl_new_slug = $bwpl_old_slug;
			$this->bwpl_install(true);
			update_option('bwpl_slug', $bwpl_old_slug);

		}

	}

    if (!class_exists('webdCommon')) {

        require_once(dirname(__FILE__) . '/includes/class-webd.php');

    }

	$Block_wp_login = new bwpl_class();

}

?>
