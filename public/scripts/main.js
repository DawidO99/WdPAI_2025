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

function openModal(modalId) {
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
let currentUserId = null;

async function loadUserInfo() {
    try {
        const data = await apiCall('/api/auth/me');
        const userInfo = document.getElementById('userInfo');
        if (userInfo && data.data) {
            currentUserId = data.data.id;
            userInfo.innerHTML = `<span>Witaj, <strong>${data.data.username}</strong>!</span>`;
            
            // Show admin button if user is admin
            if (data.data.rola === 'admin') {
                const adminBtn = document.getElementById('adminPanelBtn');
                if (adminBtn) adminBtn.style.display = 'inline-block';
            }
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
        
        const workouts = data.data?.workouts || data.data || [];
        
        if (!Array.isArray(workouts) || workouts.length === 0) {
            container.innerHTML = `
                <div class="empty-state">
                    <div class="empty-icon">💪</div>
                    <div class="empty-text">Brak treningów</div>
                    <p>Rozpocznij swój pierwszy trening!</p>
                </div>
            `;
            return;
        }
        
        container.innerHTML = workouts.map(workout => `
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
        
        const trainings = data.data?.trainings || [];
        
        if (trainings.length === 0) {
            container.innerHTML = `
                <div class="empty-state">
                    <div class="empty-icon">📋</div>
                    <div class="empty-text">Brak planów treningowych</div>
                </div>
            `;
            return;
        }
        
        container.innerHTML = trainings.map(training => `
            <div class="training-item">
                <div class="training-info" onclick="viewTrainingPlan(${training.id})">
                    <div class="training-name">${training.nazwa}</div>
                    <div class="training-exercises">${training.exercise_count || 0} ćwiczeń</div>
                </div>
                <div class="training-item-actions">
                    <button type="button" class="btn btn-secondary btn-sm" onclick="viewTrainingPlan(${training.id})" title="Podgląd">👁️</button>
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

// ===== WORKOUT: ADD (simple logging) =====
let workoutExercises = []; // All exercises (from plan + manual) in one list
let selectedTrainingId = null;

function openAddWorkoutModal() {
    // Reset state
    workoutExercises = [];
    selectedTrainingId = null;
    document.getElementById('addWorkoutForm')?.reset();
    
    // Set default date to today
    const today = new Date().toISOString().split('T')[0];
    document.getElementById('workoutDate').value = today;
    
    // Reset plan preview
    const preview = document.getElementById('selectedPlanPreview');
    if (preview) preview.style.display = 'none';
    
    // Clear exercises list
    updateWorkoutExercisesList();
    
    // Load data
    loadPlansForWorkoutModal();
    loadExercisesForWorkoutModal();
    
    showModal('addWorkoutModal');
}

async function loadPlansForWorkoutModal() {
    try {
        const data = await apiCall('/api/trainings');
        const select = document.getElementById('workoutPlanSelect');
        const trainings = data.data?.trainings || [];
        
        if (select) {
            select.innerHTML = '<option value="">-- Bez planu (tylko ręczne ćwiczenia) --</option>' +
                trainings.map(t => `<option value="${t.id}">${t.nazwa} (${t.exercise_count || 0} ćw.)</option>`).join('');
        }
    } catch (error) {
        console.error('Error loading plans:', error);
    }
}

async function onPlanSelectChange() {
    // Kept for compatibility - now uses loadPlanExercises() instead
}

async function loadPlanExercises() {
    const select = document.getElementById('workoutPlanSelect');
    const planId = select?.value;
    
    if (!planId) {
        alert('Wybierz plan do załadowania');
        return;
    }
    
    selectedTrainingId = parseInt(planId);
    
    try {
        const data = await apiCall(`/api/trainings/${planId}`);
        const training = data.data;
        const exercises = training?.exercises || [];
        
        if (exercises.length === 0) {
            alert('Ten plan nie ma ćwiczeń');
            return;
        }
        
        // Add exercises from plan to the list (at the end)
        const newExercises = exercises.map(ex => ({
            exercise_id: ex.exercise_id,
            exercise_name: ex.exercise_name,
            series: ex.default_series || 3,
            weight: ex.default_weight || 0,
            reps: ex.default_reps || 10,
            fromPlan: true
        }));
        
        // Check for duplicates
        for (const newEx of newExercises) {
            if (!workoutExercises.find(e => e.exercise_id === newEx.exercise_id)) {
                workoutExercises.push(newEx);
            }
        }
        
        updateWorkoutExercisesList();
        alert(`Załadowano ${exercises.length} ćwiczeń z planu`);
    } catch (error) {
        console.error('Error loading plan details:', error);
        alert('Błąd ładowania planu');
    }
}

function updateWorkoutExercisesList() {
    const container = document.getElementById('workoutExercisesList');
    if (!container) return;
    
    if (workoutExercises.length === 0) {
        container.innerHTML = '<p class="text-muted">Brak ćwiczeń - załaduj plan lub dodaj ręcznie</p>';
        return;
    }
    
    container.innerHTML = workoutExercises.map((ex, i) => `
        <div class="training-exercise-item with-controls">
            <div class="exercise-reorder">
                <button type="button" class="btn-icon" onclick="moveWorkoutExercise(${i}, -1)" ${i === 0 ? 'disabled' : ''}>▲</button>
                <button type="button" class="btn-icon" onclick="moveWorkoutExercise(${i}, 1)" ${i === workoutExercises.length - 1 ? 'disabled' : ''}>▼</button>
            </div>
            <span class="exercise-order">${i + 1}.</span>
            <span class="exercise-name">${ex.exercise_name}${ex.fromPlan ? ' <small style="color:var(--text-secondary)">(plan)</small>' : ''}</span>
            <div class="exercise-params">
                <input type="number" class="param-input" value="${ex.series}" min="1" 
                    onchange="updateWorkoutExerciseListParam(${i}, 'series', this.value)" title="Serie">
                <span>x</span>
                <input type="number" class="param-input" value="${ex.reps}" min="1" 
                    onchange="updateWorkoutExerciseListParam(${i}, 'reps', this.value)" title="Powtórzenia">
                <span>@</span>
                <input type="number" class="param-input param-weight" value="${ex.weight}" min="0" step="0.5" 
                    onchange="updateWorkoutExerciseListParam(${i}, 'weight', this.value)" title="Ciężar">
                <span>kg</span>
            </div>
            <button type="button" class="btn btn-danger btn-sm" onclick="removeWorkoutExercise(${i})">✕</button>
        </div>
    `).join('');
}

function moveWorkoutExercise(index, direction) {
    const newIndex = index + direction;
    if (newIndex < 0 || newIndex >= workoutExercises.length) return;
    
    const temp = workoutExercises[index];
    workoutExercises[index] = workoutExercises[newIndex];
    workoutExercises[newIndex] = temp;
    
    updateWorkoutExercisesList();
}

function updateWorkoutExerciseListParam(index, param, value) {
    if (index < 0 || index >= workoutExercises.length) return;
    
    if (param === 'weight') {
        workoutExercises[index][param] = parseFloat(value) || 0;
    } else {
        workoutExercises[index][param] = parseInt(value) || 1;
    }
}

function removeWorkoutExercise(index) {
    workoutExercises.splice(index, 1);
    updateWorkoutExercisesList();
}

async function loadExercisesForWorkoutModal() {
    try {
        const data = await apiCall('/api/exercises');
        const select = document.getElementById('workoutExerciseSelect');
        const exercises = data.data?.exercises || [];
        
        if (select) {
            select.innerHTML = '<option value="">Wybierz ćwiczenie...</option>' +
                exercises.map(ex => `<option value="${ex.id}" data-name="${ex.nazwa}" title="${ex.opis || ''}">${ex.nazwa} (${ex.opis ? ex.opis.substring(0, 30) : ex.kategoria})</option>`).join('');
        }
    } catch (error) {
        console.error('Error loading exercises:', error);
    }
}

function addExerciseToNewWorkout() {
    const select = document.getElementById('workoutExerciseSelect');
    const exerciseId = select?.value;
    const exerciseName = select?.options[select.selectedIndex]?.dataset?.name || select?.options[select.selectedIndex]?.text;
    const series = document.getElementById('workoutExerciseSeries')?.value || 3;
    const weight = document.getElementById('workoutExerciseWeight')?.value || 0;
    const reps = document.getElementById('workoutExerciseReps')?.value || 10;
    
    if (!exerciseId) {
        alert('Wybierz ćwiczenie');
        return;
    }
    
    if (workoutExercises.find(e => e.exercise_id == exerciseId)) {
        alert('To ćwiczenie jest już dodane');
        return;
    }
    
    workoutExercises.push({
        exercise_id: parseInt(exerciseId),
        exercise_name: exerciseName,
        series: parseInt(series),
        weight: parseFloat(weight),
        reps: parseInt(reps),
        fromPlan: false
    });
    
    updateWorkoutExercisesList();
    
    // Reset
    select.value = '';
}

async function saveWorkout() {
    const date = document.getElementById('workoutDate')?.value;
    const duration = document.getElementById('workoutDuration')?.value || 60;
    const notes = document.getElementById('workoutNotes')?.value || '';
    
    if (!date) {
        alert('Podaj datę treningu');
        return;
    }
    
    if (workoutExercises.length === 0) {
        alert('Dodaj przynajmniej jedno ćwiczenie');
        return;
    }
    
    try {
        // 1. Create workout session
        const workoutData = await apiCall('/api/workouts', {
            method: 'POST',
            body: JSON.stringify({
                training_id: selectedTrainingId,
                notes: notes,
                date: date
            })
        });
        
        const workoutId = workoutData.data?.id;
        
        if (!workoutId) {
            throw new Error('Nie udało się utworzyć treningu');
        }
        
        // 2. Add all exercises in order
        for (const ex of workoutExercises) {
            await apiCall(`/api/workouts/${workoutId}/exercises`, {
                method: 'POST',
                body: JSON.stringify({
                    exercise_id: ex.exercise_id,
                    series: ex.series,
                    weight: ex.weight,
                    reps: ex.reps
                })
            });
        }
        
        // 3. Complete workout with duration
        await apiCall(`/api/workouts/${workoutId}/complete`, {
            method: 'PUT',
            body: JSON.stringify({ duration: parseInt(duration) })
        });
        
        closeModal('addWorkoutModal');
        alert('Trening zapisany! 🎉');
        
        // Reset and reload
        workoutExercises = [];
        selectedTrainingId = null;
        await loadDashboard();
        
    } catch (error) {
        alert('Błąd: ' + error.message);
    }
}

// ===== TRAINING PLANS: VIEW & SELECT =====
let currentViewingTrainingId = null;

async function viewTrainingPlan(trainingId) {
    currentViewingTrainingId = trainingId;
    
    const titleEl = document.getElementById('viewTrainingTitle');
    const descEl = document.getElementById('viewTrainingDescription');
    const exercisesEl = document.getElementById('viewTrainingExercises');
    
    exercisesEl.innerHTML = '<div class="loading">Ładowanie...</div>';
    showModal('viewTrainingModal');
    
    try {
        const data = await apiCall(`/api/trainings/${trainingId}`);
        const training = data.data;
        
        titleEl.textContent = `📋 ${training.nazwa}`;
        descEl.textContent = training.opis || 'Brak opisu';
        
        const exercises = training.exercises || [];
        
        if (exercises.length === 0) {
            exercisesEl.innerHTML = '<p class="text-muted">Ten plan nie zawiera ćwiczeń</p>';
        } else {
            exercisesEl.innerHTML = exercises.map((ex, i) => `
                <div class="training-exercise-item" title="${ex.exercise_desc || ex.opis || ''}">
                    <span class="exercise-order">${i + 1}.</span>
                    <div class="exercise-info">
                        <span class="exercise-name">${ex.exercise_name || ex.nazwa}</span>
                        <span class="exercise-desc">${ex.exercise_desc || ex.opis || ''}</span>
                    </div>
                    <span class="exercise-details">${ex.default_series || 3}x${ex.default_reps || 10} @ ${ex.default_weight || 0}kg</span>
                </div>
            `).join('');
        }
    } catch (error) {
        exercisesEl.innerHTML = '<p class="text-danger">Błąd ładowania planu</p>';
    }
}

function useTrainingPlan() {
    if (!currentViewingTrainingId) return;
    
    closeModal('viewTrainingModal');
    openAddWorkoutModal();
    
    // Wait for modal to open, then select and load the plan
    setTimeout(async () => {
        const select = document.getElementById('workoutPlanSelect');
        if (select) {
            select.value = currentViewingTrainingId;
            await loadPlanExercises();
        }
    }, 100);
}

async function deleteTrainingPlan() {
    if (!currentViewingTrainingId) return;
    
    if (!confirm('Na pewno usunąć ten plan treningowy?')) return;
    
    try {
        await apiCall(`/api/trainings/${currentViewingTrainingId}`, {
            method: 'DELETE'
        });
        
        closeModal('viewTrainingModal');
        alert('Plan usunięty');
        currentViewingTrainingId = null;
        await loadTrainingPlans();
    } catch (error) {
        alert('Błąd: ' + error.message);
    }
}

// ===== EDIT TRAINING PLAN =====
let editTrainingExercises = [];

async function openEditTrainingModal() {
    if (!currentViewingTrainingId) return;
    
    closeModal('viewTrainingModal');
    showModal('editTrainingModal');
    
    document.getElementById('editTrainingExercisesList').innerHTML = '<div class="loading">Ładowanie...</div>';
    
    try {
        // Load training data
        const data = await apiCall(`/api/trainings/${currentViewingTrainingId}`);
        const training = data.data;
        
        document.getElementById('editTrainingId').value = training.id;
        document.getElementById('editTrainingName').value = training.nazwa;
        document.getElementById('editTrainingDescription').value = training.opis || '';
        
        // Store exercises with their DB IDs
        editTrainingExercises = (training.exercises || []).map(ex => ({
            id: ex.id, // training_exercises.id
            exercise_id: ex.exercise_id,
            exercise_name: ex.exercise_name,
            default_series: ex.default_series || 3,
            default_weight: ex.default_weight || 0,
            default_reps: ex.default_reps || 10
        }));
        
        updateEditTrainingExercisesList();
        
        // Load exercises for select
        await loadExercisesForEditTrainingModal();
    } catch (error) {
        alert('Błąd: ' + error.message);
    }
}

async function loadExercisesForEditTrainingModal() {
    try {
        const data = await apiCall('/api/exercises');
        const select = document.getElementById('editTrainingExerciseSelect');
        const exercises = data.data?.exercises || [];
        
        if (select) {
            select.innerHTML = '<option value="">Dodaj ćwiczenie...</option>' +
                exercises.map(ex => `<option value="${ex.id}" data-name="${ex.nazwa}" data-desc="${ex.opis || ''}">${ex.nazwa} (${ex.opis ? ex.opis.substring(0, 25) + '...' : ex.kategoria})</option>`).join('');
        }
    } catch (error) {
        console.error('Error loading exercises:', error);
    }
}

function addExerciseToEditTrainingPlan() {
    const select = document.getElementById('editTrainingExerciseSelect');
    const exerciseId = select?.value;
    const exerciseName = select?.options[select.selectedIndex]?.dataset?.name;
    const series = document.getElementById('editTrainingExerciseSeries')?.value || 3;
    const weight = document.getElementById('editTrainingExerciseWeight')?.value || 0;
    const reps = document.getElementById('editTrainingExerciseReps')?.value || 10;
    
    if (!exerciseId) {
        alert('Wybierz ćwiczenie');
        return;
    }
    
    if (editTrainingExercises.find(e => e.exercise_id == exerciseId)) {
        alert('To ćwiczenie jest już w planie');
        return;
    }
    
    editTrainingExercises.push({
        id: null, // New exercise, no DB id yet
        exercise_id: parseInt(exerciseId),
        exercise_name: exerciseName,
        default_series: parseInt(series),
        default_weight: parseFloat(weight),
        default_reps: parseInt(reps),
        isNew: true
    });
    
    updateEditTrainingExercisesList();
    select.value = '';
}

async function removeExerciseFromEditTraining(index) {
    const exercise = editTrainingExercises[index];
    
    // If it has a DB id, delete from server
    if (exercise.id && !exercise.isNew) {
        try {
            await apiCall(`/api/trainings/${currentViewingTrainingId}/exercises/${exercise.id}`, {
                method: 'DELETE'
            });
        } catch (error) {
            alert('Błąd usuwania: ' + error.message);
            return;
        }
    }
    
    editTrainingExercises.splice(index, 1);
    updateEditTrainingExercisesList();
}

function updateEditTrainingExercisesList() {
    const container = document.getElementById('editTrainingExercisesList');
    if (!container) return;
    
    if (editTrainingExercises.length === 0) {
        container.innerHTML = '<p class="text-muted">Brak ćwiczeń</p>';
        return;
    }
    
    container.innerHTML = editTrainingExercises.map((ex, i) => `
        <div class="training-exercise-item ${ex.isNew ? 'new-item' : ''}" data-index="${i}">
            <div class="exercise-reorder">
                <button type="button" class="btn-icon" onclick="moveExerciseInEditTraining(${i}, -1)" ${i === 0 ? 'disabled' : ''}>▲</button>
                <button type="button" class="btn-icon" onclick="moveExerciseInEditTraining(${i}, 1)" ${i === editTrainingExercises.length - 1 ? 'disabled' : ''}>▼</button>
            </div>
            <span class="exercise-order">${i + 1}.</span>
            <span class="exercise-name">${ex.exercise_name}</span>
            <div class="exercise-params">
                <input type="number" class="param-input" value="${ex.default_series}" min="1" onchange="updateEditTrainingExerciseParam(${i}, 'default_series', this.value)" title="Serie">
                <span>x</span>
                <input type="number" class="param-input" value="${ex.default_reps}" min="1" onchange="updateEditTrainingExerciseParam(${i}, 'default_reps', this.value)" title="Powtórzenia">
                <span>@</span>
                <input type="number" class="param-input param-weight" value="${ex.default_weight}" min="0" step="0.5" onchange="updateEditTrainingExerciseParam(${i}, 'default_weight', this.value)" title="Ciężar">
                <span>kg</span>
            </div>
            <button type="button" class="btn btn-danger btn-sm" onclick="removeExerciseFromEditTraining(${i})">✕</button>
        </div>
    `).join('');
}

function moveExerciseInEditTraining(index, direction) {
    const newIndex = index + direction;
    if (newIndex < 0 || newIndex >= editTrainingExercises.length) return;
    
    const temp = editTrainingExercises[index];
    editTrainingExercises[index] = editTrainingExercises[newIndex];
    editTrainingExercises[newIndex] = temp;
    
    // Mark both as modified
    editTrainingExercises[index].modified = true;
    editTrainingExercises[newIndex].modified = true;
    
    updateEditTrainingExercisesList();
}

function updateEditTrainingExerciseParam(index, param, value) {
    if (param === 'default_weight') {
        editTrainingExercises[index][param] = parseFloat(value) || 0;
    } else {
        editTrainingExercises[index][param] = parseInt(value) || 1;
    }
    editTrainingExercises[index].modified = true;
}

async function saveEditTraining() {
    const trainingId = document.getElementById('editTrainingId')?.value;
    const nazwa = document.getElementById('editTrainingName')?.value;
    const opis = document.getElementById('editTrainingDescription')?.value || '';
    
    if (!nazwa) {
        alert('Podaj nazwę planu');
        return;
    }
    
    try {
        // 1. Update training info
        await apiCall(`/api/trainings/${trainingId}`, {
            method: 'PUT',
            body: JSON.stringify({ nazwa, opis })
        });
        
        // 2. Process exercises - update ALL existing exercises (for order changes)
        for (let i = 0; i < editTrainingExercises.length; i++) {
            const ex = editTrainingExercises[i];
            
            if (ex.isNew) {
                // Add new exercise
                await apiCall(`/api/trainings/${trainingId}/exercises`, {
                    method: 'POST',
                    body: JSON.stringify({
                        exercise_id: ex.exercise_id,
                        kolejnosc: i + 1,
                        series_domyslne: ex.default_series,
                        ciezar_domyslny: ex.default_weight,
                        powtorzenia_domyslne: ex.default_reps
                    })
                });
            } else if (ex.id) {
                // Update existing exercise (always update to save order changes)
                await apiCall(`/api/trainings/${trainingId}/exercises/${ex.id}`, {
                    method: 'PUT',
                    body: JSON.stringify({
                        kolejnosc: i + 1,
                        series_domyslne: ex.default_series,
                        ciezar_domyslny: ex.default_weight,
                        powtorzenia_domyslne: ex.default_reps
                    })
                });
            }
        }
        
        closeModal('editTrainingModal');
        alert('Plan zaktualizowany! 🎉');
        await loadTrainingPlans();
    } catch (error) {
        alert('Błąd: ' + error.message);
    }
}

// ===== VIEW/EDIT WORKOUT DETAILS =====
let currentWorkoutId = null;
let currentWorkoutExercises = [];
let currentWorkoutData = null;

async function viewWorkout(workoutId) {
    currentWorkoutId = workoutId;
    showModal('viewWorkoutModal');
    
    document.getElementById('viewWorkoutExercises').innerHTML = '<div class="loading">Ładowanie...</div>';
    
    try {
        const data = await apiCall(`/api/workouts/${workoutId}`);
        const workout = data.data;
        currentWorkoutData = workout;
        
        document.getElementById('viewWorkoutTitle').textContent = `🏋️ ${workout.training_name || 'Trening swobodny'}`;
        
        // Editable fields
        const dateValue = (workout.start_time || workout.data || '').split(' ')[0];
        document.getElementById('editWorkoutDate').value = dateValue;
        document.getElementById('editWorkoutDuration').value = workout.duration_minutes || workout.czas_trwania || 0;
        document.getElementById('editWorkoutNotes').value = workout.notes || workout.notatka || '';
        
        currentWorkoutExercises = workout.exercises || [];
        updateViewWorkoutExercisesList();
        
        // Load exercises for add select
        await loadExercisesForWorkoutView();
    } catch (error) {
        document.getElementById('viewWorkoutExercises').innerHTML = '<p class="text-danger">Błąd ładowania</p>';
    }
}

async function loadExercisesForWorkoutView() {
    try {
        const data = await apiCall('/api/exercises');
        const select = document.getElementById('workoutAddExerciseSelect');
        const exercises = data.data?.exercises || [];
        
        if (select) {
            select.innerHTML = '<option value="">Dodaj ćwiczenie...</option>' +
                exercises.map(ex => `<option value="${ex.id}" data-name="${ex.nazwa}" data-desc="${ex.opis || ''}">${ex.nazwa} (${ex.opis ? ex.opis.substring(0, 25) + '...' : ex.kategoria})</option>`).join('');
        }
    } catch (error) {
        console.error('Error loading exercises:', error);
    }
}

function updateViewWorkoutExercisesList() {
    const container = document.getElementById('viewWorkoutExercises');
    if (!container) return;
    
    if (currentWorkoutExercises.length === 0) {
        container.innerHTML = '<p class="text-muted">Brak ćwiczeń</p>';
        return;
    }
    
    container.innerHTML = currentWorkoutExercises.map((ex, i) => `
        <div class="training-exercise-item" data-index="${i}">
            <div class="exercise-reorder">
                <button type="button" class="btn-icon" onclick="moveExerciseInWorkout(${i}, -1)" ${i === 0 ? 'disabled' : ''}>▲</button>
                <button type="button" class="btn-icon" onclick="moveExerciseInWorkout(${i}, 1)" ${i === currentWorkoutExercises.length - 1 ? 'disabled' : ''}>▼</button>
            </div>
            <span class="exercise-order">${i + 1}.</span>
            <span class="exercise-name">${ex.exercise_name || ex.nazwa}</span>
            <div class="exercise-params">
                <input type="number" class="param-input" value="${ex.series || ex.serie}" min="1" onchange="updateWorkoutExerciseParam(${i}, 'series', this.value)" title="Serie">
                <span>x</span>
                <input type="number" class="param-input" value="${ex.reps || ex.powtorzenia}" min="1" onchange="updateWorkoutExerciseParam(${i}, 'reps', this.value)" title="Powtórzenia">
                <span>@</span>
                <input type="number" class="param-input param-weight" value="${ex.weight || ex.ciezar}" min="0" step="0.5" onchange="updateWorkoutExerciseParam(${i}, 'weight', this.value)" title="Ciężar">
                <span>kg</span>
            </div>
            <button type="button" class="btn btn-danger btn-sm" onclick="removeExerciseFromWorkout(${ex.id})">✕</button>
        </div>
    `).join('');
}

function moveExerciseInWorkout(index, direction) {
    const newIndex = index + direction;
    if (newIndex < 0 || newIndex >= currentWorkoutExercises.length) return;
    
    const temp = currentWorkoutExercises[index];
    currentWorkoutExercises[index] = currentWorkoutExercises[newIndex];
    currentWorkoutExercises[newIndex] = temp;
    
    updateViewWorkoutExercisesList();
    
    // Save order to server
    saveWorkoutExercisesOrder();
}

async function saveWorkoutExercisesOrder() {
    try {
        for (let i = 0; i < currentWorkoutExercises.length; i++) {
            const ex = currentWorkoutExercises[i];
            await apiCall(`/api/workouts/${currentWorkoutId}/exercises/${ex.id}`, {
                method: 'PUT',
                body: JSON.stringify({
                    series: ex.series || ex.serie || 3,
                    weight: ex.weight || ex.ciezar || 0,
                    reps: ex.reps || ex.powtorzenia || 10,
                    kolejnosc: i + 1
                })
            });
        }
    } catch (error) {
        console.error('Error saving order:', error);
    }
}

async function updateWorkoutExerciseParam(index, param, value) {
    const ex = currentWorkoutExercises[index];
    const numValue = param === 'weight' ? parseFloat(value) || 0 : parseInt(value) || 1;
    
    // Update local
    ex[param] = numValue;
    
    // Update on server
    try {
        await apiCall(`/api/workouts/${currentWorkoutId}/exercises/${ex.id}`, {
            method: 'PUT',
            body: JSON.stringify({
                series: ex.series || ex.serie,
                weight: ex.weight || ex.ciezar,
                reps: ex.reps || ex.powtorzenia
            })
        });
        
        // Reload stats
        loadStats();
    } catch (error) {
        console.error('Error updating exercise:', error);
    }
}

async function addExerciseToExistingWorkout() {
    const select = document.getElementById('workoutAddExerciseSelect');
    const exerciseId = select?.value;
    const exerciseName = select?.options[select.selectedIndex]?.dataset?.name;
    const series = document.getElementById('workoutAddExerciseSeries')?.value || 3;
    const weight = document.getElementById('workoutAddExerciseWeight')?.value || 0;
    const reps = document.getElementById('workoutAddExerciseReps')?.value || 10;
    
    if (!exerciseId) {
        alert('Wybierz ćwiczenie');
        return;
    }
    
    try {
        const data = await apiCall(`/api/workouts/${currentWorkoutId}/exercises`, {
            method: 'POST',
            body: JSON.stringify({
                exercise_id: parseInt(exerciseId),
                series: parseInt(series),
                weight: parseFloat(weight),
                reps: parseInt(reps)
            })
        });
        
        currentWorkoutExercises.push({
            id: data.data?.id,
            exercise_id: exerciseId,
            exercise_name: exerciseName,
            series: parseInt(series),
            weight: parseFloat(weight),
            reps: parseInt(reps)
        });
        
        updateViewWorkoutExercisesList();
        select.value = '';
        
        // Reload dashboard stats
        loadStats();
        loadRecentWorkouts();
    } catch (error) {
        alert('Błąd: ' + error.message);
    }
}

async function removeExerciseFromWorkout(exerciseId) {
    try {
        await apiCall(`/api/workouts/${currentWorkoutId}/exercises/${exerciseId}`, {
            method: 'DELETE'
        });
        
        currentWorkoutExercises = currentWorkoutExercises.filter(ex => ex.id !== exerciseId);
        updateViewWorkoutExercisesList();
        
        // Reload dashboard stats
        loadStats();
        loadRecentWorkouts();
    } catch (error) {
        alert('Błąd: ' + error.message);
    }
}

async function saveWorkoutChanges() {
    const date = document.getElementById('editWorkoutDate')?.value;
    const duration = document.getElementById('editWorkoutDuration')?.value;
    const notes = document.getElementById('editWorkoutNotes')?.value;
    
    try {
        await apiCall(`/api/workouts/${currentWorkoutId}`, {
            method: 'PUT',
            body: JSON.stringify({
                date: date,
                duration: parseInt(duration) || 0,
                notes: notes
            })
        });
        
        alert('Trening zaktualizowany! 🎉');
        closeModal('viewWorkoutModal');
        loadRecentWorkouts();
        loadStats();
    } catch (error) {
        alert('Błąd: ' + error.message);
    }
}

// ===== EXERCISES MODAL =====
let allExercises = [];

async function openExercisesModal() {
    showModal('exercisesModal');
    
    // Attach event listener for custom exercise button (in case it wasn't attached before)
    const addCustomBtn = document.getElementById('addCustomExerciseBtn');
    if (addCustomBtn && !addCustomBtn.hasAttribute('data-listener')) {
        addCustomBtn.setAttribute('data-listener', 'true');
        addCustomBtn.addEventListener('click', addCustomExercise);
    }
    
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
        allExercises = data.data?.exercises || data.data || [];
        renderExercises();
    } catch (error) {
        console.error('Error loading exercises:', error);
    }
}

function renderExercises() {
    const container = document.getElementById('exercisesList');
    if (!container) return;
    
    if (allExercises.length === 0) {
        container.innerHTML = `
            <div class="empty-state">
                <p>Brak ćwiczeń</p>
            </div>
        `;
        return;
    }
    
    container.innerHTML = allExercises.map(ex => {
        const isOwner = ex.user_id && ex.user_id === currentUserId;
        const ownerBadge = isOwner ? '<span class="exercise-owner-badge">Twoje</span>' : '';
        const editButtons = isOwner ? `
            <div class="exercise-card-actions">
                <button class="btn-icon" onclick="openEditExerciseModal(${ex.id})" title="Edytuj">✏️</button>
                <button class="btn-icon" onclick="deleteUserExercise(${ex.id}, '${ex.nazwa.replace(/'/g, "\\'")}')" title="Usuń">🗑️</button>
            </div>
        ` : '';
        
        return `
            <div class="exercise-card ${isOwner ? 'exercise-card-owned' : ''}" title="${ex.opis || ''}">
                <div class="exercise-card-header">
                    <div class="exercise-card-name">${ex.nazwa}</div>
                    ${ownerBadge}
                </div>
                <div class="exercise-card-desc">${ex.opis || ''}</div>
                <div class="exercise-card-footer">
                    <span class="exercise-card-category">${ex.kategoria} • ${ex.typ || 'compound'}</span>
                    ${editButtons}
                </div>
            </div>
        `;
    }).join('');
}

function searchExercises() {
    const query = document.getElementById('exerciseSearchInput')?.value;
    if (query && query.length >= 2) {
        loadAllExercises(null, query);
    } else {
        loadAllExercises();
    }
}

function filterByCategory(category) {
    // Update active button
    document.querySelectorAll('.filter-btn').forEach(btn => {
        btn.classList.remove('active');
    });
    event.target.classList.add('active');
    
    if (category === 'all') {
        loadAllExercises();
    } else {
        loadAllExercises(category);
    }
}

// Add custom exercise
async function addCustomExercise() {
    const nameInput = document.getElementById('newExerciseName');
    const categorySelect = document.getElementById('newExerciseCategory');
    const descInput = document.getElementById('newExerciseDesc');
    
    const nazwa = nameInput?.value?.trim();
    const kategoria = categorySelect?.value;
    const opis = descInput?.value?.trim() || '';
    
    if (!nazwa) {
        alert('Podaj nazwę ćwiczenia');
        return;
    }
    if (!kategoria) {
        alert('Wybierz kategorię');
        return;
    }
    
    try {
        await apiCall('/api/exercises', {
            method: 'POST',
            body: JSON.stringify({ nazwa, kategoria, opis, typ: 'compound' })
        });
        
        alert('Ćwiczenie dodane! 🎉');
        nameInput.value = '';
        categorySelect.value = '';
        if (descInput) descInput.value = '';
        
        // Reload exercises list
        await loadAllExercises();
        
        // Also reload the workout exercise select
        await loadExercisesForWorkoutModal();
    } catch (error) {
        console.error('Error adding exercise:', error);
        alert('Błąd: ' + (error.message || 'Błąd dodawania ćwiczenia'));
    }
}

// ===== USER EXERCISE EDIT/DELETE =====
let editingExerciseId = null;

function openEditExerciseModal(exerciseId) {
    const exercise = allExercises.find(ex => ex.id === exerciseId);
    if (!exercise) return;
    
    editingExerciseId = exerciseId;
    
    document.getElementById('editExerciseId').value = exercise.id;
    document.getElementById('editExerciseName').value = exercise.nazwa;
    document.getElementById('editExerciseCategory').value = exercise.kategoria;
    document.getElementById('editExerciseDesc').value = exercise.opis || '';
    
    openModal('editExerciseModal');
}

async function saveEditedExercise() {
    if (!editingExerciseId) return;
    
    const nazwa = document.getElementById('editExerciseName')?.value?.trim();
    const kategoria = document.getElementById('editExerciseCategory')?.value;
    const opis = document.getElementById('editExerciseDesc')?.value?.trim() || '';
    
    if (!nazwa) {
        alert('Podaj nazwę ćwiczenia');
        return;
    }
    if (!kategoria) {
        alert('Wybierz kategorię');
        return;
    }
    
    try {
        await apiCall(`/api/exercises/${editingExerciseId}`, {
            method: 'PUT',
            body: JSON.stringify({ nazwa, kategoria, opis })
        });
        
        alert('Ćwiczenie zaktualizowane! ✅');
        closeModal('editExerciseModal');
        editingExerciseId = null;
        
        await loadAllExercises();
        await loadExercisesForWorkoutModal();
    } catch (error) {
        console.error('Error updating exercise:', error);
        alert('Błąd: ' + (error.message || 'Błąd aktualizacji ćwiczenia'));
    }
}

let deleteExerciseConfirm = null;

async function deleteUserExercise(exerciseId, exerciseName) {
    if (deleteExerciseConfirm === exerciseId) {
        // Second click - confirm delete
        try {
            await apiCall(`/api/exercises/${exerciseId}`, { method: 'DELETE' });
            alert('Ćwiczenie usunięte! 🗑️');
            await loadAllExercises();
            await loadExercisesForWorkoutModal();
        } catch (error) {
            console.error('Error deleting exercise:', error);
            alert('Błąd: ' + (error.message || 'Błąd usuwania ćwiczenia'));
        }
        deleteExerciseConfirm = null;
    } else {
        // First click - ask for confirmation
        deleteExerciseConfirm = exerciseId;
        alert(`Kliknij ponownie aby potwierdzić usunięcie "${exerciseName}"`);
        setTimeout(() => { deleteExerciseConfirm = null; }, 3000);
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

// ===== LOAD DASHBOARD =====
async function loadDashboard() {
    await Promise.all([
        loadUserInfo(),
        loadStats(),
        loadRecentWorkouts(),
        loadTrainingPlans(),
        loadExerciseProgress(),
        loadCurrentWeight()
    ]);
}

// Load current weight for dashboard
async function loadCurrentWeight() {
    try {
        const data = await apiCall('/api/measurements/stats');
        if (data.data?.current_weight) {
            document.getElementById('currentWeight').textContent = `${data.data.current_weight} kg`;
        }
    } catch (error) {
        console.error('Error loading weight:', error);
    }
}

// ===== INITIALIZE =====
document.addEventListener('DOMContentLoaded', () => {
    console.log('🚀 Initializing DevLift...');
    initTheme();
    
    // Check if we're on dashboard page
    if (document.getElementById('totalWorkouts')) {
        console.log('📊 Loading dashboard...');
        loadDashboard();
        
        // Event listeners for buttons
        const addWorkoutBtn = document.getElementById('addWorkoutBtn');
        const addMeasurementBtn = document.getElementById('addMeasurementBtn');
        const viewExBtn = document.getElementById('viewExercisesBtn');
        const viewStatsBtn = document.getElementById('viewStatsBtn');
        const exportDataBtn = document.getElementById('exportDataBtn');
        const logoutBtn = document.getElementById('logoutBtn');
        const createTrainingBtn = document.getElementById('createTrainingBtn');
        const useTrainingBtn = document.getElementById('useTrainingBtn');
        const deleteTrainingBtn = document.getElementById('deleteTrainingBtn');
        
        addWorkoutBtn?.addEventListener('click', () => {
            console.log('✅ Add workout clicked');
            openAddWorkoutModal();
        });
        addMeasurementBtn?.addEventListener('click', () => {
            console.log('✅ Add measurement clicked');
            openMeasurementsModal();
        });
        viewExBtn?.addEventListener('click', () => {
            console.log('✅ View exercises clicked');
            openExercisesModal();
        });
        viewStatsBtn?.addEventListener('click', () => {
            console.log('✅ View stats clicked');
            openStatsModal();
        });
        exportDataBtn?.addEventListener('click', () => {
            console.log('✅ Export clicked');
            openModal('exportModal');
        });
        logoutBtn?.addEventListener('click', () => {
            console.log('✅ Logout clicked');
            logout();
        });
        createTrainingBtn?.addEventListener('click', () => {
            console.log('✅ Create training clicked');
            openCreateTrainingModal();
        });
        useTrainingBtn?.addEventListener('click', () => {
            console.log('✅ Use training clicked');
            useTrainingPlan();
        });
        deleteTrainingBtn?.addEventListener('click', () => {
            console.log('✅ Delete training clicked');
            deleteTrainingPlan();
        });
        
        // Edit training button
        const editTrainingBtn = document.getElementById('editTrainingBtn');
        editTrainingBtn?.addEventListener('click', () => {
            console.log('✅ Edit training clicked');
            openEditTrainingModal();
        });
        
        // Add measurement form
        const addMeasurementForm = document.getElementById('addMeasurementForm');
        addMeasurementForm?.addEventListener('submit', (e) => {
            console.log('✅ Add measurement form submitted');
            addMeasurement(e);
        });
        
        // Add workout form
        const addWorkoutForm = document.getElementById('addWorkoutForm');
        addWorkoutForm?.addEventListener('submit', (e) => {
            console.log('✅ Add workout form submitted');
            e.preventDefault();
            saveWorkout();
        });
        
        // Create training form
        const createTrainingForm = document.getElementById('createTrainingForm');
        createTrainingForm?.addEventListener('submit', (e) => {
            console.log('✅ Create training form submitted');
            e.preventDefault();
            createTraining();
        });
        
        // Edit training form
        const editTrainingForm = document.getElementById('editTrainingForm');
        editTrainingForm?.addEventListener('submit', (e) => {
            console.log('✅ Edit training form submitted');
            e.preventDefault();
            saveEditTraining();
        });
        
        // Exercise search
        const searchInput = document.getElementById('exerciseSearchInput');
        searchInput?.addEventListener('input', () => {
            console.log('✅ Search input changed');
            searchExercises();
        });
        
        // Category filters
        document.querySelectorAll('.filter-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                console.log('✅ Filter clicked:', e.target.dataset.category);
                document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
                e.target.classList.add('active');
                const category = e.target.dataset.category;
                if (category === 'all') {
                    loadAllExercises();
                } else {
                    loadAllExercises(category);
                }
            });
        });
        
        // Add custom exercise button
        const addCustomBtn = document.getElementById('addCustomExerciseBtn');
        addCustomBtn?.addEventListener('click', addCustomExercise);
        
        console.log('✅ All event listeners attached');
    }
});

// ===== LOAD TRAINING PLANS FOR MODAL =====
// ===== STATS MODAL =====
async function openStatsModal() {
    showModal('statsModal');
    await loadStatsModal();
}

async function loadStatsModal() {
    try {
        // Load summary stats
        const statsData = await apiCall('/api/stats');
        const summaryContainer = document.getElementById('statsSummary');
        
        if (summaryContainer && statsData.data) {
            const stats = statsData.data;
            summaryContainer.innerHTML = `
                <div class="stat-card">
                    <div class="stat-icon">🏋️</div>
                    <div class="stat-info">
                        <h3>${stats.total_workouts || 0}</h3>
                        <p>Treningi</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">📊</div>
                    <div class="stat-info">
                        <h3>${stats.total_volume ? Math.round(stats.total_volume) + ' kg' : '0 kg'}</h3>
                        <p>Całkowity Volume</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">⏱️</div>
                    <div class="stat-info">
                        <h3>${stats.avg_workout_time ? Math.round(stats.avg_workout_time) + ' min' : '-'}</h3>
                        <p>Śr. czas treningu</p>
                    </div>
                </div>
            `;
        }

        // Load exercise progress
        const progressData = await apiCall('/api/stats/exercises');
        const progressContainer = document.getElementById('statsProgress');
        
        if (progressContainer) {
            const exercises = progressData.data || [];
            
            if (exercises.length === 0) {
                progressContainer.innerHTML = '<p class="text-muted">Brak danych o postępach</p>';
            } else {
                progressContainer.innerHTML = exercises.map(ex => `
                    <div class="progress-item">
                        <div class="progress-name">${ex.exercise_name}</div>
                        <div class="progress-stats">
                            <span>Max: <strong>${ex.max_weight || 0} kg</strong></span>
                            <span>Wykonano: <strong>${ex.times_done}x</strong></span>
                        </div>
                    </div>
                `).join('');
            }
        }
    } catch (error) {
        console.error('Error loading stats modal:', error);
    }
}

// ===== CREATE TRAINING =====
let trainingPlanExercises = [];

async function openCreateTrainingModal() {
    trainingPlanExercises = [];
    document.getElementById('createTrainingForm')?.reset();
    updateTrainingExercisesList();
    await loadExercisesForTrainingModal();
    showModal('createTrainingModal');
}

async function loadExercisesForTrainingModal() {
    try {
        const data = await apiCall('/api/exercises');
        const select = document.getElementById('trainingExerciseSelect');
        const exercises = data.data?.exercises || [];
        
        if (select) {
            select.innerHTML = '<option value="">Wybierz ćwiczenie...</option>' +
                exercises.map(ex => `<option value="${ex.id}" data-name="${ex.nazwa}" data-desc="${ex.opis || ''}">${ex.nazwa} (${ex.opis ? ex.opis.substring(0, 25) + '...' : ex.kategoria})</option>`).join('');
        }
    } catch (error) {
        console.error('Error loading exercises for training modal:', error);
    }
}

function addExerciseToTrainingPlan() {
    const select = document.getElementById('trainingExerciseSelect');
    const exerciseId = select?.value;
    const exerciseName = select?.options[select.selectedIndex]?.dataset?.name || select?.options[select.selectedIndex]?.text;
    const series = document.getElementById('trainingExerciseSeries')?.value || 3;
    const weight = document.getElementById('trainingExerciseWeight')?.value || 0;
    const reps = document.getElementById('trainingExerciseReps')?.value || 10;
    
    if (!exerciseId) {
        alert('Wybierz ćwiczenie');
        return;
    }
    
    // Check if already added
    if (trainingPlanExercises.find(e => e.exercise_id == exerciseId)) {
        alert('To ćwiczenie jest już dodane');
        return;
    }
    
    trainingPlanExercises.push({
        exercise_id: parseInt(exerciseId),
        exercise_name: exerciseName,
        series_domyslne: parseInt(series),
        ciezar_domyslny: parseFloat(weight),
        powtorzenia_domyslne: parseInt(reps),
        kolejnosc: trainingPlanExercises.length + 1
    });
    
    updateTrainingExercisesList();
    
    // Reset inputs
    select.value = '';
    document.getElementById('trainingExerciseSeries').value = 3;
    document.getElementById('trainingExerciseWeight').value = 0;
    document.getElementById('trainingExerciseReps').value = 10;
}

function removeExerciseFromTrainingPlan(index) {
    trainingPlanExercises.splice(index, 1);
    // Update kolejnosc
    trainingPlanExercises.forEach((ex, i) => ex.kolejnosc = i + 1);
    updateTrainingExercisesList();
}

function updateTrainingExercisesList() {
    const container = document.getElementById('trainingExercisesList');
    if (!container) return;
    
    if (trainingPlanExercises.length === 0) {
        container.innerHTML = '<p class="text-muted">Brak ćwiczeń - dodaj powyżej</p>';
        return;
    }
    
    container.innerHTML = trainingPlanExercises.map((ex, i) => `
        <div class="training-exercise-item">
            <span class="exercise-order">${i + 1}.</span>
            <span class="exercise-name">${ex.exercise_name}</span>
            <span class="exercise-details">${ex.series_domyslne}x${ex.powtorzenia_domyslne} @ ${ex.ciezar_domyslny}kg</span>
            <button type="button" class="btn btn-danger btn-sm" onclick="removeExerciseFromTrainingPlan(${i})">✕</button>
        </div>
    `).join('');
}

async function createTraining() {
    const nazwa = document.getElementById('trainingName')?.value;
    const opis = document.getElementById('trainingDescription')?.value || '';
    
    if (!nazwa) {
        alert('Podaj nazwę planu');
        return;
    }
    
    try {
        // 1. Create training
        const createData = await apiCall('/api/trainings', {
            method: 'POST',
            body: JSON.stringify({ nazwa, opis, typ: 'custom' })
        });
        
        const trainingId = createData.data?.id;
        
        // 2. Add exercises to training
        if (trainingId && trainingPlanExercises.length > 0) {
            for (const ex of trainingPlanExercises) {
                await apiCall(`/api/trainings/${trainingId}/exercises`, {
                    method: 'POST',
                    body: JSON.stringify({
                        exercise_id: ex.exercise_id,
                        kolejnosc: ex.kolejnosc,
                        series_domyslne: ex.series_domyslne,
                        ciezar_domyslny: ex.ciezar_domyslny,
                        powtorzenia_domyslne: ex.powtorzenia_domyslne
                    })
                });
            }
        }
        
        closeModal('createTrainingModal');
        const savedCount = trainingPlanExercises.length;
        trainingPlanExercises = [];
        document.getElementById('createTrainingForm')?.reset();
        await loadTrainingPlans();
        
        alert(`Plan "${nazwa}" utworzony${savedCount > 0 ? ` z ${savedCount} ćwiczeniami` : ''}! 🎉`);
    } catch (error) {
        alert('Błąd: ' + error.message);
    }
}

// ===== BODY MEASUREMENTS =====
let weightChart = null;

async function openMeasurementsModal() {
    showModal('measurementsModal');
    
    // Set default date to today
    const dateInput = document.getElementById('measurementDate');
    if (dateInput) {
        dateInput.value = new Date().toISOString().split('T')[0];
    }
    
    await loadMeasurementsData();
}

async function loadMeasurementsData() {
    try {
        console.log('📊 Loading measurements data...');
        // Load stats, chart data, and measurements in parallel
        const [statsData, chartData, measurementsData] = await Promise.all([
            apiCall('/api/measurements/stats'),
            apiCall('/api/measurements/chart?days=90'),
            apiCall('/api/measurements')
        ]);
        
        console.log('📊 Stats:', statsData);
        console.log('📊 Chart:', chartData);
        console.log('📊 Measurements:', measurementsData);
        
        updateMeasurementStats(statsData.data);
        updateWeightChart(chartData.data);
        updateMeasurementsList(measurementsData.data);
        updateDashboardWeight(statsData.data);
    } catch (error) {
        console.error('Error loading measurements:', error);
    }
}

function updateMeasurementStats(stats) {
    if (!stats) return;
    
    // Update stat values
    document.getElementById('statCurrentWeight').textContent = 
        stats.current_weight ? `${stats.current_weight} kg` : '--';
    
    const changeEl = document.getElementById('statWeightChange');
    if (stats.weight_change !== null) {
        const sign = stats.weight_change > 0 ? '+' : '';
        changeEl.textContent = `${sign}${stats.weight_change} kg`;
        changeEl.className = 'stat-value ' + (stats.weight_change > 0 ? 'negative' : 'positive');
    } else {
        changeEl.textContent = '--';
    }
    
    document.getElementById('statMinWeight').textContent = 
        stats.min_weight ? `${stats.min_weight} kg` : '--';
    document.getElementById('statMaxWeight').textContent = 
        stats.max_weight ? `${stats.max_weight} kg` : '--';
    
    // Update BMI display
    updateBMIDisplay(stats.bmi, stats.bmi_category);
}

function updateBMIDisplay(bmi, category) {
    const bmiValue = document.getElementById('bmiValue');
    const bmiCategory = document.getElementById('bmiCategory');
    const bmiMarker = document.getElementById('bmiMarker');
    
    if (!bmi || !category) {
        bmiValue.textContent = '--';
        bmiCategory.textContent = 'Dodaj wzrost aby obliczyć BMI';
        bmiCategory.className = 'bmi-category';
        bmiMarker.style.display = 'none';
        return;
    }
    
    bmiValue.textContent = bmi.toFixed(1);
    bmiCategory.textContent = category.label;
    bmiCategory.className = 'bmi-category ' + category.category;
    bmiMarker.style.display = 'block';
    
    // Position marker on scale - aligned with CSS gradient (4 equal zones of 25% each)
    // CSS gradient: niedowaga 0-25%, norma 25-50%, nadwaga 50-75%, otyłość 75-100%
    // BMI ranges: <18.5 (niedowaga), 18.5-25 (norma), 25-30 (nadwaga), >30 (otyłość)
    let percentage;
    if (bmi < 18.5) {
        // Niedowaga: 0-25% (BMI ~12-18.5)
        percentage = (bmi / 18.5) * 25;
    } else if (bmi < 25) {
        // Norma: 25-50% (BMI 18.5-25)
        percentage = 25 + ((bmi - 18.5) / 6.5) * 25;
    } else if (bmi < 30) {
        // Nadwaga: 50-75% (BMI 25-30)
        percentage = 50 + ((bmi - 25) / 5) * 25;
    } else {
        // Otyłość: 75-100% (BMI 30-40+)
        percentage = 75 + Math.min(25, ((bmi - 30) / 10) * 25);
    }
    percentage = Math.min(100, Math.max(0, percentage));
    bmiMarker.style.left = percentage + '%';
}

function updateWeightChart(data) {
    console.log('📊 Chart data received:', data);
    
    const chartContainer = document.getElementById('weightChart')?.parentElement;
    if (!chartContainer) {
        console.error('Chart container not found');
        return;
    }
    
    // Ensure canvas exists
    let ctx = document.getElementById('weightChart');
    if (!ctx) {
        chartContainer.innerHTML = '<canvas id="weightChart"></canvas>';
        ctx = document.getElementById('weightChart');
    }
    
    if (!data || !data.labels || data.labels.length === 0) {
        console.log('📊 No data for chart');
        // Don't destroy the canvas, just show message in container
        if (weightChart) {
            weightChart.destroy();
            weightChart = null;
        }
        chartContainer.innerHTML = '<canvas id="weightChart" style="display:none;"></canvas><p class="no-data-message" style="text-align:center;padding:2rem;color:var(--text-secondary);">Brak danych - dodaj pierwszy pomiar</p>';
        return;
    }
    
    // Remove any 'no data' message if it exists
    const noDataMsg = chartContainer.querySelector('.no-data-message');
    if (noDataMsg) {
        noDataMsg.remove();
    }
    
    // Destroy existing chart
    if (weightChart) {
        weightChart.destroy();
    }
    
    // Restore canvas if needed or ensure it's visible
    let existingCanvas = document.getElementById('weightChart');
    if (!existingCanvas || existingCanvas.style.display === 'none') {
        chartContainer.innerHTML = '<canvas id="weightChart"></canvas>';
        ctx = document.getElementById('weightChart');
    } else {
        ctx = existingCanvas;
    }
    
    const isDark = document.body.dataset.theme === 'dark';
    const gridColor = isDark ? 'rgba(255,255,255,0.1)' : 'rgba(0,0,0,0.1)';
    const textColor = isDark ? '#e0e0e0' : '#333';
    
    weightChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: data.labels,
            datasets: [{
                label: 'Waga (kg)',
                data: data.weights,
                borderColor: '#6c5ce7',
                backgroundColor: 'rgba(108, 92, 231, 0.1)',
                fill: true,
                tension: 0.3,
                pointRadius: 4,
                pointHoverRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        label: (context) => `Waga: ${context.raw} kg`
                    }
                }
            },
            scales: {
                x: {
                    grid: { color: gridColor },
                    ticks: { color: textColor }
                },
                y: {
                    grid: { color: gridColor },
                    ticks: { 
                        color: textColor,
                        callback: (value) => value + ' kg'
                    }
                }
            }
        }
    });
}

