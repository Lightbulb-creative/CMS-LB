const STORAGE_KEY = 'cms_wcag_prefs';

export default function wcagToolbar() {
    const loadPrefs = () => {
        try {
            return JSON.parse(localStorage.getItem(STORAGE_KEY) || '{}');
        } catch {
            return {};
        }
    };

    const initial = loadPrefs();

    return {
        fontSize: initial.fontSize || '100',
        contrast: initial.contrast || 'normal',
        underlineLinks: Boolean(initial.underlineLinks),

        persist() {
            const root = document.documentElement;
            root.dataset.wcagFont = this.fontSize;
            root.dataset.wcagContrast = this.contrast;
            if (this.underlineLinks) {
                root.dataset.wcagUnderline = '1';
            } else {
                delete root.dataset.wcagUnderline;
            }

            try {
                localStorage.setItem(
                    STORAGE_KEY,
                    JSON.stringify({
                        fontSize: this.fontSize,
                        contrast: this.contrast,
                        underlineLinks: this.underlineLinks,
                    })
                );
            } catch {
                // Ignoruj ograniczenia storage w trybie prywatnym
            }
        },

        setFont(size) {
            this.fontSize = size;
            this.persist();
        },

        setContrast(mode) {
            this.contrast = mode;
            this.persist();
        },

        toggleUnderline() {
            this.underlineLinks = !this.underlineLinks;
            this.persist();
        },

        resetAll() {
            this.fontSize = '100';
            this.contrast = 'normal';
            this.underlineLinks = false;
            this.persist();
        },
    };
}
