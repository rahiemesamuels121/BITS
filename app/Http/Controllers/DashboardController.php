<?php

namespace App\Http\Controllers;

use App\Models\CodeWorkAndTravelApplicationStatus;
use App\Models\Contract;
use App\Models\Form;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkTravelApplication;
use App\Services\Forms\ClientResponseService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, ClientResponseService $responses): View
    {
        $account = $request->user()->loadMissing('role');
        if ($account->usesClientDashboard()) {
            return view('clients.dashboard', [
                'account' => $account,
                'contractCount' => $account->contracts()->count(),
                'responseCount' => $responses->query($account)->count(),
            ]);
        }

        $isAdmin = $request->user()->isAdmin();
        $contracts = Contract::query()->when(! $isAdmin, fn ($query) => $query->whereHas('clients', fn ($clients) => $clients->where('users.id', $request->user()->id)));
        $forms = Form::query()->when(! $isAdmin, fn ($query) => $query->where('user_id', $request->user()->id));
        $clients = User::query()->whereHas('role', fn ($query) => $query->where('code', Role::AGENCY));
        $formStatusCounts = array_replace(
            ['published' => 0, 'draft' => 0, 'archived' => 0],
            (clone $forms)->selectRaw('status, COUNT(*) AS total')->groupBy('status')
                ->pluck('total', 'status')->map(fn ($count) => (int) $count)->all(),
        );

        $stats = [
            'active_clients' => $isAdmin ? (clone $clients)->where('is_active', true)->count() : null,
            'inactive_clients' => $isAdmin ? (clone $clients)->where('is_active', false)->count() : null,
            'active_contracts' => (clone $contracts)->where('is_active', true)->count(),
            'inactive_contracts' => (clone $contracts)->where('is_active', false)->count(),
            'published_forms' => $formStatusCounts['published'],
        ];

        $pendingTravel = WorkTravelApplication::query()->whereNotNull('submitted_at')->whereNull('confirmed_at')
            ->whereHas('status', fn ($query) => $query->where('code', CodeWorkAndTravelApplicationStatus::PENDING_REVIEW));

        return view('admin.dashboard', [
            'pendingTravelCount' => (clone $pendingTravel)->count(),
            'pendingTravelApplications' => $pendingTravel->with('user')->orderBy('submitted_at')->orderBy('id')->limit(6)->get(),
            'stats' => $stats,
            'isAdmin' => $isAdmin,
            'formStatusCounts' => $formStatusCounts,
            'recentContracts' => (clone $contracts)->latest()->limit(6)->get(),
            'publishedForms' => (clone $forms)->where('status', 'published')->with('user')->latest('updated_at')->limit(6)->get(),
        ]);
    }

    public function account(Request $request): View
    {
        abort_unless($request->user()->usesClientDashboard(), 404);

        return view('clients.account', ['account' => $request->user()->loadMissing('role')]);
    }

    public function contracts(Request $request): View
    {
        abort_unless($request->user()->usesClientDashboard(), 404);

        return view('clients.contracts', [
            'contracts' => $request->user()->contracts()->with('form.publishedVersion')
                ->latest('contracts.created_at')->orderByDesc('contracts.id')->paginate(10)->withQueryString(),
        ]);
    }
}
