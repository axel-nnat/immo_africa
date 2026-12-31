<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Réglage du site modifiable par l'équipe, sans passer par l'hébergeur.
 *
 * @property string $key
 * @property string|null $value
 */
class SiteSetting extends Model
{
    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['key', 'value'];

    /** Réglages publics, affichés sur le site. */
    public const PUBLIC_KEYS = [
        'contact_whatsapp',
        'contact_phone',
        'contact_email',
        'facebook_url',
        'instagram_url',
        'tiktok_url',
    ];

    public static function get(string $key): ?string
    {
        $value = static::query()->whereKey($key)->value('value');

        return is_string($value) && $value !== '' ? $value : null;
    }

    public static function put(string $key, ?string $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value === '' ? null : $value]);
    }

    /**
     * Réglages publics, avec le numéro de l'hébergeur en secours.
     *
     * @return array<string, string|null>
     */
    public static function publicValues(): array
    {
        $stored = static::query()->whereIn('key', self::PUBLIC_KEYS)->pluck('value', 'key');
        $values = [];
        foreach (self::PUBLIC_KEYS as $key) {
            $value = $stored->get($key);
            $values[$key] = is_string($value) && $value !== '' ? $value : null;
        }
        $fallback = config('immoafrica.contact_whatsapp');
        $values['contact_whatsapp'] ??= is_string($fallback) && $fallback !== '' ? $fallback : null;
        $values['contact_phone'] ??= $values['contact_whatsapp'];

        return $values;
    }
}
