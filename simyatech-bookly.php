<?php
/**
 * Plugin Name: Simyatech Bookly Access Restriction
 * Description: Limits Bookly staff members and Bookly supervisors to a read-only calendar that shows only the service name, the customer name and the appointment status. Prices, payments, customer contact details, notes, the appointment editor and every other Bookly screen stay available to administrators and the Daroon Staff role. Customer features are not affected.
 * Version:     1.1.1
 * Author:      Simyatech
 * Text Domain: simyatech-bookly
 * Requires PHP: 7.2
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'SBR_VERSION', '1.1.1' );
define( 'SBR_PATH', plugin_dir_path( __FILE__ ) );

require_once SBR_PATH . 'includes/class-sbr-access.php';
require_once SBR_PATH . 'includes/class-sbr-ajax-guard.php';
require_once SBR_PATH . 'includes/class-sbr-calendar.php';
require_once SBR_PATH . 'includes/class-sbr-admin.php';
require_once SBR_PATH . 'includes/class-sbr-frontend.php';

SBR_Ajax_Guard::init();
SBR_Calendar::init();
SBR_Admin::init();
SBR_Frontend::init();
