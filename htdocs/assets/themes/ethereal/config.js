/**
 * config.js — Ethereal's content now comes from the dashboard: the page embeds it as JSON
 * (#yd-ethereal), in the same shape the original static edition used.
 */
let data = {};
try {
  data = JSON.parse(document.getElementById('yd-ethereal')?.textContent || '{}');
} catch {
  data = {};
}

export const CONFIG = {
  site: data.site || {},
  person: data.person || {},
  content: data.content || {},
  images: data.images || {},
  categories: data.categories || [{ id: 'all', label: 'All' }],
  gallery: data.gallery || [],
  social: data.social || [],
};

export default CONFIG;
