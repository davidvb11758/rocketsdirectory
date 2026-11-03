<?php
/**
 * Admin Conflicts report (CSV download).
 *
 * @package Rockets_Directory
 */

namespace Rockets_Directory;

use Rockets_Directory\Db\Players_Repository;
use Rockets_Directory\Db\Supabase_Client;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WP Admin screen: select teams and download conflicts CSV.
 * Restricted to users with manage_options (Administrators).
 */
class Conflicts_Report {

	const PAGE_SLUG   = 'rockets-directory-conflicts';
	const ACTION_CSV  = 'rockets_dir_conflicts_csv';
	const NONCE_ACTION = 'rockets_dir_conflicts_csv';

	/**
	 * Register admin hooks.
	 */
	public function register() {
		add_action( 'admin_menu', array( $this, 'add_menu' ), 20 );
		add_action( 'admin_post_' . self::ACTION_CSV, array( $this, 'handle_csv_download' ) );
	}

	/**
	 * Add Conflicts Report under Rockets Directory menu.
	 */
	public function add_menu() {
		add_submenu_page(
			'rockets-directory',
			__( 'Conflicts Report', 'rockets-directory' ),
			__( 'Conflicts Report', 'rockets-directory' ),
			'manage_options',
			self::PAGE_SLUG,
			array( $this, 'render_page' )
		);
	}

	/**
	 * CSV column headers (labels).
	 *
	 * @return array<string,string> field => header label
	 */
	public static function csv_columns() {
		return array(
			'team'                   => 'Team',
			'p_fname'                => 'First name',
			'p_lname'                => 'Last name',
			'pract_w_t'              => 'Day to practice',
			'activity1_desc'         => 'Activity 1',
			'activity2_desc'         => 'Activity 2',
			'activity3_desc'         => 'Activity 3',
			'tourney_conflict1_desc' => 'Conflict 1',
			'tourney_conflict2_desc' => 'Conflict 2',
			'tourney_conflict3_desc' => 'Conflict 3',
			'tourney_conflict4_desc' => 'Conflict 4',
			'comments'               => 'Comments',
			'date_updated'           => 'Date Updated',
		);
	}

