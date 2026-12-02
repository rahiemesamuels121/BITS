<?php

namespace App\Http\Controllers;

use App\Services\Forms\FormValidationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LoanApplicationController extends Controller
{
    public function index(): View
    {
        $files = Storage::disk('local')->files('loan-applications');
        $references = collect($files)->map(fn (string $path) => pathinfo($path, PATHINFO_FILENAME))->sortDesc();

        return view('loan-review', compact('references'));
    }

    public function show(string $reference): View
    {
        $application = Storage::disk('local')->json("loan-applications/$reference.json");
        abort_if($application === null, 404);

        return view('loan-review', compact('reference', 'application'));
    }

    public function create(): View
    {
        return view('loan-application', ['schema' => [
            'title' => 'Loan application', 'description' => null, 'fields' => config('loan-application'),
        ]]);
    }

    public function store(Request $request, FormValidationService $validation): RedirectResponse
    {
        $data = $request->validate(['website' => ['prohibited'], 'answers' => ['required', 'array']]);
        $answers = $validation->validate(['fields' => config('loan-application')], $data['answers']);
        $id = (string) Str::ulid();
        $saved = Storage::disk('local')->put("loan-applications/$id.json", json_encode([
            'applicant_id' => $request->user()->getKey(),
            'submitted_at' => now()->toIso8601String(), 'answers' => $answers,
        ], JSON_THROW_ON_ERROR));
        abort_unless($saved, 503, 'Unable to save the application. Please try again.');

        return to_route('loans.apply')->with('loan_receipt', $id);
    }
}
