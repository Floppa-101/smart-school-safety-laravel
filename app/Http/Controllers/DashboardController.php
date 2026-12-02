<?php

namespace App\Http\Controllers;

use App\Services\IncidentDataflowService;
use App\Services\LocationDataflowService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        protected IncidentDataflowService $incidents,
        protected LocationDataflowService $locations
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $activeIncidents = $this->incidents->getActiveIncidents();
        $activeIncident = $activeIncidents[0] ?? null;

        $metrics = [
            'total_users' => 0,
            'confirmed_users' => 0,
            'unconfirmed_users' => 0,
            'need_help_count' => 0,
            'assembly_count' => 0,
            'evacuated_off_campus_count' => 0,
            'confirmation_rate' => 0.0,
        ];

        $userStatus = null;
        $sosUsers = [];
        $unconfirmedUsers = [];

        if ($activeIncident) {
            $incId = (int) $activeIncident['incident_id'];
            $metrics = $this->locations->getSummaryMetrics($incId);
            $userStatus = $this->locations->getUserLocationForIncident($incId, (int) $user->user_id);

            if ($user->hasRole(['staff', 'admin', 'super_admin'])) {
                $confirmed = $this->locations->getAllConfirmedUsers($incId);
                $sosUsers = array_values(array_filter($confirmed, fn ($u) => (int) $u['needs_help'] === 1));
                $unconfirmedUsers = $this->locations->getUnconfirmedUsers($incId);
            }
        }

        return view('dashboard', [
            'currentUser' => $user,
            'activeIncidents' => $activeIncidents,
            'activeIncident' => $activeIncident,
            'metrics' => $metrics,
            'userStatus' => $userStatus,
            'sosUsers' => $sosUsers,
            'unconfirmedUsers' => $unconfirmedUsers,
        ]);
    }
}
