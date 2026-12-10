<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Bookly Staff Cabinet shortcodes on the public site.
 *
 * [bookly-staff-calendar] is forced into its built-in read-only mode.
 * [bookly-staff-appointments] is a table of full appointment details, so it is
 * not shown at all.
 */
class SBR_Frontend
{
    public static function init()
    {
        add_filter( 'pre_do_shortcode_tag', array( __CLASS__, 'filter_shortcode' ), 10, 4 );
        add_action( 'wp_head', array( __CLASS__, 'print_css' ) );
    }

    /**
     * @param false|string $output
     * @param string       $tag
     * @param array|string $attr
     * @param array        $m
     * @return false|string
     */
    public static function filter_shortcode( $output, $tag, $attr, $m )
    {
        global $shortcode_tags;

        if ( $output !== false || ! SBR_Access::is_restricted() ) {
            return $output;
        }
        if ( $tag === 'bookly-staff-appointments' ) {
            return '';
        }
        if ( $tag === 'bookly-staff-calendar' && isset( $shortcode_tags[ $tag ] ) ) {
            $attr = is_array( $attr ) ? $attr : array();
            $attr['read-only'] = 1;

            return (string) call_user_func( $shortcode_tags[ $tag ], $attr, isset( $m[5] ) ? $m[5] : null, $tag );
        }

        return $output;
    }

    /**
     * The CSV export behind this button is blocked on the server; hide the button too.
     */
    public static function print_css()
    {
        if ( SBR_Access::is_restricted() ) {
            echo '<style>.bookly-staff-cabinet-calendar .bookly-js-export-btn{display:none!important}</style>' . "\n";
        }
    }
}
