use spatial_risk_engine::graph::{Edge, Node, SpatialGraph};
use spatial_risk_engine::json_util::SimpleJsonParser;
use spatial_risk_engine::pathfinder::SafePathfinder;
use spatial_risk_engine::risk::{Hazard, RiskAnalyzer};
use spatial_risk_engine::stats::{AgentRecord, StatsCalculator};
use std::env;
use std::fs;
use std::io::{self, Read};

fn print_help() {
    println!("Universal Spatial Risk Engine v2.0.0");
    println!("Usage:");
    println!("  spatial_risk_engine --input <file.json>");
    println!("  spatial_risk_engine --json '<json_string>'");
    println!("  spatial_risk_engine (reads JSON from standard input)");
    println!("  spatial_risk_engine --version");
}

fn main() {
    let args: Vec<String> = env::args().collect();

    if args.iter().any(|a| a == "--version" || a == "-v") {
        println!("spatial_risk_engine 2.0.0");
        return;
    }

    if args.iter().any(|a| a == "--help" || a == "-h") {
        print_help();
        return;
    }

    let mut input_content = String::new();

    let mut i = 1;
    while i < args.len() {
        if args[i] == "--input" || args[i] == "-i" {
            if i + 1 < args.len() {
                match fs::read_to_string(&args[i + 1]) {
                    Ok(content) => input_content = content,
                    Err(e) => {
                        let msg = format!("Failed to read file: {}", e).replace('\\', "\\\\").replace('"', "\\\"");
                        println!("{{\"status\":\"error\",\"message\":\"{}\"}}", msg);
                        return;
                    }
                }
                i += 1;
            }
        } else if args[i] == "--json" || args[i] == "-j" {
            if i + 1 < args.len() {
                input_content = args[i + 1].clone();
                i += 1;
            }
        }
        i += 1;
    }

    if input_content.is_empty() {
        let _ = io::stdin().read_to_string(&mut input_content);
    }

    if input_content.trim().is_empty() {
        println!("{{\"status\":\"error\",\"message\":\"No input provided\"}}");
        return;
    }

    match process_engine_payload(&input_content) {
        Ok(json_output) => println!("{}", json_output),
        Err(err_msg) => {
            println!("{{\"status\":\"error\",\"message\":\"{}\"}}", err_msg.replace('\"', "\\\""));
        }
    }
}