function updateMeasurementsList(measurements) {
    const container = document.getElementById('measurementsList');
    if (!container) return;
    
    if (!measurements || measurements.length === 0) {
        container.innerHTML = '<p class="text-secondary">Brak pomiarów</p>';
        return;
    }
    
    container.innerHTML = measurements.map(m => {
        const date = new Date(m.data).toLocaleDateString('pl-PL');
        const bmi = m.wzrost ? (m.waga / Math.pow(m.wzrost / 100, 2)).toFixed(1) : null;
        
        return `
            <div class="measurement-item" data-id="${m.id}">
                <div class="measurement-info">
                    <span class="measurement-date">${date}</span>
                    <span class="measurement-weight">${m.waga} kg</span>
                    ${bmi ? `<span class="measurement-bmi">BMI: ${bmi}</span>` : ''}
                    ${m.wzrost ? `<span class="measurement-height">(${m.wzrost} cm)</span>` : ''}
                </div>
                <div class="measurement-actions">
                    <button class="btn btn-sm btn-danger" onclick="deleteMeasurement(${m.id})">🗑️</button>
                </div>
            </div>
        `;
    }).join('');
}

function updateDashboardWeight(stats) {
    const weightEl = document.getElementById('currentWeight');
    if (weightEl && stats?.current_weight) {
        weightEl.textContent = `${stats.current_weight} kg`;
    }
}

