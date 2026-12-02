<?php

namespace App\Http\Controllers;

use App\Services\IncidentDataflowService;
use App\Services\LocationDataflowService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(
        protected IncidentDataflowService $incidents,
        protected LocationDataflowService $locations
    ) {}

    public function index(Request $request): View
    {
        $allIncidents = $this->incidents->getAllIncidents(30);
        $activeIncident = $this->incidents->getActiveIncident();

        $selectedIncidentId = (int) $request->query('incident_id', 0);
        if ($selectedIncidentId === 0) {
            if ($activeIncident !== null) {
                $selectedIncidentId = (int) $activeIncident['incident_id'];
            } elseif (!empty($allIncidents)) {
                $selectedIncidentId = (int) $allIncidents[0]['incident_id'];
            }
        }

        $incident = $selectedIncidentId > 0 ? $this->incidents->getIncidentById($selectedIncidentId) : null;
        $metrics = $selectedIncidentId > 0 ? $this->locations->getSummaryMetrics($selectedIncidentId) : null;
        $confirmedList = $selectedIncidentId > 0 ? $this->locations->getAllConfirmedUsers($selectedIncidentId) : [];
        $needHelpList = array_values(array_filter($confirmedList, fn ($u) => !empty($u['needs_help'])));
        $reportMapCode = $incident ? $this->locations->extractIncidentMapCode($incident) : null;

        return view('reports', [
            'allIncidents' => $allIncidents,
            'selectedIncidentId' => $selectedIncidentId,
            'incident' => $incident,
            'metrics' => $metrics,
            'confirmedList' => $confirmedList,
            'needHelpList' => $needHelpList,
            'reportMapCode' => $reportMapCode,
        ]);
    }
}
