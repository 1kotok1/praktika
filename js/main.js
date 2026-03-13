// Burger menu
document.addEventListener('DOMContentLoaded', function () {
    const burger = document.getElementById('burger');
    const nav = document.getElementById('main-nav');
    if (burger && nav) {
        burger.addEventListener('click', function () {
            nav.classList.toggle('open');
        });
    }
});

// Like button
function toggleLike(type, id, btn) {
    fetch('/api/like.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ type: type, id: parseInt(id) })
    })
    .then(r => r.json())
    .then(data => {
        if (data.error) {
            alert(data.error);
            return;
        }
        btn.classList.toggle('liked', data.liked);
        const countEl = btn.querySelector('.like-count');
        if (countEl) countEl.textContent = data.count;
    })
    .catch(() => alert('Ошибка. Попробуйте снова.'));
}

// Add comment via AJAX
function submitComment(postId, form) {
    const textarea = form.querySelector('textarea');
    const content = textarea.value.trim();
    if (!content) {
        alert('Введите текст комментария');
        return;
    }

    const submitBtn = form.querySelector('button[type="submit"]');
    submitBtn.disabled = true;
    submitBtn.textContent = 'Отправка...';

    fetch('/api/comment.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ post_id: parseInt(postId), content: content })
    })
    .then(r => r.json())
    .then(data => {
        if (data.error) {
            alert(data.error);
            submitBtn.disabled = false;
            submitBtn.textContent = 'Отправить';
            return;
        }

        const list = document.getElementById('comments-list');
        const empty = document.getElementById('no-comments');
        if (empty) empty.remove();

        const item = document.createElement('div');
        item.className = 'comment-item';
        item.innerHTML = `
            <div class="comment-header">
                <span class="comment-author">${escapeHtml(data.author)}</span>
                <span class="comment-date">Только что</span>
            </div>
            <div class="comment-text">${escapeHtml(data.content)}</div>
            <div class="comment-actions" style="margin-top:8px;">
                <button class="like-btn" onclick="toggleLike('comment', ${data.id}, this)">
                    <span class="heart">&#10084;</span>
                    <span class="like-count">0</span>
                </button>
            </div>
        `;
        list.prepend(item);

        const countEl = document.getElementById('comment-count');
        if (countEl) countEl.textContent = parseInt(countEl.textContent || '0') + 1;

        textarea.value = '';
        submitBtn.disabled = false;
        submitBtn.textContent = 'Отправить';
    })
    .catch(() => {
        alert('Ошибка. Попробуйте снова.');
        submitBtn.disabled = false;
        submitBtn.textContent = 'Отправить';
    });
}

function escapeHtml(text) {
    const d = document.createElement('div');
    d.appendChild(document.createTextNode(text));
    return d.innerHTML;
}
