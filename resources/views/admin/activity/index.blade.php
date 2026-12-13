<x-admin>
    @section('title'){{ __('admin.activity_log') }}@endsection
    <div class="card">
        <div class="card-header"><h3 class="card-title">{{ __('admin.activity_log') }}</h3></div>
        <div class="card-body p-0">
            <table class="table table-striped">
                <thead><tr><th>No.</th><th>User</th><th>Action</th><th>Description</th><th>IP</th><th>Time</th></tr></thead>
                <tbody>
                    @forelse ($logs as $index => $log)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>{{ $log->user ? $log->user->name : '-' }}</td>
                            <td>{{ $log->action }}</td>
                            <td>{{ $log->description }}</td>
                            <td>{{ $log->ip }}</td>
                            <td>{{ $log->created_at }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center bg-danger">No activity yet</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-admin>
