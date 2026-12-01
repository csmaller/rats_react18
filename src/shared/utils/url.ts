const apiBaseUrl = 'https://api.ratsband.com/.netlify/functions/';
const laravelApiUrl =
  import.meta.env.VITE_API_URL ?? (import.meta.env.DEV ? 'http://127.0.0.1:8000' : '');

export const songsUrl = `${apiBaseUrl}songs`;
export const setListUrl = `${laravelApiUrl}/api/songs`;
export const songsPdfUrl = `${laravelApiUrl}/songs.pdf`;
export const mainVideoUrl = `${laravelApiUrl}/api/main-video`;
export const videosUrl = `${laravelApiUrl}/api/videos`;
export const gigsUrl = `${laravelApiUrl}/api/gigs`;
export const gigsArchiveUrl = `${laravelApiUrl}/api/gigs/archive`;
export const gigsScheduleUrl = `${laravelApiUrl}/api/gigs/schedule`;
export const epkUrl = `${laravelApiUrl}/api/epk`;
export const memberUrl = (slug: string) => `${laravelApiUrl}/api/members/${encodeURIComponent(slug)}`;
export const adminUrl = `${laravelApiUrl}/admin`;
export const contactUrl = `${apiBaseUrl}contact`;
export const contactInfoUrl = `${laravelApiUrl}/api/contact`;
export const pageViewUrl = `${laravelApiUrl}/api/page-views`;
export const authUrl = `${apiBaseUrl}auth`;
export const tourDatesUrl = `${apiBaseUrl}tourdates`;
