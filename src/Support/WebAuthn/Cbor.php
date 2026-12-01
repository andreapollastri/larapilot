<?php

declare(strict_types=1);

namespace Larapilot\Support\WebAuthn;

/**
 * The part of CBOR (RFC 8949) that WebAuthn speaks: unsigned and negative
 * integers, byte and text strings, arrays, maps, tags, and the simple
 * values. Definite lengths only — authenticators never send the
 * indefinite ones in what a relying party reads — and no floats beyond
 * skipping them.
 *
 * Byte strings and text strings both come back as PHP strings: the caller
 * knows which field holds which. `decodeFirst()` also says where the item
 * ended, because the public key of a new credential is followed in the
 * authenticator data by whatever extensions it carries.
 */
final class Cbor
{
    private const MAX_DEPTH = 16;

    private const MAX_ITEMS = 4096;

    /**
     * Decode one item that is the whole input.
     *
     * @throws WebAuthnException when the input is not one well-formed item
     */
    public static function decode(string $data): mixed
    {
        $offset = 0;
        $value = self::read($data, $offset, 0);

        if ($offset !== strlen($data)) {
            throw new WebAuthnException('Unexpected bytes after the CBOR item.');
        }

        return $value;
    }

    /**
     * Decode the first item of the input, and where it ended.
     *
     * @return array{0: mixed, 1: int}
     *
     * @throws WebAuthnException
     */
    public static function decodeFirst(string $data, int $offset = 0): array
    {
        $value = self::read($data, $offset, 0);

        return [$value, $offset];
    }

    /**
     * Encode a value: ints, strings (as text unless wrapped by `bytes()`),
     * lists, and maps. Used to build test vectors and nothing on the wire.
     */
    public static function encode(mixed $value): string
    {
        if ($value instanceof CborBytes) {
            return self::head(2, strlen($value->bytes)).$value->bytes;
        }

        if (is_int($value)) {
            return $value >= 0 ? self::head(0, $value) : self::head(1, -1 - $value);
        }

        if (is_bool($value)) {
            return chr($value ? 0xF5 : 0xF4);
        }

        if ($value === null) {
            return chr(0xF6);
        }

        if (is_string($value)) {
            return self::head(3, strlen($value)).$value;
        }

        if (is_array($value)) {
            if (array_is_list($value)) {
                $out = self::head(4, count($value));

                foreach ($value as $item) {
                    $out .= self::encode($item);
                }

                return $out;
            }

            $out = self::head(5, count($value));

            foreach ($value as $key => $item) {
                $out .= self::encode($key).self::encode($item);
            }

            return $out;
        }

        throw new WebAuthnException('This value has no CBOR encoding here.');
    }

    public static function bytes(string $bytes): CborBytes
    {
        return new CborBytes($bytes);
    }

    private static function head(int $major, int $length): string
    {
        $major <<= 5;

        return match (true) {
            $length < 24 => chr($major | $length),
            $length < 0x100 => chr($major | 24).chr($length),
            $length < 0x10000 => chr($major | 25).pack('n', $length),
            $length < 0x100000000 => chr($major | 26).pack('N', $length),
            default => chr($major | 27).pack('J', $length),
        };
    }

    /**
     * @throws WebAuthnException
     */
    private static function read(string $data, int &$offset, int $depth): mixed
    {
        if ($depth > self::MAX_DEPTH) {
            throw new WebAuthnException('CBOR nested too deep.');
        }

        $initial = self::byte($data, $offset);
        $major = $initial >> 5;
        $info = $initial & 0x1F;

        if ($major === 7) {
            return match ($info) {
                20 => false,
                21 => true,
                22, 23 => null,
                25 => self::skip($data, $offset, 2),
                26 => self::skip($data, $offset, 4),
                27 => self::skip($data, $offset, 8),
                default => throw new WebAuthnException('Unsupported CBOR simple value.'),
            };
        }

        $length = self::argument($data, $offset, $info);

        switch ($major) {
            case 0:
                return $length;

            case 1:
                return -1 - $length;

            case 2:
            case 3:
                return self::take($data, $offset, $length);

            case 4:
                self::guardCount($length);
                $list = [];

                for ($i = 0; $i < $length; $i++) {
                    $list[] = self::read($data, $offset, $depth + 1);
                }

                return $list;

            case 5:
                self::guardCount($length);
                $map = [];

                for ($i = 0; $i < $length; $i++) {
                    $key = self::read($data, $offset, $depth + 1);

                    if (! is_int($key) && ! is_string($key)) {
                        throw new WebAuthnException('Unsupported CBOR map key.');
                    }

                    $map[$key] = self::read($data, $offset, $depth + 1);
                }

                return $map;

            case 6:
                // A tag: the item it tags is what counts here.
                return self::read($data, $offset, $depth + 1);
        }

        throw new WebAuthnException('Malformed CBOR.');
    }

    /**
     * @throws WebAuthnException
     */
    private static function argument(string $data, int &$offset, int $info): int
    {
        if ($info < 24) {
            return $info;
        }

        $value = match ($info) {
            24 => self::byte($data, $offset),
            25 => unpack('n', self::take($data, $offset, 2))[1],
            26 => unpack('N', self::take($data, $offset, 4))[1],
            27 => unpack('J', self::take($data, $offset, 8))[1],
            default => throw new WebAuthnException('Indefinite or reserved CBOR lengths are not supported.'),
        };

        if (! is_int($value) || $value < 0) {
            throw new WebAuthnException('CBOR length out of range.');
        }

        return $value;
    }

    /**
     * @throws WebAuthnException
     */
    private static function byte(string $data, int &$offset): int
    {
        if ($offset >= strlen($data)) {
            throw new WebAuthnException('CBOR ends too early.');
        }

        return ord($data[$offset++]);
    }

    /**
     * @throws WebAuthnException
     */
    private static function take(string $data, int &$offset, int $length): string
    {
        if ($length > strlen($data) - $offset) {
            throw new WebAuthnException('CBOR ends too early.');
        }

        $chunk = substr($data, $offset, $length);
        $offset += $length;

        return $chunk;
    }

    /**
     * @throws WebAuthnException
     */
    private static function skip(string $data, int &$offset, int $length): mixed
    {
        self::take($data, $offset, $length);

        return null;
    }

    /**
     * @throws WebAuthnException
     */
    private static function guardCount(int $count): void
    {
        if ($count > self::MAX_ITEMS) {
            throw new WebAuthnException('CBOR collection too large.');
        }
    }
}
