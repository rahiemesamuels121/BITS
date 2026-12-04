@extends('layouts.admin')
@section('title', 'Edit '.$title.' — GPA')
@section('content')
    <a class="fm-text-link" href="{{ route('admin.content.index', $type) }}">← Back to {{ strtolower($title) }}</a>
    <div class="admin-page-heading"><h1>Edit {{ strtolower($title) }}</h1></div>
    <section class="admin-card fm-stack">@include('admin.content.form')</section>
@endsection
