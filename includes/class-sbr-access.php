<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Decides who is restricted.
 *
 * Restricted: a Bookly supervisor (capability manage_bookly_appointments) or a
 * user linked to a Bookly staff member, who is not an administrator.
 * Administrators are users with manage_options (WordPress administrator) or
 * manage_bookly (Bookly Administrator role); they are never restricted.
 */
class SBR_Access
{
    /** @var bool[] */
    private static $cache = array();

    /**
     * @param int|null $user_id Defaults to the current user.
     * @return bool
     */
    public static function is_restricted( $user_id = null )
    {
        if ( ! function_exists( 'wp_get_current_user' ) ) {
            return false; // Too early in the request to know who is logged in.
        }
        $user_id = $user_id === null ? get_current_user_id() : (int) $user_id;
        if ( ! $user_id ) {
            return false;
        }
        if ( ! isset( self::$cache[ $user_id ] ) ) {
            if ( self::is_admin_user( $user_id ) ) {
                $restricted = false;
            } else {
                $restricted = user_can( $user_id, 'manage_bookly_appointments' ) || self::is_staff( $user_id );
            }
            /**
             * Change who is restricted.
             *
             * @param bool $restricted
             * @param int  $user_id
             */
            self::$cache[ $user_id ] = (bool) apply_filters( 'sbr_is_restricted', $restricted, $user_id );
        }

        return self::$cache[ $user_id ];
    }

    /**
     * @param int $user_id
     * @return bool
     */
    public static function is_admin_user( $user_id )
    {
        return user_can( $user_id, 'manage_options' ) || user_can( $user_id, 'manage_bookly' );
    }

    /**
     * @param int $user_id
     * @return bool
     */
    public static function is_staff( $user_id )
    {
        global $wpdb;

        $table = $wpdb->prefix . 'bookly_staff';
        if ( class_exists( '\Bookly\Lib\Entities\Staff' ) ) {
            $table = \Bookly\Lib\Entities\Staff::getTableName();
        }

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM `{$table}` WHERE wp_user_id = %d", $user_id ) ) > 0;
    }
}
