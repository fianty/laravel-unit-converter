<?php

namespace App\Services;

use InvalidArgumentException;

class UnitConverterService
{
    /**
     * Daftar kategori konversi yang didukung sebagai satu sumber kebenaran.
     */
    public const CATEGORIES = [
        'length',
        'weight',
        'temperature',
    ];

    /**
     * Tabel faktor konversi panjang relatif terhadap satuan dasar Meter (m).
     *
     * @var array<string, float>
     */
    private const LENGTH_UNITS = [
        'mm'     => 0.001,
        'cm'     => 0.01,
        'm'      => 1.0,
        'km'     => 1000.0,
        'inch'   => 0.0254,
        'foot'   => 0.3048,
        'yard'   => 0.9144,
        'mile'   => 1609.344,
    ];

    /**
     * Tabel faktor konversi berat/massa relatif terhadap satuan dasar Kilogram (kg).
     *
     * @var array<string, float>
     */
    private const WEIGHT_UNITS = [
        'mg'    => 0.000001,
        'g'     => 0.001,
        'kg'    => 1.0,
        'ounce' => 0.028349523125,
        'pound' => 0.45359237,
    ];

    /**
     * Daftar satuan suhu yang didukung.
     *
     * @var array<int, string>
     */
    private const TEMPERATURE_UNITS = [
        'celsius',
        'fahrenheit',
        'kelvin',
    ];

    /**
     * Menyediakan daftar struktur data kategori dan satuan secara terpusat.
     *
     * @return array<string, array<int, string>>
     */
    public function getSupportedCategories(): array
    {
        return [
            'length'      => array_keys(self::LENGTH_UNITS),
            'weight'      => array_keys(self::WEIGHT_UNITS),
            'temperature' => self::TEMPERATURE_UNITS,
        ];
    }

    /**
     * Entry point utama logika konversi.
     */
    public function convert(string $category, float $value, string $fromUnit, string $toUnit): float
    {
        $normalizedCategory = strtolower(trim($category));
        $normalizedFrom     = strtolower(trim($fromUnit));
        $normalizedTo       = strtolower(trim($toUnit));

        $this->validateUnits($normalizedCategory, $normalizedFrom, $normalizedTo);

        if ($normalizedFrom === $normalizedTo) {
            return $value;
        }

        return match ($normalizedCategory) {
            'length'      => $this->convertBaseUnit($value, $normalizedFrom, $normalizedTo, self::LENGTH_UNITS),
            'weight'      => $this->convertBaseUnit($value, $normalizedFrom, $normalizedTo, self::WEIGHT_UNITS),
            'temperature' => $this->convertTemperature($value, $normalizedFrom, $normalizedTo),
            default       => throw new InvalidArgumentException("Kategori '{$category}' tidak didukung."),
        };
    }

    /**
     * Konversi satuan berbasis rasio linear terhadap satuan dasar.
     *
     * @param array<string, float> $unitTable
     */
    private function convertBaseUnit(float $value, string $fromUnit, string $toUnit, array $unitTable): float
    {
        $baseValue = $value * $unitTable[$fromUnit];

        return $baseValue / $unitTable[$toUnit];
    }

    /**
     * Konversi suhu dua tahap melalui Celsius (°C).
     */
    private function convertTemperature(float $value, string $fromUnit, string $toUnit): float
    {
        $celsius = match ($fromUnit) {
            'celsius'    => $value,
            'fahrenheit' => ($value - 32.0) * (5.0 / 9.0),
            'kelvin'     => $value - 273.15,
            default      => throw new InvalidArgumentException("Satuan asal '{$fromUnit}' tidak valid untuk kategori 'temperature'."),
        };

        return match ($toUnit) {
            'celsius'    => $celsius,
            'fahrenheit' => ($celsius * (9.0 / 5.0)) + 32.0,
            'kelvin'     => $celsius + 273.15,
            default      => throw new InvalidArgumentException("Satuan tujuan '{$toUnit}' tidak valid untuk kategori 'temperature'."),
        };
    }

    /**
     * Memvalidasi keberadaan kategori dan satuan asal/tujuan.
     */
    private function validateUnits(string $category, string $fromUnit, string $toUnit): void
    {
        $categories = $this->getSupportedCategories();

        if (!array_key_exists($category, $categories)) {
            throw new InvalidArgumentException("Kategori '{$category}' tidak valid.");
        }

        $validUnits = $categories[$category];

        if (!in_array($fromUnit, $validUnits, true)) {
            throw new InvalidArgumentException("Satuan asal '{$fromUnit}' tidak valid untuk kategori '{$category}'.");
        }

        if (!in_array($toUnit, $validUnits, true)) {
            throw new InvalidArgumentException("Satuan tujuan '{$toUnit}' tidak valid untuk kategori '{$category}'.");
        }
    }

    /**
     * Pembulatan desimal untuk pemformatan tampilan akhir.
     */
    public function formatResult(float $value, int $precision = 6): float
    {
        return round($value, $precision);
    }
}