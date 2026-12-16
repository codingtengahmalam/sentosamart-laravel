<?php

test('the app runs in the Indonesian locale', function () {
    expect(app()->getLocale())->toBe('id');
});

test('the app runs in the WIB timezone', function () {
    expect(config('app.timezone'))->toBe('Asia/Jakarta')
        ->and(date_default_timezone_get())->toBe('Asia/Jakarta');
});
