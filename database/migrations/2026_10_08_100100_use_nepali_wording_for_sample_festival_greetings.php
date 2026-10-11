<?php

use App\Enums\FestivalTheme;
use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * The wording the sample greetings were seeded with: [Nepali greeting, English heading, start of the English message].
     */
    private const OLD = [
        'dashain' => ['विजया दशमीको हार्दिक शुभकामना', 'Happy Dashain', 'May this Dashain bring you'],
        'tihar' => ['शुभ दीपावली', 'Happy Tihar', 'May the festival of lights brighten'],
        'nepali-new-year' => ['नयाँ वर्षको हार्दिक शुभकामना', 'Happy Nepali New Year', 'Wishing you a year of growth'],
        'holi' => ['होलीको हार्दिक शुभकामना', 'Happy Holi', 'May your life be filled with colour'],
        'teej' => ['हरितालिका तीजको हार्दिक शुभकामना', 'Happy Teej', 'Wishing every woman strength'],
        'christmas-new-year' => ['क्रिसमस तथा नयाँ वर्षको शुभकामना', 'Merry Christmas and Happy New Year', 'Thank you for a wonderful year.'],
        'celebration' => ['हार्दिक शुभकामना', 'Season\'s greetings', 'Warm wishes to you and your family'],
    ];

    /**
     * Greetings are Nepali-only cards now. Wording that staff never changed is swapped for the new
     * Nepali wording; anything they wrote themselves is left alone.
     */
    public function up(): void
    {
        foreach (DB::table('festival_greetings')->get() as $row) {
            $theme = FestivalTheme::tryFrom($row->theme);
            $old = self::OLD[$row->theme] ?? null;

            if ($theme === null || $old === null) {
                continue;
            }

            $new = $theme->suggestedText(CarbonImmutable::parse($row->starts_at, 'UTC')->setTimezone(config('site.timezone')));
            $changes = [];

            if ($row->greeting_ne === $old[0]) {
                $changes['greeting_ne'] = $new['greeting_ne'];
            }

            if ($row->heading === $old[1]) {
                $changes['heading'] = null;
            }

            if (is_string($row->message) && str_starts_with($row->message, $old[2])) {
                $changes['message'] = $new['message'] !== '' ? $new['message'] : null;
            }

            if ($changes !== []) {
                DB::table('festival_greetings')->where('id', $row->id)->update($changes);
            }
        }
    }

    /**
     * Puts the old Nepali greeting and English heading back on greetings still using the new wording.
     */
    public function down(): void
    {
        foreach (DB::table('festival_greetings')->get() as $row) {
            $theme = FestivalTheme::tryFrom($row->theme);
            $old = self::OLD[$row->theme] ?? null;

            if ($theme === null || $old === null) {
                continue;
            }

            $new = $theme->suggestedText(CarbonImmutable::parse($row->starts_at, 'UTC')->setTimezone(config('site.timezone')));
            $changes = [];

            if ($row->greeting_ne === $new['greeting_ne']) {
                $changes['greeting_ne'] = $old[0];
            }

            if ($row->heading === null || $row->heading === '') {
                $changes['heading'] = $old[1];
            }

            if ($changes !== []) {
                DB::table('festival_greetings')->where('id', $row->id)->update($changes);
            }
        }
    }
};
