@extends('layouts.app')

@section('title', 'แก้ไขกลุ่มสาระ/งาน/ฝ่าย')

@section('content')
    <div class="d-flex align-items-center gap-2 mb-4">
        <a href="{{ route('settings.organizational-units.index') }}" class="btn btn-link text-decoration-none p-0"
           title="กลับ" aria-label="กลับ">
            <i class="bi bi-arrow-left" aria-hidden="true"></i>
        </a>
        <h1 class="h4 fw-semibold mb-0">แก้ไขกลุ่มสาระ/งาน/ฝ่าย</h1>
    </div>

    <div class="card p-4">
        <form method="POST" action="{{ route('settings.organizational-units.update', $unit) }}">
            @csrf
            @method('PUT')
            @include('settings.organizational-units._form')

            <div class="d-flex flex-wrap gap-2 mt-4">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-lg" aria-hidden="true"></i>
                    <span>บันทึกการแก้ไข</span>
                </button>
                <a href="{{ route('settings.organizational-units.index') }}" class="btn btn-outline-secondary">ยกเลิก</a>
            </div>
        </form>
    </div>
@endsection
