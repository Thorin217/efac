<?php

namespace Exactum\Efac\Pdf;

/**
 * Disenos de PDF disponibles para los DTE. Todos muestran el contenido que
 * pide el Manual Funcional de Hacienda por tipo de documento (ver
 * DtePdfViewModel); solo cambia la presentacion.
 */
enum DtePdfDesign: string
{
    case Clasico = 'clasico';
    case Ejecutivo = 'ejecutivo';
    case Moderno = 'moderno';
    case Compacto = 'compacto';

    public static function default(): self
    {
        return self::Clasico;
    }

    public function label(): string
    {
        return match ($this) {
            self::Clasico => 'Clásico',
            self::Ejecutivo => 'Ejecutivo',
            self::Moderno => 'Moderno',
            self::Compacto => 'Compacto',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Clasico => 'El formato de siempre: título centrado y secciones con encabezado azul.',
            self::Ejecutivo => 'Formal y ordenado: recuadro de identificación del documento, secciones con borde fino y tipografía sobria.',
            self::Moderno => 'Encabezado con franja de color, secciones en bloques suaves y el total destacado.',
            self::Compacto => 'Minimalista en blanco y negro, letra pequeña y tablas densas: ideal para muchos ítems e impresoras láser.',
        };
    }

    /** Color base propio del diseno (el equipo puede cambiarlo). */
    public function defaultColor(): string
    {
        return match ($this) {
            self::Clasico => '#8eaacc',
            self::Ejecutivo => '#1f3a5f',
            self::Moderno => '#0f766e',
            self::Compacto => '#000000',
        };
    }

    public function view(): string
    {
        return 'efac::pdfs.designs.' . $this->value;
    }

    public function pageNumberFont(): string
    {
        return $this === self::Compacto ? 'DejaVu Sans' : 'Helvetica';
    }

    /** Margen derecho de la pagina en el diseno (pt), para alinear el numero. */
    public function pageNumberMarginRight(): float
    {
        return match ($this) {
            self::Compacto => 19.5,
            self::Clasico => 22.5,
            default => 24,
        };
    }
}