async function addMeasurement(event) {
    event.preventDefault();
    
    const waga = parseFloat(document.getElementById('measurementWeight').value);
    const wzrost = document.getElementById('measurementHeight').value 
        ? parseInt(document.getElementById('measurementHeight').value) 
        : null;
    const data = document.getElementById('measurementDate').value || null;
    
    if (!waga || waga <= 0) {
        alert('Podaj prawidłową wagę');
        return;
    }
    
    try {
        await apiCall('/api/measurements', {
            method: 'POST',
            body: JSON.stringify({ waga, wzrost, data })
        });
        
        // Reload data
        await loadMeasurementsData();
        
        // Clear form
        document.getElementById('measurementWeight').value = '';
        
        // Flash success
        const btn = document.querySelector('#addMeasurementForm button[type="submit"]');
        btn.textContent = '✅ Zapisano!';
        setTimeout(() => btn.textContent = '💾 Zapisz', 1500);
    } catch (error) {
        alert('Błąd: ' + error.message);
    }
}

async function deleteMeasurement(id) {
    if (!confirm('Usunąć ten pomiar?')) return;
    
    try {
        await apiCall(`/api/measurements/${id}`, { method: 'DELETE' });
        await loadMeasurementsData();
    } catch (error) {
        alert('Błąd: ' + error.message);
    }
}

