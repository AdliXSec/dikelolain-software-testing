<?php

use App\Models\User;
use App\Models\Section;
use App\Models\SectionContent;
use App\Models\Media;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    $this->admin = User::factory()->create();
    Storage::fake('public');
});

// ==========================================
// 1. BATCH UPDATE & GET CONTENT (Existing)
// ==========================================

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

test('admin can get content of a section', function () {
    $section = Section::create(['key' => 'home_hero', 'name' => 'Hero', 'is_active' => true, 'order' => 1]);
    $response = $this->actingAs($this->admin)->getJson("/admin/api/content/{$section->key}");
    $response->assertStatus(200);
});

// ==========================================
// 2. UPDATE CONTENT (V(G) = 5)
// ==========================================

test('updateContent path 1: validation fails if required fields are missing', function () {
    $response = $this->actingAs($this->admin)->postJson('/admin/api/content/update', []);
    $response->assertStatus(422)->assertJson(['success' => false]);
});

test('updateContent path 4: text update proceeds without file handling', function () {
    $payload = [
        'section_key' => 'hero',
        'content_key' => 'description',
        'value' => 'New Description Path 4',
        'type' => 'text'
    ];
    $response = $this->actingAs($this->admin)->postJson('/admin/api/content/update', $payload);
    $response->assertStatus(200)->assertJson(['success' => true]);
    $this->assertDatabaseHas('section_contents', ['key' => 'description', 'value' => 'New Description Path 4']);
});

test('updateContent path 2: image upload without existing media creates new media', function () {
    $file = UploadedFile::fake()->image('new-image-path2.jpg');
    $payload = ['section_key' => 'hero', 'content_key' => 'bg_image', 'type' => 'image', 'file' => $file];
    $response = $this->actingAs($this->admin)->postJson('/admin/api/content/update', $payload);
    $response->assertStatus(200)->assertJson(['success' => true]);
    $this->assertDatabaseHas('media', ['original_name' => 'new-image-path2.jpg']);
    $content = SectionContent::where('key', 'bg_image')->first();
    expect($content->media_id)->not->toBeNull();
});

test('updateContent path 3: image upload with existing media deletes old media', function () {
    $section = Section::create(['key' => 'hero_path3', 'name' => 'Hero 3', 'type' => 'default', 'is_active' => true]);
    $oldMedia = Media::create([
        'original_name' => 'old_path3.jpg', 'filename' => '123_old_path3.jpg',
        'path' => 'media/123_old_path3.jpg', 'type' => 'image', 'size' => 1024,
        'extension' => 'jpg', 'mime_type' => 'image/jpeg'
    ]);
    Storage::disk('public')->put('media/123_old_path3.jpg', 'dummy content');
    $section->contents()->create([
        'key' => 'bg_image_path3', 'type' => 'image', 'value' => 'storage/media/123_old_path3.jpg', 'media_id' => $oldMedia->id
    ]);
    $file = UploadedFile::fake()->image('newer-image-path3.jpg');
    $payload = ['section_key' => 'hero_path3', 'content_key' => 'bg_image_path3', 'type' => 'image', 'file' => $file];
    
    $response = $this->actingAs($this->admin)->postJson('/admin/api/content/update', $payload);
    $response->assertStatus(200);
    $this->assertDatabaseMissing('media', ['id' => $oldMedia->id]);
    Storage::disk('public')->assertMissing('media/123_old_path3.jpg');
    $this->assertDatabaseHas('media', ['original_name' => 'newer-image-path3.jpg']);
});

test('updateContent path 5: returns 500 when exception occurs', function () {
    DB::shouldReceive('beginTransaction')->once();
    DB::shouldReceive('rollBack')->once();
    DB::shouldReceive('commit')->once()->andThrow(new \Exception('Simulated failure'));
    
    $payload = ['section_key' => 'hero_error', 'content_key' => 'desc_error', 'value' => 'some text', 'type' => 'text'];
    $response = $this->actingAs($this->admin)->postJson('/admin/api/content/update', $payload);
    $response->assertStatus(500)->assertJson(['success' => false]);
});

// ==========================================
// 3. UPLOAD FILE (V(G) = 9)
// ==========================================

test('uploadFile path 1: validation fails if file is missing', function () {
    $response = $this->actingAs($this->admin)->postJson('/admin/api/content/upload', []);
    $response->assertStatus(422)->assertJson(['success' => false]);
});

