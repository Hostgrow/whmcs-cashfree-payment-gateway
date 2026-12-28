<?php
/**
 * Cashfree PG (JS SDK v3 checkout, API 2023-08-01) — WHMCS payment gateway module.
 * Flow: Pay Now -> pay.php creates the order -> payment_session_id -> Cashfree checkout
 *       -> return_url (callback/cashfree.php) -> Get Order API confirms PAID + amount -> invoice paid.
 *
 * @author Hostgrow
 */
if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}
require_once __DIR__ . '/cashfree/pg_helper.php';

function cashfree_MetaData()
{
    return array('DisplayName' => 'Cashfree', 'APIVersion' => '1.1', 'DisableLocalCreditCardInput' => true, 'TokenisedStorage' => false);
}

function cashfree_config()
{
    return array(
        'FriendlyName' => array('Type' => 'System', 'Value' => 'Cashfree'),
        'appId' => array('FriendlyName' => 'App ID (Client ID)', 'Type' => 'text', 'Size' => '40',
            'Description' => 'Cashfree Merchant Dashboard → Developers → API Keys. Sandbox and Production keys are different.'),
        'secretKey' => array('FriendlyName' => 'Secret Key', 'Type' => 'password', 'Size' => '60'),
        'testMode' => array('FriendlyName' => 'Test Mode (Sandbox)', 'Type' => 'yesno', 'Description' => 'Tick = sandbox.cashfree.com'),
        'note' => array('FriendlyName' => 'Note', 'Type' => 'System', 'Value' => 'INR only. Whitelist your WHMCS domain in the Cashfree dashboard before going live.'),
    );
}

function cashfree_link($params)
{
    return PgHelper::linkForm($params, 'cashfree', 'Pay Now (Cashfree)');
}

function cashfree_base(array $gw)
{
    return PgHelper::isTest($gw) ? 'https://sandbox.cashfree.com/pg' : 'https://api.cashfree.com/pg';
}

function cashfree_headers(array $gw)
{
    return array(
        'x-api-version: 2023-08-01',
        'x-client-id: ' . PgHelper::setting($gw, 'appId'),
        'x-client-secret: ' . PgHelper::setting($gw, 'secretKey'),
        'Content-Type: application/json',
        'Accept: application/json',
    );
}
