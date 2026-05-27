<?php

namespace PHPNomad\Chronos\Integration\Tests\Unit\Strategies;

use Cake\Chronos\Chronos;
use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use PHPNomad\Chrono\Interfaces\CanAddInterval;
use PHPNomad\Chrono\Interfaces\CanApplyModifier;
use PHPNomad\Chrono\Interfaces\CanCheckBetween;
use PHPNomad\Chrono\Interfaces\CanCheckIfFuture;
use PHPNomad\Chrono\Interfaces\CanCheckIfPast;
use PHPNomad\Chrono\Interfaces\CanCheckIfWeekday;
use PHPNomad\Chrono\Interfaces\CanCheckIfWeekend;
use PHPNomad\Chrono\Interfaces\CanCheckSameDay;
use PHPNomad\Chrono\Interfaces\CanCheckSameMonth;
use PHPNomad\Chrono\Interfaces\CanCheckSameYear;
use PHPNomad\Chrono\Interfaces\CanFormatDate;
use PHPNomad\Chrono\Interfaces\CanFormatLocalizedDate;
use PHPNomad\Chrono\Interfaces\CanFormatRelativeTime;
use PHPNomad\Chrono\Interfaces\CanGetDifference;
use PHPNomad\Chrono\Interfaces\CanGetDifferenceInDays;
use PHPNomad\Chrono\Interfaces\CanGetDifferenceInHours;
use PHPNomad\Chrono\Interfaces\CanGetDifferenceInMinutes;
use PHPNomad\Chrono\Interfaces\CanGetDifferenceInSeconds;
use PHPNomad\Chrono\Interfaces\CanGetEndOfDay;
use PHPNomad\Chrono\Interfaces\CanGetEndOfMonth;
use PHPNomad\Chrono\Interfaces\CanGetEndOfYear;
use PHPNomad\Chrono\Interfaces\CanGetStartOfDay;
use PHPNomad\Chrono\Interfaces\CanGetStartOfMonth;
use PHPNomad\Chrono\Interfaces\CanGetStartOfYear;
use PHPNomad\Chrono\Interfaces\CanParseDate;
use PHPNomad\Chrono\Interfaces\CanParseDateWithFormat;
use PHPNomad\Chrono\Interfaces\CanSubtractInterval;
use PHPNomad\Chrono\Interfaces\ClockStrategy;
use PHPNomad\Chrono\Interfaces\HasLocale;
use PHPNomad\Chrono\Interfaces\HasTimezone;
use PHPNomad\Chronos\Integration\Strategies\ChronosChronoStrategy;
use PHPUnit\Framework\TestCase;

final class ChronosChronoStrategyTest extends TestCase
{
    private function makeStrategy(
        string $timezone = 'UTC',
        string $locale = 'en_US'
    ): ChronosChronoStrategy {
        $tz = new class ($timezone) implements HasTimezone {
            public function __construct(private string $name)
            {
            }
            public function getTimezone(): DateTimeZone
            {
                return new DateTimeZone($this->name);
            }
        };

        $loc = new class ($locale) implements HasLocale {
            public function __construct(private string $value)
            {
            }
            public function getLocale(): string
            {
                return $this->value;
            }
        };

        return new ChronosChronoStrategy($tz, $loc);
    }

    protected function tearDown(): void
    {
        Chronos::setTestNow();
        parent::tearDown();
    }

    public function testImplementsEveryChronoInterfaceTheStrategyClaims(): void
    {
        $strategy = $this->makeStrategy();

        $contracts = [
            ClockStrategy::class,
            CanCheckIfPast::class,
            CanCheckIfFuture::class,
            CanCheckIfWeekend::class,
            CanCheckIfWeekday::class,
            CanCheckSameDay::class,
            CanCheckSameMonth::class,
            CanCheckSameYear::class,
            CanCheckBetween::class,
            CanApplyModifier::class,
            CanAddInterval::class,
            CanSubtractInterval::class,
            CanGetStartOfDay::class,
            CanGetEndOfDay::class,
            CanGetStartOfMonth::class,
            CanGetEndOfMonth::class,
            CanGetStartOfYear::class,
            CanGetEndOfYear::class,
            CanGetDifference::class,
            CanGetDifferenceInDays::class,
            CanGetDifferenceInHours::class,
            CanGetDifferenceInMinutes::class,
            CanGetDifferenceInSeconds::class,
            CanParseDate::class,
            CanParseDateWithFormat::class,
            CanFormatDate::class,
            CanFormatLocalizedDate::class,
            CanFormatRelativeTime::class,
        ];

        foreach ($contracts as $contract) {
            $this->assertInstanceOf($contract, $strategy, "ChronosChronoStrategy does not implement $contract");
        }
    }

