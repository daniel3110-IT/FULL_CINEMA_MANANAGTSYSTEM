//! Container registry v2 — services, 3 main groups, subgroups, discovery match (Rev. 86).
//!
//! Reads `container_registry.json` (data only — unchanged since Rev. 85).
//! Single source of truth for grouping, descriptions and dependencies.

use serde::Deserialize;
use std::collections::HashMap;
use std::path::{Path, PathBuf};

use crate::paths;

/// Compose projects owned by this dev workstation (discovery filter).
/// Rev. 87: the obsolete quick-dev project (`cinehaus-quickdev`) was removed.
/// Rev. 88: added `cinemagsys-dev` / `cinemagsys-` — the actual stack prefix.
pub const PROJECT_LABELS: [&str; 4] = [
    "cinehaus-dev",
    "cinehaus-apps",
    "cinemagsys-dev",
    "cinemagsys-apps",
];
pub const NAME_PREFIXES: [&str; 3] = ["cinehaus-", "cinemagsys-", "sim-"];

fn d_group() -> String {
    "simulation".into()
}
fn d_subgroup() -> String {
    "new".into()
}
fn d_stack() -> String {
    "dev".into()
}
fn d_project() -> String {
    "cinemagsys-dev".into()
}
fn d_compose_file() -> String {
    "docker-compose.yml".into()
}
fn d_tier() -> String {
    "tool".into()
}
fn d_true() -> bool {
    true
}

/// One registry entry (v2 — additive over the legacy v1 schema).
#[derive(Debug, Clone, Deserialize)]
pub struct Service {
    pub id: String,
    #[serde(default)]
    pub label: String,
    #[serde(default)]
    pub description: String,
    #[serde(default = "d_group")]
    pub group: String,
    #[serde(default = "d_subgroup")]
    pub subgroup: String,
    #[serde(default = "d_stack")]
    pub stack: String,
    #[serde(default = "d_project")]
    pub project: String,
    #[serde(default = "d_compose_file")]
    #[allow(dead_code)] // registry-schema parity (read by --sync-registry docs)
    pub compose_file: String,
    #[serde(default)]
    pub compose_service: String,
    #[serde(default)]
    pub container_name: String,
    #[serde(default)]
    pub extra_containers: Vec<String>,
    #[serde(default)]
    pub profile: Option<String>,
    #[serde(default = "d_tier")]
    #[allow(dead_code)] // registry-schema parity (CORE/TOOL/INT tiers)
    pub tier: String,
    #[serde(default = "d_true")]
    pub default_on: bool,
    #[serde(default)]
    pub locked: bool,
    #[serde(default)]
    pub core_preset: bool,
    #[serde(default)]
    pub depends_on: Vec<String>,
    #[serde(default)]
    pub endpoint: String,
    #[serde(default)]
    pub image: String,
    #[serde(default)]
    pub volumes_text: String,
    #[serde(default)]
    pub health_text: String,
}

impl Service {
    /// Compose service name — defaults to the registry id.
    pub fn compose_service_name(&self) -> &str {
        if self.compose_service.is_empty() {
            &self.id
        } else {
            &self.compose_service
        }
    }
}

#[derive(Debug, Clone)]
pub struct GroupDef {
    pub id: String,
    pub title: String,
    pub subgroups: Vec<(String, String)>,
}

#[derive(Deserialize)]
struct RawGroup {
    id: String,
    title: String,
    #[serde(default)]
    subgroups: Vec<Vec<String>>,
}

#[derive(Deserialize)]
struct RawRegistry {
    #[serde(default)]
    groups: Vec<RawGroup>,
    #[serde(default)]
    services: Vec<Service>,
}

/// Static registry plus runtime container matching (headless, testable).
#[derive(Debug, Clone)]
pub struct Registry {
    pub path: PathBuf,
    pub groups: Vec<GroupDef>,
    pub services: HashMap<String, Service>,
    insertion_order: Vec<String>,
    group_ids: Vec<String>,
    #[allow(dead_code)] // parity lookup (see subgroup_title)
    sg_titles: HashMap<String, String>,
}

impl Registry {
    pub fn load() -> Result<Self, String> {
        Self::load_from(&paths::registry_file())
    }

    pub fn load_from(path: &Path) -> Result<Self, String> {
        let text = std::fs::read_to_string(path)
            .map_err(|e| format!("registry not readable ({}): {e}", path.display()))?;
        let raw: RawRegistry =
            serde_json::from_str(&text).map_err(|e| format!("registry invalid: {e}"))?;
        let groups: Vec<GroupDef> = raw
            .groups
            .into_iter()
            .map(|g| GroupDef {
                id: g.id,
                title: g.title,
                subgroups: g
                    .subgroups
                    .into_iter()
                    .filter_map(|s| {
                        if s.len() >= 2 {
                            Some((s[0].clone(), s[1].clone()))
                        } else {
                            None
                        }
                    })
                    .collect(),
            })
            .collect();
        let group_ids: Vec<String> = groups.iter().map(|g| g.id.clone()).collect();
        let mut sg_titles = HashMap::new();
        for g in &groups {
            for (sg, title) in &g.subgroups {
                sg_titles.insert(sg.clone(), title.clone());
            }
        }
        let insertion_order: Vec<String> = raw.services.iter().map(|s| s.id.clone()).collect();
        let services: HashMap<String, Service> =
            raw.services.into_iter().map(|s| (s.id.clone(), s)).collect();
        Ok(Self {
            path: path.to_path_buf(),
            groups,
            services,
            insertion_order,
            group_ids,
            sg_titles,
        })
    }

