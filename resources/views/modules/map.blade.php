<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Interactive Map Indonesia - Dijkstra</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root {
            --bg-color: #0f172a;
            --map-bg: #1e293b;
            --accent-color: #38bdf8;
        }
        body {
            background-color: var(--bg-color);
            color: white;
            overflow: hidden;
            font-family: 'Inter', sans-serif;
        }
        #map-container {
            width: 100vw;
            height: 100vh;
            cursor: grab;
            position: relative;
            background: radial-gradient(circle, #1e293b 0%, #0f172a 100%);
        }
        #map-container:active { cursor: grabbing; }
        svg {
            width: 100%;
            height: 100%;
            touch-action: none;
        }
        .node { cursor: pointer; transition: transform 0.2s; }
        .node:hover { transform: scale(1.2); }
        .connection { stroke-width: 2; opacity: 0.6; cursor: pointer; }
        .connection:hover { opacity: 1; stroke-width: 4; }
        .label { font-size: 10px; fill: white; pointer-events: none; user-select: none; }
        .popup {
            position: absolute;
            background: rgba(30, 41, 59, 0.95);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.1);
            padding: 15px;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.5);
            display: none;
            z-index: 100;
        }
        .btn-primary {
            background: #38bdf8;
            color: #0f172a;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 600;
            transition: all 0.2s;
        }
        .btn-primary:hover { background: #7dd3fc; transform: translateY(-1px); }
        #controls {
            position: absolute;
            top: 20px;
            left: 20px;
            z-index: 50;
        }
        #results {
            position: absolute;
            top: 20px;
            right: 20px;
            width: 300px;
            max-height: 80vh;
            overflow-y: auto;
            background: rgba(15, 23, 42, 0.8);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 12px;
            padding: 15px;
            display: none;
        }
    </style>
</head>
<body>

<div id="controls" class="space-y-4">
    <div class="bg-slate-800/80 p-4 rounded-xl border border-slate-700 backdrop-blur-md">
        <h1 class="text-xl font-bold text-sky-400 mb-2">Map Indonesia</h1>
        <p class="text-xs text-slate-400">Double Click to add Location</p>
        <div class="mt-4 flex gap-2">
            <button onclick="zoom(1.2)" class="bg-slate-700 p-2 rounded hover:bg-slate-600">Zoom +</button>
            <button onclick="zoom(0.8)" class="bg-slate-700 p-2 rounded hover:bg-slate-600">Zoom -</button>
            <button onclick="resetMap()" class="bg-slate-700 p-2 rounded hover:bg-slate-600">Reset</button>
        </div>
    </div>

    <div class="bg-slate-800/80 p-4 rounded-xl border border-slate-700 backdrop-blur-md">
        <h2 class="text-sm font-semibold mb-3">Find Route</h2>
        <div class="space-y-2">
            <select id="start-node" class="w-full bg-slate-900 border border-slate-700 rounded p-2 text-sm">
                <option value="">From...</option>
            </select>
            <select id="end-node" class="w-full bg-slate-900 border border-slate-700 rounded p-2 text-sm">
                <option value="">To...</option>
            </select>
            <button onclick="findRoute()" class="w-full btn-primary text-sm mt-2">Search Path</button>
        </div>
    </div>
</div>

<div id="results">
    <div class="flex justify-between items-center mb-4">
        <h3 class="font-bold">Best Routes</h3>
        <button onclick="document.getElementById('results').style.display='none'" class="text-slate-400 hover:text-white">&times;</button>
    </div>
    <div id="route-list" class="space-y-3"></div>
</div>

<div id="map-container">
    <svg id="svg-map">
        <g id="viewport">
            <!-- Background Map / Grid -->
            <rect width="5000" height="3000" fill="transparent" />
            <!-- Simplified Indonesia Outline (Placeholder) -->
            <path d="M200,200 L400,220 L600,210 L800,250 L1000,230 L1200,240 L1400,220 L1600,260" stroke="#1e293b" stroke-width="200" fill="none" opacity="0.3" />
            
            <g id="connections-group"></g>
            <g id="nodes-group"></g>
        </g>
    </svg>
</div>

