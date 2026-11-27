<?php
/**
 * Plugin Name:       WP Theme Preview
 * Plugin URI:        https://github.com/Azanumer/wp-theme-preview
 * Description:       Preview any installed theme on the live site without activating it — switch themes from the admin bar, visible only to you. Safe way to test a new theme with real content before going live.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Azanumer
 * Author URI:        https://github.com/Azanumer
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wp-theme-preview
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'WTP_VERSION', '1.0.0' );
define( 'WTP_COOKIE', 'wtp_preview_theme' );
// How long a preview lasts before the cookie expires (12 hours).
define( 'WTP_COOKIE_TTL', 12 * HOUR_IN_SECONDS );

/**
 * Is a theme preview currently active for this request?
 *
 * A preview only ever applies to a logged-in user who can switch themes, and only
 * on the front end — never in wp-admin, the Customizer, AJAX, cron or REST requests.
 * The cookie alone is never trusted: the theme must exist and the user must have
 * the capability on every single request.
 *
 * @return string Theme slug being previewed, or '' when no preview is active.
 */
function wtp_get_preview_slug() {
    if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
        return '';
    }

    if ( is_customize_preview() ) {
        return '';
    }

    if ( ! is_user_logged_in() || ! current_user_can( 'switch_themes' ) ) {
        return '';
    }

    if ( empty( $_COOKIE[ WTP_COOKIE ] ) ) {
        return '';
    }

    $slug = sanitize_key( wp_unslash( $_COOKIE[ WTP_COOKIE ] ) );

    if ( '' === $slug || ! wp_get_theme( $slug )->exists() ) {
        return '';
    }

    return $slug;
}

/**
 * Handle ?wtp_preview=<slug> (and ?wtp_preview=none to exit).
 *
 * Runs on init so the cookie is set before any output. The link is nonce-protected
 * and the user must be able to switch themes; anything else is ignored silently.
 */
function wtp_handle_preview_request() {
    if ( is_admin() || ! isset( $_GET['wtp_preview'] ) ) {
        return;
    }

    if ( ! is_user_logged_in() || ! current_user_can( 'switch_themes' ) ) {
        return;
    }

    if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_GET['_wpnonce'] ) ), 'wtp_preview' ) ) {
        return;
    }

    $requested = sanitize_key( wp_unslash( $_GET['wtp_preview'] ) );

    if ( 'none' === $requested ) {
        // Clear the cookie (expire in the past) and go back to the live theme.
        setcookie( WTP_COOKIE, '', time() - YEAR_IN_SECONDS, COOKIEPATH, COOKIE_DOMAIN );
        unset( $_COOKIE[ WTP_COOKIE ] );
    } elseif ( wp_get_theme( $requested )->exists() ) {
        setcookie( WTP_COOKIE, $requested, time() + WTP_COOKIE_TTL, COOKIEPATH, COOKIE_DOMAIN );
        $_COOKIE[ WTP_COOKIE ] = $requested;
    }

    // Redirect to the same URL without the query args, so refreshes don't re-set the cookie.
    wp_safe_redirect( remove_query_arg( array( 'wtp_preview', '_wpnonce' ) ) );
    exit;
}
add_action( 'init', 'wtp_handle_preview_request' );

/**
 * Swap the active theme's template (parent) when previewing.
 *
 * @param string $template Active theme template slug.
 * @return string
 */
function wtp_preview_template( $template ) {
    $preview = wtp_get_preview_slug();

    return ( '' !== $preview ) ? $preview : $template;
}
add_filter( 'template', 'wtp_preview_template' );

/**
 * Swap the active theme's stylesheet (child theme, or same as template) when previewing.
 *
 * @param string $stylesheet Active theme stylesheet slug.
 * @return string
 */
function wtp_preview_stylesheet( $stylesheet ) {
    $preview = wtp_get_preview_slug();

    return ( '' !== $preview ) ? $preview : $stylesheet;
}
add_filter( 'stylesheet', 'wtp_preview_stylesheet' );

/**
 * Add a body class while previewing, so the preview can be styled if needed.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function wtp_preview_body_class( $classes ) {
    if ( '' !== wtp_get_preview_slug() ) {
        $classes[] = 'wtp-previewing-theme';
    }

    return $classes;
}
add_filter( 'body_class', 'wtp_preview_body_class' );

/**
 * Admin-bar menu: "Preview Theme" with every installed theme, plus an exit link.
 *
 * @param WP_Admin_Bar $wp_admin_bar Admin bar object.
 */
function wtp_admin_bar_menu( $wp_admin_bar ) {
    if ( ! is_user_logged_in() || ! current_user_can( 'switch_themes' ) ) {
        return;
    }

    $preview      = wtp_get_preview_slug();
    $themes       = wp_get_themes();
    $current_name = ( '' !== $preview ) ? wp_get_theme( $preview )->get( 'Name' ) : '';

    $wp_admin_bar->add_node(
        array(
            'id'    => 'wtp-preview',
            'title' => ( '' !== $preview )
                ? sprintf( __( 'Previewing: %s', 'wp-theme-preview' ), esc_html( $current_name ) )
                : __( 'Preview Theme', 'wp-theme-preview' ),
            'href'  => false,
        )
    );

    foreach ( $themes as $slug => $theme ) {
        $wp_admin_bar->add_node(
            array(
                'id'     => 'wtp-preview-' . $slug,
                'parent' => 'wtp-preview',
                'title'  => ( $slug === $preview )
                    ? sprintf( __( '%s (active preview)', 'wp-theme-preview' ), esc_html( $theme->get( 'Name' ) ) )
                    : esc_html( $theme->get( 'Name' ) ),
                'href'   => wp_nonce_url( add_query_arg( 'wtp_preview', $slug ), 'wtp_preview' ),
            )
        );
    }

    if ( '' !== $preview ) {
        $wp_admin_bar->add_node(
            array(
                'id'     => 'wtp-preview-exit',
                'parent' => 'wtp-preview',
                'title'  => __( 'Exit preview (back to live theme)', 'wp-theme-preview' ),
                'href'   => wp_nonce_url( add_query_arg( 'wtp_preview', 'none' ), 'wtp_preview' ),
            )
        );
    }
}
add_action( 'admin_bar_menu', 'wtp_admin_bar_menu', 100 );
