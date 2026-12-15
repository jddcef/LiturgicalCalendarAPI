<?php

namespace LiturgicalCalendar\Api\Models\Lectionary;

/**
 * Sanctorale readings that change with the Sunday cycle (A, B, C).
 *
 * Example: the Transfiguration, whose Gospel is Matthew in Year A, Mark in Year B and Luke in Year C.
 * This is a SOURCE-DATA shape: the calendar resolves it to the readings of the cycle in force,
 * so output never carries it.
 *
 * @phpstan-import-type ReadingsFestiveArray from ReadingsMap
 */
final class ReadingsByCycle implements \JsonSerializable
{
    public readonly ReadingsFestive $year_a;
    public readonly ReadingsFestive $year_b;
    public readonly ReadingsFestive $year_c;

    public function __construct(ReadingsFestive $year_a, ReadingsFestive $year_b, ReadingsFestive $year_c)
    {
        $this->year_a = $year_a;
        $this->year_b = $year_b;
        $this->year_c = $year_c;
    }

    /**
     * @param array{year_a:ReadingsFestiveArray,year_b:ReadingsFestiveArray,year_c:ReadingsFestiveArray} $readings
     */
    public static function fromArray(array $readings): self
    {
        return new self(
            ReadingsFestive::fromArray($readings['year_a']),
            ReadingsFestive::fromArray($readings['year_b']),
            ReadingsFestive::fromArray($readings['year_c'])
        );
    }

    /**
     * Returns the readings for the given Sunday cycle.
     *
     * @param string $cycle 'A', 'B' or 'C'.
     * @throws \InvalidArgumentException If the cycle is not A, B or C.
     */
    public function forCycle(string $cycle): ReadingsFestive
    {
        return match ($cycle) {
            'A'     => $this->year_a,
            'B'     => $this->year_b,
            'C'     => $this->year_c,
            default => throw new \InvalidArgumentException("Invalid Sunday cycle: $cycle")
        };
    }

    /**
     * @return array{year_a:ReadingsFestiveArray,year_b:ReadingsFestiveArray,year_c:ReadingsFestiveArray}
     */
    public function jsonSerialize(): array
    {
        return [
            'year_a' => $this->year_a->jsonSerialize(),
            'year_b' => $this->year_b->jsonSerialize(),
            'year_c' => $this->year_c->jsonSerialize()
        ];
    }
}
