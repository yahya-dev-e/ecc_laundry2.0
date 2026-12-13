<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SettingsController extends Controller
{
    /**
     * Arrête ou reprend toutes les réservations (interrupteur global).
     *
     * Les réservations déjà enregistrées ne sont jamais modifiées : seule la
     * création de nouvelles réservations est bloquée (BookingService).
     * Réservé aux administrateurs par le middleware « admin » de la route.
     */
    public function toggleBookings(Request $request)
    {
        $nowClosed = ! Setting::bookingsClosed();

        Setting::put('bookings_closed', $nowClosed ? '1' : '0');
        Setting::put('bookings_closed_at', $nowClosed ? now()->format('Y-m-d H:i:s') : null);
        Setting::put('bookings_closed_by', $nowClosed
            ? trim($request->user()->name.' (#'.$request->user()->id.')')
            : null);

        Log::warning(sprintf(
            '[réservations] %s par %s (#%d)',
            $nowClosed ? 'ARRÊT GLOBAL actionné' : 'reprise des réservations',
            $request->user()->name,
            $request->user()->id
        ));

        return redirect()->route('machines.index')->with(
            $nowClosed ? 'status' : 'success',
            $nowClosed
                ? 'Toutes les réservations sont arrêtées : plus aucune nouvelle réservation ne peut être créée.'
                : 'Les réservations sont de nouveau ouvertes.'
        );
    }
}
