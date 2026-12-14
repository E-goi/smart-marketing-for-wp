

<table border="0" cellpadding="0" cellspacing="0">
	<tr>
		<td valign="top" style="width:100%; margin: auto;">   
			<table border="0" cellpadding="0" cellspacing="0" width="100%" style="width:100%; margin: auto;">

<?php
// $thumbnail comes as a 'src="<url>"' attribute string: print only the escaped URL.
$thumbnail_url = '';
if ( ! empty( $thumbnail ) && preg_match( '/src="([^"]*)"/', $thumbnail, $thumbnail_match ) ) {
	$thumbnail_url = $thumbnail_match[1];
}
?>
<?php if ( ! empty( $thumbnail_url ) ) { ?>

				<a href="<?php echo esc_url( $blog_info['url'] ); ?>">
					<div style="text-align:center"><img src="<?php echo esc_url( $thumbnail_url ); ?>" style="text-align:center; width: 100%; margin-bottom: 20px;"></div>
				</a><tr>

<?php } ?>

				<table border="0" cellpadding="0" cellspacing="0" style="padding: 0 1% 0 1%">
					<p><?php echo wp_kses_post( $content ); ?></p>
				</table>
			</table>    
		</td>
	</tr>
</table>



