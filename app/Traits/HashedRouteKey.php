<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Model;

trait HashedRouteKey
{
    /**
     * Genera un identificador opaco, determinístico y autenticado con HMAC-SHA256 para las URLs.
     */
    public function getRouteKey(): mixed
    {
        $id = $this->getKey();
        if (! is_int($id) && ! ctype_digit((string) $id)) {
            return $id;
        }

        return self::encodeRouteId((int) $id);
    }

    /**
     * Resuelve el modelo desde la URL rechazando IDs numéricos planos o hashes manipulados.
     */
    public function resolveRouteBinding($value, $field = null): ?Model
    {
        if ($field !== null) {
            return parent::resolveRouteBinding($value, $field);
        }

        $id = self::decodeRouteId((string) $value);
        if ($id === null) {
            return null;
        }

        return $this->where($this->getRouteKeyName(), $id)->first();
    }

    public static function encodeRouteId(int $id): string
    {
        $secret = self::routeSigningSecret();
        $packed = pack('J', $id);
        $mask = substr(hash_hmac('sha256', 'mask:'.static::class, $secret, true), 0, 8);
        $obfuscated = $packed ^ $mask;
        $mac = substr(hash_hmac('sha256', static::class.':'.$id, $secret, true), 0, 8);

        return rtrim(strtr(base64_encode($obfuscated.$mac), '+/', '-_'), '=');
    }

    public static function decodeRouteId(string $token): ?int
    {
        if ($token === '' || preg_match('/^[A-Za-z0-9_-]{22}$/', $token) !== 1) {
            return null;
        }

        $decoded = base64_decode(strtr($token, '-_', '+/'), true);
        if ($decoded === false || strlen($decoded) !== 16) {
            return null;
        }

        $obfuscated = substr($decoded, 0, 8);
        $mac = substr($decoded, 8, 8);

        $secret = self::routeSigningSecret();
        $mask = substr(hash_hmac('sha256', 'mask:'.static::class, $secret, true), 0, 8);
        $packed = $obfuscated ^ $mask;

        $unpacked = unpack('J', $packed);
        if (! is_array($unpacked) || ! isset($unpacked[1])) {
            return null;
        }

        $id = (int) $unpacked[1];
        if ($id <= 0) {
            return null;
        }

        $expectedMac = substr(hash_hmac('sha256', static::class.':'.$id, $secret, true), 0, 8);
        if (! hash_equals($expectedMac, $mac)) {
            return null;
        }

        return $id;
    }

    private static function routeSigningSecret(): string
    {
        $key = (string) config('app.key', '');
        if (str_starts_with($key, 'base64:')) {
            $raw = base64_decode(substr($key, 7), true);
            if ($raw !== false && $raw !== '') {
                return $raw;
            }
        }

        return $key !== '' ? $key : __FILE__;
    }
}
