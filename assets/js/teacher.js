const sectionSelect = document.getElementById('section-select');
const meta = document.getElementById('section-meta');
const header = document.getElementById('roster-head');
const body = document.getElementById('roster-body');
const title = document.getElementById('roster-title');
const message = document.getElementById('portal-message');
const sessionSelect = document.getElementById('qr-session');
const createQrButton = document.getElementById('create-qr');
const qrDialog = document.getElementById('qr-dialog');
const closeQrButton = document.getElementById('close-qr');
const qrFeedback = document.getElementById('qr-feedback');
const qrContainer = document.getElementById('attendance-qr');
const qrCountdown = document.getElementById('qr-countdown');
const exportSectionId = document.getElementById('export-section-id');
let qrCountdownTimer = null;
let qrRefreshTimer = null;
let autoSaveQueue = Promise.resolve();

const gradeFields = ['l1', 'l2', 'l3', 'z1', 'z2', 'z3'];
const gradeLabels = ['L1', 'L2', 'L3', 'Z1', 'Z2', 'Z3'];

function escapeHtml(value) {
    return String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

function showMessage(text, isError = false) {
    message.textContent = text;
    message.dataset.type = isError ? 'error' : 'success';
}

async function loadRoster() {
    const sectionId = sectionSelect.value;
    meta.dataset.sectionId = sectionId;
    title.textContent = 'Đang tải danh sách...';
    const response = await fetch(`api.php?operation=roster&section_id=${encodeURIComponent(sectionId)}`);
    const result = await response.json();
    if (!response.ok || !result.success) {
        throw new Error(result.message || 'Không tải được danh sách sinh viên.');
    }
    title.textContent = `${result.section.course_name} · Nhóm ${result.section.group_code} · ${result.students.length} sinh viên`;
    sessionSelect.innerHTML = result.sessions.length
        ? result.sessions.map((session) => `<option value="${session.session_number}">Buổi ${session.session_number}${session.session_date ? ` · ${escapeHtml(session.session_date)}` : ''}</option>`).join('')
        : '<option value="">Chưa có buổi học</option>';
    createQrButton.disabled = result.sessions.length === 0;
    header.innerHTML = `<tr><th class="fixed-col">Mã SV</th><th class="name-col">Họ và tên</th><th>Lớp</th>${result.sessions.map((session) => `<th class="session-col">T${session.session_number}<input class="session-date-input" type="date" aria-label="Ngày học buổi ${session.session_number}" data-session="${session.session_number}" value="${escapeHtml(session.session_date || '')}"></th>`).join('')}<th>Vắng<br>tiết</th><th>Có mặt<br>tiết</th>${gradeLabels.map((label) => `<th>${label}</th>`).join('')}</tr>`;
    body.innerHTML = result.students.map((student) => {
        const attendanceCells = result.sessions.map((session) => {
            const status = student.attendance[session.session_number] || '';
            return `<td><select class="attendance-input" aria-label="T${session.session_number} - ${escapeHtml(student.student_number)}" data-session="${session.session_number}" data-periods="${session.period_count}"><option value="" ${status === '' ? 'selected' : ''}>·</option><option value="present" ${status === 'present' ? 'selected' : ''}>X</option><option value="late" ${status === 'late' ? 'selected' : ''}>M</option><option value="absent" ${status === 'absent' ? 'selected' : ''}>V</option></select></td>`;
        }).join('');
        const gradeCells = gradeFields.map((field, index) => `<td><input class="grade-input" type="number" step="any" inputmode="decimal" aria-label="${gradeLabels[index]} - ${escapeHtml(student.student_number)}" data-grade="${field}" value="${escapeHtml(student[field] ?? '')}"></td>`).join('');
        return `<tr data-student-id="${student.id}"><td class="fixed-col"><strong>${escapeHtml(student.student_number)}</strong></td><td class="name-col">${escapeHtml(student.full_name)}</td><td>${escapeHtml(student.administrative_class || '—')}</td>${attendanceCells}<td class="summary-absent">0</td><td class="summary-present">0</td>${gradeCells}</tr>`;
    }).join('');
    if (!result.students.length) {
        body.innerHTML = '<tr><td colspan="26" class="empty-state">Chưa có sinh viên ghi danh học phần.</td></tr>';
    }
    updateAttendanceTotals();
}

function updateAttendanceTotals() {
    body.querySelectorAll('tr[data-student-id]').forEach((row) => {
        let absent = 0;
        let present = 0;
        row.querySelectorAll('.attendance-input').forEach((input) => {
            const periods = Number(input.dataset.periods || 0);
            if (input.value === 'absent') absent += periods;
            if (input.value === 'present' || input.value === 'late') present += periods;
        });
        row.querySelector('.summary-absent').textContent = String(absent);
        row.querySelector('.summary-present').textContent = String(present);
    });
}

function queueAutoSave(record) {
    autoSaveQueue = autoSaveQueue.then(async () => {
        const response = await fetch('api.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({
                operation: 'save-roster',
                section_id: Number(sectionSelect.value),
                csrf_token: window.__PORTAL_CSRF__,
                records: [record]
            })
        });
        const result = await response.json();
        if (!response.ok || !result.success) throw new Error(result.message || 'Không lưu tự động được dữ liệu.');
        showMessage('Đã lưu tự động.');
    }).catch((error) => showMessage(error.message, true));
}

