@extends('admin.layouts.main')
@section('title', 'DAO Binary Income')
@section('content')
    @include('admin.income.partials.binary-income-table', [
        'pageTitle' => 'DAO Binary Income',
        'subTitle' => 'DAO Binary Income details',
    ])
@endsection
