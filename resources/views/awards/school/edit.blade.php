@extends('layouts.app')

@section('title', 'แก้ไขรางวัลสถานศึกษา')

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-4">
        <h1 class="h4 fw-semibold mb-0">แก้ไขรางวัลสถานศึกษา</h1>
        <a href="{{ route('awards.school.show', $award) }}" class="btn btn-outline-secondary">ย้อนกลับ</a>
    </div>

    @if (in_array($award->status, [\App\Models\Award::STATUS_PENDING, \App\Models\Award::STATUS_APPROVED]) && ! auth()->user()->can('awards.school.manage-all'))
        <div class="alert alert-warning">รายการนี้อยู่ระหว่างการพิจารณาหรืออนุมัติแล้ว ไม่สามารถแก้ไขได้</div>
    @else
        <div class="card p-4">
            <form method="POST" action="{{ route('awards.school.update', $award) }}" id="schoolAwardForm">
                @csrf
                @method('PUT')
                @include('awards.school._fields')

                <button type="submit" class="btn btn-primary mt-3">บันทึกการแก้ไข</button>
            </form>
        </div>
    @endif

    @include('awards.partials._personnel_picker_modal')
@endsection
