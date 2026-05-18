<?php
/*
Plugin Name: Tainacan Restrictive Taxonomy
Description: Plugin for defining a Tainacan taxonomy that can be used to restrict users access to items based on term values.
Version: 0.0.3
Author: mateuswetah
Text Domain: tainacan-restrictive-taxonomy
Requires Plugins: tainacan
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html
*/

const TAINACAN_RESTRICTIVE_TAXONOMY_VERSION = '0.0.3';

// Avoids direct access to the file
defined( 'ABSPATH' ) or die( 'No script kiddies please!' );

require_once __DIR__ . '/traits/singleton.php';
require_once __DIR__ . '/inc/class-restrictive-taxonomy-settings.php';
require_once __DIR__ . '/inc/class-user-taxonomy-manager.php';
require_once __DIR__ . '/inc/class-taxonomy-terms-pagination.php';
require_once __DIR__ . '/inc/class-restrictive-taxonomy.php';

// Initialize the main plugin class
Tainacan_Restrictive_Taxonomy\Restrictive_Taxonomy::get_instance();