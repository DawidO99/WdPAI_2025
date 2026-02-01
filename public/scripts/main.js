// ===== THEME MANAGEMENT =====
function initTheme() {
    const savedTheme = localStorage.getItem('theme') || 'dark';
    document.body.setAttribute('data-theme', savedTheme);
    
    const themeToggle = document.getElementById('themeToggle');
    if (themeToggle) {
        themeToggle.addEventListener('click', toggleTheme);
    }
}

function toggleTheme() {
    const themes = ['light', 'dark', 'forWomen'];
    const currentTheme = document.body.getAttribute('data-theme');
    const currentIndex = themes.indexOf(currentTheme);
    const nextIndex = (currentIndex + 1) % themes.length;
    const nextTheme = themes[nextIndex];
    
    document.body.setAttribute('data-theme', nextTheme);
    localStorage.setItem('theme', nextTheme);
}

// ===== API HELPER =====
async function apiCall(endpoint, options = {}) {
    try {
        const response = await fetch(endpoint, {
            ...options,
            headers: {
                'Content-Type': 'application/json',
                ...options.headers,
            },
        });
        
        const data = await response.json();
        
        if (!response.ok) {
            throw new Error(data.message || 'Błąd API');
        }
        
        return data;
    } catch (error) {
        console.error('API Error:', error);
        throw error;
    }
}

// ===== DATE FORMATTING =====
function formatDate(dateString) {
    if (!dateString) return 'Brak danych';
    const date = new Date(dateString);
    return date.toLocaleDateString('pl-PL', { 
        year: 'numeric', 
        month: 'long', 
        day: 'numeric' 
    });
}

function formatDateTime(dateString) {
    if (!dateString) return 'Brak danych';
    const date = new Date(dateString);
    return date.toLocaleString('pl-PL', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

function formatDuration(minutes) {
    if (!minutes) return '0 min';
    const hours = Math.floor(minutes / 60);
    const mins = minutes % 60;
    if (hours > 0) {
        return `${hours}h ${mins}min`;
    }
    return `${mins}min`;
}

// ===== MODAL MANAGEMENT =====
function showModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.add('active');
    }
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('active');
    }
}

// Close modal when clicking outside
document.addEventListener('click', (e) => {
    if (e.target.classList.contains('modal')) {
        e.target.classList.remove('active');
    }
});

// ===== DASHBOARD: USER INFO =====
async function loadUserInfo() {
    try {
        const data = await apiCall('/api/auth/me');
        const userInfo = document.getElementById('userInfo');
        if (userInfo && data.data) {
            userInfo.innerHTML = `<span>Witaj, <strong>${data.data.username}</strong>!</span>`;
        }
    } catch (error) {
        console.error('Error loading user info:', error);
    }
}

// ===== DASHBOARD: STATS =====
async function loadStats() {
    try {
        const data = await apiCall('/api/stats');
        
        if (data.data) {
            const stats = data.data;
            
            document.getElementById('totalWorkouts').textContent = stats.total_workouts || 0;
            document.getElementById('totalVolume').textContent = 
                stats.total_volume ? Math.round(stats.total_volume) + ' kg' : '0 kg';
            document.getElementById('lastWorkout').textContent = 
                formatDate(stats.last_workout);
            document.getElementById('currentWeight').textContent = 
                stats.current_weight ? stats.current_weight + ' kg' : 'Brak danych';
        }
    } catch (error) {
        console.error('Error loading stats:', error);
        // Set defaults on error
        document.getElementById('totalWorkouts').textContent = '0';
        document.getElementById('totalVolume').textContent = '0 kg';
        document.getElementById('lastWorkout').textContent = 'Brak danych';
        document.getElementById('currentWeight').textContent = 'Brak danych';
    }
}

// ===== DASHBOARD: RECENT WORKOUTS =====
async function loadRecentWorkouts() {
    try {
        const data = await apiCall('/api/workouts?limit=10');
        const container = document.getElementById('recentWorkouts');
        
        if (!container) return;
        
        if (!data.data || data.data.length === 0) {
            container.innerHTML = `
                <div class="empty-state">
                    <div class="empty-icon">💪</div>
                    <div class="empty-text">Brak treningów</div>
                    <p>Rozpocznij swój pierwszy trening!</p>
                </div>
            `;
            return;
        }
        
        container.innerHTML = data.data.map(workout => `
            <div class="workout-item" onclick="viewWorkout(${workout.id})">
                <div class="workout-header">
                    <div class="workout-name">
                        ${workout.training_name || 'Trening swobodny'}
                    </div>
                    <div class="workout-date">${formatDate(workout.start_time)}</div>
                </div>
                <div class="workout-stats">
                    <div class="workout-stat">
                        <span>⏱</span>
                        <span>${formatDuration(workout.duration_minutes)}</span>
                    </div>
                    <div class="workout-stat">
                        <span>📊</span>
                        <span>${workout.exercise_count || 0} ćwiczeń</span>
                    </div>
                    <div class="workout-stat">
                        <span>💪</span>
                        <span>${workout.total_volume ? Math.round(workout.total_volume) : 0} kg</span>
                    </div>
                </div>
            </div>
        `).join('');
    } catch (error) {
        console.error('Error loading workouts:', error);
    }
}

