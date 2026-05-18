<?php

namespace Tainacan_Restrictive_Taxonomy;

// Prevent direct access to the file
defined( 'ABSPATH' ) or die( 'No script kiddies please!' );

trait Singleton {

	protected static $instance;

	final public static function get_instance() {
		return isset(static::$instance)
			? static::$instance
			: static::$instance = new static;
	}

	final private function __construct() {
		$this->init();
	}

	protected function init() {}
}