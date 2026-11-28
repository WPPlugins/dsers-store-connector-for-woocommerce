<?php

namespace DSERS_WOO_ALI;

class DSERS_WOO_ALI_Common
{
    private $plugin;
    public function __construct(\DSERS_WOO_ALI\DSERS_WOO_ALI_Plugin $plugin)
    {
        $this->plugin = $plugin;
    }

    public function run()
    {
        $Comm = new \DSERS_WOO_ALI\Common\DSERS_WOO_ALI_COMMON_Plugin($this->plugin);
        $Comm->run();
    }
}
