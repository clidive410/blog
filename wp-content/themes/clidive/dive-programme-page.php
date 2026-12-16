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

// The page shows the dive programme released in the membership portal (see
// mu-plugins/clidive-programmes.php and programme-portal.php). The programme once typed into
// this page's ACF fields (dive_programme, dive_programme_intro, dive_programme_contacts) is no
// longer read.
$clidive_programme = function_exists( 'clidive_programme_for_page' ) ? clidive_programme_for_page( 'dive' ) : null;
require __DIR__ . '/programme-portal.php';
