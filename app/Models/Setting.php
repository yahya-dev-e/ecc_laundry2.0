<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Throwable;

/**
 * Paramètres applicatifs clé/valeur.
 *
 * Utilisé notamment par l'interrupteur d'arrêt global des réservations
 * (clé « bookings_closed ») actionné depuis le panneau d'administration.
 *
 * La table « settings » est créée automatiquement à la première utilisation :
 * ce projet est déployé par simple « git pull » puis vidage des caches, sans
 * `php artisan migrate`, et l'interrupteur ne doit donc dépendre d'aucune
 * commande. La migration dédiée reste présente pour les installations neuves
 * (Docker/CI) et ne fait rien si la table existe déjà.
 */
class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    /** Résultat de la vérification de schéma, une seule fois par requête. */
    private static ?bool $tableReady = null;

    /**
     * Garantit la présence de la table « settings ».
     */
    private static function ensureTable(): bool
    {
        if (self::$tableReady !== null) {
            return self::$tableReady;
        }

        try {
            if (! Schema::hasTable('settings')) {
                Schema::create('settings', static function (Blueprint $table): void {
                    $table->id();
                    $table->string('key', 191)->unique();
                    $table->text('value')->nullable();
                    $table->timestamps();
                });
            }

            return self::$tableReady = true;
        } catch (Throwable $e) {
            // Deux créations simultanées, droits DDL manquants, base coupée…
            // Si la table existe malgré l'erreur (autre requête l'a créée),
            // on continue normalement.
            try {
                $exists = Schema::hasTable('settings');
            } catch (Throwable) {
                $exists = false;
            }

            self::logWarning('table settings indisponible : '.$e->getMessage());

            return self::$tableReady = $exists;
        }
    }

    private static function logWarning(string $message): void
    {
        try {
            Log::warning('[settings] '.$message);
        } catch (Throwable) {
            // Journalisation indisponible : on garde le site en vie.
        }
    }

    /**
     * Lecture d'un paramètre. Ne casse jamais le site : en cas de problème de
     * base, la valeur par défaut est renvoyée (et l'arrêt reste donc inactif).
     */
    public static function value(string $key, $default = null)
    {
        if (! self::ensureTable()) {
            return $default;
        }

        try {
            $setting = static::query()->where('key', $key)->first();
        } catch (Throwable $e) {
            self::logWarning('lecture impossible de « '.$key.' » : '.$e->getMessage());

            return $default;
        }

        return $setting ? $setting->value : $default;
    }

    /**
     * Écriture d'un paramètre. Échoue bruyamment plutôt que de faire croire à
     * l'administrateur que l'interrupteur a été actionné.
     */
    public static function put(string $key, ?string $value): void
    {
        if (! self::ensureTable()) {
            throw new RuntimeException("Impossible d'enregistrer le paramètre « {$key} » : table settings indisponible.");
        }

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
