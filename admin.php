<?php
/** Schedule settings for Pickup Desk Lite. */
namespace StayStrong\PickupDeskLite;

defined( 'ABSPATH' ) || exit;

add_action( 'admin_init', static function () {
    register_setting( 'ssupdl', OPTION, array( 'type' => 'array', 'sanitize_callback' => __NAMESPACE__ . '\\clean' ) );
} );
add_action( 'admin_menu', static function () {
    add_submenu_page( 'woocommerce', 'Pickup Desk Lite', 'Pickup Desk Lite', 'manage_woocommerce', 'pickup-desk-lite', __NAMESPACE__ . '\\page' );
} );

function page() {
    if ( ! current_user_can( 'manage_woocommerce' ) ) {
        return;
    }
    $s = settings();
    $checkout = get_post( wc_get_page_id( 'checkout' ) );
    $classic = $checkout && has_shortcode( $checkout->post_content, 'woocommerce_checkout' ) && ! has_block( 'woocommerce/checkout', $checkout );
    $weekdays = array( 1 => __( 'Mon', 'pickup-desk-lite' ), __( 'Tue', 'pickup-desk-lite' ), __( 'Wed', 'pickup-desk-lite' ), __( 'Thu', 'pickup-desk-lite' ), __( 'Fri', 'pickup-desk-lite' ), __( 'Sat', 'pickup-desk-lite' ), __( 'Sun', 'pickup-desk-lite' ) );
    ?>
    <div class="wrap">
    <h1>Pickup Desk Lite</h1>
    <?php settings_errors( OPTION ); ?>
    <p><?php echo enabled() ? esc_html__( 'Pickup required', 'pickup-desk-lite' ) : esc_html__( 'Pickup disabled', 'pickup-desk-lite' ); ?> · <?php echo esc_html( wp_timezone_string() ); ?> · <?php esc_html_e( '30-minute windows', 'pickup-desk-lite' ); ?></p>
    <?php if ( function_exists( 'bppw_config' ) ) : ?>
        <div class="notice notice-warning inline"><p><?php esc_html_e( 'Pickup Desk is active. Lite will not add its own field. Use just one edition at a time.', 'pickup-desk-lite' ); ?></p></div>
    <?php endif; ?>
    <?php if ( ! $classic ) : ?>
        <div class="notice notice-warning inline"><p><?php esc_html_e( 'Classic checkout was not detected. Before enabling, use [woocommerce_checkout] on the designated checkout page. The Checkout Block is unsupported.', 'pickup-desk-lite' ); ?></p></div>
    <?php endif; ?>
    <p><?php esc_html_e( 'For one pickup counter only. Configure local pickup separately, turn off express checkout and test on staging. Keep the schedule stable while reservations are outstanding.', 'pickup-desk-lite' ); ?></p>
    <?php if ( current_user_can( 'manage_options' ) ) : ?>
    <form method="post" action="options.php">
        <?php settings_fields( 'ssupdl' ); ?>
        <h2><?php esc_html_e( 'Counter hours', 'pickup-desk-lite' ); ?></h2>
        <fieldset><legend><?php esc_html_e( 'Open days', 'pickup-desk-lite' ); ?></legend>
        <?php foreach ( $weekdays as $index => $name ) : ?>
            <label><input type="checkbox" name="ssupdl_schedule[days][]" value="<?php echo esc_attr( $index ); ?>" <?php checked( in_array( $index, $s['days'], true ) ); ?>> <?php echo esc_html( $name ); ?></label> &nbsp;
        <?php endforeach; ?>
        </fieldset>
        <p><label><?php esc_html_e( 'Opens', 'pickup-desk-lite' ); ?> <input type="time" required name="ssupdl_schedule[from]" value="<?php echo esc_attr( $s['from'] ); ?>"></label> &nbsp;
        <label><?php esc_html_e( 'Closes', 'pickup-desk-lite' ); ?> <input type="time" required name="ssupdl_schedule[until]" value="<?php echo esc_attr( $s['until'] ); ?>"></label></p>
        <p><label><?php esc_html_e( 'Orders per window', 'pickup-desk-lite' ); ?> <input type="number" required min="1" max="100" name="ssupdl_schedule[capacity]" value="<?php echo esc_attr( $s['capacity'] ); ?>"></label> &nbsp;
        <label><?php esc_html_e( 'Preparation minutes', 'pickup-desk-lite' ); ?> <input type="number" required min="0" max="1440" name="ssupdl_schedule[lead]" value="<?php echo esc_attr( $s['lead'] ); ?>"></label></p>
        <label><input type="checkbox" name="ssupdl_schedule[enabled]" value="1" <?php checked( $s['enabled'] ); ?>> <?php esc_html_e( 'Require a pickup time on every classic checkout order', 'pickup-desk-lite' ); ?></label>
        <?php submit_button(); ?>
    </form>
    <?php endif; ?>
    <h2><?php esc_html_e( 'Next available times', 'pickup-desk-lite' ); ?></h2>
    <p><?php esc_html_e( 'Preview of the saved schedule, including when disabled. Times include preparation and existing reservations.', 'pickup-desk-lite' ); ?></p>
    <?php $times = array_slice( options(), 0, 4 ); ?>
    <?php if ( $times ) : ?>
        <ol><?php foreach ( $times as $time ) : ?><li><?php echo esc_html( $time ); ?></li><?php endforeach; ?></ol>
    <?php else : ?>
        <p><?php esc_html_e( 'No open slots. Review hours and preparation time before requiring pickup.', 'pickup-desk-lite' ); ?></p>
    <?php endif; ?>
    </div>
    <?php
}
