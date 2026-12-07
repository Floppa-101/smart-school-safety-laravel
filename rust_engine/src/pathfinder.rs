use crate::graph::SpatialGraph;
use crate::risk::ZoneStatus;
use std::cmp::Ordering;
use std::collections::{BinaryHeap, HashMap};

#[derive(Clone, PartialEq)]
struct State {
    cost: f64,
    node: u32,
}

impl Eq for State {}

impl Ord for State {
    fn cmp(&self, other: &Self) -> Ordering {
        other.cost.partial_cmp(&self.cost).unwrap_or(Ordering::Equal)
    }
}

impl PartialOrd for State {
    fn partial_cmp(&self, other: &Self) -> Option<Ordering> {
        Some(self.cmp(other))
    }
}

#[derive(Debug, Clone)]
pub struct SafePathResult {
    pub path: Vec<u32>,
    pub total_distance: f64,
    pub risk_score: f64,
    pub reached_exit: bool,
}

pub struct SafePathfinder;

impl SafePathfinder {
    pub fn find_evacuation_path(
        graph: &SpatialGraph,
        zones: &HashMap<u32, ZoneStatus>,
        start_node: u32,
    ) -> Option<SafePathResult> {
        if !graph.nodes.contains_key(&start_node) {
            return None;
        }

        let mut dist: HashMap<u32, f64> = HashMap::new();
        let mut prev: HashMap<u32, u32> = HashMap::new();
        let mut heap = BinaryHeap::new();

        dist.insert(start_node, 0.0);
        heap.push(State { cost: 0.0, node: start_node });

        let mut exit_reached: Option<u32> = None;

        while let Some(State { cost, node }) = heap.pop() {
            if let Some(node_info) = graph.nodes.get(&node) {
                if (node_info.is_exit || node_info.is_assembly) && node != start_node {
                    exit_reached = Some(node);
                    break;
                }
            }

            if cost > *dist.get(&node).unwrap_or(&f64::INFINITY) {
                continue;
            }

            for &(neighbor, edge_dist) in graph.get_neighbors(node) {
                if !edge_dist.is_finite() || edge_dist < 0.0 {
                    continue;
                }
                let zone = zones.get(&neighbor).unwrap_or(&ZoneStatus::Safe);
                let risk_multiplier = match zone {
                    ZoneStatus::Danger => 1000.0,
                    ZoneStatus::SensorOffline => 4.0,
                    ZoneStatus::Warning => 2.5,
                    ZoneStatus::Safe => 1.0,
                };

                let new_cost = cost + (edge_dist * risk_multiplier);
                if new_cost < *dist.get(&neighbor).unwrap_or(&f64::INFINITY) {
                    dist.insert(neighbor, new_cost);
                    prev.insert(neighbor, node);
                    heap.push(State { cost: new_cost, node: neighbor });
                }
            }
        }

        let target = exit_reached?;
        let mut path = vec![target];
        let mut curr = target;
        while let Some(&p) = prev.get(&curr) {
            path.push(p);
            if p == start_node {
                break;
            }
            curr = p;
        }
        path.reverse();

        let mut physical_dist = 0.0;
        let mut risk_score = 0.0;
        for i in 0..path.len().saturating_sub(1) {
            let from = path[i];
            let to = path[i + 1];
            for &(n, d) in graph.get_neighbors(from) {
                if n == to {
                    physical_dist += d;
                    let z = zones.get(&to).unwrap_or(&ZoneStatus::Safe);
                    let m = match z {
                        ZoneStatus::Danger => 5.0,
                        ZoneStatus::SensorOffline => 3.0,
                        ZoneStatus::Warning => 2.0,
                        ZoneStatus::Safe => 1.0,
                    };
                    risk_score += d * m;
                    break;
                }
            }
        }

        Some(SafePathResult {
            path,
            total_distance: physical_dist,
            risk_score,
            reached_exit: true,
        })
    }
}
