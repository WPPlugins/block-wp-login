<?php

if (!class_exists('webdCommon')) {

	class webdCommon {

		public static function get_home_path() {

            if (!function_exists('get_home_path')) {

                require_once(ABSPATH . 'wp-admin/includes/file.php');

            }

            return get_home_path();

		}

	}

}

?>
