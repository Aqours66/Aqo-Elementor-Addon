<?php
/**
 * Form file uploads
 *
 * Validates, stores and serves the files sent through the Form widget's
 * "File upload" field.
 *
 * Files are saved in wp-content/uploads/imagint-forms/<random folder>/ with a
 * deny-all .htaccess, so nobody can open them by URL. Administrators download
 * them from the Form Submissions screen through a nonce-protected endpoint.
 * (On Nginx, .htaccess is ignored: the random folder name is then the only
 * protection, so add a "location ~ /imagint-forms/ { deny all; }" rule.)
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Imagint_Form_Uploads {

	const DIR  = 'imagint-forms';
	const META = '_imagint_form_files';

	public static function init() {
		add_action( 'admin_post_imagint_form_download', array( __CLASS__, 'download' ) );
		add_action( 'before_delete_post', array( __CLASS__, 'cleanup' ) );
	}

	/* =====================================================
	 * Settings helpers (shared with the widget)
	 * =================================================== */

	/** Never accepted, whatever the widget says. */
	public static function blocked_extensions() {
		return array(
			'php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'phar', 'pht', 'phps',
			'pl', 'py', 'cgi', 'asp', 'aspx', 'jsp', 'jspx', 'sh', 'bash', 'bat', 'cmd', 'com',
			'exe', 'msi', 'dll', 'scr', 'vbs', 'js', 'mjs', 'jar', 'htm', 'html', 'xhtml', 'svg',
			'htaccess', 'htpasswd', 'ini', 'swf',
		);
	}

	public static function default_extensions() {
		return 'jpg, jpeg, png, pdf, doc, docx';
	}

	/** "jpg, .PNG ; pdf" => array( 'jpg', 'png', 'pdf' ). Falls back to the default list when empty. */
	public static function parse_extensions( $text ) {
		$out = array();
		foreach ( preg_split( '/[\s,;|]+/', strtolower( (string) $text ) ) as $ext ) {
			$ext = preg_replace( '/[^a-z0-9]/', '', $ext );
			if ( '' !== $ext && ! in_array( $ext, self::blocked_extensions(), true ) && ! in_array( $ext, $out, true ) ) {
				$out[] = $ext;
			}
		}
		if ( empty( $out ) && '' !== trim( (string) $text ) ) {
			// Everything typed was blocked: accept nothing rather than the default.
			return array();
		}
		return empty( $out ) ? self::parse_extensions( self::default_extensions() ) : $out;
	}

	/** Size limit in bytes for one file: the widget's MB value, never above what the server allows. */
	public static function max_bytes( $mb ) {
		$mb = (float) $mb;
		if ( $mb <= 0 ) {
			$mb = 5;
		}
		$mb = min( 100, $mb );
		return (int) min( $mb * MB_IN_BYTES, wp_max_upload_size() );
	}

	/** WordPress' mime table reduced to the extensions the field accepts. */
	private static function allowed_mimes( array $exts ) {
		$out = array();
		foreach ( get_allowed_mime_types() as $pattern => $mime ) {
			foreach ( explode( '|', $pattern ) as $e ) {
				if ( in_array( $e, $exts, true ) ) {
					$out[ $pattern ] = $mime;
					break;
				}
			}
		}
		return $out;
	}

	/* =====================================================
	 * Checking a submission's files (nothing is moved yet)
	 * =================================================== */

	/** The files PHP received for one field, as a flat list (empty slots skipped). */
	private static function collect( $name ) {
		$out = array();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- public form endpoint; every value is validated in check().
		if ( empty( $_FILES[ $name ] ) || ! is_array( $_FILES[ $name ] ) || ! isset( $_FILES[ $name ]['name'] ) ) {
			return $out;
		}
		$raw   = $_FILES[ $name ]; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput
		$names = (array) $raw['name'];
		$tmp   = isset( $raw['tmp_name'] ) ? (array) $raw['tmp_name'] : array();
		$err   = isset( $raw['error'] ) ? (array) $raw['error'] : array();

		foreach ( $names as $i => $n ) {
			$e = isset( $err[ $i ] ) && ! is_array( $err[ $i ] ) ? (int) $err[ $i ] : UPLOAD_ERR_NO_FILE;
			if ( UPLOAD_ERR_NO_FILE === $e ) {
				continue;
			}
			$out[] = array(
				'name'     => is_string( $n ) ? wp_unslash( $n ) : '',
				'tmp_name' => ( isset( $tmp[ $i ] ) && is_string( $tmp[ $i ] ) ) ? $tmp[ $i ] : '',
				'error'    => $e,
			);
		}
		return $out;
	}

	/**
	 * Validate the files of one field.
	 *
	 * @param array  $f            Normalized field (see Imagint_Form_Handler::normalize_fields()).
	 * @param string $msg_required "Required" message.
	 * @return array { error: string (empty = fine), files: list of { name, tmp_name, size, type } }
	 */
	public static function check( array $f, $msg_required ) {
		$files = self::collect( $f['name'] );

		if ( empty( $files ) ) {
			return array(
				'error' => $f['required'] ? $msg_required : '',
				'files' => array(),
			);
		}

		$limit = $f['multiple'] ? max( 1, (int) $f['max_files'] ) : 1;
		if ( count( $files ) > $limit ) {
			return array(
				'error' => 1 === $limit
					? __( 'Please upload one file only.', 'elementor-addon' )
					/* translators: %d: number of files */
					: sprintf( __( 'You can upload up to %d files.', 'elementor-addon' ), $limit ),
				'files' => array(),
			);
		}

		$too_big  = sprintf(
			/* translators: %s: size limit, e.g. 5 MB */
			__( 'This file is too large. The limit is %s.', 'elementor-addon' ),
			size_format( $f['file_max'] )
		);
		$bad_type = sprintf(
			/* translators: %s: list of file extensions */
			__( 'This file type is not allowed. Allowed: %s.', 'elementor-addon' ),
			strtoupper( implode( ', ', $f['file_exts'] ) )
		);
		$failed = __( 'The file could not be uploaded. Please try again.', 'elementor-addon' );

		$mimes = self::allowed_mimes( $f['file_exts'] );
		$clean = array();

		foreach ( $files as $file ) {
			if ( UPLOAD_ERR_OK !== $file['error'] ) {
				$big = in_array( $file['error'], array( UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE ), true );
				return array( 'error' => $big ? $too_big : $failed, 'files' => array() );
			}
			if ( '' === $file['tmp_name'] || ! is_uploaded_file( $file['tmp_name'] ) ) {
				return array( 'error' => $failed, 'files' => array() );
			}

			$size = (int) filesize( $file['tmp_name'] );
			if ( $size <= 0 ) {
				return array( 'error' => $failed, 'files' => array() );
			}
			if ( $size > $f['file_max'] ) {
				return array( 'error' => $too_big, 'files' => array() );
			}

			// sanitize_file_name() also defuses names like "shell.php.jpg".
			$name = sanitize_file_name( $file['name'] );
			$ext  = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
			if ( '' === $name || '' === $ext || ! in_array( $ext, $f['file_exts'], true ) ) {
				return array( 'error' => $bad_type, 'files' => array() );
			}

			// Looks at the real content, not just the name.
			$check = wp_check_filetype_and_ext( $file['tmp_name'], $name, $mimes );
			if ( empty( $check['ext'] ) || empty( $check['type'] ) || ! in_array( strtolower( $check['ext'] ), $f['file_exts'], true ) ) {
				return array( 'error' => $bad_type, 'files' => array() );
			}

			$clean[] = array(
				'name'     => $name,
				'tmp_name' => $file['tmp_name'],
				'size'     => $size,
				'type'     => $check['type'],
			);
		}

		return array( 'error' => '', 'files' => $clean );
	}

	/* =====================================================
	 * Storing
	 * =================================================== */

	private static function base_path() {
		$up = wp_upload_dir( null, false );
		if ( ! empty( $up['error'] ) || empty( $up['basedir'] ) ) {
			return '';
		}
		return trailingslashit( $up['basedir'] ) . self::DIR;
	}

	/** Creates the base folder and its protection files once. */
	private static function prepare_base() {
		$base = self::base_path();
		if ( '' === $base || ! wp_mkdir_p( $base ) ) {
			return '';
		}

		$htaccess = $base . '/.htaccess';
		if ( ! file_exists( $htaccess ) ) {
			$rules  = "# Imagint form uploads: never serve these files directly.\n";
			$rules .= "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n";
			$rules .= "<IfModule !mod_authz_core.c>\nOrder allow,deny\nDeny from all\n</IfModule>\n";
			@file_put_contents( $htaccess, $rules ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
		}
		if ( ! file_exists( $base . '/index.php' ) ) {
			@file_put_contents( $base . '/index.php', "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
		}
		return $base;
	}

	/**
	 * Move the checked files into one new random folder.
	 *
	 * @param array $pending List of { field: normalized field, files: output of check() }.
	 * @return array|false List of { label, name, path (relative), size, type, abs }, or false on failure.
	 */
	public static function store( array $pending ) {
		$base = self::prepare_base();
		if ( '' === $base ) {
			return false;
		}

		$sub = wp_generate_password( 32, false, false );
		$dir = $base . '/' . $sub;
		if ( ! wp_mkdir_p( $dir ) ) {
			return false;
		}

		$stored = array();
		foreach ( $pending as $item ) {
			foreach ( $item['files'] as $file ) {
				$fname = wp_unique_filename( $dir, $file['name'] );
				$dest  = $dir . '/' . $fname;

				if ( ! @move_uploaded_file( $file['tmp_name'], $dest ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
					self::remove_dir( $dir );
					return false;
				}
				@chmod( $dest, 0644 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions

				$stored[] = array(
					'label' => $item['field']['label'],
					'name'  => $fname,
					'path'  => $sub . '/' . $fname,
					'size'  => $file['size'],
					'type'  => $file['type'],
					'abs'   => $dest,
				);
			}
		}

		return $stored;
	}

	/** Delete stored files (and their folder) that came from store(). */
	public static function delete( array $stored ) {
		$dirs = array();
		foreach ( $stored as $file ) {
			if ( empty( $file['abs'] ) ) {
				continue;
			}
			$dirs[ dirname( $file['abs'] ) ] = true;
		}
		foreach ( array_keys( $dirs ) as $dir ) {
			self::remove_dir( $dir );
		}
	}

	/** Remove a folder created by store(), only ever inside the uploads base folder. */
	private static function remove_dir( $dir ) {
		$base = realpath( self::base_path() );
		$real = realpath( $dir );
		if ( ! $base || ! $real || 0 !== strpos( $real, $base . DIRECTORY_SEPARATOR ) || ! is_dir( $real ) ) {
			return;
		}
		foreach ( (array) scandir( $real ) as $entry ) {
			if ( '.' === $entry || '..' === $entry ) {
				continue;
			}
			$path = $real . DIRECTORY_SEPARATOR . $entry;
			if ( is_file( $path ) ) {
				@unlink( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
			}
		}
		@rmdir( $real ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
	}

	/** Absolute path of a stored file from its relative path, or '' if it is missing or outside the base folder. */
	public static function resolve( $relative ) {
		$base = realpath( self::base_path() );
		if ( ! $base ) {
			return '';
		}
		$abs = realpath( $base . '/' . ltrim( (string) $relative, '/\\' ) );
		if ( ! $abs || 0 !== strpos( $abs, $base . DIRECTORY_SEPARATOR ) || ! is_file( $abs ) ) {
			return '';
		}
		return $abs;
	}

	/* =====================================================
	 * Admin: download and clean-up
	 * =================================================== */

	public static function download_url( $post_id, $index ) {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action'     => 'imagint_form_download',
					'submission' => (int) $post_id,
					'file'       => (int) $index,
				),
				admin_url( 'admin-post.php' )
			),
			'imagint_dl_' . (int) $post_id . '_' . (int) $index
		);
	}

	public static function download() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'elementor-addon' ), '', array( 'response' => 403 ) );
		}

		$post_id = isset( $_GET['submission'] ) ? absint( $_GET['submission'] ) : 0;
		$index   = isset( $_GET['file'] ) ? absint( $_GET['file'] ) : 0;
		check_admin_referer( 'imagint_dl_' . $post_id . '_' . $index );

		$files = ( Imagint_Form_Handler::CPT === get_post_type( $post_id ) ) ? get_post_meta( $post_id, self::META, true ) : array();
		if ( ! is_array( $files ) || ! isset( $files[ $index ]['path'] ) ) {
			wp_die( esc_html__( 'File not found.', 'elementor-addon' ), '', array( 'response' => 404 ) );
		}

		$abs = self::resolve( $files[ $index ]['path'] );
		if ( '' === $abs ) {
			wp_die( esc_html__( 'This file no longer exists on the server.', 'elementor-addon' ), '', array( 'response' => 404 ) );
		}

		$name = isset( $files[ $index ]['name'] ) ? (string) $files[ $index ]['name'] : basename( $abs );

		while ( ob_get_level() > 0 ) {
			ob_end_clean();
		}
		nocache_headers();
		header( 'Content-Type: application/octet-stream' );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Content-Length: ' . filesize( $abs ) );
		header( 'Content-Disposition: attachment; filename="' . str_replace( array( '"', '\\', "\r", "\n" ), '', $name ) . '"; filename*=UTF-8\'\'' . rawurlencode( $name ) );
		readfile( $abs ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}

	/** Deleting a submission deletes its files. */
	public static function cleanup( $post_id ) {
		if ( Imagint_Form_Handler::CPT !== get_post_type( $post_id ) ) {
			return;
		}
		$files = get_post_meta( $post_id, self::META, true );
		if ( ! is_array( $files ) ) {
			return;
		}
		$stored = array();
		foreach ( $files as $file ) {
			if ( empty( $file['path'] ) ) {
				continue;
			}
			$abs = self::resolve( $file['path'] );
			if ( '' !== $abs ) {
				$stored[] = array( 'abs' => $abs );
			}
		}
		self::delete( $stored );
	}
}
