<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Server-side enforcement.
 *
 * Every Bookly (and Bookly add-on) AJAX action that needs a staff, supervisor
 * or admin login is refused for restricted users unless it is on the short
 * allowlist below. Actions open to customers or visitors are never refused. Hiding buttons alone would not be enough: the endpoints
 * behind the appointment editor, the customer list and the payment dialog
 * would still answer a hand-made request.
 */
class SBR_Ajax_Guard
{
    const MOBILE_ACTION = 'bookly_mobile_staff_cabinet';

    public static function init()
    {
        add_action( 'admin_init', array( __CLASS__, 'attach' ), 0 );
        // The mobile staff cabinet logs in with its own token, not a WordPress session.
        add_action( 'wp_ajax_' . self::MOBILE_ACTION, array( __CLASS__, 'guard_mobile' ), PHP_INT_MIN );
        add_action( 'wp_ajax_nopriv_' . self::MOBILE_ACTION, array( __CLASS__, 'guard_mobile' ), PHP_INT_MIN );
    }

    /**
     * Handlers that restricted users may still call.
     * Class name => true (all methods) or a list of method names.
     *
     * @return array
     */
    public static function allowed()
    {
        $allowed = array(
            // The calendar itself.
            'Bookly\Backend\Modules\Calendar\Ajax' => array( 'getStaffAppointments', 'updateCalendarRefreshRate' ),
            'BooklyAdvancedGoogleCalendar\Backend\Modules\Calendar\Ajax' => array( 'sync' ),
            // Page chrome and notices.
            'Bookly\Backend\Components\PageHeader\Ajax' => true,
            'Bookly\Backend\Components\Notices\Rate\Ajax' => true,
            'BooklyPro\Backend\Components\License\Ajax' => array( 'dismissPurchaseReminder', 'hideGraceNotice' ),
            // A staff member's own profile and working hours (no appointment data).
            'Bookly\Backend\Modules\Staff\Ajax' => true,
            'Bookly\Backend\Components\Dialogs\Staff\Edit\Ajax' => true,
            'BooklyPro\Backend\Modules\Staff\Ajax' => true,
            'BooklyPro\Backend\Components\Dialogs\Staff\Edit\Ajax' => true,
            'BooklyPro\Backend\Modules\Settings\Ajax' => array( 'getZoomAuthorizationUrl', 'requestZoomAccessToken' ),
            'BooklySpecialDays\Backend\Components\Dialogs\Staff\Edit\Ajax' => true,
            'BooklyStaffCabinet\Frontend\Modules\StaffSchedule\Ajax' => true,
            // The user's own bookings as a customer.
            'BooklyCustomerCabinet\Frontend\Modules\CustomerCabinet\Ajax' => true,
            'BooklyCustomerCabinet\Frontend\Components\Dialogs\Cancel\Ajax' => true,
            'BooklyCustomerCabinet\Frontend\Components\Dialogs\Delete\Ajax' => true,
            'BooklyCustomerCabinet\Frontend\Components\Dialogs\Reschedule\Ajax' => true,
            'BooklyPro\Frontend\Modules\CustomerProfile\Ajax' => true,
        );

        /**
         * Change which Bookly AJAX handlers restricted users may call.
         *
         * @param array $allowed Class name => true|string[] of method names.
         */
        return (array) apply_filters( 'sbr_allowed_ajax', $allowed );
    }

