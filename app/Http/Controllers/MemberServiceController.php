<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\ServiceRegistration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MemberServiceController extends Controller
{
    public function index(Request $request): View
    {
        $registrations = ServiceRegistration::query()->where('user_id', $request->user()->id)
            ->with('service')->latest('id')->get();

        return view('gpa.member-services', [
            'registrations' => $registrations,
            'registeredIds' => $registrations->pluck('service_id'),
            'services' => DB::table('services')
                ->join('code_service_type', 'services.code_service_type_id', '=', 'code_service_type.id')
                ->orderBy('services.name')->orderBy('services.id')
                ->get(['services.id', 'services.name', 'services.description', 'code_service_type.name as category_name']),
        ]);
    }

    public function create(Request $request, Service $service): View
    {
        return view('gpa.service-registration', [
            'service' => $service,
            'registration' => $service->registrations()->where('user_id', $request->user()->id)->first(),
        ]);
    }

    public function store(Request $request, Service $service): RedirectResponse
    {
        $details = $request->validate([
            'FirstName' => ['required', 'string', 'max:255'],
            'LastName' => ['required', 'string', 'max:255'],
            'Organization' => ['nullable', 'string', 'max:255'],
            'Email' => ['required', 'email', 'max:254'],
            'PhoneNumber' => ['required', 'string', 'max:60'],
        ]);
        ServiceRegistration::firstOrCreate([
            'user_id' => $request->user()->id, 'service_id' => $service->id,
        ], ['details' => $details]);

        return to_route('gpa.account.services')->with('status', 'Your service registration has been saved.');
    }
}
