export const MOODS = [
    { value: 'calm', label: 'Calm', icon: '🌿' },
    { value: 'happy', label: 'Happy', icon: '☀️' },
    { value: 'grateful', label: 'Grateful', icon: '✨' },
    { value: 'reflective', label: 'Reflective', icon: '🌙' },
    { value: 'inspired', label: 'Inspired', icon: '💡' },
    { value: 'tired', label: 'Tired', icon: '☁️' },
    { value: 'anxious', label: 'Anxious', icon: '🌊' },
];

export function getMoodMeta(value) {
    return MOODS.find((mood) => mood.value === value) || null;
}
