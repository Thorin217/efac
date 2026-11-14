<?php

namespace Exactum\Efac;

class Efac
{
    public static $countryModel = 'App\\Models\\Country';

    public static $productServiceModel = 'App\\Models\\Product';

    public static $productServicesTable = 'product_services';

    public static $measurementUnitTable = 'measurement_units';

    public static $userModel = 'App\\Models\\User';

    public static $userTable = 'users';

    public static function useUserModel(string $model)
    {
        static::$userModel = $model;

        return new static;
    }

    public static function useUserTable(string $table)
    {
        static::$userTable = $table;

        return new static;
    }

    public static function useMeasurementUnitTable(string $table)
    {
        static::$measurementUnitTable = $table;

        return new static;
    }

    public static function useProductServiceTable(string $table)
    {
        static::$productServicesTable = $table;

        return new static;
    }

    public static function useProductServiceModel(string $model)
    {
        static::$productServiceModel = $model;

        return new static;
    }

    /**
     * Resuelve el diseno de PDF (Pdf\DtePdfDesign) de un emisor. Recibe el
     * NIT del emisor y el JSON del DTE; devuelve un DtePdfDesign, su valor
     * ('ejecutivo', 'moderno', 'compacto') o null para la plantilla clasica.
     */
    protected static ?\Closure $pdfDesignResolver = null;

    public static function resolvePdfDesignUsing(?callable $resolver)
    {
        static::$pdfDesignResolver = $resolver ? \Closure::fromCallable($resolver) : null;

        return new static;
    }

    public static function pdfDesignFor(?string $nitEmitter, ?object $dte = null): ?\Exactum\Efac\Pdf\DtePdfDesign
    {
        if (!static::$pdfDesignResolver || !$nitEmitter) {
            return null;
        }

        $design = (static::$pdfDesignResolver)($nitEmitter, $dte);

        return $design instanceof \Exactum\Efac\Pdf\DtePdfDesign
            ? $design
            : \Exactum\Efac\Pdf\DtePdfDesign::tryFrom((string) $design);
    }

    protected static ?\Closure $pdfColorResolver = null;

    /**
     * Color base del PDF por emisor: fn (string $nitEmitter, ?object $dte): ?string
     * (hex "#rrggbb"; null = el color propio del diseno).
     */
    public static function resolvePdfColorUsing(?callable $resolver)
    {
        static::$pdfColorResolver = $resolver ? \Closure::fromCallable($resolver) : null;
    }

    public static function pdfColorFor(?string $nitEmitter, ?object $dte = null): ?string
    {
        if (!static::$pdfColorResolver || !$nitEmitter) {
            return null;
        }

        $color = (static::$pdfColorResolver)($nitEmitter, $dte);

        return \Exactum\Efac\Pdf\DtePdfTheme::isValid($color) ? $color : null;
    }

    public static function measurementUnitTable()
    {
        return static::$measurementUnitTable;
    }

    public static function productServiceModel()
    {
        return static::$productServiceModel;
    }

    public static function newProductServiceModel()
    {
        $model = static::productServiceModel();

        return new $model;
    }
}