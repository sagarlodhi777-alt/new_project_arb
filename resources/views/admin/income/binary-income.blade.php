@extends('admin.layouts.main')
@section('title', 'Binary Income')
@section('content')
    @include('admin.income.partials.binary-income-table', [
        'pageTitle' => 'Binary Income',
        'subTitle' => 'Binary Income details',
    ])
@endsection