    public function testDoesNotImplementHasTimezoneOrHasLocale(): void
    {
        $strategy = $this->makeStrategy();

        $this->assertNotInstanceOf(HasTimezone::class, $strategy);
        $this->assertNotInstanceOf(HasLocale::class, $strategy);
    }

    public function testNowReturnsDateTimeImmutable(): void
    {
        $this->assertInstanceOf(DateTimeImmutable::class, $this->makeStrategy()->now());
    }

    public function testNowHonorsChronosTestNow(): void
    {
        Chronos::setTestNow('2026-05-27 12:00:00');

        $now = $this->makeStrategy()->now();

        $this->assertSame('2026-05-27 12:00:00', $now->format('Y-m-d H:i:s'));
    }

    public function testNowUsesInjectedTimezoneFromHasTimezone(): void
    {
        $strategy = $this->makeStrategy('America/Chicago');

        $this->assertSame('America/Chicago', $strategy->now()->getTimezone()->getName());
    }

    public function testIsPastReturnsTrueForPastInstant(): void
    {
        Chronos::setTestNow('2026-05-27 12:00:00');

        $this->assertTrue($this->makeStrategy()->isPast(new DateTimeImmutable('2026-05-27 11:00:00')));
    }

    public function testIsPastReturnsFalseForFutureInstant(): void
    {
        Chronos::setTestNow('2026-05-27 12:00:00');

        $this->assertFalse($this->makeStrategy()->isPast(new DateTimeImmutable('2026-05-27 13:00:00')));
    }

    public function testIsFutureReturnsTrueForFutureInstant(): void
    {
        Chronos::setTestNow('2026-05-27 12:00:00');

        $this->assertTrue($this->makeStrategy()->isFuture(new DateTimeImmutable('2026-05-27 13:00:00')));
    }

    public function testIsFutureReturnsFalseForPastInstant(): void
    {
        Chronos::setTestNow('2026-05-27 12:00:00');

        $this->assertFalse($this->makeStrategy()->isFuture(new DateTimeImmutable('2026-05-27 11:00:00')));
    }

    public function testIsWeekendIdentifiesSaturday(): void
    {
        $this->assertTrue($this->makeStrategy()->isWeekend(new DateTimeImmutable('2026-05-30')));
    }

    public function testIsWeekendRejectsTuesday(): void
    {
        $this->assertFalse($this->makeStrategy()->isWeekend(new DateTimeImmutable('2026-05-26')));
    }

    public function testIsWeekdayIdentifiesTuesday(): void
    {
        $this->assertTrue($this->makeStrategy()->isWeekday(new DateTimeImmutable('2026-05-26')));
    }

    public function testIsWeekdayRejectsSunday(): void
    {
        $this->assertFalse($this->makeStrategy()->isWeekday(new DateTimeImmutable('2026-05-31')));
    }

    public function testIsSameDayDetectsMatch(): void
    {
        $a = new DateTimeImmutable('2026-05-27 08:00:00');
        $b = new DateTimeImmutable('2026-05-27 22:30:00');

        $this->assertTrue($this->makeStrategy()->isSameDay($a, $b));
    }

    public function testIsSameDayDetectsMismatch(): void
    {
        $a = new DateTimeImmutable('2026-05-27 23:59:00');
        $b = new DateTimeImmutable('2026-05-28 00:01:00');

        $this->assertFalse($this->makeStrategy()->isSameDay($a, $b));
    }

    public function testIsSameMonth(): void
    {
        $strategy = $this->makeStrategy();

        $this->assertTrue($strategy->isSameMonth(new DateTimeImmutable('2026-05-01'), new DateTimeImmutable('2026-05-31')));
        $this->assertFalse($strategy->isSameMonth(new DateTimeImmutable('2026-05-31'), new DateTimeImmutable('2026-06-01')));
    }

