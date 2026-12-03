<?php

namespace App\Http\Controllers;

use App\Services\IncidentDataflowService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MapController extends Controller
{
    public function __construct(
        protected IncidentDataflowService $incidents
    ) {}

    public function index(Request $request): View
    {
        $activeIncident = $this->incidents->getActiveIncident();

        $hasExplicitLocation = (
            trim((string) $request->query('loc', '')) !== '' ||
            trim((string) $request->query('floor', '')) !== '' ||
            trim((string) $request->query('room', '')) !== ''
        );

        $locParam = preg_replace('/\D/', '', (string) $request->query('loc', '')) ?? '';
        $selectedBuilding = 1;
        $selectedFloor = 1;
        if ($locParam !== '') {
            $selectedRoom = (int) substr($locParam, -1);
        } else {
            $selectedRoom = (int) $request->query('room', 1);
        }

        if ($selectedRoom < 1 || $selectedRoom > 3) {
            $selectedRoom = 1;
        }

        $locationCode = (string) $selectedRoom;

        return view('map', [
            'activeIncident' => $activeIncident,
            'selectedBuilding' => $selectedBuilding,
            'selectedFloor' => $selectedFloor,
            'selectedRoom' => $selectedRoom,
            'locationCode' => $locationCode,
            'initialView' => $hasExplicitLocation ? 'front' : 'top',
        ]);
    }
}
