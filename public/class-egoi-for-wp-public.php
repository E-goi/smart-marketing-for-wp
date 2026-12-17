<?php
// don't load directly
if ( ! defined( 'ABSPATH' ) ) {
	die();
}

require_once plugin_dir_path( __FILE__ ) . '../includes/class-egoi-for-wp-apiv3.php';

/**
 * Class responsible to handle public interactions with plugin
 */
class Egoi_For_Wp_Public {

	protected $egoiWpApiV3;
	
	/**
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $plugin_name    The ID of this plugin.
	 */
	private $plugin_name                    = 'Smart Marketing for WordPress';
	const DISABLE_SUBSCRIBER_BAR_PERMISSION = 'egoi_disable_sub_bar';
    const WP_KSES_OPTION_SIMPLE_FORM = [
        'form'      => [ 'id' => [], 'class'=>[], 'method' => [], 'action' => [] ],
        'div'       => [ 'id'=> [], 'class'=>[], 'style'=> [] ],
        'script'    => [ 'type' => [] ],
        'p'         => [],
        'button'    => [ 'type' => [], 'style'=>[], 'class' => [], 'id' => [] ],
        'label'     => [ 'for' => [],'style'=>[] ],
        'input'     => [ 'style' => [] ,'type' => [], 'name' => [],'id' => [], 'class' => [], 'value'=>[] ],
		'select' 	=> [ 'id'=> [], 'class'=>[], 'name'=> [] ],
    ];
	/**
	 * The version of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $version    The current version of this plugin.
	 */
	private $version;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 * @param    string $plugin_name       The name of the plugin.
	 * @param    string $version    The version of this plugin.
	 */
	public function __construct( $plugin_name = '', $version = '' ) {
		$this->plugin_name = $plugin_name;
		$this->version     = $version;

		$apikey = $this->getApiKey();

		if ( ! empty( $apikey ) ) {
			$this->egoiWpApiV3 = new EgoiApiV3( $apikey );
		}

		
		add_filter( 'shortcode_instance', array( 'Egoi_For_Wp_Public', 'get_shortcode' ) );
	}

	public function get_shortcode() {

		return $this;
	}

	/**
	 * Register the stylesheets for the public-facing side of the site.
	 *
	 * @since    1.0.0
	 */
	public function enqueue_styles() {

		$bar_post = get_option( Egoi_For_Wp_Admin::BAR_OPTION_NAME );
		if ( ! wp_style_is( 'dashicons', 'enqueued' ) ) {
			wp_enqueue_style( 'dashicons' );
		}

		wp_enqueue_style( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'css/egoi-for-wp-public.css', array(), $this->version, false );
	}

	/**
	 * Register the JavaScript for the public-facing side of the site.
	 *
	 * @since    1.0.0
	 */
	public function enqueue_scripts() {
		$bar_post = get_option( Egoi_For_Wp_Admin::BAR_OPTION_NAME );

		if ( isset( $bar_post['enabled'] ) && ( $bar_post['enabled'] ) ) {
			wp_enqueue_script( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'js/e-goi.min.js', array( 'jquery' ), $this->version, false );
			wp_localize_script( $this->plugin_name, 'url_egoi_script', array( 'ajaxurl' => admin_url( 'admin-ajax.php' ) ) );
		}
	}

	/**
	 * Get the api key
	 * 
	 * @return string
	 */
	public function getApiKey()
	{
		$apikey = get_option( 'egoi_api_key' );
		if ( ! empty( $apikey['api_key'] ) ) {
			return $apikey['api_key'];
		}
		return false;
	}

	/*
	*	Generate E-goi bar
	*/
	public function generate_bar( $regenerate = null ) {
		if ( current_user_can( self::DISABLE_SUBSCRIBER_BAR_PERMISSION ) ) {
			return false;}
		$bar_post = get_option( Egoi_For_Wp_Admin::BAR_OPTION_NAME );


		// add new tag to E-goi
		if ( isset($bar_post['tag-egoi']) && $bar_post['tag-egoi'] != '' ) {
			$tag  = $bar_post['tag-egoi'];
		} else {
			$tag = 0;
		}

		// if defined some redirection
		if (isset($bar_post['redirect']) ) {
			if ( isset($_POST['egoi_action_sub']) ) {
				$this->subscribe();
			}
		}

		if ( isset($bar_post['open']) ) {

			$enable = '0';
			$hidden = '';
			setcookie( 'hide_bar', $enable, 1 );
			$_COOKIE['hide_bar'] = $enable;

		} else {

			$enable = '';
			$hidden = '';

			if ( isset( $_COOKIE['hide_bar'] ) && ( $_COOKIE['hide_bar'] == 1 ) ) {
				$hidden = 'display:none;';
			}
		}

		if ( isset($bar_post['sticky']) ) {
			$id_tab = 'tab_egoi_footer_fixed';
		} else {
			$id_tab = 'tab_egoi_footer';
		}

		$bar_post['color_bar'] = ! empty( $bar_post['color_bar_transparent'] ) ? $bar_post['color_bar'] : 'transparent';

		$bar_post['lang'] = isset($bar_post['lang'] ) ? $bar_post['lang'] : 'pt' ;

		$bar_post['double_optin'] = isset($bar_post['double_optin'] ) ? $bar_post['double_optin'] : 0 ;

        ?>
        <!-- Smart Marketing Bar -->
        <?php

        ?>
        <div id="smart-marketing-egoi">
        <?php

		if ( isset($bar_post['position']) && $bar_post['position'] == 'top' ) {
            ?>
			<span style="display:none;" id="e-goi-bar-session"><?php echo esc_attr($enable) ?></span>
			<div class="egoi-bar" id="egoi-bar" style="<?php echo esc_attr($hidden) ?>">
				<input type="hidden" name="list" value="<?php echo esc_attr($bar_post['list']) ?>">
				<input type="hidden" name="tag" value="<?php echo esc_attr($tag) ?>">
				<input type="hidden" name="double_optin" value="<?php echo esc_attr($bar_post['double_optin']) ?>">
				<label class="egoi-label" style="display:inline-block;"><?php echo esc_attr($bar_post['text_bar']) ?></label>
				<input type="email" name="email" placeholder="<?php echo esc_attr($bar_post['text_email_placeholder']) ?>" class="egoi-email" required>
				<input type="button" class="egoi_sub_btn" value="<?php echo esc_attr($bar_post['text_button']) ?>" />
				<span id="process_data_egoi" class="loader_btn_egoi" style="display:none;"></span>
			</div>
			<span class="egoi-action" id="tab_egoi" style="background:<?php echo esc_attr($bar_post['color_bar']) ?>;"></span>
        <?php
		} else {
        ?>
			<span style="display:none;" id="e-goi-bar-session"><?php echo esc_attr($enable) ?></span>
				<span class="egoi-bottom-action" id="<?php echo esc_attr($id_tab) ?>" style="background:<?php echo esc_attr($bar_post['color_bar']) ?>;"></span>
				<div class="egoi-bar" id="egoi-bar" style="<?php echo esc_attr($hidden) ?>">
					<input type="hidden" name="list" value="<?php echo esc_attr($bar_post['list']) ?>">
					<input type="hidden" name="lang" value="<?php echo esc_attr($bar_post['lang']) ?>">
					<input type="hidden" name="tag" value="<?php echo esc_attr($tag) ?>">
				    <input type="hidden" name="double_optin" value="<?php echo esc_attr($bar_post['double_optin']) ?>">
					<label class="egoi-label"><?php echo esc_attr($bar_post['text_bar']) ?></label>
					<input type="email" name="email" placeholder="<?php echo esc_attr($bar_post['text_email_placeholder']) ?>" class="egoi-email" required style="display:inline-block;width:20%;">
					<input type="button" class="egoi_sub_btn" disabled value="<?php echo esc_attr($bar_post['text_button']) ?>" />
					<span id="process_data_egoi" class="loader_btn_egoi" style="display:none;"></span>
				</div>
        <?php
		}
        ?>
        </div>
        <!-- / Smart Marketing Bar -->
        <?php

		$this->set_custom_css( $bar_post );
		$this->set_custom_script();

		if ( $regenerate ) {
			exit;
		}
	}

