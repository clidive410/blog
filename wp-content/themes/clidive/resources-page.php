<?php

// Exit if accessed directly
if ( !defined('ABSPATH')) exit;

/**
 * Standard Content Template
   Template Name:  Resources Page
 * @file           resources-page.php
 * @package        Clidive
 * @version        Release: 1.0
 * @filesource     wp-content/themes/clidive/resources-page.php
 */
?>
<?php get_header(); ?>
<?php if ($options['breadcrumb'] == 0): ?>
	<?php echo responsive_breadcrumb_lists(); ?>
<?php endif; ?>

<?php if ( clidive_inactive_member_note() ) { ?>
	<div class="resources-note"><?php echo clidive_inactive_member_note(); ?></div>
<?php } elseif ( clidive_can_view_members_content() ) { } else { ?>
	<div class="resources-note">Note: Current Members should login to gain access to this area</div>
<?php } ?>

<?php if ( clidive_can_view_members_content() ) {?>
<!--WP CMS Content -->
<div id="resources-info">
<?php if (have_posts()) : ?>
		<?php while (have_posts()) : the_post(); ?>    
            <div class="post-entry">
                <?php the_content(__('Read more &#8250;', 'responsive')); ?>
                <?php wp_link_pages(array('before' => '<div class="pagination">' . __('Pages:', 'responsive'), 'after' => '</div>')); ?>
            </div><!-- end of .post-entry -->
            
<div class="post-edit"><?php edit_post_link(__('Edit', 'responsive')); ?></div>

<!-- Generate Downloads Table, from ACF entries -->
<?php $downloads = get_field('downloads');?>
<div class="resources-table">
	<table>
	<tr class="resources-table-headers">
		<td class="resources-table-icon">File</td>
		<td class="resources-table-size">Size (kB)</td>
		<td>Description</td>
	</tr>
	
	<?php foreach($downloads as $download) {?>	
	
	
	<tr class="resource-downloads">
		<td><a href="<?=$download['resource'];?>">Link</a></td>
		<td><?=$download['size'];?></td>
		<td><?=$download['description'];?></td>
	</tr>

	<?php }?>
	</table>
</div>

               
</div><!-- end of #post-<?php the_ID(); ?> -->
  

    <?php endwhile; ?>   
<?php endif; ?>
</div><!-- end of #content -->
<?php }; ?>

<?php get_footer(); ?>