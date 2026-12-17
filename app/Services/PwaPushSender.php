<?php
namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Free browser Web Push sender (RFC 8030 + RFC 8291 aes128gcm + RFC 8292
 * VAPID), pure PHP/OpenSSL so no composer package or paid service is needed.
 *
 * Keys live only in the server .env (VAPID_PUBLIC_KEY / VAPID_PRIVATE_KEY,
 * base64url). Generate them on the server with `php artisan pwa:vapid-setup`;
 * the private key is never printed or sent anywhere.
 */
class PwaPushSender
{
    public static function configured(): bool
    {
        return !empty(config('pwa.vapid_public_key'))
            && !empty(config('pwa.vapid_private_key'));
    }

    /** @return array{public:string,private:string} base64url VAPID key pair */
    public static function generateKeys(): array
    {
        $key = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        if (!$key) throw new \RuntimeException('OpenSSL EC key generation failed');
        $d = openssl_pkey_get_details($key)['ec'];
        $pub = "\x04".str_pad($d['x'], 32, "\0", STR_PAD_LEFT).str_pad($d['y'], 32, "\0", STR_PAD_LEFT);
        return ['public' => self::b64u($pub),
                'private' => self::b64u(str_pad($d['d'], 32, "\0", STR_PAD_LEFT))];
    }

    /**
     * Send one alert to every stored subscription (or only $userIds).
     * Dead subscriptions (404/410 from the push service) are pruned.
     * @return array{sent:int,pruned:int,failed:int,total:int}
     */
    public static function sendToAll(string $title, string $body, string $url = '/mock-tests', ?array $userIds = null): array
    {
        $out = ['sent' => 0, 'pruned' => 0, 'failed' => 0, 'total' => 0];
        if (!self::configured() || !Schema::hasTable('pwa_push_subscriptions')) return $out;
        $q = DB::table('pwa_push_subscriptions');
        if ($userIds !== null) $q->whereIn('user_id', $userIds);
        $payload = json_encode(['title' => $title, 'body' => $body, 'url' => $url]);
        foreach ($q->get() as $sub) {
            $out['total']++;
            try {
                $status = self::sendOne($sub->endpoint, $sub->p256dh, $sub->auth_key, $payload);
            } catch (\Throwable $e) {
                $status = 0;
            }
            if ($status >= 200 && $status < 300) $out['sent']++;
            elseif ($status === 404 || $status === 410) {
                DB::table('pwa_push_subscriptions')->where('id', $sub->id)->delete();
                $out['pruned']++;
            } else $out['failed']++;
        }
        return $out;
    }

    public static function subscriptionCount(): int
    {
        return Schema::hasTable('pwa_push_subscriptions')
            ? DB::table('pwa_push_subscriptions')->count() : 0;
    }

    /** POST one encrypted push; returns the push service HTTP status. */
    private static function sendOne(string $endpoint, ?string $p256dh, ?string $auth, string $payload): int
    {
        if (!$p256dh || !$auth) return 0;
        $uaPub = self::b64uDecode($p256dh);
        $authSecret = self::b64uDecode($auth);
        if (strlen($uaPub) !== 65 || $uaPub[0] !== "\x04") return 0;

        // Ephemeral ECDH key pair + shared secret with the subscriber.
        $eph = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        $ed = openssl_pkey_get_details($eph)['ec'];
        $asPub = "\x04".str_pad($ed['x'], 32, "\0", STR_PAD_LEFT).str_pad($ed['y'], 32, "\0", STR_PAD_LEFT);
        $shared = openssl_pkey_derive(self::publicKeyFromPoint($uaPub), $eph, 32);
        if ($shared === false) return 0;

        // RFC 8291 key derivation.
        $ikm = hash_hkdf('sha256', $shared, 32, "WebPush: info\0".$uaPub.$asPub, $authSecret);
        $salt = random_bytes(16);
        $cek = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\0", $salt);
        $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\0", $salt);
        $tag = '';
        $cipher = openssl_encrypt($payload."\x02", 'aes-128-gcm', $cek,
            OPENSSL_RAW_DATA, $nonce, $tag, '', 16);
        if ($cipher === false) return 0;
        $body = $salt.pack('N', 4096).chr(65).$asPub.$cipher.$tag;

        $origin = parse_url($endpoint, PHP_URL_SCHEME).'://'.parse_url($endpoint, PHP_URL_HOST);
        $jwt = self::vapidJwt($origin);
        $ctx = stream_context_create(['http' => [
            'method' => 'POST',
            'header' => implode("\r\n", [
                'Authorization: vapid t='.$jwt.', k='.config('pwa.vapid_public_key'),
                'Content-Encoding: aes128gcm',
                'Content-Type: application/octet-stream',
                'Content-Length: '.strlen($body),
                'TTL: 86400',
                'Urgency: high',
            ]),
            'content' => $body,
            'ignore_errors' => true,
            'timeout' => 15,
        ]]);
        $resp = @file_get_contents($endpoint, false, $ctx);
        if ($resp === false || empty($http_response_header[0])) return 0;
        return preg_match('/\s(\d{3})\s/', $http_response_header[0], $m) ? (int) $m[1] : 0;
    }

