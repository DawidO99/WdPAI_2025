#!/bin/bash

# ================================================
# DevLift - Integration Tests (API)
# ================================================
# Usage: ./tests/integration_tests.sh
# ================================================

BASE_URL="${BASE_URL:-http://localhost:8080}"
COOKIE_JAR="/tmp/devlift_test_cookies.txt"
PASSED=0
FAILED=0

# Colors
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Cleanup
rm -f "$COOKIE_JAR"

# ================================================
# Helper Functions
# ================================================

log_test() {
    echo -e "\n${YELLOW}[TEST]${NC} $1"
}

log_pass() {
    echo -e "${GREEN}[PASS]${NC} $1"
    ((PASSED++))
}

log_fail() {
    echo -e "${RED}[FAIL]${NC} $1"
    ((FAILED++))
}

# Make API request and return response
api_request() {
    local method=$1
    local endpoint=$2
    local data=$3
    
    if [ -n "$data" ]; then
        curl -s -X "$method" \
            -H "Content-Type: application/json" \
            -b "$COOKIE_JAR" \
            -c "$COOKIE_JAR" \
            -d "$data" \
            "${BASE_URL}${endpoint}"
    else
        curl -s -X "$method" \
            -H "Content-Type: application/json" \
            -b "$COOKIE_JAR" \
            -c "$COOKIE_JAR" \
            "${BASE_URL}${endpoint}"
    fi
}

# Get HTTP status code
get_status() {
    local method=$1
    local endpoint=$2
    local data=$3
    
    if [ -n "$data" ]; then
        curl -s -o /dev/null -w "%{http_code}" -X "$method" \
            -H "Content-Type: application/json" \
            -b "$COOKIE_JAR" \
            -c "$COOKIE_JAR" \
            -d "$data" \
            "${BASE_URL}${endpoint}"
    else
        curl -s -o /dev/null -w "%{http_code}" -X "$method" \
            -H "Content-Type: application/json" \
            -b "$COOKIE_JAR" \
            -c "$COOKIE_JAR" \
            "${BASE_URL}${endpoint}"
    fi
}

# Assert HTTP status
assert_status() {
    local expected=$1
    local actual=$2
    local message=$3
    
    if [ "$actual" = "$expected" ]; then
        log_pass "$message (status: $actual)"
    else
        log_fail "$message (expected: $expected, got: $actual)"
    fi
}

# Assert JSON contains
assert_contains() {
    local response=$1
    local expected=$2
    local message=$3
    
    if echo "$response" | grep -q "$expected"; then
        log_pass "$message"
    else
        log_fail "$message - expected to contain: $expected"
    fi
}

echo "================================================"
echo "DevLift - Integration Tests"
echo "Base URL: $BASE_URL"
echo "================================================"

# ================================================
# 1. Authentication Tests
# ================================================
echo -e "\n${YELLOW}=== Authentication Tests ===${NC}"

# Test: Register new user (should fail if exists)
log_test "Register new user"
RANDOM_USER="testuser_$(date +%s)"
REGISTER_DATA="{\"username\":\"$RANDOM_USER\",\"email\":\"$RANDOM_USER@test.com\",\"password\":\"password123\",\"imie\":\"Test\",\"nazwisko\":\"User\"}"
STATUS=$(get_status POST "/api/auth/register" "$REGISTER_DATA")

if [ "$STATUS" = "200" ] || [ "$STATUS" = "201" ]; then
    log_pass "Registration successful (status: $STATUS)"
elif [ "$STATUS" = "400" ]; then
    log_pass "Registration rejected (user may exist) (status: $STATUS)"
else
    log_fail "Unexpected status: $STATUS"
fi

# Test: Login with valid credentials
log_test "Login with valid credentials"
LOGIN_DATA='{"username":"admin","password":"admin123"}'
RESPONSE=$(api_request POST "/api/auth/login" "$LOGIN_DATA")
STATUS=$(get_status POST "/api/auth/login" "$LOGIN_DATA")

if [ "$STATUS" = "200" ]; then
    log_pass "Login successful"
    assert_contains "$RESPONSE" "admin" "Response contains username"
else
    log_fail "Login failed (status: $STATUS)"
    echo "Response: $RESPONSE"
fi

# Test: Login with invalid credentials
log_test "Login with invalid credentials"
BAD_LOGIN='{"username":"nonexistent","password":"wrongpass"}'
STATUS=$(get_status POST "/api/auth/login" "$BAD_LOGIN")
assert_status "401" "$STATUS" "Invalid login returns 401"

# Test: Get current user (authenticated)
log_test "Get current user"
RESPONSE=$(api_request GET "/api/auth/me")
STATUS=$(get_status GET "/api/auth/me")

if [ "$STATUS" = "200" ]; then
    log_pass "Get current user successful"
    assert_contains "$RESPONSE" "username" "Response contains user data"
else
    log_fail "Failed to get current user (status: $STATUS)"
fi

# ================================================
# 2. Trainings Tests
# ================================================
echo -e "\n${YELLOW}=== Trainings Tests ===${NC}"

# Test: Get all trainings
log_test "Get all trainings"
STATUS=$(get_status GET "/api/trainings")
assert_status "200" "$STATUS" "Get trainings returns 200"

# Test: Get training templates
log_test "Get training templates"
STATUS=$(get_status GET "/api/trainings/templates")
assert_status "200" "$STATUS" "Get templates returns 200"

# Test: Create new training
log_test "Create new training"
TRAINING_DATA="{\"nazwa\":\"Test Training $(date +%s)\",\"opis\":\"Test description\",\"typ\":\"custom\",\"exercises\":[]}"
RESPONSE=$(api_request POST "/api/trainings" "$TRAINING_DATA")
STATUS=$(get_status POST "/api/trainings" "$TRAINING_DATA")

