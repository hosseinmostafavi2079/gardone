<?php
/*
Plugin Name: Wheel of Luck - حضوری
Description: گردونه شانس فروش حضوری با ثبت‌نام و مدیریت کامل.
Version: 1.0
Author: hoseinmos
Text Domain: wheel-of-luck-haziri
*/

if (!defined('ABSPATH')) exit; // جلوگیری از دسترسی مستقیم

// بارگذاری فایل‌های مورد نیاز
require_once plugin_dir_path(__FILE__) . 'includes/wolh-functions.php';
require_once plugin_dir_path(__FILE__) . 'includes/wolh-admin.php';
require_once plugin_dir_path(__FILE__) . 'includes/wolh-shortcode.php';

// فعال‌سازی: ایجاد جدول دیتابیس
register_activation_hook(__FILE__, 'wolh_create_table');