body.addEventListener('change', (event) => {
    const input = event.target;
    if (input.matches('.attendance-input')) {
        updateAttendanceTotals();
        queueAutoSave({
            student_id: Number(input.closest('tr').dataset.studentId),
            attendance: {[input.dataset.session]: input.value},
            grades: {}
        });
    } else if (input.matches('.grade-input')) {
        queueAutoSave({
            student_id: Number(input.closest('tr').dataset.studentId),
            attendance: {},
            grades: {[input.dataset.grade]: input.value}
        });
    }
});
sectionSelect.addEventListener('change', () => {
    if (exportSectionId) exportSectionId.value = sectionSelect.value;
    loadRoster().catch((error) => showMessage(error.message, true));
});
function clearQrTimers() {
    window.clearInterval(qrCountdownTimer);
    window.clearTimeout(qrRefreshTimer);
}

closeQrButton.addEventListener('click', () => qrDialog.close());
qrDialog.addEventListener('close', () => clearQrTimers());

header.addEventListener('change', async (event) => {
    if (!event.target.matches('.session-date-input')) return;
    const input = event.target;
    try {
        const response = await fetch('api.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({
                operation: 'save-session-date',
                section_id: Number(sectionSelect.value),
                session_number: Number(input.dataset.session),
                date: input.value,
                csrf_token: window.__PORTAL_CSRF__
            })
        });
        const result = await response.json();
        if (!response.ok || !result.success) throw new Error(result.message || 'Không cập nhật được ngày học.');
        showMessage(result.message);
    } catch (error) {
        showMessage(error.message, true);
    }
});

async function createQr() {
    createQrButton.disabled = true;
    qrContainer.replaceChildren();
    qrCountdown.textContent = '';
    qrFeedback.textContent = 'Đang tạo mã QR...';
    qrFeedback.dataset.type = '';
    try {
        const response = await fetch('api.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({
                operation: 'create-attendance-qr',
                section_id: Number(sectionSelect.value),
                session_number: Number(sessionSelect.value),
                csrf_token: window.__PORTAL_CSRF__
            })
        });
        const result = await response.json();
        if (!response.ok || !result.success) throw new Error(result.message || `Không tạo được mã QR (HTTP ${response.status}).`);
        if (!window.QRCode) throw new Error('Không tải được thư viện tạo QR. Kiểm tra kết nối Internet rồi tải lại trang.');
        new window.QRCode(qrContainer, {text: result.token, width: 240, height: 240, correctLevel: window.QRCode.CorrectLevel.M});
        qrFeedback.textContent = 'Mời sinh viên quét mã này để điểm danh.';
        const refreshAt = Date.now() + result.valid_for * 1000;
        const updateCountdown = () => {
            const seconds = Math.max(0, Math.ceil((refreshAt - Date.now()) / 1000));
            qrCountdown.textContent = seconds
                ? `Mã mới sau ${seconds} giây.`
                : 'Đang tạo mã QR mới...';
        };
        updateCountdown();
        window.clearInterval(qrCountdownTimer);
        qrCountdownTimer = window.setInterval(updateCountdown, 1000);
        window.clearTimeout(qrRefreshTimer);
        qrRefreshTimer = window.setTimeout(() => createQr(), result.valid_for * 1000);
        showMessage('Đã tạo mã QR. Mã mới sẽ tự động được tạo sau 60 giây.');
    } catch (error) {
        qrFeedback.textContent = error.message;
        qrFeedback.dataset.type = 'error';
        showMessage(error.message, true);
    } finally {
        createQrButton.disabled = sessionSelect.options.length === 0 || !sessionSelect.value;
    }
}

createQrButton.addEventListener('click', async () => {
    clearQrTimers();
    if (!qrDialog.open) qrDialog.showModal();
    await createQr();
});

loadRoster().catch((error) => showMessage(error.message, true));