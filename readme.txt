=== DSers Store Connector for WooCommerce ===
Contributors: tengfei06, dserspro
Donate link: https://www.dsers.com/
Tags: dropshipping, store connector, fulfillment, shipping notifications, order tracking
Requires at least: 4.7
Tested up to: 7.1
Requires PHP: 8.2
Stable tag: 1.6.7
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Connect WooCommerce to DSers, check the store connection, and send shipping notifications with tracking details.

== Development ==

The Vue source is included in `src/`, along with the Webpack configuration in
`build/` and `config/`. From a local copy of the extracted package, use Node.js 22
and run the following commands to rebuild the JavaScript and CSS. The two images
are stored once in the ZIP so the package stays below 2 MB.

`cp static/img/permalinks.png src/assets/permalinks.png`
`cp static/img/wp-logo.png src/assets/wp-logo.png`
`cp build/babelrc.json .babelrc`
`cp build/postcssrc.js .postcssrc.js`
`cp build/eslintrc.js .eslintrc.js`
`npm ci --ignore-scripts`
`NODE_OPTIONS=--openssl-legacy-provider npm run build`

== Description ==

DSers Store Connector for WooCommerce connects your store to the DSers service.
Use the DSers menu in WordPress to start store authorization, check or refresh
an existing connection,
and open the DSers dashboard. When shipping notifications are enabled in DSers,
WordPress sends customers shipping confirmations through your store's email
service. These emails can include tracking details supplied by DSers.

Product sourcing, supplier selection, product imports, and bulk order management
are available in the DSers dashboard after connecting your store. This integration
is developed and maintained by DSers for use with WooCommerce.

== External service ==

The plugin integrates with DSers, a service at https://www.dsers.com/. A DSers
account and an authorized WooCommerce store are required to use the integration.

* **Connecting a store:** Connect opens the DSers login page. The store
  administrator completes WooCommerce authorization in the DSers connection flow.
  DSers uses the store URL and the WooCommerce API access approved by that
  administrator to connect to the store.
* **Checking the connection:** When a WooCommerce administrator clicks Check
  connection, the plugin sends the store URL and either a short-lived signature
  derived from the existing WooCommerce authorization or a DSers-issued connection
  grant to https://woo-api-gw.dsers.com/. It remembers the administrator's choice
  for that store URL and checks again on later visits to the DSers admin page.
  DSers returns the connection state and, when connected, the linked account
  email. This check does not send the WooCommerce API secret or any order or
  buyer information.
* **Sending shipping confirmations:** When shipping confirmations are enabled
  in DSers, DSers sends WordPress the buyer's email address, the selected
  template language, the HTML message including any tracking details, and any
  supplied sender and reply-to addresses. The request includes the existing
  WooCommerce API secret so the plugin can verify the caller. The key must have
  write access and belong to an existing user who can manage WooCommerce.
  WordPress sends the message through the site's configured mail service.

* [DSers Privacy Policy](https://www.dsers.com/privacy)
* [DSers Terms of Service](https://www.dsers.com/terms-of-service)

== Installation ==

1. Install and activate WooCommerce. WooCommerce 4.0 or later is required.
2. In WordPress, set the permalink structure to Post name.
3. Install and activate the plugin, then open DSers in the WordPress admin menu.
4. Connect the store in DSers or use Check connection for an already authorized store.
5. To use shipping confirmations, enable them in the DSers fulfillment settings.

== Screenshots ==

1. DSers Import List with a WooCommerce publishing example.
2. Product sourcing across AliExpress, Alibaba, and 1688 in the DSers dashboard.
3. Supplier recommendations and product mapping in the DSers dashboard.
4. Inventory and price update settings in DSers.
5. Bulk product publishing and order placement in DSers.
6. DSers Linkup 2026 event cover.

== Changelog ==

= 1.6.7 =

* Open the WooCommerce installation page when connecting a store for the first time.
* Open DSers Application Management to renew an existing connection.
* Detect a new connection after a previous binding for the same store was disconnected.
* Refresh the WordPress.org plugin banner and gallery.

= 1.6.6 =

* Match the translation domain to the approved WordPress.org directory slug.

= 1.6.5 =

* Rename the plugin to DSers Store Connector for WooCommerce and describe its store connection and shipping notification features.
* Add the submitting developer to the contributors list.
* Exclude WordPress.org directory banners, icons, and screenshots from installation packages.
* Verify shipping notification keys have write access and an existing WooCommerce manager as their owner, while reusing existing store authorization.
* Keep the Test package readme name consistent with its plugin header.

= 1.6.4 =

* Match the updated WordPress.org directory slug in the translation domain.

= 1.6.3 =

* Match the WordPress.org directory slug in translation calls and the plugin metadata.
* Prefix the internal plugin file constant consistently.

= 1.6.2 =

* Restore the missing 1.6.1 changelog in the plugin package.
* Update the plugin listing copy and clarify which features run in the DSers service.

= 1.6.1 =

* Validate shipping notification recipients and filter message HTML and headers before sending.
* Document the data exchanged when connecting a store, checking its status, and sending shipping emails.
* Keep installation packages below 2 MB by storing the permalink illustration once.

= 1.6.0 =

* Added manual refresh for the DSers connection status.
* Updated connection verification to reuse existing store authorization without sending the WooCommerce key in the URL.
