<?php

namespace App\Services;

use App\Models\Incident;
use App\Models\Room;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

class SpatialRiskEngineService
{
    public function __construct(
        protected SensorDataflowService $sensors
    ) {}

    public function getBinaryPath(): ?string
    {
        $ext = PHP_OS_FAMILY === 'Windows' ? '.exe' : '';
        $configured = trim((string) config('safety.rust_bin_path', ''));
        $cargoTargetDir = trim((string) getenv('CARGO_TARGET_DIR'));

        $candidates = array_filter([
            $configured !== '' ? $configured : null,
            base_path('bin/spatial_risk_engine' . $ext),
            base_path('rust_engine/target/release/spatial_risk_engine' . $ext),
            $cargoTargetDir !== '' ? rtrim($cargoTargetDir, '\\/') . '/release/spatial_risk_engine' . $ext : null,
        ]);

        foreach ($candidates as $path) {
            if (is_file($path) && (PHP_OS_FAMILY === 'Windows' || is_executable($path))) {
                return $path;
            }
        }

        return null;
    }

    public function evaluateSafetyGraph(?int $incidentId, ?int $queryPathFromRoomId = null): array
    {
        $rooms = Room::query()
            ->join('floors', 'rooms.floor_id', '=', 'floors.floor_id')
            ->orderBy('rooms.room_id')
            ->get([
                'rooms.room_id',
                'rooms.room_code',
                'rooms.room_name',
                'rooms.floor_id',
                'rooms.room_type',
                'rooms.is_exit',
                'rooms.is_assembly_point',
                'floors.floor_number',
                'floors.building_id',
            ]);

        $nodes = [];
        $roomsByFloor = [];
        $floorMeta = [];

        foreach ($rooms as $r) {
            $roomId = (int) $r->room_id;
            $floorId = (int) $r->floor_id;
            $nodes[] = [
                'id' => $roomId,
                'label' => $r->room_code,
                'floor' => $floorId,
                'is_exit' => (bool) $r->is_exit,
                'is_assembly' => (bool) $r->is_assembly_point,
            ];
            $roomsByFloor[$floorId][] = $r;
            $floorMeta[$floorId] = [
                'building_id' => (int) $r->building_id,
                'floor_number' => (int) $r->floor_number,
            ];
        }

        $edges = [];
        $staircasesByFloorNum = [];
        $corridorsByFloorNum = [];
        $exits = [];
        $assemblies = [];

        foreach ($roomsByFloor as $floorId => $floorRooms) {
            $corridorId = null;
            $staircaseId = null;

            foreach ($floorRooms as $r) {
                $rid = (int) $r->room_id;
                if ($r->room_type === 'corridor' && $corridorId === null) {
                    $corridorId = $rid;
                }
                if ($r->room_type === 'staircase' && $staircaseId === null) {
                    $staircaseId = $rid;
                }
                if ((int) $r->is_assembly_point === 1) {
                    $assemblies[] = $rid;
                } elseif ((int) $r->is_exit === 1) {
                    $exits[] = $rid;
                }
            }

            $floorNum = $floorMeta[$floorId]['floor_number'] ?? 1;
            if ($staircaseId !== null) {
                $staircasesByFloorNum[$floorNum] = $staircaseId;
            }
            if ($corridorId !== null) {
                $corridorsByFloorNum[$floorNum] = $corridorId;
                foreach ($floorRooms as $r) {
                    $rid = (int) $r->room_id;
                    if ($rid !== $corridorId) {
                        $dist = ($r->room_type === 'exit') ? 8.0 : 10.0;
                        $edges[] = ['from' => $corridorId, 'to' => $rid, 'distance' => $dist, 'bidirectional' => true];
                    }
                }
            } elseif (count($floorRooms) > 1) {
                // Connect non-corridor rooms on simulated floor sequentially so graph remains connected
                for ($i = 0; $i < count($floorRooms) - 1; $i++) {
                    $edges[] = [
                        'from' => (int) $floorRooms[$i]->room_id,
                        'to' => (int) $floorRooms[$i + 1]->room_id,
                        'distance' => 10.0,
                        'bidirectional' => true,
                    ];
                }
            }
        }

        ksort($staircasesByFloorNum);
        $stairIds = array_values($staircasesByFloorNum);
        for ($i = 0; $i < count($stairIds) - 1; $i++) {
            $edges[] = ['from' => $stairIds[$i], 'to' => $stairIds[$i + 1], 'distance' => 15.0, 'bidirectional' => true];
        }

        if (!empty($exits) && !empty($assemblies)) {
            $edges[] = ['from' => $exits[0], 'to' => $assemblies[0], 'distance' => 20.0, 'bidirectional' => true];
        }

        $sensorStatuses = $this->sensors->getRoomSensorStatuses();
        $offlineNodes = [];
        foreach ($sensorStatuses as $ridStr => $sInfo) {
            if (in_array($sInfo['device_status'] ?? '', ['offline', 'fault'], true)) {
                $offlineNodes[] = (int) $ridStr;
            }
        }

        $hazards = [];
        if ($incidentId !== null && $incidentId > 0) {
            $activeIncidents = Incident::query()
                ->where('status', 'active')
                ->get(['room_id', 'floor_id', 'severity', 'incident_type']);

            $byRoom = [];
            foreach ($activeIncidents as $inc) {
                $intensity = ($inc->severity === 'emergency') ? 2.0 : 1.0;
                $isFire = ($inc->incident_type === 'fire');

                // Hardware / floor-wide alert (room_id === null): mark every room on that floor as direct danger
                $targetRoomIds = [];
                if ($inc->room_id !== null) {
                    $targetRoomIds[] = (int) $inc->room_id;
                } else {
                    $fId = (int) $inc->floor_id;
                    $floorList = $roomsByFloor[$fId] ?? $rooms->all();
                    foreach ($floorList as $fr) {
                        $targetRoomIds[] = (int) $fr->room_id;
                    }
                }

                foreach ($targetRoomIds as $rid) {
                    if (!isset($byRoom[$rid])) {
                        $byRoom[$rid] = ['intensity' => $intensity, 'is_fire' => $isFire];
                    } else {
                        $byRoom[$rid]['intensity'] = max($byRoom[$rid]['intensity'], $intensity);
                        $byRoom[$rid]['is_fire'] = $byRoom[$rid]['is_fire'] || $isFire;
                    }
                }
            }

            foreach ($byRoom as $rid => $info) {
                $hazards[] = [
                    'node_id' => $rid,
                    'intensity' => $info['intensity'],
                    'spread_radius' => 1,
                    'is_fire' => $info['is_fire'],
                ];
            }
        }

        $agents = [];
        if ($incidentId !== null && $incidentId > 0) {
            $agentRows = DB::table('users as u')
                ->leftJoin('user_responses as ur', function ($join) use ($incidentId) {
                    $join->on('u.user_id', '=', 'ur.user_id')
                        ->where('ur.incident_id', '=', $incidentId);
                })
                ->leftJoin('user_locations as ul', 'ur.response_id', '=', 'ul.response_id')
                ->where('u.role_id', 4)
                ->where('u.status', 'active')
                ->get(['u.user_id', 'ul.room_id', 'ur.status', 'ur.needs_help']);

            foreach ($agentRows as $ar) {
                $agents[] = [
                    'user_id' => (int) $ar->user_id,
                    'node_id' => $ar->room_id !== null ? (int) $ar->room_id : null,
                    'status' => $ar->status ?? 'unconfirmed',
                    'needs_help' => (bool) ($ar->needs_help ?? 0),
                ];
            }
        }

        $payload = [
            'nodes' => $nodes,
            'edges' => $edges,
            'hazards' => $hazards,
            'offline_nodes' => $offlineNodes,
            'agents' => $agents,
            'query_path_from' => $queryPathFromRoomId,
        ];

        $binary = $this->getBinaryPath();
        if ($binary !== null) {
            $result = $this->executeRustBinary($binary, $payload);
            if ($result !== null) {
                $result['engine_used'] = 'rust';
                $result['sensor_statuses'] = $sensorStatuses;
                return $result;
            }
        }

        $fallback = $this->fallbackPhpEvaluate($nodes, $edges, $hazards, $offlineNodes, $agents, $queryPathFromRoomId);
        $fallback['sensor_statuses'] = $sensorStatuses;

        return $fallback;
    }

