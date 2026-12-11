@extends('member.layouts.main')
@section('title', 'Geneology')
@section('container')
    @include('member.team.partials.binary-tree-content', [
        'pageTitle' => 'Binary Geneology',
        'pageSubtitle' => 'Check your Binary Left / Right Team Geneology',
    ])
@endsection