	/**
	 * Render admin page.
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this report.', 'rockets-directory' ) );
		}

		$settings = Settings::get();
		$configured = ! empty( $settings['supabase_url'] ) && ! empty( $settings['service_role_key'] );
		$teams      = Teams::all();
		$error      = isset( $_GET['rd_error'] ) ? sanitize_text_field( wp_unslash( $_GET['rd_error'] ) ) : '';

		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'Conflicts Report', 'rockets-directory' ); ?></h1>
			<p>
				<?php
				echo esc_html__(
					'Download a CSV of practice preferences, activities, tournament conflicts, and comments for active players on the selected team(s).',
					'rockets-directory'
				);
				?>
			</p>

			<?php if ( $error ) : ?>
				<div class="notice notice-error"><p><?php echo esc_html( $error ); ?></p></div>
			<?php endif; ?>

			<?php if ( ! $configured ) : ?>
				<div class="notice notice-error">
					<p>
						<?php
						echo esc_html__(
							'Rockets Directory is not configured. Add Supabase credentials under Rockets Directory → Settings first.',
							'rockets-directory'
						);
						?>
					</p>
				</div>
			<?php else : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION_CSV ); ?>" />
					<?php wp_nonce_field( self::NONCE_ACTION ); ?>

					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php esc_html_e( 'Teams', 'rockets-directory' ); ?></th>
							<td>
								<fieldset>
									<legend class="screen-reader-text"><?php esc_html_e( 'Select teams', 'rockets-directory' ); ?></legend>
									<p>
										<button type="button" class="button" id="rd-conflicts-select-all"><?php esc_html_e( 'Select all', 'rockets-directory' ); ?></button>
										<button type="button" class="button" id="rd-conflicts-clear"><?php esc_html_e( 'Clear', 'rockets-directory' ); ?></button>
									</p>
									<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(6.5rem,1fr));gap:0.35rem 1rem;max-width:40rem;">
										<?php foreach ( $teams as $team ) : ?>
											<label style="display:flex;align-items:center;gap:0.4rem;">
												<input type="checkbox" class="rd-conflicts-team" name="teams[]" value="<?php echo esc_attr( $team ); ?>" />
												<span><?php echo esc_html( $team ); ?></span>
											</label>
										<?php endforeach; ?>
									</div>
									<p class="description">
										<?php esc_html_e( 'Only active players (status = a) are included.', 'rockets-directory' ); ?>
									</p>
								</fieldset>
							</td>
						</tr>
					</table>

					<?php submit_button( __( 'Download CSV', 'rockets-directory' ), 'primary', 'submit', false ); ?>
				</form>

				<script>
				(function () {
					var boxes = document.querySelectorAll('.rd-conflicts-team');
					var allBtn = document.getElementById('rd-conflicts-select-all');
					var clearBtn = document.getElementById('rd-conflicts-clear');
					if (allBtn) {
						allBtn.addEventListener('click', function () {
							boxes.forEach(function (el) { el.checked = true; });
						});
					}
					if (clearBtn) {
						clearBtn.addEventListener('click', function () {
							boxes.forEach(function (el) { el.checked = false; });
						});
					}
				})();
				</script>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Stream CSV download for selected teams.
	 */
	public function handle_csv_download() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to download this report.', 'rockets-directory' ) );
		}

		check_admin_referer( self::NONCE_ACTION );

		$teams_raw = isset( $_POST['teams'] ) ? (array) wp_unslash( $_POST['teams'] ) : array();
		$teams     = array_map( 'sanitize_text_field', $teams_raw );

		$client = new Supabase_Client();
		if ( ! $client->is_configured() ) {
			$this->redirect_with_error( __( 'Rockets Directory is not configured.', 'rockets-directory' ) );
		}

		$repo = new Players_Repository();
		$rows = $repo->find_active_by_teams( $teams );
		if ( is_wp_error( $rows ) ) {
			$this->redirect_with_error( $rows->get_error_message() );
		}

		$filename = 'rockets-conflicts-' . gmdate( 'Y-m-d-His' ) . '.csv';
		$columns  = self::csv_columns();

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );

		$out = fopen( 'php://output', 'w' );
		if ( false === $out ) {
			wp_die( esc_html__( 'Unable to generate CSV.', 'rockets-directory' ) );
		}

		// UTF-8 BOM for Excel compatibility.
		fwrite( $out, "\xEF\xBB\xBF" );
		fputcsv( $out, array_values( $columns ) );

		foreach ( $rows as $row ) {
			$line = array();
			foreach ( array_keys( $columns ) as $field ) {
				$line[] = $this->format_csv_value( $field, isset( $row[ $field ] ) ? $row[ $field ] : '' );
			}
			fputcsv( $out, $line );
		}

		fclose( $out );
		exit;
	}

	/**
	 * Format a field for CSV output.
	 *
	 * @param string $field Field name.
	 * @param mixed  $value Raw value.
	 * @return string
	 */
	private function format_csv_value( $field, $value ) {
		if ( null === $value ) {
			return '';
		}
		$text = trim( (string) $value );
		if ( 'date_updated' === $field && '' !== $text ) {
			if ( preg_match( '/^(\d{4})-(\d{2})-(\d{2})/', $text, $m ) ) {
				return $m[2] . '/' . $m[3] . '/' . $m[1];
			}
		}
		return $text;
	}

	/**
	 * Return to report page with an error message.
	 *
	 * @param string $message Error text.
	 */
	private function redirect_with_error( $message ) {
		$url = add_query_arg(
			array(
				'page'     => self::PAGE_SLUG,
				'rd_error' => $message,
			),
			admin_url( 'admin.php' )
		);
		wp_safe_redirect( $url );
		exit;
	}
}
