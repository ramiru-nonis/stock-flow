<x-app-layout title="Staff Management">
    <x-slot name="header">
        <x-page-header title="Staff Management" subtitle="Add staff accounts, or deactivate them without losing their stock history.">
            <x-slot name="actions">
                <a href="{{ route('staff.create') }}" class="btn-primary">+ Add staff</a>
            </x-slot>
        </x-page-header>
    </x-slot>

    <div class="card">
        @if ($staff->isEmpty())
            <x-empty-state title="No staff accounts yet" />
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th scope="col">Name</th>
                            <th scope="col">Email</th>
                            <th scope="col">Status</th>
                            <th scope="col">Movements recorded</th>
                            <th scope="col">Added</th>
                            <th scope="col"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($staff as $member)
                            <tr>
                                <td class="font-semibold">{{ $member->name }}</td>
                                <td>{{ $member->email }}</td>
                                <td>
                                    @if ($member->is_active)
                                        <span class="badge bg-emerald-50 text-emerald-800 ring-emerald-600/30">Active</span>
                                    @else
                                        <span class="badge bg-slate-100 text-slate-600 ring-slate-500/30">Deactivated</span>
                                    @endif
                                </td>
                                <td>{{ number_format($member->stock_movements_count) }}</td>
                                <td><x-datetime :value="$member->created_at" /></td>
                                <td class="text-right">
                                    @if ($member->is_active)
                                        <form method="POST" action="{{ route('staff.deactivate', $member) }}" class="inline"
                                              onsubmit="return confirm({{ Illuminate\Support\Js::from('Deactivate '.$member->name.'? They will be signed out immediately.') }})">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="link-danger">Deactivate</button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('staff.activate', $member) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="link-action">Reactivate</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-slate-200 px-4 py-3">{{ $staff->links() }}</div>
        @endif
    </div>
</x-app-layout>
