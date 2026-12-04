<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Program;
use App\Models\Testimonial;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminContentController extends Controller
{
    public function index(string $type): View
    {
        $definition = $this->definition($type);

        return view('admin.content.index', $definition + [
            'type' => $type, 'record' => null,
            'records' => $definition['model']::query()->latest('id')->paginate(20),
            'categories' => DB::table('code_program_type')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, string $type): RedirectResponse
    {
        $definition = $this->definition($type);
        $definition['model']::create($request->validate($definition['rules']));

        return to_route('admin.content.index', $type)->with('status', $definition['title'].' saved.');
    }

    public function edit(string $type, int $record): View
    {
        $definition = $this->definition($type);

        return view('admin.content.edit', $definition + [
            'type' => $type, 'record' => $definition['model']::query()->findOrFail($record),
            'categories' => DB::table('code_program_type')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, string $type, int $record): RedirectResponse
    {
        $definition = $this->definition($type);
        $model = $definition['model']::query()->findOrFail($record);
        $model->update($request->validate($definition['rules']));

        return to_route('admin.content.index', $type)->with('status', $definition['title'].' updated.');
    }

    /** @return array{title: string, model: class-string<Model>, fields: array<string, array{0: string, 1: string}>, rules: array<string, array>} */
    private function definition(string $type): array
    {
        return match ($type) {
            'programmes' => [
                'title' => 'Programmes', 'model' => Program::class,
                'fields' => ['name' => ['Name', 'text'], 'description' => ['Description', 'textarea'], 'code_program_type_id' => ['Category', 'select'], 'starts_at' => ['Programme date (optional)', 'datetime-local']],
                'rules' => ['name' => ['required', 'string', 'max:255'], 'description' => ['nullable', 'string', 'max:10000'], 'code_program_type_id' => ['required', 'integer', 'exists:code_program_type,id'], 'starts_at' => ['nullable', 'date']],
            ],
            'articles' => [
                'title' => 'News', 'model' => Article::class,
                'fields' => ['title' => ['Title', 'text'], 'short_description' => ['Summary', 'textarea'], 'hyperlink' => ['Read more URL (optional)', 'url'], 'published_at' => ['Publish date (leave blank for a draft)', 'datetime-local']],
                'rules' => ['title' => ['required', 'string', 'max:255'], 'short_description' => ['nullable', 'string', 'max:10000'], 'hyperlink' => ['nullable', 'url:http,https', 'max:2048'], 'published_at' => ['nullable', 'date']],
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