    /**
     * Put the check in front of the requested action's handlers.
     */
    public static function attach()
    {
        if ( ! wp_doing_ajax() || empty( $_REQUEST['action'] ) || ! is_scalar( $_REQUEST['action'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
            return;
        }
        if ( ! SBR_Access::is_restricted() ) {
            return;
        }
        $action = (string) wp_unslash( $_REQUEST['action'] ); // phpcs:ignore WordPress.Security.NonceVerification
        add_action( 'wp_ajax_' . $action, function() use ( $action ) {
            if ( ! SBR_Ajax_Guard::is_action_allowed( $action ) ) {
                SBR_Ajax_Guard::deny();
            }
        }, PHP_INT_MIN );
    }

    /**
     * @param string $action
     * @return bool
     */
    public static function is_action_allowed( $action )
    {
        $handlers = self::bookly_handlers( 'wp_ajax_' . $action );
        if ( ! $handlers ) {
            // Not a Bookly handler we can identify. Anything in Bookly's own
            // action namespace is refused; other plugins are none of our business.
            return strpos( $action, 'bookly_' ) !== 0;
        }

        $allowed = self::allowed();
        foreach ( $handlers as $handler ) {
            list( $class, $method ) = $handler;
            if ( array_intersect( array( 'anonymous', 'customer', 'user' ), self::access_types( $class, $method ) ) ) {
                // Public endpoint (booking form, payment callbacks…) or a customer
                // feature (customer cabinet, own bookings, packages, invoices…):
                // open to visitors and customers anyway, so it stays open.
                continue;
            }
            $rule = isset( $allowed[ $class ] ) ? $allowed[ $class ] : false;
            if ( $rule === true || ( is_array( $rule ) && in_array( $method, $rule, true ) ) ) {
                continue;
            }

            return false;
        }

        return true;
    }

    /**
     * Find the Bookly controllers behind a hook. Bookly registers each AJAX
     * action as a closure that carries the controller class and the method.
     *
     * @param string $hook
     * @return array[] List of [ class, method ].
     */
    private static function bookly_handlers( $hook )
    {
        global $wp_filter;

        $handlers = array();
        if ( empty( $wp_filter[ $hook ] ) || empty( $wp_filter[ $hook ]->callbacks ) ) {
            return $handlers;
        }
        foreach ( $wp_filter[ $hook ]->callbacks as $callbacks ) {
            foreach ( $callbacks as $callback ) {
                if ( ! ( $callback['function'] instanceof \Closure ) ) {
                    continue;
                }
                try {
                    $reflection = new \ReflectionFunction( $callback['function'] );
                    $vars = $reflection->getStaticVariables();
                } catch ( \Throwable $e ) {
                    continue;
                }
                if ( ! isset( $vars['called_class'], $vars['method'] ) || ! is_string( $vars['called_class'] ) ) {
                    continue;
                }
                if ( ! is_subclass_of( $vars['called_class'], 'Bookly\Lib\Base\Ajax' ) ) {
                    continue;
                }
                $method = $vars['method'] instanceof \ReflectionMethod ? $vars['method']->name : (string) $vars['method'];
                $handlers[] = array( ltrim( $vars['called_class'], '\\' ), $method );
            }
        }

        return $handlers;
    }

    /**
     * Access types Bookly declares for a controller method
     * (admin, supervisor, staff, customer, user, anonymous).
     *
     * @param string $class
     * @param string $method
     * @return string[]
     */
    private static function access_types( $class, $method )
    {
        try {
            $reflection = new \ReflectionMethod( $class, 'permissions' );
            if ( PHP_VERSION_ID < 80100 ) {
                $reflection->setAccessible( true );
            }
            $permissions = (array) $reflection->invoke( null );
        } catch ( \Throwable $e ) {
            return array( 'admin' );
        }
        if ( isset( $permissions[ $method ] ) ) {
            return (array) $permissions[ $method ];
        }

        return isset( $permissions['_default'] ) ? (array) $permissions['_default'] : array( 'admin' );
    }

    /**
     * The Bookly mobile app shows full appointment details, so only
     * administrators and exempt roles (Daroon Staff) may use it.
     */
    public static function guard_mobile()
    {
        if ( ! class_exists( '\Bookly\Lib\Entities\Auth' ) ) {
            return;
        }
        $token = self::mobile_token();
        if ( $token === null || $token === '' ) {
            return; // Bookly rejects the request itself.
        }
        try {
            $auth = \Bookly\Lib\Entities\Auth::query()->where( 'token', $token )->findOne();
        } catch ( \Throwable $e ) {
            self::deny();
        }
        if ( ! $auth ) {
            return; // Unknown token, Bookly rejects it.
        }
        $wp_user_id = (int) $auth->getWpUserId();
        if ( $auth->getStaffId() && class_exists( '\Bookly\Lib\Entities\Staff' ) ) {
            $staff = \Bookly\Lib\Entities\Staff::find( $auth->getStaffId() );
            $wp_user_id = $staff ? (int) $staff->getWpUserId() : 0;
        }
        // Administrators and exempt roles (Daroon Staff) keep the app.
        $allow = $wp_user_id && ( SBR_Access::is_admin_user( $wp_user_id ) || SBR_Access::has_exempt_role( $wp_user_id ) );
        if ( ! apply_filters( 'sbr_allow_mobile_cabinet', $allow, $auth ) ) {
            self::deny();
        }
    }

    /**
     * Read the access key the same way Bookly does.
     *
     * @return string|null
     */
    private static function mobile_token()
    {
        try {
            $reflection = new \ReflectionMethod( 'Bookly\Lib\Base\Component', 'parameter' );
            if ( PHP_VERSION_ID < 80100 ) {
                $reflection->setAccessible( true );
            }
            $token = $reflection->invoke( null, 'access_key' );
        } catch ( \Throwable $e ) {
            $token = isset( $_REQUEST['access_key'] ) ? wp_unslash( $_REQUEST['access_key'] ) : null; // phpcs:ignore WordPress.Security.NonceVerification
        }

        return is_scalar( $token ) ? (string) $token : null;
    }

    public static function deny()
    {
        wp_send_json_error(
            array(
                'message' => __( 'You do not have permission to do this.', 'simyatech-bookly' ),
                'source'  => 'simyatech-bookly ' . SBR_VERSION,
            ),
            403
        );
    }
}
