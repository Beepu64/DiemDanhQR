document.querySelectorAll('.excel-import-form').forEach((form) => {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const message = document.querySelector('.upload-message');
        const submitButton = form.querySelector('button[type="submit"]');
        submitButton.disabled = true;
        message.textContent = 'Đang nhập dữ liệu...';
        message.dataset.type = '';
        try {
            const response = await fetch(form.action, {method: 'POST', body: new FormData(form)});
            let result;
            try {
                result = JSON.parse(await response.text());
            } catch {
                throw new Error('Máy chủ trả về lỗi không hợp lệ khi nhập Excel. Hãy kiểm tra nhật ký PHP/Apache.');
            }
            if (!response.ok || !result.success) throw new Error(result.message || 'Không nhập được file.');
            message.textContent = result.message;
            message.dataset.type = 'success';
            window.setTimeout(() => window.location.reload(), 900);
        } catch (error) {
            message.textContent = error.message;
            message.dataset.type = 'error';
        } finally {
            submitButton.disabled = false;
        }
    });
});
