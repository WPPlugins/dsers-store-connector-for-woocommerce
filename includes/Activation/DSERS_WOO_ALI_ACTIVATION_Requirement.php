<?php

namespace DSERS_WOO_ALI\Activation;

class DSERS_WOO_ALI_ACTIVATION_Requirement {
    private static $object = null;
    private $plugin;
    
	public function __construct( \DSERS_WOO_ALI\DSERS_WOO_ALI_Plugin $plugin) {
		self::$object = $this;
		$this->plugin = $plugin;
    }
    
    /** 
     * check woocommerce plugin is installed and activated.
     * 
     * **/
    private function ds_woo_isWooCommerceActiveted() {
        if (is_plugin_active('woocommerce/woocommerce.php')) {
			return true;
		}

		return false;
    }

    private function ds_woo_deactivePlugin() {
        if (current_user_can('activate_plugins') && is_plugin_active(self::$object->plugin->ds_woo_getPrefix())) {
			deactivate_plugins(plugin_basename(self::$object->plugin->ds_woo_getPrefix()));
			unset( $_GET['activate'] );
		}
    }

    public function ds_woo_disablePluginOnRequirementFail() {
        if (!self::$object->ds_woo_isWooCommerceActiveted()) {
            self::$object->ds_woo_deactivePlugin();
            add_action( "admin_head", function(){
                    // 需要发送通知告知用户 DSers 插件被disable
                    self::ds_woo_notifyUser(
                        __('DSers Plugin', 'dsers-store-connector-for-woocommerce'),
                        __('Install and activate WooCommerce before activating DSers.', 'dsers-store-connector-for-woocommerce')
                    );
            });
        }
    }

    public static function ds_woo_notifyUser( $title, $message) {
		echo '<div class="error">
			    <p>' .
				 esc_html($title)
			  . '</p>
			    <p>
		         <b>Error: </b>' . esc_html($message)
			  . '</p>
		     </div>';
	}

    public function run() {
        add_action('admin_init',array($this,'ds_woo_disablePluginOnRequirementFail'));
    }
}
