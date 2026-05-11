const STORAGE_KEY = "interactive_map_v1";
const TRANSPORT = {
  train: { speed: 120, cost: 500, color: "green" },
  bus: { speed: 80, cost: 100, color: "purple" },
  airplane: { speed: 800, cost: 1000, color: "black" },
};

const state = loadState();
const svg = document.getElementById("mapSvg");
const viewport = document.getElementById("viewport");
const locationsLayer = document.getElementById("locationsLayer");
const connectionsLayer = document.getElementById("connectionsLayer");
const list = document.getElementById("locationsList");
const fromInput = document.getElementById("fromInput");
const toInput = document.getElementById("toInput");
const sortBy = document.getElementById("sortBy");
const findRouteBtn = document.getElementById("findRouteBtn");
const routeResults = document.getElementById("routeResults");

let pan = { x: 0, y: 0 };
let scale = 1;
let dragging = false;
let dragStart = { x: 0, y: 0 };
let connectFromId = null;
let selectedConnectionId = null;

function loadState() {
  try {
    const parsed = JSON.parse(localStorage.getItem(STORAGE_KEY) || "{}");
    return {
      locations: parsed.locations || [],
      connections: parsed.connections || [],
    };
  } catch {
    return { locations: [], connections: [] };
  }
}

function persist() {
  localStorage.setItem(STORAGE_KEY, JSON.stringify(state));
}

function applyTransform() {
  viewport.setAttribute("transform", `translate(${pan.x} ${pan.y}) scale(${scale})`);
}

function svgPoint(clientX, clientY) {
  const pt = svg.createSVGPoint();
  pt.x = clientX;
  pt.y = clientY;
  return pt.matrixTransform(viewport.getScreenCTM().inverse());
}

function render() {
  locationsLayer.innerHTML = "";
  connectionsLayer.innerHTML = "";
  list.innerHTML = "";

  state.connections.forEach((c) => {
    const from = state.locations.find((l) => l.id === c.from);
    const to = state.locations.find((l) => l.id === c.to);
    if (!from || !to) return;
    const meta = TRANSPORT[c.transport_type];

    const line = document.createElementNS("http://www.w3.org/2000/svg", "line");
    line.setAttribute("x1", from.x);
    line.setAttribute("y1", from.y);
    line.setAttribute("x2", to.x);
    line.setAttribute("y2", to.y);
    line.setAttribute("class", "conn-line");
    line.setAttribute("stroke", meta.color);
    line.addEventListener("click", () => {
      selectedConnectionId = c.id;
      [...connectionsLayer.querySelectorAll(".conn-line")].forEach((el) => el.setAttribute("stroke-width", "3"));
      line.setAttribute("stroke-width", "6");
    });
    connectionsLayer.appendChild(line);

    const label = document.createElementNS("http://www.w3.org/2000/svg", "text");
    label.setAttribute("x", (from.x + to.x) / 2);
    label.setAttribute("y", (from.y + to.y) / 2 - 4);
    label.setAttribute("class", "conn-label");
    label.textContent = `${c.distance}km ${c.transport_type}`;
    connectionsLayer.appendChild(label);
  });

  state.locations.forEach((l) => {
    const option = document.createElement("option");
    option.value = l.name;
    list.appendChild(option);

    const g = document.createElementNS("http://www.w3.org/2000/svg", "g");
    g.setAttribute("class", "marker");

    const circle = document.createElementNS("http://www.w3.org/2000/svg", "circle");
    circle.setAttribute("cx", l.x);
    circle.setAttribute("cy", l.y);
    circle.setAttribute("r", "8");
    g.appendChild(circle);

    const name = document.createElementNS("http://www.w3.org/2000/svg", "text");
    name.setAttribute("x", l.x + 10);
    name.setAttribute("y", l.y - 8);
    name.textContent = l.name;
    g.appendChild(name);

    const connectBtn = document.createElementNS("http://www.w3.org/2000/svg", "text");
    connectBtn.setAttribute("x", l.x + 10);
    connectBtn.setAttribute("y", l.y + 8);
    connectBtn.setAttribute("class", "mini-btn");
    connectBtn.textContent = "[connect]";
    connectBtn.addEventListener("click", () => {
      connectFromId = l.id;
      alert(`Select destination for ${l.name}`);
    });
    g.appendChild(connectBtn);

    const delBtn = document.createElementNS("http://www.w3.org/2000/svg", "text");
    delBtn.setAttribute("x", l.x + 72);
    delBtn.setAttribute("y", l.y + 8);
    delBtn.setAttribute("class", "mini-btn");
    delBtn.textContent = "[trash]";
    delBtn.addEventListener("click", () => {
      state.locations = state.locations.filter((x) => x.id !== l.id);
      state.connections = state.connections.filter((x) => x.from !== l.id && x.to !== l.id);
      persist();
      render();
    });
    g.appendChild(delBtn);

    circle.addEventListener("click", () => {
      if (!connectFromId || connectFromId === l.id) return;
      const distance = Number(prompt("Distance (km)?", "10"));
      const transport = prompt("Transport? train/bus/airplane", "train");
      if (!distance || !TRANSPORT[transport]) return;
      state.connections.push({
        id: crypto.randomUUID(),
        from: connectFromId,
        to: l.id,
        transport_type: transport,
        distance,
      });
      connectFromId = null;
      persist();
      render();
    });

    locationsLayer.appendChild(g);
  });

  validateRouteInputs();
}

function validateRouteInputs() {
  const names = new Set(state.locations.map((l) => l.name));
  findRouteBtn.disabled = !names.has(fromInput.value) || !names.has(toInput.value);
}

