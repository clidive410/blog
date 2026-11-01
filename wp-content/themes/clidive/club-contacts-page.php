<?php

// Exit if accessed directly
if ( !defined('ABSPATH')) exit;

/**
 * Standard Content Template
   Template Name:  Club Contacts Page
 * @file           club-contacts-page.php
 * @package        Clidive
 * @version        Release: 1.0
 * @filesource     wp-content/themes/clidive/club-contacts-page.php
 */
?>

<!-- Place page header -->
<?php get_header(); ?>

<!-- Place Bread Crumb Links-->
<div id="club-contacts-text" class="grid col-860">
<?php 	if ($options['breadcrumb'] == 0):
		echo responsive_breadcrumb_lists();
		endif; 
?>

<!-- Place notice for non-logged in users -->
<?php if ( clidive_inactive_member_note() ) { ?>
	<div class="dive-programme-note"><?php echo clidive_inactive_member_note(); ?></div>
<?php } elseif ( clidive_can_view_members_content() ) { } else { ?>
	<div class="dive-programme-note">Members can <a href="<?php echo esc_url( clidive_login_url() ); ?>">login</a> to see our committee's contact details. If you are not a member you can contact us <a href="<?php echo esc_url( home_url( '/contact/' ) ); ?>">here</a></div>
<?php } ?>

<!-- Place main CMS page content -->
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
                </div>




				
<!-- Create and Place ACF page content -->
<div id="club-contacts-list class="grid col-860>
<?$contacts_array = get_field('club_contacts');?>
<?php foreach($contacts_array as $contact_entry) {?>	

<!-- Contact Entry -->
<div class="contact_entry"> <p>
	<div class="contact_entry_name">	
	<?=$contact_entry['club_contact_fname'];?>
	<?php if ( clidive_can_view_members_content() ) { ?>
		<?=$contact_entry['club_contact_sname'];?>
	<?php }?>
	</div>
	<div>
	<?=$contact_entry['club_contact_role'];?>
	
	</div>
	
	<div class="contact_entry_photo">
	<?php $photo = wp_get_attachment_image_src($contact_entry['club_contact_photo'], 'thumbnail'); ?>
	<img src="<?php echo $photo[0]; ?>">
	</div>
	
	<div class="contact_entry_bio">
	<?=$contact_entry['club_contact_bio'];?>
	</div>

<?php if ( clidive_can_view_members_content() ) { ?>
	<div class="contact_entry_email">	<a href="mailto:<?=$contact_entry['club_contact_email'];?>"> <?=$contact_entry['club_contact_email'];?> </a> <br/> </div>
<?php }?>
</p></div>
<!-- End of Contact Entry -->

<?php }?>
</div>

	
				
<!-- Place edit link if user is admin -->
			<div class="post-edit"><?php edit_post_link(__('Edit', 'responsive')); ?></div>               
            </div><!-- end of #post-<?php the_ID(); ?> -->
    <?php endwhile; ?>   
<?php endif; ?>
</div>





<!-- Add footer -->
<?php get_footer(); ?>
