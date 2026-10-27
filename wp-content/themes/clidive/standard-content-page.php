<?php

// Exit if accessed directly
if ( !defined('ABSPATH')) exit;

/**
 * Standard Content Template
   Template Name:  Standard Content Page
 * @file           full-width-page.php
 * @package        Clidive
 * @version        Release: 1.0
 * @filesource     wp-content/themes/clidive/standard-content-page.php
 */
?>
<?php get_header(); ?>

<!-- Use two divs for page content. One for the loop, one controlled by ACF for the photos -->
<div id="content-text" class="grid col-540">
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
  

<!-- Creeate and array of photos from ACF, then display them within the RH div area. -->
<?php $acf_images = get_field('content_images');?>
	
	<div id="content-images" class="grid col-220">
	<?php

			foreach($acf_images as $acf_image) {
				$photo = wp_get_attachment_image_src( $acf_image['image'],'medium');
				$caption = $acf_image['caption'];
				$photo = $photo[0];
				
	?>
				<img src="<?=$photo;?>" alt="<?=$acf_image['alt_txt'];?> title="<?=$acf_image['alt_txt'];?>"></br>
				<div class="content-image-caption"><?=$caption;?></br></div>
	<?php } ?>
	</div>
    <?php endwhile; ?>   
<?php endif; ?>
</div><!-- end of #content -->

<?php get_footer(); ?>
