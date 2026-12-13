@extends('layouts.app')
@section('content')
<div class="max-w-4xl mx-auto space-y-4">
<h1 class="text-xl font-bold">État des machines</h1>

@php
    $bookingsClosed = \App\Models\Setting::bookingsClosed();
    $closedAt = \App\Models\Setting::value('bookings_closed_at');
    $closedBy = \App\Models\Setting::value('bookings_closed_by');
@endphp
<section class="rvx-control" aria-labelledby="booking-control-title">
    <div class="rvx-control__text">
        <h2 id="booking-control-title" class="rvx-control__title">
            Arrêt global des réservations
            <span class="rvx-badge {{ $bookingsClosed ? 'rvx-badge--closed' : 'rvx-badge--open' }}">{{ $bookingsClosed ? 'ARRÊTÉES' : 'OUVERTES' }}</span>
        </h2>
        <p class="rvx-control__help">
            @if($bookingsClosed)
                Plus aucune nouvelle réservation ne peut être créée, ni par un étudiant ni par un administrateur. Les réservations déjà enregistrées sont conservées.
                @if($closedAt)
                    <br>Arrêté le {{ \Carbon\Carbon::parse($closedAt)->format('d/m/Y à H:i') }}@if($closedBy) par {{ $closedBy }}@endif.
                @endif
            @else
                Arrête immédiatement toute nouvelle réservation. Les réservations déjà enregistrées sont conservées : rien n'est annulé ni supprimé.
            @endif
        </p>
    </div>
    <form method="POST" action="{{ route('admin.bookings.toggle') }}" class="rvx-control__form"
          onsubmit="return confirm('{{ $bookingsClosed ? 'Reprendre les réservations ?' : 'Arrêter toutes les réservations ?' }}')">
        @csrf
        @if($bookingsClosed)
            <button type="submit" class="rvx-btn rvx-btn--resume">Reprendre les réservations</button>
        @else
            <button type="submit" class="rvx-btn rvx-btn--stop">Arrêter toutes les réservations</button>
        @endif
    </form>
</section>
<style>
    .rvx-control{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:16px;background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:16px;margin-bottom:16px}
    .rvx-control__text{flex:1 1 320px;min-width:0}
    .rvx-control__title{display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin:0;font-size:15px;line-height:24px;font-weight:700;color:#1e293b}
    .rvx-control__help{margin:4px 0 0;font-size:14px;line-height:20px;color:#475569}
    .rvx-badge{display:inline-block;padding:2px 8px;border-radius:4px;font-size:11px;line-height:16px;font-weight:700;letter-spacing:.04em}
    .rvx-badge--open{background:#d1fae5;color:#065f46}
    .rvx-badge--closed{background:#ffe4e6;color:#9f1239}
    .rvx-control__form{margin:0}
    .rvx-btn{display:inline-flex;align-items:center;justify-content:center;min-height:44px;min-width:44px;padding:0 16px;border:0;border-radius:8px;font-size:14px;line-height:20px;font-weight:600;color:#fff;cursor:pointer;transition:background-color 150ms ease,transform 100ms ease}
    .rvx-btn--stop{background:#e11d48}
    .rvx-btn--stop:hover{background:#be123c}
    .rvx-btn--resume{background:#047857}
    .rvx-btn--resume:hover{background:#065f46}
    .rvx-btn:active{transform:translateY(1px)}
    .rvx-btn:focus-visible{outline:2px solid #0f172a;outline-offset:2px}
    @media (prefers-reduced-motion: reduce){.rvx-btn{transition:none}.rvx-btn:active{transform:none}}
</style>@foreach($machines as $machine)
<form method="POST" action="{{ route('machines.update-status', $machine) }}" class="flex flex-wrap gap-3 items-end bg-white rounded-xl border p-4">
    @csrf @method('PATCH')
    <div class="flex-1"><label for="status-{{ $machine->id }}" class="block font-semibold mb-1">{{ $machine->name }} — {{ $machine->status->label() }}</label>
    <select id="status-{{ $machine->id }}" name="status" class="border rounded-lg p-2" @disabled($machine->active_reservation_id)>
        @foreach(['available' => 'Disponible', 'under maintenance' => 'En maintenance', 'out of order' => 'Hors service'] as $value => $label)
        <option value="{{ $value }}" @selected($machine->status->value === $value)>{{ $label }}</option>
        @endforeach
    </select></div>
    @if($machine->active_reservation_id)<p>Cycle en cours : modification indisponible.</p>@else<button class="btn-primary" type="submit">Enregistrer <span class="sr-only">{{ $machine->name }}</span></button>@endif
</form>
@endforeach
{{ $machines->links() }}
</div>
@endsection
