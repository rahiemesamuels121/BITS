<section class="admin-card premium-dashboard-record-card" aria-labelledby="pending-travel-title">
    <div class="admin-card-heading"><div class="premium-record-heading"><span class="premium-record-icon" aria-hidden="true">@include('partials.admin.icon', ['name' => 'airplane'])</span><div><h2 id="pending-travel-title">Work &amp; Travel awaiting confirmation</h2><p>{{ $pendingTravelCount }} submitted {{ \Illuminate\Support\Str::plural('application', $pendingTravelCount) }} awaiting admin review</p></div></div><a class="admin-text-button" href="{{ route('admin.travel.index') }}">All applications →</a></div>
    <div class="admin-table-scroll"><table class="admin-table"><thead><tr><th>Applicant</th><th>Season</th><th>Submitted</th><th>Action</th></tr></thead><tbody>
        @forelse ($pendingTravelApplications as $travel)
            <tr><td>{{ $travel->user?->name ?? 'Removed account' }}</td><td>{{ $travel->year }}</td><td>{{ $travel->submitted_at->format('j M Y') }}</td><td><div class="gpa-actions"><a class="fm-text-link" href="{{ route('admin.travel.show', $travel) }}">Review →</a><form method="post" action="{{ route('admin.travel.confirm', $travel) }}">@csrf<button class="admin-button admin-button-primary" type="submit">Confirm application</button></form></div></td></tr>
        @empty
            <tr><td colspan="4">No applications are awaiting confirmation.</td></tr>
        @endforelse
    </tbody></table></div>
</section>
