@extends('member.layouts.main')
@section('title', 'DAO Binary Income')
@section('container')
    @include('member.income.partials.binary-income-table', [
        'pageTitle' => 'DAO Binary Income',
        'sectionSubtitle' => 'DAO Section',
        'cardTitle' => 'DAO Binary Income',
    ])
@endsection
