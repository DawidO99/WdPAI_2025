/**
 * DevLift Admin Panel JavaScript
 */

// ===== API HELPER =====
async function apiCall(endpoint, options = {}) {
    try {
        const response = await fetch(endpoint, {
            headers: {
                'Content-Type': 'application/json',
                ...options.headers
            },
            credentials: 'include',
            ...options
        });
        
        const data = await response.json();
        
        if (!response.ok) {
            throw new Error(data.message || 'API Error');
        }
        
        return data;
    } catch (error) {
        console.error('API Error:', error);
        throw error;
    }
}

// ===== MODAL FUNCTIONS =====
function openModal(modalId) {
    document.getElementById(modalId)?.classList.add('active');
}

function closeModal(modalId) {
    document.getElementById(modalId)?.classList.remove('active');
}

// ===== TABS =====
function initTabs() {
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const tabId = btn.dataset.tab;
            
            // Update buttons
            document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            
            // Update content
            document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
            document.getElementById(`${tabId}-tab`)?.classList.add('active');
            
            // Load data for tab
            if (tabId === 'users') loadUsers();
            if (tabId === 'exercises') loadExercises();
            if (tabId === 'stats') loadSystemStats();
        });
    });
}

// ===== USERS =====
let allUsers = [];

async function loadUsers() {
    try {
        const data = await apiCall('/api/admin/users');
        allUsers = data.data || [];
        renderUsers(allUsers);
    } catch (error) {
        console.error('Error loading users:', error);
        document.getElementById('usersTableBody').innerHTML = 
            '<tr><td colspan="8" class="loading">Błąd ładowania użytkowników</td></tr>';
    }
}

function renderUsers(users) {
    const tbody = document.getElementById('usersTableBody');
    
    if (users.length === 0) {
        tbody.innerHTML = '<tr><td colspan="8" class="loading">Brak użytkowników</td></tr>';
        return;
    }
    
    tbody.innerHTML = users.map(user => `
        <tr>
            <td>${user.id}</td>
            <td><strong>${user.username}</strong></td>
            <td>${user.email || '-'}</td>
            <td>${user.imie || '-'}</td>
            <td>${user.nazwisko || '-'}</td>
            <td><span class="role-badge ${user.rola}">${user.rola}</span></td>
            <td>${formatDate(user.created_at)}</td>
            <td>
                <div class="action-btns">
                    <button class="btn-icon edit" onclick="editUser(${user.id})" title="Edytuj">✏️</button>
                    ${user.rola !== 'admin' ? `<button class="btn-icon delete" onclick="confirmDeleteUser(${user.id}, '${user.username}')" title="Usuń">🗑️</button>` : ''}
                </div>
            </td>
        </tr>
    `).join('');
}

function filterUsers() {
    const query = document.getElementById('userSearch')?.value?.toLowerCase() || '';
    const filtered = allUsers.filter(u => 
        u.username.toLowerCase().includes(query) ||
        (u.email && u.email.toLowerCase().includes(query)) ||
        (u.imie && u.imie.toLowerCase().includes(query)) ||
        (u.nazwisko && u.nazwisko.toLowerCase().includes(query))
    );
    renderUsers(filtered);
}

function editUser(userId) {
    const user = allUsers.find(u => u.id === userId);
    if (!user) return;
    
    document.getElementById('editUserId').value = user.id;
    document.getElementById('editUsername').value = user.username;
    document.getElementById('editUserEmail').value = user.email || '';
    document.getElementById('editUserFirstName').value = user.imie || '';
    document.getElementById('editUserLastName').value = user.nazwisko || '';
    document.getElementById('editUserRole').value = user.rola;
    
    openModal('editUserModal');
}

async function saveUser(e) {
    e.preventDefault();
    
    const userId = document.getElementById('editUserId').value;
    const data = {
        email: document.getElementById('editUserEmail').value,
        imie: document.getElementById('editUserFirstName').value,
        nazwisko: document.getElementById('editUserLastName').value,
        rola: document.getElementById('editUserRole').value
    };
    
    try {
        await apiCall(`/api/admin/users/${userId}`, {
            method: 'PUT',
            body: JSON.stringify(data)
        });
        
        alert('Użytkownik zaktualizowany!');
        closeModal('editUserModal');
        loadUsers();
    } catch (error) {
        alert('Błąd: ' + error.message);
    }
}

