import tenant from '../config/tenant.json';

export function apiUrl(path) {
  const base = (import.meta.env.VITE_API_BASE_URL || tenant.base_url)?.replace(/\/+$/, '') || '';
  const p = String(path || '').replace(/^\/+/, '');
  
  return `${base}/${p}`;
}

export default apiUrl;
