use serde::Deserialize;
use serialport::{SerialPort, SerialPortType};
use std::env;
use std::io::{self, BufRead, Read};
use std::sync::mpsc;
use std::thread;
use std::time::{Duration, Instant};

#[derive(Debug, Clone)]
struct Config {
    port: Option<String>,
    baud: u32,
    url: String,
    token: Option<String>,
    poll_ms: u64,
    list_ports: bool,
    mock: bool,
}

#[derive(Debug, Deserialize)]
struct HardwareStatusResponse {
    active: bool,
    #[serde(default)]
    hardware_triggered: bool,
}

#[derive(Debug, Deserialize)]
struct HardwareTriggerResponse {
    #[serde(default)]
    triggered: bool,
    #[serde(default)]
    already_active: bool,
    incident_id: Option<u64>,
}

#[derive(Debug, Clone, Copy, PartialEq, Eq)]
enum SerialEvent {
    Trigger,
    StateAlert,
    StateNormal,
    Other,
}

#[derive(Debug, Clone, Copy, PartialEq, Eq)]
enum SyncAction {
    None,
    SendReset,
    SendAlert,
}

fn parse_serial_line(line: &str) -> SerialEvent {
    let trimmed = line.trim();
    if trimmed.eq_ignore_ascii_case("EVENT:TRIGGER") || trimmed.eq_ignore_ascii_case("TRIGGER") {
        SerialEvent::Trigger
    } else if trimmed.eq_ignore_ascii_case("STATE:ALERT") {
        SerialEvent::StateAlert
    } else if trimmed.eq_ignore_ascii_case("STATE:NORMAL") {
        SerialEvent::StateNormal
    } else {
        SerialEvent::Other
    }
}

fn decide_sync_action(
    laravel_active: bool,
    hardware_triggered: bool,
    arduino_alert: bool,
    pending_trigger: bool,
) -> SyncAction {
    if !laravel_active && arduino_alert && !pending_trigger {
        SyncAction::SendReset
    } else if laravel_active && hardware_triggered && !arduino_alert && !pending_trigger {
        SyncAction::SendAlert
    } else {
        SyncAction::None
    }
}

fn parse_args() -> Config {
    let mut cfg = Config {
        port: env::var("ARDUINO_PORT").ok().filter(|s| !s.trim().is_empty()),
        baud: 9600,
        url: env::var("SAFETY_APP_URL")
            .ok()
            .filter(|s| !s.trim().is_empty())
            .unwrap_or_else(|| "http://127.0.0.1:8000".to_string()),
        token: env::var("HARDWARE_API_TOKEN")
            .ok()
            .filter(|s| !s.trim().is_empty()),
        poll_ms: 500,
        list_ports: false,
        mock: false,
    };

    let mut args = env::args().skip(1);
    while let Some(arg) = args.next() {
        match arg.as_str() {
            "--port" => cfg.port = args.next(),
            "--baud" => {
                if let Some(v) = args.next() {
                    if let Ok(b) = v.parse::<u32>() {
                        cfg.baud = b;
                    }
                }
            }
            "--url" => {
                if let Some(v) = args.next() {
                    cfg.url = v;
                }
            }
            "--token" => cfg.token = args.next(),
            "--poll-ms" => {
                if let Some(v) = args.next() {
                    if let Ok(ms) = v.parse::<u64>() {
                        cfg.poll_ms = ms.max(100);
                    }
                }
            }
            "--list-ports" => cfg.list_ports = true,
            "--mock" => cfg.mock = true,
            "--help" | "-h" => {
                println!(
                    "Usage: hardware_bridge [--port COMx] [--baud 9600] [--url http://127.0.0.1:8000] [--token SECRET] [--poll-ms 500] [--list-ports] [--mock]"
                );
                std::process::exit(0);
            }
            _ => {}
        }
    }
    cfg.url = cfg.url.trim_end_matches('/').to_string();
    cfg
}