    public function testIsSameYear(): void
    {
        $strategy = $this->makeStrategy();

        $this->assertTrue($strategy->isSameYear(new DateTimeImmutable('2026-01-01'), new DateTimeImmutable('2026-12-31')));
        $this->assertFalse($strategy->isSameYear(new DateTimeImmutable('2026-12-31'), new DateTimeImmutable('2027-01-01')));
    }

    public function testIsBetweenIsInclusive(): void
    {
        $strategy = $this->makeStrategy();
        $start = new DateTimeImmutable('2026-05-01');
        $end = new DateTimeImmutable('2026-05-31');

        $this->assertTrue($strategy->isBetween(new DateTimeImmutable('2026-05-15'), $start, $end));
        $this->assertTrue($strategy->isBetween($start, $start, $end));
        $this->assertTrue($strategy->isBetween($end, $start, $end));
        $this->assertFalse($strategy->isBetween(new DateTimeImmutable('2026-06-01'), $start, $end));
    }

    public function testApplyModifier(): void
    {
        $strategy = $this->makeStrategy();
        $start = new DateTimeImmutable('2026-05-27 12:00:00');

        $this->assertSame('2026-05-28 12:00:00', $strategy->apply($start, '+1 day')->format('Y-m-d H:i:s'));
        $this->assertSame('2026-05-27 11:00:00', $strategy->apply($start, '-1 hour')->format('Y-m-d H:i:s'));
    }

    public function testAddInterval(): void
    {
        $strategy = $this->makeStrategy();
        $start = new DateTimeImmutable('2026-05-27 12:00:00');

        $result = $strategy->add($start, new DateInterval('P7D'));

        $this->assertSame('2026-06-03 12:00:00', $result->format('Y-m-d H:i:s'));
    }

    public function testSubtractInterval(): void
    {
        $strategy = $this->makeStrategy();
        $start = new DateTimeImmutable('2026-05-27 12:00:00');

        $result = $strategy->subtract($start, new DateInterval('P7D'));

        $this->assertSame('2026-05-20 12:00:00', $result->format('Y-m-d H:i:s'));
    }

    public function testStartOfDayAndEndOfDay(): void
    {
        $strategy = $this->makeStrategy();
        $instant = new DateTimeImmutable('2026-05-27 12:34:56');

        $this->assertSame('2026-05-27 00:00:00', $strategy->startOfDay($instant)->format('Y-m-d H:i:s'));
        $this->assertSame('2026-05-27 23:59:59', $strategy->endOfDay($instant)->format('Y-m-d H:i:s'));
    }

    public function testStartOfMonthAndEndOfMonth(): void
    {
        $strategy = $this->makeStrategy();
        $instant = new DateTimeImmutable('2026-02-15 12:34:56');

        $this->assertSame('2026-02-01 00:00:00', $strategy->startOfMonth($instant)->format('Y-m-d H:i:s'));
        $this->assertSame('2026-02-28 23:59:59', $strategy->endOfMonth($instant)->format('Y-m-d H:i:s'));
    }

