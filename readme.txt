=== WooCommerce Tpay ===
Plugin Name: WooCommerce Tpay
Plugin URI: https://21t.cc/
Description: Accept UPI, QR, cards, and cryptocurrency payments in WooCommerce via Tpay.
Version: 2.1.1
Author: Tpay
Author URI: https://21t.cc/
License: GNU General Public License v3.0
License URI: http://www.gnu.org/licenses/gpl-3.0.html
Donate link: https://21t.cc/
Contributors: Sandeep Kumar

== Description ==

WooCommerce Tpay connects your WooCommerce store to the Tpay hosted checkout (`https://api.21t.cc/payment-form`) to accept UPI, QR, and cryptocurrency payments with automatic IPN signature verification.

== Installation ==

1. Ensure you have WooCommerce installed (WooCommerce 2.0+).
2. Upload the `woocommerce_tpay` folder to your `/wp-content/plugins/` directory.
3. Activate **WooCommerce Tpay** through the **Plugins** menu in WordPress.

== Get Your API Credentials ==

Obtain your **Tpay Merchant Id**, **Tpay Key**, **Tpay Salt**, and **Tpay IPN Secret** from:
https://21t.cc/payment-gateway/apis/apikey

== Configuration ==

1. Visit **WooCommerce -> Settings -> Payments** (or **Checkout**).
2. Click on **Tpay** to edit the settings.
3. Configure:
   - **Enable/Disable** — Check **Enable Tpay Module**.
   - **Description** — Text shown to customers at checkout.
   - **Gateway Mode** — Select **Sandbox** or **Production**.
   - **Tpay Merchant Id**, **Tpay Key**, **Tpay Salt**, **Tpay IPN Secret** — From https://21t.cc/payment-gateway/apis/apikey.
   - **Test Mode** — Enable for testing or Disable for live mode.
   - **Return Page** — Success redirect page.
4. Click **Save changes**.

== Support ==

Visit https://support.21t.cc or https://21t.cc/ for support requests.
