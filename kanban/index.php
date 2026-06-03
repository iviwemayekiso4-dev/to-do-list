<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>☕ Caramel Kanban</title>
    <style>
        :root {
            --bg-main: #2c1d11;       
            --panel-bg: #3d2b1f;      
            --card-bg: #1a100a;       
            --accent: #c68642;        
            --text-light: #fdfaf7;    
            --text-muted: #b5a499;    
            --border: #523b2c;        
        }

        * { box-sizing: border-box; margin: 0; padding: 0; font-family: system-ui, sans-serif; }
        body { background-color: var(--bg-main); color: var(--text-light); min-height: 100vh; display: flex; flex-direction: column; }
        .hidden { display: none !important; }

        .auth-screen { flex: 1; display: flex; justify-content: center; align-items: center; padding: 20px; }
        .auth-box { background-color: var(--panel-bg); border: 1px solid var(--border); padding: 40px; border-radius: 12px; max-width: 400px; width: 100%; box-shadow: 0 20px 40px rgba(0,0,0,0.5); }
        .auth-box h2 { text-align: center; margin-bottom: 24px; color: var(--accent); }

        header { background-color: var(--panel-bg); border-bottom: 1px solid var(--border); padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; }
        header h1 { font-size: 1.5rem; color: var(--accent); }
        
        .main-app { flex: 1; display: flex; flex-direction: column; padding: 25px; gap: 20px; }
        .creator-tray { background-color: var(--panel-bg); border: 1px solid var(--border); padding: 20px; border-radius: 8px; display: flex; gap: 15px; flex-wrap: wrap; align-items: center; }
        
        input, select, textarea { background-color: #120904; border: 1px solid var(--border); padding: 10px 14px; color: white; border-radius: 6px; font-size: 0.95rem; outline: none; }
        input:focus, select:focus, textarea:focus { border-color: var(--accent); }
        button { background-color: var(--accent); color: #1a100a; border: none; padding: 10px 20px; font-weight: bold; border-radius: 6px; cursor: pointer; font-size: 0.95rem; transition: background 0.2s; }
        button:hover { background-color: #b07231; color: white; }
        .logout-btn { background-color: transparent; border: 1px solid #b94a4a; color: #b94a4a; padding: 6px 14px; }
        .logout-btn:hover { background-color: #b94a4a; color: white; }

        .board-viewport { display: flex; gap: 20px; flex: 1; overflow-x: auto; align-items: stretch; min-height: 500px; }
        .kanban-column { background-color: var(--panel-bg); border: 1px solid var(--border); border-radius: 8px; flex: 1; min-width: 280px; display: flex; flex-direction: column; padding: 15px; }
        .column-header { font-size: 1rem; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 15px; color: var(--text-muted); font-weight: bold; border-bottom: 2px solid var(--border); padding-bottom: 8px; }
        .task-list-dropzone { flex: 1; display: flex; flex-direction: column; gap: 12px; min-height: 100%; transition: background 0.15s ease; border-radius: 4px; }
        
        .task-card { background-color: var(--card-bg); border: 1px solid var(--border); padding: 16px; border-radius: 6px; cursor: grab; user-select: none; position: relative; box-shadow: 0 4px 6px rgba(0,0,0,0.2); }
        .task-card:active { cursor: grabbing; }
        .task-card.dragging { opacity: 0.4; border-style: dashed; background-color: transparent; }
        .task-card h4 { font-size: 1.05rem; margin-bottom: 6px; color: var(--accent); }
        .task-card p { font-size: 0.85rem; color: var(--text-muted); line-height: 1.4; word-wrap: break-word; }
        
        .card-actions { display: flex; justify-content: flex-end; margin-top: 10px; }
        .trash-btn { background: none; border: none; color: #b94a4a; font-size: 0.8rem; padding: 4px; cursor: pointer; }
        .trash-btn:hover { text-decoration: underline; color: #ef4444; }
    </style>
</head>
<body>

    <div id="authScreen" class="auth-screen">
        <div class="auth-box">
            <h2 id="authTitle">Sign In</h2>
            <div style="display:flex; flex-direction:column; gap:16px;">
                <input type="email" id="authEmail" placeholder="Email address">
                <input type="password" id="authPassword" placeholder="Password">
                <button id="authSubmitBtn">Log In</button>
                <p style="text-align:center; font-size:0.85rem; color:var(--text-muted);">
                    Need an account? <span id="toggleAuth" style="color:var(--accent); cursor:pointer; text-decoration:underline;">Sign Up</span>
                </p>
            </div>
        </div>
    </div>

    <div id="appInterface" class="hidden" style="display:flex; flex-direction:column; flex:1;">
        <header>
            <h1>☕ Caramel Kanban</h1>
            <div style="display:flex; align-items:center; gap:20px;">
                <span id="userDisplay" style="font-size:0.9rem; color:var(--text-muted);"></span>
                <button class="logout-btn" id="logoutBtn">Logout</button>
            </div>
        </header>

        <main class="main-app">
            <div class="creator-tray">
                <input type="text" id="newTaskTitle" placeholder="Task title..." style="flex:1; min-width:200px;">
                <input type="text" id="newTaskDesc" placeholder="Description (Optional)..." style="flex:2; min-width:250px;">
                <button id="addTaskBtn">+ Create Card</button>
            </div>

            <div class="board-viewport">
                <div class="kanban-column">
                    <div class="column-header">To Do</div>
                    <div class="task-list-dropzone" id="todo"></div>
                </div>

                <div class="kanban-column">
                    <div class="column-header">In Progress</div>
                    <div class="task-list-dropzone" id="progress"></div>
                </div>

                <div class="kanban-column">
                    <div class="column-header">Completed</div>
                    <div class="task-list-dropzone" id="done"></div>
                </div>
            </div>
        </main>
    </div>

    <script>
        let isSignUp = false;

        async function ajax(url, data = {}) {
            const res = await fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data) });
            return res.json();
        }

        async function initSession() {
            const status = await fetch('actions.php?action=check_session').then(r => r.json());
            if (status.logged_in) renderDashboard(status.email);
        }

        function renderDashboard(email) {
            document.getElementById('userDisplay').textContent = email;
            document.getElementById('authScreen').classList.add('hidden');
            document.getElementById('appInterface').classList.remove('hidden');
            loadBoardData();
        }
]
        document.getElementById('authSubmitBtn').addEventListener('click', async () => {
            const email = document.getElementById('authEmail').value.trim();
            const password = document.getElementById('authPassword').value;
            const route = isSignUp ? 'register' : 'login';
            
            const res = await ajax(`actions.php?action=${route}`, { email, password });
            if (res.success) {
                if (isSignUp) { alert(res.message); document.getElementById('toggleAuth').click(); }
                else { renderDashboard(email); }
            } else { alert(res.message); }
        });

        document.getElementById('toggleAuth').addEventListener('click', () => {
            isSignUp = !isSignUp;
            document.getElementById('authTitle').textContent = isSignUp ? "Sign Up" : "Sign In";
            document.getElementById('authSubmitBtn').textContent = isSignUp ? "Create Account" : "Log In";
            document.getElementById('toggleAuth').textContent = isSignUp ? "Sign In" : "Sign Up";
        });

        document.getElementById('logoutBtn').addEventListener('click', async () => {
            await fetch('actions.php?action=logout');
            location.reload();
        });

        document.getElementById('addTaskBtn').addEventListener('click', async () => {
            const tInput = document.getElementById('newTaskTitle');
            const dInput = document.getElementById('newTaskDesc');
            
            if (!tInput.value.trim()) return alert("Task title required.");

            const res = await ajax('actions.php?action=add_task', { title: tInput.value.trim(), description: dInput.value.trim() });
            if (res.success) { tInput.value = ''; dInput.value = ''; loadBoardData(); }
        });

        async function loadBoardData() {
            const res = await fetch('actions.php?action=get_tasks').then(r => r.json());
            const zones = { todo: document.getElementById('todo'), progress: document.getElementById('progress'), done: document.getElementById('done') };
            
            Object.values(zones).forEach(zone => zone.innerHTML = '');

            if (res.success && res.tasks) {
                res.tasks.forEach(task => {
                    const card = document.createElement('div');
                    card.className = 'task-card';
                    card.id = `task-${task.id}`;
                    card.setAttribute('draggable', 'true');
                    card.dataset.id = task.id;

                    card.innerHTML = `
                        <h4>${task.title}</h4>
                        <p>${task.description || '<i>No details.</i>'}</p>
                        <div class="card-actions"><button class="trash-btn" onclick="removeCard(${task.id})">Delete</button></div>
                    `;

                    card.addEventListener('dragstart', () => card.classList.add('dragging'));
                    card.addEventListener('dragend', () => card.classList.remove('dragging'));

                    if (zones[task.board_status]) {
                        zones[task.board_status].appendChild(card);
                    }
                });
            }
            bindDropzoneLogic();
        }

        window.removeCard = async (id) => {
            if (confirm("Delete this card permanently?")) {
                await ajax('actions.php?action=delete_task', { id });
                loadBoardData();
            }
        }

        function bindDropzoneLogic() {
            const dropzones = document.querySelectorAll('.task-list-dropzone');

            dropzones.forEach(zone => {
                zone.addEventListener('dragover', (e) => {
                    e.preventDefault();
                    const activeCard = document.querySelector('.dragging');
                    if (!activeCard) return;

                    const afterElement = getDragAfterElement(zone, e.clientY);
                    if (afterElement == null) {
                        zone.appendChild(activeCard);
                    } else {
                        zone.insertBefore(activeCard, afterElement);
                    }
                });

                zone.addEventListener('drop', async (e) => {
                    e.preventDefault();
                    const activeCard = document.querySelector('.dragging');
                    if (!activeCard) return;

                    const taskId = activeCard.dataset.id;
                    const targetStatus = zone.id;
                    
                    const siblingCards = [...zone.querySelectorAll('.task-card')];
                    const newIndex = siblingCards.indexOf(activeCard);

                    await ajax('actions.php?action=update_position', {
                        task_id: taskId,
                        target_status: targetStatus,
                        new_index: newIndex
                    });
                });
            });
        }

        function getDragAfterElement(container, y) {
            const draggableElements = [...container.querySelectorAll('.task-card:not(.dragging)')];

            return draggableElements.reduce((closest, child) => {
                const box = child.getBoundingClientRect();
                const offset = y - box.top - box.height / 2;
                if (offset < 0 && offset > closest.offset) {
                    return { offset: offset, element: child };
                } else {
                    return closest;
                }
            }, { offset: Number.NEGATIVE_INFINITY }).element;
        }

        initSession();
    </script>
</body>
</html>