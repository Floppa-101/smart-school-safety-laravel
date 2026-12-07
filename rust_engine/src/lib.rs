pub mod graph;
pub mod json_util;
pub mod pathfinder;
pub mod risk;
pub mod stats;

pub use graph::{Edge, Node, SpatialGraph};
pub use json_util::{JsonVal, SimpleJsonParser};
pub use pathfinder::{SafePathResult, SafePathfinder};
pub use risk::{Hazard, RiskAnalyzer, ZoneStatus};
pub use stats::{AgentRecord, SafetyStats, StatsCalculator};

#[cfg(test)]
mod tests {
    use super::*;

    #[test]
    fn test_json_parser_basic() {
        let input = r#"{"name": "test", "active": true, "count": 42, "items": [1, 2, false, null]}"#;
        let parsed = SimpleJsonParser::parse(input).expect("Should parse valid JSON");
        assert_eq!(parsed.get("name").and_then(|v| v.as_str()), Some("test"));
        assert_eq!(parsed.get("active").and_then(|v| v.as_bool()), Some(true));
        assert_eq!(parsed.get("count").and_then(|v| v.as_u32()), Some(42));
    }

    #[test]
    fn test_risk_propagation_and_evacuation() {
        let mut g = SpatialGraph::new();
        g.add_node(Node { id: 1, label: "R1".into(), floor: 1, is_exit: false, is_assembly: false });
        g.add_node(Node { id: 2, label: "Corridor".into(), floor: 1, is_exit: false, is_assembly: false });
        g.add_node(Node { id: 3, label: "Exit".into(), floor: 1, is_exit: true, is_assembly: false });

        g.add_edge(Edge { from: 1, to: 2, distance: 10.0 }, true);
        g.add_edge(Edge { from: 2, to: 3, distance: 15.0 }, true);

        let hazards = vec![Hazard { node_id: 1, intensity: 1.0, spread_radius: 1, is_fire: true }];
        let zones = RiskAnalyzer::evaluate_zones(&g, &hazards);

        assert_eq!(zones.get(&1), Some(&ZoneStatus::Danger));
        assert_eq!(zones.get(&2), Some(&ZoneStatus::Warning));
        assert_eq!(zones.get(&3), Some(&ZoneStatus::Safe));

        let path = SafePathfinder::find_evacuation_path(&g, &zones, 2).expect("Should find path");
        assert_eq!(path.path, vec![2, 3]);
        assert_eq!(path.total_distance, 15.0);
        assert!(path.reached_exit);
    }

    #[test]
    fn test_blind_spot_compromise_and_avoidance() {
        let mut g = SpatialGraph::new();
        g.add_node(Node { id: 1, label: "FireRoom".into(), floor: 1, is_exit: false, is_assembly: false });
        g.add_node(Node { id: 2, label: "OfflineAdj".into(), floor: 1, is_exit: false, is_assembly: false });
        g.add_node(Node { id: 3, label: "OfflineFar".into(), floor: 1, is_exit: false, is_assembly: false });
        g.add_node(Node { id: 4, label: "Start".into(), floor: 1, is_exit: false, is_assembly: false });
        g.add_node(Node { id: 5, label: "SafeBridge".into(), floor: 1, is_exit: false, is_assembly: false });
        g.add_node(Node { id: 6, label: "Exit".into(), floor: 1, is_exit: true, is_assembly: false });

        g.add_edge(Edge { from: 1, to: 2, distance: 10.0 }, true);
        g.add_edge(Edge { from: 4, to: 3, distance: 10.0 }, true);
        g.add_edge(Edge { from: 3, to: 6, distance: 10.0 }, true);
        g.add_edge(Edge { from: 4, to: 5, distance: 15.0 }, true);
        g.add_edge(Edge { from: 5, to: 6, distance: 15.0 }, true);

        let hazards = vec![Hazard { node_id: 1, intensity: 2.0, spread_radius: 1, is_fire: true }];
        let (zones, compromised) = RiskAnalyzer::evaluate_zones_with_sensors(&g, &hazards, &[2, 3]);

        assert_eq!(compromised, vec![2]);
        assert_eq!(zones.get(&2), Some(&ZoneStatus::Danger));
        assert_eq!(zones.get(&3), Some(&ZoneStatus::SensorOffline));

        // 4 -> 3 -> 6 weighted = 10*4 + 10 = 50 vs 4 -> 5 -> 6 weighted = 15 + 15 = 30
        let path = SafePathfinder::find_evacuation_path(&g, &zones, 4).expect("Should find safe route");
        assert_eq!(path.path, vec![4, 5, 6]);
    }