fn detect_arduino_port() -> Option<String> {
    let ports = serialport::available_ports().ok()?;
    for p in &ports {
        if let SerialPortType::UsbPort(info) = &p.port_type {
            // Arduino (0x2341, 0x2A03), CH340 (0x1A86), CP210x (0x10C4), FTDI (0x0403)
            if matches!(info.vid, 0x2341 | 0x2A03 | 0x1A86 | 0x10C4 | 0x0403) {
                return Some(p.port_name.clone());
            }
        }
    }
    if ports.len() == 1 {
        return Some(ports[0].port_name.clone());
    }
    None
}

fn fetch_status(agent: &ureq::Agent, cfg: &Config) -> Result<HardwareStatusResponse, String> {
    let endpoint = format!("{}/api/hardware/status", cfg.url);
    let mut req = agent.get(&endpoint);
    if let Some(tok) = &cfg.token {
        req = req.set("X-Hardware-Token", tok);
    }
    let resp = req.call().map_err(|e| e.to_string())?;
    resp.into_json::<HardwareStatusResponse>()
        .map_err(|e| e.to_string())
}

fn post_trigger(agent: &ureq::Agent, cfg: &Config) -> Result<HardwareTriggerResponse, String> {
    let endpoint = format!("{}/api/hardware/trigger", cfg.url);
    let mut req = agent.post(&endpoint);
    if let Some(tok) = &cfg.token {
        req = req.set("X-Hardware-Token", tok);
    }
    let resp = req
        .send_json(serde_json::json!({
            "device_id": "ARDUINO-MEGA-2560",
            "source": "hardware_button"
        }))
        .map_err(|e| e.to_string())?;
    resp.into_json::<HardwareTriggerResponse>()
        .map_err(|e| e.to_string())
}

fn send_serial_cmd(port: &mut dyn SerialPort, cmd: &[u8]) -> io::Result<()> {
    port.write_all(cmd)?;
    port.flush()
}

fn run_mock_mode(agent: &ureq::Agent, cfg: &Config) {
    println!(
        "[BRIDGE:MOCK] Connected to {}. Type TRIGGER, STATE:NORMAL, STATE:ALERT, or QUIT.",
        cfg.url
    );
    let (tx, rx) = mpsc::channel::<String>();
    thread::spawn(move || {
        let stdin = io::stdin();
        for line in stdin.lock().lines().map_while(Result::ok) {
            if tx.send(line).is_err() {
                break;
            }
        }
    });

    let mut arduino_alert = false;
    let mut pending_trigger = false;
    let poll_interval = Duration::from_millis(cfg.poll_ms);
    let mut last_poll = Instant::now() - poll_interval;

    loop {
        while let Ok(line) = rx.try_recv() {
            let trimmed = line.trim();
            if trimmed.eq_ignore_ascii_case("QUIT") || trimmed.eq_ignore_ascii_case("EXIT") {
                return;
            }
            match parse_serial_line(trimmed) {
                SerialEvent::Trigger => {
                    arduino_alert = true;
                    match post_trigger(agent, cfg) {
                        Ok(res) => {
                            pending_trigger = false;
                            println!(
                                "[BRIDGE:MOCK] Trigger POST ok: incident_id={:?} triggered={} already_active={}",
                                res.incident_id, res.triggered, res.already_active
                            );
                        }
                        Err(e) => {
                            pending_trigger = true;
                            eprintln!("[BRIDGE:MOCK] Trigger POST failed (will retry): {}", e);
                        }
                    }
                }
                SerialEvent::StateAlert => arduino_alert = true,
                SerialEvent::StateNormal => arduino_alert = false,
                SerialEvent::Other => {}
            }
        }

        if last_poll.elapsed() >= poll_interval {
            last_poll = Instant::now();
            if pending_trigger {
                if let Ok(res) = post_trigger(agent, cfg) {
                    pending_trigger = false;
                    println!(
                        "[BRIDGE:MOCK] Retried trigger POST ok: incident_id={:?}",
                        res.incident_id
                    );
                }
            }
            if let Ok(st) = fetch_status(agent, cfg) {
                match decide_sync_action(st.active, st.hardware_triggered, arduino_alert, pending_trigger) {
                    SyncAction::SendReset => {
                        println!("[BRIDGE:MOCK] -> Arduino: RESET");
                        arduino_alert = false;
                    }
                    SyncAction::SendAlert => {
                        println!("[BRIDGE:MOCK] -> Arduino: ALERT");
                        arduino_alert = true;
                    }
                    SyncAction::None => {}
                }
            }
        }
        thread::sleep(Duration::from_millis(50));
    }
}

