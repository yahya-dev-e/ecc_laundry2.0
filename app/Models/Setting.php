<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Paramètres applicatifs clé/valeur.
 *
 * Utilisé notamment par l'interrupteur d'arrêt global des réservations
 * (clé « bookings_closed ») actionné depuis le panneau d'administration.
 */
class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    /**
     * Lecture d'un paramètre, tolérante à l'absence de la table (migration
     * non encore jouée) : on ne casse jamais le site pour un paramètre.
     */
    public static function value(string $key, $default = null)
    {
        try {
            $setting = static::query()->where('key', $key)->first();
        } catch (Throwable $e) {
            try {
                Log::warning('[settings] lecture impossible : '.$e->getMessage());
            } catch (Throwable) {
                // Journalisation indisponible : on garde le site en vie.
            }

            return $default;
        }

        return $setting ? $setting->value : $default;
    }

    public static function put(string $key, ?string $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }

    /**
     * Vrai lorsque l'administration a arrêté toutes les réservations.
     */
    public static function bookingsClosed(): bool
    {
        return static::value('bookings_closed', '0') === '1';
    }
}
