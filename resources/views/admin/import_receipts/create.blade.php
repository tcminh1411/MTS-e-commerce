@extends('layouts.admin')
@section('title', 'Thêm phiếu nhập kho')
@section('page_title', 'Thêm phiếu nhập kho')

@section('content')
<x-admin.form-page title="Thêm phiếu nhập kho" :back-url="route('admin.import_receipts.index')" wide>
    <div class="rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-sm">
        <form method="POST" action="{{ route('admin.import_receipts.store') }}">
            @csrf
            @include('admin.import_receipts._form', ['receipt' => null])
        </form>
    </div>
</x-admin.form-page>
@endsection