	private function set_custom_script() {
		?>
		<script>
			jQuery(document).ready(function() {
				(function ($) {
					let button = $("#egoi-bar>.egoi_sub_btn")
					let email = $("#egoi-bar>.egoi-email");
					email.on('keyup', function(){
						if(email.val() == "" || email.val() == undefined){
							button.attr("disabled", true);
						}else{
							button.attr("disabled", false);
						}

					})
				})(jQuery);
			});
		</script>
		<?php
	}
	private function set_custom_css( $css ) {

		$position = 'absolute';
		if ( isset($css['sticky']) ) {
			$position = 'fixed';
		}

		if ( isset($css['position']) && $css['position'] == 'top' ) {
			$top    = 'top: 0;';
			$border = 'border-bottom';
		} else {
			$top      = 'bottom: 0;';
			$border   = 'border-top';
			$position = 'relative';
			if ( isset($css['sticky']) ) {
				$position = 'fixed';
				$tab_bar  = 'position:fixed !important; bottom:50px;';
			}
		}
        ?>
		<style type="text/css">

			.egoi-bar {
                left: 0px;
                background:<?php echo esc_attr($css['color_bar'])?> !important;
                <?php echo esc_attr($border)?>:<?php echo esc_attr($css['border_px'])?> solid <?php echo esc_attr($css['border_color'])?> !important;
                <?php echo esc_attr($top)?>
                position:<?php echo esc_attr($position)?>;
            }
			.egoi-label {
                color: <?php echo esc_attr($css['bar_text_color']) ?> !important;
            }

			.egoi-close {
                <?php if(isset($tab_bar)){ echo esc_attr($tab_bar); } ?>
                background-color:<?php echo esc_attr($css['color_bar']); ?>;
                border-left:<?php echo esc_attr($css['border_px']); ?> solid <?php echo esc_attr($css['border_color']); ?> !important;
            }

			.egoi_sub_btn {
                color: <?php echo esc_attr($css['color_button_text']); ?> !important;
                background-color: <?php echo esc_attr($css['color_button']); ?> !important;
                padding: 2px 5px !important;
                height: 30px !important;
            }

        </style>
	    <?php
    }

	public function get_bar( $element_id = 'egoi_bar_sync', $submitted = '' ) {
		global $_egoiFiltersbar;

		if ( ! isset( $_egoiFiltersbar ) ) {
			$_egoiFiltersbar = true;
		}

		global $error;
		if ( $_egoiFiltersbar == true ) {
			$_egoiFiltersbar = false;
			$this->generate_bar( $submitted );
		}
	}

	public function subscribe() {

		$bar = get_option( Egoi_For_Wp_Admin::BAR_OPTION_NAME );

		// The endpoint is public, so only answer while the bar is actually
		// enabled and pointed at a list (BB-30320).
		if ( ! is_array( $bar ) || empty( $bar['enabled'] ) || empty( $bar['list'] ) ) {
			exit;
		}

		// Per-IP throttle against automated use of the endpoint (BB-30320).
		if ( $this->efwp_is_rate_limited( 'bar', 10 ) ) {
			$this->render_bar_message( $bar, __( 'Too many requests. Please try again later.', 'egoi-for-wp' ), true );
			exit;
		}

		$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';

		if ( empty( $email ) ) {
			$this->render_bar_message( $bar, __( 'Email can not be empty', 'egoi-for-wp' ), true );
			exit;
		}

		// Stop here: an invalid email must never reach the API (BB-30320).
		if ( ! filter_var( $email, FILTER_VALIDATE_EMAIL ) ) {
			$error = ! empty( $bar['text_invalid_email'] ) ? $bar['text_invalid_email'] : __( 'Invalid email', 'egoi-for-wp' );
			$this->render_bar_message( $bar, $error, true );
			exit;
		}

		$fname = explode( '@', $email );
		$name  = $fname[0];

		$tag = ! empty( $bar['tag-egoi'] ) ? intval( $bar['tag-egoi'] ) : 0;

		$success       = ! empty( $bar['text_subscribed'] ) ? $bar['text_subscribed'] : __( 'Subscribed', 'egoi-for-wp' );
		$generic_error = ! empty( $bar['text_error'] ) ? $bar['text_error'] : __( 'Something went wrong. Please try again later.', 'egoi-for-wp' );

		$get = $this->egoiWpApiV3->searchContact( $bar['list'], $email );

		if ( $this->is_api_error( $get ) ) {
			$this->render_bar_message( $bar, $generic_error, true );
			exit;
		}

		// An existing contact gets the same answer as a new one, so the
		// response can't be used to find out who is on the list (BB-30320).
		if ( ! empty( $get ) ) {
			$this->render_bar_message( $bar, $success, false );
			exit;
		}

		$status = ! isset( $bar['double_optin'] ) || $bar['double_optin'] == 0 ? 'active' : 'unconfirmed';

		$add = $this->egoiWpApiV3->addContact( $bar['list'], $email, $name, '', array(), 0, array(), $status, array( $tag ) );

		if ( empty( $add ) || $this->is_api_error( $add ) || ( is_array( $add ) && isset( $add['error'] ) ) ) {
			$this->render_bar_message( $bar, $generic_error, true );
			exit;
		}

		$client = new Egoi_For_Wp();
		$client->smsnf_save_form_subscriber( 1, 'bar', $add, $bar['list'], $email );

		$this->render_bar_message( $bar, $success, false );
		exit;
	}

