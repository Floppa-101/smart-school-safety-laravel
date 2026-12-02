use crate::graph::SpatialGraph;
use std::collections::{HashMap, HashSet, VecDeque};

#[derive(Debug, Clone, Copy, PartialEq, Eq)]
pub enum ZoneStatus {
    Safe,
    Warning,
    Danger,
    SensorOffline,
}

impl ZoneStatus {
    pub fn as_str(&self) -> &'static str {
        match self {
            ZoneStatus::Safe => "safe",
            ZoneStatus::Warning => "warning",
            ZoneStatus::Danger => "danger",
            ZoneStatus::SensorOffline => "sensor_offline",
        }
    }
}

#[derive(Debug, Clone)]
pub struct Hazard {
    pub node_id: u32,
    pub intensity: f64,
    pub spread_radius: usize,
    pub is_fire: bool,
}

pub struct RiskAnalyzer;

impl RiskAnalyzer {
    pub fn evaluate_zones(graph: &SpatialGraph, hazards: &[Hazard]) -> HashMap<u32, ZoneStatus> {
        Self::evaluate_zones_with_sensors(graph, hazards, &[]).0
    }

    pub fn evaluate_zones_with_sensors(
        graph: &SpatialGraph,
        hazards: &[Hazard],
        offline_nodes: &[u32],
    ) -> (HashMap<u32, ZoneStatus>, Vec<u32>) {
        let mut zones = HashMap::new();
        for &node_id in graph.nodes.keys() {
            zones.insert(node_id, ZoneStatus::Safe);
        }

        let offline_set: HashSet<u32> = offline_nodes.iter().copied().collect();

        // Direct hazards
        Self::propagate_hazards(graph, hazards, &mut zones);

        // Adjacent fire-to-offline sensor compromise correlation
        let mut compromised = Vec::new();
        let fire_nodes: Vec<u32> = hazards
            .iter()
            .filter(|h| h.is_fire && graph.nodes.contains_key(&h.node_id))
            .map(|h| h.node_id)
            .collect();

        let mut extra_hazards = Vec::new();
        for &off_id in &offline_set {
            if !graph.nodes.contains_key(&off_id) || zones.get(&off_id) == Some(&ZoneStatus::Danger) {
                continue;
            }
            let adjacent_to_fire = fire_nodes.iter().any(|&fire_id| {
                graph
                    .get_neighbors(fire_id)
                    .iter()
                    .any(|&(neighbor, _)| neighbor == off_id)
            });
            if adjacent_to_fire {
                compromised.push(off_id);
                extra_hazards.push(Hazard {
                    node_id: off_id,
                    intensity: 1.5,
                    spread_radius: 1,
                    is_fire: false,
                });
            }
        }
        compromised.sort_unstable();

        if !extra_hazards.is_empty() {
            Self::propagate_hazards(graph, &extra_hazards, &mut zones);
        }

        // Remaining uncompromised offline sensors that are Safe become SensorOffline blind spots
        for &off_id in &offline_set {
            if graph.nodes.contains_key(&off_id) && zones.get(&off_id) == Some(&ZoneStatus::Safe) {
                zones.insert(off_id, ZoneStatus::SensorOffline);
            }
        }

        (zones, compromised)
    }

    fn propagate_hazards(
        graph: &SpatialGraph,
        hazards: &[Hazard],
        zones: &mut HashMap<u32, ZoneStatus>,
    ) {
        for hazard in hazards {
            if !graph.nodes.contains_key(&hazard.node_id) {
                continue;
            }
            zones.insert(hazard.node_id, ZoneStatus::Danger);

            let mut visited = HashSet::new();
            let mut queue = VecDeque::new();
            queue.push_back((hazard.node_id, 0usize));
            visited.insert(hazard.node_id);

            while let Some((curr, dist)) = queue.pop_front() {
                if dist < hazard.spread_radius {
                    for &(neighbor, _) in graph.get_neighbors(curr) {
                        if visited.insert(neighbor) {
                            queue.push_back((neighbor, dist + 1));
                            if zones.get(&neighbor) != Some(&ZoneStatus::Danger) {
                                zones.insert(neighbor, ZoneStatus::Warning);
                            }
                        }
                    }
                }
            }
        }
    }
}
