// Storage can be unavailable, for example inside a browser with cookies disabled.
export function preference(key: string): string | null {
  try {
    return localStorage.getItem(key)
  } catch {
    return null
  }
}

export function remember(key: string, value: string) {
  try {
    localStorage.setItem(key, value)
  } catch {
    // The current page still keeps the selected value in Vue state.
  }
}
