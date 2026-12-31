<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use LogicException;

class BusinessCalendar
{
    public function add(CarbonImmutable $start, int $minutes): CarbonImmutable
    {
        $days = config('sla.calculation.weekdays');
        $open = config('sla.calculation.opens');
        $close = config('sla.calculation.closes');
        $format = '/^(?:[01]\d|2[0-3]):[0-5]\d$/D';

        if ($minutes <= 0 || ! is_array($days) || ! $days
            || array_diff($days, range(1, 7)) || ! preg_match($format, $open)
            || ! preg_match($format, $close) || $open >= $close) {
            throw new LogicException('Check the SLA calendar and target duration.');
        }

        $cursor = $start->setTimezone(config('sla.timezone'));
        $closures = DB::table('sla_holidays')
            ->whereBetween('closed_on', [$cursor->toDateString(), $cursor->addDays(729)->toDateString()])
            ->pluck('closed_on')->flip();
        $remaining = $minutes * 60;

        for ($i = 0; $i < 730; $i++) {
            if (in_array($cursor->dayOfWeekIso, $days, true) && ! $closures->has($cursor->toDateString())) {
                $from = $cursor->setTimeFromTimeString($open);
                $until = $cursor->setTimeFromTimeString($close);
                $cursor = $cursor->max($from);
                $available = max(0, $until->getTimestamp() - $cursor->getTimestamp());

                if ($remaining <= $available) {
                    return $cursor->addSeconds($remaining)->setTimezone($start->getTimezone());
                }
                $remaining -= $available;
            }
            $cursor = $cursor->addDay()->startOfDay();
        }
        throw new LogicException('SLA calendar has insufficient open hours within 730 days.');
    }
}
