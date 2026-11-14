<?php

namespace Exactum\Efac\Pdf;

/**
 * Paleta de un diseno de PDF a partir de un solo color base (el del diseno
 * o el que elija el equipo): tonos claros para fondos de seccion, oscuros
 * para texto de acento y el color de texto legible sobre el color base.
 */
class DtePdfTheme
{
    public readonly string $primary;

    public function __construct(?string $primary, string $fallback)
    {
        $this->primary = self::isValid($primary) ? strtolower($primary) : $fallback;
    }

    public static function isValid(?string $hex): bool
    {
        return is_string($hex) && preg_match('/^#[0-9a-fA-F]{6}$/', $hex) === 1;
    }

    /** Mezcla con blanco: 0 = color base, 1 = blanco. */
    public function tint(float $amount): string
    {
        return $this->mix([255, 255, 255], $amount);
    }

    /** Mezcla con negro: 0 = color base, 1 = negro. */
    public function shade(float $amount): string
    {
        return $this->mix([0, 0, 0], $amount);
    }

    /** Texto legible sobre el color base (blanco o casi negro). */
    public function onPrimary(): string
    {
        return $this->luminance($this->rgb()) > 0.55 ? '#111111' : '#ffffff';
    }

    /** Texto legible sobre tint($amount). */
    public function onTint(float $amount): string
    {
        $hex = $this->tint($amount);

        return $this->luminance(array_map('hexdec', str_split(substr($hex, 1), 2))) > 0.55 ? '#111111' : '#ffffff';
    }

    /** Texto de acento sobre fondo blanco: el base, oscurecido si es muy claro. */
    public function accent(): string
    {
        $luminance = $this->luminance($this->rgb());

        return $luminance > 0.45 ? $this->shade(min(0.75, ($luminance - 0.3) * 1.2)) : $this->primary;
    }

    private function rgb(): array
    {
        return array_map('hexdec', str_split(substr($this->primary, 1), 2));
    }

    private function mix(array $with, float $amount): string
    {
        $amount = max(0, min(1, $amount));
        $rgb = $this->rgb();

        return sprintf('#%02x%02x%02x', ...array_map(
            fn ($channel, $target) => (int) round($channel + ($target - $channel) * $amount),
            $rgb,
            $with,
        ));
    }

    private function luminance(array $rgb): float
    {
        [$r, $g, $b] = array_map(fn ($c) => $c / 255, $rgb);

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    }
}
