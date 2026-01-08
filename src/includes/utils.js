/**
 * Utility Functions for GROWTHetect Application
 */

// API Base URLs
const API_BASE = '/capstone/backend/api';
const AUTH_BASE = '/capstone/backend/auth';

/**
 * Make an API request with error handling
 */
async function apiRequest(url, options = {}) {
    try {
        const response = await fetch(url, options);
        const data = await response.json();
        return data;
    } catch (error) {
        console.error('API Error:', error);
        return { success: false, message: 'An error occurred. Please try again.' };
    }
}

/**
 * Show notification message
 */
function showMessage(elementId, message, type = 'success') {
    const messageDiv = document.getElementById(elementId);
    if (!messageDiv) return;
    
    const bgColor = type === 'success' ? 'bg-green-100 border-green-400 text-green-700' : 'bg-red-100 border-red-400 text-red-700';
    messageDiv.className = `mb-4 p-3 rounded-lg border ${bgColor}`;
    messageDiv.textContent = message;
    messageDiv.classList.remove('hidden');
    
    // Auto-hide after 5 seconds
    setTimeout(() => {
        messageDiv.classList.add('hidden');
    }, 5000);
}

/**
 * Format date to readable format
 */
function formatDate(dateString) {
    if (!dateString) return 'N/A';
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' });
}

/**
 * Format datetime to readable format
 */
function formatDateTime(dateString) {
    if (!dateString) return 'N/A';
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', { 
        year: 'numeric', 
        month: 'long', 
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

/**
 * Get BMI status class for styling
 */
function getBMIStatusClass(status) {
    const statusClasses = {
        'Severely Wasted': 'bg-red-100 text-red-800',
        'Wasted': 'bg-yellow-100 text-yellow-800',
        'Normal': 'bg-green-100 text-green-800',
        'Overweight': 'bg-orange-100 text-orange-800',
        'Obese': 'bg-red-100 text-red-800'
    };
    return statusClasses[status] || 'bg-gray-100 text-gray-800';
}

/**
 * Calculate BMI
 */
function calculateBMI(weight, height) {
    if (!weight || !height || height === 0) return 0;
    const heightInMeters = height / 100;
    return (weight / (heightInMeters * heightInMeters)).toFixed(2);
}

/**
 * Get BMI status based on value
 */
function getBMIStatus(bmi) {
    if (bmi < 16) return 'Severely Wasted';
    if (bmi < 18.5) return 'Wasted';
    if (bmi < 25) return 'Normal';
    if (bmi < 30) return 'Overweight';
    return 'Obese';
}

/**
 * Confirm dialog with custom message
 */
function confirmDialog(message = 'Are you sure?') {
    return confirm(message);
}

/**
 * Debounce function for search inputs
 */
function debounce(func, wait = 300) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

/**
 * Load select options for grade levels
 */
function loadGradeOptions(selectId) {
    const select = document.getElementById(selectId);
    if (!select) return;
    
    for (let i = 1; i <= 6; i++) {
        const option = document.createElement('option');
        option.value = i;
        option.textContent = `Grade ${i}`;
        select.appendChild(option);
    }
}

/**
 * Sanitize HTML to prevent XSS
 */
function escapeHtml(unsafe) {
    if (!unsafe) return '';
    return unsafe
        .toString()
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

/**
 * Export table to CSV
 */
function exportTableToCSV(tableId, filename = 'export.csv') {
    const table = document.getElementById(tableId);
    if (!table) return;
    
    const rows = table.querySelectorAll('tr');
    const csv = [];
    
    for (let row of rows) {
        const cols = row.querySelectorAll('td, th');
        const csvRow = [];
        for (let col of cols) {
            csvRow.push('"' + col.textContent.replace(/"/g, '""') + '"');
        }
        csv.push(csvRow.join(','));
    }
    
    const csvContent = csv.join('\n');
    const blob = new Blob([csvContent], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.setAttribute('hidden', '');
    a.setAttribute('href', url);
    a.setAttribute('download', filename);
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
}

/**
 * Show loading spinner
 */
function showLoading(elementId) {
    const element = document.getElementById(elementId);
    if (!element) return;
    element.innerHTML = '<div class="text-center py-8"><div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-green-600"></div><p class="mt-2 text-gray-600">Loading...</p></div>';
}

/**
 * Show error message
 */
function showError(elementId, message = 'Error loading data') {
    const element = document.getElementById(elementId);
    if (!element) return;
    element.innerHTML = `<div class="text-center py-8 text-red-600">${escapeHtml(message)}</div>`;
}

/**
 * Show empty state
 */
function showEmptyState(elementId, message = 'No data found') {
    const element = document.getElementById(elementId);
    if (!element) return;
    element.innerHTML = `<div class="text-center py-8 text-gray-500">${escapeHtml(message)}</div>`;
}
