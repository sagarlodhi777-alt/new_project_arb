@extends('member.layouts.main')
@section('title', 'Binary Income')
@section('container')
    @include('member.income.partials.binary-income-table', [
        'pageTitle' => 'Binary Income',
        'sectionSubtitle' => 'Earning Section',
        'cardTitle' => 'Binary Income',
    ])
@endsection
