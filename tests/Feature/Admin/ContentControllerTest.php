<?php

use App\Models\User;
use App\Models\Section;
use App\Models\Media;
use App\Models\SectionContent;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->admin = User::factory()->create();
});

test('admin can batch update content', function () {
    $payload = [
        'section_key' => 'hero',
        'contents' => [
            ['key' => 'title', 'value' => 'Batch Title', 'type' => 'text'],
            ['key' => 'subtitle', 'value' => 'Batch Subtitle', 'type' => 'text']
        ]
    ];

    $response = $this->actingAs($this->admin)->postJson('/admin/api/content/batch-update', $payload);

    $response->assertStatus(200);
    $this->assertDatabaseHas('sections', ['key' => 'hero']);
    $this->assertDatabaseHas('section_contents', ['key' => 'title', 'value' => 'Batch Title']);
});

test('admin can update a single content', function () {
    $payload = [
        'section_key' => 'hero',
        'content_key' => 'description',
        'value' => 'A nice description',
        'type' => 'text'
    ];

    $response = $this->actingAs($this->admin)->postJson('/admin/api/content/update', $payload);

    $response->assertStatus(200)->assertJson(['success' => true]);
    $this->assertDatabaseHas('section_contents', ['key' => 'description', 'value' => 'A nice description']);
});

test('admin can get content of a section', function () {
    $section = Section::create(['key' => 'home_hero', 'name' => 'Hero', 'is_active' => true, 'order' => 1]);
    
    $response = $this->actingAs($this->admin)->getJson("/admin/api/content/{$section->key}");

    $response->assertStatus(200);
});

test('admin can upload a file', function () {
    Storage::fake('public');
    $file = UploadedFile::fake()->image('test-image.jpg');

    $response = $this->actingAs($this->admin)->postJson('/admin/api/content/upload', [
        'file' => $file,
    ]);

    $response->assertStatus(200)->assertJson(['success' => true]);
    $this->assertDatabaseHas('media', ['original_name' => 'test-image.jpg']);
});

test('admin can get media list', function () {
    Media::create([
        'original_name' => 'test.png',
        'filename' => '123_test.png',
        'path' => 'media/123_test.png',
        'type' => 'image',
        'size' => 1024,
        'extension' => 'png',
        'mime_type' => 'image/png'
    ]);

    $response = $this->actingAs($this->admin)->getJson('/admin/api/content/media-list');

    $response->assertStatus(200)->assertJsonPath('data.total', 1);
});

test('admin can delete media', function () {
    Storage::fake('public');
    $media = Media::create([
        'original_name' => 'test.png',
        'filename' => '123_test.png',
        'path' => 'media/123_test.png',
        'type' => 'image',
        'size' => 1024,
        'extension' => 'png',
        'mime_type' => 'image/png'
    ]);
    
    $response = $this->actingAs($this->admin)->deleteJson("/admin/api/content/media/{$media->id}");
    $response->assertStatus(200)->assertJson(['success' => true]);

    $this->assertDatabaseMissing('media', ['id' => $media->id]);
});
