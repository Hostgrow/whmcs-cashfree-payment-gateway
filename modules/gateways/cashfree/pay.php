<?php
/** Cashfree: create the order and open Cashfree checkout. */
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../includes/gatewayfunctions.php';
require_once __DIR__ . '/../../../includes/invoicefunctions.php';
require_once __DIR__ . '/../cashfree.php';

$module = 'cashfree';
$gw = getGatewayVariables($module);
if (empty($gw['type'])) {
    die('Module Not Activated');
}
$invoiceId = (int) (isset($_POST['invoiceid']) ? $_POST['invoiceid'] : (isset($_GET['invoiceid']) ? $_GET['invoiceid'] : 0));
$ctx = PgHelper::startContext($gw, $module, $invoiceId, array('INR'));

if (!PgHelper::setting($gw, 'appId') || !PgHelper::setting($gw, 'secretKey')) {
    PgHelper::errorPage($gw, $invoiceId, 'This payment method is not configured yet. Please contact support.',
        'Cashfree App ID / Secret Key is not set in Payment Gateways settings.');
}

$orderId = PgHelper::makeOrderId($invoiceId);
$r = PgHelper::http('POST', cashfree_base($gw) . '/orders', json_encode(array(
    'order_id' => $orderId,
    'order_amount' => round($ctx['amount'], 2),
    'order_currency' => 'INR',
    'order_note' => $ctx['description'],
    'customer_details' => array(
        'customer_id' => 'whmcs_' . $ctx['userid'],
        'customer_name' => trim($ctx['firstname'] . ' ' . $ctx['lastname']) ?: 'Customer',
        'customer_email' => $ctx['email'],
        'customer_phone' => $ctx['phone'] ?: '9999999999',
    ),
    'order_meta' => array('return_url' => PgHelper::callbackUrl($gw, $module, array('order_id' => $orderId))),
    'order_tags' => array('invoice_id' => (string) $invoiceId),
)), cashfree_headers($gw), null, array($module, 'create_order', array(PgHelper::setting($gw, 'secretKey'))));

if (!in_array($r['code'], array(200, 201), true) || empty($r['json']['payment_session_id'])) {
    PgHelper::errorPage($gw, $invoiceId, PgHelper::apiError($r, 'Unable to create the Cashfree order'));
}

$mode = PgHelper::isTest($gw) ? 'sandbox' : 'production';
PgHelper::page('Cashfree Payment',
    '<div class="spin"></div><p>Opening Cashfree secure checkout...</p>'
    . '<p class="muted">' . PgHelper::h($ctx['description']) . ' — ' . PgHelper::h(PgHelper::money($ctx['amount'])) . ' INR</p>'
    . '<p><a class="muted" href="' . PgHelper::h(PgHelper::invoiceUrl($gw, $invoiceId)) . '">Cancel and return to Client Area</a></p>'
    . '<script src="https://sdk.cashfree.com/js/v3/cashfree.js"></script>'
    . '<script>(function(){if(!window.Cashfree){alert("Unable to load Cashfree checkout. Please refresh the page.");return;}'
    . 'var cf=Cashfree({mode:' . json_encode($mode) . '});'
    . 'cf.checkout({paymentSessionId:' . json_encode($r['json']['payment_session_id']) . ',redirectTarget:"_self"});})();</script>');
