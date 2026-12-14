<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['key', 'value'])]
class Setting extends Model
{
    public const BOOKING_WINDOW_MODE_KEY = 'booking_window_mode';
    public const SECRETARY_WA_KEY = 'secretariat_wa';
    public const MODE_MIN_14 = 'min_14';
    public const MODE_MAX_14 = 'max_14';

    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    public static function getValue(string $key, ?string $default = null): ?string
    {
        return static::query()->where('key', $key)->value('value') ?? $default;
    }

    public static function setValue(string $key, ?string $value): void
    {
        static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value]
        );
    }

    public static function bookingWindowMode(): string
    {
        $mode = static::getValue(self::BOOKING_WINDOW_MODE_KEY, self::MODE_MIN_14);

        return in_array($mode, [self::MODE_MIN_14, self::MODE_MAX_14], true)
            ? $mode
            : self::MODE_MIN_14;
    }

    public static function secretariatWa(): string
    {
        return static::getValue(self::SECRETARY_WA_KEY, '081234567891') ?? '081234567891';
    }

    public static function secretariatWhatsappUrl(): ?string
    {
        $digits = preg_replace('/[^0-9]/', '', self::secretariatWa());
        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        }

        $text = 'Shalom Sekretariat Paroki Santa Maria Annuntiata Sidoarjo, saya membutuhkan bantuan untuk reset password akun pemesanan ruangan.';

        return 'https://wa.me/' . $digits . '?text=' . rawurlencode($text);
    }
}
