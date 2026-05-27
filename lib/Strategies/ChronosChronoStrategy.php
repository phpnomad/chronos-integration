<?php

namespace PHPNomad\Chronos\Integration\Strategies;

use Cake\Chronos\Chronos;
use DateInterval;
use DateTimeImmutable;
use IntlDateFormatter;
use InvalidArgumentException;
use RuntimeException;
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

/**
 * Single Chronos-backed concrete that implements every chrono interface
 * Chronos can natively fulfill.
 *
 * Does NOT implement HasTimezone or HasLocale — Chronos does not own
 * the platform's timezone or locale. Both are injected via constructor
 * from whichever integration provides them (e.g. WordPress integration)
 * and consumed by now(), formatLocalized(), and relative().
 *
 * Format string syntax differs by method:
 * - format(): PHP date() syntax (native DateTimeImmutable::format).
 * - formatLocalized(): ICU pattern syntax via IntlDateFormatter.
 *   See https://unicode-org.github.io/icu/userguide/format_parse/datetime/.
 *
 * Chronos 3.x ships an English-only diffForHumans translator, so
 * relative() output does NOT honor the injected locale. Consumers
 * needing locale-aware relative-time strings should pair with
 * phpnomad/wordpress-integration (which uses WordPress's translation
 * pipeline) or phpnomad/carbon-integration (Carbon ships 281 locales).
 */
class ChronosChronoStrategy implements
    ClockStrategy,
    CanCheckIfPast,
    CanCheckIfFuture,
    CanCheckIfWeekend,
    CanCheckIfWeekday,
    CanCheckSameDay,
    CanCheckSameMonth,
    CanCheckSameYear,
    CanCheckBetween,
    CanApplyModifier,
    CanAddInterval,
    CanSubtractInterval,
    CanGetStartOfDay,
    CanGetEndOfDay,
    CanGetStartOfMonth,
    CanGetEndOfMonth,
    CanGetStartOfYear,
    CanGetEndOfYear,
    CanGetDifference,
    CanGetDifferenceInDays,
    CanGetDifferenceInHours,
    CanGetDifferenceInMinutes,
    CanGetDifferenceInSeconds,
    CanParseDate,
    CanParseDateWithFormat,
    CanFormatDate,
    CanFormatLocalizedDate,
    CanFormatRelativeTime
{
    public function __construct(
        protected HasTimezone $timezone,
        protected HasLocale $locale
    ) {
    }

    public function now(): DateTimeImmutable
    {
        return Chronos::now($this->timezone->getTimezone());
    }

    public function isPast(DateTimeImmutable $instant): bool
    {
        return $instant < $this->now();
    }

    public function isFuture(DateTimeImmutable $instant): bool
    {
        return $instant > $this->now();
    }

    public function isWeekend(DateTimeImmutable $instant): bool
    {
        return (new Chronos($instant))->isWeekend();
    }

    public function isWeekday(DateTimeImmutable $instant): bool
    {
        return (new Chronos($instant))->isWeekday();
    }

    public function isSameDay(DateTimeImmutable $a, DateTimeImmutable $b): bool
    {
        return (new Chronos($a))->isSameDay($b);
    }

    public function isSameMonth(DateTimeImmutable $a, DateTimeImmutable $b): bool
    {
        return (new Chronos($a))->isSameMonth($b);
    }

    public function isSameYear(DateTimeImmutable $a, DateTimeImmutable $b): bool
    {
        return (new Chronos($a))->isSameYear($b);
    }

    /**
     * Inclusive on both bounds, matching Chronos's between() default.
     */
    public function isBetween(
        DateTimeImmutable $instant,
        DateTimeImmutable $start,
        DateTimeImmutable $end
    ): bool {
        return (new Chronos($instant))->between($start, $end, true);
    }

    public function apply(DateTimeImmutable $instant, string $modifier): DateTimeImmutable
    {
        $result = $instant->modify($modifier);
        if ($result === false) {
            throw new InvalidArgumentException("Invalid modifier: '$modifier'");
        }
        return $result;
    }

    public function add(DateTimeImmutable $instant, DateInterval $interval): DateTimeImmutable
    {
        return $instant->add($interval);
    }

    public function subtract(DateTimeImmutable $instant, DateInterval $interval): DateTimeImmutable
    {
        return $instant->sub($interval);
    }

    public function startOfDay(DateTimeImmutable $instant): DateTimeImmutable
    {
        return (new Chronos($instant))->startOfDay();
    }

    public function endOfDay(DateTimeImmutable $instant): DateTimeImmutable
    {
        return (new Chronos($instant))->endOfDay();
    }

    public function startOfMonth(DateTimeImmutable $instant): DateTimeImmutable
    {
        return (new Chronos($instant))->startOfMonth();
    }

    public function endOfMonth(DateTimeImmutable $instant): DateTimeImmutable
    {
        return (new Chronos($instant))->endOfMonth();
    }

    public function startOfYear(DateTimeImmutable $instant): DateTimeImmutable
    {
        return (new Chronos($instant))->startOfYear();
    }

    public function endOfYear(DateTimeImmutable $instant): DateTimeImmutable
    {
        return (new Chronos($instant))->endOfYear();
    }

    public function diff(DateTimeImmutable $a, DateTimeImmutable $b): DateInterval
    {
        return $a->diff($b);
    }

    public function diffInDays(DateTimeImmutable $a, DateTimeImmutable $b): int
    {
        return (int) (new Chronos($a))->diffInDays($b, false);
    }

    public function diffInHours(DateTimeImmutable $a, DateTimeImmutable $b): int
    {
        return (int) (new Chronos($a))->diffInHours($b, false);
    }

    public function diffInMinutes(DateTimeImmutable $a, DateTimeImmutable $b): int
    {
        return (int) (new Chronos($a))->diffInMinutes($b, false);
    }

    public function diffInSeconds(DateTimeImmutable $a, DateTimeImmutable $b): int
    {
        return (int) (new Chronos($a))->diffInSeconds($b, false);
    }

    public function parse(string $expression): DateTimeImmutable
    {
        return Chronos::parse($expression, $this->timezone->getTimezone());
    }

    public function parseFormat(string $expression, string $format): DateTimeImmutable
    {
        $result = Chronos::createFromFormat($format, $expression, $this->timezone->getTimezone());
        if ($result === false) {
            throw new InvalidArgumentException("Cannot parse '$expression' against format '$format'");
        }
        return $result;
    }

    public function format(DateTimeImmutable $instant, string $format): string
    {
        return $instant->format($format);
    }

    public function formatLocalized(DateTimeImmutable $instant, string $format): string
    {
        $formatter = new IntlDateFormatter(
            $this->locale->getLocale(),
            IntlDateFormatter::FULL,
            IntlDateFormatter::FULL,
            $instant->getTimezone(),
            IntlDateFormatter::GREGORIAN,
            $format
        );

        $result = $formatter->format($instant);
        if ($result === false) {
            throw new RuntimeException(
                'Localized format failed: ' . intl_get_error_message()
            );
        }

        return $result;
    }

    /**
     * Chronos 3.x's diffForHumans is English-only. The injected locale
     * is intentionally ignored here.
     */
    public function relative(DateTimeImmutable $instant): string
    {
        return (new Chronos($instant))->diffForHumans();
    }
}
