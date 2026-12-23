<?php
/**
 * File storage and atomic PDF management for Royal Woo2PDF.
 *
 * Manages wp-content/uploads/royal-woo2pdf/, index.html protection,
 * dated filenames, atomic replacement of latest.pdf, listing, deletion, and cleanup.
 *
 * @package RoyalWoo2PDF
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RW2P_Storage
 */
class RW2P_Storage {

	/**
	 * Output folder slug inside wp-content/uploads/.
	 *
	 * @var string
	 */
	const FOLDER_NAME = 'royal-woo2pdf';

	/**
	 * Permanent latest file name.
	 *
	 * @var string
	 */
	const LATEST_FILENAME = 'latest.pdf';

	/**
	 * Strict regex for valid dated catalog filenames.
	 *
	 * Allows an optional -N collision suffix if generated twice in the same second.
	 *
	 * @var string
	 */
	const DATED_PATTERN = '/^catalog-\d{4}-\d{2}-\d{2}-\d{6}(?:-\d{1,3})?\.pdf$/';

	/**
	 * Get the absolute output directory path (with trailing slash).
	 *
	 * @return string
	 */
	public static function get_output_dir() {
		$upload = wp_upload_dir();
		return trailingslashit( wp_normalize_path( $upload['basedir'] ) ) . self::FOLDER_NAME . '/';
	}

	/**
	 * Get the public URL of the output directory (with trailing slash).
	 *
	 * @return string
	 */
	public static function get_output_url() {
		$upload = wp_upload_dir();
		return trailingslashit( $upload['baseurl'] ) . self::FOLDER_NAME . '/';
	}

	/**
	 * Get the absolute path for temporary working files (with trailing slash).
	 *
	 * @return string
	 */
	public static function get_temp_dir() {
		return self::get_output_dir() . 'tmp/';
	}

	/**
	 * Get the absolute path of latest.pdf.
	 *
	 * @return string
	 */
	public static function get_latest_path() {
		return self::get_output_dir() . self::LATEST_FILENAME;
	}

	/**
	 * Get the public URL of latest.pdf.
	 *
	 * @return string
	 */
	public static function get_latest_url() {
		return self::get_output_url() . self::LATEST_FILENAME;
	}

	/**
	 * Check whether latest.pdf exists and is readable.
	 *
	 * @return bool
	 */
	public static function latest_exists() {
		$path = self::get_latest_path();
		return is_file( $path ) && is_readable( $path ) && filesize( $path ) > 0;
	}

