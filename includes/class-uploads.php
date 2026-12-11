<?php
/**
 * Customer file uploads: stored outside the media library in a folder the web server won't list or serve,
 * and downloaded by shop managers through a nonce-checked admin link.
 *
 * @package Addonly
 */

namespace Addonly;

defined( 'ABSPATH' ) || exit;

/**
 * Uploads.
 */
class Uploads {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_post_addonly_download', array( __CLASS__, 'download' ) );
	}

	/**
	 * Base folder, created and protected on first use.
	 *
	 * @return string
	 */
	public static function dir() {
		$up  = wp_upload_dir( null, false );
		$dir = trailingslashit( $up['basedir'] ) . 'addonly-uploads';
		if ( ! is_dir( $dir ) ) {
			wp_mkdir_p( $dir );
		}
		if ( ! file_exists( $dir . '/.htaccess' ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- tiny static file in our own folder.
			file_put_contents( $dir . '/.htaccess', "Require all denied\nDeny from all\n" );
		}
		if ( ! file_exists( $dir . '/index.php' ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- tiny static file in our own folder.
			file_put_contents( $dir . '/index.php', "<?php\n// Silence is golden.\n" );
		}
		return $dir;
	}

	/**
	 * Validate and store one uploaded file.
	 *
	 * @param array $file  One entry shaped like $_FILES['x'].
	 * @param array $field Field definition.
	 * @return array|\WP_Error ['name' => original name, 'path' => relative stored path]
	 */
	public static function store( array $file, array $field ) {
		if ( ! isset( $file['error'] ) || UPLOAD_ERR_OK !== (int) $file['error'] || empty( $file['tmp_name'] ) ) {
			return new \WP_Error( 'addonly_upload', __( 'The file could not be uploaded. Please try again.', 'addonly' ) );
		}
		$max = (float) $field['file_max_mb'] * 1024 * 1024;
		if ( (int) $file['size'] > $max ) {
			/* translators: 1: field label, 2: size limit in MB. */
			return new \WP_Error( 'addonly_upload', sprintf( __( '%1$s: the file is larger than %2$s MB.', 'addonly' ), $field['label'], $field['file_max_mb'] ) );
		}
		$name    = sanitize_file_name( wp_basename( (string) $file['name'] ) );
		$check   = wp_check_filetype_and_ext( $file['tmp_name'], $name );
		$ext     = $check['ext'] ? strtolower( $check['ext'] ) : '';
		$allowed = explode( ',', $field['file_types'] );
		if ( ! $ext || ! in_array( $ext, $allowed, true ) ) {
			/* translators: 1: field label, 2: list of allowed file types. */
			return new \WP_Error( 'addonly_upload', sprintf( __( '%1$s: please upload one of these file types: %2$s.', 'addonly' ), $field['label'], implode( ', ', $allowed ) ) );
		}
		$sub          = gmdate( 'Y/m' );
		self::$target = self::dir() . '/' . $sub;
		wp_mkdir_p( self::$target );

		if ( ! function_exists( 'wp_handle_upload' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		$mimes = array();
		foreach ( get_allowed_mime_types() as $exts => $mime ) {
			if ( in_array( $ext, explode( '|', $exts ), true ) ) {
				$mimes[ $exts ] = $mime;
			}
		}
		$upload         = $file;
		$upload['name'] = wp_generate_password( 24, false ) . '.' . $ext;
		$upload['type'] = $check['type'];

		add_filter( 'upload_dir', array( __CLASS__, 'upload_dir' ), 999 );
		$result = wp_handle_upload(
			$upload,
			array(
				'test_form' => false,
				'mimes'     => $mimes,
				'action'    => 'addonly_upload',
			)
		);
		remove_filter( 'upload_dir', array( __CLASS__, 'upload_dir' ), 999 );

		if ( empty( $result['file'] ) || ! empty( $result['error'] ) ) {
			return new \WP_Error( 'addonly_upload', __( 'The file could not be saved. Please try again.', 'addonly' ) );
		}
		return array(
			'name' => $name,
			'path' => $sub . '/' . wp_basename( $result['file'] ),
		);
	}

	/**
	 * Folder the current upload goes to.
	 *
	 * @var string
	 */
	private static $target = '';

	/**
	 * Point wp_handle_upload() at our private folder.
	 *
	 * @param array $dirs Upload dirs.
	 * @return array
	 */
	public static function upload_dir( $dirs ) {
		$dirs['path']   = self::$target;
		$dirs['url']    = '';
		$dirs['subdir'] = '';
		$dirs['error']  = false;
		return $dirs;
	}

	/**
	 * Admin download link for a stored file.
	 *
	 * @param string $path Relative path.
	 * @param string $name Customer's original file name, used for the saved file.
	 * @return string
	 */
	public static function download_url( $path, $name = '' ) {
		$url = add_query_arg(
			array(
				'action' => 'addonly_download',
				'file'   => rawurlencode( $path ),
				'name'   => rawurlencode( $name ),
			),
			admin_url( 'admin-post.php' )
		);
		return wp_nonce_url( $url, 'addonly_download_' . $path . '|' . $name );
	}

	/**
	 * Stream a stored file to a shop manager.
	 */
	public static function download() {
		if ( ! current_user_can( 'edit_shop_orders' ) ) { // phpcs:ignore WordPress.WP.Capabilities.Unknown -- WooCommerce capability.
			wp_die( esc_html__( 'You are not allowed to download this file.', 'addonly' ), 403 );
		}
		$path = isset( $_GET['file'] ) ? sanitize_text_field( wp_unslash( $_GET['file'] ) ) : '';
		$name = isset( $_GET['name'] ) ? sanitize_text_field( wp_unslash( $_GET['name'] ) ) : '';
		check_admin_referer( 'addonly_download_' . $path . '|' . $name );
		if ( ! preg_match( '#^\d{4}/\d{2}/[A-Za-z0-9-]+\.[a-z0-9]+$#', $path ) ) {
			wp_die( esc_html__( 'File not found.', 'addonly' ), 404 );
		}
		$full = self::dir() . '/' . $path;
		if ( ! is_file( $full ) ) {
			wp_die( esc_html__( 'File not found.', 'addonly' ), 404 );
		}
		$type = wp_check_filetype( $full );
		nocache_headers();
		header( 'Content-Type: ' . ( $type['type'] ? $type['type'] : 'application/octet-stream' ) );
		// Save under the customer's name, but always with the stored file's real extension.
		$ext  = pathinfo( $full, PATHINFO_EXTENSION );
		$base = sanitize_file_name( pathinfo( $name, PATHINFO_FILENAME ) );
		$save = ( '' !== $base ? $base : 'upload' ) . '.' . $ext;
		header( 'Content-Disposition: attachment; filename="' . str_replace( '"', '', $save ) . '"' );
		header( 'Content-Length: ' . filesize( $full ) );
		header( 'X-Content-Type-Options: nosniff' );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- streaming a private file.
		readfile( $full );
		exit;
	}
}