// ============================================
// EXPORT FUNCTIONS
// ============================================

/**
 * Export data to CSV or PDF
 */
function exportData(format, type = 'all') {
    console.log(`📤 Exporting ${type} as ${format}`);
    
    if (format === 'pdf') {
        // Open PDF in new tab
        window.open('/api/export/pdf', '_blank');
    } else {
        // Download CSV
        const url = `/api/export/csv?type=${type}`;
        
        // Create temporary link to trigger download
        const link = document.createElement('a');
        link.href = url;
        link.download = `devlift_${type}_${new Date().toISOString().split('T')[0]}.csv`;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }
    
    // Close modal
    closeModal('exportModal');
    
    // Show success message
    showToast('Eksport rozpoczęty! 📤');
}

/**
 * Show toast notification
 */
function showToast(message, duration = 3000) {
    // Remove existing toast
    const existingToast = document.querySelector('.toast');
    if (existingToast) {
        existingToast.remove();
    }
    
    // Create toast element
    const toast = document.createElement('div');
    toast.className = 'toast';
    toast.textContent = message;
    toast.style.cssText = `
        position: fixed;
        bottom: 20px;
        right: 20px;
        background: var(--accent, #4CAF50);
        color: white;
        padding: 12px 24px;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.3);
        z-index: 10000;
        animation: slideIn 0.3s ease;
    `;
    
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.style.animation = 'slideOut 0.3s ease forwards';
        setTimeout(() => toast.remove(), 300);
    }, duration);
}