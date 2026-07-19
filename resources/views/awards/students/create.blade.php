@extends('layouts.app')

@section('title', 'เพิ่มรางวัลนักเรียน')

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-4">
        <h1 class="h4 fw-semibold mb-0">เพิ่มรางวัลนักเรียน</h1>
        <a href="{{ route('awards.students.index') }}" class="btn btn-outline-secondary">ย้อนกลับ</a>
    </div>

    <div class="card p-4">
        <form method="POST" action="{{ route('awards.students.store') }}" id="studentAwardForm">
            @csrf
            @include('awards.students._fields', ['award' => null])

            <button type="submit" class="btn btn-primary mt-3">บันทึก</button>
        </form>
    </div>

    @include('awards.partials._student_picker_modal')
    @include('awards.partials._personnel_picker_modal')
@endsection
