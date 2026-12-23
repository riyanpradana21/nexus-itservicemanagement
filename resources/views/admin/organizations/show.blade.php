@extends('layouts.app')
@section('title', $organization->name . ' — NEXUS')
@section('header', $organization->name)

@section('content')
<div class="grid gap-6 lg:grid-cols-3">
    <div class="nexus-card p-6 lg:col-span-2 space-y-4">
        <h2 class="text-sm font-bold text-slate-900">Struktur Unit Kerja (Department / Division / Unit / Branch / Team)</h2>
        @can('update', $organization)
            <form method="POST" action="{{ route('admin.organizations.units.store', $organization) }}" class="grid gap-3 sm:grid-cols-4 items-end">
                @csrf
                <input type="text" name="name" required class="nexus-input sm:col-span-2" placeholder="Nama unit kerja">
                <input type="text" name="code" required class="nexus-input" placeholder="Kode">
                <select name="unit_type" class="nexus-input">
                    @foreach(\App\Models\OrganizationUnit::UNIT_TYPES as $k => $v)
                        <option value="{{ $k }}">{{ $v }}</option>
                    @endforeach
                </select>
                <button type="submit" class="nexus-btn-primary sm:col-span-4 !text-xs">Tambah Unit Kerja</button>
            </form>
        @endcan
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                    <tr><th class="px-3 py-2">Kode</th><th class="px-3 py-2">Nama</th><th class="px-3 py-2">Tipe</th><th class="px-3 py-2">Status</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($organization->units as $unit)
                        <tr>
                            <td class="px-3 py-2 font-mono text-xs">{{ $unit->code }}</td>
                            <td class="px-3 py-2 font-semibold text-slate-900">{{ $unit->name }}</td>
                            <td class="px-3 py-2 text-xs text-slate-600">{{ $unit->unit_type }}</td>
                            <td class="px-3 py-2 text-xs text-emerald-700 font-semibold">{{ $unit->status }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-3 py-6 text-center text-xs text-slate-500">Belum ada unit kerja.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="nexus-card p-6">
        <h2 class="text-sm font-bold text-slate-900">Personel Organisasi</h2>
        <ul class="mt-3 space-y-2 text-xs">
            @forelse($organization->users as $u)
                <li class="rounded-lg border border-slate-200 p-3">
                    <div class="font-bold text-slate-900">{{ $u->name }}</div>
                    <div class="text-slate-500">{{ $u->email }}</div>
                    <div class="mt-1 font-semibold text-blue-700">{{ $u->roles->pluck('name')->join(', ') }}</div>
                </li>
            @empty
                <li class="text-slate-500">Belum ada pengguna.</li>
            @endforelse
        </ul>
    </div>
</div>
@endsection
