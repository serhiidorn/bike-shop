<?php

namespace Velo\WayForPay;

/** HMAC-MD5 over the values joined with ";", as the WayForPay protocol requires. */
final readonly class Signature
{
    private const array REPLY = ['merchantAccount', 'orderReference', 'amount', 'currency', 'authCode', 'cardPan', 'transactionStatus', 'reasonCode'];

    public function __construct(#[\SensitiveParameter] private string $secret)
    {
    }

    /** @param list<scalar> $values */
    public function sign(array $values): string
    {
        return hash_hmac('md5', implode(';', $values), $this->secret);
    }

    /** @param array<string,mixed> $reply */
    public function matches(array $reply): bool
    {
        $values = array_map(static fn (string $key): string => is_scalar($reply[$key] ?? '') ? (string) ($reply[$key] ?? '') : '', self::REPLY);

        return $this->secret !== '' && is_string($reply['merchantSignature'] ?? null) && hash_equals($this->sign($values), $reply['merchantSignature']);
    }
}
