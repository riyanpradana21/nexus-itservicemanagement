@extends('layouts.app')
@section('title', 'Organisasi — NEXUS')
@section('header', 'Manajemen Multi-Organisasi')

@section('content')
<div class="space-y-6">
    @can('create', \App\Models\Organization::class)
        <form method="POST" action="{{ route('admin.organizations.store') }}" class="nexus-card p-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-6 items-end">
            @csrf
            <div class="lg:col-span-2">
                <label class="nexus-label">Nama Organisasi *</label>
                <input type="text" name="name" required class="nexus-input" placeholder="Contoh: Pemkot Makassar">
            </div>
            <div>
                <label class="nexus-label">Kode *</label>
                <input type="text" name="code" required class="nexus-input" placeholder="MKS">
            </div>
            <div>
                <label class="nexus-label">Tipe *</label>
                <select name="type" required class="nexus-input">
                    @foreach(\App\Models\Organization::TYPES as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="nexus-label">Status</label>
                <select name="status" class="nexus-input"><option value="ACTIVE">ACTIVE</option><option value="INACTIVE">INACTIVE</option></select>
            </div>
            <button type="submit" class="nexus-btn-primary">Tambah</button>
        </form>
    @endcan

    <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
        @foreach($organizations as $org)
            <div class="nexus-card p-5">
                <div class="flex items-start justify-between">
                    <div>
                        <span class="font-mono text-xs font-bold text-blue-700">{{ $org->code }}</span>
                        <h3 class="mt-1 text-base font-bold text-slate-900">{{ $org->name }}</h3>
                        <p class="text-xs text-slate-500">{{ $org->type_label }}</p>
                    </div>
                    <span class="nexus-badge {{ $org->status === 'ACTIVE' ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-slate-100 text-slate-600 ring-slate-200' }}">{{ $org->status }}</span>
                </div>
                <div class="mt-4 grid grid-cols-4 gap-2 text-center text-xs">
                    <div class="rounded bg-slate-50 p-2"><div class="font-bold text-slate-900">{{ $org->units_count }}</div><div class="text-slate-500">Unit</div></div>
                    <div class="rounded bg-slate-50 p-2"><div class="font-bold text-slate-900">{{ $org->users_count }}</div><div class="text-slate-500">User</div></div>
                    <div class="rounded bg-slate-50 p-2"><div class="font-bold text-slate-900">{{ $org->tickets_count }}</div><div class="text-slate-500">Tiket</div></div>
                    <div class="rounded bg-slate-50 p-2"><div class="font-bold text-slate-900">{{ $org->projects_count }}</div><div class="text-slate-500">Proyek</div></div>
                </div>
                <a href="{{ route('admin.organizations.show', $org) }}" class="mt-4 nexus-btn-secondary w-full !text-xs">Kelola Unit Kerja</a>
            </div>
        @endforeach
    </div>
    <div>{{ $organizations->links() }}</div>
</div>
@endsection