<!-- Popup Add Location -->
<div id="node-popup" class="popup">
    <h3 class="font-bold mb-3">Add Location</h3>
    <input type="text" id="node-name" placeholder="City Name" class="w-full bg-slate-900 border border-slate-700 rounded p-2 text-sm mb-3">
    <div class="flex gap-2">
        <button onclick="saveNode()" class="btn-primary text-sm">Save</button>
        <button onclick="closePopup('node-popup')" class="bg-slate-700 px-4 py-2 rounded text-sm">Cancel</button>
    </div>
</div>

<!-- Popup Connect -->
<div id="connect-popup" class="popup">
    <h3 class="font-bold mb-1" id="connect-title">Connect to...</h3>
    <p class="text-xs text-slate-400 mb-3">Select another city</p>
    <div class="space-y-3">
        <div>
            <label class="text-xs block mb-1">Transport</label>
            <select id="transport-type" class="w-full bg-slate-900 border border-slate-700 rounded p-2 text-sm">
                <option value="train">Train (120km/h - 500/km)</option>
                <option value="bus">Bus (80km/h - 100/km)</option>
                <option value="airplane">Airplane (800km/h - 1000/km)</option>
            </select>
        </div>
        <div>
            <label class="text-xs block mb-1">Distance (km)</label>
            <input type="number" id="distance" value="100" class="w-full bg-slate-900 border border-slate-700 rounded p-2 text-sm">
        </div>
        <div class="flex gap-2">
            <button onclick="saveConnection()" class="btn-primary text-sm">Connect</button>
            <button onclick="closePopup('connect-popup')" class="bg-slate-700 px-4 py-2 rounded text-sm">Cancel</button>
        </div>
    </div>
</div>

