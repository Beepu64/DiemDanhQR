const courseList = document.getElementById('student-course-list');
const statusMessage = document.getElementById('student-message');
const startScannerButton = document.getElementById('start-scanner');
const tokenInput = document.getElementById('attendance-token');
const tokenForm = document.getElementById('token-form');
const checkinPanel = document.querySelector('.checkin-panel');
let scanner = null;

function escapeHtml(value) {
    return String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

function showStatus(text, isError = false) {
    if (!statusMessage) return;
    statusMessage.textContent = text;
    statusMessage.dataset.type = isError ? 'error' : 'success';
}

function renderCourses(sections) {
    if (!courseList) return;
    if (!sections.length) {
        courseList.innerHTML = '<p class="empty-state">Bạn chưa được ghi danh học phần nào.</p>';
        return;
    }
    courseList.innerHTML = sections.map((section) => {
        const datedSessions = section.sessions.filter((session) => session.date);
        const schedule = datedSessions.length
            ? `<ul>${datedSessions.map((session) => `<li><span>Buổi ${session.number} · ${escapeHtml(new Date(`${session.date}T00:00:00`).toLocaleDateString('vi-VN'))}</span><span>${session.periods} tiết${session.topic ? ` · ${escapeHtml(session.topic)}` : ''}</span><strong>${session.status === 'present' ? 'Đã điểm danh' : session.status === 'late' ? 'Đi muộn' : session.status === 'absent' ? 'Vắng' : 'Chưa điểm danh'}</strong></li>`).join('')}</ul>`
            : '<p class="muted">Chưa cập nhật ngày các buổi học.</p>';
        return `<article class="student-course"><div class="student-course-heading"><div><p class="eyebrow">${escapeHtml(section.course_code)} · Nhóm ${escapeHtml(section.group_code)}</p><h3>${escapeHtml(section.course_name)}</h3></div><span>HK${escapeHtml(section.semester)} · ${escapeHtml(section.academic_year)}</span></div><p class="muted">Giảng viên: ${escapeHtml(section.teacher_name || 'Chưa phân công')}</p><div class="schedule-list">${schedule}</div></article>`;
    }).join('');
}

async function loadCourses() {
    const response = await fetch('api.php?operation=student-data');
    const result = await response.json();
    if (!response.ok || !result.success) throw new Error(result.message || 'Không tải được học phần.');
    renderCourses(result.sections);
    return result.sections;
}

async function submitToken(token) {
    const response = await fetch('api.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({
            operation: 'submit-attendance-qr',
            csrf_token: courseList?.dataset.csrf || tokenForm?.dataset.csrf,
            token: token.trim()
        })
    });
    const result = await response.json();
    if (!response.ok || !result.success) throw new Error(result.message || 'Không thể ghi nhận điểm danh.');
    showStatus(result.message);
    if (tokenInput) tokenInput.value = '';
    await loadCourses();
}

if (tokenForm) {
    tokenForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        try {
            await submitToken(tokenInput.value);
        } catch (error) {
            showStatus(error.message, true);
        }
    });
}

if (startScannerButton) {
    startScannerButton.addEventListener('click', async () => {
        if (!window.Html5Qrcode) {
            showStatus('Không tải được bộ quét QR. Hãy thử tải lại trang hoặc nhập mã thủ công.', true);
            return;
        }
        startScannerButton.disabled = true;
        checkinPanel?.classList.add('is-scanning');
        try {
            scanner ??= new Html5Qrcode('qr-reader');
            await scanner.start(
                {facingMode: 'environment'},
                {fps: 10, qrbox: {width: 230, height: 230}},
                async (decodedText) => {
                    await scanner.stop();
                    startScannerButton.disabled = false;
                    checkinPanel?.classList.remove('is-scanning');
                    try {
                        await submitToken(decodedText);
                    } catch (error) {
                        showStatus(error.message, true);
                    }
                },
                () => {}
            );
            showStatus('Đưa mã QR vào khung camera để điểm danh.');
        } catch (error) {
            startScannerButton.disabled = false;
            checkinPanel?.classList.remove('is-scanning');
            showStatus('Không mở được camera. Hãy cấp quyền camera và dùng HTTPS hoặc localhost.', true);
        }
    });
}

if (courseList) {
    loadCourses().catch((error) => {
        courseList.innerHTML = `<p class="empty-state">${escapeHtml(error.message)}</p>`;
    });
}