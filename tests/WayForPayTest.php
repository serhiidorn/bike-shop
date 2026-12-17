<?php

use Velo\WayForPay\Gateway;
use Velo\WayForPay\Signature;

final class WayForPayTest extends ShopTestCase
{
    private Gateway $gateway;
    private WC_Order $paid;
    private string $reference;

    protected function setUp(): void
    {
        parent::setUp();
        $this->gateway = new Gateway();
        $this->add(['saddle' => 'black']);
        $this->paid = $this->order(Gateway::ID);
        $this->paid->set_payment_method(Gateway::ID);
        $this->paid->save();
        ob_start();
        $this->gateway->receipt($this->paid->get_id());
        $html = (string) ob_get_clean();
        self::assertSame(1, preg_match('/name="orderReference" value="([^"]+)"/', $html, $m));
        $this->reference = $m[1];
    }

    /** @param array<string,mixed> $change @return array<string,mixed> */
    private function reply(array $change = [], string $secret = 'secret'): array
    {
        $data = $change + ['merchantAccount' => 'shop_test', 'orderReference' => $this->reference, 'amount' => 38900, 'currency' => 'UAH', 'authCode' => '1', 'cardPan' => '41****1111', 'transactionStatus' => 'Approved', 'reasonCode' => 1100];
        $keys = ['merchantAccount', 'orderReference', 'amount', 'currency', 'authCode', 'cardPan', 'transactionStatus', 'reasonCode'];

        return $data + ['merchantSignature' => (new Signature($secret))->sign(array_map(static fn (string $k): string => (string) $data[$k], $keys))];
    }

    private function orderStatus(): string
    {
        return wc_get_order($this->paid->get_id())->get_status();
    }

    public function testSignatureOfTheRequestMatchesTheProtocol(): void
    {
        // Counted separately: echo -n "a;b;1" | openssl dgst -md5 -hmac secret
        self::assertSame(hash_hmac('md5', 'a;b;1', 'secret'), (new Signature('secret'))->sign(['a', 'b', 1]));
        $fields = $this->gateway->request($this->paid);
        $line = implode(';', ['shop_test', 'test.local', $fields['orderReference'], $fields['orderDate'], '38900.00', 'UAH', $fields['productName'][0], 1, '38900.00']);
        self::assertSame(hash_hmac('md5', $line, 'secret'), $fields['merchantSignature']);
    }

    public function testApprovedReplyPaysTheOrderOnce(): void
    {
        self::assertNotNull($this->gateway->accept($this->reply()));
        self::assertSame('processing', $this->orderStatus());
        self::assertSame(2, $this->stock());
        $notes = count(wc_get_order_notes(['order_id' => $this->paid->get_id()]));
        self::assertNotNull($this->gateway->accept($this->reply()));
        self::assertCount($notes, wc_get_order_notes(['order_id' => $this->paid->get_id()]));
        self::assertSame(2, $this->stock());
    }

    public function testForgedRepliesChangeNothing(): void
    {
        $changed = $this->reply();
        $changed['amount'] = 1;
        foreach ([$this->reply([], 'other'), $changed, $this->reply(['orderReference' => $this->paid->get_id() . '-00000000']), $this->reply(['merchantAccount' => 'other']), [], ['merchantSignature' => ['x']]] as $data) {
            self::assertNull($this->gateway->accept($data));
        }
        self::assertSame('pending', $this->orderStatus());
    }

    public function testWrongAmountIsLeftForTheManager(): void
    {
        $this->gateway->accept($this->reply(['amount' => 1]));
        self::assertSame('on-hold', $this->orderStatus());
    }

    public function testDeclinedPaymentCanBeRepeated(): void
    {
        $this->gateway->accept($this->reply(['transactionStatus' => 'Declined']));
        self::assertSame('failed', $this->orderStatus());
        $this->gateway->accept($this->reply());
        self::assertSame('processing', $this->orderStatus());
    }

    public function testEmptySecretNeverMatches(): void
    {
        self::assertFalse((new Signature(''))->matches($this->reply([], '')));
    }
}