// ===== DASHBOARD: TRAINING PLANS =====
async function loadTrainingPlans() {
    try {
        const data = await apiCall('/api/trainings');
        const container = document.getElementById('trainingPlans');
        
        if (!container) return;
        
        if (!data.data || data.data.length === 0) {
            container.innerHTML = `
                <div class="empty-state">
                    <div class="empty-icon">📋</div>
                    <div class="empty-text">Brak planów treningowych</div>
                </div>
            `;
            return;
        }
        
        container.innerHTML = data.data.map(training => `
            <div class="training-item" onclick="selectTrainingPlan(${training.id}, '${training.name}')">
                <div class="training-name">${training.name}</div>
                <div class="training-exercises">
                    ${training.exercise_count || 0} ćwiczeń
                </div>
            </div>
        `).join('');
    } catch (error) {
        console.error('Error loading training plans:', error);
    }
}

// ===== DASHBOARD: EXERCISE PROGRESS =====
async function loadExerciseProgress() {
    try {
        const data = await apiCall('/api/stats/exercises');
        const container = document.getElementById('exerciseProgress');
        
        if (!container) return;
        
        if (!data.data || data.data.length === 0) {
            container.innerHTML = `
                <div class="empty-state">
                    <div class="empty-icon">📈</div>
                    <div class="empty-text">Brak postępów</div>
                </div>
            `;
            return;
        }
        
        container.innerHTML = data.data.slice(0, 6).map(exercise => `
            <div class="progress-card">
                <div class="progress-header">
                    <div class="exercise-name">${exercise.exercise_name}</div>
                    <div class="progress-badge">${exercise.times_done}x</div>
                </div>
                <div class="progress-stats">
                    <div class="progress-stat">
                        Rekord: <strong>${exercise.max_weight || 0} kg</strong>
                    </div>
                    <div class="progress-stat">
                        Ostatnio: <strong>${formatDate(exercise.last_performed)}</strong>
                    </div>
                </div>
            </div>
        `).join('');
    } catch (error) {
        console.error('Error loading exercise progress:', error);
    }
}

// ===== WORKOUT: START =====
let currentWorkoutId = null;
let workoutTimer = null;
let workoutSeconds = 0;

async function startWorkout() {
    const trainingId = document.getElementById('trainingPlanSelect')?.value || null;
    const notes = document.getElementById('workoutNotes')?.value || '';
    
    try {
        const data = await apiCall('/api/workouts', {
            method: 'POST',
            body: JSON.stringify({
                training_id: trainingId ? parseInt(trainingId) : null,
                notes: notes
            })
        });
        
        if (data.data && data.data.id) {
            currentWorkoutId = data.data.id;
            closeModal('startWorkoutModal');
            showModal('activeWorkoutModal');
            startWorkoutTimer();
            await loadExercisesForWorkout();
        }
    } catch (error) {
        alert('Błąd: ' + error.message);
    }
}

function startWorkoutTimer() {
    workoutSeconds = 0;
    updateTimerDisplay();
    
    workoutTimer = setInterval(() => {
        workoutSeconds++;
        updateTimerDisplay();
    }, 1000);
}