    #[test]
    fn test_stats_calculator_with_off_campus() {
        let mut zones = std::collections::HashMap::new();
        zones.insert(1, ZoneStatus::Danger);
        zones.insert(2, ZoneStatus::Safe);

        let agents = vec![
            AgentRecord { user_id: 1, node_id: Some(1), status: "in_selected_area".into(), needs_help: true },
            AgentRecord { user_id: 2, node_id: Some(2), status: "moving".into(), needs_help: false },
            AgentRecord { user_id: 3, node_id: None, status: "evacuated_off_campus".into(), needs_help: false },
            AgentRecord { user_id: 4, node_id: None, status: "unconfirmed".into(), needs_help: false },
        ];

        let stats = StatsCalculator::compute(&agents, &zones);
        assert_eq!(stats.total_agents, 4);
        assert_eq!(stats.confirmed_agents, 3);
        assert_eq!(stats.unconfirmed_agents, 1);
        assert_eq!(stats.needs_help_count, 1);
        assert_eq!(stats.evacuated_off_campus_count, 1);
        assert!((stats.confirmation_rate - 75.0).abs() < 0.1);
    }

    #[test]
    fn test_json_parser_edge_cases() {
        assert!(SimpleJsonParser::parse("").is_err());
        assert!(SimpleJsonParser::parse("{bad}").is_err());
        assert!(SimpleJsonParser::parse(r#"{"a":1} trailing"#).is_err());
        assert!(SimpleJsonParser::parse(r#"{"x":1e999}"#).is_err());

        let neg = SimpleJsonParser::parse(r#"{"id": -5, "floor": -2}"#).unwrap();
        assert_eq!(neg.get("id").and_then(|v| v.as_u32()), None);
        assert_eq!(neg.get("floor").and_then(|v| v.as_i32()), Some(-2));
    }

    #[test]
    fn test_empty_graph_and_invalid_edges() {
        let mut g = SpatialGraph::new();
        let (zones, comp) = RiskAnalyzer::evaluate_zones_with_sensors(&g, &[], &[]);
        assert!(zones.is_empty());
        assert!(comp.is_empty());
        assert!(SafePathfinder::find_evacuation_path(&g, &zones, 999).is_none());

        g.add_node(Node { id: 1, label: "A".into(), floor: -1, is_exit: false, is_assembly: false });
        g.add_node(Node { id: 2, label: "Exit".into(), floor: 1, is_exit: true, is_assembly: false });
        g.add_edge(Edge { from: 1, to: 2, distance: -5.0 }, true);
        let (zones2, _) = RiskAnalyzer::evaluate_zones_with_sensors(&g, &[], &[]);
        assert!(SafePathfinder::find_evacuation_path(&g, &zones2, 1).is_none());
    }

    #[test]
    fn test_high_load_graph_performance() {
        let mut g = SpatialGraph::new();
        for i in 1..=500u32 {
            g.add_node(Node {
                id: i,
                label: format!("R{}", i),
                floor: (i / 50) as i32,
                is_exit: i == 500,
                is_assembly: false,
            });
            if i > 1 {
                g.add_edge(Edge { from: i - 1, to: i, distance: 5.0 }, true);
            }
        }
        let hazards = vec![Hazard { node_id: 250, intensity: 2.0, spread_radius: 2, is_fire: true }];
        let (zones, _) = RiskAnalyzer::evaluate_zones_with_sensors(&g, &hazards, &[251]);
        assert_eq!(zones.get(&250), Some(&ZoneStatus::Danger));
        assert_eq!(zones.get(&251), Some(&ZoneStatus::Danger));
        let path = SafePathfinder::find_evacuation_path(&g, &zones, 1).expect("Path should exist");
        assert_eq!(path.path.len(), 500);
        assert!(path.reached_exit);
    }
}