	/**
	 * Tells whether an EgoiApiV3 result is the JSON error string its processErrors() returns.
	 */
	private function is_api_error( $result ) {
		if ( ! is_string( $result ) || $result === '' || $result[0] !== '{' ) {
			return false;
		}
		$decoded = json_decode( $result, true );
		return is_array( $decoded ) && ( isset( $decoded['error'] ) || ( isset( $decoded['status'] ) && $decoded['status'] === 'error' ) );
	}

	/**
	 * Prints the subscription bar's success or error message.
	 */
	private function render_bar_message( $bar, $message, $is_error ) {
		if ( $is_error ) {
			$position = isset( $bar['position'] ) && $bar['position'] == 'top' ? 'top' : 'bottom';
			?>
			<div class="egoi-bar" id="egoi-bar" style="background:<?php echo esc_attr( isset( $bar['error_bgcolor'] ) ? $bar['error_bgcolor'] : '' ); ?> !important;border:none!important;"><div class="egoi-bar-error"><?php echo esc_html( $message ); ?></div>
				<span class="egoi-action-error <?php echo esc_attr( $position ); ?>" id="tab_egoi_submit_close"></span>
			</div>
			<?php
		} else {
			?>
			<div class="egoi-bar" id="egoi-bar" style="background:<?php echo esc_attr( isset( $bar['success_bgcolor'] ) ? $bar['success_bgcolor'] : '' ); ?> !important;border:none!important;"><div class="egoi-bar-success"><?php echo esc_html( $message ); ?></div>
				<span class="egoi-action-success" id="tab_egoi_submit_close"></span>
			</div>
			<?php
		}
	}

