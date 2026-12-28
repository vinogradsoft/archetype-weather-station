import { language, t } from './i18n'

export class ApiError extends Error {}

export async function request<T>(path: string, developer: boolean, options: RequestInit = {}): Promise<T> {
  const headers = new Headers(options.headers)
  const locale = language.value
  headers.set('Accept-Language', locale)
  if (developer) headers.set('X-Developer-Mode', '1')
  if (options.body) headers.set('Content-Type', 'application/json')
  const response = await fetch('/api' + path, { ...options, headers, cache: 'no-store' })
  const data = await response.json()
  if (!response.ok) {
    throw new ApiError(locale === language.value && data.error ? data.error : t('app.requestFailed'))
  }
  return data as T
}