fn run_serial_session(agent: &ureq::Agent, cfg: &Config, port_name: &str) -> Result<(), String> {
    println!(
        "[BRIDGE] Opening {} @ {} baud -> {}",
        port_name, cfg.baud, cfg.url
    );
    let mut port = serialport::new(port_name, cfg.baud)
        .timeout(Duration::from_millis(100))
        .open()
        .map_err(|e| format!("open failed: {}", e))?;

    // Wait for Arduino Mega 2560 bootloader after DTR reset
    thread::sleep(Duration::from_millis(2200));

    let mut arduino_alert = false;
    let mut pending_trigger = false;

    match fetch_status(agent, cfg) {
        Ok(st) => {
            if st.active {
                let _ = send_serial_cmd(&mut *port, b"ALERT\n");
                arduino_alert = true;
                println!("[BRIDGE] Initial sync: Laravel ACTIVE -> sent ALERT");
            } else {
                let _ = send_serial_cmd(&mut *port, b"RESET\n");
                arduino_alert = false;
                println!("[BRIDGE] Initial sync: Laravel NORMAL -> sent RESET");
            }
        }
        Err(e) => {
            eprintln!("[BRIDGE] Initial status check failed: {}", e);
        }
    }

    let poll_interval = Duration::from_millis(cfg.poll_ms);
    let mut last_poll = Instant::now();
    let mut line_buf = String::new();
    let mut read_buf = [0u8; 64];

    loop {
        match port.read(&mut read_buf) {
            Ok(n) if n > 0 => {
                for &b in &read_buf[..n] {
                    if b == b'\n' || b == b'\r' {
                        if !line_buf.is_empty() {
                            let event = parse_serial_line(&line_buf);
                            match event {
                                SerialEvent::Trigger => {
                                    arduino_alert = true;
                                    match post_trigger(agent, cfg) {
                                        Ok(res) => {
                                            pending_trigger = false;
                                            println!(
                                                "[BRIDGE] Hardware trigger -> Laravel incident_id={:?} triggered={} already_active={}",
                                                res.incident_id, res.triggered, res.already_active
                                            );
                                        }
                                        Err(e) => {
                                            pending_trigger = true;
                                            eprintln!(
                                                "[BRIDGE] Trigger POST failed (will retry): {}",
                                                e
                                            );
                                        }
                                    }
                                }
                                SerialEvent::StateAlert => {
                                    arduino_alert = true;
                                    println!("[BRIDGE] Arduino -> STATE:ALERT");
                                }
                                SerialEvent::StateNormal => {
                                    arduino_alert = false;
                                    println!("[BRIDGE] Arduino -> STATE:NORMAL");
                                }
                                SerialEvent::Other => {
                                    println!("[BRIDGE] Arduino -> {}", line_buf.trim());
                                }
                            }
                            line_buf.clear();
                        }
                    } else if line_buf.len() < 128 {
                        line_buf.push(b as char);
                    }
                }
            }
            Ok(_) => {}
            Err(ref e) if e.kind() == io::ErrorKind::TimedOut => {}
            Err(e) => return Err(format!("serial read error: {}", e)),
        }

        if last_poll.elapsed() >= poll_interval {
            last_poll = Instant::now();

            if pending_trigger {
                match post_trigger(agent, cfg) {
                    Ok(res) => {
                        pending_trigger = false;
                        println!(
                            "[BRIDGE] Retried hardware trigger -> incident_id={:?} triggered={} already_active={}",
                            res.incident_id, res.triggered, res.already_active
                        );
                    }
                    Err(e) => {
                        eprintln!("[BRIDGE] Trigger retry failed: {}", e);
                    }
                }
            }

            match fetch_status(agent, cfg) {
                Ok(st) => match decide_sync_action(
                    st.active,
                    st.hardware_triggered,
                    arduino_alert,
                    pending_trigger,
                ) {
                    SyncAction::SendReset => {
                        println!("[BRIDGE] Laravel resolved -> sending RESET to Arduino");
                        if let Err(e) = send_serial_cmd(&mut *port, b"RESET\n") {
                            return Err(format!("serial write RESET error: {}", e));
                        }
                    }
                    SyncAction::SendAlert => {
                        println!("[BRIDGE] Laravel active -> re-syncing ALERT to Arduino");
                        if let Err(e) = send_serial_cmd(&mut *port, b"ALERT\n") {
                            return Err(format!("serial write ALERT error: {}", e));
                        }
                    }
                    SyncAction::None => {}
                },
                Err(e) => {
                    eprintln!("[BRIDGE] Status poll error: {}", e);
                }
            }
        }
    }
}