	// Simple form shortcode output
	public function subscribe_egoi_simple_form( $atts, $qt = 1 ) {
		global $wpdb;

		if ( empty( $atts['id'] ) || wp_is_json_request()) {
			return;
		}

		$id                 = sanitize_key( $atts['id'] );
		$simple_form        = 'egoi_simple_form_' . $id . '_' . $qt;
		$simple_form_result = $simple_form . '_result';
		$options            = get_option( 'egoi_simple_form_' . $id );
		$data               = json_decode( $options );

		// Only simple forms are rendered: the shortcode id must never expose the
		// content of another (e.g. private or draft) post.
		$table     = $wpdb->prefix . 'posts';
		$html_code = $wpdb->get_row( $wpdb->prepare( "SELECT post_content, post_title FROM $table WHERE ID = %d AND post_type = 'egoi-simple-form'", absint( $id ) ) );
        if(empty($html_code)){
            return;
        }
		$tags      = array( 'name', 'email', 'mobile', 'submit' );
		foreach ( $tags as $tag ) {
			$html_code->post_content = str_replace( '[e_' . $tag . ']', '', $html_code->post_content );
			$html_code->post_content = str_replace( '[/e_' . $tag . ']', '', $html_code->post_content );
		}

        $content = '<form id="'.esc_attr( $simple_form ).'" class="egoi_simple_form" method="post" action="/">
			<input type="hidden" name="egoi_simple_form" id="egoi_simple_form" value="' . esc_attr( $id ) . '">
			<input type="hidden" name="validation_status" id="validation_status" value="valid">
			'. wp_kses($html_code->post_content, self::WP_KSES_OPTION_SIMPLE_FORM) . '
			<div id="'.esc_attr( $simple_form_result ).'" class="egoi_simple_form_success_wrapper" style="margin:10px 0px; padding:12px; display:none;"></div>
		</form>';
?>

		<script type="text/javascript" >
			 jQuery(document).ready(function() {
			 	jQuery("#<?php echo esc_attr( $simple_form ); ?> select[name=egoi_country_code]").empty();
			 <?php

            $countryStore = '';
            if ( class_exists( 'woocommerce' ) ) {
                $countryStore = wc_get_base_location()['country'];
            }
			foreach ( unserialize( EFWP_COUNTRY_CODES ) as $key => $value ) {
				$string = ucwords( strtolower( $value['country_pt'] ) ) . ' (+' . $value['prefix'] . ')';
				if ( $countryStore == $key ) {// selects store country code by default
					?>
				jQuery("#<?php echo esc_attr( $simple_form ); ?> select[name=egoi_country_code]").append("<option selected value=<?php echo esc_attr( $value['prefix'] ); ?>><?php echo esc_textarea( $string ); ?></option>");
					<?php
				} else {
					?>
				 jQuery("#<?php echo esc_attr( $simple_form ); ?> select[name=egoi_country_code]").append("<option value=<?php echo esc_attr( $value['prefix'] ); ?>><?php echo esc_textarea( $string ); ?></option>");
					<?php
				}
			}
			?>


		jQuery("#<?php echo esc_attr( $simple_form ); ?>").submit(function(event) {
                var simple_form = jQuery(this);
                var isValid = true;
                var validationStatus = simple_form.find('input[name="validation_status"]');

                // Check required fields
                simple_form.find('input, select, textarea').each(function() {
                    var field = jQuery(this);
                    var label = simple_form.find('label[for="' + field.attr('id') + '"]');
                    if (label.length && label.text().includes('*')) {
                        if (field.val().trim() === '') {
                            isValid = false;
                            label.css('color', 'red'); // Highlight label in red if the field is empty
                        } else {
                            label.css('color', ''); // Remove highlight if filled correctly
                        }
                    }
                });

                if (!isValid) {
                    event.preventDefault(); // Prevent form submission
                    alert('<?php _e('Please fill out all required fields(*).', 'egoi-for-wp'); ?>');
                    validationStatus.val('invalid');
                } else {
                    validationStatus.val('valid');

					var simple_form = jQuery(this);
					event.preventDefault(); // Stop form from submitting normally

					var button_obj = jQuery("button[type=submit]", "#<?php echo esc_attr( $simple_form ); ?>");
					var button_original_style = button_obj.attr("style");
					var button_style = button_obj.css(["width", "height"]);
					var button_text = button_obj.text();

					var max = 3;
					var i = 2;
					button_obj.text(".").prop("disabled",true).css(button_style);
					var button_effect = setInterval(function () {
						if (i <= max) {
							button_obj.text(".".repeat(i)).prop("disabled",true).css(button_style);
							i++;
						} else {
							button_obj.text(".").prop("disabled",true).css(button_style);
							i=2;
						}
					}, 400);


					jQuery( "#<?php echo esc_attr( $simple_form_result ); ?>" ).hide();

					var ajaxurl = "<?php echo admin_url( 'admin-ajax.php' ); ?>";
					var egoi_simple_form = jQuery("#<?php echo esc_attr( $simple_form ); ?> input[name=egoi_simple_form]").val();
					var egoi_name = jQuery("#<?php echo esc_attr( $simple_form ); ?> input[name=egoi_name]").val();
					var egoi_email = jQuery("#<?php echo esc_attr( $simple_form ); ?> input[name=egoi_email]").val();
					var egoi_country_code	= jQuery("#<?php echo esc_attr( $simple_form ); ?> select[name=egoi_country_code]").val();
					var egoi_mobile	= jQuery("#<?php echo esc_attr( $simple_form ); ?> input[name=egoi_mobile]").val();

					// List, tag and double opt-in are read on the server from the saved
					// form; the token is bound to this form and fetched right before
					// submit so page caches never serve a stale one (BB-30278).
					var data = {
						"action": "egoi_simple_form_submit",
						"egoi_simple_form": egoi_simple_form,
						"egoi_name": egoi_name,
						"egoi_email": egoi_email,
						"egoi_country_code": egoi_country_code,
						"egoi_mobile": egoi_mobile
					};

						var posting = jQuery.post(ajaxurl, {
							action: "egoi_get_security_token",
							form: "simple-" + egoi_simple_form,
							_: Date.now() + "_" + Math.random()
						}).then(function (token) {
							data["security"] = token;
							return jQuery.post(ajaxurl, data);
						});

						posting.always(function( data ) {
							if (typeof data !== "string") {
								data = "<?php echo esc_js( __( 'ERROR: invalid data submitted', 'egoi-for-wp' ) ); ?>";
							}
							if (data.substring(0, 5) != "ERROR" && data.substring(0, 4) != "ERRO") {

								var event = new Event("<?php echo esc_attr( $simple_form ); ?>");
								var elem = document.getElementsByTagName("html");
								elem[0].dispatchEvent(event);

								jQuery( "#<?php echo esc_attr( $simple_form_result ); ?>" ).css({
									"color": "#4F8A10",
									"background-color": "#DFF2BF"
								});

								jQuery( "#<?php echo esc_attr( $simple_form ); ?>" )[0].reset();

							} else {
								jQuery( "#<?php echo esc_attr( $simple_form_result ); ?>" ).css({
									"color": "#9F6000",
									"background-color": "#FFD2D2"
								});
							}

							jQuery( "#<?php echo esc_attr( $simple_form_result ); ?>" ).empty().append( data ).slideDown( "slow" );
							clearInterval(button_effect);
							if (button_original_style) {
								button_obj.prop("disabled",false).attr("style", button_original_style).html(button_text);
							} else {
								button_obj.prop("disabled",false).removeAttr("style").html(button_text);
							}
						});
                }
            });
        });
		</script>
		<?php
        return $content;
	}

	/**
	 * WPBakery Page Builder Shortcode output
	 */
	public function egoi_vc_shortcode_output( $atts, $content = null ) {

		if ( function_exists( 'vc_map_get_attributes' ) ) {
			// Extract shortcode attributes (based on the vc_lean_map function - see next function)
			extract( vc_map_get_attributes( 'egoi_vc_shortcode', $atts ) );

			echo wp_kses($this->subscribe_egoi_simple_form( array( 'id' => $shortcode_id ) ), self::WP_KSES_OPTION_SIMPLE_FORM);
		} else {
			return false;
		}

	}


	public function add_egoi_rss_feeds() {
		global $wpdb;
		$table   = $wpdb->prefix . 'options';
		$options = $wpdb->get_results( ' SELECT option_name FROM ' . $table . " WHERE option_name LIKE 'egoi_rssfeed_%' " );
		foreach ( $options as $option ) {
			add_feed( $option->option_name, 'egoi_rss_feeds' );
		}
	}

	public function egoi_add_newsletter_signup_hide() {
		if ( is_user_logged_in() ) {
			echo '<script>

            jQuery(document).ready(function() {
                (function ($) {
                    var check = $("#egoi_newsletter_active");
                    if(check.length > 0 && check.is(":checked")){
                        $($($(check.parent()).parent()).parent()).hide();
                    }
                })(jQuery);
            });

            </script>';

		}

		$this->egoi_add_newsletter_signup();
	}

