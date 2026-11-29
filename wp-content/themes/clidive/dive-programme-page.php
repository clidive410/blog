<?php

// Exit if accessed directly
if (!defined('ABSPATH')) exit;

/**
 * Standard Content Template
 * Template Name:  Dive Programme Page
 * @file           dive-programme-page.php
 * @package        Clidive
 * @version        Release: 1.0
 * @filesource     wp-content/themes/clidive/dive-programme-page.php
 */

// Once a dive programme is released in the membership portal, the page shows that one (see
// mu-plugins/clidive-programmes.php and programme-portal.php). Until then, whenever the portal
// cannot be reached, and for ?programme=<the year below>, the page is rendered from its ACF
// fields exactly as before.
$clidive_portal = array(
	'programme'  => null,
	'newer_year' => 0,
);
if ( function_exists( 'clidive_programme_for_page' ) && function_exists( 'get_field' ) ) {
	$clidive_rows        = get_field( 'dive_programme' );
	$clidive_first       = is_array( $clidive_rows ) && $clidive_rows ? reset( $clidive_rows ) : null;
	$clidive_first_from  = is_array( $clidive_first ) && ! empty( $clidive_first['from'] ) ? strtotime( (string) $clidive_first['from'] ) : false;
	$clidive_legacy_year = $clidive_first_from ? (int) gmdate( 'Y', $clidive_first_from ) : 0;
	$clidive_portal      = clidive_programme_for_page( 'dive', $clidive_legacy_year );
	if ( $clidive_portal['programme'] ) {
		$clidive_programme = $clidive_portal['programme'];
		require __DIR__ . '/programme-portal.php';
		return;
	}
}
?>

<?php get_header(); ?>
<?php if ($options['breadcrumb'] == 0): ?>
	<?php echo responsive_breadcrumb_lists(); ?>
<?php endif; ?>

<?php if ( clidive_inactive_member_note() ) { ?>
	<div class="dive-programme-note"><?php echo clidive_inactive_member_note(); ?></div>
<?php } elseif (!clidive_can_view_members_content()) { ?>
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


<?php if ( $clidive_portal['newer_year'] ) { ?>
	<div class="dive-programme-note">This is the <?php echo esc_html( $clidive_legacy_year ); ?> programme. <a href="<?php echo esc_url( get_permalink() ); ?>">See the <?php echo esc_html( $clidive_portal['newer_year'] ); ?> dive programme</a>.</div>
<?php } ?>
	<!-- Add note from ACF entry -->
	<div class="dive-programme-intro"><?php the_field('dive_programme_intro'); ?></div>

	<!-- Generate Dive Programme Table, from ACF entries -->
	<h2>Details</h2>
<?php $dive_programme = get_field('dive_programme'); ?>
	<div class="dive-programme-table">
		<table class="wideTable">
			<tr class="dive-programme-headers">
				<td class="dive-programme-date">From</td>
				<td class="dive-programme-date">To</td>
				<td>Location</td>
				<td>Dive Type</td>
				<td class="dive-programme-grade">Grade</td>
				<?php if ( clidive_can_view_members_content() ) { ?>
					<td class="dive-programme-spaces">Spaces</td>
					<td>Cost (Deposit)</td>
					<td>Deposit Code</td>
				<?php } ?>
				<td>DM</td>
			</tr>
			<?php foreach($dive_programme as $trip_entry) {?>
				<tr class="dive-programme-trips">
					<td><?=date("D j M Y", strtotime($trip_entry['from']));?></td>
					<td><?=date("D j M Y", strtotime($trip_entry['to']));?></td>
					<td><?=$trip_entry['location'];?></td>
					<td><?=$trip_entry['divetype'];?></td>
					<td><?=$trip_entry['grade'];?></td>
					<?php if ( clidive_can_view_members_content() ) { ?>
						<td><?=$trip_entry['spaces'];?></td>
						<td>£<?=$trip_entry['cost'];?> (£<?=$trip_entry['deposit'];?>)</td>
						<td style="font-family: 'Courier New', Courier, monospace;"><?=$trip_entry['code'];?></td>
					<?php } ?>
					<td><?=$trip_entry['dm'];?></td>
				</tr><tr class="dive-programme-description">
					<td colspan="3"/><td colspan="6"><?=$trip_entry['details'];?></td>
				</tr>
			<?php } ?>
		</table>

		<table class="narrowTable">
			<?php foreach ($dive_programme as $trip_entry) { ?>
				<tr>
					<td>
						<p class="heading"><?= date("D j M", strtotime($trip_entry['from'])) . ' - ' . date("D j M", strtotime($trip_entry['to'])); ?>,
							 <?= $trip_entry['location']; ?></p>
						<p><span>Dive Type: </span> <?= $trip_entry['divetype']; ?></p>
						<p><span>Grade: </span><?= $trip_entry['grade']; ?></p>
						<?php if (clidive_can_view_members_content()) { ?>
							<p><span>Spaces: </span><?= $trip_entry['spaces']; ?></p>
							<p><span>Cost (Deposit): </span>£<?= $trip_entry['cost']; ?> (£<?= $trip_entry['deposit']; ?>)</p>
							<p><span>Deposit Code: </span><?= $trip_entry['code']; ?></p>
						<?php } ?>
						<p><span>Dive Manager: </span><?= $trip_entry['dm']; ?></p>
						<p><span>Details: </span><?= $trip_entry['details']; ?></p>
					</td>
				</tr>
				<?php
			} ?>
		</table>
	</div>

<?php if (clidive_can_view_members_content()) { ?>
	<!--WP CMS Content -->
	<div id="dive-programme-info" class="grid col-380">
	<?php if (have_posts()) : ?>
		<?php while (have_posts()) : the_post(); ?>
			<div class="post-entry">
				<?php the_content(__('Read more &#8250;', 'responsive')); ?>
				<?php wp_link_pages(array('before' => '<div class="pagination">' . __('Pages:', 'responsive'), 'after' => '</div>')); ?>
			</div><!-- end of .post-entry -->
			<div class="post-edit"><?php edit_post_link(__('Edit', 'responsive')); ?></div>
			</div><!-- end of #post-<?php the_ID(); ?> -->


			<!-- ACF content. -->
			<?php $acf_dive_contacts = get_field('dive_programme_contacts'); ?>

			<div id="dive-programme-contacts" class="grid dive-programme-contacts col-460">
				<table>
					<?php
					foreach ($acf_dive_contacts as $acf_dive_contact) {
						$name = $acf_dive_contact['name'];
						$email = $acf_dive_contact['email'];
						?>
						<tr>
							<td><?= $name; ?></td>
							<td><a href="mailto:<?= $email; ?>"><?= $email; ?></a></td>
						</tr>
					<?php } ?>
				</table>

			</div>
		<?php endwhile; ?>
	<?php endif; ?>
	<!-- end of #content -->
<?php } ?>

<?php get_footer(); ?>