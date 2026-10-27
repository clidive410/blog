<?php
 if ( !defined('ABSPATH')) exit; 
/**
 * Template Name: Home
 *
 * @file           home.php
 * @package        CliDive
 * @author         Emil Uzelac 
 * @copyright      2003 - 2012 ThemeID
 * @license        license.txt
 * @version        Release: 1.0
 * @filesource     wp-content/themes/responsive/home.php
 * @link           http://codex.wordpress.org/Template_Hierarchy
 */
?>
<?php 
wp_enqueue_script('jquery');
wp_enqueue_script('slider', get_bloginfo('template_url').'/js/jquery.flexslider-min.js','jquery');
wp_enqueue_script('image_transition', get_bloginfo('template_url').'/js/image_transition.js','jquery');
wp_enqueue_style('flexslider', get_bloginfo('template_url').'/css/flexslider.css');
?>
<?php get_header(); ?>

<?php if ( have_posts() ) : ?>
   <?php while ( have_posts() ) : the_post(); ?>
   
<?php
 $rows = get_field('image_slides');
 ?>

      <div class="flexslider row">
       <ul class="slides">
<?php
        foreach($rows as $row) {
         //get smaller image for mobile devices. Uses Mobble plugin
         if(is_tablet()){
          $photo = wp_get_attachment_image_src( $row['image'], 'tablet');
         } else if(is_mobile()) {
          $photo = wp_get_attachment_image_src( $row['image'], 'mobile');
         } else { //full size slider image
          $photo = wp_get_attachment_image_src( $row['image'], 'desktop');
         }
         $photo = $photo[0];
?>
			<li>
				<img src="<?=$photo;?>" alt="Image">
			</li>
<?php } ?>
		</ul>
	</div><!--/flexslider -->
   
   
   <?php endwhile; ?>
<?php else : ?>
<?php endif; // end have_posts() check ?>

<style>
div.logo-slider {
/*   border: 1px solid #575757; */
  padding: 20px;
  overflow: hidden;
  max-width: 900px;
  width: 100%;
  margin: 0 auto;
  position: relative;
  display: flex;
	background-color: #fff200;
}
div.logo-slider:hover div {
  animation-play-state: paused;
}
div.logo-slider div {
  display: flex;
  position: relative;
  animation: marquee 30s linear infinite;
  min-width: 100%;
}
/* div.logo-slider div:nth-of-type(1), logo-slider div:nth-of-type(1) img {
  border: 1px dashed red;
}
div.logo-slider div:nth-of-type(2), logo-slider div:nth-of-type(2) img {
  border: 1px dashed blue;
} */
div.logo-slider:after {
/*   content: ""; */
  position: absolute;
  width: 100%;
  height: 100%;
  left: 0;
  top: 0;
  background: linear-gradient(to right, #efefef, rgba(255, 255, 255, 0) 80px, rgba(255, 255, 255, 0) calc(100% - 80px), #efefef);
}

@keyframes marquee {
  0% {
    transform: translateX(-10%);
  }
  100% {
    transform: translateX(100%);
  }
}
</style>

<!-- <div class="logo-slider">
	<div>
    	<h1>
			<a href="<?php echo esc_url( home_url( '/about-clidive/save-our-club/' ) ); ?>">Save our club</a>
		</h1>
  	</div> 
</div>
 -->
<br />
	
<?php get_sidebar('home'); ?>

<?php get_footer(); ?>