/**
 * Global API Configuration
 * 
 * Local Development: Uses '/api' prefix (Proxied by Vite to http://localhost/dat_valoir_api)
 * Production: Uses the value of VITE_API_BASE_URL environment variable
 */
export const API_BASE_URL = import.meta.env.VITE_API_BASE_URL || '/api';

export const getApiUrl = (endpoint: string) => {
    // Ensure we don't have double slashes
    const base = API_BASE_URL.endsWith('/') ? API_BASE_URL.slice(0, -1) : API_BASE_URL;
    const path = endpoint.startsWith('/') ? endpoint : `/${endpoint}`;
    return `${base}${path}`;
};
