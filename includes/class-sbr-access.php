<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Decides who is restricted.
 *
 * Restricted: a Bookly supervisor (capability manage_bookly_appointments) or a
 * user linked to a Bookly staff member, who is not exempt.
 * Exempt, never restricted:
 * - administrators: manage_options (WordPress administrator) or manage_bookly
 *   (Bookly Administrator role);
 * - users with an exempt role, by default the "Daroon Staff" role.
 * Customer features are never restricted for anyone (see SBR_Ajax_Guard).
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
            if ( self::is_admin_user( $user_id ) || self::has_exempt_role( $user_id ) ) {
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
     * Role slugs whose users keep Bookly's normal access.
     *
     * The "Daroon Staff" role is also found by its display name, so it works
     * whatever slug it was created with.
     *
     * @return string[]
     */
    public static function exempt_roles()
    {
        $roles = array( 'daroon_staff', 'daroon-staff', 'daroonstaff' );

        if ( function_exists( 'wp_roles' ) ) {
            foreach ( wp_roles()->get_names() as $slug => $name ) {
                if ( self::is_daroon_staff_label( $slug ) || self::is_daroon_staff_label( $name ) ) {
                    $roles[] = (string) $slug;
                }
            }
        }

        /**
         * Change which roles are never restricted.
         *
         * @param string[] $roles Role slugs.
         */
        return array_values( array_unique( (array) apply_filters( 'sbr_exempt_roles', $roles ) ) );
    }

    /**
     * True for a role slug or name that reads "Daroon Staff", ignoring case,
     * spaces, "_" and "-", and the "Darron" spelling.
     * Examples: "Daroon Staff", "daroon_staff", "DaroonStaff", "Darron Staff".
     *
     * @param string $label
     * @return bool
     */
    public static function is_daroon_staff_label( $label )
    {
        $label = strtolower( preg_replace( '/[\s_\-]+/u', '', (string) $label ) );

        return in_array( $label, array( 'daroonstaff', 'darronstaff', 'daroonstaffs', 'darronstaffs' ), true );
    }

    /**
     * @param int $user_id
     * @return bool
     */
    public static function has_exempt_role( $user_id )
    {
        $user = get_userdata( $user_id );
        if ( ! $user || empty( $user->roles ) ) {
            return false;
        }
        $exempt = self::exempt_roles();
        foreach ( (array) $user->roles as $role ) {
            if ( in_array( $role, $exempt, true ) || self::is_daroon_staff_label( $role ) ) {
                return true;
            }
        }

        return false;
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