let deleteConfirmUser = null;

function confirmDeleteUser(userId, username) {
    if (deleteConfirmUser === userId) {
        deleteUser(userId);
        deleteConfirmUser = null;
    } else {
        deleteConfirmUser = userId;
        alert(`Kliknij ponownie aby potwierdzić usunięcie użytkownika "${username}"`);
        setTimeout(() => { deleteConfirmUser = null; }, 3000);
    }
}

async function deleteUser(userId) {
    try {
        await apiCall(`/api/admin/users/${userId}`, { method: 'DELETE' });
        alert('Użytkownik usunięty!');
        loadUsers();
    } catch (error) {
        alert('Błąd: ' + error.message);
    }
}

// ===== EXERCISES =====
let allAdminExercises = [];

async function loadExercises() {
    try {
        const data = await apiCall('/api/exercises?limit=500');
        allAdminExercises = data.data?.exercises || [];
        renderExercises(allAdminExercises);
    } catch (error) {
        console.error('Error loading exercises:', error);
        document.getElementById('exercisesTableBody').innerHTML = 
            '<tr><td colspan="6" class="loading">Błąd ładowania ćwiczeń</td></tr>';
    }
}

function renderExercises(exercises) {
    const tbody = document.getElementById('exercisesTableBody');
    
    if (exercises.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" class="loading">Brak ćwiczeń</td></tr>';
        return;
    }
    
    tbody.innerHTML = exercises.map(ex => `
        <tr>
            <td>${ex.id}</td>
            <td><strong>${ex.nazwa}</strong></td>
            <td><span class="category-badge">${ex.kategoria}</span></td>
            <td>${ex.typ || '-'}</td>
            <td>${ex.opis ? ex.opis.substring(0, 50) + '...' : '-'}</td>
            <td>
                <div class="action-btns">
                    <button class="btn-icon edit" onclick="editExercise(${ex.id})" title="Edytuj">✏️</button>
                    <button class="btn-icon delete" onclick="confirmDeleteExercise(${ex.id}, '${ex.nazwa}')" title="Usuń">🗑️</button>
                </div>
            </td>
        </tr>
    `).join('');
}

function filterExercises() {
    const query = document.getElementById('exerciseSearch')?.value?.toLowerCase() || '';
    const filtered = allAdminExercises.filter(ex => 
        ex.nazwa.toLowerCase().includes(query) ||
        ex.kategoria.toLowerCase().includes(query)
    );
    renderExercises(filtered);
}

function editExercise(exerciseId) {
    const ex = allAdminExercises.find(e => e.id === exerciseId);
    if (!ex) return;
    
    document.getElementById('editExerciseId').value = ex.id;
    document.getElementById('editExerciseName').value = ex.nazwa;
    document.getElementById('editExerciseCategory').value = ex.kategoria;
    document.getElementById('editExerciseType').value = ex.typ || 'compound';
    document.getElementById('editExerciseDesc').value = ex.opis || '';
    
    openModal('editExerciseModal');
}

async function saveExercise(e) {
    e.preventDefault();
    
    const exerciseId = document.getElementById('editExerciseId').value;
    const data = {
        nazwa: document.getElementById('editExerciseName').value,
        kategoria: document.getElementById('editExerciseCategory').value,
        typ: document.getElementById('editExerciseType').value,
        opis: document.getElementById('editExerciseDesc').value
    };
    
    try {
        await apiCall(`/api/exercises/${exerciseId}`, {
            method: 'PUT',
            body: JSON.stringify(data)
        });
        
        alert('Ćwiczenie zaktualizowane!');
        closeModal('editExerciseModal');
        loadExercises();
    } catch (error) {
        alert('Błąd: ' + error.message);
    }
}

async function addNewExercise(e) {
    e.preventDefault();
    
    const data = {
        nazwa: document.getElementById('newExerciseName').value,
        kategoria: document.getElementById('newExerciseCategory').value,
        typ: document.getElementById('newExerciseType').value,
        opis: document.getElementById('newExerciseDesc').value
    };
    
    try {
        await apiCall('/api/exercises', {
            method: 'POST',
            body: JSON.stringify(data)
        });
        
        alert('Ćwiczenie dodane!');
        closeModal('addExerciseModal');
        document.getElementById('addExerciseForm').reset();
        loadExercises();
    } catch (error) {
        alert('Błąd: ' + error.message);
    }
}

