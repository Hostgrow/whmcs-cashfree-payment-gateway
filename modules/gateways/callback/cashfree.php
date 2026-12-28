<?php
/**
 * Cashfree return URL (?order_id=INV..).
 * The URL is not trusted: order_status PAID and order_amount are confirmed with the Get Order API.
 */
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../includes/gatewayfunctions.php';
require_once __DIR__ . '/../../../includes/invoicefunctions.php';
require_once __DIR__ . '/../cashfree.php';

$module = 'cashfree';
$gw = getGatewayVariables($module);
if (empty($gw['type'])) {
    die('Module Not Activated');
}
$orderId = isset($_GET['order_id']) ? trim($_GET['order_id']) : '';
$invoiceId = PgHelper::invoiceFromOrderId($orderId);
if (!$invoiceId) {
    logTransaction($gw['name'], $_REQUEST, 'Error: invalid order id');
    PgHelper::finish($gw, 0, 'failed');
}
$log = array($module, 'get_order', array(PgHelper::setting($gw, 'secretKey')));
$r = PgHelper::http('GET', cashfree_base($gw) . '/orders/' . rawurlencode($orderId), null, cashfree_headers($gw), null, $log);
$o = $r['json'];
$status = isset($o['order_status']) ? $o['order_status'] : '';

if ($status === 'PAID') {
    // Use the cf_payment_id of the successful payment as the transaction ID
    $txn = '';
    $p = PgHelper::http('GET', cashfree_base($gw) . '/orders/' . rawurlencode($orderId) . '/payments', null, cashfree_headers($gw), null, $log);
    if (is_array($p['json'])) {
        foreach ($p['json'] as $pay) {
            if (is_array($pay) && isset($pay['payment_status']) && $pay['payment_status'] === 'SUCCESS') {
                $txn = (string) $pay['cf_payment_id'];
                break;
            }
        }
    }
    $txn = $txn ?: (string) (isset($o['cf_order_id']) ? $o['cf_order_id'] : $orderId);
    $res = PgHelper::applyPayment($module, $gw, $invoiceId, $txn, $o['order_amount'], isset($o['order_currency']) ? $o['order_currency'] : 'INR',
        array('order_id' => $orderId, 'cf_order_id' => isset($o['cf_order_id']) ? $o['cf_order_id'] : '', 'cf_payment_id' => $txn,
            'order_status' => $status, 'order_amount' => $o['order_amount']));
    PgHelper::finish($gw, $invoiceId, $res['ok'] ? 'success' : 'failed');
}
logTransaction($gw['name'], array('order_id' => $orderId, 'response' => $o ?: $r['body']), 'Not Paid: ' . ($status ?: 'unknown'));
PgHelper::finish($gw, $invoiceId, 'failed');
