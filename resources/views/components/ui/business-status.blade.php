@props(['color'])
@php
    $background = preg_match('/\A#[0-9a-fA-F]{6}\z/', $color ?? '') ? $color : '#64748b';
    $channels = array_map(static function ($offset) use ($background) {
        $v = hexdec(substr($background, $offset, 2)) / 255;
        return $v <= 0.04045 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
    }, [1, 3, 5]);
    $luminance = 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    $foreground = ($luminance + 0.05) / 0.05 >= 1.05 / ($luminance + 0.05) ? '#000000' : '#ffffff';
@endphp
<span {{ $attributes->class(['badge rounded-pill'])->merge(['style' => 'background-color: '.$background.'; color: '.$foreground.';']) }}>{{ $slot }}</span>
