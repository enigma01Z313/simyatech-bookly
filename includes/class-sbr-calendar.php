<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * What a calendar entry says.
 *
 * Bookly builds each calendar entry on the server from two templates stored in
 * the settings (Settings > Calendar). For restricted users those templates are
 * swapped for fixed ones, so the response never contains anything but the
 * service name, the customer name and the status.
 */
class SBR_Calendar
{
    public static function init()
    {
        foreach ( array( 'one', 'many' ) as $kind ) {
            $option = $kind === 'one' ? 'bookly_cal_one_participant' : 'bookly_cal_many_participants';
            $callback = function( $value ) use ( $kind ) {
                return SBR_Access::is_restricted() ? SBR_Calendar::template( $kind ) : $value;
            };
            add_filter( 'option_' . $option, $callback, PHP_INT_MAX );
            add_filter( 'default_option_' . $option, $callback, PHP_INT_MAX );
        }
    }

    /**
     * @param string $kind 'one' (single customer) or 'many' (group appointment).
     * @return string
     */
    public static function template( $kind )
    {
        $template = $kind === 'one'
            ? "{service_name}\n{client_name}\n{status}"
            : "{service_name}\n{#each participants as participant}<div>{participant.client_name} - {participant.status}</div>{/each}";

        /**
         * Change the calendar entry text for restricted users. Uses Bookly's
         * calendar codes; each line break starts a new line in the entry.
         *
         * @param string $template
         * @param string $kind 'one' or 'many'.
         */
        return (string) apply_filters( 'sbr_calendar_template', $template, $kind );
    }
}
