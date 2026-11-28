<?php

namespace DSERS_WOO_ALI;

class DSERS_WOO_ALI_EMAIL
{
    public function DSERS_WOO_ALI_EMAIL_REGISTER_ROUTES()
    {
        $version = 'v1';
        $namespace = 'dsers/' . $version;

        register_rest_route($namespace, '/email', array(
            array(
                'methods' => 'GET',
                'callback' => array($this, 'DSERS_WOO_ALI_EMAIL_Get_Status'),
                'permission_callback' => '__return_true'
            ),
            array(
                'methods' => 'POST',
                'callback' => array($this, 'DSERS_WOO_ALI_EMAIL_Send_Email'),
                'permission_callback' => '__return_true'
            ),
        ));
    }

    public function DSERS_WOO_ALI_EMAIL_Get_Status(\WP_REST_Request $request)
    {
        // $params = $request->get_params();
        $response = array(
            'email' => true,
        );
        return new \WP_REST_Response($response, 200);
    }

    public function DSERS_WOO_ALI_EMAIL_Send_Email(\WP_REST_Request $request)
    {
        $data = $request->get_json_params();
        $secret = $data['secret'] ?? '';
        $sec = $this->DSERS_WOO_ALI_EMAIL_Get_WC_Secret();
        $status = 401;
        if (is_string($secret) && '' !== $secret && $this->mail_key_can_send($secret)) {
            if ($sec && hash_equals($sec->consumer_secret, $secret)) {
                $status = 200;
            } elseif (DSERS_WOO_PLUGIN_TEST_BUILD) {
                $status = Common\DSERS_WOO_ALI_COMMON_Plugin::ds_woo_verifyLegacyTestMailKey($secret);
            }
        }
        if (200 !== $status) {
            $resp = array(
                'email' => false,
            );
            return new \WP_REST_Response($resp, $status);
        }

        $recipient = $this->mailbox($data['to'] ?? null);
        $message = $data['message'] ?? null;
        if (null === $recipient || !is_string($message) || '' === trim($message)) {
            return new \WP_REST_Response(array('email' => false), 400);
        }

        $name = sanitize_text_field(get_bloginfo('name'));
        $language = $data['subject'] ?? 'en';
        $subject = match ($language) {
            'fr' => 'Votre commande pour ' . $name . ' a été envoyé.',
            'pt' => 'Seu pedido de ' . $name . ' foi enviado.',
            'de' => 'Ihre Bestellung auf ' . $name . ' ist jetzt abgeschlossen.',
            'nl' => 'Uw ' . $name . ' order / item is verzonden.',
            default => 'Your ' . $name . ' order has been shipped.',
        };
        $headers = $this->shipping_headers($data['headers'] ?? array());
        $result = $this->DSERS_WOO_ALI_EMAIL_WP_MAIL($recipient['address'], $subject, wp_kses_post($message), $headers, '');

        $response = array(
            'email' => $result,
        );
        return new \WP_REST_Response($response, 200);
    }

    private function mail_key_can_send($secret)
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Check current WooCommerce key permissions without caching credentials.
        $key = $wpdb->get_row($wpdb->prepare(
            "SELECT user_id, permissions FROM {$wpdb->prefix}woocommerce_api_keys WHERE consumer_secret = %s LIMIT 1",
            $secret
        ));
        if (!$key || !in_array($key->permissions, array('write', 'read_write'), true)) {
            return false;
        }
        $user = get_userdata((int) $key->user_id);
        return $user && user_can($user, 'manage_woocommerce');
    }

    private function mailbox($value)
    {
        if (!is_string($value) || preg_match('/[\x00-\x1f\x7f]/', $value)) {
            return null;
        }

        $address = trim($value);
        $name = '';
        // DSers may send a display name with the single buyer address.
        if (preg_match('/\A([^<>@]*)<([^<>]+)>\z/', $address, $parts)) {
            $name = sanitize_text_field(trim($parts[1], " \""));
            $address = trim($parts[2]);
        }

        return is_email($address) ? array('name' => $name, 'address' => $address) : null;
    }

    private function shipping_headers($input)
    {
        $headers = array();
        foreach ((array) $input as $line) {
            if (!is_string($line) || !preg_match('/\A(From|Reply-To):([^\x00-\x1f\x7f]+)\z/i', $line, $parts)) {
                continue;
            }
            $sender = $this->mailbox($parts[2]);
            if (null === $sender) {
                continue;
            }
            $header = 0 === strcasecmp($parts[1], 'From') ? 'From' : 'Reply-To';
            $mailbox = '' === $sender['name'] ? $sender['address'] : $sender['name'] . ' <' . $sender['address'] . '>';
            $headers[$header] = $header . ': ' . $mailbox;
        }

        return array_values($headers);
    }

    public function DSERS_WOO_ALI_EMAIL_WP_MAIL($to, $subject, $message, $headers, $attachments)
    {
        add_filter('wp_mail_from_name', array($this, 'DSERS_WOO_ALI_EMAIL_WPMAIL_From_Name'));
        add_filter('wp_mail_content_type', array($this, 'DSERS_WOO_ALI_EMAIL_WPDOCS_SET_HTML_MAIL_CONTENT_TYPE'));
        try {
            return wp_mail($to, $subject, $message, $headers, $attachments);
        } finally {
            remove_filter('wp_mail_from_name', array($this, 'DSERS_WOO_ALI_EMAIL_WPMAIL_From_Name'));
            remove_filter('wp_mail_content_type', array($this, 'DSERS_WOO_ALI_EMAIL_WPDOCS_SET_HTML_MAIL_CONTENT_TYPE'));
        }
    }

    public function DSERS_WOO_ALI_EMAIL_WPDOCS_SET_HTML_MAIL_CONTENT_TYPE()
    {
        return 'text/html';
    }

    public function DSERS_WOO_ALI_EMAIL_WPMAIL_From_Address()
    {
        if (!empty((string)get_option('woocommerce_email_from_address'))) {
            return (string)get_option('woocommerce_email_from_address');
        }
        return (string)get_option('admin_email');
    }

    public function DSERS_WOO_ALI_EMAIL_WPMAIL_From_Name()
    {
        return get_bloginfo('name');
    }

    public function DSERS_WOO_ALI_EMAIL_Get_WC_Secret()
    {
        global $wpdb;

        if (DSERS_WOO_PLUGIN_TEST_BUILD) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Validate against the current WooCommerce key.
            return $wpdb->get_row($wpdb->prepare(
                "SELECT consumer_secret
                 FROM `{$wpdb->prefix}woocommerce_api_keys`
                 WHERE description = %s OR description LIKE %s ORDER BY key_id DESC LIMIT 1",
                'DSers Test', $wpdb->esc_like('DSers Test - API (') . '%)'
            ));
        }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Validate against the current WooCommerce key.
        return $wpdb->get_row($wpdb->prepare(
            "SELECT consumer_secret
             FROM `{$wpdb->prefix}woocommerce_api_keys`
             WHERE description LIKE %s AND description <> %s AND description NOT LIKE %s ORDER BY key_id DESC LIMIT 1",
            '%' . $wpdb->esc_like('DSers') . '%', 'DSers Test', $wpdb->esc_like('DSers Test - API (') . '%)'
        ));
    }
}