    public function testStartOfYearAndEndOfYear(): void
    {
        $strategy = $this->makeStrategy();
        $instant = new DateTimeImmutable('2026-05-27 12:34:56');

        $this->assertSame('2026-01-01 00:00:00', $strategy->startOfYear($instant)->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-31 23:59:59', $strategy->endOfYear($instant)->format('Y-m-d H:i:s'));
    }

    public function testDiffReturnsDateInterval(): void
    {
        $strategy = $this->makeStrategy();
        $a = new DateTimeImmutable('2026-05-01');
        $b = new DateTimeImmutable('2026-05-08');

        $diff = $strategy->diff($a, $b);

        $this->assertInstanceOf(DateInterval::class, $diff);
        $this->assertSame(7, $diff->days);
    }

    public function testDiffInDaysIsSigned(): void
    {
        $strategy = $this->makeStrategy();
        $a = new DateTimeImmutable('2026-05-01');
        $b = new DateTimeImmutable('2026-05-08');

        $this->assertSame(7, $strategy->diffInDays($a, $b));
        $this->assertSame(-7, $strategy->diffInDays($b, $a));
    }

    public function testDiffInHours(): void
    {
        $strategy = $this->makeStrategy();
        $a = new DateTimeImmutable('2026-05-27 08:00:00');
        $b = new DateTimeImmutable('2026-05-27 14:00:00');

        $this->assertSame(6, $strategy->diffInHours($a, $b));
    }

    public function testDiffInMinutes(): void
    {
        $strategy = $this->makeStrategy();
        $a = new DateTimeImmutable('2026-05-27 12:00:00');
        $b = new DateTimeImmutable('2026-05-27 12:30:00');

        $this->assertSame(30, $strategy->diffInMinutes($a, $b));
    }

    public function testDiffInSeconds(): void
    {
        $strategy = $this->makeStrategy();
        $a = new DateTimeImmutable('2026-05-27 12:00:00');
        $b = new DateTimeImmutable('2026-05-27 12:00:45');

        $this->assertSame(45, $strategy->diffInSeconds($a, $b));
    }

    public function testParseFlexibleString(): void
    {
        $result = $this->makeStrategy()->parse('2026-05-27 12:00:00');

        $this->assertSame('2026-05-27 12:00:00', $result->format('Y-m-d H:i:s'));
    }

    public function testParseRelativeString(): void
    {
        Chronos::setTestNow('2026-05-27 12:00:00');

        $result = $this->makeStrategy()->parse('next monday');

        $this->assertSame('2026-06-01', $result->format('Y-m-d'));
    }

    public function testParseFormatStrict(): void
    {
        $result = $this->makeStrategy()->parseFormat('27/05/2026', 'd/m/Y');

        $this->assertSame('2026-05-27', $result->format('Y-m-d'));
    }

    public function testParseFormatThrowsOnBadInput(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->makeStrategy()->parseFormat('nonsense', 'd/m/Y');
    }

    public function testFormatDelegatesToNative(): void
    {
        $instant = new DateTimeImmutable('2026-05-27 12:00:00');

        $this->assertSame('27 May 2026', $this->makeStrategy()->format($instant, 'd M Y'));
    }

    public function testFormatLocalizedUsesInjectedLocale(): void
    {
        if (!extension_loaded('intl')) {
            $this->markTestSkipped('ext-intl is required for formatLocalized.');
        }

        $strategy = $this->makeStrategy('UTC', 'fr_FR');
        $instant = new DateTimeImmutable('2026-05-27');

        // ICU pattern "MMMM" is the full month name.
        $this->assertSame('mai', strtolower($strategy->formatLocalized($instant, 'MMMM')));
    }

    public function testFormatLocalizedHonorsEnglishLocale(): void
    {
        if (!extension_loaded('intl')) {
            $this->markTestSkipped('ext-intl is required for formatLocalized.');
        }

        $strategy = $this->makeStrategy('UTC', 'en_US');
        $instant = new DateTimeImmutable('2026-05-27');

        $this->assertSame('May', $strategy->formatLocalized($instant, 'MMMM'));
    }

    public function testRelativeForPastUsesAgoIdiom(): void
    {
        Chronos::setTestNow('2026-05-27 12:00:00');

        $result = $this->makeStrategy()->relative(new DateTimeImmutable('2026-05-27 11:00:00'));

        $this->assertStringContainsString('ago', $result);
    }

    public function testRelativeForFutureUsesFromNowIdiom(): void
    {
        Chronos::setTestNow('2026-05-27 12:00:00');

        $result = $this->makeStrategy()->relative(new DateTimeImmutable('2026-05-27 13:00:00'));

        $this->assertStringContainsString('from now', $result);
    }

    public function testRelativeIsEnglishOnly(): void
    {
        // Chronos 3.x's diffForHumans is English-only; the injected
        // French locale is ignored. This test documents that behavior.
        Chronos::setTestNow('2026-05-27 12:00:00');

        $result = $this->makeStrategy('UTC', 'fr_FR')->relative(new DateTimeImmutable('2026-05-27 11:00:00'));

        $this->assertStringContainsString('ago', $result);
        $this->assertStringNotContainsString('il y a', $result);
    }
}
