document.addEventListener('DOMContentLoaded', async () => {
    try {
        const progress = await apiRequest('/progress');

        document.getElementById('totalWords').textContent = progress.total;
        document.getElementById('masteredWords').textContent = progress.mastered;
        document.getElementById('remainingWords').textContent = progress.remaining;
        document.getElementById('progressPercent').textContent = `${progress.progress_percentage}%`;
        document.getElementById('progressFill').style.width = `${progress.progress_percentage}%`;

        const streakEl = document.getElementById('streakDays');
        if (streakEl) streakEl.textContent = progress.streak ?? 0;
        const longestStreakEl = document.getElementById('longestStreak');
        if (longestStreakEl) longestStreakEl.textContent = progress.longest_streak ?? 0;
        const totalSessionsEl = document.getElementById('totalSessions');
        if (totalSessionsEl) totalSessionsEl.textContent = progress.total_sessions ?? 0;

        const accuracyPercentEl = document.getElementById('accuracyPercent');
        const accuracyFillEl = document.getElementById('accuracyFill');
        if (accuracyPercentEl && accuracyFillEl) {
            const acc = progress.overall_accuracy ?? 0;
            accuracyPercentEl.textContent = `${acc}%`;
            accuracyFillEl.style.width = `${acc}%`;
        }

        updateAchievements(progress);
    } catch (error) {
        console.error('Failed to load progress:', error);
    }
});

function updateAchievements(progress) {
    const streak = progress.streak ?? 0;

    const achievements = [
        { id: 'firstWord', condition: progress.total >= 1 },
        { id: 'tenWords', condition: progress.total >= 10 },
        { id: 'halfMastered', condition: progress.total > 0 && progress.progress_percentage >= 50 },
        { id: 'allMastered', condition: progress.total > 0 && progress.progress_percentage === 100 },
        { id: 'streak3', condition: streak >= 3 },
        { id: 'streak7', condition: streak >= 7 },
        { id: 'streak30', condition: streak >= 30 },
    ];

    achievements.forEach(achievement => {
        const element = document.getElementById(achievement.id);
        if (element) {
            const statusEl = element.querySelector('.achievement-status');
            if (achievement.condition) {
                statusEl.textContent = 'Unlocked';
                statusEl.className = 'achievement-status unlocked';
            } else {
                statusEl.textContent = 'Locked';
                statusEl.className = 'achievement-status locked';
            }
        }
    });
}
