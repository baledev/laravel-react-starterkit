import i18n from 'i18next';
import { initReactI18next } from 'react-i18next';

/**
 * Translations come from lang/{locale}.json through the shared Inertia props,
 * so Laravel and React read one file. The English text is the key, which means
 * English needs no resources. React strings use {{placeholder}}.
 */
void i18n.use(initReactI18next).init({
    lng: 'en',
    fallbackLng: 'en',
    keySeparator: false,
    nsSeparator: false,
    resources: {},
    interpolation: { escapeValue: false },
    react: { useSuspense: false },
});

export function syncTranslations(
    locale: string,
    translations: Record<string, string>,
): void {
    i18n.addResourceBundle(locale, 'translation', translations, true, true);

    if (i18n.language !== locale) {
        void i18n.changeLanguage(locale);
    }
}

export default i18n;
