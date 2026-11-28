<?php

namespace DSERS_WOO_ALI;

class DSERS_WOO_ALI_API {
	private $plugin;
	public function __construct( \DSERS_WOO_ALI\DSERS_WOO_ALI_Plugin $plugin) {
		$this->plugin = $plugin;
    }

    public function run() {
        // TODO INIT
        $API = new \DSERS_WOO_ALI\API\DSERS_WOO_ALI_API_Admin($this->plugin);
        $API->run();
    }
}