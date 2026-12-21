<?php

namespace Database\Seeders;

use App\Models\Barber;
use App\Models\BarberSchedule;
use App\Models\Branch;
use App\Models\BranchHour;
use App\Models\SchedulePeriod;
use Illuminate\Database\Seeder;

class ScheduleSeeder extends Seeder
{
    public function run(): void
    {
        $branches = Branch::query()->orderBy('sort_order')->get();
        $barbers = Barber::query()->orderBy('id')->get();

        // 1) Default (regular) period — immutable base schedule.
        $default = SchedulePeriod::query()->firstOrNew(['slug' => 'regular']);
        $default->name_ar = 'المواعيد الاعتيادية';
        $default->name_en = 'Regular Hours';
        $default->starts_on = null;
        $default->ends_on = null;
        $default->priority = 0;
        $default->is_default = true;
        $default->is_active = true;
        $default->save();

        $regular = [
            0 => ['10:00:00', '22:00:00'], // Sunday
            1 => ['10:00:00', '22:00:00'], // Monday
            2 => ['10:00:00', '22:00:00'], // Tuesday
            3 => ['10:00:00', '22:00:00'], // Wednesday
            4 => ['10:00:00', '22:00:00'], // Thursday
            5 => ['14:00:00', '22:00:00'], // Friday
            6 => ['10:00:00', '22:00:00'], // Saturday
        ];

        foreach ($branches as $branch) {
            foreach ($regular as $dow => [$open, $close]) {
                BranchHour::query()->updateOrCreate(
                    ['branch_id' => $branch->id, 'schedule_period_id' => $default->id, 'day_of_week' => $dow],
                    ['is_closed' => false, 'opens_at' => $open, 'closes_at' => $close, 'spans_next_day' => false]
                );
            }
        }

        foreach ($barbers as $barber) {
            foreach ($regular as $dow => [$open, $close]) {
                BarberSchedule::query()->updateOrCreate(
                    ['barber_id' => $barber->id, 'schedule_period_id' => $default->id, 'day_of_week' => $dow],
                    [
                        'is_day_off' => false,
                        'starts_at' => $open,
                        'ends_at' => $close,
                        'spans_next_day' => false,
                        'break_start' => '14:00:00',
                        'break_end' => '15:00:00',
                    ]
                );
            }
        }

        // 2) Ramadan 1448 demo period — every day 16:00–00:30 (overnight). Barbers inherit branch hours.
        $ramadan = SchedulePeriod::query()->firstOrNew(['slug' => 'ramadan-1448']);
        $ramadan->name_ar = 'رمضان ١٤٤٨ (تجريبي)';
        $ramadan->name_en = 'Ramadan 1448 (demo)';
        $ramadan->starts_on = '2027-02-08';
        $ramadan->ends_on = '2027-03-09';
        $ramadan->priority = 10;
        $ramadan->is_default = false;
        $ramadan->is_active = true;
        $ramadan->save();

        foreach ($branches as $branch) {
            for ($dow = 0; $dow < 7; $dow++) {
                BranchHour::query()->updateOrCreate(
                    ['branch_id' => $branch->id, 'schedule_period_id' => $ramadan->id, 'day_of_week' => $dow],
                    ['is_closed' => false, 'opens_at' => '16:00:00', 'closes_at' => '00:30:00', 'spans_next_day' => true]
                );
            }
        }

        // 3) Eid Al-Fitr 1448 demo period — every day 10:00–23:00. Barbers inherit branch hours.
        $eid = SchedulePeriod::query()->firstOrNew(['slug' => 'eid-al-fitr-1448']);
        $eid->name_ar = 'عيد الفطر ١٤٤٨ (تجريبي)';
        $eid->name_en = 'Eid Al-Fitr 1448 (demo)';
        $eid->starts_on = '2027-03-10';
        $eid->ends_on = '2027-03-13';
        $eid->priority = 20;
        $eid->is_default = false;
        $eid->is_active = true;
        $eid->save();

        foreach ($branches as $branch) {
            for ($dow = 0; $dow < 7; $dow++) {
                BranchHour::query()->updateOrCreate(
                    ['branch_id' => $branch->id, 'schedule_period_id' => $eid->id, 'day_of_week' => $dow],
                    ['is_closed' => false, 'opens_at' => '10:00:00', 'closes_at' => '23:00:00', 'spans_next_day' => false]
                );
            }
        }
    }
}