	/**
	 * Ensure the output directory, temp directory, and silence index.html exist.
	 *
	 * @return bool|WP_Error True on success, WP_Error on failure.
	 */
	public static function ensure_output_dir() {
		$dir = self::get_output_dir();

		if ( ! is_dir( $dir ) && ! wp_mkdir_p( $dir ) ) {
			return new WP_Error(
				'rw2p_dir_create_failed',
				__( 'Could not create the PDF output folder inside wp-content/uploads/royal-woo2pdf/. Please check directory permissions.', 'royal-woo2pdf' )
			);
		}

		$index_file = $dir . 'index.html';
		if ( ! file_exists( $index_file ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			@file_put_contents( $index_file, "<!-- Silence is golden. -->\n" );
		}

		$tmp_dir = self::get_temp_dir();
		if ( ! is_dir( $tmp_dir ) ) {
			wp_mkdir_p( $tmp_dir );
		}

		$tmp_index = $tmp_dir . 'index.html';
		if ( is_dir( $tmp_dir ) && ! file_exists( $tmp_index ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			@file_put_contents( $tmp_index, "<!-- Silence is golden. -->\n" );
		}

		$tmp_htaccess = $tmp_dir . '.htaccess';
		if ( is_dir( $tmp_dir ) && ! file_exists( $tmp_htaccess ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			@file_put_contents( $tmp_htaccess, "Deny from all\n" );
		}

		return true;
	}

	/**
	 * Build a unique dated filename using site local time.
	 *
	 * @return string
	 */
	public static function build_dated_filename() {
		$dir  = self::get_output_dir();
		$base = 'catalog-' . current_time( 'Y-m-d-His' );
		$name = $base . '.pdf';

		$counter = 2;
		while ( file_exists( $dir . $name ) && $counter <= 999 ) {
			$name = $base . '-' . $counter . '.pdf';
			$counter++;
		}

		return $name;
	}

	/**
	 * Verify that a temporary file is a valid PDF.
	 *
	 * @param string $path Absolute path to file.
	 * @return bool
	 */
	public static function is_valid_pdf_file( $path ) {
		if ( ! is_file( $path ) || ! is_readable( $path ) ) {
			return false;
		}

		$size = filesize( $path );
		if ( false === $size || $size < 500 ) {
			return false;
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		$handle = @fopen( $path, 'rb' );
		if ( ! $handle ) {
			return false;
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread
		$header = fread( $handle, 5 );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		fclose( $handle );

		return '%PDF-' === $header;
	}

	/**
	 * Atomically save a completed temp PDF as both the dated file and latest.pdf.
	 *
	 * Never deletes or overwrites the previous latest.pdf until the new file is fully verified.
	 *
	 * @param string $temp_path Completed temporary PDF file path.
	 * @return array|WP_Error Saved file details on success, WP_Error on failure.
	 */
	public static function commit_pdf( $temp_path ) {
		$dir_check = self::ensure_output_dir();
		if ( is_wp_error( $dir_check ) ) {
			return $dir_check;
		}

		if ( ! self::is_valid_pdf_file( $temp_path ) ) {
			return new WP_Error(
				'rw2p_invalid_pdf',
				__( 'The generated file did not pass PDF integrity checks. Existing catalog files were left untouched.', 'royal-woo2pdf' )
			);
		}

		$output_dir     = self::get_output_dir();
		$dated_filename = self::build_dated_filename();
		$dated_path     = $output_dir . $dated_filename;
		$latest_path    = self::get_latest_path();

		// Stage a dated copy and verify it.
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_copy
		if ( ! @copy( $temp_path, $dated_path ) || ! self::is_valid_pdf_file( $dated_path ) ) {
			self::safe_unlink( $dated_path );
			return new WP_Error(
				'rw2p_dated_write_failed',
				__( 'Could not save the dated catalog PDF. Existing catalog files were left untouched.', 'royal-woo2pdf' )
			);
		}

		// Stage latest.pdf in a temp file inside the same directory for an atomic rename.
		$latest_stage = self::get_temp_dir() . 'latest-stage-' . wp_generate_password( 12, false ) . '.pdf';
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_copy
		if ( ! @copy( $dated_path, $latest_stage ) || ! self::is_valid_pdf_file( $latest_stage ) ) {
			self::safe_unlink( $latest_stage );
			return new WP_Error(
				'rw2p_latest_stage_failed',
				__( 'Could not prepare the new latest.pdf file. The previous latest.pdf was left untouched.', 'royal-woo2pdf' )
			);
		}

		// Attempt atomic replace.
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rename
		$replaced = @rename( $latest_stage, $latest_path );
		if ( ! $replaced ) {
			// Fallback on filesystems where rename cannot overwrite an existing destination.
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_copy
			$copied = @copy( $latest_stage, $latest_path );
			self::safe_unlink( $latest_stage );
			if ( ! $copied || ! self::is_valid_pdf_file( $latest_path ) ) {
				return new WP_Error(
					'rw2p_latest_replace_failed',
					__( 'Could not replace latest.pdf. Please check file permissions inside wp-content/uploads/royal-woo2pdf/.', 'royal-woo2pdf' )
				);
			}
		}

		$file_size = filesize( $dated_path );

		return array(
			'dated_filename' => $dated_filename,
			'dated_path'     => $dated_path,
			'dated_url'      => self::get_output_url() . $dated_filename,
			'latest_path'    => $latest_path,
			'latest_url'     => self::get_latest_url(),
			'file_size'      => $file_size ? (int) $file_size : 0,
		);
	}

	/**
	 * Safely delete a file if it exists.
	 *
	 * @param string $path Absolute path.
	 * @return void
	 */
	public static function safe_unlink( $path ) {
		if ( is_string( $path ) && $path !== '' && is_file( $path ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_unlink
			@unlink( $path );
		}
	}

	/**
	 * Validate a dated filename against strict pattern (no traversal, never latest.pdf).
	 *
	 * @param string $filename Candidate filename.
	 * @return bool
	 */
	public static function is_valid_dated_filename( $filename ) {
		if ( ! is_string( $filename ) || $filename === '' ) {
			return false;
		}
		if ( basename( $filename ) !== $filename ) {
			return false;
		}
		if ( self::LATEST_FILENAME === strtolower( $filename ) ) {
			return false;
		}
		return (bool) preg_match( self::DATED_PATTERN, $filename );
	}

	/**
	 * List all generated PDFs in the output directory.
	 *
	 * latest.pdf is returned first, followed by dated files newest first.
	 *
	 * @return array
	 */
	public static function list_files() {
		$dir = self::get_output_dir();
		if ( ! is_dir( $dir ) ) {
			return array();
		}

		$url_base = self::get_output_url();
		$latest   = null;
		$dated    = array();

		$entries = @scandir( $dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		if ( ! is_array( $entries ) ) {
			return array();
		}

		foreach ( $entries as $entry ) {
			if ( '.' === $entry || '..' === $entry ) {
				continue;
			}

			$full_path = $dir . $entry;
			if ( ! is_file( $full_path ) ) {
				continue;
			}

			$mtime = (int) filemtime( $full_path );
			$size  = (int) filesize( $full_path );

			if ( self::LATEST_FILENAME === $entry ) {
				$latest = array(
					'filename'  => $entry,
					'url'       => $url_base . $entry,
					'size'      => $size,
					'mtime'     => $mtime,
					'is_latest' => true,
				);
				continue;
			}

			if ( self::is_valid_dated_filename( $entry ) ) {
				$dated[] = array(
					'filename'  => $entry,
					'url'       => $url_base . $entry,
					'size'      => $size,
					'mtime'     => $mtime,
					'is_latest' => false,
				);
			}
		}

		// Sort dated files newest first (filename descending also aligns with site timestamp).
		usort(
			$dated,
			static function ( $a, $b ) {
				if ( $a['mtime'] === $b['mtime'] ) {
					return strcmp( $b['filename'], $a['filename'] );
				}
				return $b['mtime'] - $a['mtime'];
			}
		);

		$result = array();
		if ( null !== $latest ) {
			$result[] = $latest;
		}

		return array_merge( $result, $dated );
	}

	/**
	 * Delete a single dated catalog file inside the output folder.
	 *
	 * Refuses latest.pdf or any invalid/traversal filename.
	 *
	 * @param string $filename Filename to delete.
	 * @return bool|WP_Error True on success, WP_Error on refusal or failure.
	 */
	public static function delete_dated_file( $filename ) {
		if ( self::LATEST_FILENAME === strtolower( (string) $filename ) ) {
			return new WP_Error(
				'rw2p_cannot_delete_latest',
				__( 'latest.pdf cannot be deleted from this list because it serves as the permanent download link.', 'royal-woo2pdf' )
			);
		}

		if ( ! self::is_valid_dated_filename( $filename ) ) {
			return new WP_Error(
				'rw2p_invalid_filename',
				__( 'Invalid catalog file name.', 'royal-woo2pdf' )
			);
		}

		$dir        = realpath( self::get_output_dir() );
		$target_raw = self::get_output_dir() . $filename;
		$target     = realpath( $target_raw );

		if ( false === $dir || false === $target || ! is_file( $target ) ) {
			return new WP_Error(
				'rw2p_file_not_found',
				__( 'The requested catalog file could not be found.', 'royal-woo2pdf' )
			);
		}

		// Strictly verify resolved file lives directly inside the output directory.
		$normalized_dir    = trailingslashit( wp_normalize_path( $dir ) );
		$normalized_parent = trailingslashit( wp_normalize_path( dirname( $target ) ) );
		if ( $normalized_dir !== $normalized_parent ) {
			return new WP_Error(
				'rw2p_path_denied',
				__( 'Access denied for this file path.', 'royal-woo2pdf' )
			);
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_unlink
		if ( ! @unlink( $target ) ) {
			return new WP_Error(
				'rw2p_delete_failed',
				__( 'Could not delete the file. Please check directory permissions.', 'royal-woo2pdf' )
			);
		}

		return true;
	}

	/**
	 * Delete old dated PDFs beyond the configured retention limit.
	 *
	 * Never deletes latest.pdf. When $keep is 0, all dated files are retained.
	 *
	 * @param int $keep Number of newest dated files to keep.
	 * @return int Number of deleted files.
	 */
	public static function cleanup_old_files( $keep ) {
		$keep = absint( $keep );
		if ( 0 === $keep ) {
			return 0;
		}

		$files = self::list_files();
		$dated = array_values(
			array_filter(
				$files,
				static function ( $item ) {
					return empty( $item['is_latest'] );
				}
			)
		);

		if ( count( $dated ) <= $keep ) {
			return 0;
		}

		$deleted = 0;
		$to_drop = array_slice( $dated, $keep );
		foreach ( $to_drop as $item ) {
			$res = self::delete_dated_file( $item['filename'] );
			if ( true === $res ) {
				$deleted++;
			}
		}

		return $deleted;
	}
}
