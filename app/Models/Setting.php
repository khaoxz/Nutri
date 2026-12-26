<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Configuración del consultorio almacenada como pares clave/valor.
 *
 * @property string $key
 * @property string|null $value
 */
class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    /**
     * @var list<string>
     */
    protected $fillable = ['key', 'value'];

    /**
     * @var array<string, string|null>
     */
    protected static ?array $cache = null;

    public static function value(string $key, ?string $default = null): ?string
    {
        $settings = self::cached();

        return array_key_exists($key, $settings) && $settings[$key] !== null && $settings[$key] !== ''
            ? $settings[$key]
            : $default;
    }

    public static function store(string $key, ?string $value): void
    {
        self::query()->updateOrCreate(['key' => $key], ['value' => $value]);

        self::flushCache();
    }

    /**
     * @return array<string, string|null>
     */
    public static function cached(): array
    {
        if (self::$cache === null) {
            self::$cache = self::query()->pluck('value', 'key')->all();
        }

        return self::$cache;
    }

    public static function flushCache(): void
    {
        self::$cache = null;
    }
}
