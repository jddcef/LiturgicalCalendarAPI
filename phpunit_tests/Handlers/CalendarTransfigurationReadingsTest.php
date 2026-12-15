<?php

declare(strict_types=1);

namespace LiturgicalCalendar\Tests\Handlers;

use LiturgicalCalendar\Api\Enum\LitLocale;
use LiturgicalCalendar\Api\Handlers\CalendarHandler;
use LiturgicalCalendar\Api\Http\Enum\ReturnTypeParam;
use LiturgicalCalendar\Api\Models\Calendar\LiturgicalEventCollection;
use LiturgicalCalendar\Api\Models\Lectionary\ReadingsGeneralRoman;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The Gospel of the Transfiguration (6 August) follows the Sunday cycle: Matthew in Year A,
 * Mark in Year B, Luke in Year C. The English sanctorale stores it as by-cycle readings, which
 * the calendar must resolve to the cycle in force. 6 August is a Thursday in 2026 and a Friday
 * in 2027, when the festive readings are reduced to ferial ones, and a Sunday in 2028.
 */
final class CalendarTransfigurationReadingsTest extends AbstractHandlerTestCase
{
    /** @var array<string,mixed> */
    private array $savedServer = [];

    protected function setUp(): void
    {
        parent::setUp();
        // Router::isLocalhost() bypasses the engine cache, which hashes source data but not PHP (see CLAUDE.md).
        $this->savedServer      = $_SERVER;
        $_SERVER['SERVER_NAME'] = 'localhost';
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->savedServer;
        parent::tearDown();
    }

    /**
     * @return array<string,array{int,string,bool}>
     */
    public static function transfigurationYears(): array
    {
        return [
            'Year A, Thursday' => [2026, 'Matthew 17:1-9', false],
            'Year B, Friday'   => [2027, 'Mark 9:2-10', false],
            'Year C, Sunday'   => [2028, 'Luke 9:28b-36', true],
        ];
    }

    #[DataProvider('transfigurationYears')]
    public function testTheTransfigurationGospelFollowsTheSundayCycle(int $year, string $gospel, bool $isSunday): void
    {
        // The lectionary is a process-wide static; install an English one so this assertion
        // does not depend on whichever locale an earlier test left behind.
        $previous                              = isset(LiturgicalEventCollection::$lectionary) ? LiturgicalEventCollection::$lectionary : null;
        LiturgicalEventCollection::$lectionary = new ReadingsGeneralRoman('en');
        try {
            $readings = $this->transfigurationReadings($year);
        } finally {
            // A static property cannot be unset; when none was installed before, rebuild one the
            // way LiturgicalEventCollection's lazy initialisation does.
            LiturgicalEventCollection::$lectionary = $previous ?? new ReadingsGeneralRoman(LitLocale::$PRIMARY_LANGUAGE);
        }

        self::assertSame($gospel, $readings['gospel'] ?? null);
        self::assertSame('Matthew 17:5', $readings['gospel_acclamation'] ?? null);
        if ($isSunday) {
            self::assertSame('Daniel 7:9-10, 13-14', $readings['first_reading'] ?? null);
            self::assertSame('2 Peter 1:16-19', $readings['second_reading'] ?? null);
        } else {
            // On a weekday the second reading becomes an alternative first reading.
            self::assertSame('Daniel 7:9-10, 13-14|2 Peter 1:16-19', $readings['first_reading'] ?? null);
            self::assertArrayNotHasKey('second_reading', $readings);
        }
    }

    /**
     * @return array<string,mixed>
     */
    private function transfigurationReadings(int $year): array
    {
        $handler = new CalendarHandler([(string) $year]);
        $handler->setAllowedReturnTypes([
            ReturnTypeParam::JSON,
            ReturnTypeParam::YAML,
            ReturnTypeParam::XML,
            ReturnTypeParam::ICS,
        ]);
        $response = $handler->handle(
            $this->requestFor('GET', "/calendar/{$year}", ['Accept' => 'application/json', 'Accept-Language' => 'en'])
        );
        self::assertSame(200, $response->getStatusCode());

        $decoded = $this->decodeJsonBody($response);
        self::assertIsArray($decoded['litcal'] ?? null);
        foreach ($decoded['litcal'] as $event) {
            if (is_array($event) && ( $event['event_key'] ?? null ) === 'Transfiguration') {
                self::assertIsArray($event['readings'] ?? null);
                /** @var array<string,mixed> $readings */
                $readings = $event['readings'];
                return $readings;
            }
        }
        self::fail("No Transfiguration in the {$year} calendar.");
    }
}