	public function egoi_add_newsletter_signup() {
		$options = get_option( Egoi_For_Wp_Admin::OPTION_NAME );

		$fields = Egoi_For_Wp::egoi_subscriber_signup_fields();
		global $current_user;

		foreach ( $fields as $key => $field_args ) {
			if ( $current_user ) {
				$checked = get_user_meta( $current_user->ID, $key, true );
			}
			woocommerce_form_field( $key, $field_args, ( ( empty( $checked ) ? 0 : true ) || ( ! empty( $options[ $key ] ) ) ) );
		}
	}

	public function register_checkout_block_field() {
		if ( ! function_exists( 'woocommerce_register_additional_checkout_field' ) ) {
			return;
		}

		$fields = Egoi_For_Wp::egoi_subscriber_signup_fields();
		$label  = isset( $fields['egoi_newsletter_active']['label'] ) ? $fields['egoi_newsletter_active']['label'] : __( 'Subscribe to newsletter', 'egoi-for-wp' );

		$option   = Egoi_For_Wp_Admin::get_option();
		$position = ! empty( $option['sub_button_position'] ) ? $option['sub_button_position'] : 'woocommerce_after_order_notes';

		$location = 'order';
		if ( strpos( $position, 'order' ) !== false || strpos( $position, 'notes' ) !== false ) {
			$location = 'order';
		} else {
			$location = 'contact';
		}

		woocommerce_register_additional_checkout_field( array(
			'id'       => 'egoi-for-wp/egoi_newsletter_active',
			'label'    => $label,
			'location' => $location,
			'type'     => 'checkbox',
			'required' => false,
		) );
	}

	public function save_checkout_block_field( $key, $value, $group, $wc_object ) {
		if ( 'egoi-for-wp/egoi_newsletter_active' === $key ) {
			$wc_object->update_meta_data( 'egoi_newsletter_active', $value );
		}
	}
	public function egoi_save_account_fields_order( $order_id ) {

		$order = is_numeric( $order_id ) ? wc_get_order( $order_id ) : $order_id;
		$is_newsletter_checked = false;

		if ( ! empty( $_POST['egoi_newsletter_active'] ) ) {
			$is_newsletter_checked = true;
		} elseif ( $order && $order->get_meta( 'egoi_newsletter_active' ) ) {
			$is_newsletter_checked = true;
		}

		if ( is_user_logged_in() ) {
			if ( $is_newsletter_checked ) {
				$user_id = get_current_user_id();
				update_user_meta( $user_id, 'egoi_newsletter_active', 1 );
				$listener = new Egoi_For_Wp_Listener( $this->plugin_name, $this->version );
				$listener->init( $user_id );
			}
			return;
		} else { // guest buyer
			$options = $this->load_options();
			$user    = $_POST;
			$sub     = $this->get_default_map( $user );

			$order_data = array();
			if ( $order ) {
				foreach ( $order->get_address( 'billing' ) as $key => $val ) {
					$order_data[ 'billing_' . $key ] = $val;
				}
				foreach ( $order->get_address( 'shipping' ) as $key => $val ) {
					$order_data[ 'shipping_' . $key ] = $val;
				}
			}

			if ( ( empty( $sub ) || empty( $sub['email'] ) ) && ! empty( $order_data['billing_email'] ) ) {
				$sub = array(
					'email'      => $order_data['billing_email'],
					'cellphone'  => empty( $order_data['billing_phone'] ) ? Egoi_For_Wp::smsnf_get_valid_phone( $order_data['shipping_phone'], $order_data['shipping_country'] ) : Egoi_For_Wp::smsnf_get_valid_phone( $order_data['billing_phone'], $order_data['billing_country'] ),
					'first_name' => $order_data['billing_first_name'],
					'last_name'  => $order_data['billing_last_name'],
				);
			}

			$subscriber_data = array_merge( $order_data, $user );
			if ( get_option( 'egoi_mapping' ) ) {
				$sub = $this->egoi_map_subscriber( $subscriber_data, $sub );
			}
		}
		$tags = array();
		$tag = $this->egoiWpApiV3->getTag( Egoi_For_Wp::GUEST_BUY );

		if ( isset( $tag['tag_id'] ) ) {
			array_push( $tags, $tag['tag_id'] );
		}

		if ( $is_newsletter_checked ) {
			$tag = $this->egoiWpApiV3->getTag( Egoi_For_Wp::TAG_NEWSLETTER );

			if ( isset( $tag['tag_id'] ) ) {
				array_push( $tags, $tag['tag_id'] );
			}
		}

		$this->egoiWpApiV3->addContact(
			$options['list'],
			$sub['email'],
			$sub['first_name'],
			$sub['last_name'],
			isset($sub['extra']) ? $sub['extra'] : array(),
			isset($sub['extra']) ? 1 : 0,
			array('cell' => $sub['cellphone']),
			'active',
			$tags
		);
	}

	public function egoi_save_account_fields( $customer_id ) {
		$fields         = Egoi_For_Wp::egoi_subscriber_signup_fields();
		$sanitized_data = array();

		foreach ( $fields as $key => $field_args ) {

			$sanitize = isset( $field_args['sanitize'] ) ? $field_args['sanitize'] : 'wc_clean';
			$value    = isset( $_POST[ $key ] ) ? call_user_func( $sanitize, $_POST[ $key ] ) : '';

			update_user_meta( $customer_id, $key, $value );
		}

		if ( ! empty( $sanitized_data ) ) {
			$sanitized_data['ID'] = $customer_id;
			wp_update_user( $sanitized_data );
		}
	}

	private function get_default_map( $subscriber ) {
		if ( is_array( $subscriber ) ) {
			return array(
					'email'      => empty( $subscriber['user_email'] ) ? $subscriber['billing_email'] : $subscriber['user_email'],
					'cellphone'  => empty( $subscriber['billing_phone'] ) ? Egoi_For_Wp::smsnf_get_valid_phone( $subscriber['shipping_phone'], ( empty( $subscriber['billing_country'] ) ? $subscriber['shipping_country'] : $subscriber['billing_country'] ) ) : Egoi_For_Wp::smsnf_get_valid_phone( $subscriber['billing_phone'] ),
					'first_name' => empty( $subscriber['first_name'] ) ? $subscriber['billing_first_name'] : $subscriber['first_name'],
					'last_name'  => empty( $subscriber['last_name'] ) ? $subscriber['billing_last_name'] : $subscriber['last_name'],		
			);
		}
	}

