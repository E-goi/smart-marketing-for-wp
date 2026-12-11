<?php

if ( ! defined( 'ABSPATH' ) ) {
	die();
}
$dir = plugin_dir_path( __FILE__ ) . 'capture/';
require_once $dir . '/functions.php';
require_once plugin_dir_path( __FILE__ ) . 'egoi-for-wp-common.php';
$sub_var = sanitize_key( isset( $_GET['sub'] )?$_GET['sub']:'' );
$page    = array(
	'home'         => ! isset( $_GET['sub'] ),
	'campaign-rss' => $sub_var == 'campaign-rss',
	'rss-feed'     => $sub_var == 'rss-feed',
);
if ( isset( $_POST['action'] ) ) {
	// Nonce is emitted by settings_fields() in rssfeed/feed-rss.php.
	check_admin_referer( Egoi_For_Wp_Admin::OPTION_NAME . '-options' );

	$edit   = isset( $_GET['edit'] ) ? true : false;
	$result = $this->createFeed( $_POST, $edit );

	if ( $result ) {

		echo get_notification( __( 'Success', 'egoi-for-wp' ), __( 'RSS Feed saved!', 'egoi-for-wp' ) );

	} else {
		echo get_notification( __( 'Error', 'egoi-for-wp' ), __( 'Invalid RSS Feed code. The RSS Feed was not saved.', 'egoi-for-wp' ), 'error' );
	}
}

if ( isset( $_POST['egoi_rssfeed_delete'] ) ) {
	check_admin_referer( 'egoi_rssfeed_delete', 'egoi_rssfeed_delete_nonce' );

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'egoi-for-wp' ) );
	}

	$feed_option = sanitize_text_field( wp_unslash( $_POST['egoi_rssfeed_delete'] ) );

	// Only RSS feed options created by this plugin may be deleted.
	// Not sanitize_key(): it lowercases, and feed codes are mixed-case.
	if ( preg_match( '/^egoi_rssfeed_[A-Za-z0-9]+$/', $feed_option ) ) {
		delete_option( $feed_option );
	}
}

?>


<div class="smsnf">
	<div class="smsnf-modal-bg"></div>
	<!-- Header -->
	<header>
		<div class="wrapper-loader-egoi">
			<h1>Smart Marketing > <b><?php _e( 'RSS Feed', 'egoi-for-wp' ); ?></b></h1>
			<?php echo getLoader( 'egoi-loader', false ); ?>
		</div>
		<nav>
			<ul>
				<li><a class="home <?php echo $page['home'] ? '-select' : ''; ?>" href="?page=egoi-4-wp-rssfeed"><?php getHomeSvg(); ?></a></li>
				<li><a class="<?php echo $page['rss-feed'] ? '-select' : ''; ?>" href="?page=egoi-4-wp-rssfeed&sub=rss-feed&add=1"><?php _e( 'Rss Feed', 'egoi-for-wp' ); ?></a></li>
				<li><a class="<?php echo $page['campaign-rss'] ? '-select' : ''; ?>" href="?page=egoi-4-wp-rssfeed&sub=campaign-rss"><?php _e( 'Campaign Rss', 'egoi-for-wp' ); ?></a></li>
			</ul>
		</nav>
	</header>
	<!-- / Header -->
	<!-- Content -->
	<main style="grid-template-columns: 1fr !important;">
		<!-- Content -->
		<section class="smsnf-content">

			<?php
			$sub_var = sanitize_key( isset( $_GET['sub'] )?$_GET['sub']:'' );
			if ( isset( $_GET['sub'] ) && $sub_var == 'rss-feed' ) {
				require_once plugin_dir_path( __FILE__ ) . 'rssfeed/feed-rss.php';
			} elseif ( isset( $_GET['sub'] ) && $sub_var == 'campaign-rss' ) {
				require_once plugin_dir_path( __FILE__ ) . 'rssfeed/campaign-rss.php';
			} else {
				require_once plugin_dir_path( __FILE__ ) . 'rssfeed/home.php';
			}

			?>
		</section>
		<!-- / Content -->
	</main>
</div>

