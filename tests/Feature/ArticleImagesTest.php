<?php

use App\Models\Article;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('admins can upload a story image and show it on the published homepage card', function (string $extension) {
    Storage::fake('public');
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)->get(route('admin.content.create', 'articles'))->assertOk()->assertSee('enctype="multipart/form-data"', false)->assertSee('name="image"', false);

    $this->post(route('admin.content.store', 'articles'), [
        'title' => 'Campus opportunities', 'short_description' => 'Our latest news.', 'published_at' => now()->subMinute()->toDateTimeString(),
        'image' => UploadedFile::fake()->image('story.'.$extension, 800, 450), 'image_alt' => 'Students on campus',
        'image_path' => 'forged/unsafe.php',
    ])->assertRedirectToRoute('admin.content.index', 'articles');

    $article = Article::sole();
    expect($article->image_path)->toStartWith('articles/')->not->toContain('story.')->not->toBe('forged/unsafe.php');
    expect($article->image_alt)->toBe('Students on campus');
    Storage::disk('public')->assertExists($article->image_path);
    $this->get(route('home'))->assertOk()->assertSee('src="'.$article->imageUrl().'"', false)->assertSee('alt="Students on campus"', false);
    $this->get(route('admin.content.edit', ['type' => 'articles', 'record' => $article]))->assertOk()->assertSee('content-editor-image-preview')->assertSee('name="remove_image"', false);
})->with(['jpg', 'png', 'webp']);

test('news without an image still publishes and draft or scheduled images stay off the homepage', function () {
    $this->freezeTime();
    Article::factory()->create(['title' => 'Text-only news', 'published_at' => now()->subMinute()]);
    Article::factory()->create(['image_path' => 'articles/draft.jpg']);
    Article::factory()->create(['image_path' => 'articles/future.jpg', 'published_at' => now()->addDay()]);

    $this->get(route('home'))->assertOk()->assertSeeText('Text-only news')->assertDontSee('articles/draft.jpg')->assertDontSee('articles/future.jpg')
        ->assertDontSee('class="gpa-news-image"', false);
});

test('saving news without a new upload keeps the saved image', function () {
    Storage::fake('public');
    $path = UploadedFile::fake()->image('saved.jpg')->store('articles', 'public');
    $article = Article::factory()->create(['image_path' => $path, 'image_alt' => 'Original image']);
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->patch(route('admin.content.update', ['type' => 'articles', 'record' => $article]), ['title' => 'Updated title', 'image_path' => 'forged.php'])->assertRedirect();

    expect($article->fresh()->image_path)->toBe($path);
    expect($article->fresh()->image_alt)->toBe('Original image');
    Storage::disk('public')->assertExists($path);
});

test('replacing or removing an image cleans up the old file after saving', function () {
    Storage::fake('public');
    $old = UploadedFile::fake()->image('original.jpg')->store('articles', 'public');
    $article = Article::factory()->create(['image_path' => $old]);
    $admin = User::factory()->admin()->create();
    $url = route('admin.content.update', ['type' => 'articles', 'record' => $article]);

    $this->actingAs($admin)->patch($url, ['title' => $article->title, 'image' => UploadedFile::fake()->image('replacement.png')])->assertRedirect();

    $new = $article->fresh()->image_path;
    expect($new)->not->toBe($old);
    Storage::disk('public')->assertMissing($old);
    Storage::disk('public')->assertExists($new);

    $this->patch($url, ['title' => $article->title, 'remove_image' => true])->assertRedirect();

    expect($article->fresh()->image_path)->toBeNull();
    expect($article->fresh()->image_alt)->toBeNull();
    Storage::disk('public')->assertMissing($new);
});

