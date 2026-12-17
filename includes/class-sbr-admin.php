<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * The WordPress admin side: which Bookly screens a restricted user can open,
 * and a calendar without the appointment editor.
 */
class SBR_Admin
{
    /** Script that powers the create/edit appointment dialog. Without it Bookly's calendar is read-only. */
    const EDITOR_SCRIPT = 'bookly-appointment.js';

    public static function init()
    {
        add_action( 'admin_menu', array( __CLASS__, 'prune_menu' ), PHP_INT_MAX );
        add_action( 'admin_init', array( __CLASS__, 'block_pages' ), 0 );

        // The dialog is enqueued while the page body renders, so remove it just before the footer scripts print.
        add_action( 'admin_print_footer_scripts', array( __CLASS__, 'remove_editor' ), 1 );
        add_action( 'wp_print_footer_scripts', array( __CLASS__, 'remove_editor' ), 1 );
        add_action( 'wp_print_scripts', array( __CLASS__, 'remove_editor' ), PHP_INT_MAX );
        add_filter( 'script_loader_tag', array( __CLASS__, 'strip_editor_tag' ), PHP_INT_MAX, 2 );
    }

    /**
     * Bookly admin pages restricted users may open.
     *
     * @return string[]
     */
    public static function allowed_pages()
    {
        /**
         * @param string[] $pages Page slugs. bookly-staff is the staff member's own profile.
         */
        return (array) apply_filters( 'sbr_allowed_pages', array( 'bookly-calendar', 'bookly-staff' ) );
    }

    /**
     * Drop every other Bookly menu entry (Appointments, Customers, Payments, Packages…).
     */
    public static function prune_menu()
    {
        global $submenu;

        if ( empty( $submenu['bookly-menu'] ) || ! SBR_Access::is_restricted() ) {
            return;
        }
        $allowed = self::allowed_pages();
        foreach ( $submenu['bookly-menu'] as $index => $item ) {
            if ( ! in_array( $item[2], $allowed, true ) ) {
                unset( $submenu['bookly-menu'][ $index ] );
            }
        }
    }

    /**
     * Refuse the other Bookly screens even when opened by URL.
     */
    public static function block_pages()
    {
        if ( wp_doing_ajax() || empty( $_GET['page'] ) || ! is_string( $_GET['page'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
            return;
        }
        $page = sanitize_key( wp_unslash( $_GET['page'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
        if ( strpos( $page, 'bookly-' ) !== 0 || in_array( $page, self::allowed_pages(), true ) ) {
            return;
        }
        if ( SBR_Access::is_restricted() ) {
            wp_die(
                esc_html__( 'You do not have sufficient permissions to access this page.', 'simyatech-bookly' )
                    . ' (Simyatech Bookly Access Restriction ' . esc_html( SBR_VERSION ) . ')',
                '',
                array( 'response' => 403, 'back_link' => true )
            );
        }
    }

    public static function remove_editor()
    {
        if ( SBR_Access::is_restricted() ) {
            // Deregistering also keeps scripts that depend on the editor from loading.
            wp_deregister_script( self::EDITOR_SCRIPT );
        }
    }

    /**
     * Safety net in case the script was printed some other way.
     *
     * @param string $tag
     * @param string $handle
     * @return string
     */
    public static function strip_editor_tag( $tag, $handle )
    {
        return $handle === self::EDITOR_SCRIPT && SBR_Access::is_restricted() ? '' : $tag;
    }
}
