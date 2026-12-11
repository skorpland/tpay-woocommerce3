<?php
/*
Plugin Name: WooCommerce Tpay
Plugin URI: https://21t.cc/
Description: Extends WooCommerce with Tpay to accept bitcoin and more than 50 cryptocurrencies on your store.
Version: 2.0
Author: Tpay
Author URI: https://21t.cc/
Copyright: © 2018 Tpay. All rights reserved.
*/

$bd=ABSPATH.'wp-content/plugins/'.dirname( plugin_basename( __FILE__ ) );

add_action('plugins_loaded', 'woocommerce_tpay_init', 0);

function woocommerce_tpay_init() {

  if ( !class_exists( 'WC_Payment_Gateway' ) ) return;  
  /**
   * Localisation
   */
  load_plugin_textdomain('wc-tpay', false, dirname( plugin_basename( __FILE__ ) ) . '/languages');
  
  if ( ! empty( $_GET['msg'] ) ) {
    add_action('the_content', 'showTpayMessage');
  }

  function showTpayMessage($content){
    $type = isset($_GET['type']) ? preg_replace('/[^a-zA-Z0-9_-]/', '', $_GET['type']) : 'info';
    $msg = isset($_GET['msg']) ? esc_html(wp_unslash($_GET['msg'])) : '';
    return '<div class="box ' . esc_attr($type) . '-box">' . $msg . '</div>' . $content;
  }
  /**
   * Gateway class
   */
  class WC_Tpay extends WC_Payment_Gateway {
    protected $msg = array();
    public function __construct(){
		global $wpdb;
      // Go wild in here
      $this -> id = 'tpay';
      $this -> method_title = __('Tpay', 'tpay');
      $this -> icon = WP_PLUGIN_URL . "/" . plugin_basename(dirname(__FILE__)) . '/images/tpay_logo.png';
      $this -> has_fields = false;
      $this -> init_form_fields();
      $this -> init_settings();
      $this -> title = ''; //$this -> settings['title'];
      $this -> description = $this -> get_option('description');
      $this -> gateway_module = $this -> get_option('gateway_module', 'production');
      $this -> redirect_page_id = $this -> get_option('redirect_page_id');
      $this -> liveurl = 'https://api.21t.cc/payment-form';
      $this -> tpay_merchantid = $this -> get_option('tpay_merchantid');
      $this -> tpay_key = $this -> get_option('tpay_key');
      $this -> tpay_salt = $this -> get_option('tpay_salt');
      $this -> tpay_ipnsecret = $this -> get_option('tpay_ipnsecret');
      $this -> tpay_testmode = $this -> get_option('tpay_testmode', '0');
      $this -> msg['message'] = "";
      $this -> msg['class'] = "";
	
		 
	  $this -> title = 'Tpay';
      add_action('init', array(&$this, 'check_tpay_response'));
      //update for woocommerce >2.0
      add_action( 'woocommerce_api_' . strtolower( get_class( $this ) ), array( $this, 'check_tpay_response' ) );

      add_action('valid-tpay-request', array(&$this, 'SUCCESS'));
			
      if ( version_compare( WOOCOMMERCE_VERSION, '2.0.0', '>=' ) ) {
        add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( &$this, 'process_admin_options' ) );
      } else {
        add_action( 'woocommerce_update_options_payment_gateways', array( &$this, 'process_admin_options' ) );
      }
		
      add_action('woocommerce_receipt_tpay', array(&$this, 'receipt_page'));
      add_action('woocommerce_thankyou_tpay',array(&$this, 'thankyou_page'));
      
    }
    
    function init_form_fields(){

      $this -> form_fields = array(
        'enabled' => array(
            'title' => __('Enable/Disable', 'tpay'),
            'type' => 'checkbox',
						'label' => __('Enable Tpay  Module.', 'tpay'),
            'default' => 'no'),
		  'description' => array(
			'title' => __('Description:', 'tpay'),
			'type' => 'textarea',
			'description' => __('This controls the description which the user sees during checkout.', 'tpay'),
			'default' => __('Pay using Bitcoin and other cryptocurrency of your choice', 'tpay')),
          'gateway_module' => array(
            'title' => __('Gateway Mode', 'tpay'),
            'type' => 'select',
            'options' => array("0"=>"Select","sandbox"=>"Sandbox","production"=>"Production"),
            'description' => __('Mode of gateway subscription.','tpay')
            ),
			 'tpay_merchantid' => array(
            'title' => __('Tpay Merchant Id', 'tpay'),
            'type' => 'text',
            'description' =>  __('Tpay merchant Id.', 'tpay')
            ),
		  'tpay_key' => array(
            'title' => __('Tpay Key', 'tpay'),
            'type' => 'text',
            'description' =>  __('Tpay merchant key.', 'tpay')
            ),
		  'tpay_salt' => array(
            'title' => __('Tpay Salt', 'tpay'),
            'type' => 'text',
            'description' =>  __('Tpay merchant salt.', 'tpay')
            ),
       		  'tpay_ipnsecret' => array(
            'title' => __('Tpay IPN Secret', 'tpay'),
            'type' => 'text',
            'description' =>  __('Tpay merchant IPN Secret.', 'tpay')
            ),
       'tpay_testmode' => array(
            'title' => __('Test  Mode', 'tpay'),
            'type' => 'select',
            'options' => array("0"=>"Select","0"=>"Disable","1"=>"Enable"),
            'description' => __('Test mode activation.','tpay')
            ),
          'redirect_page_id' => array(
            'title' => __('Return Page'),
            'type' => 'select',
            'options' => $this -> get_pages('Select Page'),
            'description' => "URL of success page"
            )
          );
    }
    
    /**
     * Admin Panel Options
     * - Options for bits like 'title' and availability on a country-by-country basis
     **/
    public function admin_options(){
      echo '<h3>'.__('Tpay payment', 'tpay').'</h3>';
      echo '<p>'.__('Tpay is a leading cryptocurrency payment processor worldwide.').'</p>';
	  echo '<script src="https://code.jquery.com/jquery-3.2.1.min.js"></script>';
      echo '<table class="form-table">';
      $this -> generate_settings_html();
      echo '</table>';
	  echo '<script type="text/javascript">
			function routeen()
			{
				if( $(\'input[name=woocommerce_tpay_tpay_merchantid]\').val()==="" || $(\'input[name=woocommerce_tpay_tpay_key]\').val()==="" || $(\'input[name=woocommerce_tpay_tpay_ipnsecret]\').val()===""  ||  $(\'input[name=woocommerce_tpay_tpay_salt]\').val()==="" || $(\'input[name=woocommerce_tpay_payment_url]\').val()===""  )
			    {		   
		   			 
		   			$(\'input[name=woocommerce_tpay_route_tpayp]\').attr("readonly", true);
	   			}
	   			else {		
	   	   			 
		   			$(\'input[name=woocommerce_tpay_route_tpayp]\').removeAttr("readonly");
			   }
			}

			$(document).ready(function() { routeen(); });
			$(\'#mainform\').change(function() { routeen();  });
 
			$(\'#woocommerce_tpay_route_tpayp\').bind(\'change\',function() {
				var val = parseInt(this.value,10);	
				if(val > 100)
				{
					$(\'input[name=woocommerce_tpay_route_tpayp]\').val(100);
					 
				}
				else if(val < 0)
				{
					$(\'input[name=woocommerce_tpay_route_tpayp]\').val(0);
					 
				}
				else {
					 $(\'input[name=woocommerce_tpay_route_tpayp]\').val(100);
				}	
			});

	 
			</script>';

    }
		
    /**
     *  There are no payment fields for Citrus, but we want to show the description if set.
     **/
    function payment_fields(){
      if($this -> description) echo wpautop(wptexturize($this -> description));
    }
		
    /**
     * Receipt Page
     **/
    function receipt_page($order){
      echo '<p>'.__('Thank you for your order, please click the button below to pay.', 'tpay').'</p>';
      echo $this -> generate_tpay_form($order);
    }
    
    /**
     * Process the payment and return the result
     **/   
     function process_payment($order_id){
            $order = new WC_Order($order_id);

            if ( version_compare(WOOCOMMERCE_VERSION, '2.0.0', '>=' ) ) {
                return array(
                    'result' => 'success',
                    'redirect' => add_query_arg('order', $order->id,
                        add_query_arg('key', $order->order_key, $order->get_checkout_payment_url(true)))
                );
            }
            else {
                return array(
                    'result' => 'success',
                    'redirect' => add_query_arg('order', $order->id,
                        add_query_arg('key', $order->order_key, get_permalink(get_option('woocommerce_pay_page_id'))))
                );
            }
        }
    /**
     * Check for valid Citrus server callback
     **/    
    function check_Tpay_response(){
		global $woocommerce;

		$txnid = isset($_REQUEST['order_id']) ? sanitize_text_field($_REQUEST['order_id']) : (isset($_REQUEST['txnid']) ? sanitize_text_field($_REQUEST['txnid']) : '');
		if ($txnid === '' || !isset($_REQUEST['tpay_signature'])) {
			$this->msg['class'] = 'error';
			$this->msg['message'] = "Invalid payment gateway response.";
			if (function_exists('wc_add_notice')) {
				wc_add_notice($this->msg['message'], $this->msg['class']);
			}
			wp_redirect(wc_get_checkout_url());
			exit;
		}

		$ipn_secret = trim((string) $this->tpay_ipnsecret);
		$parts = explode('_', $txnid);
		$order_id = (int) $parts[0];
		$order = wc_get_order($order_id);
		if (!$order) {
			wp_redirect(wc_get_checkout_url());
			exit;
		}

		$status = isset($_REQUEST['status']) ? sanitize_text_field($_REQUEST['status']) : '';
		$tpay_signature = (string) $_REQUEST['tpay_signature'];
		$original_currency = (string) ($_REQUEST['curr'] ?? ($_REQUEST['currency'] ?? 'INR'));
		$original_amount = (string) ($_REQUEST['amt'] ?? ($_REQUEST['amount'] ?? '0'));
		$received = (string) ($_REQUEST['received'] ?? ($original_amount . $original_currency));
		$gateway_reference = (string) ($_REQUEST['tpay_payment_id'] ?? ($_REQUEST['gateway_ref'] ?? $txnid));

		$local_signature = md5($txnid . $original_currency . $original_amount . $received . $ipn_secret . $status);
		$hmac_signature = ($ipn_secret !== '' && $gateway_reference !== '')
			? hash_hmac('sha256', $txnid . '|' . $gateway_reference, $ipn_secret)
			: '';
		$sigValid = $ipn_secret !== '' && (
			hash_equals($local_signature, $tpay_signature)
			|| ($hmac_signature !== '' && hash_equals($hmac_signature, $tpay_signature))
		);

		$statusLower = strtolower($status);
		if ($sigValid && ($statusLower === 'captured' || $statusLower === 'success')) {
			$this->msg['class'] = 'success';
			$this->msg['message'] = "Thank you for shopping with us. Your transaction is successful for Order ID: $order_id ($original_amount $original_currency).";
			$currentStatus = method_exists($order, 'get_status') ? $order->get_status() : $order->status;
			if (!in_array($currentStatus, array('processing', 'completed'), true)) {
				$order->payment_complete($gateway_reference);
				$order->add_order_note('Tpay Payment ID: ' . $gateway_reference . ' (' . $txnid . ')');
				if ($woocommerce && $woocommerce->cart) {
					$woocommerce->cart->empty_cart();
				}
			}
		} else {
			$this->msg['class'] = 'error';
			$this->msg['message'] = $sigValid ? "Transaction declined." : "Payment verification failed (signature mismatch).";
			$order->update_status('failed');
			$order->add_order_note($this->msg['message']);
		}

		if (function_exists('wc_add_notice')) {
			wc_add_notice($this->msg['message'], $this->msg['class']);
		}

		if ($this->msg['class'] === 'success') {
			$redirect_url = ($this->redirect_page_id == '' || $this->redirect_page_id == 0)
				? $this->get_return_url($order)
				: get_permalink($this->redirect_page_id);
		} else {
			$redirect_url = wc_get_checkout_url();
		}
		wp_redirect($redirect_url);
		exit;
    }

    public function generate_tpay_form($order_id){
		$order = wc_get_order($order_id);
		if (!$order) {
			return '';
		}

		$redirect_url = ($this->redirect_page_id == '' || $this->redirect_page_id == 0) ? get_site_url() . "/" : get_permalink($this->redirect_page_id);
		$redirect_url = add_query_arg('wc-api', get_class($this), $redirect_url);
		$wc_order_id = method_exists($order, 'get_id') ? $order->get_id() : $order->id;
		$txnid = $wc_order_id . '_' . date("ymds");

		$action = 'https://api.21t.cc/payment-form';
		$test_mode = ($this->gateway_module == 'sandbox' || (string) $this->tpay_testmode === '1' || strpos((string) $this->tpay_merchantid, '_') !== false) ? '1' : '0';

		$amount = method_exists($order, 'get_total') ? $order->get_total() : $order->order_total;
		$currency = method_exists($order, 'get_currency') ? $order->get_currency() : get_woocommerce_currency();
		$firstname = method_exists($order, 'get_billing_first_name') ? $order->get_billing_first_name() : $order->billing_first_name;
		$lastname = method_exists($order, 'get_billing_last_name') ? $order->get_billing_last_name() : $order->billing_last_name;
		$email = method_exists($order, 'get_billing_email') ? $order->get_billing_email() : $order->billing_email;
		$phone = method_exists($order, 'get_billing_phone') ? $order->get_billing_phone() : $order->billing_phone;

		$fields = array(
			'merchant_id' => trim((string) $this->tpay_merchantid),
			'order_id'    => $txnid,
			'amount'      => number_format((float) $amount, 2, '.', ''),
			'currency'    => strtoupper((string) $currency),
			'item_name'   => 'Order #' . $wc_order_id,
			'name'        => trim($firstname . ' ' . $lastname),
			'email'       => $email,
			'contact'     => $phone,
			'return_url'  => $redirect_url,
			'cancel_url'  => $order->get_cancel_order_url(),
			'notify_url'  => $redirect_url,
			'test_mode'   => $test_mode,
		);

		$html = '<html><body><form action="' . esc_url($action) . '" method="post" id="tpay_form" name="tpay_form">';
		foreach ($fields as $k => $v) {
			$html .= '<input type="hidden" name="' . esc_attr($k) . '" value="' . esc_attr($v) . '" />';
		}
		$html .= '<button style="display:none" id="submit_tpayp_payment_form" name="submit_tpayp_payment_form">Pay Now</button>'
			. '</form><script type="text/javascript">document.getElementById("tpay_form").submit();</script></body></html>';

		return $html;
    }
    
        
    function get_pages($title = false, $indent = true) {
      $wp_pages = get_pages('sort_column=menu_order');
      $page_list = array();
      if ($title) $page_list[] = $title;
      foreach ($wp_pages as $page) {
        $prefix = '';
        // show indented child pages?
        if ($indent) {
          $has_parent = $page->post_parent;
          while($has_parent) {
            $prefix .=  ' - ';
            $next_page = get_page($has_parent);
            $has_parent = $next_page->post_parent;
          }
        }
        // add to page list array array
        $page_list[$page->ID] = $prefix . $page->post_title;
      }
      return $page_list;
    }

  }
	 	

  /**
   * Add the Gateway to WooCommerce
   **/
  function woocommerce_add_tpay_gateway($methods) {
    $methods[] = 'WC_Tpay';
    return $methods;
  }

  add_filter('woocommerce_payment_gateways', 'woocommerce_add_tpay_gateway' );
}

?>
