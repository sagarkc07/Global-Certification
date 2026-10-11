<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    private const SLUG = 'iso-21001';

    private const FEATURED = ['iso-21001', 'iso-9001'];

    /** Position of each seeded standard: [before, after] ISO 21001 and ISO 9001 were moved to the front. */
    private const ORDER = [
        'iso-9001' => [1, 2],
        'iso-14001' => [2, 3],
        'iso-45001' => [3, 4],
        'iso-27001' => [4, 5],
        'iso-22000' => [5, 6],
    ];

    private const SLIDE_IMAGE = 'hero-slides/iso-21001-school.jpg';

    private const OLD_SUBTITLE = 'ISO 9001, 14001, 45001, 27001 and 22000 audits for businesses, schools, hospitals and institutions, with a fixed fee and one contact person.';

    private const NEW_SUBTITLE = 'ISO 21001 for schools and colleges, ISO 9001 for every organisation, and ISO 14001, 45001, 27001 and 22000 audits, with a fixed fee and one contact person.';

    /**
     * Adds ISO 21001 to a site that already has its starter content, puts ISO 21001 and ISO 9001
     * first and opens the slider with an ISO 21001 slide. New sites get all of this from the seeder.
     */
    public function up(): void
    {
        if (DB::table('iso_standards')->exists()) {
            $this->featureStandards();
        }

        if (DB::table('hero_slides')->exists() && ! DB::table('hero_slides')->where('image_path', self::SLIDE_IMAGE)->exists()) {
            $this->addSlide();
        }
    }

    public function down(): void
    {
        if (DB::table('hero_slides')->where('image_path', self::SLIDE_IMAGE)->delete() > 0) {
            DB::table('hero_slides')->where('sort_order', '>', 1)->decrement('sort_order');
            DB::table('hero_slides')->where('subtitle', self::NEW_SUBTITLE)->update(['subtitle' => self::OLD_SUBTITLE]);
            Storage::disk('public')->delete(self::SLIDE_IMAGE);
        }

        // Requests made for ISO 21001 keep their link, so the standard is only hidden when it is in use.
        $standard = DB::table('iso_standards')->where('slug', self::SLUG);

        if (DB::table('iso_requests')->whereIn('iso_standard_id', (clone $standard)->select('id'))->exists()) {
            $standard->update(['is_active' => false]);
        } else {
            $standard->delete();
        }

        foreach (self::ORDER as $slug => [$before]) {
            DB::table('iso_standards')->where('slug', $slug)->update(['sort_order' => $before]);
        }

        DB::table('iso_standards')->whereIn('slug', self::FEATURED)->update(['is_featured' => false]);
    }

    private function featureStandards(): void
    {
        if (! DB::table('iso_standards')->where('slug', self::SLUG)->exists()) {
            DB::table('iso_standards')->insert([
                'code' => 'ISO 21001:2018',
                'slug' => self::SLUG,
                'name' => 'Educational Organizations Management System',
                'color' => 'sky',
                'short_description' => 'The ISO standard made for schools, colleges and training institutes: better learning, confident parents and a well-run institution.',
                'description' => 'ISO 21001 sets out the requirements for a management system in educational organisations. It follows the same structure as ISO 9001 but puts learners, parents and staff at the centre, helping schools, colleges, universities and training institutes plan teaching, meet every learner’s needs and keep improving.',
                'benefits' => json_encode(['Learner-focused teaching and assessment', 'Greater trust from parents and students', 'Clear roles, policies and records for staff', 'Stand out when admitting new students']),
                'is_featured' => true,
                'sort_order' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        foreach (self::ORDER as $slug => [, $after]) {
            DB::table('iso_standards')->where('slug', $slug)->update(['sort_order' => $after]);
        }

        DB::table('iso_standards')->where('slug', self::SLUG)->update(['sort_order' => 1]);
        DB::table('iso_standards')->whereIn('slug', self::FEATURED)->update(['is_featured' => true]);
    }

    private function addSlide(): void
    {
        $disk = Storage::disk('public');
        $source = database_path('seeders/images/hero/iso-21001-school.jpg');

        if (! $disk->exists(self::SLIDE_IMAGE) && is_file($source)) {
            $contents = file_get_contents($source);

            if ($contents !== false) {
                $disk->put(self::SLIDE_IMAGE, $contents);
            }
        }

        DB::table('hero_slides')->increment('sort_order');
        DB::table('hero_slides')->where('subtitle', self::OLD_SUBTITLE)->update(['subtitle' => self::NEW_SUBTITLE]);

        DB::table('hero_slides')->insert([
            'eyebrow' => 'ISO 21001 certification',
            'title' => 'ISO 21001 for schools and colleges',
            'subtitle' => 'The international standard for educational organisations. Put learners first, run your school to a clear plan and show parents a school they can trust.',
            'image_path' => $disk->exists(self::SLIDE_IMAGE) ? self::SLIDE_IMAGE : null,
            'image_on_right' => true,
            'primary_label' => 'Get an ISO 21001 quote',
            'primary_url' => '/request-certification?standard=iso-21001',
            'secondary_label' => 'About ISO 21001',
            'secondary_url' => '/iso-certification/iso-21001',
            'sort_order' => 1,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
};
