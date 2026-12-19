<?php

defined('ABSPATH') || exit;

class Zippio_Admin {
  public function __construct() {
    Zippio_Admin_Access::register_hooks();
    Zippio_Setup_Wizard::register_hooks();

    $settings = new Zippio_Admin_Settings();

    new Zippio_Admin_Menu($settings);
    new Zippio_Admin_Form_Controller();
    new Zippio_ServiceM8_OAuth();
    new Zippio_Admin_Notices();
    new Zippio_ServiceM8_Admin_Notices();
    new Zippio_Submission_Delivery_Admin();
    new Zippio_Submission_Delivery_Admin_Notices();
    new Zippio_Zia_Chat();
  }
}
