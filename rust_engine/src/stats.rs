use crate::risk::ZoneStatus;
use std::collections::HashMap;

#[derive(Debug, Clone)]
pub struct AgentRecord {
    pub user_id: u32,
    pub node_id: Option<u32>,
    pub status: String,
    pub needs_help: bool,
}

#[derive(Debug, Clone)]
pub struct SafetyStats {
    pub total_agents: usize,
    pub confirmed_agents: usize,
    pub unconfirmed_agents: usize,
    pub confirmation_rate: f64,
    pub needs_help_count: usize,
    pub moving_count: usize,
    pub at_assembly_count: usize,
    pub evacuated_off_campus_count: usize,
    pub in_danger_zone_count: usize,
    pub in_warning_zone_count: usize,
    pub in_safe_zone_count: usize,
}

pub struct StatsCalculator;

impl StatsCalculator {
    pub fn compute(
        agents: &[AgentRecord],
        zones: &HashMap<u32, ZoneStatus>,
    ) -> SafetyStats {
        let total = agents.len();
        let mut confirmed = 0;
        let mut unconfirmed = 0;
        let mut needs_help = 0;
        let mut moving = 0;
        let mut at_assembly = 0;
        let mut evacuated_off_campus = 0;

        let mut in_danger = 0;
        let mut in_warning = 0;
        let mut in_safe = 0;

        for agent in agents {
            if agent.needs_help {
                needs_help += 1;
            }

            match agent.status.as_str() {
                "in_selected_area" => confirmed += 1,
                "moving" => {
                    confirmed += 1;
                    moving += 1;
                }
                "at_assembly_point" => {
                    confirmed += 1;
                    at_assembly += 1;
                }
                "evacuated_off_campus" => {
                    confirmed += 1;
                    evacuated_off_campus += 1;
                }
                "needs_help" => confirmed += 1,
                _ => unconfirmed += 1,
            }

            if let Some(node_id) = agent.node_id {
                match zones.get(&node_id).unwrap_or(&ZoneStatus::Safe) {
                    ZoneStatus::Danger => in_danger += 1,
                    ZoneStatus::Warning => in_warning += 1,
                    ZoneStatus::Safe | ZoneStatus::SensorOffline => in_safe += 1,
                }
            }
        }

        let confirmation_rate = if total > 0 {
            (confirmed as f64 / total as f64) * 100.0
        } else {
            0.0
        };

        SafetyStats {
            total_agents: total,
            confirmed_agents: confirmed,
            unconfirmed_agents: unconfirmed,
            confirmation_rate,
            needs_help_count: needs_help,
            moving_count: moving,
            at_assembly_count: at_assembly,
            evacuated_off_campus_count: evacuated_off_campus,
            in_danger_zone_count: in_danger,
            in_warning_zone_count: in_warning,
            in_safe_zone_count: in_safe,
        }
    }
}
