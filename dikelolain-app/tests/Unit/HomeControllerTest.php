<?php

use App\Http\Controllers\HomeController;
use Illuminate\Support\Collection;

// V(G) = 3, maka terdapat 3 Independent Paths (Test Cases)

// Path 1: Section key tidak ditemukan dalam array/collection sections
test('getContent returns default if section is not set', function () {
    $sections = collect(); // Kosong
    $result = HomeController::getContent($sections, 'hero', 'title', 'Default Title');
    
    expect($result)->toBe('Default Title');
});

// Path 2: Section key ditemukan, tetapi content key tidak ditemukan di dalamnya
test('getContent returns default if content key is not found in section', function () {
    $section = new \stdClass();
    $section->contents = collect([
        (object) ['key' => 'subtitle', 'value' => 'Sub']
    ]);
    $sections = collect(['hero' => $section]);
    
    $result = HomeController::getContent($sections, 'hero', 'title', 'Default Title');
    
    expect($result)->toBe('Default Title');
});

// Path 3: Section key ditemukan dan content key juga ditemukan
test('getContent returns content value if section and content key exist', function () {
    $section = new \stdClass();
    $section->contents = collect([
        (object) ['key' => 'title', 'value' => 'Real Title']
    ]);
    $sections = collect(['hero' => $section]);
    
    $result = HomeController::getContent($sections, 'hero', 'title', 'Default Title');
    
    expect($result)->toBe('Real Title');
});
