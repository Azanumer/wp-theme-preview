<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * WP Theme Preview stores nothing in the database — the preview lives only in a
 * browser cookie, which expires on its own after 12 hours. There is nothing to clean up.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

// No options, transients, tables or postmeta are created by this plugin.
