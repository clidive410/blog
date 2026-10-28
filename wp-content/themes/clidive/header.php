<?php

// Exit if accessed directly
if (!defined('ABSPATH')) exit;

/**
 * Header Template
 *
 * @file           header.php
 * @package        Responsive 
 * @author         Emil Uzelac 
 * @copyright      2003 - 2012 ThemeID
 * @license        license.txt
 * @version        Release: 1.3
 * @filesource     wp-content/themes/responsive/header.php
 * @link           http://codex.wordpress.org/Theme_Development#Document_Head_.28header.php.29
 * @since          available since Release 1.0
 */
?>
<!doctype html>
<!--[if !IE]>      <html class="no-js non-ie" <?php language_attributes(); ?>> <![endif]-->
<!--[if IE 7 ]>    <html class="no-js ie7" <?php language_attributes(); ?>> <![endif]-->
<!--[if IE 8 ]>    <html class="no-js ie8" <?php language_attributes(); ?>> <![endif]-->
<!--[if IE 9 ]>    <html class="no-js ie9" <?php language_attributes(); ?>> <![endif]-->
<!--[if gt IE 9]><!--> <html class="no-js" <?php language_attributes(); ?>> <!--<![endif]-->
<head>
<script type="text/javascript">
  var _gaq = _gaq || [];
  _gaq.push(['_setAccount', 'UA-37394932-1']);
  _gaq.push(['_trackPageview']);

  (function() {
    var ga = document.createElement('script'); ga.type = 'text/javascript'; ga.async = true;
    ga.src = ('https:' == document.location.protocol ? 'https://ssl' : 'http://www') + '.google-analytics.com/ga.js';
    var s = document.getElementsByTagName('script')[0]; s.parentNode.insertBefore(ga, s);
  })();
</script>

<meta charset="<?php bloginfo('charset'); ?>" />
<meta name="viewport" content="width=device-width, user-scalable=no, initial-scale=1.0, minimum-scale=1.0, maximum-scale=1.0">

<title><?php wp_title('&#124;', true, 'right'); ?><?php bloginfo('name'); ?></title>

<link rel="profile" href="http://gmpg.org/xfn/11" />
<link rel="pingback" href="<?php bloginfo('pingback_url'); ?>" />
<link rel='stylesheet' href='https://fonts.googleapis.com/css?family=Open+Sans+Condensed:700' type='text/css'>
<link rel='stylesheet' href='https://fonts.googleapis.com/css?family=Open+Sans:300' type='text/css'>
<?php wp_enqueue_style('responsive-style', get_stylesheet_uri(), false, '1.8.4');?>

<?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>

<?php responsive_container(); // before container hook ?>
	
	
<div id="container" class="hfeed">
         
    <?php responsive_header(); // before header hook ?>
    <div id="header">
        <?php responsive_in_header(); // header hook ?>
        <div id="logo">
            <a href="<?php echo home_url('/'); ?>"><img src="<?php header_image(); ?>" alt="<?php bloginfo('name'); ?>" /></a>
        </div>
               
        <?php
        function menu_or_mobile_button($name) {
            if (is_mobile()) {
                $menu_item = array_shift(array_values(wp_get_nav_menu_items($name)));
                print('<form method="post" action="' . $menu_item->url . '"><input type="submit" style="width:100%" value="' . $menu_item->title . '"/></form>');
                //wp_nav_menu(array('menu' => $name));
            } else {
                wp_nav_menu(array('menu' => $name));
            }
        }

        if (clidive_can_view_members_content()) {
            wp_nav_menu(array('menu' => 'members'));
            menu_or_mobile_button('loggedin');
        } else {
            wp_nav_menu(array('menu' => 'public'));
            menu_or_mobile_button('loggedout');
        }
        ?>
        <?php get_sidebar('top'); ?>
    </div><!-- end of #header -->
    <?php responsive_header_end(); // after header hook ?>
    
    <?php responsive_wrapper(); // before wrapper ?>
    <div id="wrapper" class="clearfix">
        <?php responsive_in_wrapper(); // wrapper hook ?>