	private function egoi_map_subscriber( $subscriber, $defaultMap ) {

		$api = new Egoi_For_Wp();

		if ( class_exists( 'WooCommerce' ) ) {
			$wc          = new WC_Admin_Profile();
			$woocommerce = array();
			foreach ( $wc->get_customer_meta_fields() as $key => $value_field ) {
				foreach ( $value_field['fields'] as $key_value => $label ) {
					$row_new_value = $api->getFieldMap( 0, $key_value );
                    if(!empty($row_new_value)) {
                        if(is_array($row_new_value) && !empty($row_new_value['egoi'])) {
                            $woocommerce[ $row_new_value['egoi'] ] = $key_value;
                        } elseif(is_object($row_new_value) && !empty($row_new_value->egoi)) {
                            $woocommerce[ $row_new_value->egoi ] = $key_value;
                        } elseif ( !is_array($row_new_value) && !is_object($row_new_value)) {
                            $woocommerce[ $row_new_value ] = $key_value;
                        }
                    }
				}
			}
		}

		foreach ( $subscriber as $key => $value ) {
			$row = $api->getFieldMap( 0, $key );
            if(!empty($row)) {
                if(is_array($row) && !empty($row['egoi'])) {
                    $row = $row['egoi'];
                } elseif(is_object($row) && !empty($row->egoi)) {
                    $row = $row->egoi;
                }
            }

            if ( !empty($row) && !is_array($row) && !is_object($row)) {
				preg_match( '/^key_[0-9]+/', $row, $output );
				if ( count( $output ) > 0 ) {
					$defaultMap['extra'][ str_replace( 'key_', 'extra_', $row ) ] = $value;
				} else {
					$defaultMap['extra'][ $row ] = $value;
				}
			}
		}

		foreach ( $woocommerce as $key => $value ) {
			if ( isset( $subscriber->$value ) ) {
				$defaultMap['extra'][ str_replace( 'key', 'extra', $key ) ] = $subscriber->$value;
			} elseif ( isset( $subscriber[ $value ] ) && ! is_array( $subscriber[ $value ] ) ) {
				$defaultMap['extra'][ str_replace( 'key', 'extra', $key ) ] = $subscriber[ $value ];
			} elseif ( isset( $subscriber[ $value ][0] ) ) {
				$defaultMap['extra'][ str_replace( 'key', 'extra', $key ) ] = $subscriber[ $value ][0];
			}
		}

		return $defaultMap;
	}

	public function efwp_process_simple_form_add() {
		$api = new Egoi_For_Wp();

		$is_elementor = ! empty( $_POST['elementorEgoiForm'] );
		$form_key     = $is_elementor
			? 'elementor-' . sanitize_key( wp_unslash( $_POST['elementorEgoiForm'] ) )
			: 'simple-' . ( isset( $_POST['egoi_simple_form'] ) ? absint( $_POST['egoi_simple_form'] ) : 0 );

		if ( ! $this->efwp_consume_security_token( $form_key ) || $this->efwp_is_rate_limited( 'submit', 10 ) ) {
			_e( 'ERROR: invalid data submitted', 'egoi-for-wp' );
			wp_die();
		}

		// List, tag and double opt-in always come from the saved form configuration,
		// never from the request, so a visitor can't pick another list or tag.
		$config = $this->efwp_get_simple_form_config( $form_key );
		if ( empty( $config ) || empty( $config['list'] ) ) {
			_e( 'ERROR: invalid data submitted', 'egoi-for-wp' );
			wp_die();
		}

		$list_id   = $config['list'];
		$status    = $config['double_optin'] == '1' ? 1 : 0;
		$tags      = empty( $config['tag'] ) ? array() : array( $config['tag'] );
		$form_data = array();

		if ( ! $is_elementor ) {// old simple forms

			$form_data = array(
				'email'      => sanitize_email( $_POST['egoi_email'] ),
				'cellphone'  => empty($_POST['egoi_mobile']) ? '' : sanitize_text_field( $_POST['egoi_country_code'] . '-' . $_POST['egoi_mobile'] ),
				'first_name' => sanitize_text_field( stripslashes( $_POST['egoi_name'] ) ),
				'tags'       => $tags,
				'status'     => $status,
			);

			$refFields = array();

			if(isset($form_data['cellphone']) && ($form_data['cellphone'] != '-' || !empty($form_data['cellphone']))){
				$refFields['cell'] = $form_data['cellphone'];
			}

			$this->efwp_require_contact_identifier( $_POST['egoi_email'] ?? '', $refFields['cell'] ?? '' );

			// editContact=false: an anonymous submit must never overwrite (or
			// re-activate) a contact that already exists in the list.
			$add = $this->egoiWpApiV3->addContact(
				$list_id,
				$form_data['email'],
				$form_data['first_name'],
				'',
				array(),
				$status,
				$refFields,
				$status == 0 ? 'active' : 'unconfirmed',
				$form_data['tags'],
				false
			);
		} else {
			$form_data = array(
				'email'      => sanitize_email( $_POST['email'] ),
				'cellphone'  => isset($_POST['cellphone']) ? sanitize_text_field( $_POST['cellphone'] ) : '',
                'telephone'  => isset($_POST['telephone']) ? sanitize_text_field( $_POST['telephone'] ) : '',
                'first_name' => isset($_POST['first_name']) ? sanitize_text_field( stripslashes( $_POST['first_name'] ) ) : '',
				'last_name'  => isset($_POST['last_name']) ? sanitize_text_field( stripslashes( $_POST['last_name'] ) ) : '',
				'tags'       => $tags,
				'birth_date' => isset($_POST['birth_date']) ? sanitize_text_field( stripslashes( $_POST['birth_date'] ) ) : '',
				'lang'		 => isset($_POST['lang']) ? sanitize_text_field( stripslashes( $_POST['lang'] ) ) : '',
				'status'     => $status,
			);

			$this->efwp_require_contact_identifier( $_POST['email'] ?? '', $form_data['cellphone'] );

			$add = $this->egoiWpApiV3->addContact(
				$list_id,
				$form_data['email'],
				$form_data['first_name'],
				$form_data['last_name'],
				array_filter($_POST, function($val, $key){ if(preg_match('/^extra_/', $key)){return [$key => $val];}}, ARRAY_FILTER_USE_BOTH),
				1,
				array('tel' => $form_data['telephone'], 'cell' => $form_data['cellphone'], 'bd' => $form_data['birth_date'], 'lang' => $form_data['lang']),
				$status == 0 ? 'active' : 'unconfirmed',
				$form_data['tags'],
				false
			);
		}

		if ( ! empty( $add ) && ! isset( $add['errors'] ) ) {
			if ( ! $is_elementor ) {
				$api->smsnf_save_form_subscriber( absint( $_POST['egoi_simple_form'] ), 'simple-form', $add, $list_id, $form_data['email'] );
			}

			_e( 'Contact was successfully registered!', 'egoi-for-wp' );

		} else {
			_e( 'ERROR: invalid data submitted', 'egoi-for-wp' );
		}

		wp_die(); // this is required to terminate immediately and return a proper response
	}

