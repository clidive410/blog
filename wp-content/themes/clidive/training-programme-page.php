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

// As dive-programme-page.php, for the training programme. The programme once typed into this
// page's ACF fields (training_programme, training_programme_contacts) is no longer read.
$clidive_programme = function_exists( 'clidive_programme_for_page' ) ? clidive_programme_for_page( 'training' ) : null;
$clidive_page      = array(
	'name'          => 'training programme',
	'previewers'    => 'the portal admins and the website editors',
	'content_first' => true,
	'members_lead'  => 'If you have ideas for other training courses or a more general training query contact either the Training Officer for diver grade training, or the Skills Development Officer for skills development courses.',
);
require __DIR__ . '/programme-portal.php';