test('uploadFile path 2: returns 500 on exception', function () {
    Storage::shouldReceive('disk')->andThrow(new \Exception('Simulated error'));
    $file = UploadedFile::fake()->image('test.jpg');
    $response = $this->actingAs($this->admin)->postJson('/admin/api/content/upload', ['file' => $file]);
    $response->assertStatus(500)->assertJson(['success' => false]);
});

test('uploadFile path 3: explicitly provided type skips mime checking', function () {
    $file = UploadedFile::fake()->image('test.jpg'); 
    $response = $this->actingAs($this->admin)->postJson('/admin/api/content/upload', ['file' => $file, 'type' => 'video']);
    $response->assertStatus(200);
    $this->assertDatabaseHas('media', ['original_name' => 'test.jpg', 'type' => 'video']);
});

test('uploadFile path 4: implicit image mime type', function () {
    $file = UploadedFile::fake()->image('test.jpg'); 
    $response = $this->actingAs($this->admin)->postJson('/admin/api/content/upload', ['file' => $file]);
    $response->assertStatus(200);
    $this->assertDatabaseHas('media', ['type' => 'image']);
});

test('uploadFile path 5: implicit video mime type', function () {
    $file = UploadedFile::fake()->create('test.mp4', 100, 'video/mp4');
    $response = $this->actingAs($this->admin)->postJson('/admin/api/content/upload', ['file' => $file]);
    $response->assertStatus(200);
    $this->assertDatabaseHas('media', ['type' => 'video']);
});

test('uploadFile path 6: section not found does not link media', function () {
    $file = UploadedFile::fake()->image('test.jpg');
    $response = $this->actingAs($this->admin)->postJson('/admin/api/content/upload', [
        'file' => $file, 'section_key' => 'nonexistent', 'content_key' => 'key'
    ]);
    $response->assertStatus(200);
    $this->assertDatabaseHas('media', ['original_name' => 'test.jpg']);
});

test('uploadFile path 7: content not found does not link media', function () {
    Section::create(['key' => 'exist_sec', 'name' => 'test', 'is_active' => true]);
    $file = UploadedFile::fake()->image('test.jpg');
    $response = $this->actingAs($this->admin)->postJson('/admin/api/content/upload', [
        'file' => $file, 'section_key' => 'exist_sec', 'content_key' => 'nonexistent'
    ]);
    $response->assertStatus(200);
    $this->assertDatabaseHas('media', ['original_name' => 'test.jpg']);
});

test('uploadFile path 8: links new media to existing content without old media', function () {
    $section = Section::create(['key' => 'sec_path8', 'name' => 'test', 'is_active' => true]);
    $content = $section->contents()->create(['key' => 'cont_path8', 'type' => 'image', 'value' => '']);
    $file = UploadedFile::fake()->image('test.jpg');
    $response = $this->actingAs($this->admin)->postJson('/admin/api/content/upload', [
        'file' => $file, 'section_key' => 'sec_path8', 'content_key' => 'cont_path8'
    ]);
    $response->assertStatus(200);
    $content->refresh();
    expect($content->media_id)->not->toBeNull();
});

test('uploadFile path 9: links new media and deletes old media', function () {
    $section = Section::create(['key' => 'sec_path9', 'name' => 'test', 'is_active' => true]);
    $oldMedia = Media::create([
        'original_name' => 'old.jpg', 'filename' => '123_old.jpg', 'path' => 'media/123_old.jpg',
        'type' => 'image', 'size' => 100, 'extension' => 'jpg', 'mime_type' => 'image/jpeg'
    ]);
    Storage::disk('public')->put('media/123_old.jpg', 'dummy');
    $content = $section->contents()->create([
        'key' => 'cont_path9', 'type' => 'image', 'value' => 'path', 'media_id' => $oldMedia->id
    ]);
    $file = UploadedFile::fake()->image('new.jpg');
    
    $response = $this->actingAs($this->admin)->postJson('/admin/api/content/upload', [
        'file' => $file, 'section_key' => 'sec_path9', 'content_key' => 'cont_path9'
    ]);
    
    $response->assertStatus(200);
    $this->assertDatabaseMissing('media', ['id' => $oldMedia->id]);
    Storage::disk('public')->assertMissing('media/123_old.jpg');
    $content->refresh();
    expect($content->media_id)->not->toBe($oldMedia->id);
    expect($content->media_id)->not->toBeNull();
});

