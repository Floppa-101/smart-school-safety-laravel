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
        if (strlen($locParam) === 3) {
            $selectedBuilding = 1;
            $selectedFloor = (int) $locParam[1];
            $selectedRoom = (int) $locParam[2];
        } else {
            $selectedBuilding = 1;
            $selectedFloor = (int) $request->query('floor', 1);
            $selectedRoom = (int) $request->query('room', 1);
        }

        if ($selectedFloor < 1 || $selectedFloor > 4) {
            $selectedFloor = 1;
        }
        if ($selectedRoom < 1 || $selectedRoom > 5) {
            $selectedRoom = 1;
        }

        $locationCode = sprintf('%d%d%d', $selectedBuilding, $selectedFloor, $selectedRoom);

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
