<?php
/**
 * WHMCS Tpay Payment Callback File
 *
 * Verifying that the payment gateway module is active,
 * Validating an Invoice ID, Checking for the existence of a Transaction ID,
 * Logging the Transaction for debugging and Adding Payment to an Invoice.
 */

// Require libraries needed for gateway module functions.
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../includes/gatewayfunctions.php';
require_once __DIR__ . '/../../../includes/invoicefunctions.php';

// Detect module name from filename.
$gatewayModuleName = 'tpay';
// Fetch gateway configuration parameters.
$gatewayParams = getGatewayVariables($gatewayModuleName);
// Die if module is not active.
if (!$gatewayParams['type']) {
    die("Module Not Activated");
}
$keyId = trim((string) ($gatewayParams['keyId'] ?? ''));
$keySecret = trim((string) ($gatewayParams['keySecret'] ?? ''));

$merchant_order_id = (string) ($_POST['merchant_order_id'] ?? ($_POST['order_id'] ?? ''));
$tpay_payment_id = (string) ($_POST['tpay_payment_id'] ?? '');

if ($merchant_order_id === '' || $tpay_payment_id === '') {
    die('Missing order_id or tpay_payment_id');
}

// Validate Callback Invoice ID.
$merchant_order_id = checkCbInvoiceID($merchant_order_id, $gatewayParams['name']);
// Check Callback Transaction ID.
checkCbTransID($tpay_payment_id);

/**
 * Fetch amount & currency using WHMCS Capsule (PHP 7/8 compatible)
 */
$invoiceRow = \WHMCS\Database\Capsule::table('tblinvoices')->where('id', $merchant_order_id)->first();
$amount = $invoiceRow ? (float) $invoiceRow->total : 0.0;
$converted_amount = $amount;

if ($invoiceRow) {
    $clientRow = \WHMCS\Database\Capsule::table('tblclients')->where('id', $invoiceRow->userid)->first();
    $inrRow = \WHMCS\Database\Capsule::table('tblcurrencies')->where('code', 'INR')->first();
    if ($clientRow && $inrRow && (int) $clientRow->currency !== (int) $inrRow->id) {
        $converted_amount = (float) convertCurrency($amount, $clientRow->currency, $inrRow->id);
    }
}

$success = false;
$error = '';
try {
    $url = 'https://api.21t.cc/api/v1/payments/' . rawurlencode($tpay_payment_id) . '/capture';
    $fields_string = http_build_query(array('amount' => round($converted_amount, 2)));

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_USERPWD, $keyId . ':' . $keySecret);
    curl_setopt($ch, CURLOPT_TIMEOUT, 60);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $fields_string);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $result = curl_exec($ch);
    $http_status = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($result === false) {
        $error = 'Curl error: ' . curl_error($ch);
    } else {
        $response_array = json_decode($result, true);
        if ($http_status === 200 && empty($response_array['error']) && (($response_array['status'] ?? '') === 'captured' || !empty($response_array['captured']))) {
            $success = true;
        } elseif (!empty($response_array['error']['description'])) {
            $error = ($response_array['error']['code'] ?? 'TPAY_ERROR') . ': ' . $response_array['error']['description'];
        } else {
            $error = 'TPAY_ERROR: Invalid Response ' . $result;
        }
    }
    curl_close($ch);
} catch (Exception $e) {
    $error = 'WHMCS_ERROR: Request to Tpay Failed - ' . $e->getMessage();
}

if ($success === true) {
    addInvoicePayment($merchant_order_id, $tpay_payment_id, $amount, 0, $gatewayParams['name']);
    logTransaction($gatewayParams['name'], $_POST, 'Successful');
} else {
    logTransaction($gatewayParams['name'], $_POST, 'Unsuccessful - ' . $error . '. Payment id: ' . $tpay_payment_id);
}

$systemUrl = rtrim((string) ($gatewayParams['systemurl'] ?? ''), '/');
header('Location: ' . $systemUrl . '/viewinvoice.php?id=' . $merchant_order_id);
exit;