let deleteConfirmExercise = null;

function confirmDeleteExercise(exerciseId, name) {
    if (deleteConfirmExercise === exerciseId) {
        deleteExercise(exerciseId);
        deleteConfirmExercise = null;
    } else {
        deleteConfirmExercise = exerciseId;
        alert(`Kliknij ponownie aby potwierdzić usunięcie ćwiczenia "${name}"`);
        setTimeout(() => { deleteConfirmExercise = null; }, 3000);
    }
}

async function deleteExercise(exerciseId) {
    try {
        await apiCall(`/api/exercises/${exerciseId}`, { method: 'DELETE' });
        alert('Ćwiczenie usunięte!');
        loadExercises();
    } catch (error) {
        alert('Błąd: ' + error.message);
    }
}

// ===== SYSTEM STATS =====
async function loadSystemStats() {
    try {
        const data = await apiCall('/api/admin/stats');
        const stats = data.data || {};
        
        document.getElementById('totalUsers').textContent = stats.total_users || 0;
        document.getElementById('totalExercises').textContent = stats.total_exercises || 0;
        document.getElementById('totalWorkouts').textContent = stats.total_workouts || 0;
        document.getElementById('totalPlans').textContent = stats.total_plans || 0;
        
        // Recent activity
        renderRecentActivity(stats.recent_activity || []);
    } catch (error) {
        console.error('Error loading system stats:', error);
    }
}

function renderRecentActivity(activities) {
    const container = document.getElementById('recentActivity');
    
    if (activities.length === 0) {
        container.innerHTML = '<p class="text-muted">Brak ostatniej aktywności</p>';
        return;
    }
    
    container.innerHTML = activities.map(a => `
        <div class="activity-item">
            <div class="activity-icon">${getActivityIcon(a.type)}</div>
            <div class="activity-info">
                <strong>${a.username}</strong> ${a.description}
                <small>${formatDate(a.created_at)}</small>
            </div>
        </div>
    `).join('');
}

function getActivityIcon(type) {
    const icons = {
        'workout': '🏋️',
        'training': '📋',
        'register': '👤',
        'measurement': '⚖️'
    };
    return icons[type] || '📌';
}

// ===== UTILITIES =====
function formatDate(dateStr) {
    if (!dateStr) return '-';
    const date = new Date(dateStr);
    return date.toLocaleDateString('pl-PL', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    });
}

async function logout() {
    try {
        await apiCall('/api/auth/logout', { method: 'POST' });
        window.location.href = '/login';
    } catch (error) {
        window.location.href = '/login';
    }
}

// ===== INIT =====
document.addEventListener('DOMContentLoaded', () => {
    // Check admin access
    checkAdminAccess();
    
    // Init tabs
    initTabs();
    
    // Load initial data
    loadUsers();
    
    // Event listeners
    document.getElementById('userSearch')?.addEventListener('input', filterUsers);
    document.getElementById('exerciseSearch')?.addEventListener('input', filterExercises);
    document.getElementById('addExerciseBtn')?.addEventListener('click', () => openModal('addExerciseModal'));
    document.getElementById('logoutBtn')?.addEventListener('click', logout);
    
    // Forms
    document.getElementById('editUserForm')?.addEventListener('submit', saveUser);
    document.getElementById('editExerciseForm')?.addEventListener('submit', saveExercise);
    document.getElementById('addExerciseForm')?.addEventListener('submit', addNewExercise);
    
    // Close modal on outside click
    document.addEventListener('click', (e) => {
        if (e.target.classList.contains('modal')) {
            e.target.classList.remove('active');
        }
    });
});

async function checkAdminAccess() {
    try {
        const data = await apiCall('/api/auth/me');
        if (data.data?.rola !== 'admin') {
            alert('Brak dostępu - wymagane uprawnienia administratora');
            window.location.href = '/dashboard';
        }
    } catch (error) {
        window.location.href = '/login';
    }
}
