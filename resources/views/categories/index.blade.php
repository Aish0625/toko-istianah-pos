@extends('layouts.app')

@section('title', 'Kategori')

@section('content')

{{-- ── Header ── --}}
<div class="d-flex align-items-center justify-content-between mb-3">
    <h1 class="page-title mb-0"><i class="bi bi-tags-fill text-primary me-2"></i>Kategori</h1>
    <button class="btn btn-primary btn-sm" data-bs-toggle="collapse" data-bs-target="#formTambah" aria-expanded="false">
        <i class="bi bi-plus-lg me-1"></i> Tambah
    </button>
</div>

{{-- ── Form Tambah / Edit ── --}}
<div class="collapse {{ $errors->any() || isset($category) ? 'show' : '' }}" id="formTambah">
    <div class="card mb-3">
        <div class="card-header">
            <i class="bi bi-pencil-square me-1"></i>
            {{ isset($category) ? 'Edit Kategori' : 'Tambah Kategori Baru' }}
        </div>
        <div class="card-body">
            @if(isset($category))
                {{-- Form Edit --}}
                <form action="{{ route('categories.update', $category) }}" method="POST">
                    @csrf @method('PATCH')
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Kategori</label>
                        <input type="text" name="name"
                               class="form-control @error('name') is-invalid @enderror"
                               value="{{ old('name', $category->name) }}"
                               placeholder="Contoh: Minuman, Snack, Sembako…"
                               autocomplete="off">
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-warning btn-sm">
                            <i class="bi bi-check-lg me-1"></i> Simpan Perubahan
                        </button>
                        <a href="{{ route('categories.index') }}" class="btn btn-outline-secondary btn-sm">Batal</a>
                    </div>
                </form>
            @else
                {{-- Form Tambah --}}
                <form action="{{ route('categories.store') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Kategori</label>
                        <input type="text" name="name"
                               class="form-control @error('name') is-invalid @enderror"
                               value="{{ old('name') }}"
                               placeholder="Contoh: Minuman, Snack, Sembako…"
                               autocomplete="off"
                               autofocus>
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm w-100">
                        <i class="bi bi-plus-circle me-1"></i> Tambah Kategori
                    </button>
                </form>
            @endif
        </div>
    </div>
</div>

{{-- ── Daftar Kategori ── --}}
@if($categories->isEmpty())
    <div class="text-center py-5 text-muted">
        <i class="bi bi-tags" style="font-size:3rem;opacity:.3"></i>
        <p class="mt-2 small">Belum ada kategori.<br>Tambahkan kategori pertama Anda.</p>
    </div>
@else
    <div class="list-group list-group-flush rounded-3 overflow-hidden shadow-sm">
        @foreach($categories as $cat)
        <div class="list-group-item list-group-item-action px-3 py-3 d-flex align-items-center gap-3">
            {{-- Icon & Info --}}
            <div class="flex-shrink-0 d-flex align-items-center justify-content-center bg-primary bg-opacity-10 rounded-3"
                 style="width:44px;height:44px">
                <i class="bi bi-tag-fill text-primary"></i>
            </div>

            <div class="flex-grow-1 min-w-0">
                <div class="fw-semibold text-truncate">{{ $cat->name }}</div>
                <small class="text-muted">{{ $cat->products_count }} produk</small>
            </div>

            {{-- Aksi --}}
            <div class="d-flex gap-1 flex-shrink-0">
                <a href="{{ route('categories.edit', $cat) }}"
                   class="btn btn-outline-warning btn-sm py-1 px-2"
                   title="Edit">
                    <i class="bi bi-pencil"></i>
                </a>

                <form action="{{ route('categories.destroy', $cat) }}" method="POST"
                      onsubmit="return confirm('Hapus kategori « {{ $cat->name }} »?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-outline-danger btn-sm py-1 px-2" title="Hapus">
                        <i class="bi bi-trash3"></i>
                    </button>
                </form>
            </div>
        </div>
        @endforeach
    </div>
    <p class="text-muted text-end mt-2 small">Total: {{ $categories->count() }} kategori</p>
@endif

@endsection
