<?php
/**
 * Minimal Tenant Integrity header — used instead of theme header.
 * Keeps `wp_head()` so enqueued styles/scripts are printed, but avoids theme header markup.
 */
if (!defined('ABSPATH')) {
    exit;
}
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<div class="ti-root">
    <header class="ti-minimal-header" role="banner" style="display:none;">
        <?php /* Minimal header area kept hidden by default — styles from dashboard will control layout. */ ?>
    </header>
    <main id="ti-main" class="ti-main">
<?php
