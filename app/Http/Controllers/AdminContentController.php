<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Program;
use App\Models\Service;
use App\Models\Testimonial;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class AdminContentController extends Controller
{
    public function index(string $type): View
    {
        $definition = $this->definition($type);
        $records = $definition['model']::query()->latest('id');
        if (in_array($type, ['programmes', 'services'], true)) {
            $records->withCount('registrations');
        }

        return view('admin.content.index', $definition + [
            'type' => $type,
            'records' => $records->paginate(20),
        ]);
    }

    public function create(string $type): View
    {
        return view('admin.content.create', $this->definition($type) + [
            'type' => $type, 'record' => null,
            'categories' => DB::table($type === 'services' ? 'code_service_type' : 'code_program_type')->orderBy('name')->get(),
        ]);
    }

    public function show(string $type, int $record): View
    {
        abort_unless(in_array($type, ['programmes', 'services'], true), 404);
        $definition = $this->definition($type);
        $model = $definition['model']::query()->findOrFail($record);

        return view('admin.content.show', $definition + [
            'type' => $type, 'record' => $model,
            'registrations' => $model->registrations()->with('user')->latest('id')->paginate(20),
        ]);
    }

    public function application(string $type, int $record, int $application): View
    {
        abort_unless(in_array($type, ['programmes', 'services'], true), 404);
        $definition = $this->definition($type);
        $model = $definition['model']::query()->findOrFail($record);

        return view('admin.content.application', $definition + [
            'type' => $type, 'record' => $model,
            'registration' => $model->registrations()->with('user')->findOrFail($application),
        ]);
    }

    public function store(Request $request, string $type): RedirectResponse
    {
        $definition = $this->definition($type);
        $this->saveRecord($request, $definition, new $definition['model']);

        return to_route('admin.content.index', $type)->with('status', $definition['title'].' saved.');
    }

    public function edit(string $type, int $record): View
    {
        $definition = $this->definition($type);

        $model = $definition['model']::query()->findOrFail($record);

        return view('admin.content.edit', $definition + [
            'type' => $type, 'record' => $model,
            'registrations' => in_array($type, ['services', 'programmes'], true) ? $model->registrations()->with('user')->latest('id')->get() : collect(),
            'categories' => DB::table($type === 'services' ? 'code_service_type' : 'code_program_type')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, string $type, int $record): RedirectResponse
    {
        $definition = $this->definition($type);
        $model = $definition['model']::query()->findOrFail($record);
        $this->saveRecord($request, $definition, $model);

        return to_route('admin.content.index', $type)->with('status', $definition['title'].' updated.');
    }

    /** @param array{rules: array<string, array>, ...} $definition */
    private function saveRecord(Request $request, array $definition, Model $record): void
    {
        $data = $request->validate($definition['rules'], [
            'image.image' => 'Choose a valid JPG, PNG or WebP image.',
            'image.mimes' => 'Choose a JPG, PNG or WebP image.',
            'image.extensions' => 'The image filename must end in .jpg, .jpeg, .png or .webp.',
            'image.max' => 'Choose an image that is 5 MB or smaller.',
            'image.dimensions' => 'Choose an image no larger than 6,000 pixels wide or tall.',
            'image.uploaded' => 'The image could not be uploaded. Choose a smaller file and try again.',
        ], ['image_alt' => 'image description']);
        if (! $record instanceof Article) {
            $record->fill($data)->save();

            return;
        }
        $image = $data['image'] ?? null;
        $removeImage = (bool) ($data['remove_image'] ?? false);
        unset($data['image'], $data['remove_image']);
        if ($image && $removeImage) {
            throw ValidationException::withMessages(['image' => 'Choose a new image or remove the existing one, then save.']);
        }
        $newPath = null;
        $oldPath = null;
        try {
            DB::transaction(function () use ($record, $data, $image, $removeImage, &$newPath, &$oldPath): void {
                $article = $record->exists ? Article::query()->lockForUpdate()->findOrFail($record->id) : $record;
                $oldPath = $article->image_path;
                if ($image) {
                    $newPath = 'articles/'.$image->hashName();
                    if (! $image->storeAs('articles', $image->hashName(), 'public')) {
                        throw ValidationException::withMessages(['image' => 'We couldn’t save your image. Please try again.']);
                    }
                    $data['image_path'] = $newPath;
                } elseif ($removeImage) {
                    $data['image_path'] = null;
                    $data['image_alt'] = null;
                }
                $article->fill($data)->save();
            });
        } catch (Throwable $exception) {
            $this->deleteArticleImage($newPath);
            throw $exception;
        }
        if ($newPath || $removeImage) {
            $this->deleteArticleImage($oldPath);
        }
    }

    private function deleteArticleImage(?string $path): void
    {
        if (! $path || ! str_starts_with($path, 'articles/') || str_contains($path, '..') || str_contains($path, '\\')) {
            return;
        }
        try {
            if (! Storage::disk('public')->delete($path)) {
                report(new \RuntimeException('A replaced news image could not be removed.'));
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    /** @return array{title: string, model: class-string<Model>, fields: array<string, array{0: string, 1: string}>, rules: array<string, array>} */
    private function definition(string $type): array
    {
        return match ($type) {
            'programmes' => [
                'title' => 'Programmes', 'model' => Program::class,
                'fields' => ['name' => ['Name', 'text'], 'description' => ['Description', 'textarea'], 'code_program_type_id' => ['Category', 'select'], 'starts_at' => ['Start date', 'datetime-local'], 'duration' => ['Duration', 'number'], 'duration_unit' => ['Duration unit', 'duration-unit']],
                'rules' => ['name' => ['required', 'string', 'max:255'], 'description' => ['nullable', 'string', 'max:10000'], 'code_program_type_id' => ['required', 'integer', 'exists:code_program_type,id'], 'starts_at' => ['required', 'date'], 'duration' => ['required', 'integer', 'between:1,65535'], 'duration_unit' => ['required', 'in:days,weeks,months']],
            ],
            'services' => [
                'title' => 'Services', 'model' => Service::class,
                'fields' => ['name' => ['Name', 'text'], 'description' => ['Description', 'textarea'], 'code_service_type_id' => ['Category', 'select']],
                'rules' => ['name' => ['required', 'string', 'max:255'], 'description' => ['nullable', 'string', 'max:10000'], 'code_service_type_id' => ['required', 'integer', 'exists:code_service_type,id']],
            ],
            'articles' => [
                'title' => 'News', 'model' => Article::class,
                'fields' => ['title' => ['Title', 'text'], 'short_description' => ['Summary', 'textarea'], 'hyperlink' => ['Read more URL (optional)', 'url'], 'published_at' => ['Publish date (leave blank for a draft)', 'datetime-local'], 'image' => ['Story image (optional)', 'image'], 'image_alt' => ['Image description (optional)', 'text']],
                'rules' => ['title' => ['required', 'string', 'max:255'], 'short_description' => ['nullable', 'string', 'max:10000'], 'hyperlink' => ['nullable', 'url:http,https', 'max:2048'], 'published_at' => ['nullable', 'date'], 'image' => ['bail', 'nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=6000,max_height=6000'], 'image_alt' => ['nullable', 'string', 'max:255'], 'remove_image' => ['sometimes', 'boolean']],
            ],
            'testimonials' => [
                'title' => 'Testimonials', 'model' => Testimonial::class,
                'fields' => ['username' => ['Participant name', 'text'], 'title' => ['Participant title', 'text'], 'body' => ['Testimonial', 'textarea'], 'is_published' => ['Publish on the homepage', 'checkbox']],
                'rules' => ['username' => ['required', 'string', 'max:255'], 'title' => ['nullable', 'string', 'max:255'], 'body' => ['required', 'string', 'max:10000'], 'is_published' => ['required', 'boolean']],
            ],
            default => abort(404),
        };
    }
}