    public function executeRustBinary(string $binaryPath, array $payload): ?array
    {
        $process = new Process([$binaryPath]);
        $process->setTimeout(10);
        $process->setInput(json_encode($payload, JSON_THROW_ON_ERROR));
        $process->run();

        if (!$process->isSuccessful()) {
            return null;
        }

        $decoded = json_decode(trim($process->getOutput()), true);
        if (!is_array($decoded) || ($decoded['status'] ?? '') !== 'success') {
            return null;
        }

        return $decoded;
    }

    public function fallbackPhpEvaluate(
        array $nodes,
        array $edges,
        array $hazards,
        array $offlineNodes,
        array $agents,
        ?int $queryPathFrom
    ): array {
        $adj = [];
        foreach ($nodes as $n) {
            $adj[$n['id']] = [];
        }
        foreach ($edges as $e) {
            $adj[$e['from']][] = ['to' => $e['to'], 'dist' => $e['distance']];
            if (!empty($e['bidirectional'])) {
                $adj[$e['to']][] = ['to' => $e['from'], 'dist' => $e['distance']];
            }
        }

        $zones = [];
        foreach ($nodes as $n) {
            $zones[(string) $n['id']] = 'safe';
        }

        $propagate = function (array $hazList) use (&$zones, $adj): void {
            foreach ($hazList as $h) {
                $hid = (string) $h['node_id'];
                if (!isset($zones[$hid])) {
                    continue;
                }
                $zones[$hid] = 'danger';
                foreach ($adj[$h['node_id']] ?? [] as $neighbor) {
                    $nid = (string) $neighbor['to'];
                    if (($zones[$nid] ?? 'safe') !== 'danger') {
                        $zones[$nid] = 'warning';
                    }
                }
            }
        };

        $propagate($hazards);

        $offlineMap = array_flip($offlineNodes);
        $fireNodes = array_values(array_filter($hazards, fn ($h) => !empty($h['is_fire'])));
        $compromised = [];
        $extraHazards = [];

        foreach ($offlineNodes as $offId) {
            $key = (string) $offId;
            if (!isset($zones[$key]) || $zones[$key] === 'danger') {
                continue;
            }
            foreach ($fireNodes as $fh) {
                foreach ($adj[$fh['node_id']] ?? [] as $edge) {
                    if ($edge['to'] === $offId) {
                        $compromised[] = $offId;
                        $extraHazards[] = ['node_id' => $offId, 'intensity' => 1.5, 'spread_radius' => 1];
                        break 2;
                    }
                }
            }
        }

        if ($extraHazards !== []) {
            $propagate($extraHazards);
        }

        foreach ($offlineNodes as $offId) {
            $key = (string) $offId;
            if (isset($zones[$key]) && $zones[$key] === 'safe') {
                $zones[$key] = 'sensor_offline';
            }
        }

        $safePath = [];
        $pathDist = 0.0;
        $reachedExit = false;

        if ($queryPathFrom !== null && isset($adj[$queryPathFrom])) {
            $dist = [];
            $prev = [];
            $unvisited = [];
            foreach ($nodes as $n) {
                $dist[$n['id']] = INF;
                $unvisited[$n['id']] = true;
            }
            $dist[$queryPathFrom] = 0.0;
            $exitFound = null;

            while (!empty($unvisited)) {
                $minNode = null;
                $minDist = INF;
                foreach ($unvisited as $nid => $dummy) {
                    if ($dist[$nid] < $minDist) {
                        $minDist = $dist[$nid];
                        $minNode = $nid;
                    }
                }
                if ($minNode === null || $minDist === INF) {
                    break;
                }
                unset($unvisited[$minNode]);

                foreach ($nodes as $n) {
                    if ($n['id'] === $minNode && ($n['is_exit'] || $n['is_assembly']) && $minNode !== $queryPathFrom) {
                        $exitFound = $minNode;
                        break 2;
                    }
                }

                foreach ($adj[$minNode] as $edge) {
                    $neighbor = $edge['to'];
                    if (!isset($unvisited[$neighbor])) {
                        continue;
                    }
                    $z = $zones[(string) $neighbor] ?? 'safe';
                    $penalty = match ($z) {
                        'danger' => 1000.0,
                        'sensor_offline' => 4.0,
                        'warning' => 2.5,
                        default => 1.0,
                    };
                    $newDist = $dist[$minNode] + ($edge['dist'] * $penalty);
                    if ($newDist < $dist[$neighbor]) {
                        $dist[$neighbor] = $newDist;
                        $prev[$neighbor] = $minNode;
                    }
                }
            }

            if ($exitFound !== null) {
                $curr = $exitFound;
                $safePath[] = $curr;
                while (isset($prev[$curr])) {
                    $curr = $prev[$curr];
                    $safePath[] = $curr;
                    if ($curr === $queryPathFrom) {
                        break;
                    }
                }
                $safePath = array_reverse($safePath);
                $reachedExit = true;

                for ($i = 0; $i < count($safePath) - 1; $i++) {
                    $u = $safePath[$i];
                    $v = $safePath[$i + 1];
                    foreach ($adj[$u] as $edge) {
                        if ($edge['to'] === $v) {
                            $pathDist += $edge['dist'];
                            break;
                        }
                    }
                }
            }
        }

        $totalAgents = count($agents);
        $confirmed = 0;
        $unconfirmed = 0;
        $needsHelp = 0;
        $moving = 0;
        $atAssembly = 0;
        $offCampus = 0;
        $inDanger = 0;
        $inWarning = 0;
        $inSafe = 0;

        foreach ($agents as $a) {
            if (!empty($a['needs_help'])) {
                $needsHelp++;
            }
            $st = $a['status'] ?? 'unconfirmed';
            if ($st === 'in_selected_area' || $st === 'needs_help') {
                $confirmed++;
            } elseif ($st === 'moving') {
                $confirmed++;
                $moving++;
            } elseif ($st === 'at_assembly_point') {
                $confirmed++;
                $atAssembly++;
            } elseif ($st === 'evacuated_off_campus') {
                $confirmed++;
                $offCampus++;
            } else {
                $unconfirmed++;
            }

            if (!empty($a['node_id'])) {
                $z = $zones[(string) $a['node_id']] ?? 'safe';
                if ($z === 'danger') {
                    $inDanger++;
                } elseif ($z === 'warning') {
                    $inWarning++;
                } else {
                    $inSafe++;
                }
            }
        }

        $confRate = $totalAgents > 0 ? round(($confirmed / $totalAgents) * 100, 2) : 0.0;

        return [
            'status' => 'success',
            'engine_used' => 'php_fallback',
            'zones' => $zones,
            'compromised_blind_spots' => $compromised,
            'safe_path' => $safePath,
            'path_distance' => round($pathDist, 2),
            'reached_exit' => $reachedExit,
            'statistics' => [
                'total_agents' => $totalAgents,
                'confirmed_agents' => $confirmed,
                'unconfirmed_agents' => $unconfirmed,
                'confirmation_rate' => $confRate,
                'needs_help_count' => $needsHelp,
                'moving_count' => $moving,
                'at_assembly_count' => $atAssembly,
                'evacuated_off_campus_count' => $offCampus,
                'in_danger_zone_count' => $inDanger,
                'in_warning_zone_count' => $inWarning,
                'in_safe_zone_count' => $inSafe,
            ],
        ];
    }
}
