<?php
/**
 * Removes Addonly's data on delete, only when the shop owner asked for it in the settings.
 * Order item values stay: they are part of the order record.
 *
 * @package Addonly
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( 'yes' !== get_option( 'addonly_delete_data', 'no' ) ) {
	return;
}

$addonly_groups = get_posts(
	array(
		'post_type'      => 'addonly_group',
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'fields'         => 'ids',
	)
);
foreach ( $addonly_groups as $addonly_group_id ) {
	wp_delete_post( $addonly_group_id, true );
}
delete_option( 'addonly_show_prices_in_cart' );
delete_option( 'addonly_delete_data' );
delete_post_meta_by_key( '_addonly_groups' );
delete_post_meta_by_key( '_addonly_disable' );
