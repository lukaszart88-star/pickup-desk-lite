<?php
/**
 * Plugin Name: Pickup Desk Lite
 * Description: Offer half-hour collection slots at one counter with a per-slot order limit on classic WooCommerce checkout.
 * Version: 1.0.0
 * Author: STAY STRONG UNIVERSITY
 * Requires at least: 6.5
 * Requires PHP: 8.1
 * Requires Plugins: woocommerce
 * WC requires at least: 9.0
 * WC tested up to: 11.4
 * Text Domain: pickup-desk-lite
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

namespace StayStrong\PickupDeskLite;

defined( 'ABSPATH' ) || exit;

const OPTION = 'ssupdl_schedule';
const META   = '_ssupdl_start';
const LABEL  = '_ssupdl_pickup';

add_action( 'before_woocommerce_init', static function () {
    if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, false );
    }
} );

function table_name() {
    global $wpdb;
    return $wpdb->prefix . 'ssupdl_places';
}

function install() {
    global $wpdb;
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta( 'CREATE TABLE ' . table_name() . ' (
        order_id bigint(20) unsigned NOT NULL,
        starts bigint(20) unsigned NOT NULL,
        seat smallint(5) unsigned NOT NULL,
        PRIMARY KEY  (order_id),
        UNIQUE KEY time_seat (starts,seat)
    ) ' . $wpdb->get_charset_collate() . ';' );
}
register_activation_hook( __FILE__, __NAMESPACE__ . '\\install' );

function settings() {
    return wp_parse_args( get_option( OPTION, array() ), array(
        'enabled'  => 0,
        'from'     => '09:00',
        'until'    => '17:00',
        'days'     => array( 1, 2, 3, 4, 5, 6 ),
        'capacity' => 4,
        'lead'     => 60,
    ) );
}

function enabled() {
    return ! empty( settings()['enabled'] ) && ! function_exists( 'bppw_config' );
}

function clean( $raw ) {
    $days = array_values( array_intersect( range( 1, 7 ), array_filter( (array) ( $raw['days'] ?? array() ), 'is_scalar' ) ) );
    $clock = '/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D';
    $from = is_string( $raw['from'] ?? null ) ? $raw['from'] : '';
    $until = is_string( $raw['until'] ?? null ) ? $raw['until'] : '';
    $capacity = filter_var( $raw['capacity'] ?? '', FILTER_VALIDATE_INT );
    $lead = filter_var( $raw['lead'] ?? '', FILTER_VALIDATE_INT );
    if ( ! $days || ! preg_match( $clock, $from ) || ! preg_match( $clock, $until )
        || strtotime( '2000-01-01 ' . $until . ' UTC' ) - strtotime( '2000-01-01 ' . $from . ' UTC' ) < 1800
        || $capacity < 1 || $capacity > 100 || false === $lead || $lead < 0 || $lead > 1440 ) {
        add_settings_error( OPTION, 'ssupdl_hours', __( 'Choose open days, at least 30 minutes of opening time, 1–100 orders and 0–1440 preparation minutes. Previous settings retained.', 'pickup-desk-lite' ) );
        $old = settings();
        if ( empty( $raw['enabled'] ) ) {
            $old['enabled'] = 0;
        }
        return $old;
    }
    return array( 'enabled' => empty( $raw['enabled'] ) ? 0 : 1, 'from' => $from, 'until' => $until, 'days' => $days, 'lead' => $lead, 'capacity' => $capacity );
}

// Collect by local calendar date. Skip intervals crossing daylight-saving changes.
function slots( $now = null ) {
    $s = settings();
    $now = $now ?? time();
    $zone = wp_timezone();
    $base = ( new \DateTimeImmutable( '@' . $now ) )->setTimezone( $zone )->setTime( 0, 0 );
    $times = array();
    for ( $day = 0; $day <= 7; ++$day ) {
        $date = $base->modify( '+' . $day . ' days' );
        if ( ! in_array( (int) $date->format( 'N' ), $s['days'], true ) ) {
            continue;
        }
        $prefix = $date->format( 'Y-m-d' ) . ' ';
        $open = new \DateTimeImmutable( $prefix . $s['from'], $zone );
        $close = new \DateTimeImmutable( $prefix . $s['until'], $zone );
        for ( $t = $open->getTimestamp(); $t + 1800 <= $close->getTimestamp(); $t += 1800 ) {
            if ( $t <= $now || $t < $now + 60 * $s['lead'] || wp_date( 'P', $t, $zone ) !== wp_date( 'P', $t + 1800, $zone )
                || wp_date( 'H:i', $t, $zone ) < $s['from'] || wp_date( 'H:i', $t + 1800, $zone ) > $s['until'] ) {
                continue;
            }
            $times[ $t ] = wp_date( 'D j M, H:i', $t, $zone ) . '–' . wp_date( 'H:i T', $t + 1800, $zone );
        }
    }
    return $times;
}

// Capacity depends on the most recent bookings. Do not cache reservation reads.
function counts() {
    global $wpdb;
    return $wpdb->get_results( $wpdb->prepare( 'SELECT starts, COUNT(*) AS taken FROM %i WHERE starts >= %d GROUP BY starts', table_name(), time() ), OBJECT_K );
}

function booking( $id ) {
    global $wpdb;
    return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT starts FROM %i WHERE order_id = %d', table_name(), $id ) );
}

function options() {
    $used = counts();
    $capacity = settings()['capacity'];
    $options = array();
    foreach ( slots() as $t => $label ) {
        $left = $capacity - (int) ( $used[ $t ]->taken ?? 0 );
        if ( $left > 0 ) {
            /* translators: %d is the number of available places. */
            $options[ $t ] = $label . ' · ' . sprintf( __( '%d left', 'pickup-desk-lite' ), $left );
        }
    }
    return $options;
}

