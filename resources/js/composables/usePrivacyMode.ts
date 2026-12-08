import { onMounted, ref } from 'vue';

const STORAGE_KEY = 'finova:privacy-mode';

const isPrivacyHidden = ref<boolean>(false);
let initialized = false;

const syncFromStorage = () => {
    if (initialized || typeof window === 'undefined') {
        return;
    }

    initialized = true;

    try {
        isPrivacyHidden.value =
            window.localStorage.getItem(STORAGE_KEY) === 'true';
    } catch {
        isPrivacyHidden.value = false;
    }
};

export function usePrivacyMode() {
    onMounted(syncFromStorage);

    const setPrivacyMode = (hidden: boolean) => {
        isPrivacyHidden.value = hidden;

        if (typeof window !== 'undefined') {
            try {
                window.localStorage.setItem(STORAGE_KEY, String(hidden));
            } catch {
                // Ignore storage quota errors
            }
        }
    };

    const togglePrivacyMode = () => {
        setPrivacyMode(!isPrivacyHidden.value);
    };

    return {
        isPrivacyHidden,
        setPrivacyMode,
        togglePrivacyMode,
    };
}
