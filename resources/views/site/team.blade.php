<x-layouts::site
    :title="__('About Us')"
    :description="__('Meet the trainers, ISO experts and auditors behind Global Certification, Nepal.')"
>
    <x-site.page-hero
        :eyebrow="__('About us')"
        :title="__('The people behind your certificate')"
        :subtitle="__('Trainers, ISO experts and auditors based in Kathmandu.')"
    />

    <section class="container-site py-5 sm:py-12 lg:py-16">
        @if ($teamMembers->isNotEmpty())
            <div @class(['grid grid-cols-2 gap-2.5 sm:gap-4', 'lg:grid-cols-3' => $teamMembers->count() <= 3, 'lg:grid-cols-4' => $teamMembers->count() > 3])>
                @foreach ($teamMembers as $member)
                    <x-site.team-card :member="$member" />
                @endforeach
            </div>
        @else
            <div class="card p-10 text-center text-mute">{{ __('Team profiles are coming soon.') }}</div>
        @endif
    </section>

    <x-site.cta :title="__('Work with our team')" />
</x-layouts::site>
