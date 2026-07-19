@extends('layouts.app')

@section('title', 'เพิ่มรางวัลสถานศึกษา')

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-4">
        <h1 class="h4 fw-semibold mb-0">เพิ่มรางวัลสถานศึกษา (ร่าง)</h1>
        <a href="{{ route('awards.school.index') }}" class="btn btn-outline-secondary">ย้อนกลับ</a>
    </div>

    <div class="card p-4">
        <form method="POST" action="{{ route('awards.school.store') }}" id="schoolAwardForm">
            @csrf
            @include('awards.school._fields', ['award' => null])

            <button type="submit" class="btn btn-primary mt-3">บันทึกร่าง</button>
        </form>
    </div>

    @include('awards.partials._personnel_picker_modal')
@endsection
