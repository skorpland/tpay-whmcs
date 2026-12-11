## Tpay Payment Extension for WHMCS

Allows you to accept payments using the Tpay payment gateway in WHMCS via Tpay Checkout (`https://api.21t.cc/form/checkout.js`) and `https://api.21t.cc/api/v1/`.

## Prerequisites

- WHMCS 7.x / 8.x
- PHP with `php-curl` extension enabled
- Tpay **Key ID** and **API / IPN Secret** from [https://21t.cc/payment-gateway/apis/apikey](https://21t.cc/payment-gateway/apis/apikey)

## Installation

1. Upload the `modules/` directory from this package into your WHMCS root directory:
   - `modules/gateways/tpay.php`
   - `modules/gateways/callback/tpay.php`

## Configuration

1. Log in to WHMCS Admin (`https://your-whmcs-domain/admin`).
2. Navigate to **System Settings -> Payment Gateways** (or **Setup -> Payments -> Payment Gateways**).
3. Click **All Payment Gateways**, choose **Tpay**, and activate it.
4. Enter:
   - **Key ID (Merchant Username)** — Your Tpay Key ID from [https://21t.cc/payment-gateway/apis/apikey](https://21t.cc/payment-gateway/apis/apikey)
   - **API / IPN Secret** — Your Tpay Key Secret
5. If your WHMCS store uses a different default currency, configure **Convert To For Processing** to **INR** and keep your currency exchange rates updated.
6. Click **Save Changes**.

## Support

Visit [https://support.21t.cc](https://support.21t.cc) or [https://21t.cc](https://21t.cc) for support requests, or email integrations@21t.cc.

## License

Licensed under the [MIT License](https://opensource.org/licenses/MIT).
