<?php

// Exit if accessed directly
if (! defined('ABSPATH')) {
    exit;
}

/**
 * Standard Content Template
 * Template Name:  Members Shop Page
 *
 * @file           members-shop-page.php
 *
 * @version        Release: 1.0
 *
 * @filesource     wp-content/themes/clidive/members-shop-page.php
 */
?>

<?php get_header(); ?>
        <div id="content">

<?php if (have_posts()) { ?>

        <?php while (have_posts()) {
            the_post(); ?>

        <?php $options = get_option('responsive_theme_options'); ?>
        <?php if ($options['breadcrumb'] == 0) { ?>
        <?php echo responsive_breadcrumb_lists(); ?>
        <?php } ?>

            <div id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
                <h1 class="post-title"><?php the_title(); ?></h1>

                <?php if (comments_open()) { ?>
                <div class="post-meta">
                <?php responsive_post_meta_data(); ?>

                    <?php if (comments_open()) { ?>
                        <span class="comments-link">
                        <span class="mdash">&mdash;</span>
                    <?php comments_popup_link(__('No Comments &darr;', 'responsive'), __('1 Comment &darr;', 'responsive'), __('% Comments &darr;', 'responsive')); ?>
                        </span>
                    <?php } ?> 
                </div><!-- end of .post-meta -->
                <?php } ?> 

                <div class="post-entry">
                    <?php the_content(__('Read more &#8250;', 'responsive')); ?>
                    <?php wp_link_pages(['before' => '<div class="pagination">'.__('Pages:', 'responsive'), 'after' => '</div>']); ?>
                </div><!-- end of .post-entry -->

                <?php if (comments_open()) { ?>
                <div class="post-data">
                    <?php the_tags(__('Tagged with:', 'responsive').' ', ', ', '<br />'); ?> 
                    <?php the_category(__('Posted in %s', 'responsive').', '); ?> 
                </div><!-- end of .post-data -->
                <?php } ?>             

<!-- Generate Dive Programme Table, from ACF entries -->
<?php $products = get_field('equipment_list'); ?>
<div class="dive-programme-table">
    <table>
    <tr class="dive-programme-headers">
        <td></td>
        <td>Brand/Model</td>
        <td>Description</td>
        <td style="width: 40px;">Price</td>
        <td>Contact</td>
        <td>Published Date</td>
    </tr>
    <?php foreach ($products as $product) {?>	
        <tr class="dive-programme-trips">
            <td>
                <div id="slider" class="flexslider">
                  <div class="col-md-3">
                            <a href="<?php echo $product['image']['url']; ?>" data-lightbox="product_image"><img src="<?php echo $product['image']['sizes']['thumbnail']; ?>" alt="<?php echo $product['image']['alt']; ?>" /></a>
                  </div>
                </div>

</td>
            <td><?=$product['brandmodel']; ?></td>
            <td><?=$product['description']; ?></td>
            <td><?=$product['price'] ? '£ '.$product['price'] : 'FREE'; ?></td>
            <td><a href="mailto:<?=$product['owner']; ?>"><?=$product['owner']; ?></td>
            <td><?=$product['added_date']; ?></td>
        </tr>
    <?php }?>
    </table>
</div>


            <div class="post-edit"><?php edit_post_link(__('Edit List', 'responsive')); ?></div> 
            </div><!-- end of #post-<?php the_ID(); ?> -->

            <?php comments_template('', true); ?>

        <?php } ?> 
<?php } ?>  

        </div><!-- end of #content -->

<?php get_footer(); ?>