<script>
    let nodes = JSON.parse(localStorage.getItem('map_nodes')) || [];
    let connections = JSON.parse(localStorage.getItem('map_connections')) || [];
    
    const viewport = document.getElementById('viewport');
    const container = document.getElementById('map-container');
    const nodesGroup = document.getElementById('nodes-group');
    const connGroup = document.getElementById('connections-group');

    let scale = 1;
    let translateX = 0;
    let translateY = 0;
    let isDragging = false;
    let startX, startY;
    let lastClickPos = {x:0, y:0};
    let connectingFrom = null;

    const TRANSPORT = {
        train: { speed: 120, cost: 500, color: '#22c55e' },
        bus: { speed: 80, cost: 100, color: '#a855f7' },
        airplane: { speed: 800, cost: 1000, color: '#000000' }
    };

    function init() {
        render();
        updateSelects();

        // Pan Logic
        container.addEventListener('mousedown', e => {
            if(e.target.tagName === 'svg' || e.target.tagName === 'rect') {
                isDragging = true;
                startX = e.clientX - translateX;
                startY = e.clientY - translateY;
            }
        });

        window.addEventListener('mousemove', e => {
            if(isDragging) {
                translateX = e.clientX - startX;
                translateY = e.clientY - startY;
                updateTransform();
            }
        });

        window.addEventListener('mouseup', () => isDragging = false);

        // Zoom Logic
        container.addEventListener('wheel', e => {
            e.preventDefault();
            const delta = e.deltaY > 0 ? 0.9 : 1.1;
            zoom(delta);
        }, {passive: false});

        // Add Node Logic
        container.addEventListener('dblclick', e => {
            const pt = getSVGPoint(e.clientX, e.clientY);
            lastClickPos = pt;
            showPopup('node-popup', e.clientX, e.clientY);
        });
    }

    function getSVGPoint(x, y) {
        const svg = document.querySelector('svg');
        const p = svg.createSVGPoint();
        p.x = x; p.y = y;
        return p.matrixTransform(viewport.getScreenCTM().inverse());
    }

    function updateTransform() {
        viewport.style.transform = `translate(${translateX}px, ${translateY}px) scale(${scale})`;
    }

    function zoom(factor) {
        scale *= factor;
        updateTransform();
    }

    function resetMap() {
        scale = 1; translateX = 0; translateY = 0;
        updateTransform();
    }

    function showPopup(id, x, y) {
        const p = document.getElementById(id);
        p.style.display = 'block';
        p.style.left = x + 'px';
        p.style.top = y + 'px';
    }

    function closePopup(id) {
        document.getElementById(id).style.display = 'none';
        connectingFrom = null;
    }

    function saveNode() {
        const name = document.getElementById('node-name').value;
        if(!name) return;
        
        nodes.push({ id: Date.now(), name, x: lastClickPos.x, y: lastClickPos.y });
        saveAndRender();
        closePopup('node-popup');
        document.getElementById('node-name').value = '';
    }

    function saveConnection() {
        // Logic will be triggered when a destination node is clicked during connecting state
    }

    function startConnecting(nodeId, e) {
        connectingFrom = nodes.find(n => n.id === nodeId);
        alert('Now click destination city!');
        e.stopPropagation();
    }

    function nodeClick(node, e) {
        e.stopPropagation();
        if(connectingFrom) {
            if(connectingFrom.id === node.id) return;
            
            const type = document.getElementById('transport-type').value;
            const dist = parseFloat(document.getElementById('distance').value);
            
            connections.push({
                from: connectingFrom.id,
                to: node.id,
                type,
                distance: dist
            });
            
            saveAndRender();
            connectingFrom = null;
            alert('Connected!');
        }
    }

    function deleteNode(id, e) {
        e.stopPropagation();
        nodes = nodes.filter(n => n.id !== id);
        connections = connections.filter(c => c.from !== id && c.to !== id);
        saveAndRender();
    }

    function saveAndRender() {
        localStorage.setItem('map_nodes', JSON.stringify(nodes));
        localStorage.setItem('map_connections', JSON.stringify(connections));
        render();
        updateSelects();
    }

    function updateSelects() {
        const start = document.getElementById('start-node');
        const end = document.getElementById('end-node');
        const options = nodes.map(n => `<option value="${n.id}">${n.name}</option>`).join('');
        start.innerHTML = '<option value="">From...</option>' + options;
        end.innerHTML = '<option value="">To...</option>' + options;
    }

    function render() {
        nodesGroup.innerHTML = '';
        connGroup.innerHTML = '';

        connections.forEach(c => {
            const n1 = nodes.find(n => n.id === c.from);
            const n2 = nodes.find(n => n.id === c.to);
            if(!n1 || !n2) return;

            const line = document.createElementNS("http://www.w3.org/2000/svg", "line");
            line.setAttribute('x1', n1.x); line.setAttribute('y1', n1.y);
            line.setAttribute('x2', n2.x); line.setAttribute('y2', n2.y);
            line.setAttribute('stroke', TRANSPORT[c.type].color);
            line.setAttribute('class', 'connection');
            
            const midX = (n1.x + n2.x)/2;
            const midY = (n1.y + n2.y)/2;
            const label = document.createElementNS("http://www.w3.org/2000/svg", "text");
            label.setAttribute('x', midX); label.setAttribute('y', midY);
            label.setAttribute('class', 'label');
            label.textContent = `${c.distance}km`;

            connGroup.appendChild(line);
            connGroup.appendChild(label);
        });

        nodes.forEach(n => {
            const g = document.createElementNS("http://www.w3.org/2000/svg", "g");
            g.setAttribute('class', 'node');
            g.onclick = (e) => nodeClick(n, e);

            const circle = document.createElementNS("http://www.w3.org/2000/svg", "circle");
            circle.setAttribute('cx', n.x); circle.setAttribute('cy', n.y);
            circle.setAttribute('r', 12);
            circle.setAttribute('fill', '#ef4444');
            circle.setAttribute('stroke', 'white');
            circle.setAttribute('stroke-width', '2');

            const text = document.createElementNS("http://www.w3.org/2000/svg", "text");
            text.setAttribute('x', n.x); text.setAttribute('y', n.y + 25);
            text.setAttribute('text-anchor', 'middle');
            text.setAttribute('fill', 'white');
            text.setAttribute('font-weight', 'bold');
            text.textContent = n.name;

            // Buttons as small rects for simple SVG UI
            const connectBtn = document.createElementNS("http://www.w3.org/2000/svg", "rect");
            connectBtn.setAttribute('x', n.x + 15); connectBtn.setAttribute('y', n.y - 10);
            connectBtn.setAttribute('width', 40); connectBtn.setAttribute('height', 20);
            connectBtn.setAttribute('fill', '#38bdf8');
            connectBtn.onclick = (e) => startConnecting(n.id, e);
            
            const delBtn = document.createElementNS("http://www.w3.org/2000/svg", "rect");
            delBtn.setAttribute('x', n.x + 60); delBtn.setAttribute('y', n.y - 10);
            delBtn.setAttribute('width', 20); delBtn.setAttribute('height', 20);
            delBtn.setAttribute('fill', '#991b1b');
            delBtn.onclick = (e) => deleteNode(n.id, e);

            g.appendChild(circle);
            g.appendChild(text);
            g.appendChild(connectBtn);
            g.appendChild(delBtn);
            nodesGroup.appendChild(g);
        });
    }

    // DIJKSTRA ALGORITHM
    function findRoute() {
        const startId = parseInt(document.getElementById('start-node').value);
        const endId = parseInt(document.getElementById('end-node').value);
        if(!startId || !endId) return;

        const adj = {};
        nodes.forEach(n => adj[n.id] = []);
        connections.forEach(c => {
            const data = TRANSPORT[c.type];
            adj[c.from].push({ to: c.to, dist: c.distance, time: c.distance/data.speed, cost: c.distance*data.cost, type: c.type });
            // Bidirectional for simplicity
            adj[c.to].push({ to: c.from, dist: c.distance, time: c.distance/data.speed, cost: c.distance*data.cost, type: c.type });
        });

        const solve = (criteria) => {
            const dists = {};
            const prev = {};
            const pq = [[0, startId]];
            nodes.forEach(n => dists[n.id] = Infinity);
            dists[startId] = 0;

            while(pq.length > 0) {
                pq.sort((a,b) => a[0] - b[0]);
                const [d, u] = pq.shift();
                if(d > dists[u]) continue;

                for(const edge of adj[u]) {
                    const weight = criteria === 'time' ? edge.time : edge.cost;
                    if(dists[u] + weight < dists[edge.to]) {
                        dists[edge.to] = dists[u] + weight;
                        prev[edge.to] = { from: u, type: edge.type, dist: edge.dist, cost: edge.cost, time: edge.time };
                        pq.push([dists[edge.to], edge.to]);
                    }
                }
            }
            
            // Reconstruct path
            let path = [];
            let curr = endId;
            while(prev[curr]) {
                path.unshift(prev[curr]);
                curr = prev[curr].from;
            }
            return dists[endId] === Infinity ? null : { path, total: dists[endId] };
        };

        const fast = solve('time');
        const cheap = solve('cost');

        const resultList = document.getElementById('route-list');
        resultList.innerHTML = '';
        
        if(fast) renderResult(fast, 'Fastest Route (Time)', 'hrs');
        if(cheap) renderResult(cheap, 'Cheapest Route (Cost)', 'IDR');

        document.getElementById('results').style.display = 'block';
    }

    function renderResult(res, title, unit) {
        const div = document.createElement('div');
        div.className = 'p-3 bg-slate-900/50 border border-slate-700 rounded-lg';
        
        let totalTime = 0;
        let totalCost = 0;
        let totalDist = 0;
        
        const steps = res.path.map(p => {
            totalTime += p.time;
            totalCost += p.cost;
            totalDist += p.dist;
            const fromName = nodes.find(n => n.id === p.from).name;
            const toName = nodes.find(n => n.id === res.path[res.path.indexOf(p) + 0].from).name; // simplified
            return `<div class="text-xs text-slate-400 mt-1">• ${fromName} → [${p.type}] → ... (${p.dist}km)</div>`;
        }).join('');

        div.innerHTML = `
            <div class="text-sky-400 text-sm font-bold">${title}</div>
            <div class="text-xs font-mono text-white mt-1">Total: ${totalDist}km | ${totalTime.toFixed(1)}hrs | Rp ${totalCost.toLocaleString()}</div>
            ${steps}
        `;
        document.getElementById('route-list').appendChild(div);
    }

    init();
</script>
</body>
</html>
