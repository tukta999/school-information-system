@extends('layouts.app')

@section('title', 'แก้ไขรางวัลนักเรียน')

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-4">
        <h1 class="h4 fw-semibold mb-0">แก้ไขรางวัลนักเรียน</h1>
        <a href="{{ route('awards.students.show', $award) }}" class="btn btn-outline-secondary">ย้อนกลับ</a>
    </div>

    <div class="card p-4">
        <form method="POST" action="{{ route('awards.students.update', $award) }}" id="studentAwardForm">
            @csrf
            @method('PUT')
            @include('awards.students._fields')

            <button type="submit" class="btn btn-primary mt-3">บันทึกการแก้ไข</button>
        </form>
    </div>

    @include('awards.partials._student_award_attachments', [
        'award' => $award,
        'downloadRouteName' => 'awards.students.attachments.download',
        'storeRouteName' => 'awards.students.attachments.store',
        'destroyRouteName' => 'awards.students.attachments.destroy',
        'canManage' => true,
    ])

    @include('awards.partials._student_picker_modal')
    @include('awards.partials._personnel_picker_modal')
@endsection
