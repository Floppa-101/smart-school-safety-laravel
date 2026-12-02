(function (globalScope) {
    'use strict';

    /**
     * JavaScript port of SpatialRiskEngineService & Rust spatial_risk_engine v2.0.0.
     * Computes zone propagation (danger, warning, sensor_offline, safe),
     * fire-to-offline blind-spot correlation, Dijkstra risk-weighted safe path,
     * and occupancy/evacuation statistics.
     */
    function evaluateSafetyGraph(db, incidentId, queryPathFromRoomId) {
        const rooms = (db.rooms || []).slice().sort((a, b) => Number(a.room_id) - Number(b.room_id));
        const floorsById = {};
        (db.floors || []).forEach((f) => {
            floorsById[Number(f.floor_id)] = f;
        });

        const nodes = [];
        const roomsByFloor = {};
        const floorMeta = {};

        rooms.forEach((r) => {
            const roomId = Number(r.room_id);
            const floorId = Number(r.floor_id);
            const fl = floorsById[floorId] || { building_id: 1, floor_number: 1 };

            nodes.push({
                id: roomId,
                label: r.room_code,
                floor: floorId,
                is_exit: Boolean(Number(r.is_exit)),
                is_assembly: Boolean(Number(r.is_assembly_point)),
            });

            if (!roomsByFloor[floorId]) roomsByFloor[floorId] = [];
            roomsByFloor[floorId].push(r);
            floorMeta[floorId] = {
                building_id: Number(fl.building_id || 1),
                floor_number: Number(fl.floor_number || 1),
            };
        });

        const edges = [];
        const staircasesByFloorNum = {};
        const exits = [];
        const assemblies = [];

        Object.keys(roomsByFloor).forEach((fidStr) => {
            const floorId = Number(fidStr);
            const floorRooms = roomsByFloor[floorId];
            let corridorId = null;
            let staircaseId = null;

            floorRooms.forEach((r) => {
                const rid = Number(r.room_id);
                if (r.room_type === 'corridor' && corridorId === null) corridorId = rid;
                if (r.room_type === 'staircase' && staircaseId === null) staircaseId = rid;
                if (Number(r.is_assembly_point) === 1) assemblies.push(rid);
                else if (Number(r.is_exit) === 1) exits.push(rid);
            });

            const floorNum = (floorMeta[floorId] && floorMeta[floorId].floor_number) || 1;
            if (staircaseId !== null) {
                staircasesByFloorNum[floorNum] = staircaseId;
            }
            if (corridorId !== null) {
                floorRooms.forEach((r) => {
                    const rid = Number(r.room_id);
                    if (rid !== corridorId) {
                        const dist = r.room_type === 'exit' ? 8.0 : 10.0;
                        edges.push({ from: corridorId, to: rid, distance: dist, bidirectional: true });
                    }
                });
            } else if (floorRooms.length > 1) {
                for (let i = 0; i < floorRooms.length - 1; i++) {
                    edges.push({
                        from: Number(floorRooms[i].room_id),
                        to: Number(floorRooms[i + 1].room_id),
                        distance: 10.0,
                        bidirectional: true,
                    });
                }
            }
        });

        const sortedStairKeys = Object.keys(staircasesByFloorNum)
            .map((k) => Number(k))
            .sort((a, b) => a - b);
        for (let i = 0; i < sortedStairKeys.length - 1; i++) {
            edges.push({
                from: staircasesByFloorNum[sortedStairKeys[i]],
                to: staircasesByFloorNum[sortedStairKeys[i + 1]],
                distance: 15.0,
                bidirectional: true,
            });
        }

        if (exits.length > 0 && assemblies.length > 0) {
            edges.push({ from: exits[0], to: assemblies[0], distance: 20.0, bidirectional: true });
        }

        const sensorStatuses = {};
        const offlineNodes = [];
        (db.sensors || []).forEach((s) => {
            const rid = Number(s.room_id);
            sensorStatuses[String(rid)] = {
                room_id: rid,
                device_id: s.device_id,
                device_status: s.device_status,
                last_seen_at: s.last_seen_at,
                fault_note: s.fault_note || null,
            };
            if (s.device_status === 'offline' || s.device_status === 'fault') {
                offlineNodes.push(rid);
            }
        });

        const hazards = [];
        if (incidentId && Number(incidentId) > 0) {
            const byRoom = {};
            (db.incidents || []).forEach((inc) => {
                if (inc.status === 'active' && inc.room_id !== null && inc.room_id !== undefined) {
                    const rid = Number(inc.room_id);
                    const intensity = inc.severity === 'emergency' ? 2.0 : 1.0;
                    const isFire = inc.incident_type === 'fire';
                    if (!byRoom[rid]) {
                        byRoom[rid] = { intensity, is_fire: isFire };
                    } else {
                        byRoom[rid].intensity = Math.max(byRoom[rid].intensity, intensity);
                        byRoom[rid].is_fire = byRoom[rid].is_fire || isFire;
                    }
                }
            });
            Object.keys(byRoom).forEach((ridStr) => {
                const rid = Number(ridStr);
                hazards.push({
                    node_id: rid,
                    intensity: byRoom[rid].intensity,
                    spread_radius: 1,
                    is_fire: byRoom[rid].is_fire,
                });
            });
        }

        const agents = [];
        if (incidentId && Number(incidentId) > 0) {
            const respByUser = {};
            (db.user_responses || []).forEach((ur) => {
                if (Number(ur.incident_id) === Number(incidentId)) {
                    respByUser[Number(ur.user_id)] = ur;
                }
            });
            const locByResp = {};
            (db.user_locations || []).forEach((ul) => {
                locByResp[Number(ul.response_id)] = ul;
            });
            (db.users || []).forEach((u) => {
                if (Number(u.role_id) === 4 && u.status === 'active') {
                    const ur = respByUser[Number(u.user_id)] || null;
                    const ul = ur ? (locByResp[Number(ur.response_id)] || null) : null;
                    agents.push({
                        user_id: Number(u.user_id),
                        node_id: ul && ul.room_id !== null && ul.room_id !== undefined ? Number(ul.room_id) : null,
                        status: ur ? ur.status : 'unconfirmed',
                        needs_help: ur ? Boolean(Number(ur.needs_help)) : false,
                    });
                }
            });
        }

        // Adjacency list
        const adj = {};
        nodes.forEach((n) => {
            adj[n.id] = [];
        });
        edges.forEach((e) => {
            if (!adj[e.from]) adj[e.from] = [];
            adj[e.from].push({ to: e.to, dist: e.distance });
            if (e.bidirectional) {
                if (!adj[e.to]) adj[e.to] = [];
                adj[e.to].push({ to: e.from, dist: e.distance });
            }
        });

        const zones = {};
        nodes.forEach((n) => {
            zones[String(n.id)] = 'safe';
        });

        function propagate(hazList) {
            hazList.forEach((h) => {
                const hid = String(h.node_id);
                if (!Object.prototype.hasOwnProperty.call(zones, hid)) return;
                zones[hid] = 'danger';
                (adj[h.node_id] || []).forEach((neighbor) => {
                    const nid = String(neighbor.to);
                    if (zones[nid] !== 'danger') {
                        zones[nid] = 'warning';
                    }
                });
            });
        }

        propagate(hazards);

        const fireNodes = hazards.filter((h) => Boolean(h.is_fire));
        const compromised = [];
        const extraHazards = [];

        offlineNodes.forEach((offId) => {
            const key = String(offId);
            if (!Object.prototype.hasOwnProperty.call(zones, key) || zones[key] === 'danger') {
                return;
            }
            for (let i = 0; i < fireNodes.length; i++) {
                const fh = fireNodes[i];
                const neighbors = adj[fh.node_id] || [];
                if (neighbors.some((edge) => edge.to === offId)) {
                    compromised.push(offId);
                    extraHazards.push({ node_id: offId, intensity: 1.5, spread_radius: 1 });
                    break;
                }
            }
        });

        if (extraHazards.length > 0) {
            propagate(extraHazards);
        }

        offlineNodes.forEach((offId) => {
            const key = String(offId);
            if (zones[key] === 'safe') {
                zones[key] = 'sensor_offline';
            }
        });

        // Dijkstra risk-weighted safe path
        let safePath = [];
        let pathDist = 0.0;
        let reachedExit = false;

        if (queryPathFromRoomId !== null && queryPathFromRoomId !== undefined && adj[queryPathFromRoomId]) {
            const dist = {};
            const prev = {};
            const unvisited = new Set();
            nodes.forEach((n) => {
                dist[n.id] = Infinity;
                unvisited.add(n.id);
            });
            dist[queryPathFromRoomId] = 0.0;
            let exitFound = null;

            while (unvisited.size > 0) {
                let minNode = null;
                let minDist = Infinity;
                unvisited.forEach((nid) => {
                    if (dist[nid] < minDist) {
                        minDist = dist[nid];
                        minNode = nid;
                    }
                });

                if (minNode === null || minDist === Infinity) break;
                unvisited.delete(minNode);

                const nodeObj = nodes.find((n) => n.id === minNode);
                if (nodeObj && (nodeObj.is_exit || nodeObj.is_assembly) && minNode !== queryPathFromRoomId) {
                    exitFound = minNode;
                    break;
                }

                (adj[minNode] || []).forEach((edge) => {
                    const neighbor = edge.to;
                    if (!unvisited.has(neighbor)) return;
                    const z = zones[String(neighbor)] || 'safe';
                    let penalty = 1.0;
                    if (z === 'danger') penalty = 1000.0;
                    else if (z === 'sensor_offline') penalty = 4.0;
                    else if (z === 'warning') penalty = 2.5;

                    const newDist = dist[minNode] + edge.dist * penalty;
                    if (newDist < dist[neighbor]) {
                        dist[neighbor] = newDist;
                        prev[neighbor] = minNode;
                    }
                });
            }

            if (exitFound !== null) {
                let curr = exitFound;
                safePath.push(curr);
                while (Object.prototype.hasOwnProperty.call(prev, curr)) {
                    curr = prev[curr];
                    safePath.push(curr);
                    if (curr === queryPathFromRoomId) break;
                }
                safePath.reverse();
                reachedExit = true;

                for (let i = 0; i < safePath.length - 1; i++) {
                    const u = safePath[i];
                    const v = safePath[i + 1];
                    const matchEdge = (adj[u] || []).find((e) => e.to === v);
                    if (matchEdge) pathDist += matchEdge.dist;
                }
            }
        }

        // Statistics
        const totalAgents = agents.length;
        let confirmed = 0;
        let unconfirmed = 0;
        let needsHelp = 0;
        let moving = 0;
        let atAssembly = 0;
        let offCampus = 0;
        let inDanger = 0;
        let inWarning = 0;
        let inSafe = 0;

        agents.forEach((a) => {
            if (a.needs_help) needsHelp++;
            const st = a.status || 'unconfirmed';
            if (st === 'in_selected_area' || st === 'needs_help') {
                confirmed++;
            } else if (st === 'moving') {
                confirmed++;
                moving++;
            } else if (st === 'at_assembly_point') {
                confirmed++;
                atAssembly++;
            } else if (st === 'evacuated_off_campus') {
                confirmed++;
                offCampus++;
            } else {
                unconfirmed++;
            }

            if (a.node_id) {
                const z = zones[String(a.node_id)] || 'safe';
                if (z === 'danger') inDanger++;
                else if (z === 'warning') inWarning++;
                else inSafe++;
            }
        });

        const confRate = totalAgents > 0 ? Math.round((confirmed / totalAgents) * 10000) / 100 : 0.0;

        return {
            status: 'success',
            engine_used: 'js_spatial_risk_v2',
            zones,
            compromised_blind_spots: compromised,
            safe_path: safePath,
            path_distance: Math.round(pathDist * 100) / 100,
            reached_exit: reachedExit,
            sensor_statuses: sensorStatuses,
            statistics: {
                total_agents: totalAgents,
                confirmed_agents: confirmed,
                unconfirmed_agents: unconfirmed,
                confirmation_rate: confRate,
                needs_help_count: needsHelp,
                moving_count: moving,
                at_assembly_count: atAssembly,
                evacuated_off_campus_count: offCampus,
                in_danger_zone_count: inDanger,
                in_warning_zone_count: inWarning,
                in_safe_zone_count: inSafe,
            },
        };
    }

    const exported = { evaluateSafetyGraph };
    if (typeof module !== 'undefined' && module.exports) {
        module.exports = exported;
    } else {
        globalScope.SpatialRiskEngine = exported;
    }
})(typeof window !== 'undefined' ? window : globalThis);