    private static function vapidJwt(string $audience): string
    {
        $head = self::b64u(json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
        $claims = self::b64u(json_encode([
            'aud' => $audience,
            'exp' => time() + 12 * 3600,
            'sub' => config('pwa.vapid_subject', 'mailto:support@simplifyconnect.in'),
        ]));
        $input = $head.'.'.$claims;
        $priv = self::privateKeyFromScalar(
            self::b64uDecode(config('pwa.vapid_private_key')),
            self::b64uDecode(config('pwa.vapid_public_key')));
        if (!openssl_sign($input, $der, $priv, OPENSSL_ALGO_SHA256)) {
            throw new \RuntimeException('VAPID signing failed');
        }
        return $input.'.'.self::b64u(self::derToRaw($der));
    }

    // ---- key material helpers (DER built by hand; no extensions needed) ----

    private static function privateKeyFromScalar(string $d, string $pubPoint)
    {
        // ECPrivateKey ::= SEQ { 1, OCTET d, [0] OID prime256v1, [1] BIT pub }
        $ec = self::derSeq(
            self::derInt(1).self::derOctet($d)
            ."\xa0".self::derLen(strlen(self::oidCurve())).self::oidCurve()
            ."\xa1".self::derLen(strlen(self::derBit($pubPoint))).self::derBit($pubPoint));
        // PKCS#8 ::= SEQ { 0, SEQ { OID ecPublicKey, OID prime256v1 }, OCTET ec }
        $pkcs8 = self::derSeq(self::derInt(0)
            .self::derSeq(self::oidEc().self::oidCurve()).self::derOctet($ec));
        $pem = "-----BEGIN PRIVATE KEY-----\n".chunk_split(base64_encode($pkcs8), 64, "\n")."-----END PRIVATE KEY-----\n";
        $key = openssl_pkey_get_private($pem);
        if (!$key) throw new \RuntimeException('VAPID private key is not valid');
        return $key;
    }

    private static function publicKeyFromPoint(string $point)
    {
        $spki = self::derSeq(self::derSeq(self::oidEc().self::oidCurve()).self::derBit($point));
        $pem = "-----BEGIN PUBLIC KEY-----\n".chunk_split(base64_encode($spki), 64, "\n")."-----END PUBLIC KEY-----\n";
        $key = openssl_pkey_get_public($pem);
        if (!$key) throw new \RuntimeException('Subscriber public key is not valid');
        return $key;
    }

    private static function oidEc(): string { return "\x06\x07\x2a\x86\x48\xce\x3d\x02\x01"; }       // 1.2.840.10045.2.1
    private static function oidCurve(): string { return "\x06\x08\x2a\x86\x48\xce\x3d\x03\x01\x07"; } // 1.2.840.10045.3.1.7
    private static function derLen(int $n): string
    {
        if ($n < 128) return chr($n);
        $b = ltrim(pack('N', $n), "\0");
        return chr(0x80 | strlen($b)).$b;
    }
    private static function derSeq(string $c): string { return "\x30".self::derLen(strlen($c)).$c; }
    private static function derOctet(string $c): string { return "\x04".self::derLen(strlen($c)).$c; }
    private static function derBit(string $c): string { return "\x03".self::derLen(strlen($c) + 1)."\0".$c; }
    private static function derInt(int $n): string { return "\x02\x01".chr($n); }

    /** ECDSA DER signature -> raw r||s (64 bytes) for JWS ES256. */
    private static function derToRaw(string $der): string
    {
        $off = 2;
        if (ord($der[1]) & 0x80) $off += ord($der[1]) & 0x7f;
        $read = function () use ($der, &$off) {
            $len = ord($der[$off + 1]);
            $val = substr($der, $off + 2, $len);
            $off += 2 + $len;
            return str_pad(ltrim($val, "\0"), 32, "\0", STR_PAD_LEFT);
        };
        return $read().$read();
    }

    private static function b64u(string $bin): string
    {
        return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
    }
    private static function b64uDecode(string $s): string
    {
        return base64_decode(strtr($s, '-_', '+/').str_repeat('=', (4 - strlen($s) % 4) % 4)) ?: '';
    }
}
