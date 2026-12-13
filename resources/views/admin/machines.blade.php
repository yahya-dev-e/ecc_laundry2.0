@extends('layouts.app')
@section('content')
<div class="max-w-4xl mx-auto space-y-4">
<h1 class="text-xl font-bold">État des machines</h1>

@php
    $bookingsClosed = \App\Models\Setting::bookingsClosed();
    $closedAt = \App\Models\Setting::value('bookings_closed_at');
    $closedBy = \App\Models\Setting::value('bookings_closed_by');
@endphp
<section aria-labelledby="booking-control-title" class="bg-white rounded-xl border {{ $bookingsClosed ? 'border-rose-300' : 'border-slate-200' }} p-4">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 id="booking-control-title" class="font-bold flex items-center gap-2">
                Arrêt global des réservations
                @if($bookingsClosed)
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-800">ARRÊTÉES</span>
                @else
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800">OUVERTES</span>
                @endif
            </h2>
            <p class="text-sm text-slate-600 mt-1">
                @if($bookingsClosed)
                    Plus aucune nouvelle réservation ne peut être créée, ni par un étudiant ni par un administrateur. Les réservations déjà enregistrées sont conservées.
                    @if($closedAt)
                        Arrêté le {{ \Carbon\Carbon::parse($closedAt)->format('d/m/Y à H:i') }}@if($closedBy) par {{ $closedBy }}@endif.
                    @endif
                @else
                    Arrête immédiatement toute nouvelle réservation. Les réservations déjà enregistrées sont conservées.
                @endif
            </p>
        </div>
        <form method="POST" action="{{ route('admin.bookings.toggle') }}" class="shrink-0" onsubmit="return confirm('{{ $bookingsClosed ? 'Reprendre les réservations ?' : 'Arrêter toutes les réservations ?' }}')">
            @csrf
            @if($bookingsClosed)
                <button type="submit" class="min-h-[44px] px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold">Reprendre les réservations</button>
            @else
                <button type="submit" class="min-h-[44px] px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-semibold">Arrêter toutes les réservations</button>
            @endif
        </form>
    </div>
</section>@foreach($machines as $machine)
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