fn main() {
    let cfg = parse_args();

    if cfg.list_ports {
        match serialport::available_ports() {
            Ok(ports) if ports.is_empty() => println!("No serial ports detected."),
            Ok(ports) => {
                for p in ports {
                    println!("{} ({:?})", p.port_name, p.port_type);
                }
            }
            Err(e) => eprintln!("Error listing ports: {}", e),
        }
        return;
    }

    let agent = ureq::AgentBuilder::new()
        .timeout(Duration::from_secs(3))
        .build();

    if cfg.mock {
        run_mock_mode(&agent, &cfg);
        return;
    }

    loop {
        let port_name = match &cfg.port {
            Some(p) => p.clone(),
            None => match detect_arduino_port() {
                Some(p) => p,
                None => {
                    eprintln!("[BRIDGE] Waiting for Arduino Mega 2560 COM port...");
                    thread::sleep(Duration::from_secs(2));
                    continue;
                }
            },
        };

        if let Err(e) = run_serial_session(&agent, &cfg, &port_name) {
            eprintln!("[BRIDGE] Session ended ({}): reconnecting in 2s...", e);
            thread::sleep(Duration::from_secs(2));
        }
    }
}

#[cfg(test)]
mod tests {
    use super::*;

    #[test]
    fn parses_arduino_serial_lines() {
        assert_eq!(parse_serial_line("EVENT:TRIGGER\r\n"), SerialEvent::Trigger);
        assert_eq!(parse_serial_line("STATE:ALERT\n"), SerialEvent::StateAlert);
        assert_eq!(parse_serial_line("STATE:NORMAL"), SerialEvent::StateNormal);
        assert_eq!(parse_serial_line("DEBUG:HELLO"), SerialEvent::Other);
    }

    #[test]
    fn sync_decision_resets_when_laravel_resolved() {
        assert_eq!(
            decide_sync_action(false, false, true, false),
            SyncAction::SendReset
        );
        assert_eq!(
            decide_sync_action(false, false, true, true),
            SyncAction::None
        );
        assert_eq!(
            decide_sync_action(true, true, false, false),
            SyncAction::SendAlert
        );
        assert_eq!(
            decide_sync_action(true, true, true, false),
            SyncAction::None
        );
        assert_eq!(
            decide_sync_action(false, false, false, false),
            SyncAction::None
        );
    }
}