	/**
	 * Stops the request unless it carries a valid email or a cellphone: the API
	 * accepts contacts with an empty email, so anything else would add junk
	 * contacts to the list.
	 *
	 * @param string $raw_email Email exactly as posted.
	 * @param string $cellphone Sanitized cellphone, if the form has one.
	 */
	private function efwp_require_contact_identifier( $raw_email, $cellphone ) {
		$raw_email = trim( (string) wp_unslash( $raw_email ) );
		$cellphone = trim( (string) $cellphone, " -" );

		$email_ok = $raw_email !== '' && is_email( $raw_email );
		$bad      = ( $raw_email !== '' && ! $email_ok ) || ( ! $email_ok && $cellphone === '' );

		if ( $bad ) {
			_e( 'ERROR: invalid data submitted', 'egoi-for-wp' );
			wp_die();
		}
	}

	/**
	 * Server-side configuration (list, tag, double opt-in) of a public form.
	 *
	 * @param string $form_key "simple-<post id>", "elementor-<widget id>" or "widget".
	 * @return array|null
	 */
	public function efwp_get_simple_form_config( $form_key ) {
		if ( $form_key === 'widget' ) {
			// Classic "Smart Marketing Widget": one configuration for every instance.
			$opt    = get_option( 'egoi_widget' );
			$widget = isset( $opt['egoi_widget'] ) && is_array( $opt['egoi_widget'] ) ? $opt['egoi_widget'] : array();
			if ( empty( $widget['enabled'] ) || empty( $widget['list'] ) ) {
				return null;
			}
			return array(
				'list'         => sanitize_key( $widget['list'] ),
				'tag'          => ! empty( $widget['tag-egoi'] ) ? sanitize_key( $widget['tag-egoi'] ) : '',
				'double_optin' => isset( $widget['double_optin'] ) && (string) $widget['double_optin'] === '1' ? '1' : '0',
			);
		}

		if ( strpos( $form_key, 'simple-' ) === 0 ) {
			$id = absint( substr( $form_key, 7 ) );
			if ( ! $id || get_post_type( $id ) !== 'egoi-simple-form' || get_post_status( $id ) !== 'publish' ) {
				return null;
			}
			$data = json_decode( get_option( 'egoi_simple_form_' . $id ) );
			if ( empty( $data ) ) {
				return null;
			}
			return array(
				'list'         => isset( $data->list ) ? sanitize_key( $data->list ) : '',
				'tag'          => isset( $data->tag ) ? sanitize_key( $data->tag ) : '',
				'double_optin' => isset( $data->double_optin ) ? (string) $data->double_optin : '0',
			);
		}

		if ( strpos( $form_key, 'elementor-' ) === 0 ) {
			// Only widgets that were actually rendered (they save their config on
			// render) are accepted, and only while Elementor is active: a made-up
			// widget id must never reach the main list.
			if ( ! did_action( 'elementor/loaded' ) ) {
				return null;
			}
			$widget = get_option( 'egoi_elementor_form_' . sanitize_key( substr( $form_key, 10 ) ) );
			if ( ! is_array( $widget ) ) {
				return null;
			}
			$options = get_option( 'egoi_sync' );
			if ( empty( $options['list'] ) ) {
				return null;
			}
			return array(
				'list'         => sanitize_key( $options['list'] ),
				'tag'          => ! empty( $widget['tag'] ) ? sanitize_key( $widget['tag'] ) : '',
				'double_optin' => isset( $widget['double_optin'] ) && (string) $widget['double_optin'] === '1' ? '1' : '0',
			);
		}

		return null;
	}

	/**
	 * Validates and burns a single-use token issued for this exact form.
	 */
	public function efwp_consume_security_token( $form_key ) {
		if ( empty( $_POST['security'] ) ) {
			return false;
		}
		$token = sanitize_text_field( wp_unslash( $_POST['security'] ) );
		$bound = get_transient( 'egoi_validator_' . $token );
		if ( empty( $bound ) || ! is_string( $bound ) || ! hash_equals( $bound, $form_key ) ) {
			return false;
		}
		delete_transient( 'egoi_validator_' . $token );
		return true;
	}

	/**
	 * Basic per-IP throttle for the anonymous form endpoints.
	 *
	 * @param string $bucket  "submit" or "token"; each has its own counter.
	 * @param int    $default Default number of requests allowed per window.
	 */
	public function efwp_is_rate_limited( $bucket, $default ) {
		$limit  = (int) apply_filters( 'egoi_simple_form_rate_limit', $default, $bucket );
		$window = (int) apply_filters( 'egoi_simple_form_rate_window', 10 * MINUTE_IN_SECONDS, $bucket );
		$ip     = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$key    = 'egoi_sf_rl_' . $bucket . '_' . md5( $ip );
		$count  = (int) get_transient( $key );

		if ( $count >= $limit ) {
			return true;
		}
		set_transient( $key, $count + 1, $window );
		return false;
	}