    /// All services in JSON insertion order.
    pub fn all(&self) -> Vec<&Service> {
        self.insertion_order
            .iter()
            .filter_map(|id| self.services.get(id))
            .collect()
    }

    /// Registry order rendered as group order -> subgroup order -> JSON order.
    pub fn ordered(&self) -> Vec<&Service> {
        let gidx: HashMap<&str, usize> = self
            .group_ids
            .iter()
            .enumerate()
            .map(|(i, g)| (g.as_str(), i))
            .collect();
        let mut sgidx: HashMap<&str, usize> = HashMap::new();
        for g in &self.groups {
            for (i, (sg, _t)) in g.subgroups.iter().enumerate() {
                sgidx.insert(sg.as_str(), i);
            }
        }
        let mut list = self.all();
        list.sort_by_key(|s| {
            (
                *gidx.get(s.group.as_str()).unwrap_or(&99),
                *sgidx.get(s.subgroup.as_str()).unwrap_or(&99),
            )
        });
        list
    }

    #[allow(dead_code)] // parity API (legacy registry helpers)
    pub fn group_title(&self, gid: &str) -> String {
        self.groups
            .iter()
            .find(|g| g.id == gid)
            .map(|g| g.title.clone())
            .unwrap_or_else(|| gid.to_string())
    }

    #[allow(dead_code)] // parity API (legacy registry helpers)
    pub fn subgroup_title(&self, sgid: &str) -> String {
        self.sg_titles
            .get(sgid)
            .cloned()
            .unwrap_or_else(|| sgid.to_string())
    }

    pub fn services_in_group(&self, gid: &str) -> Vec<&Service> {
        self.ordered().into_iter().filter(|s| s.group == gid).collect()
    }

    pub fn services_in_subgroup(&self, gid: &str, sgid: &str) -> Vec<&Service> {
        self.ordered()
            .into_iter()
            .filter(|s| s.group == gid && s.subgroup == sgid)
            .collect()
    }

    #[allow(dead_code)] // parity API (legacy registry helpers)
    pub fn by_stack(&self, stack: &str) -> Vec<&Service> {
        self.ordered().into_iter().filter(|s| s.stack == stack).collect()
    }

    /// Map a live container to its registry entry (name first, then project).
    pub fn classify(&self, name: &str, project: &str, compose_service: &str) -> Option<&Service> {
        for svc in self.all() {
            if !name.is_empty() && svc.container_name == name {
                return Some(svc);
            }
            if !name.is_empty() && svc.extra_containers.iter().any(|c| c == name) {
                return Some(svc);
            }
        }
        if !project.is_empty() && !compose_service.is_empty() {
            for svc in self.all() {
                if svc.project == project && svc.compose_service_name() == compose_service {
                    return Some(svc);
                }
            }
        }
        None
    }

    /// True when a container belongs to this dev workstation's stacks.
    pub fn is_ours(&self, name: &str, project: &str) -> bool {
        if PROJECT_LABELS.contains(&project) {
            return true;
        }
        NAME_PREFIXES.iter().any(|prefix| name.starts_with(prefix))
    }

    /// Pseudo entry for an unregistered container (Unassigned / New bucket).
    pub fn make_unassigned(&self, name: &str, labels: &HashMap<String, String>) -> Service {
        let hint = labels.get("cinehaus.group").cloned().unwrap_or_default();
        let mut guess = "unassigned".to_string();
        if name.starts_with("sim-") {
            guess = "simulation".to_string();
        }
        if self.group_ids.contains(&hint) && hint != "unassigned" {
            guess = hint;
        }
        let group = if self.group_ids.contains(&guess) {
            guess
        } else {
            "unassigned".to_string()
        };
        Service {
            id: format!("__new__:{name}"),
            label: name.to_string(),
            description: "Unregistered container — run --sync-registry to adopt".into(),
            group,
            subgroup: "new".into(),
            stack: "unassigned".into(),
            project: labels
                .get("com.docker.compose.project")
                .cloned()
                .unwrap_or_default(),
            compose_file: "docker-compose.yml".into(),
            compose_service: String::new(),
            container_name: name.to_string(),
            extra_containers: Vec::new(),
            profile: None,
            tier: "tool".into(),
            default_on: false,
            locked: false,
            core_preset: false,
            depends_on: Vec::new(),
            endpoint: String::new(),
            image: String::new(),
            volumes_text: String::new(),
            health_text: String::new(),
        }
    }
}


#[cfg(test)]
#[path = "registry_tests.rs"]
mod tests;