// ==========================================
// 4. GET MEDIA LIST (V(G) = 5)
// ==========================================

if (!function_exists('seedMediaDataForList')) {
    function seedMediaDataForList() {
        Media::create(['original_name' => 'apple.jpg', 'filename' => '1.jpg', 'path' => '1.jpg', 'type' => 'image', 'mime_type' => 'image/jpeg', 'size' => 100, 'extension' => 'jpg']);
        Media::create(['original_name' => 'banana.mp4', 'filename' => '2.mp4', 'path' => '2.mp4', 'type' => 'video', 'mime_type' => 'video/mp4', 'size' => 100, 'extension' => 'mp4']);
        Media::create(['original_name' => 'cherry.jpg', 'filename' => '3.jpg', 'path' => '3.jpg', 'type' => 'image', 'mime_type' => 'image/jpeg', 'size' => 100, 'extension' => 'jpg']);
    }
}

test('getMediaList path 1: returns 500 when exception occurs', function () {
    Schema::dropIfExists('media');
    $response = $this->actingAs($this->admin)->getJson('/admin/api/content/media-list');
    $response->assertStatus(500)->assertJson(['success' => false]);
});

test('getMediaList path 2: returns all media with default pagination', function () {
    seedMediaDataForList();
    $response = $this->actingAs($this->admin)->getJson('/admin/api/content/media-list');
    $response->assertStatus(200)->assertJsonPath('data.per_page', 20)->assertJsonCount(3, 'data.data');
});

test('getMediaList path 3: filters by type only', function () {
    seedMediaDataForList();
    $response = $this->actingAs($this->admin)->getJson('/admin/api/content/media-list?type=video');
    $response->assertStatus(200)->assertJsonCount(1, 'data.data')->assertJsonPath('data.data.0.type', 'video');
});

test('getMediaList path 4: filters by search term only', function () {
    seedMediaDataForList();
    $response = $this->actingAs($this->admin)->getJson('/admin/api/content/media-list?search=apple');
    $response->assertStatus(200)->assertJsonCount(1, 'data.data')->assertJsonPath('data.data.0.original_name', 'apple.jpg');
});

test('getMediaList path 5: applies custom pagination limit', function () {
    seedMediaDataForList();
    $response = $this->actingAs($this->admin)->getJson('/admin/api/content/media-list?per_page=2');
    $response->assertStatus(200)->assertJsonPath('data.per_page', 2)->assertJsonCount(2, 'data.data');
});

// ==========================================
// 5. DELETE MEDIA (V(G) = 3)
// ==========================================

test('deleteMedia path 1: returns 500 when exception occurs', function () {
    $response = $this->actingAs($this->admin)->deleteJson('/admin/api/content/media/999999');
    $response->assertStatus(500)->assertJson(['success' => false]);
});

test('deleteMedia path 2: successfully deletes media and physical file', function () {
    $path = 'media/test_file_exist.jpg';
    Storage::disk('public')->put($path, 'dummy content');
    $media = Media::create([
        'original_name' => 'test_file_exist.jpg', 'filename' => 'test_file_exist.jpg', 'path' => $path,
        'type' => 'image', 'mime_type' => 'image/jpeg', 'size' => 100, 'extension' => 'jpg'
    ]);
    Storage::disk('public')->assertExists($path);

    $response = $this->actingAs($this->admin)->deleteJson('/admin/api/content/media/' . $media->id);
    
    $response->assertStatus(200)->assertJson(['success' => true]);
    Storage::disk('public')->assertMissing($path);
    $this->assertDatabaseMissing('media', ['id' => $media->id]);
});

test('deleteMedia path 3: successfully deletes media record even if physical file is missing', function () {
    $path = 'media/test_file_missing.jpg';
    $media = Media::create([
        'original_name' => 'test_file_missing.jpg', 'filename' => 'test_file_missing.jpg', 'path' => $path,
        'type' => 'image', 'mime_type' => 'image/jpeg', 'size' => 100, 'extension' => 'jpg'
    ]);
    Storage::disk('public')->assertMissing($path);

    $response = $this->actingAs($this->admin)->deleteJson('/admin/api/content/media/' . $media->id);
    
    $response->assertStatus(200)->assertJson(['success' => true]);
    $this->assertDatabaseMissing('media', ['id' => $media->id]);
});
