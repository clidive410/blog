<?php
/**
 * A programme from the membership portal, in the layout of the Dive Programme page.
 *
 * Not a page template: dive-programme-page.php includes it when the portal has a programme to
 * show (see mu-plugins/clidive-programmes.php), with:
 *   $clidive_programme    the programme, as returned by clidive_programme_get();
 *   $clidive_legacy_year  the year of the programme still kept in the page's ACF fields, or 0.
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

$clidive_kind    = $clidive_programme['kind'];
$clidive_members = $clidive_programme['members'] && clidive_can_view_members_content();
$clidive_date    = static function ( string $ymd, string $format ): string {
	return '' === $ymd ? '' : gmdate( $format, strtotime( $ymd . ' 00:00:00 UTC' ) );
};
// Columns of the wide table, for the width of the description row.
$clidive_columns = 5 + ( $clidive_kind['uses_grade'] ? 1 : 0 )
	+ ( $clidive_members ? 1 + ( $clidive_kind['uses_bookings'] ? 1 : 0 ) + ( $clidive_kind['uses_deposit'] ? 1 : 0 ) : 0 );
?>

<?php get_header(); ?>
<?php if ( ! isset( $options['breadcrumb'] ) || 0 == $options['breadcrumb'] ) : // phpcs:ignore Universal.Operators.StrictComparisons -- as dive-programme-page.php ?>
	<?php echo responsive_breadcrumb_lists(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
<?php endif; ?>

<?php if ( ! $clidive_programme['released'] ) { ?>
	<div class="dive-programme-note"><b>Preview:</b> the <?php echo esc_html( $clidive_programme['title'] ); ?> is not released yet. Only you, the Diving Officer and the website editors can see this page; everyone else still sees the current programme.</div>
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

		.wideTable {
			display: block;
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

		tr.dive-programme-cancelled td, .narrowTable td.dive-programme-cancelled p {
			color: darkgray;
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
	<div class="dive-programme-intro"><?php echo clidive_programme_html( $clidive_programme['intro'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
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
				<td>DM</td>
			</tr>
			<?php foreach ( $clidive_programme['events'] as $clidive_event ) { ?>
				<?php $clidive_row_class = $clidive_event['cancelled'] ? ' dive-programme-cancelled' : ''; ?>
				<tr class="dive-programme-trips<?php echo esc_attr( $clidive_row_class ); ?>">
					<td><?php echo esc_html( $clidive_date( $clidive_event['from'], 'D j M Y' ) ); ?></td>
					<td><?php echo esc_html( $clidive_date( '' !== $clidive_event['to'] || ! $clidive_kind['uses_grade'] ? $clidive_event['to'] : $clidive_event['from'], 'D j M Y' ) ); // a one-day dive trip repeats its date, as the 2026 page did ?></td>
					<td><?php echo esc_html( $clidive_event['location'] ); ?></td>
					<td><?php echo esc_html( $clidive_event['title'] ); ?></td>
					<?php if ( $clidive_kind['uses_grade'] ) { ?>
						<td><?php echo esc_html( $clidive_event['grade'] ); ?></td>
					<?php } ?>
					<?php if ( $clidive_members ) { ?>
						<?php if ( $clidive_kind['uses_bookings'] ) { ?>
							<td><?php echo esc_html( $clidive_event['cancelled'] ? '' : clidive_programme_spaces( $clidive_event ) ); ?></td>
						<?php } ?>
						<td><?php echo esc_html( clidive_programme_cost( $clidive_event, $clidive_kind['uses_deposit'] ) ); ?></td>
						<?php if ( $clidive_kind['uses_deposit'] ) { ?>
							<td style="font-family: 'Courier New', Courier, monospace;"><?php echo esc_html( $clidive_event['deposit_code'] ); ?></td>
						<?php } ?>
					<?php } ?>
					<td><?php echo esc_html( $clidive_event['organiser'] ); ?></td>
				</tr><tr class="dive-programme-description<?php echo esc_attr( $clidive_row_class ); ?>">
					<td colspan="3"></td><td colspan="<?php echo (int) ( $clidive_columns - 3 ); ?>">
						<?php if ( $clidive_event['cancelled'] ) { ?>
							<b>Cancelled.</b>
						<?php } elseif ( '' !== $clidive_event['status_note'] ) { ?>
							<b><?php echo esc_html( $clidive_event['status_note'] ); ?></b>
						<?php } elseif ( $clidive_event['full'] ) { ?>
							<b>Trip full.</b>
						<?php } ?>
						<?php echo clidive_programme_html( $clidive_event['details'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					</td>
				</tr>
			<?php } ?>
			<?php if ( ! $clidive_programme['events'] ) { ?>
				<tr class="dive-programme-trips"><td colspan="<?php echo (int) $clidive_columns; ?>">The programme is being prepared.</td></tr>
			<?php } ?>
		</table>

		<table class="narrowTable">
			<?php foreach ( $clidive_programme['events'] as $clidive_event ) { ?>
				<tr>
					<td<?php echo $clidive_event['cancelled'] ? ' class="dive-programme-cancelled"' : ''; ?>>
						<p class="heading"><?php echo esc_html( $clidive_date( $clidive_event['from'], 'D j M' ) . ( '' !== $clidive_event['to'] ? ' - ' . $clidive_date( $clidive_event['to'], 'D j M' ) : '' ) ); ?>,
							<?php echo esc_html( $clidive_event['location'] ); ?></p>
						<?php if ( $clidive_event['cancelled'] ) { ?>
							<p><span>Cancelled</span></p>
						<?php } elseif ( '' !== $clidive_event['status_note'] ) { ?>
							<p><span><?php echo esc_html( $clidive_event['status_note'] ); ?></span></p>
						<?php } elseif ( $clidive_event['full'] ) { ?>
							<p><span>Trip full</span></p>
						<?php } ?>
						<p><span><?php echo $clidive_kind['uses_grade'] ? 'Dive Type' : esc_html( $clidive_kind['event_label'] ); ?>: </span> <?php echo esc_html( $clidive_event['title'] ); ?></p>
						<?php if ( $clidive_kind['uses_grade'] ) { ?>
							<p><span>Grade: </span><?php echo esc_html( $clidive_event['grade'] ); ?></p>
						<?php } ?>
						<?php if ( $clidive_members ) { ?>
							<?php if ( $clidive_kind['uses_bookings'] && ! $clidive_event['cancelled'] ) { ?>
								<p><span>Spaces: </span><?php echo esc_html( clidive_programme_spaces( $clidive_event ) ); ?></p>
							<?php } ?>
							<p><span>Cost<?php echo $clidive_kind['uses_deposit'] ? ' (Deposit)' : ''; ?>: </span><?php echo esc_html( clidive_programme_cost( $clidive_event, $clidive_kind['uses_deposit'] ) ); ?></p>
							<?php if ( $clidive_kind['uses_deposit'] ) { ?>
								<p><span>Deposit Code: </span><?php echo esc_html( $clidive_event['deposit_code'] ); ?></p>
							<?php } ?>
						<?php } ?>
						<p><span><?php echo esc_html( $clidive_kind['organiser_label'] ); ?>: </span><?php echo esc_html( $clidive_event['organiser'] ); ?></p>
						<p><span>Details: </span><?php echo clidive_programme_html( $clidive_event['details'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
					</td>
				</tr>
			<?php } ?>
		</table>
	</div>

<?php if ( $clidive_members ) { ?>
	<div id="dive-programme-info" class="grid col-380">
		<?php if ( '' !== $clidive_programme['members_notes'] ) { ?>
			<div class="post-entry"><p><?php echo clidive_programme_html( $clidive_programme['members_notes'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p></div>
		<?php } ?>
		<!--WP CMS Content -->
		<?php
		while ( have_posts() ) :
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

<?php if ( $clidive_legacy_year && $clidive_legacy_year !== $clidive_programme['year'] ) { ?>
	<p class="dive-programme-earlier" style="clear: both; padding-top: 1em;">Earlier: <a href="<?php echo esc_url( add_query_arg( 'programme', $clidive_legacy_year, get_permalink() ) ); ?>"><?php echo esc_html( $clidive_legacy_year ); ?> dive programme</a></p>
<?php } ?>

<?php get_footer(); ?>
