use std::collections::HashMap;

#[derive(Debug, Clone)]
pub struct Node {
    pub id: u32,
    pub label: String,
    pub floor: i32,
    pub is_exit: bool,
    pub is_assembly: bool,
}

#[derive(Debug, Clone)]
pub struct Edge {
    pub from: u32,
    pub to: u32,
    pub distance: f64,
}

#[derive(Debug, Clone, Default)]
pub struct SpatialGraph {
    pub nodes: HashMap<u32, Node>,
    pub adjacency: HashMap<u32, Vec<(u32, f64)>>,
}

impl SpatialGraph {
    pub fn new() -> Self {
        Self {
            nodes: HashMap::new(),
            adjacency: HashMap::new(),
        }
    }

    pub fn add_node(&mut self, node: Node) {
        let id = node.id;
        self.nodes.insert(id, node);
        self.adjacency.entry(id).or_default();
    }

    pub fn add_edge(&mut self, edge: Edge, bidirectional: bool) {
        self.adjacency.entry(edge.from).or_default().push((edge.to, edge.distance));
        if bidirectional {
            self.adjacency.entry(edge.to).or_default().push((edge.from, edge.distance));
        }
    }

    pub fn get_neighbors(&self, node_id: u32) -> &[(u32, f64)] {
        self.adjacency.get(&node_id).map(|v| v.as_slice()).unwrap_or(&[])
    }
}
