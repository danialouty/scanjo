import { useSyncExternalStore } from 'react'

function subscribe(notify) {
  window.addEventListener('scanjo-language', notify)
  return () => window.removeEventListener('scanjo-language', notify)
}

export function useLanguage() {
  return useSyncExternalStore(subscribe, () => document.documentElement.lang === 'en' ? 'en' : 'ar')
}

export function useLocale() {
  return useLanguage() === 'ar' ? 'ar-JO' : 'en-JO'
}
