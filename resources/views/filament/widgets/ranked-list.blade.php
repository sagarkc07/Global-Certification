<x-filament-widgets::widget>
    <x-filament::section :heading="$heading">
        <x-slot name="afterHeader">
            <span class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ $valueLabel }}</span>
        </x-slot>

        @if ($rows === [])
            <p class="py-6 text-center text-sm text-gray-500 dark:text-gray-400">{{ $emptyMessage }}</p>
        @else
            <ul class="gc-ranked-list">
                @foreach ($rows as $row)
                    <li class="gc-ranked-row">
                        <span class="gc-ranked-bar" style="width: {{ max(2, round($row['value'] / $max * 100)) }}%"></span>
                        @if (! empty($row['url']))
                            <a href="{{ $row['url'] }}" target="_blank" rel="noopener" class="gc-ranked-label hover:underline" title="{{ $row['label'] }}">{{ $row['label'] }}</a>
                        @else
                            <span class="gc-ranked-label" title="{{ $row['label'] }}">{{ $row['label'] }}</span>
                        @endif
                        <span class="gc-ranked-value">{{ \Illuminate\Support\Number::format($row['value']) }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
