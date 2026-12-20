const resultsList = document.getElementById('student-results-list');
const gradeFields = [
    ['l1', 'L1'],
    ['l2', 'L2'],
    ['l3', 'L3'],
    ['z1', 'Z1'],
    ['z2', 'Z2'],
    ['z3', 'Z3']
];

function escapeResultText(value) {
    return String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

function formatGradeValue(value) {
    if (value === null || value === undefined || value === '') {
        return '—';
    }

    const numericValue = Number(value);
    if (!Number.isFinite(numericValue)) {
        return escapeResultText(value);
    }

    return numericValue.toFixed(1).replace(/\.0$/, '');
}

function renderResults(sections) {
    if (!sections.length) {
        resultsList.innerHTML = '<p class="empty-state">Bạn chưa được ghi danh học phần nào.</p>';
        return;
    }

    resultsList.innerHTML = sections.map((section) => {
        const grades = gradeFields.map(([key, label]) => {
            const value = section.grades?.[key];
            return `<div class="student-grade-item"><span>${label}</span><strong>${formatGradeValue(value)}</strong></div>`;
        }).join('');
        return `<article class="student-result-card">
            <div class="student-result-heading">
                <div><p class="eyebrow">${escapeResultText(section.course_code)} · Nhóm ${escapeResultText(section.group_code)}</p><h2>${escapeResultText(section.course_name)}</h2></div>
                <span>HK${escapeResultText(section.semester)} · ${escapeResultText(section.academic_year)}</span>
            </div>
            <div class="student-grade-grid">${grades}</div>
        </article>`;
    }).join('');
}

async function loadResults() {
    const response = await fetch('api.php?operation=student-data');
    const result = await response.json();
    if (!response.ok || !result.success) {
        throw new Error(result.message || 'Không tải được kết quả học tập.');
    }
    renderResults(result.sections);
}

loadResults().catch((error) => {
    resultsList.innerHTML = `<p class="empty-state">${escapeResultText(error.message)}</p>`;
});
