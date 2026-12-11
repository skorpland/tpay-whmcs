<?php

/**
 * WHMCS Tpay Payment Gateway Module
 */
if (!defined("WHMCS")) {
    die("This file cannot be accessed directly");
}
/**
 * Define module related meta data.
 * @return array
 */
function tpay_MetaData()
{
    return array(
        'DisplayName' => 'Tpay',
        'APIVersion' => '1.1',
    );
}
/**
 * Define gateway configuration options.
 * @return array
 */
function tpay_config()
{
    return array(
        // the friendly display name for a payment gateway should be
        // defined here for backwards compatibility
        'FriendlyName' => array(
            'Type' => 'System',
            'Value' => 'Tpay',
        ),
        'keyId' => array(
            'FriendlyName' => 'Key ID (Merchant Username)',
            'Type'         => 'text',
            'Size'         => '50',
            'Description'  => 'TPay Merchant Key ID from <a href="https://21t.cc/payment-gateway/apis/apikey" target="_blank">TPay API Keys</a>',
        ),
        'keySecret' => array(
            'FriendlyName' => 'API / IPN Secret',
            'Type'         => 'text',
            'Size'         => '50',
            'Description'  => 'TPay Key Secret from your merchant dashboard',
        )
    );
}
/**
 * Payment link.
 * Required by third party payment gateway modules only.
 * Defines the HTML output displayed on an invoice. Typically consists of an
 * HTML form that will take the user to the payment gateway endpoint.
 * @param array $params Payment Gateway Module Parameters
 * @return string
 */
function tpay_link($params)
{
    $keyId = htmlspecialchars(trim((string) $params['keyId']), ENT_QUOTES, 'UTF-8');
    $invoiceId = htmlspecialchars((string) $params['invoiceid'], ENT_QUOTES, 'UTF-8');
    $amountFloat = (float) $params['amount'];
    $currencyCode = strtoupper((string) ($params['currency'] ?? 'INR'));
    $checkoutAmount = ($currencyCode === 'INR')
        ? number_format($amountFloat, 2, '.', '')
        : (string) (int) round($amountFloat * 100);
    $currencyEsc = htmlspecialchars($currencyCode, ENT_QUOTES, 'UTF-8');

    $name = htmlspecialchars(trim((string) ($params['clientdetails']['firstname'] . ' ' . $params['clientdetails']['lastname'])), ENT_QUOTES, 'UTF-8');
    $email = htmlspecialchars((string) ($params['clientdetails']['email'] ?? ''), ENT_QUOTES, 'UTF-8');
    $contact = htmlspecialchars((string) ($params['clientdetails']['phonenumber'] ?? ''), ENT_QUOTES, 'UTF-8');
    $companyName = htmlspecialchars((string) ($params['companyname'] ?? 'TPay'), ENT_QUOTES, 'UTF-8');

    $whmcsVersion = htmlspecialchars((string) ($params['whmcsVersion'] ?? ''), ENT_QUOTES, 'UTF-8');
    $systemUrl = rtrim((string) ($params['systemurl'] ?? ''), '/');
    $callbackUrl = htmlspecialchars($systemUrl . '/modules/gateways/callback/tpay.php', ENT_QUOTES, 'UTF-8');
    $checkoutUrl = 'https://api.21t.cc/form/checkout.js';

    return <<<EOT
<form name="tpay-form" id="tpay-form" action="$callbackUrl" method="POST">
    <input type="hidden" name="merchant_order_id" id="merchant_order_id" value="$invoiceId"/>
    <script src="$checkoutUrl"
        data-key            = "$keyId"
        data-order_id       = "$invoiceId"
        data-amount         = "$checkoutAmount"
        data-currency       = "$currencyEsc"
        data-name           = "$companyName"
        data-item_name      = "Invoice #$invoiceId"
        data-notify_url     = "$callbackUrl"
        data-prefill.name   = "$name"
        data-prefill.email  = "$email"
        data-prefill.contact= "$contact"
        data-notes.whmcs_invoice_id = "$invoiceId"
        data-notes.whmcs_version    = "$whmcsVersion"
    ></script>
</form>
EOT;
}
