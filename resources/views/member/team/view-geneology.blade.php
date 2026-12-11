@extends('member.layouts.main')
@section('title', 'View Geneology')
@section('container')
    @include('member.team.partials.binary-tree-content', [
        'pageTitle' => 'View Binary Geneology',
        'pageSubtitle' => 'Check Binary Left / Right Team Geneology',
    ])
@endsection
