@extends('management.sales.print.layout')

@section('title', 'Loading Account (Local) - #' . ($loadingSlip->loadingProgramItem->transaction_number ?? ''))

@section('content')
    @include('management.sales.loading-slip.partials.print-page')
@endsection
