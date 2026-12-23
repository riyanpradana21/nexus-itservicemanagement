@extends('layouts.app')
@section('title', 'Pengguna & Role — NEXUS')
@section('header', 'Manajemen Pengguna & RBAC')

@section('content')
<div class="space-y-6">
    <form method="POST" action="{{ route('admin.users.store') }}" class="nexus-card p-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-6 items-end">
        @csrf
        <input type="text" name="name" required class="nexus-input" placeholder="Nama lengkap">
        <input type="email" name="email" required class="nexus-input" placeholder="Email">
        <input type="password" name="password" required class="nexus-input" placeholder="Password (min 8)">
        <select name="organization_id" required class="nexus-input">
            @foreach($organizations as $org)
                <option value="{{ $org->id }}">{{ $org->name }}</option>
            @endforeach
        </select>
        <select name="role_id" required class="nexus-input">
            @foreach($roles as $role)
                <option value="{{ $role->id }}">{{ $role->name }}</option>
            @endforeach
        </select>
        <button type="submit" class="nexus-btn-primary">Tambah User</button>
    </form>

    <div class="nexus-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                    <tr><th class="px-4 py-3">Nama</th><th class="px-4 py-3">Email</th><th class="px-4 py-3">Role</th><th class="px-4 py-3">Organisasi</th><th class="px-4 py-3">Status</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($users as $u)
                        <tr>
                            <td class="px-4 py-3 font-semibold text-slate-900">{{ $u->name }}</td>
                            <td class="px-4 py-3 text-xs text-slate-600">{{ $u->email }}</td>
                            <td class="px-4 py-3"><span class="nexus-badge bg-blue-50 text-blue-700 ring-blue-200">{{ $u->roles->pluck('name')->join(', ') }}</span></td>
                            <td class="px-4 py-3 text-xs text-slate-600">{{ $u->organizations->pluck('name')->join(', ') ?: 'Global' }}</td>
                            <td class="px-4 py-3 text-xs font-semibold {{ $u->is_active ? 'text-emerald-700' : 'text-rose-600' }}">{{ $u->is_active ? 'ACTIVE' : 'INACTIVE' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 px-4 py-3">{{ $users->links() }}</div>
    </div>
</div>
@endsection
