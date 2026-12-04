<?php

namespace App\Http\Controllers;

use App\Models\WorkTravelApplication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminWorkTravelController extends Controller
{
    public function index(): View
    {
        return view('admin.travel.index', ['applications' => WorkTravelApplication::with('user')->latest('id')->paginate(20)]);
    }

    public function show(WorkTravelApplication $application): View
    {
        return view('admin.travel.show', ['application' => $application->load('user')]);
    }

    public function update(Request $request, WorkTravelApplication $application): RedirectResponse
    {
        $data = $request->validate([
            'stage' => ['required', Rule::in(array_keys(config('gpa-application.stage_descriptions')))],
            'status' => ['required', Rule::in(['NOT_STARTED', 'IN_PROGRESS', 'ACTION_REQUIRED', 'COMPLETED'])],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        DB::transaction(function () use ($application, $data): void {
            $record = WorkTravelApplication::query()->lockForUpdate()->findOrFail($application->id);
            $stages = $record->stages;
            foreach ($stages as &$stage) {
                if ($stage['stagecode'] !== $data['stage']) {
                    continue;
                }
                $stage['statuscode'] = $data['status'];
                $stage['statusname'] = ucwords(strtolower(str_replace('_', ' ', $data['status'])));
                $stage['notes'] = $data['notes'] ?? null;
                $stage['startedat'] = $data['status'] === 'NOT_STARTED' ? null : ($stage['startedat'] ?? now()->toIso8601String());
                $stage['completedat'] = $data['status'] === 'COMPLETED' ? now()->toIso8601String() : null;
            }
            unset($stage);
            $record->update(['stages' => $stages]);
        });

        return back()->with('status', 'Application progress updated.');
    }

    public function receipt(WorkTravelApplication $application): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($application->receipt_path), 404);

        return Storage::disk('local')->download($application->receipt_path, 'payment-receipt.'.pathinfo($application->receipt_path, PATHINFO_EXTENSION), ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