function render() {
    if ( ! enabled() ) {
        return;
    }
    $choices = options();
    if ( ! $choices ) {
        echo '<p role="alert">' . esc_html__( 'No pickup times are available. Please contact the shop.', 'pickup-desk-lite' ) . '</p>';
        return;
    }
    woocommerce_form_field( 'ssupdl_time', array(
        'type'     => 'select',
        'class'    => array( 'form-row-wide' ),
        'required' => true,
        'label'    => __( 'Pickup time', 'pickup-desk-lite' ),
        'options'  => array( '' => __( 'Choose a pickup time', 'pickup-desk-lite' ) ) + $choices,
    ), '' );
}
add_action( 'woocommerce_after_order_notes', __NAMESPACE__ . '\\render' );

// Use only the choice validated in this request, even after a change of session.
function selected( $new = null ) {
    static $time = 0;
    if ( null !== $new ) {
        $time = $new;
    }
    return $time;
}

function validate( $data, $errors ) {
    selected( 0 );
    if ( ! enabled() ) {
        return;
    }
    $nonce = isset( $_POST['woocommerce-process-checkout-nonce'] ) && is_string( $_POST['woocommerce-process-checkout-nonce'] )
        ? sanitize_text_field( wp_unslash( $_POST['woocommerce-process-checkout-nonce'] ) ) : '';
    if ( '' === $nonce && isset( $_POST['_wpnonce'] ) && is_string( $_POST['_wpnonce'] ) ) {
        $nonce = sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) );
    }
    if ( ! wp_verify_nonce( $nonce, 'woocommerce-process_checkout' ) ) {
        $errors->add( 'ssupdl_nonce', __( 'Please reload checkout and choose a pickup time again.', 'pickup-desk-lite' ) );
        return;
    }
    $stamp = isset( $_POST['ssupdl_time'] ) && is_string( $_POST['ssupdl_time'] ) ? sanitize_text_field( wp_unslash( $_POST['ssupdl_time'] ) ) : '';
    if ( ! isset( slots()[ $stamp ] ) ) {
        $errors->add( 'ssupdl_time', __( 'Choose an available pickup time. Reload checkout if the time has passed.', 'pickup-desk-lite' ) );
        return;
    }
    selected( (int) $stamp );
}
add_action( 'woocommerce_after_checkout_validation', __NAMESPACE__ . '\\validate', 10, 2 );

