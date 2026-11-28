<?php

namespace DSERS_WOO_ALI;

class DSERS_WOO_PLUGIN_ADMIN {

    private $plugin;
	public function __construct( \DSERS_WOO_ALI\DSERS_WOO_ALI_Plugin $plugin) {
		$this->plugin = $plugin;
    }

    public function run() {
        $res = new \DSERS_WOO_ALI\Admin\DSERS_WOO_ALI_ADMIN_Resource($this->plugin);
        $res->run();
        $menu = new \DSERS_WOO_ALI\Admin\DSERS_WOO_ALI_ADMIN_Menu($this->plugin);
        $menu->run();
    }
}