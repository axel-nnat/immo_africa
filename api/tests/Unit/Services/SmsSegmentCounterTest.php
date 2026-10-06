<?php

declare(strict_types=1);

use App\Services\Notifications\SmsSegmentCounter;

it('counts GSM-7 SMS at the single-segment boundary', function () {
    $counter = app(SmsSegmentCounter::class);

    expect($counter->countSegments(str_repeat('a', 160)))->toBe(1)
        ->and($counter->countSegments(str_repeat('a', 161)))->toBe(2);
});

it('counts UCS-2 SMS at the single-segment boundary', function () {
    $counter = app(SmsSegmentCounter::class);

    expect($counter->analyze(str_repeat('ê', 70)))->toBe([
        'encoding' => 'UCS-2',
        'units' => 70,
        'segments' => 1,
    ])->and($counter->analyze(str_repeat('ê', 71)))->toBe([
        'encoding' => 'UCS-2',
        'units' => 71,
        'segments' => 2,
    ]);
});

it('counts GSM extension characters as two septets', function () {
    $counter = app(SmsSegmentCounter::class);

    expect($counter->analyze(str_repeat('^', 80)))->toBe([
        'encoding' => 'GSM-7',
        'units' => 160,
        'segments' => 1,
    ])->and($counter->countSegments(str_repeat('^', 81)))->toBe(2);
});

it('truncates overlong text to one SMS segment', function (string $text) {
    $counter = app(SmsSegmentCounter::class);
    $truncated = $counter->truncateToSingleSegment($text);

    expect($counter->countSegments($truncated))->toBe(1);
})->with([
    'GSM-7' => str_repeat('Long message with a word boundary. ', 10),
    'UCS-2' => str_repeat('Une phrase très longue. ', 10),
]);
