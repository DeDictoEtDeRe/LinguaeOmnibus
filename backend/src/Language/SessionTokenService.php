<?php
declare(strict_types=1);

namespace LinguaeOmnibus\Language;

use RuntimeException;

/**
 * Stateless HMAC token:  id.exp.hmac
 *   id   = member row id
 *   exp  = unix expiry timestamp
 *   hmac = hex_hmac_sha256(secret, id . exp)
 */
final class SessionTokenService
{
    private const TTL_SECONDS = 60 * 60 * 24;  // 24 h

    public function __construct(private readonly string $secret)
    {
        if (strlen($secret) < 16) {
            throw new RuntimeException('Session token secret must be at least 16 characters.');
        }
    }

    public function issue(int $memberId): string
    {
        $exp = time() + self::TTL_SECONDS;
        $hmac = $this->hmac($memberId, $exp);
        return sprintf('%d.%d.%s', $memberId, $exp, $hmac);
    }

    /**
     * Returns the member id if the token is valid, otherwise null.
     */
    public function verify(string $token): ?int
    {
        $parts = explode('.', $token, 3);
        if (count($parts) !== 3) {
            return null;
        }
        [$memberIdStr, $expStr, $hmac] = $parts;
        if (!is_numeric($memberIdStr) || !is_numeric($expStr)) {
            return null;
        }
        $memberId = (int) $memberIdStr;
        $exp = (int) $expStr;
        if ($exp < time()) {
            return null;
        }
        $expected = $this->hmac($memberId, $exp);
        if (!hash_equals($expected, $hmac)) {
            return null;
        }
        return $memberId;
    }

    private function hmac(int $memberId, int $exp): string
    {
        return hash_hmac('sha256', "{$memberId}.{$exp}", $this->secret);
    }
}
