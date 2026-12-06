const API_BASE_URL = (import.meta.env.VITE_API_BASE_URL || `${window.location.protocol}//${window.location.hostname}:8000`)
  .replace(/\/$/, '');

export async function apiRequest(path, options = {}) {
  const response = await fetch(`${API_BASE_URL}${path}`, {
    credentials: 'include',
    ...options,
  });
  let payload;
  try {
    payload = await response.json();
  } catch {
    throw new Error(`The API returned an invalid response (${response.status}).`);
  }

  if (!response.ok || !payload.success) {
    const error = new Error(payload.message || `Request failed (${response.status}).`);
    error.errors = payload.errors || {};
    error.status = response.status;
    throw error;
  }

  return payload.data;
}

export function itemImageUrl(item) {
  if (!item.photo) {
    return null;
  }
  return new URL(item.photo, API_BASE_URL).toString();
}

export function normalizeItem(item) {
  const imageUrl = itemImageUrl(item);
  return { ...item, imageUrl };
}

export function toFormData(values) {
  const data = new FormData();
  Object.entries(values).forEach(([key, value]) => {
    if (value !== undefined && value !== null) {
      data.append(key, value);
    }
  });
  return data;
}
