<?php

declare(strict_types=1);

namespace LiturgicalCalendar\Tests\Models\Lectionary;

use LiturgicalCalendar\Api\Models\Lectionary\ReadingsByCycle;
use LiturgicalCalendar\Api\Models\Lectionary\ReadingsMap;
use PHPUnit\Framework\TestCase;

final class ReadingsByCycleTest extends TestCase
{
    /**
     * @return array{first_reading:string,responsorial_psalm:string,second_reading:string,gospel_acclamation:string,gospel:string}
     */
    private static function festive(string $gospel): array
    {
        return [
            'first_reading'      => 'Daniel 7:9-10, 13-14',
            'responsorial_psalm' => 'Psalm 97:1-2, 5-6, 9',
            'second_reading'     => '2 Peter 1:16-19',
            'gospel_acclamation' => 'Matthew 17:5',
            'gospel'             => $gospel,
        ];
    }

    public function testAMapEntryKeyedByYearIsReadAsByCycleReadings(): void
    {
        $map = new ReadingsMap();
        $map->addFromArray([
            'Transfiguration' => [
                'year_a' => self::festive('Matthew 17:1-9'),
                'year_b' => self::festive('Mark 9:2-10'),
                'year_c' => self::festive('Luke 9:28b-36'),
            ],
        ]);

        $readings = $map->getReadings('Transfiguration');
        self::assertInstanceOf(ReadingsByCycle::class, $readings);
        self::assertSame('Matthew 17:1-9', $readings->forCycle('A')->gospel);
        self::assertSame('Mark 9:2-10', $readings->forCycle('B')->gospel);
        self::assertSame('Luke 9:28b-36', $readings->forCycle('C')->gospel);
    }

    public function testAnUnknownCycleIsRejected(): void
    {
        $readings = ReadingsByCycle::fromArray([
            'year_a' => self::festive('Matthew 17:1-9'),
            'year_b' => self::festive('Mark 9:2-10'),
            'year_c' => self::festive('Luke 9:28b-36'),
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $readings->forCycle('I');
    }
}
