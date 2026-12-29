import { Platform } from 'react-native';
import Constants from 'expo-constants';
import { File } from 'expo-file-system';

export const BASE = (process.env.EXPO_PUBLIC_API_URL || Constants.expoConfig?.extra?.apiUrl) + '/api';

let token = null;
let onExpired = () => {};

export const setToken = (value) => { token = value; };
export const onSessionExpired = (handler) => { onExpired = handler; };
export const authHeader = () => ({ Authorization: `Bearer ${token}` });

export async function api(path, { method = 'GET', body } = {}) {
  const form = body instanceof FormData;
  let response;
  try {
    response = await fetch(`${BASE}/${path}`, {
      method,
      headers: {
        Accept: 'application/json',
        ...(token ? authHeader() : {}),
        ...(body && !form ? { 'Content-Type': 'application/json' } : {}),
      },
      body: body ? (form ? body : JSON.stringify(body)) : undefined,
    });
  } catch {
    throw new Error('Sem conexão com o servidor. Confira a internet e tente de novo.');
  }

  const data = await response.json().catch(() => ({}));
  if (response.ok) return data;

  if (response.status === 401 && token) onExpired();
  const first = data.errors ? Object.values(data.errors)[0]?.[0] : null;
  const fallback = response.status === 403 ? 'Você não tem permissão para isso.' : 'Não foi possível concluir. Tente de novo.';
  const error = new Error(first || (response.status < 500 && data.message) || fallback);
  error.twoFactor = Boolean(data.two_factor);
  throw error;
}

/** Monta o envio com fotos. No Expo atual o arquivo vai como File; no navegador, como Blob. */
export async function formWithPhotos(fields, photos) {
  const form = new FormData();
  Object.entries(fields).forEach(([key, value]) => {
    if (value === null || value === undefined || value === '') return;
    form.append(key, typeof value === 'boolean' ? (value ? '1' : '0') : String(value));
  });
  for (const [index, photo] of photos.entries()) {
    const name = `foto-${index + 1}.jpg`;
    if (Platform.OS === 'web') {
      form.append('photos[]', await (await fetch(photo.uri)).blob(), name);
    } else {
      form.append('photos[]', new File(photo.uri), name);
    }
  }
  return form;
}
