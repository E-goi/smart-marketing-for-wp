<?php
if ( ! defined( 'ABSPATH' ) ) {
	die();
}
$dir = plugin_dir_path( __FILE__ ) . 'capture/';
require_once $dir . '/functions.php';
require_once plugin_dir_path( __FILE__ ) . 'egoi-for-wp-common.php';
$sub_var = sanitize_key( isset( $_GET['sub'] )?$_GET['sub']:'' );
$page    = array(
	'home'           => ! isset( $_GET['sub'] ),
	'contact-form-7' => $sub_var == 'contact-form-7',
	'post-comment'   => $sub_var == 'post-comment',
	'gravity-forms'  => $sub_var == 'gravity-forms',
);

if ( isset( $_POST['action'] ) ) {
	Egoi_For_Wp_Admin::verify_admin_form( 'integrations' );

	// Only the plugin's own integrations option is saved here, and only with
	// the fields its forms send: the option name and its keys never come
	// from the request.
	$prev_data = get_option( 'egoi_int' );
	$post      = array();

	if ( isset( $_POST['egoi_int'] ) && is_array( $_POST['egoi_int'] ) ) {
		foreach ( array( 'enable_cf', 'list_cf', 'edit', 'enable_pc', 'list_cp', 'enable_gf', 'edit_gf' ) as $key ) {
			if ( isset( $_POST['egoi_int'][ $key ] ) && is_scalar( $_POST['egoi_int'][ $key ] ) ) {
				$post['egoi_int'][ $key ] = sanitize_key( wp_unslash( $_POST['egoi_int'][ $key ] ) );
			}
		}
	}

	if ( isset( $_POST['contact_form'] ) && is_array( $_POST['contact_form'] ) ) {
		$post['contact_form'] = array_values( array_filter( array_map( 'absint', $_POST['contact_form'] ) ) );
	}

	if ( ! empty( $_POST['egoi_map_to_save'] ) && ! empty( $_POST['gravity_form'] ) ) {
		$gravity_form = absint( $_POST['gravity_form'] );
		$obj          = json_decode( wp_unslash( $_POST['egoi_map_to_save'] ), true );
		$map          = array();
		if ( is_array( $obj ) ) {
			foreach ( $obj as $field ) {
				if ( is_array( $field ) && isset( $field[0], $field[1] ) && is_scalar( $field[0] ) && is_scalar( $field[1] ) ) {
					$map[ sanitize_text_field( (string) $field[0] ) ] = sanitize_text_field( (string) $field[1] );
				}
			}
		}
		Egoi_For_Wp::setGravityFormsInfo( $gravity_form, $map );
		if ( ! empty( $_POST['gf_tag'] ) && is_scalar( $_POST['gf_tag'] ) ) {
			Egoi_For_Wp::setGravityFormsTag( $gravity_form, sanitize_text_field( wp_unslash( $_POST['gf_tag'] ) ) );
		}
	}

	if ( empty( $prev_data ) || ! is_array( $prev_data ) ) {
		update_option( 'egoi_int', $post );
	} else {
		update_option( 'egoi_int', array_replace_recursive( $prev_data, $post ) );
	}

	echo get_notification( __( 'Success', 'egoi-for-wp' ), __( 'Integrations Settings Updated!', 'egoi-for-wp' ) );
}

$lists = $this->egoiWpApiV3->getLists();

$opt    = get_option( 'egoi_int' );
$egoint = $opt['egoi_int'];

if ( !isset($egoint['enable_pc']) || ! $egoint['enable_pc'] ) {
	$egoint['enable_pc'] = 0;
}

if ( !isset($egoint['enable_cf']) || ! $egoint['enable_cf'] ) {
	$egoint['enable_cf'] = 0;
}

if ( !isset($egoint['enable_gf']) || ! $egoint['enable_gf'] ) {
	$egoint['enable_gf'] = 0;
}

?>
<style type="text/css">
.form-table th{
	padding: 20px 10px 20px 10px !important;
}
</style>

<div class="smsnf">
	<div class="smsnf-modal-bg"></div>
	<!-- Header -->
	<header>
		<div class="wrapper-loader-egoi">
			<h1>Smart Marketing > <b><?php _e( 'Integrations', 'egoi-for-wp' ); ?></b></h1>
			<?php echo getLoader( 'egoi-loader', false ); ?>
		</div>
		<nav>
			<ul>
				<li><a class="home <?php echo $page['home'] ? '-select' : ''; ?>" href="?page=egoi-4-wp-integrations"><?php getHomeSvg(); ?></a></li>
				<li><a class="<?php echo $page['contact-form-7'] ? '-select' : ''; ?>" href="?page=egoi-4-wp-integrations&sub=contact-form-7"><?php _e( 'Contact Form 7', 'egoi-for-wp' ); ?></a></li>
				<li><a class="<?php echo $page['post-comment'] ? '-select' : ''; ?>" href="?page=egoi-4-wp-integrations&sub=post-comment"><?php _e( 'Post Comment', 'egoi-for-wp' ); ?></a></li>
				<li><a class="<?php echo $page['gravity-forms'] ? '-select' : ''; ?>" href="?page=egoi-4-wp-integrations&sub=gravity-forms"><?php _e( 'Gravity Forms', 'egoi-for-wp' ); ?></a></li>

			</ul>
		</nav>
	</header>
	<!-- / Header -->
	<!-- Content -->
	<main style="grid-template-columns: 3fr 1fr !important;">
		<!-- Content -->
		<section class="smsnf-content">

			<?php
			$sub_var = sanitize_key( isset($_GET['sub'])?$_GET['sub']:'' );
			if ( $sub_var == 'contact-form-7' ) {
				require_once plugin_dir_path( __FILE__ ) . 'integrations/contact-form-7.php';
			} elseif ( $sub_var == 'post-comment' ) {
				require_once plugin_dir_path( __FILE__ ) . 'integrations/post-comment.php';
			} elseif ( $sub_var == 'gravity-forms' ) {
				require_once plugin_dir_path( __FILE__ ) . 'integrations/gravity-forms.php';
			} else {
				require_once plugin_dir_path( __FILE__ ) . 'integrations/home.php';
			}

			?>
		</section>

		<section class="smsnf-pub">
			<div>
				<?php require 'egoi-for-wp-admin-sidebar.php'; ?>
			</div>
		</section>
		<!-- / Content -->
	</main>
</div>
