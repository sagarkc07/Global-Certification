<?php

namespace App\Enums;

use App\Support\NepaliDate;
use Carbon\CarbonInterface;
use Filament\Support\Contracts\HasLabel;

/**
 * Festival greeting themes. Each one has its own illustrated card
 * (resources/views/components/site/festive/scenes), colours and suggested Nepali wording,
 * which the admin form fills in when staff pick a theme.
 */
enum FestivalTheme: string implements HasLabel
{
    case Dashain = 'dashain';
    case Tihar = 'tihar';
    case NepaliNewYear = 'nepali-new-year';
    case Holi = 'holi';
    case Teej = 'teej';
    case ChristmasNewYear = 'christmas-new-year';
    case Celebration = 'celebration';

    public function getLabel(): string
    {
        return match ($this) {
            self::Dashain => 'Dashain (ping, kites, tika and jamara)',
            self::Tihar => 'Tihar (Laxmi Mata and diyos)',
            self::NepaliNewYear => 'Nepali New Year (sunrise over the Himalaya)',
            self::Holi => 'Holi (chir pole and colours)',
            self::Teej => 'Teej (hibiscus, jhula and bangles)',
            self::ChristmasNewYear => 'Christmas and New Year (tree and snow)',
            self::Celebration => 'Any other occasion (star and diyos)',
        };
    }

    /**
     * Confetti and firework colours.
     *
     * @return list<string>
     */
    public function colors(): array
    {
        return match ($this) {
            self::Dashain => ['#ff3b30', '#ff6b1a', '#ffb000', '#ffd166', '#e01e37'],
            self::Tihar => ['#ffd60a', '#ffb703', '#fb8500', '#ff4d4d', '#fff1c1'],
            self::NepaliNewYear => ['#14b8a6', '#2dd4bf', '#0d9488', '#fbbf24', '#fde68a'],
            self::Holi => ['#ff006e', '#fb5607', '#ffbe0b', '#3a86ff', '#8338ec', '#06d6a0'],
            self::Teej => ['#e5383b', '#ff4d6d', '#c9184a', '#52b788', '#95d5b2', '#ffd166'],
            self::ChristmasNewYear => ['#e63946', '#2a9d8f', '#f4d35e', '#ffffff', '#1d7a4f'],
            self::Celebration => ['#0071e3', '#4f9cf9', '#ffd166', '#ffffff', '#d4ad4f'],
        };
    }

    /**
     * What falls over the page (resources/js/festive.js): paper confetti, flower petals or colour powder.
     */
    public function particles(): string
    {
        return match ($this) {
            self::NepaliNewYear, self::Teej => 'petals',
            self::Holi => 'powder',
            default => 'confetti',
        };
    }

    /**
     * Colour of the link under the card.
     */
    public function accent(): string
    {
        return match ($this) {
            self::Dashain => '#ffd166',
            self::Tihar => '#ffd60a',
            self::NepaliNewYear => '#fcd34d',
            self::Holi => '#ffbe0b',
            self::Teej => '#95d5b2',
            self::ChristmasNewYear => '#f4d35e',
            self::Celebration => '#ffd166',
        };
    }

    /**
     * Nepali wording for a greeting that starts showing on $startsOn, with the year where it belongs.
     *
     * @return array{greeting_ne: string, message: string}
     */
    public function suggestedText(CarbonInterface $startsOn): array
    {
        $year = NepaliDate::digits(NepaliDate::year($startsOn));

        return match ($this) {
            self::Dashain => [
                'greeting_ne' => "बडा दशैं {$year} को शुभकामना",
                'message' => '',
            ],
            self::Tihar => [
                'greeting_ne' => 'शुभ दीपावली',
                'message' => 'दीपावलीको पावन अवसरमा हार्दिक मंगलमय शुभकामना',
            ],
            self::NepaliNewYear => [
                // Shown from a day or two before 1 Baisakh, so name the year that is about to start.
                'greeting_ne' => 'नयाँ वर्ष '.NepaliDate::digits(NepaliDate::year($startsOn->copy()->addWeek())).' को शुभकामना',
                'message' => 'नयाँ वर्षले सबैमा सुख, शान्ति र समृद्धि ल्याओस्',
            ],
            self::Holi => [
                'greeting_ne' => 'होलीको हार्दिक शुभकामना',
                'message' => 'रंगहरूको यो पर्वले सबैको जीवन रंगीन बनाओस्',
            ],
            self::Teej => [
                'greeting_ne' => 'हरितालिका तीजको हार्दिक शुभकामना',
                'message' => 'सम्पूर्ण दिदीबहिनीहरूमा तीजको हार्दिक मंगलमय शुभकामना',
            ],
            self::ChristmasNewYear => [
                'greeting_ne' => 'क्रिसमस तथा नयाँ वर्षको शुभकामना',
                'message' => 'आउँदो वर्ष सुख, शान्ति र सफलताले भरिपूर्ण रहोस्',
            ],
            self::Celebration => [
                'greeting_ne' => 'हार्दिक शुभकामना',
                'message' => 'सुख, शान्ति र समृद्धिको हार्दिक मंगलमय शुभकामना',
            ],
        };
    }
}
