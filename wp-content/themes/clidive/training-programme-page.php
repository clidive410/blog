<?php

// Exit if accessed directly
if ( !defined('ABSPATH')) exit;

/**
 * Standard Content Template
   Template Name:  Training Programme Page
 * @file           training-programme-page.php
 * @package        Clidive
 * @version        Release: 1.0
 * @filesource     wp-content/themes/clidive/training-programme-page.php
 */

// As dive-programme-page.php: once a training programme is released in the membership portal,
// the page shows that one (see mu-plugins/clidive-programmes.php and programme-portal.php).
// Until then, whenever the portal cannot be reached, and for ?programme=<the year below>, the
// page is rendered from its ACF fields exactly as before.
$clidive_portal = array(
	'programme'  => null,
	'newer_year' => 0,
);
if ( function_exists( 'clidive_programme_for_page' ) && function_exists( 'get_field' ) ) {
	$clidive_rows        = get_field( 'training_programme' );
	$clidive_first       = is_array( $clidive_rows ) && $clidive_rows ? reset( $clidive_rows ) : null;
	$clidive_first_from  = is_array( $clidive_first ) && ! empty( $clidive_first['from'] ) ? strtotime( (string) $clidive_first['from'] ) : false;
	$clidive_legacy_year = $clidive_first_from ? (int) gmdate( 'Y', $clidive_first_from ) : 0;
	$clidive_portal      = clidive_programme_for_page( 'training', $clidive_legacy_year );
	if ( $clidive_portal['programme'] ) {
		$clidive_programme = $clidive_portal['programme'];
		$clidive_page      = array(
			'name'          => 'training programme',
			'previewers'    => 'the portal admins and the website editors',
			'content_first' => true,
			'members_lead'  => 'If you have ideas for other training courses or a more general training query contact either the Training Officer for diver grade training, or the Skills Development Officer for skills development courses.',
		);
		require __DIR__ . '/programme-portal.php';
		return;
	}
}
?>
<?php get_header(); ?>

<!-- Use two divs for page content. One for the loop, one controlled by ACF for the photos -->
<div id="content-text">
<?php if ($options['breadcrumb'] == 0): ?>
	<?php echo responsive_breadcrumb_lists(); ?>
<?php endif; ?>
<?php if (have_posts()) : ?>
		<?php while (have_posts()) : the_post(); ?>    
                
                <div class="post-entry">
                    <?php if ( has_post_thumbnail()) : ?>
                        <a href="<?php the_permalink(); ?>" title="<?php the_title_attribute(); ?>" >
                    <?php the_post_thumbnail(); ?>
                        </a>
                    <?php endif; ?>
                    <?php the_content(__('Read more &#8250;', 'responsive')); ?>
                    <?php wp_link_pages(array('before' => '<div class="pagination">' . __('Pages:', 'responsive'), 'after' => '</div>')); ?>
                </div><!-- end of .post-entry -->
                
				<div class="post-edit"><?php edit_post_link(__('Edit', 'responsive')); ?></div>               
            </div><!-- end of #post-<?php the_ID(); ?> -->
    <?php endwhile; ?>   
<?php endif; ?>

<?php if ( clidive_inactive_member_note() ) { ?>
	<div class="dive-programme-note"><?php echo clidive_inactive_member_note(); ?></div>
<?php } elseif (!clidive_can_view_members_content()) { ?>
	<div class="dive-programme-note"><b>Note:</b> Clidive Members can <a href="<?php echo esc_url( clidive_login_url() ); ?>">login</a> to see Contacts' email addresses at the bottom of the page.
	</div>
<?php } ?>
<?php if (clidive_can_view_members_content()) { ?>
	<div >If you have ideas for other training courses or a more general training query contact either the Training Officer for diver grade training, or the Skills Development Officer for skills development courses. All contact details are at the bottom of the page.
	</div>
<?php } ?>

<?php if ( $clidive_portal['newer_year'] ) { ?>
	<div class="dive-programme-note">This is the <?php echo esc_html( $clidive_legacy_year ); ?> programme. <a href="<?php echo esc_url( get_permalink() ); ?>">See the <?php echo esc_html( $clidive_portal['newer_year'] ); ?> training programme</a>.</div>
<?php } ?>
<!-- Generate Training Programme Table, from ACF entries -->
<?php $dive_programme = get_field('training_programme');?>
<div class="dive-programme-table">
	<table>
	<tr class="dive-programme-headers">
		<td class="dive-programme-date">From</td>
		<td class="dive-programme-date">To</td>
		<td>Course</td>
		<td>Details</td>
		<td>Location</td>
		<td>Cost</td>
		<td>Contact</td>
	</tr>
	<?php foreach($dive_programme as $trip_entry) {?>	
		<tr class="dive-programme-trips">
			<td><?=date("D j M", strtotime($trip_entry['from']));?></td>
			<td><?=$trip_entry['to'] != null?date("D j M", strtotime($trip_entry['to'])):"";?></td>
			<td><?=$trip_entry['training_type'];?></td>
			<td><?=$trip_entry['details'];?></td>
			<td><?=$trip_entry['location'];?></td>
			<td><?=$trip_entry['cost'];?></td>
			<td><?=$trip_entry['contact'];?></td>
		</tr>
	<?php }?>
	</table>
</div>


<?php if (clidive_can_view_members_content()) { ?>
	<!--WP CMS Content -->
	


			<!-- ACF content. -->
			<?php $acf_dive_contacts = get_field('training_programme_contacts'); ?>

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

<?php } ?>

<?php get_footer(); ?>