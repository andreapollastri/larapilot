<?php

declare(strict_types=1);

namespace Larapilot\Support\WebAuthn;

/**
 * The public key of a passkey, as the authenticator gave it (COSE,
 * RFC 9053), and the check of a signature made with its private half.
 *
 * Three algorithms, the ones browsers offer and authenticators use:
 *   -7    ES256  — ECDSA on P-256 with SHA-256 (nearly every passkey)
 *   -257  RS256  — RSASSA-PKCS1-v1_5 with SHA-256 (Windows Hello)
 *   -8    EdDSA  — Ed25519 (some security keys), through libsodium
 */
final class CoseKey
{
    public const ES256 = -7;

    public const RS256 = -257;

    public const EDDSA = -8;

    private const KTY_OKP = 1;

    private const KTY_EC2 = 2;

    private const KTY_RSA = 3;

    private function __construct(
        public readonly int $algorithm,
        private readonly string $pem,
        private readonly string $ed25519,
    ) {}

    /**
     * The algorithms this relying party accepts, in the order it prefers
     * them — `pubKeyCredParams` of a registration.
     *
     * @return list<int>
     */
    public static function supported(): array
    {
        $algorithms = [self::ES256];

        if (function_exists('sodium_crypto_sign_verify_detached')) {
            $algorithms[] = self::EDDSA;
        }

        $algorithms[] = self::RS256;

        return $algorithms;
    }

    /**
     * @throws WebAuthnException when the key is not one of the supported kinds
     */
    public static function fromCbor(string $cbor): self
    {
        $map = Cbor::decode($cbor);

        if (! is_array($map)) {
            throw new WebAuthnException('The credential public key is not a COSE map.');
        }

        return self::fromMap($map);
    }

    /**
     * @param  array<int|string, mixed>  $map
     *
     * @throws WebAuthnException
     */
    public static function fromMap(array $map): self
    {
        $kty = $map[1] ?? null;
        $alg = $map[3] ?? null;

        if (! is_int($kty) || ! is_int($alg)) {
            throw new WebAuthnException('The credential public key has no key type or algorithm.');
        }

        if (! in_array($alg, self::supported(), true)) {
            throw new WebAuthnException("COSE algorithm {$alg} is not supported.");
        }

        return match (true) {
            $kty === self::KTY_EC2 && $alg === self::ES256 => self::ec2($map),
            $kty === self::KTY_RSA && $alg === self::RS256 => self::rsa($map),
            $kty === self::KTY_OKP && $alg === self::EDDSA => self::okp($map),
            default => throw new WebAuthnException("COSE key type {$kty} does not go with algorithm {$alg}."),
        };
    }

    /**
     * Whether `$signature` is a signature of `$data` by this key.
     */
    public function verify(string $data, string $signature): bool
    {
        if ($this->algorithm === self::EDDSA) {
            return strlen($signature) === SODIUM_CRYPTO_SIGN_BYTES
                && sodium_crypto_sign_verify_detached($signature, $data, $this->ed25519);
        }

        $key = openssl_pkey_get_public($this->pem);

        if ($key === false) {
            return false;
        }

        return openssl_verify($data, $signature, $key, OPENSSL_ALGO_SHA256) === 1;
    }

    /**
     * @param  array<int|string, mixed>  $map
     *
     * @throws WebAuthnException
     */
    private static function ec2(array $map): self
    {
        $crv = $map[-1] ?? null;
        $x = $map[-2] ?? null;
        $y = $map[-3] ?? null;

        if ($crv !== 1 || ! is_string($x) || ! is_string($y) || strlen($x) !== 32 || strlen($y) !== 32) {
            throw new WebAuthnException('Only P-256 EC2 keys are supported.');
        }

        // SubjectPublicKeyInfo: id-ecPublicKey, prime256v1, the uncompressed point.
        $der = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200').chr(4).$x.$y;

        return new self(self::ES256, self::pem($der), '');
    }

    /**
     * @param  array<int|string, mixed>  $map
     *
     * @throws WebAuthnException
     */
    private static function rsa(array $map): self
    {
        $n = $map[-1] ?? null;
        $e = $map[-2] ?? null;

        if (! is_string($n) || ! is_string($e) || strlen($n) < 256 || $e === '') {
            throw new WebAuthnException('The RSA key is malformed or shorter than 2048 bits.');
        }

        $rsaKey = self::derSequence(self::derInteger($n).self::derInteger($e));
        $algorithm = self::derSequence(hex2bin('06092a864886f70d010101').hex2bin('0500'));
        $der = self::derSequence($algorithm.chr(0x03).self::derLength(strlen($rsaKey) + 1).chr(0).$rsaKey);

        return new self(self::RS256, self::pem($der), '');
    }

    /**
     * @param  array<int|string, mixed>  $map
     *
     * @throws WebAuthnException
     */
    private static function okp(array $map): self
    {
        $crv = $map[-1] ?? null;
        $x = $map[-2] ?? null;

        if ($crv !== 6 || ! is_string($x) || strlen($x) !== 32) {
            throw new WebAuthnException('Only Ed25519 OKP keys are supported.');
        }

        return new self(self::EDDSA, '', $x);
    }

    private static function pem(string $der): string
    {
        return "-----BEGIN PUBLIC KEY-----\n".chunk_split(base64_encode($der), 64, "\n")."-----END PUBLIC KEY-----\n";
    }

    private static function derSequence(string $content): string
    {
        return chr(0x30).self::derLength(strlen($content)).$content;
    }

    private static function derInteger(string $bytes): string
    {
        $bytes = ltrim($bytes, "\0");

        if ($bytes === '' || (ord($bytes[0]) & 0x80) !== 0) {
            $bytes = "\0".$bytes;
        }

        return chr(0x02).self::derLength(strlen($bytes)).$bytes;
    }

    private static function derLength(int $length): string
    {
        if ($length < 0x80) {
            return chr($length);
        }

        $bytes = ltrim(pack('N', $length), "\0");

        return chr(0x80 | strlen($bytes)).$bytes;
    }
}