function graphEdges() {
  return state.connections.map((c) => {
    const meta = TRANSPORT[c.transport_type];
    return {
      ...c,
      time: c.distance / meta.speed,
      cost: c.distance * meta.cost,
    };
  });
}

function dijkstraSingle(fromId, toId, metric) {
  const edges = graphEdges();
  const adj = new Map();
  edges.forEach((e) => {
    if (!adj.has(e.from)) adj.set(e.from, []);
    if (!adj.has(e.to)) adj.set(e.to, []);
    adj.get(e.from).push(e);
    adj.get(e.to).push({ ...e, from: e.to, to: e.from });
  });

  const dist = new Map(state.locations.map((l) => [l.id, Number.POSITIVE_INFINITY]));
  const prev = new Map();
  const used = new Set();
  dist.set(fromId, 0);

  while (used.size < state.locations.length) {
    let current = null;
    let best = Number.POSITIVE_INFINITY;
    for (const [id, d] of dist.entries()) {
      if (!used.has(id) && d < best) {
        best = d;
        current = id;
      }
    }
    if (!current || current === toId) break;
    used.add(current);
    for (const edge of adj.get(current) || []) {
      const weight = metric === "totalCost" ? edge.cost : edge.time;
      const nd = dist.get(current) + weight;
      if (nd < dist.get(edge.to)) {
        dist.set(edge.to, nd);
        prev.set(edge.to, { from: current, edge });
      }
    }
  }

  if (!prev.has(toId)) return null;
  const path = [];
  let node = toId;
  while (node !== fromId) {
    const p = prev.get(node);
    if (!p) break;
    path.unshift(p.edge);
    node = p.from;
  }
  const totalTime = path.reduce((sum, e) => sum + e.time, 0);
  const totalCost = path.reduce((sum, e) => sum + e.cost, 0);
  return { path, totalTime, totalCost };
}

function findTopRoutes(fromName, toName, metric) {
  const from = state.locations.find((l) => l.name === fromName);
  const to = state.locations.find((l) => l.name === toName);
  if (!from || !to) return [];
  // Primary route: strict Dijkstra by selected metric.
  const primary = dijkstraSingle(from.id, to.id, metric);
  if (!primary) return [];

  // Generate additional alternatives by penalizing previously used edges.
  const routes = [primary];
  const original = state.connections.map((c) => ({ ...c }));
  for (let i = 0; i < 24 && routes.length < 10; i += 1) {
    if (!routes[i]) break;
    routes[i].path.forEach((edge) => {
      const conn = state.connections.find((c) =>
        (c.from === edge.from && c.to === edge.to && c.transport_type === edge.transport_type && c.distance === edge.distance) ||
        (c.from === edge.to && c.to === edge.from && c.transport_type === edge.transport_type && c.distance === edge.distance)
      );
      if (conn) conn.distance = conn.distance * 1.25;
    });
    const candidate = dijkstraSingle(from.id, to.id, metric);
    if (candidate) {
      const signature = candidate.path.map((p) => `${p.from}-${p.to}-${p.transport_type}`).join("|");
      const exists = routes.some((r) => r.path.map((p) => `${p.from}-${p.to}-${p.transport_type}`).join("|") === signature);
      if (!exists) routes.push(candidate);
    }
  }
  state.connections = original;
  return routes.sort((a, b) => a[metric] - b[metric]).slice(0, 10);
}

svg.addEventListener("dblclick", (e) => {
  const p = svgPoint(e.clientX, e.clientY);
  const name = prompt("Location name?");
  if (!name) return;
  state.locations.push({ id: crypto.randomUUID(), name, x: p.x, y: p.y });
  persist();
  render();
});

svg.addEventListener("mousedown", (e) => {
  dragging = true;
  dragStart = { x: e.clientX - pan.x, y: e.clientY - pan.y };
});
window.addEventListener("mouseup", () => (dragging = false));
window.addEventListener("mousemove", (e) => {
  if (!dragging) return;
  pan.x = e.clientX - dragStart.x;
  pan.y = e.clientY - dragStart.y;
  applyTransform();
});
svg.addEventListener("wheel", (e) => {
  if (!e.ctrlKey) return;
  e.preventDefault();
  const delta = e.deltaY < 0 ? 1.1 : 0.9;
  scale = Math.max(0.4, Math.min(4, scale * delta));
  applyTransform();
});
window.addEventListener("keydown", (e) => {
  if (e.key === "+") scale = Math.min(4, scale + 0.1);
  if (e.key === "-") scale = Math.max(0.4, scale - 0.1);
  if ((e.key === "Delete" || e.key === "Backspace") && selectedConnectionId) {
    state.connections = state.connections.filter((c) => c.id !== selectedConnectionId);
    selectedConnectionId = null;
    persist();
    render();
  }
  applyTransform();
});

[fromInput, toInput].forEach((input) => input.addEventListener("input", validateRouteInputs));
findRouteBtn.addEventListener("click", () => {
  const metric = sortBy.value === "cost" ? "totalCost" : "totalTime";
  const routes = findTopRoutes(fromInput.value, toInput.value, metric);
  routeResults.innerHTML = routes.length
    ? routes.map((r, i) => {
      const steps = r.path.map((s) => {
        const a = state.locations.find((l) => l.id === s.from)?.name || s.from;
        const b = state.locations.find((l) => l.id === s.to)?.name || s.to;
        return `${a} -> ${b} via ${s.transport_type} (${s.distance}km)`;
      }).join("<br>");
      return `<div class="route-card"><b>Route ${i + 1}</b><br>${steps}<p class="muted">Time: ${r.totalTime.toFixed(2)}h | Cost: Rp${Math.round(r.totalCost)}</p></div>`;
    }).join("")
    : "<p class='muted'>No route found.</p>";
});

applyTransform();
render();
