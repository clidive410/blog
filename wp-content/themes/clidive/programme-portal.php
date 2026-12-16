<?php
/**
 * A programme from the membership portal, in the layout of the Dive Programme page.
 *
 * Not a page template: dive-programme-page.php and training-programme-page.php include it
 * (see mu-plugins/clidive-programmes.php), with:
 *   $clidive_programme    the programme, as returned by clidive_programme_for_page(), or null
 *                         when there is none to show: the page then only says so;
 *   $clidive_page         optional, what differs on a page that is not the Dive Programme:
 *                         'name' ("training programme"), 'previewers' (who else sees a preview),
 *                         'content_first' (the page's own text is for everyone and comes first,
 *                         not for members next to the contacts; it is left out when the
 *                         programme has an introduction, which says the same) and 'members_lead' (a line for
 *                         members above the table).
 *
 * Members-only details (spaces, costs, deposit codes, email addresses, notes) are in
 * $clidive_programme only when the portal was asked for the members view, which happens only for
 * visitors who pass clidive_can_view_members_content(). The template checks it again anyway.
 *
 * @package Clidive
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$clidive_page    = ( isset( $clidive_page ) && is_array( $clidive_page ) ? $clidive_page : array() ) + array(
	'name'          => 'dive programme',
	'previewers'    => 'the Diving Officer and the website editors',
	'content_first' => false,
	'members_lead'  => '',
);
if ( ! is_array( $clidive_programme ) ) {
	get_header();
	if ( ! isset( $options['breadcrumb'] ) || 0 == $options['breadcrumb'] ) { // phpcs:ignore Universal.Operators.StrictComparisons -- as below
		echo responsive_breadcrumb_lists(); // phpcs:ignore WordPress.Security.EscapeOutput
	}
	echo '<div class="dive-programme-note">The ' . esc_html( $clidive_page['name'] ) . ' is not available at the moment. Please come back later.</div>';
	get_footer();
	return;
}
$clidive_kind    = $clidive_programme['kind'];
$clidive_members = $clidive_programme['members'] && clidive_can_view_members_content();
$clidive_date    = static function ( string $ymd, string $format ): string {
	return '' === $ymd ? '' : gmdate( $format, strtotime( $ymd . ' 00:00:00 UTC' ) );
};
// Columns of the wide table, for the width of the description row.
$clidive_columns = 5 + ( $clidive_kind['uses_grade'] ? 1 : 0 )
	+ ( $clidive_members ? 1 + ( $clidive_kind['uses_bookings'] ? 1 : 0 ) + ( $clidive_kind['uses_deposit'] ? 1 : 0 ) : 0 );
// A year in the page's title follows the programme shown (mu-plugins/clidive-programmes.php).
clidive_programme_shown_year( (int) $clidive_programme['year'] );
?>

<?php get_header(); ?>
<?php if ( ! isset( $options['breadcrumb'] ) || 0 == $options['breadcrumb'] ) : // phpcs:ignore Universal.Operators.StrictComparisons -- as dive-programme-page.php ?>
	<?php echo responsive_breadcrumb_lists(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
<?php endif; ?>
<?php if ( $clidive_page['content_first'] && '' === $clidive_programme['intro'] ) { // the portal's introduction, when there is one, replaces the page's own text ?>
	<?php
	while ( have_posts() ) :
		the_post();
		?>
		<div class="post-entry">
			<?php the_content( __( 'Read more &#8250;', 'responsive' ) ); ?>
		</div><!-- end of .post-entry -->
		<div class="post-edit"><?php edit_post_link( __( 'Edit', 'responsive' ) ); ?></div>
	<?php endwhile; ?>
<?php } ?>

<?php if ( ! $clidive_programme['released'] ) { ?>
	<div class="dive-programme-note"><b>Preview:</b> the <?php echo esc_html( $clidive_programme['title'] ); ?> is not released yet. Only you, <?php echo esc_html( $clidive_page['previewers'] ); ?> can see this page; everyone else still sees the current programme.</div>
<?php } ?>
<?php if ( clidive_inactive_member_note() ) { ?>
	<div class="dive-programme-note"><?php echo clidive_inactive_member_note(); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
<?php } elseif ( ! clidive_can_view_members_content() ) { ?>
	<div class="dive-programme-note"><b>Note:</b> Clidive Members should <a href="<?php echo esc_url( clidive_login_url() ); ?>">login</a> to see full details
	</div>
<?php } ?>

	<style>
		.narrowTable {
			display: none;
		}

		/* Unlike the 2026 page's table (display: block, as wide as its longest row), this one
		   always fills the page, however little a trip says. */
		.wideTable {
			display: table;
			width: 100%;
		}
		.narrowTable td p  {
			overflow-wrap: break-word;
			word-wrap: break-word;

			-ms-word-break: break-all;
			/* This is the dangerous one in WebKit, as it breaks things wherever */
			word-break: break-all;
			/* Instead use this non-standard one: */
			word-break: break-word;
			padding-left: 10px;
		}

		@media (max-width: 700px) {
			.narrowTable {
				display: block;
			}
			.narrowTable p span{
				font-weight: bold;
			}
			.narrowTable p.heading{
				font-weight: bold;
				font-size: 1.1em;
				background-color: #ddd;

			}

			.wideTable {
				display: none;
			}
		}

	</style>

	<?php if ( '' !== $clidive_programme['intro'] ) { ?>
	<div class="dive-programme-intro"><?php echo clidive_programme_show( $clidive_programme, 'intro', true ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
	<?php } ?>

	<?php if ( $clidive_members && '' !== $clidive_page['members_lead'] ) { ?>
	<div><?php echo esc_html( $clidive_page['members_lead'] ); ?></div>
	<?php } ?>

	<h2><?php echo esc_html( $clidive_programme['year'] ); ?> Details</h2>
	<div class="dive-programme-table">
		<table class="wideTable">
			<tr class="dive-programme-headers">
				<td class="dive-programme-date">From</td>
				<td class="dive-programme-date">To</td>
				<td>Location</td>
				<td><?php echo $clidive_kind['uses_grade'] ? 'Dive Type' : esc_html( $clidive_kind['event_label'] ); ?></td>
				<?php if ( $clidive_kind['uses_grade'] ) { ?>
					<td class="dive-programme-grade">Grade</td>
				<?php } ?>
				<?php if ( $clidive_members ) { ?>
					<?php if ( $clidive_kind['uses_bookings'] ) { ?>
						<td class="dive-programme-spaces">Spaces</td>
					<?php } ?>
					<td>Cost<?php echo $clidive_kind['uses_deposit'] ? ' (Deposit)' : ''; ?></td>
					<?php if ( $clidive_kind['uses_deposit'] ) { ?>
						<td>Deposit Code</td>
					<?php } ?>
				<?php } ?>
				<td><?php echo $clidive_kind['uses_grade'] ? 'DM' : esc_html( $clidive_kind['organiser_label'] ); ?></td>
			</tr>
			<?php foreach ( $clidive_programme['events'] as $clidive_event ) { ?>
				<tr class="dive-programme-trips">
					<td><?php echo esc_html( $clidive_date( $clidive_event['from'], 'D j M Y' ) ); ?></td>
					<td><?php echo esc_html( $clidive_date( '' !== $clidive_event['to'] || ! $clidive_kind['uses_grade'] ? $clidive_event['to'] : $clidive_event['from'], 'D j M Y' ) ); // a one-day dive trip repeats its date, as the 2026 page did ?></td>
					<td><?php echo esc_html( $clidive_event['location'] ); ?></td>
					<td><?php echo esc_html( $clidive_event['title'] ); ?></td>
					<?php if ( $clidive_kind['uses_grade'] ) { ?>
						<td><?php echo esc_html( $clidive_event['grade'] ); ?></td>
					<?php } ?>
					<?php if ( $clidive_members ) { ?>
						<?php if ( $clidive_kind['uses_bookings'] ) { ?>
							<td><?php echo esc_html( clidive_programme_spaces( $clidive_event ) ); ?></td>
						<?php } ?>
						<td><?php echo esc_html( clidive_programme_cost( $clidive_event, $clidive_kind['uses_deposit'] ) ); ?></td>
						<?php if ( $clidive_kind['uses_deposit'] ) { ?>
							<td style="font-family: 'Courier New', Courier, monospace;"><?php echo esc_html( $clidive_event['deposit_code'] ); ?></td>
						<?php } ?>
					<?php } ?>
					<td><?php echo esc_html( $clidive_event['organiser'] ); ?></td>
				</tr>
				<?php if ( '' !== $clidive_event['status_note'] || '' !== $clidive_event['details'] || $clidive_event['full'] ) { // no empty second row ?>
				<tr class="dive-programme-description">
					<td colspan="3"></td><td colspan="<?php echo (int) ( $clidive_columns - 3 ); ?>">
						<?php if ( '' !== $clidive_event['status_note'] ) { ?>
							<b><?php echo esc_html( $clidive_event['status_note'] ); ?></b>
						<?php } elseif ( $clidive_event['full'] ) { ?>
							<b>Trip full.</b>
						<?php } ?>
						<?php echo clidive_programme_show( $clidive_event, 'details', true ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					</td>
				</tr>
				<?php } ?>
			<?php } ?>
			<?php if ( ! $clidive_programme['events'] ) { ?>
				<tr class="dive-programme-trips"><td colspan="<?php echo (int) $clidive_columns; ?>">The programme is being prepared.</td></tr>
			<?php } ?>
		</table>

		<table class="narrowTable">
			<?php if ( ! $clidive_programme['events'] ) { ?>
				<tr><td><p>The programme is being prepared.</p></td></tr>
			<?php } ?>
			<?php foreach ( $clidive_programme['events'] as $clidive_event ) { ?>
				<tr>
					<td>
						<p class="heading"><?php echo esc_html( $clidive_date( $clidive_event['from'], 'D j M' ) . ( '' !== $clidive_event['to'] ? ' - ' . $clidive_date( $clidive_event['to'], 'D j M' ) : '' ) ); ?>,
							<?php echo esc_html( $clidive_event['location'] ); ?></p>
						<?php if ( '' !== $clidive_event['status_note'] ) { ?>
							<p><span><?php echo esc_html( $clidive_event['status_note'] ); ?></span></p>
						<?php } elseif ( $clidive_event['full'] ) { ?>
							<p><span>Trip full</span></p>
						<?php } ?>
						<p><span><?php echo $clidive_kind['uses_grade'] ? 'Dive Type' : esc_html( $clidive_kind['event_label'] ); ?>: </span> <?php echo esc_html( $clidive_event['title'] ); ?></p>
						<?php if ( $clidive_kind['uses_grade'] ) { ?>
							<p><span>Grade: </span><?php echo esc_html( $clidive_event['grade'] ); ?></p>
						<?php } ?>
						<?php if ( $clidive_members ) { ?>
							<?php if ( $clidive_kind['uses_bookings'] ) { ?>
								<p><span>Spaces: </span><?php echo esc_html( clidive_programme_spaces( $clidive_event ) ); ?></p>
							<?php } ?>
							<p><span>Cost<?php echo $clidive_kind['uses_deposit'] ? ' (Deposit)' : ''; ?>: </span><?php echo esc_html( clidive_programme_cost( $clidive_event, $clidive_kind['uses_deposit'] ) ); ?></p>
							<?php if ( $clidive_kind['uses_deposit'] ) { ?>
								<p><span>Deposit Code: </span><?php echo esc_html( $clidive_event['deposit_code'] ); ?></p>
							<?php } ?>
						<?php } ?>
						<p><span><?php echo esc_html( $clidive_kind['organiser_label'] ); ?>: </span><?php echo esc_html( $clidive_event['organiser'] ); ?></p>
						<?php if ( '' !== $clidive_event['details'] ) { ?>
							<p><span>Details:</span></p>
							<?php echo clidive_programme_show( $clidive_event, 'details' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<?php } ?>
					</td>
				</tr>
			<?php } ?>
		</table>
	</div>

<?php if ( $clidive_members ) { ?>
	<div id="dive-programme-info" class="grid col-380">
		<?php if ( '' !== $clidive_programme['members_notes'] ) { ?>
			<div class="post-entry"><?php echo clidive_programme_show( $clidive_programme, 'members_notes' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
		<?php } ?>
		<!--WP CMS Content -->
		<?php
		while ( ! $clidive_page['content_first'] && have_posts() ) :
			the_post();
			?>
			<div class="post-entry">
				<?php the_content( __( 'Read more &#8250;', 'responsive' ) ); ?>
			</div><!-- end of .post-entry -->
			<div class="post-edit"><?php edit_post_link( __( 'Edit', 'responsive' ) ); ?></div>
		<?php endwhile; ?>
	</div>

	<div id="dive-programme-contacts" class="grid dive-programme-contacts col-460">
		<table>
			<?php foreach ( clidive_programme_contacts( $clidive_programme ) as $clidive_contact ) { ?>
				<tr>
					<td><?php echo esc_html( $clidive_contact['name'] ); ?></td>
					<td><a href="<?php echo esc_url( 'mailto:' . $clidive_contact['email'] ); ?>"><?php echo esc_html( $clidive_contact['email'] ); ?></a></td>
				</tr>
			<?php } ?>
		</table>
	</div>
<?php } ?>

<?php get_footer(); ?>
