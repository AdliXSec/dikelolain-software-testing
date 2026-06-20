<?php

use App\Http\Controllers\HomeController;
use Illuminate\Support\Collection;

test('getContent returns default if section is not set', function () {
    $sections = collect(); // Kosong
    $result = HomeController::getContent($sections, 'hero', 'title', 'Default Title');
    
    expect($result)->toBe('Default Title');
});

test('getContent returns default if content key is not found in section', function () {
    $section = new \stdClass();
    $section->contents = collect([
        (object) ['key' => 'subtitle', 'value' => 'Sub']
    ]);
    $sections = collect(['hero' => $section]);
    
    $result = HomeController::getContent($sections, 'hero', 'title', 'Default Title');
    
    expect($result)->toBe('Default Title');
});

test('getContent returns content value if section and content key exist', function () {
    $section = new \stdClass();
    $section->contents = collect([
        (object) ['key' => 'title', 'value' => 'Real Title']
    ]);
    $sections = collect(['hero' => $section]);
    
    $result = HomeController::getContent($sections, 'hero', 'title', 'Default Title');
    
    expect($result)->toBe('Real Title');
});
