<?php

namespace Velo\WayForPay;

use WC_Order;
use WC_Payment_Gateway;

final class Gateway extends WC_Payment_Gateway
{
    public const string ID = 'velo_wayforpay';
    private const string PAY_URL = 'https://secure.wayforpay.com/pay';
    private const string REFERENCE = '_velo_wayforpay_reference';

    private readonly string $account;
    private readonly Signature $signature;

    public function __construct()
    {
        $this->id = self::ID;
        $this->method_title = 'WayForPay';
        $this->method_description = 'Оплата карткою, Apple Pay та Google Pay. Ключі задаються у файлі .env на сервері.';
        $this->has_fields = false;
        $this->account = (string) getenv('WAYFORPAY_ACCOUNT');
        $this->signature = new Signature((string) getenv('WAYFORPAY_SECRET'));
        $this->form_fields = [
            'enabled' => ['title' => 'Увімкнено', 'type' => 'checkbox', 'label' => 'Приймати оплату WayForPay', 'default' => 'yes'],
            'title' => ['title' => 'Назва', 'type' => 'text', 'default' => 'Карткою онлайн, WayForPay'],
            'description' => ['title' => 'Опис', 'type' => 'textarea', 'default' => 'Після підтвердження відкриється захищена сторінка оплати.'],
        ];
        $this->init_settings();
        $this->title = $this->get_option('title');
        $this->description = $this->get_option('description');
        add_action('woocommerce_update_options_payment_gateways_' . $this->id, [$this, 'process_admin_options']);
        add_action('woocommerce_receipt_' . $this->id, [$this, 'receipt']);
    }

    public function is_available(): bool
    {
        return $this->account !== '' && getenv('WAYFORPAY_SECRET') && get_woocommerce_currency() === 'UAH' && parent::is_available();
    }

    /** @return array{result: string, redirect: string} */
    public function process_payment($order_id): array
    {
        return ['result' => 'success', 'redirect' => wc_get_order($order_id)->get_checkout_payment_url(true)];
    }

    /** The order-pay page: a signed form that sends the customer to WayForPay. */
    public function receipt(int $id): void
    {
        $order = wc_get_order($id);
        $fields = $this->request($order);
        $order->update_meta_data(self::REFERENCE, $fields['orderReference']);
        $order->save();
        printf('<form method="post" action="%s" accept-charset="utf-8" id="wayforpay">', esc_url(self::PAY_URL));
        foreach ($fields as $name => $value) {
            foreach ((array) $value as $one) {
                printf('<input type="hidden" name="%s" value="%s">', esc_attr($name . (is_array($value) ? '[]' : '')), esc_attr((string) $one));
            }
        }
        echo '<p>Зараз відкриється сторінка оплати WayForPay.</p><button class="button alt" type="submit">Перейти до оплати</button></form>';
        wp_print_inline_script_tag('document.getElementById("wayforpay").submit()');
    }

    /** @return array<string,scalar|list<scalar>> */
    public function request(WC_Order $order): array
    {
        $amount = wc_format_decimal($order->get_total(), 2);
        $fields = [
            'merchantAccount' => $this->account, 'merchantDomainName' => (string) wp_parse_url(home_url(), PHP_URL_HOST),
            // A new reference for every attempt: WayForPay refuses to take the same one twice.
            'orderReference' => $order->get_id() . '-' . bin2hex(random_bytes(4)), 'orderDate' => $order->get_date_created()->getTimestamp(),
            'amount' => $amount, 'currency' => $order->get_currency(),
            'productName' => ['Замовлення ' . $order->get_order_number()], 'productCount' => [1], 'productPrice' => [$amount],
        ];
        $fields['merchantSignature'] = $this->signature->sign(array_merge(...array_map(static fn (mixed $v): array => (array) $v, array_values($fields))));

        return $fields + [
            'merchantTransactionSecureType' => 'AUTO', 'language' => 'UA',
            'clientFirstName' => $order->get_billing_first_name(), 'clientLastName' => $order->get_billing_last_name(),
            'clientEmail' => $order->get_billing_email(), 'clientPhone' => $order->get_billing_phone(),
            'returnUrl' => WC()->api_request_url(self::ID), 'serviceUrl' => WC()->api_request_url(self::ID),
        ];
    }

    /** One address for both replies: JSON from the WayForPay server and the form the customer's browser brings back. */
    public function reply(): never
    {
        $json = json_decode((string) file_get_contents('php://input'), true);
        // phpcs:ignore WordPress.Security.NonceVerification -- the reply is protected by the signature
        $data = is_array($json) ? $json : wp_unslash($_POST);
        $order = $this->accept($data);
        if (!is_array($json)) {
            wp_safe_redirect($order ? $this->get_return_url($order) : wc_get_checkout_url());
            exit;
        }
        if (!$order) {
            wp_send_json(['error' => 'invalid reply'], 400);
        }
        $time = time();
        wp_send_json(['orderReference' => $data['orderReference'], 'status' => 'accept', 'time' => $time, 'signature' => $this->signature->sign([$data['orderReference'], 'accept', $time])]);
    }

    /**
     * Applies a reply to the order. Returns null when it cannot be trusted.
     *
     * @param array<string,mixed> $data
     */
    public function accept(array $data): ?WC_Order
    {
        if (!$this->signature->matches($data) || $data['merchantAccount'] !== $this->account) {
            return null;
        }
        $reference = (string) $data['orderReference'];
        $order = wc_get_order((int) $reference);
        if (!$order instanceof WC_Order || $order->get_payment_method() !== self::ID || !hash_equals((string) $order->get_meta(self::REFERENCE), $reference)) {
            return null;
        }
        if ($order->is_paid()) {
            return $order; // the second reply about the same payment
        }
        $status = (string) $data['transactionStatus'];
        if ($status === 'Approved') {
            $same = (int) round((float) $data['amount'] * 100) === (int) round((float) $order->get_total() * 100) && $data['currency'] === $order->get_currency();
            if ($same) {
                $order->payment_complete($reference);
                $order->add_order_note('WayForPay: оплату отримано, картка ' . sanitize_text_field((string) ($data['cardPan'] ?? '')));
            } else {
                $order->update_status('on-hold', 'WayForPay: сума або валюта не збігається із замовленням. Перевірте платіж у кабінеті.');
            }
        } elseif (in_array($status, ['Declined', 'Expired'], true) && !$order->has_status('failed')) {
            $order->update_status('failed', 'WayForPay: оплату відхилено. ' . sanitize_text_field((string) ($data['reason'] ?? '')));
        }

        return $order;
    }
}
