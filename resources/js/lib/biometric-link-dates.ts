export function biometricLocalNow() {
    return new Intl.DateTimeFormat('sv-SE', {
        timeZone: 'Asia/Manila',
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
    })
        .format(new Date())
        .replace(' ', 'T');
}

export function formatBiometricDate(value: string, includeTime = false) {
    return new Intl.DateTimeFormat(document.documentElement.lang || 'en', {
        timeZone: 'UTC',
        dateStyle: 'medium',
        ...(includeTime ? { timeStyle: 'short' } : {}),
    }).format(new Date(`${value.replace(' ', 'T')}Z`));
}
