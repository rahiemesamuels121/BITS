@extends('errors::minimal')
@section('code', (string) $exception->getStatusCode())