	/**
	 * Issues a fresh security token for the Elementor form, on demand via AJAX.
	 *
	 * The widget markup is rendered once and can be served from a static/page cache,
	 * so the token can no longer be baked into the HTML at render time (BB-26982) —
	 * it has to be requested right before submit, bypassing any page cache.
	 */
	public function efwp_generate_security_token() {
		// The request/response here carry no visitor-specific data (fixed URL, fixed
		// POST body), so an edge/proxy cache aggressive enough to cache admin-ajax.php
		// can serve the same cached token to every visitor, defeating BB-26982's fix.
		// Explicit no-cache headers stop well-behaved caches from storing this response.
		nocache_headers();

		// The token is bound to the form it was issued for (BB-30278), so it
		// can't be reused to submit a different form.
		$form = isset( $_POST['form'] ) ? sanitize_text_field( wp_unslash( $_POST['form'] ) ) : '';
		if ( ! preg_match( '/^(simple-[0-9]+|elementor-[a-z0-9]+|widget)$/', $form ) ) {
			wp_die( '', '', array( 'response' => 400 ) );
		}
		// Only issue tokens for forms that exist and can be submitted, and cap how
		// many tokens (transients) one IP can create.
		if ( empty( $this->efwp_get_simple_form_config( $form ) ) ) {
			wp_die( '', '', array( 'response' => 400 ) );
		}
		if ( $this->efwp_is_rate_limited( 'token', 30 ) ) {
			wp_die( '', '', array( 'response' => 429 ) );
		}

		$nonce = uniqid( 'egoi_validator_', true );
		set_transient( 'egoi_validator_' . $nonce, $form, 3600 );

		echo esc_html( $nonce );

		wp_die();
	}

	public function hookEcommerce() {

		if ( is_admin() ) {
			return false;
		}

		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return false;
		}

		$options = $this->load_options();

		$client_info     = get_option( 'egoi_client' );
        $client_id       = isset($client_info->general_info->client_id) ? $client_info->general_info->client_id : '';
		$track_social_id = ! empty( $options['social_track'] ) && ! empty( $options['social_track_id'] ) ? $options['social_track_id'] : null;

		if(empty($client_id)){
			return false;
		}
		
		require_once plugin_dir_path( __FILE__ ) . 'includes/TrackingEngageSDK.php';
		$track = new TrackingEngageSDK( $client_id, $options['list'], false, $track_social_id );
		if ( ! empty( $options['list'] ) && ! empty( $options['track'] ) && empty( $options['domain'] ) ) {
			$track->getStartUp();
		}
		if ( ! empty( $options['list'] ) && ! empty( $options['track'] ) && ! empty( $options['domain'] ) ) {
			$track->getStartUpCS( $options['domain'] );
		}
		if ( isset( $options['social_track'] ) && $options['social_track'] ) {
			$track->getStartUpSocial();
		}
		if ( class_exists( 'WooCommerce' ) && is_product() && isset( $options['social_track_json'] ) ) {
			$track->getProductLdJSON();
		}
	}

	public function hookEcommerceSetOrder( $order_id = false ) {

		$options = $this->load_options();

		if ( empty( $options['list'] ) || empty( $options['track'] ) ) {
			return false;} //list && tracking&engage setup check
		$client_info = get_option( 'egoi_client' );
		$client_id   = $client_info->general_info->client_id;

		require_once plugin_dir_path( __FILE__ ) . 'includes/TrackingEngageSDK.php';
		$track = new TrackingEngageSDK( $client_id, $options['list'], $order_id );
		$track->setOrder();
	}

	public function hookCartBackend() {
		$variations = $this->catalogsIsVariations();
		$options    = $this->load_options();
		require_once plugin_dir_path( __FILE__ ) . '../includes/class-egoi-for-wp-convert.php';
		$converter = new EgoiConverter( $options );
		$converter->convertCart( $variations );
		return true;
	}


	private function catalogsIsVariations() {
		require_once plugin_dir_path( __FILE__ ) . '../includes/class-egoi-for-wp-products-bo.php';
		$options_catalogs = EgoiProductsBo::getCatalogOptions();
		$options_catalogs = empty( $options_catalogs ) ? array() : $options_catalogs;
		$variation        = false;
		foreach ( $options_catalogs as $options_catalog ) {
			$variation = $variation || ( empty( $options_catalog['variations'] ) ? false : true );
		}
		return $variation;
	}

	public function hookEcommerceGetOrder( $order = false ) {
		$options = $this->load_options();

		if ( version_compare( get_option( 'woocommerce_version' ), '3.0.0', '>=' ) ) {
			if ( is_numeric( $order ) ) {
				$order_id = $order;
			} else {
				$order_id = $order->get_id();
			}
		} else {
			if ( is_numeric( $order ) ) {
				$order_id = $order;
			} else {
				$order_id = $order->id;
			}
		}

		if ( empty( $options['list'] ) || empty( $options['track'] ) ) {
			return false;
		} //list && tracking&engage setup check

		$client_info = get_option( 'egoi_client' );
		$client_id   = $client_info->general_info->client_id;
		require_once plugin_dir_path( __FILE__ ) . 'includes/TrackingEngageSDK.php';
		$track = new TrackingEngageSDK( $client_id, $options['list'], $order_id );
		$track->getOrder();
	}

	public function loadPopups() {

		require_once plugin_dir_path( __FILE__ ) . '../includes/class-egoi-for-wp-popup.php';

		$popups = EgoiPopUp::getSavedPopUps();

		foreach ( $popups as $popup_id ) {
			$popup = new EgoiPopUp( $popup_id );
			$popup->printPopup();
		}

	}

	private function load_options() {

		static $defaults = array(
			'list'                   => '',
			'enabled'                => 0,
			'egoi_newsletter_active' => 0,
			'track'                  => 1,
			'social-track'           => 0,
			'role'                   => 'All',
		);

		if ( ! get_option( Egoi_For_Wp_Admin::OPTION_NAME, array() ) ) {
			add_option( Egoi_For_Wp_Admin::OPTION_NAME, array( $defaults ) );
		} else {
			$options = (array) get_option( Egoi_For_Wp_Admin::OPTION_NAME, array() );

			$options = array_merge( $defaults, $options );
			return (array) apply_filters( 'egoi_sync_options', $options );
		}
	}

}
