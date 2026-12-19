<?php
/**
 * Optional: take real PayPal payments for the Steam client's PayPal checkout
 * (for hosts selling games they made themselves).
 *
 * Copy this file to cms/paypal_config.php (not committed) and fill it in.
 * Without that file, or with 'enabled' => false, the checkout page is the
 * built-in emulated PayPal page and no money changes hands.
 *
 * Credentials come from a REST app at https://developer.paypal.com
 * (Apps & Credentials). Test with 'sandbox' and sandbox accounts first.
 */
return [
    'enabled'       => false,
    'mode'          => 'sandbox',        // 'sandbox' or 'live'
    'client_id'     => '',
    'client_secret' => '',
    'currency'      => 'USD',            // the emulator's prices are in this currency's cents
    'brand_name'    => 'Steam',          // shown to the buyer on PayPal's pages
];
