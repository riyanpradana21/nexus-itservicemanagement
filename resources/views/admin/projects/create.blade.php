@extends('layouts.app')
@section('title', 'Buat Proyek — NEXUS')
@section('header', 'Buat Proyek Baru')

@section('content')
<form method="POST" action="{{ route('admin.projects.store') }}" class="nexus-card max-w-3xl p-6 space-y-5">
    @csrf
    <div class="grid gap-4 sm:grid-cols-2">
        <div class="sm:col-span-2">
            <label class="nexus-label">Nama Proyek *</label>
            <input type="text" name="name" value="{{ old('name') }}" required class="nexus-input" placeholder="Contoh: Revitalisasi Jaringan Gedung Utama">
        </div>
        <div>
            <label class="nexus-label">Kode Proyek (Opsional, auto-generate)</label>
            <input type="text" name="code" value="{{ old('code') }}" class="nexus-input font-mono" placeholder="PRJ-NET-01">
        </div>
        <div>
            <label class="nexus-label">Organisasi *</label>
            <select name="organization_id" required class="nexus-input">
                @foreach($organizations as $org)
                    <option value="{{ $org->id }}" @selected(old('organization_id') == $org->id)>{{ $org->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="nexus-label">Project PIC</label>
            <select name="pic_id" class="nexus-input">
                <option value="">-- Pilih PIC --</option>
                @foreach($users as $u)
                    <option value="{{ $u->id }}" @selected(old('pic_id') == $u->id)>{{ $u->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="nexus-label">Prioritas *</label>
            <select name="priority" class="nexus-input">
                @foreach(['LOW', 'MEDIUM', 'HIGH', 'CRITICAL'] as $p)
                    <option value="{{ $p }}" @selected(old('priority', 'MEDIUM') === $p)>{{ $p }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="nexus-label">Status *</label>
            <select name="status" class="nexus-input">
                @foreach(\App\Models\Project::STATUSES as $k => $v)
                    <option value="{{ $k }}" @selected(old('status', 'ACTIVE') === $k)>{{ $v }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="nexus-label">Tanggal Mulai</label>
            <input type="date" name="start_date" value="{{ old('start_date', now()->toDateString()) }}" class="nexus-input">
        </div>
        <div>
            <label class="nexus-label">Target Selesai</label>
            <input type="date" name="target_completion_date" value="{{ old('target_completion_date') }}" class="nexus-input">
        </div>
        <div class="sm:col-span-2">
            <label class="nexus-label">Deskripsi Proyek</label>
            <textarea name="description" rows="3" class="nexus-input">{{ old('description') }}</textarea>
        </div>
    </div>
    <div class="flex justify-end gap-2">
        <a href="{{ route('admin.projects.index') }}" class="nexus-btn-secondary">Batal</a>
        <button type="submit" class="nexus-btn-primary">Buat Proyek & Kanban Board</button>
    </div>
</form>
@endsection
