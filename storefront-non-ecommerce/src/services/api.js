/**
 * Runtime API client for edcommerce storefront.
 * Handles API calls to LMS Backend (/api/v1/...) withHostinger shared hosting support.
 * Automatically resolves runtime base URL so no re-build is required when domain changes.
 */

const getCandidateBaseUrls = () => {
  if (import.meta.env.VITE_API_BASE_URL) {
    return [import.meta.env.VITE_API_BASE_URL.replace(/\/+$/, '')];
  }
  if (typeof window !== 'undefined') {
    const origin = window.location.origin;
    return [
      `${origin}/api/v1`,
      `${origin}/lms/api/v1`,
      '/api/v1',
      '/lms/api/v1'
    ];
  }
  return ['/api/v1', '/lms/api/v1'];
};

let cachedWorkingBaseUrl = null;

/**
 * Generic fetch wrapper with automatic fallback between /lms/api/v1 and /api/v1
 */
async function fetchJson(endpoint, options = {}) {
  const candidates = cachedWorkingBaseUrl
    ? [cachedWorkingBaseUrl, ...getCandidateBaseUrls().filter(u => u !== cachedWorkingBaseUrl)]
    : getCandidateBaseUrls();

  let lastError = null;

  for (const baseUrl of candidates) {
    const cleanEndpoint = endpoint.startsWith('/') ? endpoint : `/${endpoint}`;
    const url = endpoint.startsWith('http') ? endpoint : `${baseUrl}${cleanEndpoint}`;

    try {
      const response = await fetch(url, {
        headers: {
          'Accept': 'application/json',
          ...options.headers,
        },
        ...options,
      });

      if (!response.ok && (response.status === 404 || response.status === 502)) {
        // Try next candidate base URL if 404 on API route
        continue;
      }

      const data = await response.json();
      if (!response.ok || data.ok === false) {
        const errorMsg = data.error?.message || data.message || `Request failed with status ${response.status}`;
        throw new Error(errorMsg);
      }

      // Save working base URL for subsequent calls
      if (!endpoint.startsWith('http')) {
        cachedWorkingBaseUrl = baseUrl;
      }

      return data.data !== undefined ? data.data : data;
    } catch (err) {
      lastError = err;
      // If it's a JSON/parsing error or network error, continue to next candidate unless endpoint is full HTTP
      if (endpoint.startsWith('http')) break;
    }
  }

  console.warn(`[API] Call to ${endpoint} failed across all candidates:`, lastError?.message);
  throw lastError || new Error('API Request Failed');
}

/**
 * Fetch all dynamic site settings, brand tokens, galleries, CMS pages, and marketing scripts
 */
export async function getSiteSettings() {
  return fetchJson('/site/settings');
}

/**
 * Fetch published blog posts (paginated)
 */
export async function getBlogPosts(params = {}) {
  const query = new URLSearchParams(params).toString();
  const endpoint = `/blog/posts${query ? `?${query}` : ''}`;
  return fetchJson(endpoint);
}

/**
 * Fetch single blog post by slug
 */
export async function getBlogPost(slug) {
  return fetchJson(`/blog/posts/${slug}`);
}

/**
 * Fetch blog categories
 */
export async function getBlogCategories() {
  return fetchJson('/blog/categories');
}

/**
 * Submit contact form inquiry (Name, Email, Phone, Query)
 */
export async function submitContactForm(formData) {
  const body = new URLSearchParams();
  body.append('name', formData.fullName || formData.name || '');
  body.append('email', formData.email || '');
  body.append('phone', formData.phone || formData.mobile || '');
  body.append('query', formData.query || formData.message || '');

  return fetchJson('/site/contact', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/x-www-form-urlencoded',
    },
    body: body.toString(),
  });
}
