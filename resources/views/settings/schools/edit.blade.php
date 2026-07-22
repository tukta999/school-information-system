@extends('layouts.app')

@section('title', 'แก้ไขสถานศึกษา')

@section('content')

    <div class="d-flex align-items-center gap-2 mb-4">
        <a href="{{ route('settings.schools.show', $school) }}" class="btn btn-link text-decoration-none p-0">
            <i class="bi bi-arrow-left"></i>
        </a>
        <h1 class="h4 fw-semibold mb-0">แก้ไขสถานศึกษา</h1>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <form action="{{ route('settings.schools.update', $school) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                @include('settings.schools._form')

                <div class="d-flex gap-2 mt-4">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg me-1"></i>บันทึกการแก้ไข
                    </button>
                    <a href="{{ route('settings.schools.show', $school) }}" class="btn btn-outline-secondary">
                        ยกเลิก
                    </a>
                </div>
            </form>
        </div>
    </div>

@endsection
