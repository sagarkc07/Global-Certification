<?php

namespace App\Filament\Support;

use App\Support\SafeUrl;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Form fields shared by the website content resources.
 */
final class WebsiteFields
{
    /**
     * Raster images only: SVG uploads can carry scripts and are refused.
     *
     * The website always shows images in fixed frames, so any size or shape fits. Oversized photos are
     * scaled down in the browser before upload; $frame (e.g. "4:3") adds an optional crop tool in that shape.
     */
    public static function image(string $name, string $directory, string $label, ?string $help = null, ?string $frame = null): FileUpload
    {
        $field = FileUpload::make($name)
            ->label($label)
            ->image()
            ->disk('public')
            ->directory($directory)
            ->visibility('public')
            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
            // Named after the detected content, never the uploaded name, so a file can't be served as e.g. .html.
            ->getUploadedFileNameForStorageUsing(fn (TemporaryUploadedFile $file): string => Str::ulid().'.'.match ($file->getMimeType()) {
                'image/png' => 'png',
                'image/webp' => 'webp',
                default => 'jpg',
            })
            ->maxSize(4096)
            ->automaticallyResizeImagesMode('contain')
            ->automaticallyResizeImagesToWidth('2400')
            ->automaticallyResizeImagesToHeight('2400')
            ->automaticallyUpscaleImagesWhenResizing(false)
            ->helperText($help ?? 'JPG, PNG or WebP, up to 4 MB.');

        if ($frame !== null) {
            $field->imageEditor()->imageEditorAspectRatioOptions([$frame, null]);
        }

        return $field;
    }

    /**
     * Several photos for one record, dragged into display order.
     */
    public static function images(string $name, string $directory, string $label, int $max, ?string $help = null): FileUpload
    {
        return self::image($name, $directory, $label, $help)
            ->multiple()
            ->reorderable()
            ->appendFiles()
            ->maxFiles($max)
            ->panelLayout('grid');
    }

    public static function link(string $name, string $label, ?string $requiredWith = null): TextInput
    {
        $field = TextInput::make($name)
            ->label($label)
            ->maxLength(255)
            ->placeholder('/products?category=smart-tvs')
            ->regex(SafeUrl::PATTERN)
            ->validationMessages(['regex' => 'Use a page on this site starting with "/" or a full https:// address.'])
            ->helperText('A page on this site, e.g. /contact, or a full https:// address.');

        return $requiredWith !== null ? $field->requiredWith($requiredWith) : $field;
    }

    public static function visible(string $label = 'Visible on the website'): Toggle
    {
        return Toggle::make('is_active')->label($label)->default(true);
    }
}