fn process_engine_payload(input: &str) -> Result<String, String> {
    let root = SimpleJsonParser::parse(input)?;
    if root.as_object().is_none() {
        return Err("Root JSON value must be an object".to_string());
    }
    let mut graph = SpatialGraph::new();

    if let Some(nodes_arr) = root.get("nodes").and_then(|v| v.as_array()) {
        for n_val in nodes_arr {
            let id = n_val.get("id").and_then(|v| v.as_u32()).unwrap_or(0);
            let label = n_val.get("label").and_then(|v| v.as_str()).unwrap_or("").to_string();
            let floor = n_val.get("floor").and_then(|v| v.as_i32()).unwrap_or(1);
            let is_exit = n_val.get("is_exit").and_then(|v| v.as_bool()).unwrap_or(false);
            let is_assembly = n_val.get("is_assembly").and_then(|v| v.as_bool()).unwrap_or(false);

            graph.add_node(Node {
                id,
                label,
                floor,
                is_exit,
                is_assembly,
            });
        }
    }

    if let Some(edges_arr) = root.get("edges").and_then(|v| v.as_array()) {
        for e_val in edges_arr {
            let from = e_val.get("from").and_then(|v| v.as_u32()).unwrap_or(0);
            let to = e_val.get("to").and_then(|v| v.as_u32()).unwrap_or(0);
            let distance = e_val
                .get("distance")
                .and_then(|v| v.as_f64())
                .filter(|d| d.is_finite() && *d >= 0.0)
                .unwrap_or(10.0);
            let bidirectional = e_val.get("bidirectional").and_then(|v| v.as_bool()).unwrap_or(true);

            graph.add_edge(Edge { from, to, distance }, bidirectional);
        }
    }

    let mut hazards = Vec::new();
    if let Some(hazards_arr) = root.get("hazards").and_then(|v| v.as_array()) {
        for h_val in hazards_arr {
            let node_id = h_val.get("node_id").and_then(|v| v.as_u32()).unwrap_or(0);
            let intensity = h_val.get("intensity").and_then(|v| v.as_f64()).unwrap_or(1.0);
            let spread_radius = h_val
                .get("spread_radius")
                .and_then(|v| v.as_f64())
                .filter(|r| r.is_finite() && *r >= 0.0)
                .map(|r| (r as usize).min(graph.nodes.len()))
                .unwrap_or(1);
            let is_fire = h_val.get("is_fire").and_then(|v| v.as_bool()).unwrap_or(false);

            hazards.push(Hazard {
                node_id,
                intensity,
                spread_radius,
                is_fire,
            });
        }
    }

    let mut offline_nodes = Vec::new();
    if let Some(off_arr) = root.get("offline_nodes").and_then(|v| v.as_array()) {
        for o_val in off_arr {
            if let Some(id) = o_val.as_u32() {
                offline_nodes.push(id);
            }
        }
    }

    let mut agents = Vec::new();
    if let Some(agents_arr) = root.get("agents").and_then(|v| v.as_array()) {
        for a_val in agents_arr {
            let user_id = a_val.get("user_id").and_then(|v| v.as_u32()).unwrap_or(0);
            let node_id = a_val.get("node_id").and_then(|v| v.as_u32());
            let status = a_val.get("status").and_then(|v| v.as_str()).unwrap_or("unconfirmed").to_string();
            let needs_help = a_val.get("needs_help").and_then(|v| v.as_bool()).unwrap_or(false);

            agents.push(AgentRecord {
                user_id,
                node_id,
                status,
                needs_help,
            });
        }
    }

    let (zones, compromised) = RiskAnalyzer::evaluate_zones_with_sensors(&graph, &hazards, &offline_nodes);
    let query_from = root.get("query_path_from").and_then(|v| v.as_u32());
    let path_result = query_from.and_then(|start| SafePathfinder::find_evacuation_path(&graph, &zones, start));
    let stats = StatsCalculator::compute(&agents, &zones);

    let mut zone_entries = Vec::new();
    for (node_id, zone_status) in &zones {
        zone_entries.push(format!("\"{}\":\"{}\"", node_id, zone_status.as_str()));
    }
    zone_entries.sort();
    let zones_json = format!("{{{}}}", zone_entries.join(","));

    let compromised_nums: Vec<String> = compromised.iter().map(|n| n.to_string()).collect();
    let compromised_json = format!("[{}]", compromised_nums.join(","));

    let (path_json, dist_val, reached_exit) = match path_result {
        Some(res) => {
            let path_nums: Vec<String> = res.path.iter().map(|n| n.to_string()).collect();
            (format!("[{}]", path_nums.join(",")), res.total_distance, res.reached_exit)
        }
        None => ("[]".to_string(), 0.0, false),
    };

    Ok(format!(
        "{{\"status\":\"success\",\"zones\":{},\"compromised_blind_spots\":{},\"safe_path\":{},\"path_distance\":{:.2},\"reached_exit\":{},\"statistics\":{{\"total_agents\":{},\"confirmed_agents\":{},\"unconfirmed_agents\":{},\"confirmation_rate\":{:.2},\"needs_help_count\":{},\"moving_count\":{},\"at_assembly_count\":{},\"evacuated_off_campus_count\":{},\"in_danger_zone_count\":{},\"in_warning_zone_count\":{},\"in_safe_zone_count\":{}}}}}",
        zones_json,
        compromised_json,
        path_json,
        dist_val,
        reached_exit,
        stats.total_agents,
        stats.confirmed_agents,
        stats.unconfirmed_agents,
        stats.confirmation_rate,
        stats.needs_help_count,
        stats.moving_count,
        stats.at_assembly_count,
        stats.evacuated_off_campus_count,
        stats.in_danger_zone_count,
        stats.in_warning_zone_count,
        stats.in_safe_zone_count
    ))
}