function claim( $order, $stamp ) {
    global $wpdb;
    $id = $order->get_id();
    $schedule = slots();
    if ( ! $id || ! isset( $schedule[ $stamp ] ) ) {
        return false;
    }
    $old = booking( $id );
    if ( $old !== $stamp ) {
        $saved = false;
        $capacity = settings()['capacity'];
        $taken = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE starts = %d', table_name(), $stamp ) );
        if ( $taken >= $capacity ) {
            return false;
        }
        // The unique index resolves competing checkouts. Do not drop an old place before moving.
        for ( $seat = 1; $seat <= $capacity; ++$seat ) {
            $values = array( 'starts' => $stamp, 'seat' => $seat );
            $previous = $wpdb->suppress_errors( true );
            try {
                $saved = $old
                    ? $wpdb->update( table_name(), $values, array( 'order_id' => $id, 'starts' => $old ), array( '%d', '%d' ), array( '%d', '%d' ) )
                    : $wpdb->insert( table_name(), $values + array( 'order_id' => $id ), array( '%d', '%d', '%d' ) );
            } finally {
                $wpdb->suppress_errors( $previous );
            }
            if ( 1 === $saved ) {
                break;
            }
        }
        if ( 1 !== $saved ) {
            return false;
        }
    }
    $order->update_meta_data( META, $stamp );
    $order->update_meta_data( LABEL, $schedule[ $stamp ] );
    $order->save_meta_data();
    return true;
}

function reserve( $order ) {
    if ( ! enabled() ) {
        return;
    }
    if ( ! claim( $order, selected() ) ) {
        if ( ! booking( $order->get_id() ) ) {
            $order->update_meta_data( META, -1 );
            $order->save_meta_data();
            $order->update_status( 'failed', __( 'Pickup time unavailable.', 'pickup-desk-lite' ) );
        }
        throw new \Exception( esc_html__( 'This pickup time is unavailable. Refresh checkout and choose another time.', 'pickup-desk-lite' ) );
    }
}
add_action( 'woocommerce_checkout_order_created', __NAMESPACE__ . '\\reserve', 5 );

add_filter( 'woocommerce_valid_order_statuses_for_payment', static function ( $statuses, $order ) {
    $time = (int) $order->get_meta( META );
    return $time && ( $time <= time() || booking( $order->get_id() ) !== $time ) ? array() : $statuses;
}, 10, 2 );

function release( $id ) {
    global $wpdb;
    $wpdb->delete( table_name(), array( 'order_id' => (int) $id ), array( '%d' ) );
}
add_action( 'woocommerce_order_status_cancelled', __NAMESPACE__ . '\\release' );
add_action( 'woocommerce_order_status_failed', __NAMESPACE__ . '\\release' );
add_action( 'woocommerce_order_status_refunded', __NAMESPACE__ . '\\release' );
add_action( 'woocommerce_before_delete_order', __NAMESPACE__ . '\\release' );
add_action( 'woocommerce_before_trash_order', __NAMESPACE__ . '\\release' );
add_action( 'woocommerce_scheduled_sales', static function () {
    global $wpdb;
    $wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE starts < %d', table_name(), time() - WEEK_IN_SECONDS ) );
} );

function display( $order ) {
    $label = $order->get_meta( LABEL );
    if ( $label ) {
        echo '<p><strong>' . esc_html__( 'Pickup time', 'pickup-desk-lite' ) . '</strong> ' . esc_html( $label ) . '</p>';
    }
}
add_action( 'woocommerce_admin_order_data_after_billing_address', __NAMESPACE__ . '\\display' );
add_action( 'woocommerce_order_details_after_order_table', __NAMESPACE__ . '\\display' );
add_filter( 'woocommerce_email_order_meta_fields', static function ( $fields, $admin, $order ) {
    $label = $order->get_meta( LABEL );
    if ( $label ) {
        $fields['ssupdl_time'] = array( 'label' => __( 'Pickup time', 'pickup-desk-lite' ), 'value' => $label );
    }
    return $fields;
}, 10, 3 );

if ( is_admin() ) {
    require_once __DIR__ . '/admin.php';
}