test('invalid images are rejected without saving articles or files', function (string $kind) {
    Storage::fake('public');
    $admin = User::factory()->admin()->create();
    $image = match ($kind) {
        'svg' => UploadedFile::fake()->createWithContent('image.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>')->mimeType('image/svg+xml'),
        'disguised' => UploadedFile::fake()->createWithContent('image.jpg', '<html>unsafe</html>')->mimeType('text/html'),
        'extension' => UploadedFile::fake()->image('image.php')->mimeType('image/jpeg'),
        'oversized' => UploadedFile::fake()->image('image.jpg')->size(5121),
        default => UploadedFile::fake()->image('wide.png', 6001, 1),
    };

    $this->actingAs($admin)->postJson(route('admin.content.store', 'articles'), ['title' => 'Invalid image', 'image' => $image])->assertUnprocessable()->assertJsonValidationErrors('image');

    $this->assertDatabaseCount('articles', 0);
    expect(Storage::disk('public')->allFiles())->toBeEmpty();
})->with(['svg', 'disguised', 'extension', 'oversized', 'dimensions']);

test('an image cannot be replaced and removed in the same submission', function () {
    Storage::fake('public');
    $path = UploadedFile::fake()->image('saved.jpg')->store('articles', 'public');
    $article = Article::factory()->create(['image_path' => $path]);
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->patchJson(route('admin.content.update', ['type' => 'articles', 'record' => $article]), ['title' => $article->title, 'remove_image' => true, 'image' => UploadedFile::fake()->image('new.png')])
        ->assertUnprocessable()->assertJsonValidationErrors('image');

    expect($article->fresh()->image_path)->toBe($path);
    expect(Storage::disk('public')->allFiles())->toBe([$path]);
});

test('only admins can create news image uploads', function (string $role) {
    Storage::fake('public');
    $user = User::factory()->for(Role::firstOrCreate(['code' => $role], ['name' => ucfirst($role)]))->create();

    $this->actingAs($user)->post(route('admin.content.store', 'articles'), ['title' => 'Forbidden', 'image' => UploadedFile::fake()->image('photo.png')])->assertForbidden();

    $this->assertDatabaseCount('articles', 0);
    expect(Storage::disk('public')->allFiles())->toBeEmpty();
})->with([Role::MEMBER, Role::AGENCY, Role::STAFF, Role::APPLICANT]);

test('guest uploads require admin sign in', function () {
    Storage::fake('public');

    $this->post(route('admin.content.store', 'articles'), ['title' => 'Forbidden', 'image' => UploadedFile::fake()->image('photo.png')])->assertRedirectToRoute('admin.login');

    $this->assertDatabaseCount('articles', 0);
    expect(Storage::disk('public')->allFiles())->toBeEmpty();
});

test('image descriptions are escaped and only article image storage paths produce public URLs', function () {
    Article::factory()->create(['title' => 'News item', 'image_path' => 'articles/photo.jpg', 'image_alt' => 'Students <script>alert(1)</script>', 'published_at' => now()->subMinute()]);
    $unsafe = Article::factory()->create(['image_path' => 'articles/../private/secret.jpg', 'published_at' => now()->subMinute()]);

    $this->get(route('home'))->assertOk()->assertSee('Students &lt;script&gt;alert(1)&lt;/script&gt;', false)->assertDontSee('<script>alert(1)</script>', false)->assertDontSee('private/secret.jpg');

    expect($unsafe->imageUrl())->toBeNull();
});

test('a partial storage failure keeps the saved image and removes the failed replacement', function () {
    $disk = Storage::fake('public');
    $old = UploadedFile::fake()->image('old.jpg')->store('articles', 'public');
    $article = Article::factory()->create(['image_path' => $old]);
    $admin = User::factory()->admin()->create();
    $proxy = Mockery::mock($disk);
    $proxy->shouldReceive('putFileAs')->once()->andReturnUsing(function (...$arguments) use ($disk): bool {
        $disk->putFileAs(...$arguments);

        return false;
    });
    Storage::shouldReceive('disk')->with('public')->andReturn($proxy);

    $this->actingAs($admin)->patchJson(route('admin.content.update', ['type' => 'articles', 'record' => $article]), ['title' => 'Changed', 'image' => UploadedFile::fake()->image('new.jpg')])
        ->assertUnprocessable()->assertJsonValidationErrors('image')->assertJsonPath('errors.image.0', 'We couldn’t save your image. Please try again.');

    expect($article->fresh()->image_path)->toBe($old);
    expect($article->fresh()->title)->toBe($article->title);
    expect($disk->allFiles())->toBe([$old]);
});
