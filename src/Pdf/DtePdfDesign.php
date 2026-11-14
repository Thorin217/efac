<?php

namespace Exactum\Efac\Pdf;

/**
 * Disenos de PDF disponibles para los DTE. "Clasico" (las plantillas
 * originales por tipo de documento: pdfs.standar_template, etc.) no esta
 * aqui: es lo que se usa cuando no hay un diseno elegido.
 */
enum DtePdfDesign: string
{
    case Ejecutivo = 'ejecutivo';
    case Moderno = 'moderno';
    case Compacto = 'compacto';

    public function label(): string
    {
        return match ($this) {
            self::Ejecutivo => 'Ejecutivo',
            self::Moderno => 'Moderno',
            self::Compacto => 'Compacto',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Ejecutivo => 'Formal y ordenado: recuadro de identificación del documento, secciones con borde fino y tipografía sobria.',
            self::Moderno => 'Encabezado con franja de color, tarjetas para emisor y receptor y el total destacado.',
            self::Compacto => 'Minimalista en blanco y negro, letra pequeña y tablas densas: ideal para muchos ítems e impresoras láser.',
        };
    }

    public function view(): string
    {
        return 'efac::pdfs.designs.' . $this->value;
    }
}
