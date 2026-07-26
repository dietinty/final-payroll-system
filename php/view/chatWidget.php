<?php
$role = $_SESSION['role'] ?? 'Employee';

if ($role === 'Admin') {
    $suggestedQuestions = [
        "How do I add a new employee?",
        "How do I change a job position's rate?",
        "How does the Compute Salary button work?",
        "How can I see an employee's attendance for the month?"
    ];
} else {
    $suggestedQuestions = [
        "How do I time in and time out?",
        "How do I request my salary?",
        "Where can I see my past payroll receipts?",
        "What does 'On Leave' status mean?"
    ];
}
?>

<div id="chatBubble" class="chat-bubble">
    <i class="fas fa-comment-dots"></i>
</div>

<div id="chatPanel" class="chat-panel">
    <div class="chat-header">
        <span><i class="fas fa-robot"></i> Payroll Assistant</span>
        <span id="chatClose" class="chat-close">&times;</span>
    </div>

    <div id="chatMessages" class="chat-messages">
        <div class="chat-msg bot">Hi! Ask me anything about using this system.</div>
    </div>

    <div class="chat-suggestions" id="chatSuggestions">
        <?php foreach ($suggestedQuestions as $q): ?>
            <button type="button" class="chat-suggestion-btn"><?= htmlspecialchars($q) ?></button>
        <?php endforeach; ?>
    </div>

    <form id="chatForm" class="chat-input-row">
        <input type="text" id="chatInput" placeholder="Type your question..." autocomplete="off">
        <button type="submit"><i class="fas fa-paper-plane"></i></button>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const bubble = document.getElementById('chatBubble');
    const panel = document.getElementById('chatPanel');
    const closeBtn = document.getElementById('chatClose');
    const form = document.getElementById('chatForm');
    const input = document.getElementById('chatInput');
    const messages = document.getElementById('chatMessages');
    const suggestions = document.getElementById('chatSuggestions');

    bubble.addEventListener('click', () => panel.classList.toggle('open'));
    closeBtn.addEventListener('click', () => panel.classList.remove('open'));

    function addMessage(text, sender) {
        const div = document.createElement('div');
        div.className = 'chat-msg ' + sender;
        div.textContent = text;
        messages.appendChild(div);
        messages.scrollTop = messages.scrollHeight;
    }

    function sendMessage(text) {
        if (!text.trim()) return;
        addMessage(text, 'user');
        input.value = '';
        suggestions.style.display = 'none';

        const loadingDiv = document.createElement('div');
        loadingDiv.className = 'chat-msg bot';
        loadingDiv.textContent = 'Typing...';
        messages.appendChild(loadingDiv);
        messages.scrollTop = messages.scrollHeight;

        fetch('../controller/chatbot.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ message: text })
        })
        .then(res => res.json())
        .then(data => {
            loadingDiv.remove();
            if (data.error) {
                addMessage('Sorry, something went wrong: ' + data.error, 'bot');
            } else {
                addMessage(data.reply, 'bot');
            }
        })
        .catch(() => {
            loadingDiv.remove();
            addMessage('Sorry, I could not connect right now.', 'bot');
        });
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        sendMessage(input.value);
    });

    suggestions.querySelectorAll('.chat-suggestion-btn').forEach(btn => {
        btn.addEventListener('click', () => sendMessage(btn.textContent));
    });
});
</script>

<script>
    function confirmLogout() {
    return confirm("Are you sure you want to log out?");
}
</script>