@extends('management.sales.print.layout')

@php($only = $only ?? null)

@section('title', ($only === 'loading-slip' ? 'Loading Account (Local) - #' : 'LOCAL GATE PASS - #') . $dispatchQcs->pluck('loadingProgramItem.transaction_number')->implode(', '))

{{-- Per truck: three gate pass copies, then its loading slip. $only limits it to one of the two --}}
@section('content')
    @foreach ($dispatchQcs as $DispatchQc)
        @if ($only !== 'loading-slip')
            @foreach (['ORIGINAL', 'DRIVER COPY', 'HO COPY'] as $copy)
                @include('management.sales.dispatch-qc.partials.gate-pass-page')
            @endforeach
        @endif

        @if ($only !== 'gate-pass' && $DispatchQc->loadingProgramItem?->loadingSlip)
            @include('management.sales.loading-slip.partials.print-page', [
                'loadingSlip' => $DispatchQc->loadingProgramItem->loadingSlip,
            ])
        @endif
    @endforeach
@endsection