if [ "$STATUS" = "200" ] || [ "$STATUS" = "201" ]; then
    log_pass "Training created successfully"
    # Extract training ID for later tests
    TRAINING_ID=$(echo "$RESPONSE" | grep -o '"id":[0-9]*' | head -1 | grep -o '[0-9]*')
else
    log_fail "Failed to create training (status: $STATUS)"
    TRAINING_ID=""
fi

# Test: Get single training
if [ -n "$TRAINING_ID" ]; then
    log_test "Get single training (ID: $TRAINING_ID)"
    STATUS=$(get_status GET "/api/trainings/$TRAINING_ID")
    assert_status "200" "$STATUS" "Get single training returns 200"
fi

# ================================================
# 3. Exercises Tests
# ================================================
echo -e "\n${YELLOW}=== Exercises Tests ===${NC}"

# Test: Get all exercises
log_test "Get all exercises"
RESPONSE=$(api_request GET "/api/exercises")
STATUS=$(get_status GET "/api/exercises")
assert_status "200" "$STATUS" "Get exercises returns 200"

# Test: Get exercise categories
log_test "Get exercise categories"
STATUS=$(get_status GET "/api/exercises/categories")
assert_status "200" "$STATUS" "Get categories returns 200"

# ================================================
# 4. Workouts Tests
# ================================================
echo -e "\n${YELLOW}=== Workouts Tests ===${NC}"

# Test: Get workout history
log_test "Get workout history"
STATUS=$(get_status GET "/api/workouts")
assert_status "200" "$STATUS" "Get workouts returns 200"

# Test: Create workout session
log_test "Create workout session"
WORKOUT_DATA='{"training_id":null,"data":"2026-02-03","czas_trwania":60,"exercises":[{"exercise_id":1,"serie":3,"ciezar":100,"powtorzenia":10}]}'
RESPONSE=$(api_request POST "/api/workouts" "$WORKOUT_DATA")
STATUS=$(get_status POST "/api/workouts" "$WORKOUT_DATA")

if [ "$STATUS" = "200" ] || [ "$STATUS" = "201" ]; then
    log_pass "Workout created successfully"
else
    log_fail "Failed to create workout (status: $STATUS)"
    echo "Response: $RESPONSE"
fi

# ================================================
# 5. Stats Tests
# ================================================
echo -e "\n${YELLOW}=== Stats Tests ===${NC}"

# Test: Get user stats
log_test "Get user stats"
STATUS=$(get_status GET "/api/stats")
assert_status "200" "$STATUS" "Get stats returns 200"

# Test: Get exercise progress
log_test "Get exercise progress"
STATUS=$(get_status GET "/api/stats/exercises")
assert_status "200" "$STATUS" "Get exercise progress returns 200"

# ================================================
# 6. Body Measurements Tests
# ================================================
echo -e "\n${YELLOW}=== Body Measurements Tests ===${NC}"

# Test: Get measurements
log_test "Get measurements"
STATUS=$(get_status GET "/api/measurements")
assert_status "200" "$STATUS" "Get measurements returns 200"

# Test: Add measurement
log_test "Add body measurement"
MEASUREMENT_DATA='{"waga":80.5,"wzrost":180}'
STATUS=$(get_status POST "/api/measurements" "$MEASUREMENT_DATA")

if [ "$STATUS" = "200" ] || [ "$STATUS" = "201" ]; then
    log_pass "Measurement added successfully"
else
    log_fail "Failed to add measurement (status: $STATUS)"
fi

# ================================================
# 7. Authorization Tests
# ================================================
echo -e "\n${YELLOW}=== Authorization Tests ===${NC}"

# Test: Logout
log_test "Logout"
STATUS=$(get_status POST "/api/auth/logout")
assert_status "200" "$STATUS" "Logout returns 200"

# Test: Access protected route without auth
log_test "Access protected route without auth"
rm -f "$COOKIE_JAR"
STATUS=$(get_status GET "/api/trainings")
assert_status "401" "$STATUS" "Protected route returns 401 without auth"

# Test: Access admin route as non-admin (need to login as user first)
log_test "Login as regular user"
USER_LOGIN='{"username":"user","password":"user123"}'
STATUS=$(get_status POST "/api/auth/login" "$USER_LOGIN")

if [ "$STATUS" = "200" ]; then
    log_test "Access admin route as user"
    STATUS=$(get_status GET "/api/admin/users")
    assert_status "403" "$STATUS" "Admin route returns 403 for regular user"
else
    log_fail "Could not login as user to test admin access"
fi

# ================================================
# 8. Error Handling Tests
# ================================================
echo -e "\n${YELLOW}=== Error Handling Tests ===${NC}"

# Test: 404 Not Found
log_test "Non-existent endpoint"
STATUS=$(get_status GET "/api/nonexistent/endpoint")
assert_status "404" "$STATUS" "Non-existent endpoint returns 404"

# Test: Invalid JSON
log_test "Invalid JSON body"
STATUS=$(curl -s -o /dev/null -w "%{http_code}" -X POST \
    -H "Content-Type: application/json" \
    -d "not valid json" \
    "${BASE_URL}/api/auth/login")
assert_status "400" "$STATUS" "Invalid JSON returns 400"

# ================================================
# Summary
# ================================================
echo ""
echo "================================================"
echo "Test Summary"
echo "================================================"
echo -e "Passed: ${GREEN}$PASSED${NC}"
echo -e "Failed: ${RED}$FAILED${NC}"
echo "Total: $((PASSED + FAILED))"
echo ""

# Cleanup
rm -f "$COOKIE_JAR"

# Exit with error if any tests failed
if [ "$FAILED" -gt 0 ]; then
    exit 1
fi

exit 0