function updateTimerDisplay() {
    const hours = Math.floor(workoutSeconds / 3600);
    const minutes = Math.floor((workoutSeconds % 3600) / 60);
    const seconds = workoutSeconds % 60;
    
    const display = document.getElementById('workoutTimer');
    if (display) {
        display.textContent = 
            `${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
    }
}

// ===== WORKOUT: EXERCISES =====
let workoutExercises = [];

async function loadExercisesForWorkout() {
    try {
        const data = await apiCall('/api/exercises');
        const select = document.getElementById('exerciseSelect');
        
        if (select && data.data) {
            select.innerHTML = '<option value="">Wybierz ćwiczenie...</option>' +
                data.data.map(ex => `<option value="${ex.id}">${ex.name}</option>`).join('');
        }
    } catch (error) {
        console.error('Error loading exercises:', error);
    }
}

async function addExerciseToWorkout() {
    const exerciseId = document.getElementById('exerciseSelect')?.value;
    const series = document.getElementById('seriesInput')?.value;
    const weight = document.getElementById('weightInput')?.value;
    const reps = document.getElementById('repsInput')?.value;
    
    if (!exerciseId || !series || !weight || !reps) {
        alert('Wypełnij wszystkie pola');
        return;
    }
    
    try {
        const data = await apiCall(`/api/workouts/${currentWorkoutId}/exercises`, {
            method: 'POST',
            body: JSON.stringify({
                exercise_id: parseInt(exerciseId),
                series_number: parseInt(series),
                weight: parseFloat(weight),
                reps: parseInt(reps)
            })
        });
        
        if (data.data) {
            workoutExercises.push(data.data);
            updateExercisesList();
            
            // Clear inputs
            document.getElementById('seriesInput').value = '';
            document.getElementById('weightInput').value = '';
            document.getElementById('repsInput').value = '';
        }
    } catch (error) {
        alert('Błąd: ' + error.message);
    }
}

function updateExercisesList() {
    const container = document.getElementById('exercisesList');
    if (!container) return;
    
    if (workoutExercises.length === 0) {
        container.innerHTML = '<p class="text-secondary">Brak ćwiczeń</p>';
        return;
    }
    
    container.innerHTML = workoutExercises.map((ex, index) => `
        <div class="list-item">
            <div class="list-item-header">
                <strong>${ex.exercise_name || 'Ćwiczenie'}</strong>
                <button class="btn btn-small btn-danger" onclick="removeExerciseFromWorkout(${index})">
                    Usuń
                </button>
            </div>
            <div class="list-item-body">
                ${ex.series_number} serie × ${ex.reps} powtórzeń @ ${ex.weight} kg
            </div>
        </div>
    `).join('');
}

async function removeExerciseFromWorkout(index) {
    const exercise = workoutExercises[index];
    
    try {
        await apiCall(`/api/workouts/${currentWorkoutId}/exercises/${exercise.id}`, {
            method: 'DELETE'
        });
        
        workoutExercises.splice(index, 1);
        updateExercisesList();
    } catch (error) {
        alert('Błąd: ' + error.message);
    }
}

// ===== WORKOUT: COMPLETE =====
async function completeWorkout() {
    if (!currentWorkoutId) return;
    
    if (workoutExercises.length === 0) {
        alert('Dodaj przynajmniej jedno ćwiczenie!');
        return;
    }
    
    clearInterval(workoutTimer);
    const durationMinutes = Math.ceil(workoutSeconds / 60);
    
    try {
        await apiCall(`/api/workouts/${currentWorkoutId}/complete`, {
            method: 'PUT',
            body: JSON.stringify({
                duration_minutes: durationMinutes
            })
        });
        
        alert('Trening zakończony! 🎉');
        closeModal('activeWorkoutModal');
        
        // Reset
        currentWorkoutId = null;
        workoutExercises = [];
        workoutSeconds = 0;
        
        // Reload dashboard
        await loadDashboard();
    } catch (error) {
        alert('Błąd: ' + error.message);
    }
}

// ===== EXERCISES MODAL =====
let allExercises = [];

async function openExercisesModal() {
    showModal('exercisesModal');
    await loadAllExercises();
}

async function loadAllExercises(category = null, query = null) {
    try {
        let endpoint = '/api/exercises';
        
        if (category) {
            endpoint = `/api/exercises/category/${category}`;
        } else if (query) {
            endpoint = `/api/exercises/search?q=${encodeURIComponent(query)}`;
        }
        
        const data = await apiCall(endpoint);
        allExercises = data.data || [];
        renderExercises();
    } catch (error) {
        console.error('Error loading exercises:', error);
    }
}

function renderExercises() {
    const container = document.getElementById('exercisesGrid');
    if (!container) return;
    
    if (allExercises.length === 0) {
        container.innerHTML = `
            <div class="empty-state">
                <p>Brak ćwiczeń</p>
            </div>
        `;
        return;
    }
    
    container.innerHTML = allExercises.map(ex => `
        <div class="exercise-card">
            <div class="exercise-card-name">${ex.name}</div>
            <div class="exercise-card-category">${ex.category}</div>
        </div>
    `).join('');
}

function searchExercises() {
    const query = document.getElementById('exerciseSearch')?.value;
    if (query && query.length >= 2) {
        loadAllExercises(null, query);
    } else {
        loadAllExercises();
    }
}

function filterByCategory(category) {
    // Update active button
    document.querySelectorAll('.category-btn').forEach(btn => {
        btn.classList.remove('active');
    });
    event.target.classList.add('active');
    
    if (category === 'all') {
        loadAllExercises();
    } else {
        loadAllExercises(category);
    }
}

// ===== LOGOUT =====
async function logout() {
    try {
        await apiCall('/api/auth/logout', { method: 'POST' });
        window.location.href = '/login';
    } catch (error) {
        console.error('Error logging out:', error);
        window.location.href = '/login';
    }
}

// ===== VIEW WORKOUT DETAILS =====
async function viewWorkout(workoutId) {
    try {
        const data = await apiCall(`/api/workouts/${workoutId}`);
        // TODO: Show workout details in modal
        console.log('Workout details:', data);
    } catch (error) {
        console.error('Error loading workout:', error);
    }
}

// ===== LOAD DASHBOARD =====
async function loadDashboard() {
    await Promise.all([
        loadUserInfo(),
        loadStats(),
        loadRecentWorkouts(),
        loadTrainingPlans(),
        loadExerciseProgress()
    ]);
}

// ===== INITIALIZE =====
document.addEventListener('DOMContentLoaded', () => {
    initTheme();
    
    // Check if we're on dashboard page
    if (document.getElementById('totalWorkouts')) {
        loadDashboard();
    }
});
