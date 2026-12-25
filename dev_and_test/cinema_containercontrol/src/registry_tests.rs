use super::*;

#[test]
fn registry_loads_58_services() {
    // Rev. 87: 63 → 59 (removed monolith `web`, quick-dev `quick-web`,
    // `quick-db`, `quick-pma`). Rev. 88: 59 → 58 (registry trimmed; tests
    // follow the JSON as the single source of truth).
    let reg = Registry::load().expect("registry loadable");
    assert_eq!(reg.services.len(), 58);
}

#[test]
fn group_counts() {
    let reg = Registry::load().expect("registry loadable");
    assert_eq!(reg.services_in_group("core").len(), 14);
    assert_eq!(reg.services_in_group("management").len(), 8);
    assert_eq!(reg.services_in_group("simulation").len(), 36);
    assert_eq!(reg.services_in_group("unassigned").len(), 0);
}

#[test]
fn all_services_mapped_to_known_group_and_subgroup() {
    let reg = Registry::load().expect("registry loadable");
    let group_ids: Vec<&str> = reg.groups.iter().map(|g| g.id.as_str()).collect();
    let sg_ids: Vec<&str> = reg
        .groups
        .iter()
        .flat_map(|g| g.subgroups.iter().map(|(sg, _t)| sg.as_str()))
        .collect();
    for svc in reg.services.values() {
        assert!(group_ids.contains(&svc.group.as_str()), "{}", svc.id);
        assert!(sg_ids.contains(&svc.subgroup.as_str()), "{}", svc.id);
        assert!(!svc.description.is_empty(), "{} has no description", svc.id);
    }
}

#[test]
fn classify_by_container_name_and_unassigned() {
    let reg = Registry::load().expect("registry loadable");
    // Rev. 87: the monolith `web` (cinehaus-web) was removed from the registry;
    // the split-stack public web container is the web-classified target now.
    // Rev. 88: the live stack prefix is `cinemagsys-`.
    let svc = reg
        .classify("cinemagsys-public-web", "", "")
        .expect("public web classified");
    assert_eq!(svc.id, "public-web");
    assert!(reg.classify("random-thing", "", "").is_none());
    assert!(reg.is_ours("sim-anything", ""));
    assert!(reg.is_ours("cinemagsys-anything", ""));
    assert!(reg.is_ours("x", "cinehaus-dev"));
    assert!(reg.is_ours("x", "cinemagsys-dev"));
    assert!(!reg.is_ours("postgres", "other"));
    let pseudo = reg.make_unassigned("sim-foo", &HashMap::new());
    assert_eq!(pseudo.id, "__new__:sim-foo");
    assert_eq!(pseudo.group, "simulation");
}


