<?php

namespace App\Experimental\Benchmark;

/**
 * PRNG determinista (LCG 32-bit) independiente de la versión de PHP.
 * Opera con enteros dentro del rango con signo de 64 bits de PHP
 * y garantiza reproducibilidad byte-idéntica con la misma seed (D002).
 */
class SeededRandom
{
    private const MASK = 0x7FFFFFFF;
    private const A = 1103515245;
    private const C = 12345;

    private int $state;

    public function __construct(int $seed)
    {
        // Mezcla inicial para evitar seeds pequeñas correlacionadas.
        $s = $seed & self::MASK;
        $s = ($s * self::A + self::C) & self::MASK;
        $s = ($s * self::A + self::C) & self::MASK;
        $this->state = $s;
    }

    public function next(): int
    {
        $this->state = ($this->state * self::A + self::C) & self::MASK;

        return $this->state;
    }

    public function between(float $min, float $max): float
    {
        if ($min === $max) {
            return $min;
        }

        $unit = $this->next() / self::MASK;

        return $min + ($max - $min) * $unit;
    }

    public function intBetween(int $min, int $max): int
    {
        if ($min === $max) {
            return $min;
        }

        return $min + ($this->next() % ($max - $min + 1));
    }
}
